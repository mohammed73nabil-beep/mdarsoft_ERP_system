<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\HasZatcaDocumentProtection;
use App\Traits\ValidatesFiscalYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    use HasFactory, BelongsToBranch, ValidatesFiscalYear, HasZatcaDocumentProtection;

    public static function zatcaDocumentType(): string
    {
        return ZatcaDocument::DOCUMENT_TYPE_SALE_RETURN;
    }

    protected $fillable = [
        'return_number',
        'date',
        'fiscal_year_id',
        'original_sale_id',
        'contact_id',
        'branch_id',
        'warehouse_id',
        'user_id',
        'total_amount',
        'tax_amount',
        'status',
        'refund_method',
        'notes',
        'zatca_uuid',
        'invoice_hash',
        'qr_code',
        'zatca_status',
        'zatca_submitted_at',
        'zatca_portal_mode',
        'zatca_error',
    ];

    protected $casts = [
        'date'               => 'date',
        'total_amount'       => 'decimal:4',
        'tax_amount'         => 'decimal:4',
        'zatca_submitted_at' => 'datetime',
    ];

    protected $appends = [
        'payment_status',
        'paid_amount',
    ];

    public function getPaymentStatusAttribute(): string
    {
        $paid = $this->paid_amount;
        $total = (float) $this->total_amount;
        if ($paid >= $total && $total > 0) {
            return 'paid';
        }
        if ($paid > 0) {
            return 'partial';
        }
        return 'due';
    }

    public function getPaidAmountAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            $sum = (float) $this->payments->sum('amount');
            if ($sum > 0) return $sum;
        } else {
            $sum = (float) $this->payments()->sum('amount');
            if ($sum > 0) return $sum;
        }

        return ($this->refund_method === 'cash' && $this->status === 'confirmed') ? (float) $this->total_amount : 0.0;
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SaleReturnPayment::class);
    }

    public function originalSale(): BelongsTo
    {
        return $this->belongsTo(SaleOrder::class, 'original_sale_id');
    }

    /**
     * Compatibility alias for originalSale().
     */
    public function saleOrder(): BelongsTo
    {
        return $this->originalSale();
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleReturnLine::class);
    }
}
