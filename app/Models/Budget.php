<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'fiscal_year_id',
        'name',
        'period_type',
        'start_date',
        'end_date',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (Budget $budget) {
            if ($budget->getOriginal('status') === 'approved') {
                throw new DomainException('لا يمكن تعديل ميزانية معتمدة.');
            }
        });

        static::deleting(function (Budget $budget) {
            if ($budget->status === 'approved') {
                throw new DomainException('لا يمكن حذف ميزانية معتمدة.');
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
