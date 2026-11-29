<?php

namespace App\Modules\Knitting;

use App\Models\Lot;
use App\Models\LotSequence;
use App\Models\Yarn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class LotGenerator
{
    /**
     * @param  Yarn|array<int, Yarn>  $yarns
     */
    public function base(Yarn|array $yarns, string $date): string
    {
        $yarns = is_array($yarns) ? $yarns : [$yarns];
        $prefix = '';

        foreach ($yarns as $yarn) {
            $letters = preg_replace('/[^\p{L}]/u', '', $yarn->name);
            $prefix .= mb_strtoupper(mb_substr($letters, 0, 2));
        }

        return $prefix.'-'.CarbonImmutable::parse($date)->format('dmy');
    }

    /**
     * @param  Yarn|array<int, Yarn>  $yarns
     */
    public function preview(Yarn|array $yarns, string $date): string
    {
        $base = $this->base($yarns, $date);
        $suffix = 1;
        do {
            $number = $base.($suffix === 1 ? '' : '-'.$suffix);
            $suffix++;
        } while (Lot::withTrashed()->where('lot_number', $number)->exists());

        return $number;
    }

    /**
     * @param  Yarn|array<int, Yarn>  $yarns
     */
    public function create(Yarn|array $yarns, string $date, string $productType = 'sando'): Lot
    {
        return DB::transaction(function () use ($yarns, $date, $productType): Lot {
            $base = $this->base($yarns, $date);
            DB::table('lot_sequences')->insertOrIgnore(['base' => $base, 'next_suffix' => 1, 'created_at' => now(), 'updated_at' => now(), 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $sequence = LotSequence::where('base', $base)->lockForUpdate()->firstOrFail();
            do {
                $suffix = $sequence->next_suffix++;
                $number = $base.($suffix === 1 ? '' : '-'.$suffix);
            } while (Lot::withTrashed()->where('lot_number', $number)->exists());
            $sequence->save();

            return Lot::create([
                'lot_number' => $number,
                'product_type' => $productType,
                'lot_date' => $date,
                'current_stage' => 'knitting',
            ]);
        }, 5);
    }

    /**
     * @param  Yarn|array<int, Yarn>  $yarns
     */
    public function rename(Lot $lot, Yarn|array $yarns, string $date): void
    {
        $base = $this->base($yarns, $lot->lot_date->format('Y-m-d'));
        $suffix = '';
        if (preg_match('/^.*-\d{6}(-\d+)?$/', $lot->lot_number, $matches) === 1) {
            $suffix = $matches[1] ?? '';
        }
        $number = $base.$suffix;

        if ($number !== $lot->lot_number && Lot::withTrashed()
            ->where('lot_number', $number)
            ->where('id', '!=', $lot->id)
            ->exists()) {
            throw new \RuntimeException('The generated lot number '.$number.' is already in use.');
        }

        Lot::whereKey($lot->id)->update(['lot_number' => $number, 'updated_at' => now()]);
        $lot->setAttribute('lot_number', $number);
    }
}
