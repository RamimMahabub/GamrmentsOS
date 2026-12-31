<?php

namespace App\Modules\Dyeing;

use App\Models\ActivityLog;
use App\Models\DyeingColorBlock;
use App\Models\DyeingJob;
use App\Models\DyeingJobSource;
use App\Models\DyeingRow;
use App\Models\Lot;
use App\Models\LotSequence;
use App\Modules\Companies\CompanyService;
use App\Modules\Yarn\UnitConverter;
use App\Support\AdditionalCosts;
use App\Support\Decimal as D;
use App\Support\ReturnedRolls;
use App\Support\WasteCalculator;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DyeingService
{
    public function __construct(private FabricAvailability $fabric, private ColorService $colors, private CompanyService $companies) {}

    /** @return array<int, DyeingJob> */
    public function saveMultiple(array $data): array
    {
        $lotIds = ! empty($data['lot_ids'])
            ? array_values(array_unique(array_map('intval', $data['lot_ids'])))
            : [(int) $data['lot_id']];

        if (count($lotIds) === 1) {
            $singleData = $data;
            $singleData['lot_id'] = $lotIds[0];

            return [$this->save($singleData)];
        }

        return DB::transaction(function () use ($data, $lotIds): array {
            $sortedLotIds = $lotIds;
            sort($sortedLotIds);
            $sourceLots = Lot::whereIn('id', $sortedLotIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($sourceLots->count() !== count($sortedLotIds)) {
                throw ValidationException::withMessages(['lot_ids' => 'One or more selected lots could not be found.']);
            }

            $mergedBlocks = $this->mergeDuplicateDiaRows($data['blocks']);
            $orderedSourceLots = collect($lotIds)->map(fn (int $id): Lot => $sourceLots[$id]);
            $mergedLotNumber = $this->generateMergedLotNumber($orderedSourceLots, $data['entry_date']);

            $mergedLot = Lot::create([
                'lot_number' => $mergedLotNumber,
                'product_type' => $orderedSourceLots->first()->product_type ?? 'sando',
                'fabric_source' => 'merged_dyeing',
                'lot_date' => $data['entry_date'],
                'current_stage' => 'dyeing',
            ]);

            $mergedData = $data;
            $mergedData['lot_id'] = $mergedLot->id;
            $mergedData['blocks'] = $mergedBlocks;
            unset($mergedData['lot_ids']);

            $job = $this->save($mergedData, null, $lotIds);

            return [$job];
        }, 5);
    }

    /**
     * @param  array<int, int>|null  $sourceLotIds
     */
    public function save(array $data, ?DyeingJob $job = null, ?array $sourceLotIds = null): DyeingJob
    {
        return DB::transaction(function () use ($data, $job, $sourceLotIds): DyeingJob {
            $explicitToggle = array_key_exists('enter_roll_weight', $data);
            $hasSubmittedRolls = collect($data['blocks'])->contains(
                fn (array $b): bool => collect($b['rows'] ?? [])->contains(fn (array $r): bool => ! empty($r['rolls']))
            );
            $enterRollWeight = $explicitToggle
                ? (bool) $data['enter_roll_weight']
                : ($job?->exists ? (bool) $job->enter_roll_weight : $hasSubmittedRolls);

            $rollNumbers = [];
            foreach ($data['blocks'] as $i => $block) {
                foreach ($block['rows'] as $j => $row) {
                    if ($explicitToggle && ! $enterRollWeight) {
                        $rawReturned = $row['returned_fabric_kg'] ?? null;
                        $returnedKg = $rawReturned !== null && trim((string) $rawReturned) !== ''
                            ? D::scale(D::normalize((string) $rawReturned))
                            : null;
                        $rollCount = isset($row['roll_count']) && (int) $row['roll_count'] > 0 ? (int) $row['roll_count'] : null;
                        $rolls = [];
                        if ($returnedKg !== null && D::of($returnedKg)->isPositive()) {
                            $cleanColor = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtoupper(trim($block['color']))) ?: 'COLOR';
                            $baseNumber = $row['dia'].$cleanColor;
                            $number = $baseNumber;
                            $seq = 2;
                            while (isset($rollNumbers[mb_strtolower($number)])) {
                                $number = $baseNumber.'-'.$seq++;
                            }
                            $rollNumbers[mb_strtolower($number)] = true;
                            $rolls[] = ['number' => $number, 'weight' => $returnedKg, 'unit' => 'kg', 'weight_kg' => $returnedKg];
                        }
                        $data['blocks'][$i]['rows'][$j]['returned_fabric_kg'] = $returnedKg;
                        $data['blocks'][$i]['rows'][$j]['roll_count'] = $rollCount;
                        $data['blocks'][$i]['rows'][$j]['rolls'] = $rolls;

                        continue;
                    }

                    $rolls = [];
                    foreach ($row['rolls'] ?? [] as $k => $roll) {
                        $number = trim($roll['number']);
                        $key = mb_strtolower($number);
                        if ($number === '' || isset($rollNumbers[$key])) {
                            throw ValidationException::withMessages(['blocks.'.$i.'.rows.'.$j.'.rolls.'.$k.'.number' => 'Enter a unique roll number within this dyeing job.']);
                        }
                        $rollNumbers[$key] = true;
                        $kg = UnitConverter::toKg($roll['weight'], $roll['unit']);
                        if (! D::of($kg)->isPositive()) {
                            throw ValidationException::withMessages(['blocks.'.$i.'.rows.'.$j.'.rolls.'.$k.'.weight' => 'Roll weight must be at least 0.001 kg.']);
                        }
                        $rolls[] = ['number' => $number, 'weight' => D::scale(D::normalize($roll['weight'])), 'unit' => $roll['unit'], 'weight_kg' => $kg];
                    }
                    $data['blocks'][$i]['rows'][$j]['rolls'] = $rolls;
                    $data['blocks'][$i]['rows'][$j]['roll_count'] = $rolls !== [] ? count($rolls) : ($row['roll_count'] ?? null);
                    if ($rolls !== []) {
                        $data['blocks'][$i]['rows'][$j]['returned_fabric_kg'] = D::scale(D::sum(array_column($rolls, 'weight_kg')));
                        if (D::of($data['blocks'][$i]['rows'][$j]['returned_fabric_kg'])->isGreaterThan('99999999999.999')) {
                            throw ValidationException::withMessages(['blocks.'.$i.'.rows.'.$j.'.rolls' => 'Combined roll weight exceeds the supported weight range.']);
                        }
                    }
                }
            }
            if ($job && $job->lot_id !== (int) $data['lot_id']) {
                throw ValidationException::withMessages(['lot_id' => 'The lot of a saved dyeing job is immutable.']);
            }
            $lot = Lot::lockForUpdate()->findOrFail($data['lot_id']);
            $job = $job ? DyeingJob::lockForUpdate()->findOrFail($job->id) : new DyeingJob;
            $before = $job->exists ? $job->load(['colorBlocks.color', 'colorBlocks.rows', 'sources'])->toArray() : null;
            $this->companies->select((int) $data['company_id'], 'dyeing', $job->company_id);

            $resolvedSourceLotIds = $sourceLotIds;
            if ($resolvedSourceLotIds === null && $lot->isMergedDyeing() && $job->exists) {
                $resolvedSourceLotIds = $job->sources()->pluck('source_lot_id')->unique()->values()->all();
            }

            $sourceDiaAvailable = [];
            if ($lot->isMergedDyeing() && ! empty($resolvedSourceLotIds)) {
                $sortedSources = $resolvedSourceLotIds;
                sort($sortedSources);
                $lockedSources = Lot::whereIn('id', $sortedSources)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $combined = [];
                foreach ($resolvedSourceLotIds as $sId) {
                    $sLot = $lockedSources->get($sId);
                    if (! $sLot) {
                        continue;
                    }
                    foreach ($this->fabric->forLot($sLot, $job->id) as $sRow) {
                        $dia = (int) $sRow['dia'];
                        $availKg = D::scale($sRow['available_kg']);
                        $sourceDiaAvailable[$dia][$sId] = $availKg;
                        if (! isset($combined[$dia])) {
                            $combined[$dia] = ['dia' => $dia, 'output_kg' => '0.000', 'consumed_kg' => '0.000', 'available_kg' => '0.000'];
                        }
                        $combined[$dia]['output_kg'] = D::scale(D::of($combined[$dia]['output_kg'])->plus($sRow['output_kg']));
                        $combined[$dia]['consumed_kg'] = D::scale(D::of($combined[$dia]['consumed_kg'])->plus($sRow['consumed_kg']));
                        $combined[$dia]['available_kg'] = D::scale(D::of($combined[$dia]['available_kg'])->plus($availKg));
                    }
                }
                ksort($combined);
                $available = collect($combined)->keyBy('dia');
            } else {
                $available = collect($this->fabric->forLot($lot, $job->id))->keyBy('dia');
            }

            $given = [];
            $colorNames = [];
            $hasPositive = false;
            foreach ($data['blocks'] as $i => $block) {
                $key = mb_strtolower(trim($block['color']));
                if (isset($colorNames[$key])) {
                    throw ValidationException::withMessages(['blocks.'.$i.'.color' => 'Colors must be unique within a job.']);
                }
                $colorNames[$key] = true;
                $seen = [];
                foreach ($block['rows'] as $j => $row) {
                    $dia = (int) $row['dia'];
                    if (! $available->has($dia) || isset($seen[$dia])) {
                        throw ValidationException::withMessages(['blocks.'.$i.'.rows' => 'Each DIA must occur once and exist in this lot.']);
                    }
                    $seen[$dia] = true;
                    $given[$dia] = (string) D::of($given[$dia] ?? '0')->plus($row['given_fabric_kg']);
                    $hasPositive = $hasPositive || D::of($row['given_fabric_kg'])->isPositive();
                    if (isset($row['returned_fabric_kg']) && D::of($row['returned_fabric_kg'])->isGreaterThan($row['given_fabric_kg']) && empty($data['confirm_excess_return'])) {
                        throw ValidationException::withMessages(['confirm_excess_return' => 'Returned exceeds given — confirm the added dye weight.']);
                    }
                }
                if (count($seen) !== $available->count()) {
                    throw ValidationException::withMessages(['blocks.'.$i.'.rows' => 'Include every DIA from this lot.']);
                }
            }
            if (! $hasPositive) {
                throw ValidationException::withMessages(['blocks' => 'Enter a positive fabric allocation.']);
            }
            foreach ($given as $dia => $kg) {
                if (D::of($kg)->isGreaterThan($available[$dia]['available_kg'])) {
                    throw ValidationException::withMessages(['blocks' => 'DIA '.$dia.' has '.$available[$dia]['available_kg'].' kg remaining; requested '.D::scale($kg).' kg.']);
                }
            }

            $additionalCosts = AdditionalCosts::normalize($data['additional_costs'] ?? null);
            $job->fill([
                'lot_id' => $lot->id,
                'company_id' => $data['company_id'],
                'entry_date' => $data['entry_date'],
                'return_date' => $data['return_date'] ?? null,
                'rate_per_kg' => $data['rate_per_kg'] ?? null,
                'additional_costs' => $additionalCosts !== [] ? $additionalCosts : null,
                'enter_roll_weight' => $enterRollWeight,
                'notes' => $data['notes'] ?? null,
            ]);
            $job->save();

            if ($lot->isMergedDyeing() && ! empty($resolvedSourceLotIds)) {
                $this->syncJobSources($job, $given, $sourceDiaAvailable);
            }

            foreach ($job->colorBlocks()->get() as $block) {
                $block->rows()->get()->each->delete();
                $block->delete();
            }
            $ordered = $data['blocks'];
            uasort($ordered, fn ($a, $b): int => strcmp(mb_strtolower(trim($a['color'])), mb_strtolower(trim($b['color']))));
            foreach ($ordered as $i => $block) {
                $color = $this->colors->findOrCreate($block['color']);
                $savedBlock = DyeingColorBlock::withTrashed()->updateOrCreate(['dyeing_job_id' => $job->id, 'color_id' => $color->id], ['sort_order' => $i, 'deleted_at' => null]);
                foreach ($block['rows'] as $row) {
                    $givenKg = D::scale($row['given_fabric_kg']);
                    $returned = isset($row['returned_fabric_kg']) ? D::scale($row['returned_fabric_kg']) : null;
                    DyeingRow::withTrashed()->updateOrCreate(['color_block_id' => $savedBlock->id, 'dia' => $row['dia']],
                        ['given_fabric_kg' => $givenKg, 'returned_fabric_kg' => $returned, 'waste_percent' => WasteCalculator::percent($givenKg, $returned), 'roll_count' => $row['roll_count'] ?? null, 'rolls' => $row['rolls'], 'deleted_at' => null]);
                }
            }
            app(ReturnedRolls::class)->sync($job);
            $lot->syncCurrentStage();
            if (! empty($resolvedSourceLotIds)) {
                Lot::syncCurrentStageFor($resolvedSourceLotIds);
            }
            if ($before !== null) {
                ActivityLog::create(['event' => 'updated', 'subject_type' => $job->getMorphClass(), 'subject_id' => $job->id,
                    'properties' => ['before' => $before, 'after' => $job->fresh(['colorBlocks.color', 'colorBlocks.rows', 'sources'])->toArray()]]);
            }

            return $job;
        }, 5);
    }

    public function delete(DyeingJob $job): void
    {
        DB::transaction(function () use ($job): void {
            $lot = Lot::lockForUpdate()->findOrFail($job->lot_id);
            $job = DyeingJob::lockForUpdate()->findOrFail($job->id);
            $sourceLotIds = $job->sources()->pluck('source_lot_id')->unique()->all();
            if ($sourceLotIds !== []) {
                sort($sourceLotIds);
                Lot::whereIn('id', $sourceLotIds)->orderBy('id')->lockForUpdate()->get();
            }
            app(ReturnedRolls::class)->release($job);
            foreach ($job->colorBlocks as $block) {
                $block->rows->each->delete();
                $block->delete();
            }
            $job->sources()->delete();
            $job->delete();
            if ($lot->isMergedDyeing() && $lot->dyeingJobs()->doesntExist() && $lot->cuttingRows()->doesntExist()) {
                $lot->delete();
            } else {
                $lot->syncCurrentStage();
            }
            if ($sourceLotIds !== []) {
                Lot::syncCurrentStageFor($sourceLotIds);
            }
        }, 5);
    }

    /**
     * Merge any duplicate DIA rows within each color block (supports both merged UI rows and per-lot payloads).
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function mergeDuplicateDiaRows(array $blocks): array
    {
        $mergedBlocks = [];
        foreach ($blocks as $block) {
            $byDia = [];
            foreach ($block['rows'] ?? [] as $row) {
                $dia = (int) $row['dia'];
                if (! isset($byDia[$dia])) {
                    $byDia[$dia] = [
                        'dia' => $dia,
                        'given_fabric_kg' => D::scale($row['given_fabric_kg'] ?? '0'),
                        'returned_fabric_kg' => isset($row['returned_fabric_kg']) && trim((string) $row['returned_fabric_kg']) !== ''
                            ? D::scale(D::normalize((string) $row['returned_fabric_kg']))
                            : null,
                        'roll_count' => isset($row['roll_count']) ? (int) $row['roll_count'] : null,
                        'rolls' => $row['rolls'] ?? [],
                    ];

                    continue;
                }
                $byDia[$dia]['given_fabric_kg'] = D::scale(D::of($byDia[$dia]['given_fabric_kg'])->plus($row['given_fabric_kg'] ?? '0'));
                if (isset($row['returned_fabric_kg']) && trim((string) $row['returned_fabric_kg']) !== '') {
                    $addRet = D::scale(D::normalize((string) $row['returned_fabric_kg']));
                    $byDia[$dia]['returned_fabric_kg'] = D::scale(D::of($byDia[$dia]['returned_fabric_kg'] ?? '0')->plus($addRet));
                }
                if (isset($row['roll_count'])) {
                    $byDia[$dia]['roll_count'] = (int) ($byDia[$dia]['roll_count'] ?? 0) + (int) $row['roll_count'];
                }
                if (! empty($row['rolls'])) {
                    $byDia[$dia]['rolls'] = array_merge($byDia[$dia]['rolls'], $row['rolls']);
                }
            }
            ksort($byDia);
            $mergedBlocks[] = [
                'color' => $block['color'],
                'rows' => array_values($byDia),
            ];
        }

        return $mergedBlocks;
    }

    /**
     * Allocate each DIA's total given_fabric_kg across its contributing source knitting lots proportionally.
     *
     * @param  array<int, string>  $givenByDia
     * @param  array<int, array<int, string>>  $sourceDiaAvailable
     */
    private function syncJobSources(DyeingJob $job, array $givenByDia, array $sourceDiaAvailable): void
    {
        $job->sources()->delete();

        foreach ($givenByDia as $dia => $totalGiven) {
            $contributing = $sourceDiaAvailable[$dia] ?? [];
            if ($contributing === [] || ! D::of($totalGiven)->isPositive()) {
                continue;
            }

            $totalAvail = D::scale(D::sum($contributing));
            $lotList = array_keys($contributing);
            $lotCount = count($lotList);
            $left = D::scale($totalGiven);

            for ($idx = 0; $idx < $lotCount; $idx++) {
                $sId = $lotList[$idx];
                $cap = $contributing[$sId];
                if ($idx === $lotCount - 1) {
                    $share = $left;
                } else {
                    $otherCap = '0';
                    for ($k = $idx + 1; $k < $lotCount; $k++) {
                        $otherCap = (string) D::of($otherCap)->plus($contributing[$lotList[$k]]);
                    }
                    $minShare = D::of($left)->minus($otherCap);
                    if ($minShare->isNegative()) {
                        $minShare = D::of('0');
                    }
                    $maxShare = D::of($left)->isLessThan($cap) ? D::of($left) : D::of($cap);
                    $proportional = D::of($totalAvail)->isPositive()
                        ? D::of($totalGiven)->multipliedBy($cap)->dividedBy($totalAvail, 3, RoundingMode::HalfUp)
                        : D::of('0');
                    if ($proportional->isLessThan($minShare)) {
                        $proportional = $minShare;
                    } elseif ($proportional->isGreaterThan($maxShare)) {
                        $proportional = $maxShare;
                    }
                    $share = D::scale((string) $proportional);
                }
                $left = D::scale(D::of($left)->minus($share));

                if (D::of($share)->isPositive()) {
                    DyeingJobSource::create([
                        'dyeing_job_id' => $job->id,
                        'source_lot_id' => $sId,
                        'dia' => (int) $dia,
                        'given_fabric_kg' => $share,
                    ]);
                }
            }
        }
    }

    /** @param Collection<int, Lot> $sourceLots */
    private function generateMergedLotNumber(Collection $sourceLots, string $date): string
    {
        $prefixes = $sourceLots
            ->map(fn (Lot $l): string => explode('-', $l->lot_number)[0] ?: $l->lot_number)
            ->unique()
            ->values();
        $prefix = $prefixes->implode('+');
        if (mb_strlen($prefix) > 16) {
            $prefix = 'MERGE';
        }
        $base = $prefix.'-'.CarbonImmutable::parse($date)->format('dmy');

        DB::table('lot_sequences')->insertOrIgnore([
            'base' => $base,
            'next_suffix' => 1,
            'created_at' => now(),
            'updated_at' => now(),
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        $sequence = LotSequence::where('base', $base)->lockForUpdate()->firstOrFail();
        do {
            $suffix = $sequence->next_suffix++;
            $number = $base.($suffix === 1 ? '' : '-'.$suffix);
        } while (Lot::withTrashed()->where('lot_number', $number)->exists());

        $sequence->save();

        return $number;
    }
}
