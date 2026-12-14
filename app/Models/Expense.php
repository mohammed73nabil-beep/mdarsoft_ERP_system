<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use App\Traits\BelongsToBranch;
use App\Traits\ValidatesFiscalYear;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, BelongsToBranch, ValidatesFiscalYear, SoftDeletes;

    protected $fillable = [
        'expense_number',
        'date',
        'fiscal_year_id',
        'category_id',
        'branch_id',
        'amount',
        'tax_id',
        'tax_amount',
        'total_amount',
        'payment_method_id',
        'treasury_id',
        'bank_account_id',
        'reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date'         => 'date',
        'amount'       => 'decimal:4',
        'tax_amount'   => 'decimal:4',
        'total_amount' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::updating(function (Expense $expense) {
            if ($expense->hasPostedJournalEntry()) {
                throw new DomainException('لا يمكن تعديل مصروف مرحّل محاسبياً. يرجى إلغاؤه عبر عكس القيد المحاسبي ثم إعادة تسجيله.');
            }
        });

        static::deleting(function (Expense $expense) {
            if ($expense->hasPostedJournalEntry()) {
                throw new DomainException('لا يمكن حذف مصروف مرحّل محاسبياً مباشرة؛ يجب عكس القيد المحاسبي أولاً.');
            }
        });
    }

    public function getMorphClass(): string
    {
        return 'Expense';
    }

    public function hasPostedJournalEntry(): bool
    {
        return JournalEntry::withoutGlobalScope(BranchScope::class)
            ->where('journalable_type', $this->getMorphClass())
            ->where('journalable_id', $this->id)
            ->where('entry_subtype', 'expense_payment')
            ->where('status', 'posted')
            ->exists();
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function journalEntries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'journalable');
    }
}
