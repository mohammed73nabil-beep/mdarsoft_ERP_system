<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'contact_id',
        'branch_id',
        'representative_id',
        'user_id',
        'visited',
        'visit_date',
        'visit_notes',
        'next_visit_date',
        'next_visit_notes',
        'follow_up_interval',
        'follow_up_unit',
    ];

    protected $casts = [
        'visited'            => 'boolean',
        'visit_date'         => 'date',
        'next_visit_date'    => 'date',
        'follow_up_interval' => 'integer',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function representative(): BelongsTo
    {
        return $this->belongsTo(Representative::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
