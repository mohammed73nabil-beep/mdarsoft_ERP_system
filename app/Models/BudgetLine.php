<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetLine extends Model
{
    protected $fillable = [
        'budget_id',
        'account_id',
        'planned_amount',
        'notes',
    ];

    protected $casts = [
        'planned_amount' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        $guardApproved = function (BudgetLine $line) {
            if (!$line->budget_id) {
                return;
            }
            $status = Budget::withoutGlobalScope(BranchScope::class)
                ->whereKey($line->budget_id)
                ->value('status');

            if ($status === 'approved') {
                throw new DomainException('لا يمكن إضافة أو تعديل أو حذف بنود ميزانية معتمدة.');
            }
        };

        static::creating($guardApproved);
        static::updating($guardApproved);
        static::deleting($guardApproved);
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
