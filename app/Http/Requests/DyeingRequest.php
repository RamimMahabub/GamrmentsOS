<?php

namespace App\Http\Requests;

use App\Rules\DecimalInput;
use App\Support\AdditionalCosts;

class DyeingRequest extends ManufacturingRequest
{
    protected function prepareForValidation(): void
    {
        $blocks = $this->input('blocks');
        if (! is_array($blocks)) {
            return;
        }

        $explicitOff = $this->has('enter_roll_weight') && ! filter_var($this->input('enter_roll_weight'), FILTER_VALIDATE_BOOLEAN);

        foreach ($blocks as $blockIndex => $block) {
            if (! isset($block['rows']) || ! is_array($block['rows'])) {
                continue;
            }
            foreach ($block['rows'] as $rowIndex => $row) {
                if ($explicitOff) {
                    unset($blocks[$blockIndex]['rows'][$rowIndex]['rolls'], $blocks[$blockIndex]['rows'][$rowIndex]['rolls_json']);

                    continue;
                }
                if (! isset($row['rolls']) && isset($row['rolls_json']) && is_string($row['rolls_json'])) {
                    $decoded = json_decode($row['rolls_json'], true);
                    if (is_array($decoded)) {
                        $blocks[$blockIndex]['rows'][$rowIndex]['rolls'] = $decoded;
                    }
                }
            }
        }

        $this->merge(['blocks' => $blocks]);
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer'],
            'lot_id' => ['nullable', 'required_without:lot_ids', 'integer'],
            'lot_ids' => ['nullable', 'required_without:lot_id', 'array', 'min:1', 'max:20'],
            'lot_ids.*' => ['integer', 'distinct'],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'return_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:entry_date'],
            'rate_per_kg' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'enter_roll_weight' => ['sometimes', 'boolean'],
            'confirm_excess_return' => ['sometimes', 'boolean'],
            'blocks' => ['required', 'array', 'min:1', 'max:50'],
            'blocks.*.color' => ['required', 'string', 'max:255'],
            'blocks.*.rows' => ['required', 'array', 'min:1', 'max:500'],
            'blocks.*.rows.*.lot_id' => ['nullable', 'integer'],
            'blocks.*.rows.*.dia' => ['required', 'integer', 'min:1', 'max:1000'],
            'blocks.*.rows.*.given_fabric_kg' => ['required', new DecimalInput],
            'blocks.*.rows.*.returned_fabric_kg' => ['nullable', new DecimalInput],
            'blocks.*.rows.*.roll_count' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'blocks.*.rows.*.rolls' => ['sometimes', 'array', 'max:1000'],
            'blocks.*.rows.*.rolls.*.number' => ['required', 'string', 'max:100'],
            'blocks.*.rows.*.rolls.*.weight' => ['required', new DecimalInput(positive: true)],
            'blocks.*.rows.*.rolls.*.unit' => ['required', 'in:kg,lb'],
            ...AdditionalCosts::validationRules(),
        ];
    }
}
