<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ZatcaEgsUnit extends Model
{
    public const INITIAL_PIH = 'NWZlY2ViNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==';

    public const STATUS_UNREGISTERED = 'unregistered';
    public const STATUS_COMPLIANCE_UNCERTAIN = 'compliance_uncertain';
    public const STATUS_COMPLIANCE_ISSUED = 'compliance_issued';
    public const STATUS_COMPLIANCE_PASSED = 'compliance_passed';
    public const STATUS_PRODUCTION_UNCERTAIN = 'production_uncertain';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RENEWAL_UNCERTAIN = 'renewal_uncertain';

    protected $attributes = [
        'portal_mode'       => 'developer',
        'onboarding_status' => self::STATUS_UNREGISTERED,
        'invoice_type_mask' => '1100',
        'icv_counter'       => 0,
        'is_active'         => true,
    ];

    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'egs_serial',
        'portal_mode',
        'onboarding_status',
        'invoice_type_mask',
        'csr_metadata',
        'icv_counter',
        'last_invoice_hash',
        'is_active',
    ];

    protected $casts = [
        'csr_metadata' => 'array',
        'icv_counter'  => 'integer',
        'is_active'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $unit): void {
            if (empty($unit->last_invoice_hash)) {
                $unit->last_invoice_hash = self::INITIAL_PIH;
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ZatcaEgsCertificate::class, 'egs_unit_id');
    }

    public function currentComplianceCertificate(): HasOne
    {
        return $this->hasOne(ZatcaEgsCertificate::class, 'egs_unit_id')
            ->where('cert_type', ZatcaEgsCertificate::TYPE_COMPLIANCE)
            ->where('is_current', true);
    }

    public function currentProductionCertificate(): HasOne
    {
        return $this->hasOne(ZatcaEgsCertificate::class, 'egs_unit_id')
            ->where('cert_type', ZatcaEgsCertificate::TYPE_PRODUCTION)
            ->where('is_current', true);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ZatcaDocument::class, 'egs_unit_id');
    }
}
