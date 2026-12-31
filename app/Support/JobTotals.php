<?php

namespace App\Support;

use App\Models\KnittingJob;
use App\Models\Lot;
use Brick\Math\RoundingMode;

final class JobTotals
{
    public static function pipeline(Lot $lot): array
    {
        if ($lot->isMergedDyeing()) {
            $lot->loadMissing(['dyeingJobs.colorBlocks.rows', 'dyeingJobs.sources.sourceLot.knittingJob.diaRows']);
            $rows = $lot->dyeingJobs->flatMap(fn ($job) => $job->colorBlocks->flatMap->rows);
            $given = Decimal::scale(Decimal::sum($rows->pluck('given_fabric_kg')));
            $returned = Decimal::scale(Decimal::sum($rows->pluck('returned_fabric_kg')));
            $settled = Decimal::scale(Decimal::sum($rows->filter(fn ($row): bool => $row->returned_fabric_kg !== null)->pluck('given_fabric_kg')));
            $rolls = $rows->flatMap(fn ($row): array => $row->rolls ?? []);
            $rollWeight = Decimal::scale(Decimal::sum($rolls->pluck('weight_kg')));

            $input = '0';
            foreach ($lot->dyeingJobs->flatMap->sources as $source) {
                $diaRow = $source->sourceLot?->knittingJob?->diaRows?->firstWhere('dia', $source->dia);
                if ($diaRow && Decimal::of($diaRow->output_fabric_kg ?? '0')->isPositive()) {
                    $prop = Decimal::of($diaRow->input_kg)->multipliedBy($source->given_fabric_kg)
                        ->dividedBy($diaRow->output_fabric_kg, 3, RoundingMode::HalfUp);
                    $input = (string) Decimal::of($input)->plus($prop);
                }
            }
            $input = Decimal::scale($input);

            return [
                'input' => $input,
                'output' => $given,
                'knitting_loss' => Decimal::scale(Decimal::of($input)->minus($given)),
                'given' => $given,
                'undyed' => '0.000',
                'pending' => Decimal::scale(Decimal::of($given)->minus($settled)),
                'dyeing_loss' => Decimal::scale(Decimal::of($settled)->minus($returned)),
                'returned' => $returned,
                'roll_weight' => $rollWeight,
                'roll_count' => $rolls->count(),
                'unitemized' => Decimal::scale(Decimal::of($returned)->minus($rollWeight)),
            ];
        }

        if ($lot->fabric_source === 'market_purchase' || ! $lot->knittingJob) {
            $rolls = $lot->returnedRolls;
            $rollWeight = Decimal::scale(Decimal::sum($rolls->pluck('weight_kg')));

            return [
                'input' => '0.000',
                'output' => '0.000',
                'knitting_loss' => '0.000',
                'given' => '0.000',
                'undyed' => '0.000',
                'pending' => '0.000',
                'dyeing_loss' => '0.000',
                'returned' => $rollWeight,
                'roll_weight' => $rollWeight,
                'roll_count' => $rolls->count(),
                'unitemized' => '0.000',
            ];
        }

        $knitting = self::knitting($lot->knittingJob);
        $rows = $lot->dyeingJobs->flatMap(fn ($job) => $job->colorBlocks->flatMap->rows);
        $mergedGiven = Decimal::sum($lot->mergedDyeingSources()->whereHas('dyeingJob')->pluck('given_fabric_kg'));
        $given = Decimal::scale(Decimal::of(Decimal::sum($rows->pluck('given_fabric_kg')))->plus($mergedGiven));
        $returned = Decimal::scale(Decimal::sum($rows->pluck('returned_fabric_kg')));
        $settled = Decimal::scale(Decimal::of(Decimal::sum($rows->filter(fn ($row): bool => $row->returned_fabric_kg !== null)->pluck('given_fabric_kg')))->plus($mergedGiven));
        $rolls = $rows->flatMap(fn ($row): array => $row->rolls ?? []);
        $rollWeight = Decimal::scale(Decimal::sum($rolls->pluck('weight_kg')));

        return [
            'input' => $knitting['input'], 'output' => $knitting['output'],
            'knitting_loss' => Decimal::scale(Decimal::of($knitting['input'])->minus($knitting['output'])),
            'given' => $given, 'undyed' => Decimal::scale(Decimal::of($knitting['output'])->minus($given)),
            'pending' => Decimal::scale(Decimal::of($given)->minus($settled)),
            'dyeing_loss' => Decimal::scale(Decimal::of($settled)->minus($returned)),
            'returned' => $returned, 'roll_weight' => $rollWeight, 'roll_count' => $rolls->count(),
            'unitemized' => Decimal::scale(Decimal::of($returned)->minus($rollWeight)),
        ];
    }

    public static function knitting(KnittingJob $job): array
    {
        $input = Decimal::sum($job->diaRows->pluck('input_kg'));
        $output = Decimal::sum($job->diaRows->pluck('output_fabric_kg'));

        return [
            'input' => Decimal::scale($input),
            'output' => Decimal::scale($output),
            'waste_kg' => Decimal::scale(Decimal::of($input)->minus($output)),
            'waste' => WasteCalculator::percent($input, $output),
        ];
    }

    public static function dyeing(iterable $rows): array
    {
        $rows = collect($rows);
        $given = Decimal::sum($rows->pluck('given_fabric_kg'));
        $returned = Decimal::sum($rows->pluck('returned_fabric_kg'));
        $complete = $rows->isNotEmpty() && $rows->every(fn ($row): bool => $row->returned_fabric_kg !== null);

        return [
            'given' => Decimal::scale($given),
            'returned' => $rows->contains(fn ($row): bool => $row->returned_fabric_kg !== null) ? Decimal::scale($returned) : null,
            'waste_kg' => $complete ? Decimal::scale(Decimal::of($given)->minus($returned)) : null,
            'waste' => $complete ? WasteCalculator::percent($given, $returned) : null,
            'complete' => $complete,
        ];
    }
}
