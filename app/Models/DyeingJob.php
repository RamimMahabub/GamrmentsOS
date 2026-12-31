<?php

namespace App\Models;

use App\Support\AuditedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DyeingJob extends AuditedModel
{
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'return_date' => 'date',
            'rate_per_kg' => 'decimal:6',
            'enter_roll_weight' => 'boolean',
            'additional_costs' => 'array',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function colorBlocks(): HasMany
    {
        return $this->hasMany(DyeingColorBlock::class)->orderBy('sort_order');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(DyeingJobSource::class)->orderBy('source_lot_id')->orderBy('dia');
    }
}
