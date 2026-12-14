<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use App\Traits\ValidatesFiscalYear;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Check extends Model
{
    use HasFactory, BelongsToBranch, ValidatesFiscalYear, SoftDeletes;

    public const TYPE_ISSUED = 'issued';
    public const TYPE_RECEIVED = 'received';

    public const TYPES = [
        self::TYPE_ISSUED,
        self::TYPE_RECEIVED,
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_DEPOSITED = 'deposited';
    public const STATUS_COLLECTED = 'collected';
    public const STATUS_ENDORSED = 'endorsed';
    public const STATUS_BOUNCED = 'bounced';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DEPOSITED,
        self::STATUS_COLLECTED,
        self::STATUS_ENDORSED,
        self::STATUS_BOUNCED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'document_number',
        'type',
        'check_number',
        'bank_name',
        'bank_account_id',
        'date',
        'due_date',
        'amount',
        'contact_id',
        'contra_account_id',
        'checks_account_id',
        'cost_center_id',
        'status',
        'fiscal_year_id',
        'branch_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new DomainException('لا يمكن حذف الشيك مباشرة بعد اعتماده؛ يتم التعامل عبر الإلغاء أو الارتداد.');
        });
    }

    public function getMorphClass(): string
    {
        return 'Check';
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function contraAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'contra_account_id');
    }

    public function checksAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'checks_account_id');
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CheckTransaction::class);
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'journalable');
    }
}
