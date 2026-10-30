<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequestLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_request_id',
        'product_id',
        'variation_id',
        'quantity',
        'unit_cost',
        'discount_percent',
        'tax_id',
        'tax_amount',
        'line_total',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_total' => 'decimal:4',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'purchase_request_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'variation_id');
    }

    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'purchase_request_line_id');
    }

    /**
     * حساب الكمية المستلمة/المحولة إلى فواتير مشتريات (غير الملغاة)
     */
    public function getInvoicedQuantityAttribute(): float
    {
        return (float) $this->purchaseOrderLines()
            ->whereHas('purchaseOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->sum('quantity');
    }

    /**
     * حساب الكمية المتبقية
     */
    public function getRemainingQuantityAttribute(): float
    {
        $ordered = (float) $this->quantity;
        $invoiced = $this->invoiced_quantity;
        return max(0, $ordered - $invoiced);
    }
}

