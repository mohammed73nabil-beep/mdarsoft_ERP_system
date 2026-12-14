<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZatcaSyncLog extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'document_type',
        'document_id',
        'branch_id',
        'portal_mode',
        'status',
        'request_payload',
        'response_payload',
        'error_message',
        'user_id',
    ];

    protected $casts = [
        'request_payload'  => 'array',
        'response_payload' => 'array',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
