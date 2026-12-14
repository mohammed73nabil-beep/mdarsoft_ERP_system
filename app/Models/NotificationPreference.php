<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    public const TONES = ['chime', 'soft_bell', 'bubble', 'crystal'];

    protected $fillable = [
        'user_id',
        'sound_enabled',
        'sound_volume',
        'sound_tone',
        'is_muted',
    ];

    protected function casts(): array
    {
        return [
            'sound_enabled' => 'boolean',
            'sound_volume' => 'integer',
            'is_muted' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function forUser(User $user): self
    {
        return self::firstOrCreate(
            ['user_id' => $user->id],
            [
                'sound_enabled' => true,
                'sound_volume' => 25,
                'sound_tone' => 'chime',
                'is_muted' => false,
            ]
        );
    }
}
