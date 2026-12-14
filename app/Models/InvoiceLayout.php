<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLayout extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'header_text',
        'footer_text',
        'show_logo',
        'show_tax_number',
        'is_default',
    ];

    protected $casts = [
        'show_logo' => 'boolean',
        'show_tax_number' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
