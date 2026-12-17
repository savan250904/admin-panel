<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_id',
    'product_variant_id',
    'product_name_snapshot',
    'variant_name_snapshot',
    'sku_snapshot',
    'hsn_sac_snapshot',
    'unit_short_snapshot',
    'quantity',
    'unit_price',
    'unit_cost_snapshot',
    'discount_type',
    'discount_value',
    'discount_amount',
    'tax_rate_snapshot',
    'taxable_amount',
    'cgst_amount',
    'sgst_amount',
    'igst_amount',
    'tax_amount',
    'line_total',
])]
class SaleItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'unit_cost_snapshot' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate_snapshot' => 'decimal:4',
            'taxable_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
