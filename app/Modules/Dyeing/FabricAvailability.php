<?php

namespace App\Modules\Dyeing;

use App\Models\DyeingJob;
use App\Models\DyeingJobSource;
use App\Models\DyeingRow;
use App\Models\Lot;
use App\Support\Decimal as D;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;

final class FabricAvailability
{
    public function selectable(?int $includeLotId = null): Builder
    {
        return Lot::where(function ($query) use ($includeLotId): void {
            $query->whereHas('knittingJob.diaRows', fn ($query) => $query->whereRaw('knitting_dia_rows.output_fabric_kg > (COALESCE((SELECT ROUND(SUM(dr.given_fabric_kg), 3) FROM dyeing_rows dr JOIN dyeing_color_blocks cb ON cb.id = dr.color_block_id JOIN dyeing_jobs dj ON dj.id = cb.dyeing_job_id WHERE dj.lot_id = knitting_jobs.lot_id AND dr.dia = knitting_dia_rows.dia AND dr.deleted_at IS NULL AND cb.deleted_at IS NULL AND dj.deleted_at IS NULL), 0) + COALESCE((SELECT ROUND(SUM(djs.given_fabric_kg), 3) FROM dyeing_job_sources djs JOIN dyeing_jobs dj2 ON dj2.id = djs.dyeing_job_id WHERE djs.source_lot_id = knitting_jobs.lot_id AND djs.dia = knitting_dia_rows.dia AND dj2.deleted_at IS NULL), 0))'));
            if ($includeLotId) {
                $query->orWhere('id', $includeLotId);
            }
        });
    }

    public function consumed(Lot $lot, ?int $exceptJobId = null): array
    {
        $rows = DyeingRow::whereHas('colorBlock.dyeingJob', function ($query) use ($lot, $exceptJobId): void {
            $query->where('lot_id', $lot->id)->when($exceptJobId, fn ($query) => $query->where('id', '!=', $exceptJobId));
        })->get();
        $used = [];
        foreach ($rows as $row) {
            $used[$row->dia] = (string) D::of($used[$row->dia] ?? '0')->plus($row->given_fabric_kg);
        }

        $sources = DyeingJobSource::where('source_lot_id', $lot->id)
            ->whereHas('dyeingJob', fn ($query) => $query->when($exceptJobId, fn ($q) => $q->where('id', '!=', $exceptJobId)))
            ->get();
        foreach ($sources as $source) {
            $used[$source->dia] = (string) D::of($used[$source->dia] ?? '0')->plus($source->given_fabric_kg);
        }

        return $used;
    }

    public function forLot(Lot $lot, ?int $exceptJobId = null): array
    {
        if ($lot->isMergedDyeing()) {
            $job = $exceptJobId
                ? DyeingJob::with('sources.sourceLot.knittingJob.diaRows')->find($exceptJobId)
                : $lot->dyeingJobs()->with('sources.sourceLot.knittingJob.diaRows')->first();

            if (! $job || $job->sources->isEmpty()) {
                return [];
            }

            $sourceLotIds = $job->sources->pluck('source_lot_id')->unique()->values()->all();
            $sourceLots = Lot::with('knittingJob.diaRows')->whereIn('id', $sourceLotIds)->get();
            $merged = [];

            foreach ($sourceLots as $sourceLot) {
                foreach ($this->forLot($sourceLot, $exceptJobId) as $row) {
                    $dia = (int) $row['dia'];
                    if (! isset($merged[$dia])) {
                        $merged[$dia] = [
                            'dia' => $dia,
                            'output_kg' => '0.000',
                            'consumed_kg' => '0.000',
                            'available_kg' => '0.000',
                        ];
                    }
                    $merged[$dia]['output_kg'] = D::scale(D::of($merged[$dia]['output_kg'])->plus($row['output_kg']));
                    $merged[$dia]['consumed_kg'] = D::scale(D::of($merged[$dia]['consumed_kg'])->plus($row['consumed_kg']));
                    $merged[$dia]['available_kg'] = D::scale(D::of($merged[$dia]['available_kg'])->plus($row['available_kg']));
                }
            }

            ksort($merged);

            return array_values($merged);
        }

        if ($lot->fabric_source === 'market_purchase' || ! $lot->knittingJob) {
            return [];
        }

        $used = $this->consumed($lot, $exceptJobId);

        return $lot->knittingJob->diaRows->map(fn ($row): array => ['dia' => $row->dia, 'output_kg' => $row->output_fabric_kg, 'consumed_kg' => D::scale($used[$row->dia] ?? '0'), 'available_kg' => D::scale(D::of($row->output_fabric_kg)->minus($used[$row->dia] ?? '0'))])->all();
    }

    public function split(string $availableKg, int $count): array
    {
        if ($count < 1) {
            return [];
        }
        $portion = D::of($availableKg)->dividedBy((string) $count, 3, RoundingMode::Down);
        $result = array_fill(0, $count, (string) $portion);
        $result[$count - 1] = D::scale(D::of($availableKg)->minus($portion->multipliedBy((string) ($count - 1))));

        return $result;
    }
}
