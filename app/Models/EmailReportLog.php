<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailReportLog extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'email_report_id',
        'report_name',
        'report_type',
        'branch_name',
        'idempotency_key',
        'trigger_type',
        'recipients',
        'file_format',
        'file_path',
        'file_deleted_at',
        'status',
        'attempts',
        'next_attempt_at',
        'locked_until',
        'worker_token',
        'failure_stage',
        'error_message',
        'generated_at',
        'attempted_at',
        'sent_at',
        'triggered_by',
    ];

    protected $casts = [
        'recipients' => 'array',
        'attempts' => 'integer',
        'file_deleted_at' => 'datetime',
        'next_attempt_at' => 'datetime',
        'locked_until' => 'datetime',
        'generated_at' => 'datetime',
        'attempted_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function emailReport(): BelongsTo
    {
        return $this->belongsTo(EmailReport::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
