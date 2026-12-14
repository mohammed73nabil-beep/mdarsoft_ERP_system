<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_number',
        'imported_at',
        'user_id',
        'branch_id',
        'warehouse_id',
        'file_hash',
        'invoices_count',
        'total_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'imported_at' => 'datetime',
        'invoices_count' => 'integer',
        'total_amount' => 'decimal:4',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function saleOrders(): HasMany
    {
        return $this->hasMany(SaleOrder::class, 'import_batch_id');
    }
}
