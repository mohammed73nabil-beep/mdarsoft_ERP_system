<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckTransaction extends Model
{
    use HasFactory;

    public const ACTION_COLLECT = 'collect';
    public const ACTION_DEPOSIT = 'deposit';
    public const ACTION_ENDORSE = 'endorse';
    public const ACTION_BOUNCE = 'bounce';
    public const ACTION_CANCEL = 'cancel';
    public const ACTION_RETURN = 'return';

    public const ACTIONS = [
        self::ACTION_COLLECT,
        self::ACTION_DEPOSIT,
        self::ACTION_ENDORSE,
        self::ACTION_BOUNCE,
        self::ACTION_CANCEL,
        self::ACTION_RETURN,
    ];

    protected $fillable = [
        'check_id',
        'action',
        'date',
        'from_status',
        'to_status',
        'treasury_id',
        'bank_account_id',
        'target_account_id',
        'contact_id',
        'journal_entry_id',
        'is_reverted',
        'reverted_at',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'is_reverted' => 'boolean',
        'reverted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (CheckTransaction $tx) {
            $dirty = array_keys($tx->getDirty());
            $allowed = ['is_reverted', 'reverted_at', 'updated_at'];
            if (array_diff($dirty, $allowed) !== []) {
                throw new DomainException('لا يمكن تعديل سجل حركة الشيك مباشرة؛ يجب إعادة الحركة بعكس القيد.');
            }
        });

        static::deleting(function () {
            throw new DomainException('لا يمكن حذف سجل حركة الشيك؛ يجب استخدام الإجراء العكسي.');
        });
    }

    public function check(): BelongsTo
    {
        return $this->belongsTo(Check::class);
    }

    public function treasury(): BelongsTo
    {
        return $this->belongsTo(Treasury::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function targetAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'target_account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
