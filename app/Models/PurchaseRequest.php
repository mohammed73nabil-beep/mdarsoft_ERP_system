<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'request_number',
        'date',
        'delivery_date',
        'supplier_id',
        'branch_id',
        'warehouse_id',
        'fiscal_year_id',
        'status',
        'payment_term_number',
        'payment_term_type',
        'shipping_details',
        'shipping_address',
        'shipping_charges',
        'shipping_status',
        'delivered_to',
        'shipping_documents',
        'document',
        'notes',
        'cost_center_id',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'delivery_date' => 'date',
        'shipping_charges' => 'decimal:4',
        'payment_term_number' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new BranchScope);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'supplier_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseRequestLine::class, 'purchase_request_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'purchase_request_id');
    }

    /**
     * حساب الكمية المتبقية الإجمالية
     */
    public function getRemainingQuantityAttribute(): float
    {
        return (float) $this->lines->sum('remaining_quantity');
    }

    /**
     * تحديث حالة الطلبية بناءً على الكميات المستلمة في الفواتير المرتبطة
     */
    public function refreshStatus(): void
    {
        $this->loadMissing('lines');
        $totalOrdered = (float) $this->lines->sum('quantity');
        $totalRemaining = (float) $this->lines->sum('remaining_quantity');

        if ($totalRemaining <= 0) {
            $this->update(['status' => 'completed']);
        } elseif ($totalRemaining < $totalOrdered) {
            $this->update(['status' => 'partial']);
        } else {
            $this->update(['status' => 'ordered']);
        }
    }
}

