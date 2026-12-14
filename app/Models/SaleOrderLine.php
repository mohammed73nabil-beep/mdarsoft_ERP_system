<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleOrderLine extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        $guard = static function (self $line): void {
            if (! $line->sale_order_id) {
                return;
            }

            $order = SaleOrder::withoutGlobalScope(BranchScope::class)
                ->whereKey($line->sale_order_id)
                ->first();

            if ($order && $order->hasLockedZatcaDocument()) {
                throw new DomainException('لا يمكن إضافة أو تعديل أو حذف أسطر فاتورة مبيعات مقفلة ضريبياً لدى ZATCA.');
            }
        };

        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    protected $fillable = [
        'sale_order_id',
        'product_id',
        'variation_id',
        'discount_id',
        'quantity',
        'unit_id',
        'unit_price',
        'discount_type',
        'discount_value',
        'discount_amount',
        'tax_id',
        'tax_amount',
        'total_amount',
        'cost_price',
        'warranty_expires_at',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'discount_value' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'total_amount' => 'decimal:4',
        'cost_price' => 'decimal:4',
        'warranty_expires_at' => 'date',
    ];

    public function saleOrder(): BelongsTo
    {
        return $this->belongsTo(SaleOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function lineSerials(): HasMany
    {
        return $this->hasMany(SaleLineSerial::class);
    }

    public function serials(): HasMany
    {
        return $this->lineSerials();
    }
}
