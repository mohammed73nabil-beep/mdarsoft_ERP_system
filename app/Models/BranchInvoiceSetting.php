<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchInvoiceSetting extends Model
{
    protected $fillable = [
        'branch_id',
        'printer_type',
        'auto_print',
        'sale_invoice_layout',
        'pos_invoice_layout',
    ];

    protected $casts = [
        'auto_print' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
