<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'adjustment_number',
        'type',
        'date',
        'fiscal_year_id',
        'branch_id',
        'warehouse_id',
        'contact_id',
        'cost_center_id',
        'status',
        'shipping_status',
        'shipping_company',
        'payment_method',
        'payment_status',
        'total_before_tax',
        'tax_amount',
        'discount_amount',
        'final_total',
        'paid_amount',
        'due_amount',
        'return_due_amount',
        'notes',
        'attachment_path',
        'external_reference',
        'created_by',
    ];

    protected $casts = [
        'date'              => 'date',
        'total_before_tax'  => 'decimal:4',
        'tax_amount'        => 'decimal:4',
        'discount_amount'   => 'decimal:4',
        'final_total'       => 'decimal:4',
        'paid_amount'       => 'decimal:4',
        'due_amount'        => 'decimal:4',
        'return_due_amount' => 'decimal:4',
    ];

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockAdjustmentLine::class);
    }
}
