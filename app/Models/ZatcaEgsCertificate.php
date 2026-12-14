<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZatcaEgsCertificate extends Model
{
    public const TYPE_COMPLIANCE = 'compliance';
    public const TYPE_PRODUCTION = 'production';

    public const STATUS_PENDING = 'pending';
    public const STATUS_UNCERTAIN = 'uncertain';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_REVOKED = 'revoked';

    protected $attributes = [
        'portal_mode'       => 'developer',
        'invoice_type_mask' => '1100',
        'status'            => self::STATUS_ACTIVE,
        'is_current'        => true,
    ];

    protected $fillable = [
        'egs_unit_id',
        'cert_type',
        'portal_mode',
        'invoice_type_mask',
        'status',
        'csr',
        'private_key_encrypted',
        'csid',
        'secret_encrypted',
        'request_id',
        'compliance_checks',
        'compliance_completed_at',
        'last_error',
        'is_current',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'private_key_encrypted',
        'csid',
        'secret_encrypted',
    ];

    protected $casts = [
        'private_key_encrypted'   => 'encrypted',
        'csid'                    => 'encrypted',
        'secret_encrypted'        => 'encrypted',
        'compliance_checks'       => 'array',
        'compliance_completed_at' => 'datetime',
        'is_current'              => 'boolean',
        'expires_at'              => 'datetime',
        'revoked_at'              => 'datetime',
    ];

    public function egsUnit(): BelongsTo
    {
        return $this->belongsTo(ZatcaEgsUnit::class, 'egs_unit_id');
    }
}
