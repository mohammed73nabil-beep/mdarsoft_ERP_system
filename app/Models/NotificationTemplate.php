<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    use HasFactory;

    public const CHANNELS = ['sms', 'email', 'whatsapp'];

    protected $fillable = [
        'name',
        'event',
        'channel',
        'subject',
        'body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function canDelete(): bool
    {
        return ! $this->is_active;
    }
}
