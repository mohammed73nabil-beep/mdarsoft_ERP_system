<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZatcaBranchConfig extends Model
{
    use BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'portal_mode',
        'otp',
        'email',
        'common_name',
        'country_code',
        'organizational_unit',
        'organization_name',
        'egs_serial',
        'vat_number',
        'vat_name',
        'invoice_type',
        'registered_address',
        'business_category',
        'crn',
        'street_name',
        'building_number',
        'plot_identification',
        'subdivision',
        'city_name',
        'postal_zone',
        'country_name',
        'is_onboarded',
        'onboarded_at',
        'last_error',
    ];

    protected $casts = [
        'is_onboarded' => 'boolean',
        'onboarded_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
