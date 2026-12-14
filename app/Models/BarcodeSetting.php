<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarcodeSetting extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'description',
        'sticker_type',
        'width',
        'height',
        'paper_width',
        'is_default',
    ];

    protected $casts = [
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'paper_width' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
