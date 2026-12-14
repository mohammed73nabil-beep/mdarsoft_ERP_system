<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptPrinter extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'connection_type',
        'capability_profile',
        'char_per_line',
        'ip_address',
        'port',
        'path',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
