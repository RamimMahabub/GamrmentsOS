<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\CuttingJob;
use App\Models\CuttingJobRoll;
use App\Models\Lot;
use App\Models\ReturnedRoll;
use App\Models\Staff;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CuttingService
{
    public function __construct(private NeckAvailability $neckAvailability) {}

    public function save(array $data, string $type, ?CuttingJob $job = null): CuttingJob
    {
        abort_unless(in_array($type, ['body', 'cutting', 'neck', 'rib'], true), 404);

        return DB::transaction(function () use ($data, $type, $job): CuttingJob {
            $isNeck = $type === 'neck';
            $sourceIds = array_column($data['rows'], 'source_body_row_id');
            $ids = $isNeck ? CuttingJobRoll::whereIn('id', $sourceIds)->pluck('roll_id')->all() : array_column($data['rows'], 'roll_id');
            $lotIds = ReturnedRoll::whereIn('id', $ids)->with('dyeingJob')->get()->map(fn ($r) => $r->getEffectiveLotId())->filter()->all();
            if ($job) {
                $lotIds = array_merge($lotIds, $job->rows()->pluck('lot_id')->all());
            }
            Lot::whereIn('id', array_unique($lotIds))->orderBy('id')->lockForUpdate()->get();
            $staff = Staff::lockForUpdate()->find($data['staff_id']);
            if (! $staff?->is_active) {
                throw ValidationException::withMessages(['staff_id' => 'Choose an active staff member.']);
            }
            if ($job) {
                $job = CuttingJob::lockForUpdate()->findOrFail($job->id);
                abort_unless($job->cutting_type === $type, 404);
            }
            $before = $job?->load('rows')->toArray();
            $sources = CuttingJobRoll::with('job')->whereIn('id', $sourceIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $rolls = ReturnedRoll::with(['dyeingJob.lot', 'dyeingRow.colorBlock.color', 'lot', 'color'])->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $neckRows = $isNeck ? CuttingJobRoll::whereIn('roll_id', $ids)->where('cutting_type', 'neck')
                ->when($job, fn ($query) => $query->where('cutting_job_id', '!=', $job->id))->lockForUpdate()->get()->groupBy('roll_id') : collect();
            $computed = [];
            $seen = [];
            foreach ($data['rows'] as $index => $row) {
                unset($pieces);
                $source = $isNeck ? $sources->get($row['source_body_row_id'] ?? null) : null;
                if ($isNeck && (! $source || $source->cutting_type !== 'body' || $source->job?->cutting_type !== 'body' || $source->dozens === null || ! Decimal::of($source->dozens)->isPositive() || $source->cut_weight_kg === null || ! Decimal::of($source->cut_weight_kg)->isPositive())) {
                    throw ValidationException::withMessages(['rows.'.$index.'.source_body_row_id' => 'Choose a completed body-cut batch with recorded dozens and cut weight.']);
                }
                if ($isNeck && $data['cutting_date'] < $source->job->cutting_date->toDateString()) {
                    throw ValidationException::withMessages(['cutting_date' => 'Neck cutting cannot be dated before its body cutting job.']);
                }
                $roll = $rolls->get($source?->roll_id ?? $row['roll_id'] ?? null);
                $isMarketRoll = $roll && $roll->lot_id !== null && $roll->dyeing_job_id === null;
                $isDyeingRollValid = $roll && $roll->dyeingJob && ! $roll->dyeingJob->trashed() && $roll->dyeingRow?->returned_fabric_kg;
                if (! $roll || ! $roll->is_available || (! $isMarketRoll && ! $isDyeingRollValid) || isset($seen[$roll->id])) {
                    throw ValidationException::withMessages(['rows.'.$index.'.'.($isNeck ? 'source_body_row_id' : 'roll_id') => $isNeck ? 'This body batch is unavailable or already assigned to neck cutting.' : 'This roll is unavailable.']);
                }
                $seen[$roll->id] = true;
                $inputWeight = $source?->cut_weight_kg ?? $roll->weight_kg;
                if (! $isNeck) {
                    $existingRollRows = CuttingJobRoll::where('roll_id', $roll->id)
                        ->whereIn('cutting_type', ['body', 'cutting', 'rib'])
                        ->when($job, fn ($q) => $q->where('cutting_job_id', '!=', $job->id))
                        ->lockForUpdate()
                        ->get(['roll_weight_kg', 'remaining_fabric_kg']);
                    $usedWeight = Decimal::scale(Decimal::of(Decimal::sum($existingRollRows->pluck('roll_weight_kg')))->minus(Decimal::sum($existingRollRows->pluck('remaining_fabric_kg'))));
                    $availableRollWeight = Decimal::scale(Decimal::of($roll->weight_kg)->minus($usedWeight));
                    if (! Decimal::of($availableRollWeight)->isPositive()) {
                        throw ValidationException::withMessages(['rows.'.$index.'.roll_id' => 'Roll '.$roll->number.' has no remaining fabric available.']);
                    }
                    $requestedWeight = isset($row['roll_weight_kg']) && trim((string) $row['roll_weight_kg']) !== ''
                        ? Decimal::scale(Decimal::normalize($row['roll_weight_kg']))
                        : $availableRollWeight;
                    if (! Decimal::of($requestedWeight)->isPositive() || Decimal::of($requestedWeight)->isGreaterThan($availableRollWeight)) {
                        throw ValidationException::withMessages(['rows.'.$index.'.roll_weight_kg' => 'Enter a positive weight up to '.$availableRollWeight.' kg available for roll '.$roll->number.'.']);
                    }
                    $inputWeight = $requestedWeight;
                }
                if ($isNeck) {
                    $available = $this->neckAvailability->remaining($source, $neckRows->get($roll->id, collect()));
                    $pieces = CuttingQuantity::fromInput($row);
                    $row['dozens'] = CuttingQuantity::dozens($pieces);
                    if (! Decimal::of($pieces)->isPositive() || Decimal::of($pieces)->isGreaterThan($available['pieces'])) {
                        throw ValidationException::withMessages(['rows.'.$index.'.dozens' => 'Choose a positive quantity up to '.CuttingQuantity::display($available['pieces']).' available from this body batch.']);
                    }
                    $inputWeight = $this->neckAvailability->inputWeight($available, $pieces);
                    if (! Decimal::of(Decimal::normalize($row['remaining_fabric'] ?? '0'))->isZero()) {
                        throw ValidationException::withMessages(['rows.'.$index.'.remaining_fabric' => 'Neck cutting uses body pieces; record the removed neck fabric as cutting scrap, not remaining roll fabric.']);
                    }
                }
                if (! $isNeck && isset($row['quantity_mode'])) {
                    $pieces = CuttingQuantity::fromInput($row);
                    $row['dozens'] = CuttingQuantity::dozens($pieces);
                }
                $row['weight_unit'] ??= 'kg';
                $hasDozens = isset($row['dozens']) && $row['dozens'] !== '';
                $hasWeight = isset($row['weight_per_dozen']) && $row['weight_per_dozen'] !== '';
                if (! $hasDozens && $hasWeight) {
                    throw ValidationException::withMessages(['rows.'.$index.'.dozens' => 'Enter the quantity before entering weight per dozen.']);
                }
                if (! $hasDozens) {
                    if (Decimal::of(Decimal::normalize($row['remaining_fabric'] ?? '0'))->isPositive()) {
                        throw ValidationException::withMessages(['rows.'.$index.'.remaining_fabric' => 'Add dozens and weight per dozen before recording remaining fabric.']);
                    }
                    $computed[] = [
                        'roll_id' => $roll->id,
                        'source_body_row_id' => $source?->id,
                        'cutting_type' => $type,
                        'lot_id' => $source?->lot_id ?? $roll->getEffectiveLotId(),
                        'color' => $source?->color ?? $roll->getEffectiveColor()?->name,
                        'dia' => $source?->dia ?? $roll->getEffectiveDia(),
                        'roll_weight_kg' => $inputWeight,
                        'dozens' => isset($pieces) ? $row['dozens'] : ($isNeck ? $row['dozens'] : null),
                        'pieces' => isset($pieces) ? $pieces : null,
                        'weight_per_dozen' => null,
                        'weight_per_dozen_kg' => null,
                        'weight_is_automatic' => false,
                        'cut_weight_kg' => null,
                        'cutting_scrap_kg' => null,
                        'waste_kg' => null,
                        'waste_percent' => null,
                        'weight_unit' => $row['weight_unit'],
                        'remaining_fabric' => '0',
                        'remaining_fabric_unit' => $row['weight_unit'],
                        'remaining_fabric_kg' => '0',
                    ];

                    continue;
                }
                $factor = $row['weight_unit'] === 'lb' ? '0.45359237' : '1';
                $dozens = Decimal::scale(Decimal::normalize($row['dozens']));
                if (! Decimal::of($dozens)->isPositive()) {
                    throw ValidationException::withMessages(['rows.'.$index.'.dozens' => 'Enter a positive cutting quantity.']);
                }
                $remaining = Decimal::scale(Decimal::normalize($row['remaining_fabric'] ?? '0'));
                $remainingKg = Decimal::scale(Decimal::of($remaining)->multipliedBy($factor));
                if (Decimal::of($remainingKg)->isGreaterThan($inputWeight)) {
                    throw ValidationException::withMessages(['rows.'.$index.'.remaining_fabric' => 'Remaining fabric cannot exceed the input weight.']);
                }
                if ($hasWeight) {
                    $weight = Decimal::scale(Decimal::normalize($row['weight_per_dozen']), 6);
                    $perKg = Decimal::scale(Decimal::of($weight)->multipliedBy($factor), 8);
                    $quantityPieces = isset($pieces) ? $pieces : (string) Decimal::of($dozens)->multipliedBy(12);
                    $cut = Decimal::scale(Decimal::of($quantityPieces)->multipliedBy($perKg)->dividedBy(12, 3, RoundingMode::HalfUp));
                } else {
                    $quantityPieces = isset($pieces) ? $pieces : (string) Decimal::of($dozens)->multipliedBy(12);
                    $cut = Decimal::scale(Decimal::of($inputWeight)->minus($remainingKg));
                    $perKg = (string) Decimal::of($cut)->multipliedBy(12)->dividedBy($quantityPieces, 8, RoundingMode::HalfUp);
                    $weight = (string) Decimal::of($cut)->multipliedBy(12)->dividedBy(Decimal::of($quantityPieces)->multipliedBy($factor), 6, RoundingMode::HalfUp);
                    if (Decimal::of($perKg)->isGreaterThan('9999999999.99999999') || Decimal::of($weight)->isGreaterThan('999999999999.999999')) {
                        throw ValidationException::withMessages(['rows.'.$index.'.dozens' => 'This quantity is too small for its input weight.']);
                    }
                }
                if (Decimal::of($cut)->plus($remainingKg)->isGreaterThan($inputWeight)) {
                    throw ValidationException::withMessages(['rows.'.$index.'.'.($isNeck ? 'weight_per_dozen' : 'remaining_fabric') => ($isNeck ? 'Body batch' : 'Roll').' '.$roll->number.': cut weight plus remaining fabric exceeds its '.$inputWeight.' kg input weight.']);
                }
                $scrap = Decimal::scale(Decimal::of($inputWeight)->minus($cut)->minus($remainingKg));
                $waste = $scrap;
                $computed[] = [
                    'roll_id' => $roll->id,
                    'source_body_row_id' => $source?->id,
                    'cutting_type' => $type,
                    'lot_id' => $source?->lot_id ?? $roll->getEffectiveLotId(),
                    'color' => $source?->color ?? $roll->getEffectiveColor()?->name,
                    'dia' => $source?->dia ?? $roll->getEffectiveDia(),
                    'roll_weight_kg' => $inputWeight,
                    'dozens' => $dozens,
                    'pieces' => isset($pieces) ? $pieces : null,
                    'weight_per_dozen' => $weight,
                    'weight_unit' => $row['weight_unit'],
                    'weight_per_dozen_kg' => $perKg,
                    'weight_is_automatic' => ! $hasWeight,
                    'cut_weight_kg' => $cut,
                    'remaining_fabric' => $remaining,
                    'remaining_fabric_unit' => $row['weight_unit'],
                    'remaining_fabric_kg' => $remainingKg,
                    'cutting_scrap_kg' => $scrap,
                    'waste_kg' => $waste,
                    'waste_percent' => Decimal::of($inputWeight)->isZero() ? '0.00' : (string) Decimal::of($waste)->multipliedBy(100)->dividedBy($inputWeight, 2, RoundingMode::HalfUp),
                ];
            }
            if ($job && $type === 'body') {
                $this->protectBodyBatches($job, $computed, $data['cutting_date']);
            }
            $job ??= new CuttingJob;
            $additionalCosts = AdditionalCosts::normalize($data['additional_costs'] ?? null);
            $job->fill([
                'cutting_type' => $type,
                'cutting_date' => $data['cutting_date'],
                'staff_id' => $staff->id,
                'rate_per_dozen' => $data['rate_per_dozen'] ?? null,
                'additional_costs' => $additionalCosts !== [] ? $additionalCosts : null,
                'notes' => $data['notes'] ?? null,
            ]);
            if ($isNeck) {
                // Neck cutting inherits its batch number from the body cutting batch(es), never from the neck cutting date.
                $bodyBatches = collect($computed)
                    ->map(function (array $row) use ($sources): ?string {
                        $bodySource = $sources->get($row['source_body_row_id']);

                        return $bodySource ? ($bodySource->batch_number ?? $bodySource->job?->batch_number) : null;
                    })
                    ->filter()
                    ->unique()
                    ->values();
                $job->batch_number = $bodyBatches->count() === 1 ? $bodyBatches->first() : null;
            } else {
                $batchLotIds = array_values(array_unique(array_filter(array_column($computed, 'lot_id'))));
                if (! $job->batch_number) {
                    $job->batch_number = CuttingBatch::make($data['cutting_date'], $batchLotIds);
                } else {
                    // The number follows the fabric and cutting date until a later station has used it.
                    $refreshed = CuttingBatch::make($data['cutting_date'], $batchLotIds, $job->id);
                    if ($refreshed !== $job->batch_number && ! CuttingBatch::isInUse($job->batch_number, $job->id)) {
                        $job->batch_number = $refreshed;
                    }
                }
            }
            $job->save();
            $job->rows()->whereNotIn('roll_id', array_column($computed, 'roll_id'))->delete();
            foreach ($computed as $attributes) {
                // Neck rows are tracked under the batch of the body cutting they were cut from.
                $bodySource = $isNeck ? $sources->get($attributes['source_body_row_id']) : null;
                $attributes['batch_number'] = $bodySource ? ($bodySource->batch_number ?? $bodySource->job?->batch_number) : $job->batch_number;
                $job->rows()->updateOrCreate(['roll_id' => $attributes['roll_id']], $attributes);
            }
            Lot::syncCurrentStageFor($lotIds);
            Lot::checkAutoDispatch($lotIds);
            ActivityLog::create(['event' => $before ? 'updated' : 'created', 'subject_type' => $job->getMorphClass(), 'subject_id' => $job->id, 'properties' => ['before' => $before, 'after' => $job->fresh('rows')->toArray()]]);

            return $job;
        }, 5);
    }

    public function delete(CuttingJob $job): void
    {
        DB::transaction(function () use ($job): void {
            $lotIds = $job->rows()->pluck('lot_id')->unique()->all();
            Lot::whereIn('id', $lotIds)->orderBy('id')->lockForUpdate()->get();
            $job = CuttingJob::lockForUpdate()->findOrFail($job->id);
            if ($job->cutting_type === 'body') {
                $this->protectBodyBatches($job, [], null);
            }
            $before = $job->load('rows')->toArray();
            $job->rows()->delete();
            $job->delete();
            Lot::syncCurrentStageFor($lotIds);
            ActivityLog::create(['event' => 'deleted', 'subject_type' => $job->getMorphClass(), 'subject_id' => $job->id, 'properties' => ['before' => $before, 'after' => null]]);
        }, 5);
    }

    /** @param array<int, array<string, mixed>> $computed */
    private function protectBodyBatches(CuttingJob $job, array $computed, ?string $cuttingDate): void
    {
        $replacements = collect($computed)->keyBy('roll_id');
        foreach ($job->rows as $body) {
            $neckRows = CuttingJobRoll::with('job')->where('roll_id', $body->roll_id)->where('cutting_type', 'neck')->get();
            if ($neckRows->isEmpty()) {
                continue;
            }
            $replacement = $replacements->get($body->roll_id);
            if (! $replacement || ($cuttingDate && $neckRows->contains(fn (CuttingJobRoll $neck): bool => $neck->job && $cuttingDate > $neck->job->cutting_date->toDateString()))) {
                throw ValidationException::withMessages(['job' => 'This body batch is assigned to neck cutting. Remove that neck assignment before removing or changing its source.']);
            }
            foreach (['lot_id', 'color', 'dia', 'dozens', 'cut_weight_kg', 'roll_weight_kg'] as $field) {
                if ((string) $replacement[$field] !== (string) $body->$field) {
                    throw ValidationException::withMessages(['job' => 'Body quantities are used by neck cutting. Remove that neck assignment before changing the body results.']);
                }
            }
        }
    }
}
