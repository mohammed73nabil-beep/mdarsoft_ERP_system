<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use App\Traits\BelongsToBranch;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Treasury extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'name',
        'account_id',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Treasury $treasury) {
            if ($treasury->is_default && ! $treasury->is_active) {
                throw new DomainException('لا يمكن تعيين خزينة معطلة كخزينة افتراضية للفرع.');
            }
        });

        static::saved(function (Treasury $treasury) {
            if ($treasury->is_default) {
                static::withoutGlobalScope(BranchScope::class)
                    ->where('branch_id', $treasury->branch_id)
                    ->where('id', '!=', $treasury->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });

        static::updating(function (Treasury $treasury) {
            if ($treasury->isDirty('is_active') && ! $treasury->is_active) {
                $treasury->ensureCanDeactivate();
            }
        });

        static::deleting(function (Treasury $treasury) {
            $treasury->ensureCanDelete();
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

    public function posSessions(): HasMany
    {
        return $this->hasMany(PosSession::class);
    }

    public function salePayments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function purchasePayments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function hasOpenPosSession(): bool
    {
        return PosSession::withoutGlobalScope(BranchScope::class)
            ->where('treasury_id', $this->id)
            ->where('status', 'open')
            ->exists();
    }

    public function hasOperationalLinks(): bool
    {
        if (PosSession::withoutGlobalScope(BranchScope::class)->where('treasury_id', $this->id)->exists()) {
            return true;
        }

        if ($this->salePayments()->exists() || $this->purchasePayments()->exists()) {
            return true;
        }

        if (Schema::hasTable('vouchers') && DB::table('vouchers')->where('treasury_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('expenses') && DB::table('expenses')->where('treasury_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_treasury_id', $this->id)->orWhere('to_treasury_id', $this->id))
            ->whereNull('deleted_at')
            ->exists()) {
            return true;
        }

        return false;
    }

    public function ensureCanDeactivate(): void
    {
        if ($this->is_default) {
            throw new DomainException('لا يمكن تعطيل الخزينة الافتراضية للفرع.');
        }

        if ($this->hasOpenPosSession()) {
            throw new DomainException('لا يمكن تعطيل خزينة مرتبطة بجلسة نقطة بيع مفتوحة.');
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_treasury_id', $this->id)->orWhere('to_treasury_id', $this->id))
            ->whereNull('deleted_at')
            ->exists()) {
            throw new DomainException('لا يمكن تعطيل خزينة مرتبطة بتحويلات أو إيداعات أو سحوبات بنكية.');
        }
    }

    public function ensureCanDelete(): void
    {
        if ($this->is_default) {
            throw new DomainException('لا يمكن حذف الخزينة الافتراضية للفرع.');
        }

        if (PosSession::withoutGlobalScope(BranchScope::class)->where('treasury_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف خزينة مرتبطة بجلسات نقطة بيع.');
        }

        if ($this->salePayments()->exists() || $this->purchasePayments()->exists()) {
            throw new DomainException('لا يمكن حذف خزينة مرتبطة بمدفوعات مبيعات أو مشتريات.');
        }

        if (Schema::hasTable('vouchers') && DB::table('vouchers')->where('treasury_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف خزينة مرتبطة بسندات مالية.');
        }

        if (Schema::hasTable('expenses') && DB::table('expenses')->where('treasury_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف خزينة مرتبطة بمصروفات.');
        }

        if (Schema::hasTable('bank_transfers') && DB::table('bank_transfers')
            ->where(fn ($q) => $q->where('from_treasury_id', $this->id)->orWhere('to_treasury_id', $this->id))
            ->exists()) {
            throw new DomainException('لا يمكن حذف خزينة مرتبطة بتحويلات أو إيداعات أو سحوبات بنكية.');
        }
    }
}
