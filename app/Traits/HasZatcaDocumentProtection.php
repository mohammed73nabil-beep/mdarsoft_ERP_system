<?php

namespace App\Traits;

use App\Models\Branch;
use App\Models\Scopes\BranchScope;
use App\Models\ZatcaDocument;
use DomainException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Shared ZATCA Phase 2 immutability & protection layer for commercial documents
 * (SaleOrder & SaleReturn).
 */
trait HasZatcaDocumentProtection
{
    abstract public static function zatcaDocumentType(): string;

    /**
     * Operational fields permitted to change even after the document is ZATCA-locked
     * (e.g. collecting credit payments or updating ZATCA sync summary fields).
     *
     * @return array<int, string>
     */
    protected static function zatcaOperationalAllowedFields(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public static function zatcaAllowedUpdateFields(): array
    {
        return array_values(array_unique(array_merge(
            static::zatcaOperationalAllowedFields(),
            [
                'zatca_uuid',
                'invoice_hash',
                'qr_code',
                'zatca_status',
                'zatca_submitted_at',
                'zatca_portal_mode',
                'zatca_error',
                'updated_at',
            ]
        )));
    }

    protected static function bootHasZatcaDocumentProtection(): void
    {
        static::updating(function ($model): void {
            if (! $model->hasLockedZatcaDocument(useOriginalLegacyStatus: true)) {
                return;
            }

            $dirty = array_keys($model->getDirty());
            $allowed = static::zatcaAllowedUpdateFields();
            $disallowed = array_values(array_diff($dirty, $allowed));

            if (empty($disallowed)) {
                return;
            }

            // Preserve simulation reset compatibility for developer/simulation legacy summary fields only
            $zatcaSummaryFields = ['zatca_uuid', 'invoice_hash', 'qr_code', 'zatca_status', 'zatca_submitted_at', 'zatca_portal_mode', 'zatca_error'];
            $isSimulationReset = in_array($model->getOriginal('zatca_portal_mode'), ['developer', 'simulation'], true)
                && empty(array_diff($dirty, $zatcaSummaryFields))
                && $model->zatca_status === null;

            if (! $isSimulationReset) {
                throw new DomainException(
                    'لا يمكن تعديل مستند مقفل ضريبياً لدى ZATCA (' . static::zatcaDocumentType() . ')؛ التصحيح يتم عبر الإشعارات الضريبية أو إعادة الإصدار المعتمدة.'
                );
            }
        });

        static::deleting(function ($model): void {
            if ($model->hasLockedZatcaDocument(useOriginalLegacyStatus: false)) {
                throw new DomainException(
                    'لا يمكن حذف مستند مقفل ضريبياً لدى ZATCA (' . static::zatcaDocumentType() . ').'
                );
            }
        });
    }

    public function zatcaDocuments(): HasMany
    {
        $branchId = (int) $this->branch_id;
        $businessId = $this->resolveZatcaBusinessId();

        $relation = $this->hasMany(ZatcaDocument::class, 'document_id')
            ->where('document_type', static::zatcaDocumentType())
            ->where('branch_id', $branchId);

        if ($businessId !== null) {
            $relation->where('business_id', $businessId);
        }

        return $relation->orderBy('attempt_number');
    }

    public function latestZatcaDocument(): HasOne
    {
        $branchId = (int) $this->branch_id;
        $businessId = $this->resolveZatcaBusinessId();

        $relation = $this->hasOne(ZatcaDocument::class, 'document_id')
            ->where('document_type', static::zatcaDocumentType())
            ->where('branch_id', $branchId);

        if ($businessId !== null) {
            $relation->where('business_id', $businessId);
        }

        return $relation->latestOfMany('attempt_number');
    }

    public function hasLockedZatcaDocument(bool $useOriginalLegacyStatus = false): bool
    {
        $legacyStatus = $useOriginalLegacyStatus
            ? $this->getOriginal('zatca_status')
            : $this->zatca_status;

        if ($legacyStatus === 'accepted') {
            return true;
        }

        if (! $this->exists || ! $this->getKey()) {
            return false;
        }

        $branchId = (int) $this->branch_id;
        $businessId = $this->resolveZatcaBusinessId();

        $query = ZatcaDocument::query()
            ->where('document_type', static::zatcaDocumentType())
            ->where('document_id', $this->getKey())
            ->where('branch_id', $branchId)
            ->whereIn('status', ZatcaDocument::LOCKED_COMMERCIAL_STATUSES);

        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        return $query->exists();
    }

    private function resolveZatcaBusinessId(): ?int
    {
        if (! $this->branch_id) {
            return null;
        }

        if ($this->relationLoaded('branch') && $this->branch) {
            return (int) $this->branch->business_id;
        }

        $businessId = Branch::withoutGlobalScope(BranchScope::class)
            ->whereKey($this->branch_id)
            ->value('business_id');

        return $businessId !== null ? (int) $businessId : null;
    }
}
