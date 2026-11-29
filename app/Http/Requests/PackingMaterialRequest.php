<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackingMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $defaults = [
            'unit' => $this->input('unit', 'pcs'),
            'is_active' => $this->input('is_active', true),
        ];

        if (! $this->exists('material_qty')) {
            $defaults['material_qty'] = 1;
        }
        if (! $this->exists('per_pieces')) {
            $defaults['per_pieces'] = 1;
        }
        if (! $this->exists('stock_quantity')) {
            $defaults['stock_quantity'] = $this->input('initial_stock', 0);
        }

        $this->merge($defaults);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['poly_bag', 'size_sticker', 'other_sticker', 'packet_material', 'other'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'material_qty' => ['required', 'numeric', 'gt:0'],
            'per_pieces' => ['required', 'integer', 'min:1'],
            'stock_quantity' => ['required', 'numeric', 'min:0'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'min_stock_alert' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
