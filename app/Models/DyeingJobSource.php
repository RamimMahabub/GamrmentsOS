<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DyeingJobSource extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'dia' => 'integer',
            'given_fabric_kg' => 'decimal:3',
        ];
    }

    public function dyeingJob(): BelongsTo
    {
        return $this->belongsTo(DyeingJob::class)->withTrashed();
    }

    public function sourceLot(): BelongsTo
    {
        return $this->belongsTo(Lot::class, 'source_lot_id')->withTrashed();
    }
}
