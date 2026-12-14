<?php

namespace App\Services\Zatca;

use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Manages the atomic ICV / PIH cryptographic chain per EGS unit (Design V3 / ADR-65 & ADR-67):
 * - Independent ICV & PIH per ZatcaEgsUnit.
 * - Uses DB::transaction() + lockForUpdate() on the EGS unit row.
 * - Never consumes ICV on pre-commit validation/XML/signing failures.
 * - Never modifies hash or PIH of an already-committed ZatcaDocument.
 * - Blocks new attempts while an active/uncertain document exists for the same commercial document.
 * - Supports re-issuing a rejected/technical_failed document using the unit's current last_invoice_hash.
 */
class ZatcaChainService
{
    public const ACTIVE_STATUSES = [
        'pending',
        'signed',
        'submitting',
        'uncertain',
        'cleared',
        'reported',
        'accepted_with_warnings',
    ];

    public const REISSUABLE_STATUSES = [
        'rejected',
        'technical_failed',
    ];

    public function __construct(
        private readonly ZatcaUblXmlBuilder $xmlBuilder,
        private readonly ZatcaXmlValidator $xmlValidator,
        private readonly ZatcaInvoiceHashService $hashService,
        private readonly ZatcaDigitalSignatureService $signatureService,
        private readonly ZatcaOnboardingService $onboardingService,
    ) {}

    /**
     * Atomically reserve the next ICV & PIH for an EGS unit, build unsigned XML,
     * sign with XAdES-EPES (if requested/certificate provided), verify hash & signature,
     * persist XML artifacts, and commit ZatcaDocument + updated EGS chain state.
     *
     * @param  callable(ZatcaInvoiceData, ZatcaEgsUnit, ZatcaEgsCertificate|null): array{unsigned_xml: string, signed_xml: string, invoice_hash: string, qr_code?: ?string}  $pipelineCallback
     */
    public function commitDocumentToChain(
        ZatcaEgsUnit $unit,
        ZatcaInvoiceData $baseData,
        string $documentType,
        int $documentId,
        callable $pipelineCallback,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
    ): ZatcaDocument {
        if (! in_array($documentType, ['SaleOrder', 'SaleReturn'], true)) {
            throw new InvalidArgumentException("نوع المستند غير مدعوم في سلسلة ZATCA: {$documentType}");
        }

        if ($documentId <= 0) {
            throw new InvalidArgumentException('معرف المستند الأصلي غير صالح.');
        }

        return DB::transaction(function () use (
            $unit,
            $baseData,
            $documentType,
            $documentId,
            $pipelineCallback,
            $expectedBusinessId,
            $expectedBranchId,
        ): ZatcaDocument {
            /** @var ZatcaEgsUnit $lockedUnit */
            $lockedUnit = ZatcaEgsUnit::where('id', $unit->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUnit->is_active) {
                throw new DomainException('وحدة EGS معطّلة ولا يمكن إصدار مستندات إلكترونية عليها.');
            }

            if ($expectedBusinessId !== null && (int) $lockedUnit->business_id !== $expectedBusinessId) {
                throw new DomainException('رفض عزل المنشآت: وحدة EGS لا تتبع المنشأة المحددة.');
            }

            if ($expectedBranchId !== null && (int) $lockedUnit->branch_id !== $expectedBranchId) {
                throw new DomainException('رفض عزل الفروع: وحدة EGS لا تتبع الفرع المحدد.');
            }

            // Lock existing ZatcaDocument rows for this commercial document to prevent concurrent races
            $existingDocs = ZatcaDocument::where('document_type', $documentType)
                ->where('document_id', $documentId)
                ->orderByDesc('attempt_number')
                ->lockForUpdate()
                ->get();

            $latestDoc = $existingDocs->first();
            $supersedesId = null;
            $attemptNumber = 1;

            if ($latestDoc) {
                if ($latestDoc->status === 'uncertain') {
                    throw new DomainException(
                        "المستند ({$documentType}#{$documentId}) في حالة غير مؤكدة (uncertain)؛ يجب التحقق من نتيجته أو إعادة إرسال نفس XML الموقع (UUID: {$latestDoc->uuid}) بدلاً من توليد مستند جديد."
                    );
                }

                if (in_array($latestDoc->status, self::ACTIVE_STATUSES, true)) {
                    throw new DomainException(
                        "المستند ({$documentType}#{$documentId}) لديه إصدار نشط أو معتمد مسبقاً (الحالة: {$latestDoc->status}، ICV: {$latestDoc->icv})."
                    );
                }

                if (! in_array($latestDoc->status, self::REISSUABLE_STATUSES, true)) {
                    throw new DomainException("حالة المستند السابقة ({$latestDoc->status}) لا تسمح بإعادة الإصدار.");
                }

                $supersedesId = (int) $latestDoc->id;
                $attemptNumber = (int) $latestDoc->attempt_number + 1;
            }

            // Resolve active certificate for the unit's current environment (never cross-environment)
            $cert = $this->resolveSigningCertificate($lockedUnit);

            // Reserve next ICV & current PIH (from last committed/generated document on this EGS unit)
            $nextIcv = (int) $lockedUnit->icv_counter + 1;
            $currentPih = (string) ($lockedUnit->last_invoice_hash ?: ZatcaEgsUnit::INITIAL_PIH);
            $newUuid = (string) Str::uuid();

            $chainedData = $baseData->withChainAndIdentity(
                icv: $nextIcv,
                pih: $currentPih,
                uuid: $newUuid,
            );

            // Execute XML build + hash + signature + QR inside transaction.
            // Any exception here rolls back the transaction so ICV and last_invoice_hash remain untouched!
            $artifacts = $pipelineCallback($chainedData, $lockedUnit, $cert);

            $invoiceHash = trim((string) ($artifacts['invoice_hash'] ?? ''));
            $unsignedXml = (string) ($artifacts['unsigned_xml'] ?? '');
            $signedXml = (string) ($artifacts['signed_xml'] ?? '');
            $qrCode = $artifacts['qr_code'] ?? null;

            if ($invoiceHash === '' || $unsignedXml === '' || $signedXml === '') {
                throw new DomainException('مخرجات بناء وتوقيع مستند ZATCA غير مكتملة.');
            }

            // Verify hash matches both unsigned and signed XML
            if (! $this->hashService->verifyInvoiceHash($signedXml, $invoiceHash)) {
                throw new DomainException('تعارض في بصمة الفاتورة (Invoice Hash) بعد التوقيع.');
            }

            $basePath = "zatca/{$lockedUnit->business_id}/{$lockedUnit->branch_id}/unit_{$lockedUnit->id}/icv_{$nextIcv}_{$newUuid}";
            $unsignedPath = "{$basePath}_unsigned.xml";
            $signedPath = "{$basePath}_signed.xml";

            Storage::disk('local')->put($unsignedPath, $unsignedXml);
            Storage::disk('local')->put($signedPath, $signedXml);

            try {
                $doc = ZatcaDocument::create([
                    'business_id'            => $lockedUnit->business_id,
                    'branch_id'              => $lockedUnit->branch_id,
                    'egs_unit_id'            => $lockedUnit->id,
                    'document_type'          => $documentType,
                    'document_id'            => $documentId,
                    'attempt_number'         => $attemptNumber,
                    'supersedes_document_id' => $supersedesId,
                    'invoice_type'           => $chainedData->invoiceType,
                    'invoice_type_code'      => $chainedData->invoiceTypeCode,
                    'invoice_type_subcode'   => $chainedData->invoiceTypeSubcode,
                    'uuid'                   => $newUuid,
                    'icv'                    => $nextIcv,
                    'pih'                    => $currentPih,
                    'invoice_hash'           => $invoiceHash,
                    'qr_code'                => $qrCode,
                    'unsigned_xml_path'      => $unsignedPath,
                    'signed_xml_path'        => $signedPath,
                    'status'                 => 'signed',
                ]);

                // Update EGS unit chain tip atomically in the same transaction
                $lockedUnit->update([
                    'icv_counter'       => $nextIcv,
                    'last_invoice_hash' => $invoiceHash,
                ]);

                $unit->refresh();

                return $doc;
            } catch (Throwable $e) {
                Storage::disk('local')->delete([$unsignedPath, $signedPath]);
                throw $e;
            }
        });
    }

    /**
     * Guard against tampering with an already-committed chain entry's hash, PIH, or ICV.
     */
    public function assertChainIntegrity(ZatcaEgsUnit $unit): array
    {
        $docs = ZatcaDocument::where('egs_unit_id', $unit->id)
            ->orderBy('icv')
            ->get();

        $expectedIcv = 1;
        $expectedPih = ZatcaEgsUnit::INITIAL_PIH;

        foreach ($docs as $doc) {
            if ((int) $doc->icv !== $expectedIcv) {
                throw new DomainException("فجوة أو خلل في تسلسل ICV لوحدة EGS #{$unit->id}: المتوقع {$expectedIcv} والموجود {$doc->icv}.");
            }
            if (! hash_equals($expectedPih, (string) $doc->pih)) {
                throw new DomainException("انقطاع سلسلة PIH عند ICV={$doc->icv} لوحدة EGS #{$unit->id}.");
            }
            $expectedPih = (string) $doc->invoice_hash;
            $expectedIcv++;
        }

        if ((int) $unit->icv_counter !== $expectedIcv - 1) {
            throw new DomainException("عداد icv_counter لوحدة EGS #{$unit->id} لا يطابق آخر مستند في السلسلة.");
        }

        if (! hash_equals($expectedPih, (string) $unit->last_invoice_hash)) {
            throw new DomainException("قيمة last_invoice_hash لوحدة EGS #{$unit->id} لا تطابق Hash آخر مستند.");
        }

        return [
            'valid'             => true,
            'count'             => $docs->count(),
            'icv_counter'       => (int) $unit->icv_counter,
            'last_invoice_hash' => (string) $unit->last_invoice_hash,
        ];
    }

    private function resolveSigningCertificate(ZatcaEgsUnit $unit): ZatcaEgsCertificate
    {
        // Prefer active Production CSID; fall back to active Compliance CSID (for compliance/onboarding checks)
        $prodCert = ZatcaEgsCertificate::where('egs_unit_id', $unit->id)
            ->where('cert_type', ZatcaEgsCertificate::TYPE_PRODUCTION)
            ->where('is_current', true)
            ->where('status', ZatcaEgsCertificate::STATUS_ACTIVE)
            ->first();

        if ($prodCert) {
            if ($prodCert->portal_mode !== $unit->portal_mode) {
                throw new DomainException('رفض أمني: شهادة الإنتاج الحالية تتبع بيئة مختلفة عن بيئة وحدة EGS.');
            }

            return $prodCert;
        }

        return $this->onboardingService->resolveValidCurrentCertificate(
            unit: $unit,
            certType: ZatcaEgsCertificate::TYPE_COMPLIANCE
        );
    }
}
