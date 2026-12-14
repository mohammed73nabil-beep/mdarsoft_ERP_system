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

class BankTransfer extends Model
{
    use HasFactory, BelongsToBranch, ValidatesFiscalYear, SoftDeletes;

    public const TYPE_TRANSFER = 'transfer';
    public const TYPE_DEPOSIT = 'deposit';
    public const TYPE_WITHDRAWAL = 'withdrawal';

    public const TYPES = [
        self::TYPE_TRANSFER,
        self::TYPE_DEPOSIT,
        self::TYPE_WITHDRAWAL,
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_POSTED = 'posted';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_POSTED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'type',
        'transfer_number',
        'date',
        'fiscal_year_id',
        'branch_id',
        'from_treasury_id',
        'from_bank_account_id',
        'to_treasury_id',
        'to_bank_account_id',
        'amount',
        'fees',
        'cost_center_id',
        'status',
        'reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:4',
        'fees' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::updating(function (BankTransfer $transfer) {
            $originalStatus = $transfer->getOriginal('status');

            if ($originalStatus === self::STATUS_CANCELLED) {
                throw new DomainException('لا يمكن تعديل عملية تحويل بنكي ملغاة.');
            }

            if ($originalStatus === self::STATUS_POSTED) {
                $dirty = array_keys($transfer->getDirty());
                // Only transition allowed on a posted transfer is status -> cancelled (via BankTransferService::cancel)
                if ($dirty !== ['status'] || $transfer->status !== self::STATUS_CANCELLED) {
                    throw new DomainException('لا يمكن تعديل عملية تحويل بنكي مرحّلة بعد اعتمادها محاسبياً.');
                }
            }
        });

        static::deleting(function (BankTransfer $transfer) {
            if ($transfer->status === self::STATUS_POSTED) {
                throw new DomainException('لا يمكن حذف عملية تحويل بنكي مرحّلة مباشرة؛ يجب إلغاؤها عبر عكس القيد المحاسبي.');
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

    public function fromTreasury(): BelongsTo
    {
        return $this->belongsTo(Treasury::class, 'from_treasury_id');
    }

    public function fromBankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'from_bank_account_id');
    }

    public function toTreasury(): BelongsTo
    {
        return $this->belongsTo(Treasury::class, 'to_treasury_id');
    }

    public function toBankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'to_bank_account_id');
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

    public function getMorphClass(): string
    {
        return 'BankTransfer';
    }

    public function resolveFromAccountId(): ?int
    {
        if ($this->from_treasury_id) {
            return $this->fromTreasury?->account_id ? (int) $this->fromTreasury->account_id : null;
        }

        if ($this->from_bank_account_id) {
            return $this->fromBankAccount?->account_id ? (int) $this->fromBankAccount->account_id : null;
        }

        return null;
    }

    public function resolveToAccountId(): ?int
    {
        if ($this->to_treasury_id) {
            return $this->toTreasury?->account_id ? (int) $this->toTreasury->account_id : null;
        }

        if ($this->to_bank_account_id) {
            return $this->toBankAccount?->account_id ? (int) $this->toBankAccount->account_id : null;
        }

        return null;
    }
}
