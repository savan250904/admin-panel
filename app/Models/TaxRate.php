<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'business_id',
    'name',
    'rate',
    'cgst_ratio',
    'sgst_ratio',
    'igst_ratio',
    'is_exempt',
    'is_active',
])]
class TaxRate extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'cgst_ratio' => 'decimal:4',
            'sgst_ratio' => 'decimal:4',
            'igst_ratio' => 'decimal:4',
            'is_exempt' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
