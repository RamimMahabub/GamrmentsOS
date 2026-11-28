<?php

namespace App\Support;

use App\Models\CuttingJob;
use App\Models\CuttingJobRoll;
use App\Models\Lot;
use App\Models\PackingJobRow;
use App\Models\SewingJobRow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Cutting batch numbers identify the day (and fabric) a cutting job started, so every
 * later station (sewing, QC, iron, packing) can be traced back to it.
 *
 * Batch number: "<FULL YARN NAME(S)>-<ddmmyy>" with -2, -3 ... appended when repeated.
 * Group key  : "<lot id>:<color>:<dia>:<batch number>" (a 3-part key is the legacy form).
 */
final class CuttingBatch
{
    /**
     * @param  iterable<int, int|string>  $lotIds
     */
    public static function fabricName(iterable $lotIds): string
    {
        $names = [];
        $lots = Lot::with(['knittingJob.yarnLinks.yarn', 'dyeingJobs.sources.sourceLot.knittingJob.yarnLinks.yarn'])
            ->whereIn('id', collect($lotIds)->filter()->unique()->all())
            ->orderBy('id')
            ->get();

        foreach ($lots as $lot) {
            $yarnNames = $lot->knittingJob?->yarnLinks
                ->map(fn ($link): string => trim((string) $link->yarn?->name))
                ->filter()
                ->all() ?? [];

            if ($yarnNames === []) {
                $yarnNames = $lot->dyeingJobs
                    ->flatMap->sources
                    ->map->sourceLot
                    ->filter()
                    ->flatMap(fn (Lot $source): Collection => $source->knittingJob?->yarnLinks ?? collect())
                    ->map(fn ($link): string => trim((string) $link->yarn?->name))
                    ->filter()
                    ->all();
            }

            if ($yarnNames === []) {
                $fallback = trim((string) preg_replace('/-\d{6,8}(?:-\d+)?$/', '', trim((string) $lot->lot_number)));
                $yarnNames = [$fallback !== '' ? $fallback : trim((string) $lot->lot_number)];
            }

            foreach ($yarnNames as $name) {
                $names[mb_strtolower($name)] ??= $name;
            }
        }

        $name = trim(preg_replace('/[\s:\/\\\\]+/u', ' ', implode(' + ', $names)) ?? '');

        return $name === '' ? 'FABRIC' : $name;
    }

    /**
     * @param  iterable<int, int|string>  $lotIds
     */
    public static function make(string $date, iterable $lotIds, ?int $ignoreJobId = null): string
    {
        $base = self::fabricName($lotIds).'-'.CarbonImmutable::parse($date)->format('dmy');
        $suffix = 1;
        do {
            $number = $base.($suffix === 1 ? '' : '-'.$suffix);
            $suffix++;
        } while (CuttingJob::withTrashed()->where('cutting_type', '!=', 'neck')->where('batch_number', $number)->when($ignoreJobId, fn ($q) => $q->where('id', '!=', $ignoreJobId))->exists());

        return $number;
    }

    /** A batch whose downstream records exist must keep its number. */
    public static function isInUse(?string $batch, ?int $exceptJobId = null): bool
    {
        if ($batch === null || $batch === '') {
            return false;
        }

        return SewingJobRow::where('batch_number', $batch)->exists()
            || PackingJobRow::where('batch_number', $batch)->exists()
            || CuttingJobRoll::where('batch_number', $batch)->when($exceptJobId, fn ($q) => $q->where('cutting_job_id', '!=', $exceptJobId))->exists();
    }

    public static function key(int|string $lotId, string $color, int|string $dia, ?string $batch): string
    {
        return $lotId.':'.$color.':'.$dia.($batch !== null && $batch !== '' ? ':'.$batch : '');
    }

    /**
     * @return array{lot_id: int, color: string, dia: int, batch: ?string}
     */
    public static function parseKey(string $key): array
    {
        $parts = explode(':', $key);
        $lotId = (int) array_shift($parts);
        if (count($parts) >= 3 && ctype_digit($parts[count($parts) - 2])) {
            $batch = array_pop($parts);
            $dia = (int) array_pop($parts);
        } else {
            $batch = null;
            $dia = (int) array_pop($parts);
        }

        return ['lot_id' => $lotId, 'color' => implode(':', $parts), 'dia' => $dia, 'batch' => $batch];
    }

    /**
     * Upgrades a legacy "lot:color:dia" key to the batch-aware key when only one batch exists.
     */
    public static function normalizeKey(string $key, bool $strict = false): string
    {
        $parsed = self::parseKey($key);
        if ($parsed['batch'] !== null) {
            return $key;
        }

        $batches = CuttingJobRoll::where('lot_id', $parsed['lot_id'])->where('color', $parsed['color'])->where('dia', $parsed['dia'])
            ->whereIn('cutting_type', ['body', 'cutting', 'neck'])->whereNotNull('batch_number')->distinct()->pluck('batch_number');

        if ($batches->count() === 1) {
            return self::key($parsed['lot_id'], $parsed['color'], $parsed['dia'], $batches->first());
        }
        if ($strict && $batches->count() > 1) {
            throw ValidationException::withMessages(['rows' => 'This lot/color/DIA was cut in several batches. Choose a specific cutting batch.']);
        }

        return $key;
    }
}
