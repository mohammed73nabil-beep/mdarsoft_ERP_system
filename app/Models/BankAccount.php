<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BankAccount extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'bank_name',
        'account_number',
        'iban',
        'account_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (BankAccount $bankAccount) {
            if ($bankAccount->isDirty('is_active') && ! $bankAccount->is_active) {
                $bankAccount->ensureCanDeactivate();
            }
        });

        static::deleting(function (BankAccount $bankAccount) {
            $bankAccount->ensureCanDelete();
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function salePayments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function purchasePayments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function hasOperationalLinks(): bool
    {
        if ($this->salePayments()->exists() || $this->purchasePayments()->exists()) {
            return true;
        }

        if (Schema::hasTable('checks') && DB::table('checks')->where('bank_account_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('vouchers') && DB::table('vouchers')->where('bank_account_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('expenses') && DB::table('expenses')->where('bank_account_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_bank_account_id', $this->id)->orWhere('to_bank_account_id', $this->id))
            ->whereNull('deleted_at')
            ->exists()) {
            return true;
        }

        return false;
    }

    public function ensureCanDeactivate(): void
    {
        if (Schema::hasTable('checks') && DB::table('checks')
            ->where('bank_account_id', $this->id)
            ->whereIn('status', ['pending', 'deposited'])
            ->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب بنكي مرتبط بشيكات قائمة قيد المعالجة.');
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_bank_account_id', $this->id)->orWhere('to_bank_account_id', $this->id))
            ->whereNull('deleted_at')
            ->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب بنكي مرتبط بتحويلات أو إيداعات أو سحوبات بنكية.');
        }
    }

    public function ensureCanDelete(): void
    {
        if ($this->salePayments()->exists() || $this->purchasePayments()->exists()) {
            throw new DomainException('لا يمكن حذف حساب بنكي مرتبط بمدفوعات مبيعات أو مشتريات.');
        }

        if (Schema::hasTable('checks') && DB::table('checks')->where('bank_account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب بنكي مرتبط بشيكات.');
        }

        if (Schema::hasTable('vouchers') && DB::table('vouchers')->where('bank_account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب بنكي مرتبط بسندات مالية.');
        }

        if (Schema::hasTable('expenses') && DB::table('expenses')->where('bank_account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب بنكي مرتبط بمصروفات.');
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_bank_account_id', $this->id)->orWhere('to_bank_account_id', $this->id))
            ->exists()) {
            throw new DomainException('لا يمكن حذف حساب بنكي مرتبط بتحويلات أو إيداعات أو سحوبات بنكية.');
        }
    }
}
