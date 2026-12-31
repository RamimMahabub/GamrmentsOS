<?php

namespace App\Models;

use App\Support\AuditedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Yarn extends AuditedModel
{
    protected function casts(): array
    {
        return [
            'yarn_date' => 'date',
            'price_per_kg' => 'decimal:6',
            'bag_size_kg' => 'decimal:8',
            'additional_costs' => 'array',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(YarnStockMovement::class);
    }

    public function jobLinks(): HasMany
    {
        return $this->hasMany(KnittingJobYarn::class);
    }
}
