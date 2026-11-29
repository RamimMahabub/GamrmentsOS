<?php

namespace App\Support;

use App\Models\CuttingJobRoll;
use App\Models\FactoryExpense;
use App\Models\Lot;
use App\Models\PackingJobRow;
use App\Models\PackingMaterial;
use App\Models\Setting;
use App\Models\SewingJobRow;
use App\Models\Yarn;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;

final class LotCostCalculator
{
    /**
     * Compute full cost sheet and metrics for a given lot, accounting for:
     * - Remaining uncut knitted, dyed, or market-roll fabric on partial shipments
     * - Active un-rejected sewing WIP pieces on partial shipments
     * - Multi-month shared factory expenses starting only from first cutting date,
     *   divided per piece across all Sando + Underpants pieces at cutting-to-packed in each month
     * - Lot-specific expenses added 100% directly to the lot
     *
     * @return array<string, mixed>
     */
    public static function forLot(Lot $lot): array
    {
        $lot->loadMissing([
            'knittingJob.company',
            'knittingJob.diaRows.yarnLines.yarn.movements',
            'dyeingJobs.company',
            'dyeingJobs.colorBlocks.color',
            'dyeingJobs.colorBlocks.rows',
            'dyeingJobs.sources.sourceLot.knittingJob.company',
            'dyeingJobs.sources.sourceLot.knittingJob.diaRows.yarnLines.yarn.movements',
            'cuttingRows.job.rows',
            'cuttingRows.roll.dyeingRow.colorBlock.color',
            'sewingRows.job.rows',
            'packingRows.job.rows',
            'packingMaterials',
            'expenses',
        ]);

        $missingRates = [];

        // 1. Finished Units (Packed good pieces if packing occurred, else QC Phase 2 passed pieces)
        $packingRows = $lot->packingRows;
        $sewingRows = $lot->sewingRows;

        $packedPieces = (int) $packingRows->sum('total_pieces');
        $qc2Pieces = (int) (string) Decimal::sum(
            $sewingRows->map(fn ($r): string => (string) Decimal::of($r->qc_phase_2_dozens)->multipliedBy(12)->plus($r->qc_phase_2_pieces))
        );

        $finishedPieces = $packedPieces > 0 ? $packedPieces : $qc2Pieces;
        $finishedDozens = $finishedPieces > 0 ? CuttingQuantity::dozens((string) $finishedPieces) : '0';

        // Primary cut pieces & rejected pieces for partial-shipment WIP mass balance
        $primaryCutTypes = $lot->isUnderpants() ? ['cutting'] : ['body'];
        $primaryCutRows = $lot->cuttingRows->whereIn('cutting_type', $primaryCutTypes);
        $cutPiecesTotal = (int) (string) Decimal::sum(
            $primaryCutRows->map(fn ($r): string => CuttingQuantity::pieces($r))
        );

        $rejectedPiecesTotal = (int) $sewingRows->sum('qc_phase_1_rejected_pieces')
            + (int) $sewingRows->sum('qc_phase_2_rejected_pieces')
            + (int) $sewingRows->filter(fn ($r): bool => ! in_array($r->job?->current_step, ['qc_phase_1', 'qc_phase_2'], true))->sum('rejected_pieces')
            + (int) $packingRows->sum('rejected_pieces');

        $accountedPieces = $cutPiecesTotal > 0
            ? min($cutPiecesTotal, $finishedPieces + $rejectedPiecesTotal)
            : $finishedPieces;

        $wipPieces = (! $lot->is_dispatched && $finishedPieces > 0 && $cutPiecesTotal > $accountedPieces)
            ? ($cutPiecesTotal - $accountedPieces)
            : 0;

        // Cohort ratio: fraction of cut pieces that belong to the completed (+ rejected) shipment vs still in active WIP
        $cohortRatio = ($finishedPieces > 0 && $cutPiecesTotal > 0 && ! $lot->is_dispatched)
            ? Decimal::of($accountedPieces)->dividedBy($cutPiecesTotal, 8, RoundingMode::HalfUp)
            : Decimal::of('1');

        // 2. Raw Material: Yarn or Market Rolls (Gross & Consumed)
        $yarnGrossCost = '0';
        $yarnAdditionalGrossCost = '0.00';
        $yarnAdditionalItems = [];
        $yarnDetails = [];
        $marketFabricGrossCost = '0';
        $marketFabricConsumedCost = '0';
        $marketFabricDetails = [];
        $remainingFabricDetails = [];
        $remainingFabricValue = '0';
        $knittingJob = $lot->knittingJob;

        $fabricConsumedCutRows = $lot->cuttingRows->whereIn('cutting_type', ['body', 'cutting', 'rib']);

        if ($lot->fabric_source === 'market_purchase') {
            $rolls = $lot->returnedRolls()->with('color')->get();
            $cutRowsByRoll = $fabricConsumedCutRows->groupBy('roll_id');
            $totalMarketKg = '0';

            foreach ($rolls as $roll) {
                $qty = (string) ($roll->weight_kg ?? '0');
                $totalMarketKg = (string) Decimal::of($totalMarketKg)->plus($qty);
                $price = $roll->purchase_price_per_kg;

                if (! $price || Decimal::of($price)->isZero()) {
                    $missingRates[] = 'Purchase price per kg for Roll '.$roll->number;
                    $grossLineCost = '0';
                    $consumedLineCost = '0';
                    $remLineKg = $qty;
                } else {
                    $grossLineCost = Decimal::scale(Decimal::of($qty)->multipliedBy($price), 2);
                    if ($fabricConsumedCutRows->isNotEmpty()) {
                        $rollCuts = $cutRowsByRoll->get($roll->id, collect());
                        $usedKg = Decimal::of(Decimal::sum($rollCuts->pluck('roll_weight_kg')))
                            ->minus(Decimal::sum($rollCuts->pluck('remaining_fabric_kg')));
                        if ($usedKg->isNegative()) {
                            $usedKg = Decimal::of('0');
                        }
                        if ($usedKg->isGreaterThan($qty)) {
                            $usedKg = Decimal::of($qty);
                        }
                        $remDecimal = Decimal::of($qty)->minus($usedKg);
                        $remLineKg = Decimal::scale($remDecimal);
                        $consumedLineCost = Decimal::scale($usedKg->multipliedBy($price), 2);
                    } else {
                        $remLineKg = $finishedPieces > 0 ? '0' : $qty;
                        $consumedLineCost = $grossLineCost;
                    }
                }

                $marketFabricGrossCost = Decimal::scale(Decimal::of($marketFabricGrossCost)->plus($grossLineCost), 2);
                $marketFabricConsumedCost = Decimal::scale(Decimal::of($marketFabricConsumedCost)->plus($consumedLineCost), 2);

                $marketFabricDetails[] = [
                    'roll_number' => $roll->number,
                    'color' => $roll->color?->name ?? 'Unknown',
                    'dia' => $roll->dia,
                    'weight_kg' => $qty,
                    'remaining_kg' => $remLineKg,
                    'price_per_kg' => $price ?? '0',
                    'gross_cost' => $grossLineCost,
                    'cost' => $consumedLineCost,
                ];
            }

            // Fallback if lot did not itemize per-roll IDs on cutting rows
            if ($fabricConsumedCutRows->isNotEmpty() && Decimal::of($marketFabricConsumedCost)->isZero() && Decimal::of($marketFabricGrossCost)->isPositive() && Decimal::of($totalMarketKg)->isPositive()) {
                $totalCutUsedKg = Decimal::of(Decimal::sum($fabricConsumedCutRows->pluck('roll_weight_kg')))
                    ->minus(Decimal::sum($fabricConsumedCutRows->pluck('remaining_fabric_kg')));
                if ($totalCutUsedKg->isPositive()) {
                    $ratio = $totalCutUsedKg->isGreaterThan($totalMarketKg)
                        ? Decimal::of('1')
                        : $totalCutUsedKg->dividedBy($totalMarketKg, 8, RoundingMode::HalfUp);
                    $marketFabricConsumedCost = Decimal::scale(Decimal::of($marketFabricGrossCost)->multipliedBy($ratio), 2);
                }
            }

            if ($finishedPieces > 0) {
                $remVal = Decimal::of($marketFabricGrossCost)->minus($marketFabricConsumedCost);
                if ($remVal->isPositive()) {
                    $remainingFabricValue = Decimal::scale($remVal, 2);
                    $remainingKgTotal = Decimal::sum(collect($marketFabricDetails)->pluck('remaining_kg'));
                    $remainingFabricDetails[] = [
                        'stage' => 'market_rolls',
                        'label' => 'মার্কেট রোল মজুদ · Uncut Market Fabric',
                        'weight_kg' => $remainingKgTotal,
                        'value' => $remainingFabricValue,
                    ];
                }
            } else {
                $marketFabricConsumedCost = $marketFabricGrossCost;
            }
        } elseif ($lot->isMergedDyeing()) {
            $sources = $lot->dyeingJobs->flatMap->sources;
            foreach ($sources as $source) {
                $sourceLot = $source->sourceLot;
                $sourceKnitting = $sourceLot?->knittingJob;
                if (! $sourceKnitting) {
                    continue;
                }
                $diaRow = $sourceKnitting->diaRows->firstWhere('dia', $source->dia);
                if (! $diaRow || ! Decimal::of($diaRow->output_fabric_kg ?? '0')->isPositive()) {
                    continue;
                }
                $outputKg = $diaRow->output_fabric_kg;
                $contributedKg = $source->given_fabric_kg ?? '0';
                $isFullDia = Decimal::of($contributedKg)->isEqualTo($outputKg);

                foreach ($diaRow->yarnLines as $line) {
                    $yarn = $line->yarn;
                    $price = $yarn?->price_per_kg;
                    $rawQty = $line->quantity_kg ?? '0';
                    $qty = $isFullDia
                        ? Decimal::scale($rawQty)
                        : Decimal::scale(Decimal::of($rawQty)->multipliedBy($contributedKg)->dividedBy($outputKg, 6, RoundingMode::HalfUp));

                    if (! $price || Decimal::of($price)->isZero()) {
                        $missingRates[] = 'Yarn price for '.($yarn->name ?? 'DIA '.$diaRow->dia);
                        $lineCost = '0';
                    } else {
                        $lineCost = Decimal::scale(Decimal::of($qty)->multipliedBy($price), 2);
                    }

                    $lineAddCost = self::yarnAdditionalCostForQuantity($yarn, $qty, $yarnAdditionalItems);
                    $yarnAdditionalGrossCost = Decimal::scale(Decimal::of($yarnAdditionalGrossCost)->plus($lineAddCost), 2);
                    $yarnGrossCost = Decimal::scale(Decimal::of($yarnGrossCost)->plus($lineCost)->plus($lineAddCost), 2);

                    $yarnDetails[] = [
                        'source_lot' => $sourceLot->lot_number,
                        'dia' => $diaRow->dia,
                        'yarn_id' => $yarn?->id,
                        'yarn_name' => $yarn?->name ?? 'Unknown Yarn',
                        'yarn_type' => $yarn?->yarn_type ?? '',
                        'quantity_kg' => $qty,
                        'price_per_kg' => $price ?? '0',
                        'additional_cost' => $lineAddCost,
                        'cost' => Decimal::scale(Decimal::of($lineCost)->plus($lineAddCost), 2),
                    ];
                }
            }
        } elseif ($knittingJob) {
            foreach ($knittingJob->diaRows as $diaRow) {
                foreach ($diaRow->yarnLines as $line) {
                    $yarn = $line->yarn;
                    $price = $yarn?->price_per_kg;
                    $qty = $line->quantity_kg ?? '0';

                    if (! $price || Decimal::of($price)->isZero()) {
                        $missingRates[] = 'Yarn price for '.($yarn->name ?? 'DIA '.$diaRow->dia);
                        $lineCost = '0';
                    } else {
                        $lineCost = Decimal::scale(Decimal::of($qty)->multipliedBy($price), 2);
                    }

                    $lineAddCost = self::yarnAdditionalCostForQuantity($yarn, $qty, $yarnAdditionalItems);
                    $yarnAdditionalGrossCost = Decimal::scale(Decimal::of($yarnAdditionalGrossCost)->plus($lineAddCost), 2);
                    $yarnGrossCost = Decimal::scale(Decimal::of($yarnGrossCost)->plus($lineCost)->plus($lineAddCost), 2);

                    $yarnDetails[] = [
                        'dia' => $diaRow->dia,
                        'yarn_id' => $yarn?->id,
                        'yarn_name' => $yarn?->name ?? 'Unknown Yarn',
                        'yarn_type' => $yarn?->yarn_type ?? '',
                        'quantity_kg' => $qty,
                        'price_per_kg' => $price ?? '0',
                        'additional_cost' => $lineAddCost,
                        'cost' => Decimal::scale(Decimal::of($lineCost)->plus($lineAddCost), 2),
                    ];
                }
            }
        }

        // 3. Mill Labor: Knitting Cost (Gross)
        $knittingGrossCost = '0';
        $knittingAdditionalGrossCost = '0.00';
        $knittingAdditionalItems = [];
        $knittingDetails = [];
        $knittedOutputKg = '0';

        if ($lot->isMergedDyeing()) {
            $sources = $lot->dyeingJobs->flatMap->sources;
            $sourceJobContributed = [];
            foreach ($sources as $source) {
                $sourceLot = $source->sourceLot;
                $sourceKnitting = $sourceLot?->knittingJob;
                if (! $sourceKnitting) {
                    continue;
                }
                $kRate = $sourceKnitting->rate_per_kg
                    ?: $sourceKnitting->company?->default_knitting_rate_per_kg
                    ?: Setting::getValue('default_knitting_rate_per_kg', '0');

                if (! $kRate || Decimal::of($kRate)->isZero()) {
                    $missingRates[] = 'Knitting rate per kg ('.$sourceKnitting->company?->name.')';
                }

                $weight = (string) ($source->given_fabric_kg ?? '0');
                $knittedOutputKg = (string) Decimal::of($knittedOutputKg)->plus($weight);
                $lineCost = Decimal::scale(Decimal::of($weight)->multipliedBy($kRate ?: '0'), 2);
                $knittingGrossCost = Decimal::scale(Decimal::of($knittingGrossCost)->plus($lineCost), 2);

                $sourceJobContributed[$sourceKnitting->id] ??= ['job' => $sourceKnitting, 'contributed_kg' => '0'];
                $sourceJobContributed[$sourceKnitting->id]['contributed_kg'] = (string) Decimal::of($sourceJobContributed[$sourceKnitting->id]['contributed_kg'])->plus($weight);

                $knittingDetails[] = [
                    'source_lot' => $sourceLot->lot_number,
                    'dia' => $source->dia,
                    'output_kg' => $weight,
                    'rate_per_kg' => $kRate ?: '0',
                    'cost' => $lineCost,
                ];
            }

            foreach ($sourceJobContributed as $entry) {
                $srcJob = $entry['job'];
                $srcTotalOutput = Decimal::sum($srcJob->diaRows->pluck('output_fabric_kg'));
                $srcAddTotal = AdditionalCosts::total($srcJob->additional_costs);
                if (Decimal::of($srcAddTotal)->isPositive()) {
                    $proratedAdd = AdditionalCosts::prorate($srcAddTotal, $entry['contributed_kg'], $srcTotalOutput);
                    $knittingAdditionalGrossCost = Decimal::scale(Decimal::of($knittingAdditionalGrossCost)->plus($proratedAdd), 2);
                    $knittingGrossCost = Decimal::scale(Decimal::of($knittingGrossCost)->plus($proratedAdd), 2);
                    foreach (AdditionalCosts::normalize($srcJob->additional_costs) as $item) {
                        $knittingAdditionalItems[] = [
                            'label' => $item['label'],
                            'amount' => AdditionalCosts::prorate($item['amount'], $entry['contributed_kg'], $srcTotalOutput),
                        ];
                    }
                }
            }
        } elseif ($knittingJob) {
            $kRate = $knittingJob->rate_per_kg
                ?: $knittingJob->company?->default_knitting_rate_per_kg
                ?: Setting::getValue('default_knitting_rate_per_kg', '0');

            if (! $kRate || Decimal::of($kRate)->isZero()) {
                $missingRates[] = 'Knitting rate per kg ('.$knittingJob->company?->name.')';
            }

            foreach ($knittingJob->diaRows as $diaRow) {
                $weight = (string) ($diaRow->output_fabric_kg ?? '0');
                $knittedOutputKg = (string) Decimal::of($knittedOutputKg)->plus($weight);
                $lineCost = Decimal::scale(Decimal::of($weight)->multipliedBy($kRate ?: '0'), 2);
                $knittingGrossCost = Decimal::scale(Decimal::of($knittingGrossCost)->plus($lineCost), 2);

                $knittingDetails[] = [
                    'dia' => $diaRow->dia,
                    'output_kg' => $weight,
                    'rate_per_kg' => $kRate ?: '0',
                    'cost' => $lineCost,
                ];
            }

            $kAddTotal = AdditionalCosts::total($knittingJob->additional_costs);
            if (Decimal::of($kAddTotal)->isPositive()) {
                $knittingAdditionalGrossCost = $kAddTotal;
                $knittingGrossCost = Decimal::scale(Decimal::of($knittingGrossCost)->plus($kAddTotal), 2);
                $knittingAdditionalItems = AdditionalCosts::normalize($knittingJob->additional_costs);
            }
        }

        // 4. Mill Labor: Dyeing Cost (Gross) & Remaining Knitted / Dyed Fabric Mass Balance
        $dyeingGrossCost = '0';
        $dyeingAdditionalGrossCost = '0.00';
        $dyeingAdditionalItems = [];
        $dyeingDetails = [];
        $dyeGivenKg = '0';
        $dyeGivenReturnedRowsKg = '0';
        $dyeReturnedKg = '0';

        foreach ($lot->dyeingJobs as $dJob) {
            $dRate = $dJob->rate_per_kg
                ?: $dJob->company?->default_dyeing_rate_per_kg
                ?: Setting::getValue('default_dyeing_rate_per_kg', '0');

            if (! $dRate || Decimal::of($dRate)->isZero()) {
                $missingRates[] = 'Dyeing rate per kg ('.$dJob->company?->name.')';
            }

            foreach ($dJob->colorBlocks as $block) {
                $colorName = $block->color?->name ?? 'Unknown';
                foreach ($block->rows as $dRow) {
                    $givenKg = (string) ($dRow->given_fabric_kg ?? '0');
                    $retKg = (string) ($dRow->returned_fabric_kg ?? '0');
                    $dyeGivenKg = (string) Decimal::of($dyeGivenKg)->plus($givenKg);

                    if (Decimal::of($retKg)->isPositive()) {
                        $dyeGivenReturnedRowsKg = (string) Decimal::of($dyeGivenReturnedRowsKg)->plus($givenKg);
                        $dyeReturnedKg = (string) Decimal::of($dyeReturnedKg)->plus($retKg);
                    }

                    $chargeWeight = $dRow->returned_fabric_kg ?? $dRow->given_fabric_kg ?? '0';
                    $lineCost = Decimal::scale(Decimal::of($chargeWeight)->multipliedBy($dRate ?: '0'), 2);
                    $dyeingGrossCost = Decimal::scale(Decimal::of($dyeingGrossCost)->plus($lineCost), 2);

                    $dyeingDetails[] = [
                        'color' => $colorName,
                        'dia' => $dRow->dia,
                        'returned_kg' => $retKg,
                        'given_kg' => $givenKg,
                        'rate_per_kg' => $dRate ?: '0',
                        'cost' => $lineCost,
                    ];
                }
            }

            $dAddTotal = AdditionalCosts::total($dJob->additional_costs);
            if (Decimal::of($dAddTotal)->isPositive()) {
                $dyeingAdditionalGrossCost = Decimal::scale(Decimal::of($dyeingAdditionalGrossCost)->plus($dAddTotal), 2);
                $dyeingGrossCost = Decimal::scale(Decimal::of($dyeingGrossCost)->plus($dAddTotal), 2);
                foreach (AdditionalCosts::normalize($dJob->additional_costs) as $item) {
                    $dyeingAdditionalItems[] = $item;
                }
            }
        }

        // Compute consumed Yarn, Knitting, and Dyeing costs for partial completed shipments
        $yarnConsumedCost = $yarnGrossCost;
        $knittingConsumedCost = $knittingGrossCost;
        $dyeingConsumedCost = $dyeingGrossCost;

        if ($lot->fabric_source !== 'market_purchase' && $finishedPieces > 0) {
            $fKnitUsed = Decimal::of('1');
            if (Decimal::of($knittedOutputKg)->isPositive() && $lot->dyeingJobs->isNotEmpty()) {
                $fKnitUsed = Decimal::of($dyeGivenKg)->isGreaterThanOrEqualTo($knittedOutputKg)
                    ? Decimal::of('1')
                    : Decimal::of($dyeGivenKg)->dividedBy($knittedOutputKg, 8, RoundingMode::HalfUp);

                $remKnitKg = Decimal::of($knittedOutputKg)->minus($dyeGivenKg);
                if ($remKnitKg->isPositive()) {
                    $remKnitVal = Decimal::scale(
                        Decimal::of($yarnGrossCost)->plus($knittingGrossCost)->multipliedBy(Decimal::of('1')->minus($fKnitUsed)),
                        2
                    );
                    $remainingFabricDetails[] = [
                        'stage' => 'knitting',
                        'label' => 'নিটিং গ্রে কাপড় মজুদ · Remaining Knitted Fabric',
                        'weight_kg' => Decimal::scale($remKnitKg),
                        'value' => $remKnitVal,
                    ];
                }
            }

            $fDyeReturned = Decimal::of('1');
            if (Decimal::of($dyeGivenKg)->isPositive() && Decimal::of($dyeGivenReturnedRowsKg)->isPositive() && Decimal::of($dyeGivenReturnedRowsKg)->isLessThan($dyeGivenKg)) {
                $fDyeReturned = Decimal::of($dyeGivenReturnedRowsKg)->dividedBy($dyeGivenKg, 8, RoundingMode::HalfUp);
            }

            $fCutUsed = Decimal::of('1');
            if (Decimal::of($dyeReturnedKg)->isPositive() && $fabricConsumedCutRows->isNotEmpty()) {
                $cutConsumedKg = Decimal::of(Decimal::sum($fabricConsumedCutRows->pluck('roll_weight_kg')))
                    ->minus(Decimal::sum($fabricConsumedCutRows->pluck('remaining_fabric_kg')));
                if ($cutConsumedKg->isNegative()) {
                    $cutConsumedKg = Decimal::of('0');
                }
                $fCutUsed = $cutConsumedKg->isGreaterThanOrEqualTo($dyeReturnedKg)
                    ? Decimal::of('1')
                    : $cutConsumedKg->dividedBy($dyeReturnedKg, 8, RoundingMode::HalfUp);

                $remDyeKg = Decimal::of($dyeReturnedKg)->minus($cutConsumedKg);
                if ($remDyeKg->isPositive()) {
                    $dyedPoolVal = Decimal::of($yarnGrossCost)->plus($knittingGrossCost)
                        ->multipliedBy($fKnitUsed)->multipliedBy($fDyeReturned)
                        ->plus(Decimal::of($dyeingGrossCost)->multipliedBy($fDyeReturned));
                    $remDyeVal = Decimal::scale($dyedPoolVal->multipliedBy(Decimal::of('1')->minus($fCutUsed)), 2);
                    $remainingFabricDetails[] = [
                        'stage' => 'dyeing',
                        'label' => 'ডাইং কাপড় মজুদ · Remaining Dyed Fabric',
                        'weight_kg' => Decimal::scale($remDyeKg),
                        'value' => $remDyeVal,
                    ];
                }
            }

            $fYkToCut = $fKnitUsed->multipliedBy($fDyeReturned)->multipliedBy($fCutUsed);
            $fDyeToCut = $fDyeReturned->multipliedBy($fCutUsed);

            $yarnConsumedCost = Decimal::scale(Decimal::of($yarnGrossCost)->multipliedBy($fYkToCut), 2);
            $knittingConsumedCost = Decimal::scale(Decimal::of($knittingGrossCost)->multipliedBy($fYkToCut), 2);
            $dyeingConsumedCost = Decimal::scale(Decimal::of($dyeingGrossCost)->multipliedBy($fDyeToCut), 2);

            $remainingFabricValue = Decimal::scale(
                Decimal::of($yarnGrossCost)->minus($yarnConsumedCost)
                    ->plus(Decimal::of($knittingGrossCost)->minus($knittingConsumedCost))
                    ->plus(Decimal::of($dyeingGrossCost)->minus($dyeingConsumedCost)),
                2
            );
        }

        // Apply WIP cohort ratio so un-rejected pieces still in sewing WIP don't inflate partial-shipment unit cost
        $yarnCost = Decimal::scale(Decimal::of($yarnConsumedCost)->multipliedBy($cohortRatio), 2);
        $marketFabricCost = Decimal::scale(Decimal::of($marketFabricConsumedCost)->multipliedBy($cohortRatio), 2);
        $knittingCost = Decimal::scale(Decimal::of($knittingConsumedCost)->multipliedBy($cohortRatio), 2);
        $dyeingCost = Decimal::scale(Decimal::of($dyeingConsumedCost)->multipliedBy($cohortRatio), 2);

        // 5. Factory Labor: Cutting Cost (per-job step rate + prorated job additional costs)
        $cuttingGrossCost = '0';
        $cuttingAdditionalGrossCost = '0.00';
        $cuttingAdditionalItems = [];
        $cuttingDetails = [];
        $cuttingRates = Setting::getValue('cutting_rates', ['body' => '0', 'cutting' => '0', 'neck' => '0', 'rib' => '0']);

        $cuttingRowsGrouped = $lot->cuttingRows->groupBy(fn ($r) => $r->job?->cutting_type ?? 'body');
        foreach (['body', 'cutting', 'neck', 'rib'] as $cType) {
            $rows = $cuttingRowsGrouped->get($cType, collect());
            if ($rows->isEmpty()) {
                continue;
            }

            $defaultTypeRate = $cuttingRates[$cType] ?? ($cType === 'cutting' ? ($cuttingRates['body'] ?? '0') : '0');
            $totalDozens = '0';
            $typeCost = '0.00';
            $lastRate = '0';
            $hasMissingRate = false;

            foreach ($rows->groupBy('cutting_job_id') as $jobRows) {
                $job = $jobRows->first()?->job;
                $jobDozens = Decimal::sum($jobRows->pluck('dozens'));
                $totalDozens = (string) Decimal::of($totalDozens)->plus($jobDozens);

                $rate = ($job?->rate_per_dozen !== null && Decimal::of((string) $job->rate_per_dozen)->isPositive())
                    ? (string) $job->rate_per_dozen
                    : (string) $defaultTypeRate;

                if (! $rate || Decimal::of($rate)->isZero()) {
                    $hasMissingRate = true;
                } else {
                    $lastRate = $rate;
                }

                $jobLaborCost = Decimal::scale(Decimal::of($jobDozens)->multipliedBy($rate ?: '0'), 2);
                $typeCost = Decimal::scale(Decimal::of($typeCost)->plus($jobLaborCost), 2);
                $cuttingGrossCost = Decimal::scale(Decimal::of($cuttingGrossCost)->plus($jobLaborCost), 2);

                if ($job) {
                    $jobAddTotal = AdditionalCosts::total($job->additional_costs);
                    if (Decimal::of($jobAddTotal)->isPositive()) {
                        $allJobDozens = Decimal::sum($job->rows->pluck('dozens'));
                        $allJobWeight = Decimal::sum($job->rows->pluck('roll_weight_kg'));
                        $lotJobWeight = Decimal::sum($jobRows->pluck('roll_weight_kg'));
                        $num = Decimal::of($allJobDozens)->isPositive() ? $jobDozens : $lotJobWeight;
                        $den = Decimal::of($allJobDozens)->isPositive() ? $allJobDozens : $allJobWeight;
                        $proratedAdd = Decimal::of($den)->isPositive()
                            ? AdditionalCosts::prorate($jobAddTotal, $num, $den)
                            : $jobAddTotal;
                        $cuttingAdditionalGrossCost = Decimal::scale(Decimal::of($cuttingAdditionalGrossCost)->plus($proratedAdd), 2);
                        $cuttingGrossCost = Decimal::scale(Decimal::of($cuttingGrossCost)->plus($proratedAdd), 2);
                        foreach (AdditionalCosts::normalize($job->additional_costs) as $item) {
                            $cuttingAdditionalItems[] = [
                                'label' => ucfirst($cType).': '.$item['label'],
                                'amount' => Decimal::of($den)->isPositive() ? AdditionalCosts::prorate($item['amount'], $num, $den) : $item['amount'],
                            ];
                        }
                    }
                }
            }

            if ($hasMissingRate) {
                $missingRates[] = ucfirst($cType).' cutting rate per dozen';
            }

            $cuttingDetails[$cType] = [
                'type' => $cType,
                'dozens' => Decimal::scale($totalDozens),
                'pieces' => (string) Decimal::of($totalDozens)->multipliedBy(12),
                'rate_per_dozen' => $lastRate ?: '0',
                'cost' => $typeCost,
            ];
        }
        $cuttingCost = Decimal::scale(Decimal::of($cuttingGrossCost)->multipliedBy($cohortRatio), 2);

        // 6. Factory Labor: Sewing Cost (per-job step rate + prorated job additional costs)
        $sewingGrossCost = '0';
        $sewingCost = '0';
        $sewingAdditionalGrossCost = '0.00';
        $sewingAdditionalItems = [];
        $sewingDetails = [];
        $sewingRates = Setting::getValue('sewing_rates', [
            'fold' => '0', 'lock' => '0', 'down' => '0', 'neck_join' => '0',
            'neck_finishing' => '0', 'qc_phase_1' => '0', 'iron' => '0', 'qc_phase_2' => '0',
        ]);

        if ($lot->isUnderpants()) {
            $underpantsSteps = [];
            foreach (UnderpantsSewingConfig::allSubSteps() as $s) {
                $underpantsSteps[$s['key']] = [
                    'label' => $s['label'],
                    'rate' => $s['rate'] ?? '0',
                ];
            }
            $underpantsSteps['qc_phase_1'] = ['label' => 'QC Phase 1', 'rate' => $sewingRates['qc_phase_1'] ?? '0'];
            $underpantsSteps['iron'] = ['label' => 'Iron', 'rate' => $sewingRates['iron'] ?? '0'];
            $underpantsSteps['qc_phase_2'] = ['label' => 'QC Phase 2', 'rate' => $sewingRates['qc_phase_2'] ?? '0'];
            $sewingSteps = $underpantsSteps;
        } else {
            $sewingSteps = [
                'fold' => ['label' => 'Fold', 'rate' => $sewingRates['fold'] ?? '0'],
                'lock' => ['label' => 'Lock', 'rate' => $sewingRates['lock'] ?? '0'],
                'down' => ['label' => 'Down', 'rate' => $sewingRates['down'] ?? '0'],
                'neck_join' => ['label' => 'Neck Join', 'rate' => $sewingRates['neck_join'] ?? '0'],
                'neck_finishing' => ['label' => 'Neck Finishing', 'rate' => $sewingRates['neck_finishing'] ?? '0'],
                'qc_phase_1' => ['label' => 'QC Phase 1', 'rate' => $sewingRates['qc_phase_1'] ?? '0'],
                'iron' => ['label' => 'Iron', 'rate' => $sewingRates['iron'] ?? '0'],
                'qc_phase_2' => ['label' => 'QC Phase 2', 'rate' => $sewingRates['qc_phase_2'] ?? '0'],
            ];
        }

        foreach ($sewingSteps as $stepKey => $stepMeta) {
            $stepLabel = $stepMeta['label'];
            $defaultRate = $stepMeta['rate'] ?? '0';
            $colDozens = $stepKey.'_dozens';
            $colPieces = $stepKey.'_pieces';

            $totalPieces = Decimal::sum(
                $sewingRows->map(function ($r) use ($stepKey, $colDozens, $colPieces): string {
                    return self::extractSewingStepPieces($r, $stepKey, $colDozens, $colPieces);
                })
            );

            if (Decimal::of($totalPieces)->isZero()) {
                continue;
            }

            $effectivePieces = ($wipPieces > 0 && Decimal::of($totalPieces)->isGreaterThan($accountedPieces))
                ? (string) $accountedPieces
                : $totalPieces;
            $effectiveDozens = CuttingQuantity::dozens($effectivePieces);
            $effectiveFraction = Decimal::of($totalPieces)->isPositive()
                ? Decimal::of($effectivePieces)->dividedBy($totalPieces, 8, RoundingMode::HalfUp)
                : Decimal::of('1');

            $grossStepCost = '0.00';
            $stepCost = '0.00';
            $lastRate = '0';
            $hasMissingRate = false;

            foreach ($sewingRows->groupBy('sewing_job_id') as $jobRows) {
                $jobStepPieces = Decimal::sum(
                    $jobRows->map(fn ($r): string => self::extractSewingStepPieces($r, $stepKey, $colDozens, $colPieces))
                );
                if (Decimal::of($jobStepPieces)->isZero()) {
                    continue;
                }

                $job = $jobRows->first()?->job;
                $jobRate = ($job?->current_step === $stepKey && $job->rate_per_dozen !== null && Decimal::of((string) $job->rate_per_dozen)->isPositive())
                    ? (string) $job->rate_per_dozen
                    : null;
                $rate = $jobRate ?: ($sewingRates[$stepKey] ?? $defaultRate);

                if (! $rate || Decimal::of($rate)->isZero()) {
                    $hasMissingRate = true;
                } else {
                    $lastRate = (string) $rate;
                }

                $jobGrossDozens = CuttingQuantity::dozens($jobStepPieces);
                $jobGrossCost = Decimal::scale(Decimal::of($jobGrossDozens)->multipliedBy($rate ?: '0'), 2);
                $jobEffCost = Decimal::scale(Decimal::of($jobGrossCost)->multipliedBy($effectiveFraction), 2);

                $grossStepCost = Decimal::scale(Decimal::of($grossStepCost)->plus($jobGrossCost), 2);
                $stepCost = Decimal::scale(Decimal::of($stepCost)->plus($jobEffCost), 2);
            }

            if ($hasMissingRate) {
                $missingRates[] = $stepLabel.' sewing rate per dozen';
            }

            $sewingGrossCost = Decimal::scale(Decimal::of($sewingGrossCost)->plus($grossStepCost), 2);
            $sewingCost = Decimal::scale(Decimal::of($sewingCost)->plus($stepCost), 2);

            $sewingDetails[$stepKey] = [
                'step' => $stepKey,
                'label' => $stepLabel,
                'pieces' => $effectivePieces,
                'gross_pieces' => $totalPieces,
                'dozens' => $effectiveDozens,
                'rate_per_dozen' => $lastRate ?: '0',
                'gross_cost' => $grossStepCost,
                'cost' => $stepCost,
            ];
        }

        // Prorate additional costs from sewing/iron/QC jobs across lots in each job
        foreach ($sewingRows->groupBy('sewing_job_id') as $jobRows) {
            $job = $jobRows->first()?->job;
            if (! $job) {
                continue;
            }
            $jobAddTotal = AdditionalCosts::total($job->additional_costs);
            if (! Decimal::of($jobAddTotal)->isPositive()) {
                continue;
            }
            $stepKey = (string) ($job->current_step ?: 'fold');
            $lotJobPieces = Decimal::sum(
                $jobRows->map(fn ($r): string => self::extractSewingStepPieces($r, $stepKey, $stepKey.'_dozens', $stepKey.'_pieces'))
            );
            $allJobPieces = Decimal::sum(
                $job->rows->map(fn ($r): string => self::extractSewingStepPieces($r, $stepKey, $stepKey.'_dozens', $stepKey.'_pieces'))
            );
            $proratedAdd = Decimal::of($allJobPieces)->isPositive()
                ? AdditionalCosts::prorate($jobAddTotal, $lotJobPieces, $allJobPieces)
                : $jobAddTotal;
            $effectiveAdd = Decimal::scale(Decimal::of($proratedAdd)->multipliedBy($cohortRatio), 2);
            $sewingAdditionalGrossCost = Decimal::scale(Decimal::of($sewingAdditionalGrossCost)->plus($proratedAdd), 2);
            $sewingGrossCost = Decimal::scale(Decimal::of($sewingGrossCost)->plus($proratedAdd), 2);
            $sewingCost = Decimal::scale(Decimal::of($sewingCost)->plus($effectiveAdd), 2);
            $stepTitle = strtoupper(str_replace('_', ' ', $stepKey));
            foreach (AdditionalCosts::normalize($job->additional_costs) as $item) {
                $sewingAdditionalItems[] = [
                    'label' => $stepTitle.': '.$item['label'],
                    'amount' => Decimal::of($allJobPieces)->isPositive() ? AdditionalCosts::prorate($item['amount'], $lotJobPieces, $allJobPieces) : $item['amount'],
                ];
            }
        }

        // 7. Direct Trim: Sewing Thread Cost (optional; can be managed via lot-specific expenses)
        $threadRate = $lot->thread_cost_per_dozen
            ?: Setting::getValue('thread_cost_per_dozen', '0');

        $threadCost = Decimal::scale(Decimal::of($finishedDozens)->multipliedBy($threadRate ?: '0'), 2);

        // 8. Direct Packaging: Poly, Stickers, Packets (uses lot-assigned materials & ratio when set, fallback to active defaults)
        $packingCost = '0';
        $packingDetails = [];

        if ($packingRows->isNotEmpty()) {
            $packedPackets = (int) $packingRows->sum('packets');
            $lotMaterials = $lot->packingMaterials;

            if ($lotMaterials->isNotEmpty()) {
                foreach ($lotMaterials as $mat) {
                    $mRate = $mat->cost_per_unit ?? '0';
                    if (Decimal::of($mRate)->isZero()) {
                        $missingRates[] = $mat->name.' unit cost';
                    }

                    $matQty = (float) ($mat->material_qty ?? 1);
                    $perPcs = max(1, (int) ($mat->per_pieces ?? 1));

                    if ($mat->category === 'packet_material' && $perPcs === 1 && abs($matQty - 1.0) < 0.0001) {
                        $neededUnits = $packedPackets;
                    } elseif ($mat->category === 'size_sticker' && $mat->size_code) {
                        $sizePcs = (int) $packingRows->where('size', $mat->size_code)->sum('total_pieces');
                        $neededUnits = (int) ceil(($sizePcs * $matQty) / $perPcs);
                    } else {
                        $neededUnits = (int) ceil(($packedPieces * $matQty) / $perPcs);
                    }

                    if ($neededUnits <= 0) {
                        continue;
                    }

                    $cost = Decimal::scale(Decimal::of($neededUnits)->multipliedBy($mRate), 2);
                    $packingCost = Decimal::scale(Decimal::of($packingCost)->plus($cost), 2);
                    $packingDetails[] = [
                        'item' => $mat->name,
                        'category' => $mat->category,
                        'quantity' => $neededUnits,
                        'unit_cost' => $mRate,
                        'cost' => $cost,
                    ];
                }
            } else {
                $activeMaterials = PackingMaterial::where('is_active', true)->get();
                $polyBag = $activeMaterials->firstWhere('category', 'poly_bag');
                $packetBag = $activeMaterials->firstWhere('category', 'packet_material');
                $otherStickers = $activeMaterials->where('category', 'other_sticker');

                if ($polyBag) {
                    $polyRate = $polyBag->cost_per_unit ?? '0';
                    if (Decimal::of($polyRate)->isZero()) {
                        $missingRates[] = 'Poly bag unit cost';
                    }
                    $cost = Decimal::scale(Decimal::of($packedPieces)->multipliedBy($polyRate), 2);
                    $packingCost = Decimal::scale(Decimal::of($packingCost)->plus($cost), 2);
                    $packingDetails[] = [
                        'item' => $polyBag->name,
                        'category' => 'poly_bag',
                        'quantity' => $packedPieces,
                        'unit_cost' => $polyRate,
                        'cost' => $cost,
                    ];
                }

                if ($packetBag) {
                    $pRate = $packetBag->cost_per_unit ?? '0';
                    if (Decimal::of($pRate)->isZero()) {
                        $missingRates[] = 'Packet material unit cost';
                    }
                    $cost = Decimal::scale(Decimal::of($packedPackets)->multipliedBy($pRate), 2);
                    $packingCost = Decimal::scale(Decimal::of($packingCost)->plus($cost), 2);
                    $packingDetails[] = [
                        'item' => $packetBag->name,
                        'category' => 'packet_material',
                        'quantity' => $packedPackets,
                        'unit_cost' => $pRate,
                        'cost' => $cost,
                    ];
                }

                if ($activeMaterials->contains('category', 'size_sticker')) {
                    foreach ($packingRows->groupBy('size') as $sizeCode => $sRows) {
                        $sPieces = $sRows->sum('total_pieces');
                        $sizeSticker = $activeMaterials->first(fn ($m) => $m->category === 'size_sticker' && $m->size_code === $sizeCode)
                            ?: $activeMaterials->firstWhere('category', 'size_sticker');

                        $sRate = $sizeSticker?->cost_per_unit ?? '0';
                        if (Decimal::of($sRate)->isZero()) {
                            $missingRates[] = 'Size sticker unit cost'.($sizeCode ? ' ('.$sizeCode.')' : '');
                        }
                        $cost = Decimal::scale(Decimal::of($sPieces)->multipliedBy($sRate), 2);
                        $packingCost = Decimal::scale(Decimal::of($packingCost)->plus($cost), 2);
                        $packingDetails[] = [
                            'item' => ($sizeSticker?->name ?? 'Size Sticker').($sizeCode ? ' ('.$sizeCode.')' : ''),
                            'category' => 'size_sticker',
                            'quantity' => $sPieces,
                            'unit_cost' => $sRate,
                            'cost' => $cost,
                        ];
                    }
                }

                foreach ($otherStickers as $sticker) {
                    $oRate = $sticker->cost_per_unit ?? '0';
                    if (Decimal::of($oRate)->isZero()) {
                        $missingRates[] = $sticker->name.' unit cost';
                    }
                    $cost = Decimal::scale(Decimal::of($packedPieces)->multipliedBy($oRate), 2);
                    $packingCost = Decimal::scale(Decimal::of($packingCost)->plus($cost), 2);
                    $packingDetails[] = [
                        'item' => $sticker->name,
                        'category' => 'other_sticker',
                        'quantity' => $packedPieces,
                        'unit_cost' => $oRate,
                        'cost' => $cost,
                    ];
                }
            }
        }

        // 8b. Packing Job Labor Rate & Additional Costs (prorated across lots in each packing job)
        $packingMaterialsCost = Decimal::scale($packingCost, 2);
        $packingLaborCost = '0.00';
        $packingAdditionalCost = '0.00';
        $packingAdditionalItems = [];

        if ($packingRows->isNotEmpty()) {
            foreach ($packingRows->groupBy('packing_job_id') as $jobRows) {
                $pJob = $jobRows->first()?->job;
                if (! $pJob) {
                    continue;
                }

                $lotJobPieces = (int) $jobRows->sum('total_pieces');
                if ($lotJobPieces <= 0) {
                    continue;
                }

                if ($pJob->rate_per_dozen !== null && Decimal::of((string) $pJob->rate_per_dozen)->isPositive()) {
                    $lotJobDozens = CuttingQuantity::dozens((string) $lotJobPieces);
                    $jobLabor = Decimal::scale(Decimal::of($lotJobDozens)->multipliedBy((string) $pJob->rate_per_dozen), 2);
                    $packingLaborCost = Decimal::scale(Decimal::of($packingLaborCost)->plus($jobLabor), 2);
                }

                $pAddTotal = AdditionalCosts::total($pJob->additional_costs);
                if (Decimal::of($pAddTotal)->isPositive()) {
                    $allJobPieces = (int) $pJob->rows->sum('total_pieces');
                    $proratedAdd = $allJobPieces > 0
                        ? AdditionalCosts::prorate($pAddTotal, $lotJobPieces, $allJobPieces)
                        : $pAddTotal;
                    $packingAdditionalCost = Decimal::scale(Decimal::of($packingAdditionalCost)->plus($proratedAdd), 2);
                    foreach (AdditionalCosts::normalize($pJob->additional_costs) as $item) {
                        $packingAdditionalItems[] = [
                            'label' => $item['label'],
                            'amount' => $allJobPieces > 0 ? AdditionalCosts::prorate($item['amount'], $lotJobPieces, $allJobPieces) : $item['amount'],
                        ];
                    }
                }
            }
        }

        $packingCost = Decimal::scale(
            Decimal::of($packingMaterialsCost)->plus($packingLaborCost)->plus($packingAdditionalCost),
            2
        );

        // 9. Carrying & Logistics Cost (optional; can be managed via lot-specific expenses)
        $carryingRate = $lot->carrying_cost_per_dozen
            ?: Setting::getValue('carrying_cost_per_dozen', '0');

        $carryingCost = Decimal::scale(Decimal::of($finishedDozens)->multipliedBy($carryingRate ?: '0'), 2);

        // 10. Allocated Overhead / Shared Expenses (Multi-month per-piece from first cutting date + Direct Lot Expenses)
        $directExpenses = Decimal::scale(
            Decimal::sum($lot->expenses->where('allocation_method', 'lot_specific')->pluck('amount')),
            2
        );
        // Backwards compatibility if any lot_id-linked expense had another method
        if (Decimal::of($directExpenses)->isZero() && $lot->expenses->isNotEmpty()) {
            $directExpenses = Decimal::scale(Decimal::sum($lot->expenses->pluck('amount')), 2);
        }

        $allocatedExpenses = self::calculateAllocatedExpenses($lot, $cohortRatio);
        $totalOverhead = Decimal::scale(Decimal::of($directExpenses)->plus($allocatedExpenses['amount']), 2);

        // WIP Inventory Value (cost of cut & sewn garments still active on sewing floor, not rejected)
        $wipValue = Decimal::scale(
            Decimal::of($yarnConsumedCost)->minus($yarnCost)
                ->plus(Decimal::of($marketFabricConsumedCost)->minus($marketFabricCost))
                ->plus(Decimal::of($knittingConsumedCost)->minus($knittingCost))
                ->plus(Decimal::of($dyeingConsumedCost)->minus($dyeingCost))
                ->plus(Decimal::of($cuttingGrossCost)->minus($cuttingCost))
                ->plus(Decimal::of($sewingGrossCost)->minus($sewingCost))
                ->plus(Decimal::of($allocatedExpenses['gross_amount'])->minus($allocatedExpenses['amount'])),
            2
        );

        // Gross cumulative spend on the lot
        $grossLotSpend = Decimal::sum([
            $yarnGrossCost,
            $marketFabricGrossCost,
            $knittingGrossCost,
            $dyeingGrossCost,
            $cuttingGrossCost,
            $sewingGrossCost,
            $threadCost,
            $packingCost,
            $carryingCost,
            $directExpenses,
            $allocatedExpenses['gross_amount'],
        ]);

        // Net Production Cost of Completed Goods
        $totalCost = Decimal::sum([
            $yarnCost,
            $marketFabricCost,
            $knittingCost,
            $dyeingCost,
            $cuttingCost,
            $sewingCost,
            $threadCost,
            $packingCost,
            $carryingCost,
            $totalOverhead,
        ]);

        $costPerDozen = Decimal::of($finishedDozens)->isPositive()
            ? Decimal::scale(Decimal::of($totalCost)->dividedBy($finishedDozens, 6, RoundingMode::HalfUp), 2)
            : null;

        $costPerPiece = $finishedPieces > 0
            ? Decimal::scale(Decimal::of($totalCost)->dividedBy($finishedPieces, 6, RoundingMode::HalfUp), 2)
            : null;

        $missingRates = array_values(array_unique($missingRates));

        return [
            'lot_id' => $lot->id,
            'lot_number' => $lot->lot_number,
            'current_stage' => $lot->current_stage,
            'is_complete' => empty($missingRates),
            'missing_rates' => $missingRates,
            'cut_pieces' => $cutPiecesTotal,
            'rejected_pieces' => $rejectedPiecesTotal,
            'wip_pieces' => $wipPieces,
            'finished_pieces' => $finishedPieces,
            'finished_dozens' => $finishedDozens,
            'gross_lot_spend' => Decimal::scale($grossLotSpend, 2),
            'remaining_fabric_value' => $remainingFabricValue,
            'remaining_fabric_details' => $remainingFabricDetails,
            'wip_value' => $wipValue,
            'total_cost' => Decimal::scale($totalCost, 2),
            'cost_per_dozen' => $costPerDozen,
            'cost_per_piece' => $costPerPiece,
            'components' => [
                'yarn' => [
                    'label' => 'Raw Yarn',
                    'gross_cost' => $yarnGrossCost,
                    'cost' => $yarnCost,
                    'additional_gross_cost' => $yarnAdditionalGrossCost,
                    'additional_items' => $yarnAdditionalItems,
                    'details' => $yarnDetails,
                ],
                'market_fabric' => [
                    'label' => 'Market Purchased Ready Fabric',
                    'gross_cost' => $marketFabricGrossCost,
                    'cost' => $marketFabricCost,
                    'details' => $marketFabricDetails,
                ],
                'knitting' => [
                    'label' => 'Knitting Labor',
                    'gross_cost' => $knittingGrossCost,
                    'cost' => $knittingCost,
                    'additional_gross_cost' => $knittingAdditionalGrossCost,
                    'additional_items' => $knittingAdditionalItems,
                    'details' => $knittingDetails,
                ],
                'dyeing' => [
                    'label' => 'Dyeing Labor',
                    'gross_cost' => $dyeingGrossCost,
                    'cost' => $dyeingCost,
                    'additional_gross_cost' => $dyeingAdditionalGrossCost,
                    'additional_items' => $dyeingAdditionalItems,
                    'details' => $dyeingDetails,
                ],
                'cutting' => [
                    'label' => 'Cutting Labor',
                    'gross_cost' => $cuttingGrossCost,
                    'cost' => $cuttingCost,
                    'additional_gross_cost' => $cuttingAdditionalGrossCost,
                    'additional_items' => $cuttingAdditionalItems,
                    'details' => $cuttingDetails,
                ],
                'sewing' => [
                    'label' => 'Sewing Assembly',
                    'gross_cost' => $sewingGrossCost,
                    'cost' => $sewingCost,
                    'additional_gross_cost' => $sewingAdditionalGrossCost,
                    'additional_items' => $sewingAdditionalItems,
                    'details' => $sewingDetails,
                ],
                'thread' => [
                    'label' => 'Sewing Thread',
                    'cost' => $threadCost,
                    'rate_per_dozen' => $threadRate ?: '0',
                ],
                'packing' => [
                    'label' => 'Packing Materials & Labor',
                    'cost' => $packingCost,
                    'materials_cost' => $packingMaterialsCost,
                    'labor_cost' => $packingLaborCost,
                    'additional_cost' => $packingAdditionalCost,
                    'additional_items' => $packingAdditionalItems,
                    'details' => $packingDetails,
                ],
                'carrying' => [
                    'label' => 'Carrying & Transport',
                    'cost' => $carryingCost,
                    'rate_per_dozen' => $carryingRate ?: '0',
                ],
                'overhead' => [
                    'label' => 'Factory Overhead & Expenses',
                    'cost' => $totalOverhead,
                    'direct' => $directExpenses,
                    'allocated' => $allocatedExpenses['amount'],
                    'gross_allocated' => $allocatedExpenses['gross_amount'],
                    'period_month' => $allocatedExpenses['period_month'],
                    'details' => $allocatedExpenses['details'],
                ],
            ],
            'color_dia_breakdown' => self::buildColorDiaBreakdown($lot, Decimal::scale($totalCost, 2), $finishedDozens),
        ];
    }

    /**
     * Compute factory-wide active piece counts (Sando + Underpants at Cutting -> Packing)
     * for a given YYYY-MM month, returning ['total_pieces' => int, 'by_lot' => array<int, int>].
     * Only lots whose first cutting date (or first factory activity) is <= end of month are included.
     *
     * @return array{total_pieces: int, by_lot: array<int, int>}
     */
    public static function monthlyFactoryPiecePool(string $periodMonth): array
    {
        $start = Carbon::parse($periodMonth.'-01')->startOfMonth()->toDateString();
        $end = Carbon::parse($periodMonth.'-01')->endOfMonth()->toDateString();

        /** @var array<int, array<string, array{cut: int, neck: int, sew: int, pack: int}>> $lotBatchPieces */
        $lotBatchPieces = [];

        $batchKeyFn = fn (int $lotId, ?string $color, int|string|null $dia, ?string $batch): string => $lotId.'|'.strtolower(trim((string) $color)).'|'.(int) $dia.'|'.strtolower(trim((string) $batch));

        // 1. Cutting rows in month (body & cutting primary; neck secondary)
        $cutRows = CuttingJobRoll::with('job:id,cutting_date,cutting_type')
            ->whereIn('cutting_type', ['body', 'cutting', 'neck'])
            ->whereHas('job', fn ($q) => $q->whereBetween('cutting_date', [$start, $end]))
            ->get();

        foreach ($cutRows as $row) {
            $lotId = (int) $row->lot_id;
            if ($lotId <= 0) {
                continue;
            }
            $bKey = $batchKeyFn($lotId, $row->color, $row->dia, $row->batch_number);
            $lotBatchPieces[$lotId][$bKey] ??= ['cut' => 0, 'neck' => 0, 'sew' => 0, 'pack' => 0];
            $pcs = (int) CuttingQuantity::pieces($row);
            if ($row->cutting_type === 'neck') {
                $lotBatchPieces[$lotId][$bKey]['neck'] += $pcs;
            } else {
                $lotBatchPieces[$lotId][$bKey]['cut'] += $pcs;
            }
        }

        // 2. Sewing rows in month (max pieces across steps per batch so multi-step sewing doesn't double count)
        $sewRows = SewingJobRow::with('job:id,sewing_date,current_step')
            ->whereHas('job', fn ($q) => $q->whereBetween('sewing_date', [$start, $end]))
            ->get();

        /** @var array<int, array<string, array<string, int>>> $sewStepSums */
        $sewStepSums = [];
        foreach ($sewRows as $row) {
            $lotId = (int) $row->lot_id;
            if ($lotId <= 0) {
                continue;
            }
            $step = (string) ($row->stage_data['step'] ?? $row->job?->current_step ?? 'fold');
            $bKey = $batchKeyFn($lotId, $row->color, $row->dia, $row->batch_number);
            $pcs = (int) self::extractSewingStepPieces($row, $step, $step.'_dozens', $step.'_pieces');
            $sewStepSums[$lotId][$bKey][$step] = ($sewStepSums[$lotId][$bKey][$step] ?? 0) + $pcs;
        }
        foreach ($sewStepSums as $lotId => $batches) {
            foreach ($batches as $bKey => $steps) {
                $lotBatchPieces[$lotId][$bKey] ??= ['cut' => 0, 'neck' => 0, 'sew' => 0, 'pack' => 0];
                $lotBatchPieces[$lotId][$bKey]['sew'] = max($steps);
            }
        }

        // 3. Packing rows in month
        $packRows = PackingJobRow::with('job:id,packing_date')
            ->whereHas('job', fn ($q) => $q->whereBetween('packing_date', [$start, $end]))
            ->get();

        foreach ($packRows as $row) {
            $lotId = (int) $row->lot_id;
            if ($lotId <= 0) {
                continue;
            }
            $bKey = $batchKeyFn($lotId, $row->color, $row->dia, $row->batch_number);
            $lotBatchPieces[$lotId][$bKey] ??= ['cut' => 0, 'neck' => 0, 'sew' => 0, 'pack' => 0];
            $lotBatchPieces[$lotId][$bKey]['pack'] += (int) $row->total_pieces;
        }

        $byLot = [];
        $totalPieces = 0;

        foreach ($lotBatchPieces as $lotId => $batches) {
            $lotSum = 0;
            foreach ($batches as $counts) {
                $lotSum += max($counts['cut'], $counts['neck'], $counts['sew'], $counts['pack']);
            }
            if ($lotSum > 0) {
                $byLot[$lotId] = $lotSum;
                $totalPieces += $lotSum;
            }
        }

        return [
            'total_pieces' => $totalPieces,
            'by_lot' => $byLot,
        ];
    }

    /**
     * Allocate monthly shared expenses starting from when the lot first enters cutting.
     * Across each active month M, total shared expense of M is divided by total factory active pieces
     * (Sando + Underpants at Cutting -> Packed) and multiplied by this lot's active pieces in M.
     *
     * @return array{amount: string, gross_amount: string, period_month: string, details: array<int, mixed>}
     */
    private static function calculateAllocatedExpenses(Lot $lot, BigDecimal $cohortRatio): array
    {
        // Expense starts ONLY when the lot first goes to cutting (fallback to sewing/packing only if cutting rows weren't logged)
        $firstCuttingDate = $lot->cuttingRows
            ->map(fn ($r) => $r->job?->cutting_date)
            ->filter()
            ->sort()
            ->first();

        $firstSewingDate = $lot->sewingRows
            ->map(fn ($r) => $r->job?->sewing_date)
            ->filter()
            ->sort()
            ->first();

        $firstPackingDate = $lot->packingRows
            ->map(fn ($r) => $r->job?->packing_date)
            ->filter()
            ->sort()
            ->first();

        $firstFactoryDate = $firstCuttingDate ?? $firstSewingDate ?? $firstPackingDate;

        if (! $firstFactoryDate) {
            return ['amount' => '0.00', 'gross_amount' => '0.00', 'period_month' => '', 'details' => []];
        }

        $firstMonth = $firstFactoryDate->format('Y-m');

        // Collect all months >= firstMonth in which this lot had cutting, sewing, or packing work
        $activeMonths = collect()
            ->merge($lot->cuttingRows->map(fn ($r) => $r->job?->cutting_date?->format('Y-m')))
            ->merge($lot->sewingRows->map(fn ($r) => $r->job?->sewing_date?->format('Y-m')))
            ->merge($lot->packingRows->map(fn ($r) => $r->job?->packing_date?->format('Y-m')))
            ->filter(fn (?string $m): bool => $m !== null && $m >= $firstMonth)
            ->unique()
            ->sort()
            ->values();

        if ($activeMonths->isEmpty()) {
            return ['amount' => '0.00', 'gross_amount' => '0.00', 'period_month' => '', 'details' => []];
        }

        $grossAllocatedSum = '0.00';
        $details = [];

        foreach ($activeMonths as $month) {
            $sharedExpenses = FactoryExpense::where('period_month', $month)
                ->where('allocation_method', 'pro_rata_finished_dozens')
                ->whereNull('lot_id')
                ->get();

            if ($sharedExpenses->isEmpty()) {
                continue;
            }

            $pool = self::monthlyFactoryPiecePool($month);
            $lotMonthPieces = $pool['by_lot'][$lot->id] ?? 0;
            $totalMonthPieces = max($pool['total_pieces'], $lotMonthPieces);

            if ($lotMonthPieces <= 0 || $totalMonthPieces <= 0) {
                continue;
            }

            foreach ($sharedExpenses as $exp) {
                $ratePerPiece = Decimal::of($exp->amount)->dividedBy($totalMonthPieces, 8, RoundingMode::HalfUp);
                $share = Decimal::scale($ratePerPiece->multipliedBy($lotMonthPieces), 2);
                $grossAllocatedSum = Decimal::scale(Decimal::of($grossAllocatedSum)->plus($share), 2);

                $details[] = [
                    'month' => $month,
                    'title' => $exp->title,
                    'category' => $exp->category,
                    'total_expense' => $exp->amount,
                    'factory_pieces' => $totalMonthPieces,
                    'lot_pieces' => $lotMonthPieces,
                    'cost_per_piece' => Decimal::scale($ratePerPiece, 4),
                    'lot_share' => $share,
                ];
            }
        }

        $netAllocatedSum = Decimal::scale(Decimal::of($grossAllocatedSum)->multipliedBy($cohortRatio), 2);
        $periodLabel = $activeMonths->count() === 1
            ? (string) $activeMonths->first()
            : $activeMonths->first().' → '.$activeMonths->last();

        return [
            'amount' => $netAllocatedSum,
            'gross_amount' => $grossAllocatedSum,
            'period_month' => $periodLabel,
            'details' => $details,
        ];
    }

    /**
     * Prorate a yarn's additional purchase costs (carrying, labour, broker, etc.)
     * across the quantity issued to a lot, based on the yarn's total purchased quantity.
     *
     * @param  array<int, array{label: string, amount: string}>  $collector
     */
    private static function yarnAdditionalCostForQuantity(?Yarn $yarn, string $qtyKg, array &$collector): string
    {
        if (! $yarn || ! Decimal::of($qtyKg)->isPositive()) {
            return '0.00';
        }

        $addTotal = AdditionalCosts::total($yarn->additional_costs);
        if (! Decimal::of($addTotal)->isPositive()) {
            return '0.00';
        }

        $purchasedKg = Decimal::sum(
            $yarn->movements
                ->filter(fn ($m): bool => in_array($m->type, ['purchase', 'in'], true) && Decimal::of((string) $m->quantity_kg)->isPositive())
                ->pluck('quantity_kg')
        );

        $denominator = Decimal::of($purchasedKg)->isPositive() ? $purchasedKg : $qtyKg;
        $proratedTotal = AdditionalCosts::prorate($addTotal, $qtyKg, $denominator);

        foreach (AdditionalCosts::normalize($yarn->additional_costs) as $item) {
            $collector[] = [
                'label' => $yarn->name.': '.$item['label'],
                'amount' => AdditionalCosts::prorate($item['amount'], $qtyKg, $denominator),
            ];
        }

        return $proratedTotal;
    }

    private static function extractSewingStepPieces(SewingJobRow $r, string $stepKey, string $colDozens, string $colPieces): string
    {
        if (isset($r->stage_data['total_pieces']) && ($r->stage_data['step'] ?? null) === $stepKey) {
            return (string) $r->stage_data['total_pieces'];
        }
        if ($r->job?->current_step === $stepKey && isset($r->stage_data['dozens'])) {
            return (string) Decimal::of($r->stage_data['dozens'])->multipliedBy(12)->plus($r->stage_data['pieces'] ?? 0);
        }
        if (isset($r->{$colDozens})) {
            return (string) Decimal::of($r->{$colDozens})->multipliedBy(12)->plus($r->{$colPieces} ?? 0);
        }

        return '0';
    }

    /**
     * Color & DIA breakdown of quantities, waste, and yield.
     *
     * @return array<int, mixed>
     */
    private static function buildColorDiaBreakdown(Lot $lot, string $totalLotCost, string $totalFinishedDozens): array
    {
        $breakdown = [];
        $cuttingType = $lot->isUnderpants() ? 'cutting' : 'body';
        $cuttingRows = $lot->cuttingRows->where('cutting_type', $cuttingType);
        $packingRows = $lot->packingRows;

        $groups = $cuttingRows->groupBy(fn ($r) => $r->color.'|'.$r->dia);

        foreach ($groups as $key => $rows) {
            [$color, $dia] = explode('|', $key);
            $cutPieces = (int) (string) Decimal::sum($rows->map(fn ($r): string => CuttingQuantity::pieces($r)));
            $cutDozens = CuttingQuantity::dozens((string) $cutPieces);

            $matchedPacking = $packingRows->where('color', $color)->where('dia', (int) $dia);
            $packedPcs = (int) $matchedPacking->sum('total_pieces');
            $packedDoz = $packedPcs > 0 ? CuttingQuantity::dozens((string) $packedPcs) : '0';

            $hasFinished = Decimal::of($totalFinishedDozens)->isPositive() && Decimal::of($packedDoz)->isPositive();

            $batchCost = $hasFinished
                ? Decimal::scale(Decimal::of($totalLotCost)->multipliedBy($packedDoz)->dividedBy($totalFinishedDozens, 6, RoundingMode::HalfUp), 2)
                : '0';

            $batchCostPerDoz = Decimal::of($packedDoz)->isPositive()
                ? Decimal::scale(Decimal::of($batchCost)->dividedBy($packedDoz, 6, RoundingMode::HalfUp), 2)
                : null;

            $breakdown[] = [
                'color' => $color,
                'dia' => (int) $dia,
                'cut_dozens' => $cutDozens,
                'cut_pieces' => $cutPieces,
                'finished_pieces' => $packedPcs,
                'finished_dozens' => $packedDoz,
                'scrap_kg' => Decimal::sum($rows->pluck('cutting_scrap_kg')),
                'batch_cost' => $batchCost,
                'cost_per_dozen' => $batchCostPerDoz,
            ];
        }

        return $breakdown;
    }
}
