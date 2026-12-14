<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmailReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'report_type',
        'description',
        'data_scope',
        'date_from',
        'date_to',
        'frequency',
        'send_time',
        'day_of_week',
        'day_of_month',
        'recipients',
        'file_format',
        'status',
        'last_sent_at',
        'next_send_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_from' => 'date:Y-m-d',
        'date_to' => 'date:Y-m-d',
        'day_of_month' => 'integer',
        'recipients' => 'array',
        'last_sent_at' => 'datetime',
        'next_send_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(EmailReportLog::class);
    }
}
