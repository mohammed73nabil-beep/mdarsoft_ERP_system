<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\ValidatesFiscalYear;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, BelongsToBranch, ValidatesFiscalYear, SoftDeletes;

    protected $fillable = [
        'type',
        'voucher_number',
        'date',
        'fiscal_year_id',
        'branch_id',
        'contact_id',
        'payment_method_id',
        'treasury_id',
        'bank_account_id',
        'contra_account_id',
        'cost_center_id',
        'amount',
        'status',
        'description',
        'reference',
        'created_by',
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::updating(function (Voucher $voucher) {
            $originalStatus = $voucher->getOriginal('status');

            if ($originalStatus === 'cancelled') {
                throw new DomainException('لا يمكن تعديل سند ملغي.');
            }

            if ($originalStatus === 'posted') {
                $dirty = array_keys($voucher->getDirty());
                // Only transition allowed on a posted voucher is status -> cancelled (via VoucherService::cancel)
                if ($dirty !== ['status'] || $voucher->status !== 'cancelled') {
                    throw new DomainException('لا يمكن تعديل سند مرحّل بعد اعتماده محاسبياً.');
                }
            }
        });

        static::deleting(function (Voucher $voucher) {
            if ($voucher->status === 'posted') {
                throw new DomainException('لا يمكن حذف سند مرحّل مباشرة؛ يجب إلغاؤه عبر عكس القيد المحاسبي.');
            }
        });
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function treasury(): BelongsTo
    {
        return $this->belongsTo(Treasury::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function contraAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'contra_account_id');
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'journalable');
    }
}
