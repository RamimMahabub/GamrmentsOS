<?php

namespace App\Support;

use Brick\Math\RoundingMode;

final class AdditionalCosts
{
    /**
     * Validation rules for an additional_costs input array.
     *
     * @return array<string, mixed>
     */
    public static function validationRules(): array
    {
        return [
            'additional_costs' => ['nullable', 'array', 'max:30'],
            'additional_costs.*.label' => ['nullable', 'string', 'max:120'],
            'additional_costs.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
        ];
    }

    /**
     * Normalize submitted additional cost rows, dropping empty or zero-amount entries.
     *
     * @param  array<int, mixed>|null  $items
     * @return array<int, array{label: string, amount: string}>
     */
    public static function normalize(?array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $rawAmount = trim((string) ($item['amount'] ?? ''));

            if ($rawAmount === '' || ! is_numeric($rawAmount)) {
                continue;
            }

            $amount = Decimal::of($rawAmount);
            if (! $amount->isPositive()) {
                continue;
            }

            $normalized[] = [
                'label' => $label !== '' ? $label : 'Additional Cost',
                'amount' => Decimal::scale($amount, 2),
            ];
        }

        return $normalized;
    }

    /**
     * Sum all additional cost amounts to 2 decimal places.
     *
     * @param  array<int, mixed>|null  $items
     */
    public static function total(?array $items): string
    {
        $normalized = self::normalize($items);
        if ($normalized === []) {
            return '0.00';
        }

        return Decimal::scale(Decimal::sum(array_column($normalized, 'amount')), 2);
    }

    /**
     * Prorate an additional cost total by a fraction (numerator / denominator).
     */
    public static function prorate(string $total, string|int|float $numerator, string|int|float $denominator): string
    {
        $totalDec = Decimal::of($total);
        $numDec = Decimal::of((string) $numerator);
        $denDec = Decimal::of((string) $denominator);

        if (! $totalDec->isPositive() || ! $numDec->isPositive() || ! $denDec->isPositive()) {
            return '0.00';
        }

        if ($numDec->isGreaterThanOrEqualTo($denDec)) {
            return Decimal::scale($totalDec, 2);
        }

        return Decimal::scale($totalDec->multipliedBy($numDec)->dividedBy($denDec, 8, RoundingMode::HalfUp), 2);
    }
}
