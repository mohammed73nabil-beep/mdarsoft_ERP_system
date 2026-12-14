<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = [
        'business_id',
        'group',
        'key',
        'value',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
