<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZatcaDocument extends Model
{
    public const DOCUMENT_TYPE_SALE_ORDER = 'SaleOrder';
    public const DOCUMENT_TYPE_SALE_RETURN = 'SaleReturn';

    public const STATUS_PENDING = 'pending';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_SUBMITTING = 'submitting';
    public const STATUS_TECHNICAL_FAILED = 'technical_failed';
    public const STATUS_UNCERTAIN = 'uncertain';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CLEARED = 'cleared';
    public const STATUS_REPORTED = 'reported';
    public const STATUS_ACCEPTED_WITH_WARNINGS = 'accepted_with_warnings';

    /**
     * Statuses in which the commercial document (SaleOrder / SaleReturn)
     * is locked against financial, structural, or line modifications/deletion.
     */
    public const LOCKED_COMMERCIAL_STATUSES = [
        self::STATUS_SIGNED,
        self::STATUS_SUBMITTING,
        self::STATUS_TECHNICAL_FAILED,
        self::STATUS_UNCERTAIN,
        self::STATUS_CLEARED,
        self::STATUS_REPORTED,
        self::STATUS_ACCEPTED_WITH_WARNINGS,
    ];

    /**
     * Cryptographic and identity fields frozen permanently upon creation.
     */
    public const IMMUTABLE_FIELDS = [
        'business_id',
        'branch_id',
        'egs_unit_id',
        'document_type',
        'document_id',
        'attempt_number',
        'supersedes_document_id',
        'invoice_type',
        'invoice_type_code',
        'invoice_type_subcode',
        'uuid',
        'icv',
        'pih',
        'invoice_hash',
        'qr_code',
        'unsigned_xml_path',
        'signed_xml_path',
    ];

    /**
     * Only submission lifecycle & ZATCA gateway response fields may be updated
     * after creation (used by Stage 4 Clearance / Reporting / Router).
     */
    public const ALLOWED_MUTABLE_FIELDS = [
        'status',
        'cleared_xml_path',
        'zatca_warnings',
        'zatca_response',
        'error_message',
        'last_http_status',
        'send_retries',
        'submitted_at',
        'accepted_at',
        'updated_at',
    ];

    protected $fillable = [
        'business_id',
        'branch_id',
        'egs_unit_id',
        'document_type',
        'document_id',
        'attempt_number',
        'supersedes_document_id',
        'invoice_type',
        'invoice_type_code',
        'invoice_type_subcode',
        'uuid',
        'icv',
        'pih',
        'invoice_hash',
        'qr_code',
        'unsigned_xml_path',
        'signed_xml_path',
        'cleared_xml_path',
        'status',
        'zatca_warnings',
        'zatca_response',
        'error_message',
        'last_http_status',
        'send_retries',
        'submitted_at',
        'accepted_at',
    ];

    protected $casts = [
        'attempt_number'   => 'integer',
        'icv'              => 'integer',
        'last_http_status' => 'integer',
        'send_retries'     => 'integer',
        'zatca_warnings'   => 'array',
        'zatca_response'   => 'array',
        'submitted_at'     => 'datetime',
        'accepted_at'      => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $document): void {
            $dirty = array_keys($document->getDirty());
            $disallowed = array_values(array_diff($dirty, self::ALLOWED_MUTABLE_FIELDS));

            if (! empty($disallowed)) {
                throw new DomainException(
                    'لا يمكن تعديل الحقول التشفيرية أو التعريفية للمستند الإلكتروني (ZatcaDocument) بعد دخوله سلسلة ICV/PIH: '
                    . implode(', ', $disallowed)
                );
            }
        });

        static::deleting(function (): void {
            throw new DomainException(
                'لا يمكن حذف سجل المستند الإلكتروني (ZatcaDocument) حفاظاً على سلامة سلسلة ICV/PIH وسجل التدقيق الضريبي.'
            );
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

    public function egsUnit(): BelongsTo
    {
        return $this->belongsTo(ZatcaEgsUnit::class, 'egs_unit_id');
    }

    public function supersededDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_document_id');
    }
}
