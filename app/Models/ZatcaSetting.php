<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZatcaSetting extends Model
{
    protected $fillable = [
        'disable_discount',
        'disable_order_tax',
        'default_zero_discount',
        'auto_sync_schedule',
    ];

    protected $casts = [
        'disable_discount'      => 'boolean',
        'disable_order_tax'     => 'boolean',
        'default_zero_discount' => 'boolean',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'disable_discount'      => false,
            'disable_order_tax'     => false,
            'default_zero_discount' => true,
            'auto_sync_schedule'    => 'none',
        ]);
    }
}
