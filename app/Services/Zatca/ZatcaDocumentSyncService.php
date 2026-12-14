<?php

namespace App\Services\Zatca;

use App\Models\Branch;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Scopes\BranchScope;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Models\ZatcaSyncLog;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Stage 4 (Phase E3): Unified ZATCA Document Synchronization Orchestrator.
 *
 * Coordinates SaleOrder (388 / 383) and SaleReturn (381) through:
 *   ZatcaInvoiceDataMapper -> ZatcaChainService -> ZatcaDocumentRouter -> Commercial Summary & Redacted Sync Log.
 *
 * Guarantees:
 *  - Strict multi-tenant isolation by (business_id, branch_id) — never falls back to Business::first().
 *  - Rejects draft/cancelled documents before touching ZatcaDocument or reserving ICV.
 *  - Idempotent for accepted (cleared/reported/accepted_with_warnings), uncertain, and signed/technical_failed retries.
 *  - Completely decoupled from JournalService, AccountingService, and StockService.
 */
class ZatcaDocumentSyncService
{
    public const LEGACY_STATUS_MAP = [
        ZatcaDocument::STATUS_CLEARED                => 'accepted',
        ZatcaDocument::STATUS_REPORTED               => 'accepted',
        ZatcaDocument::STATUS_ACCEPTED_WITH_WARNINGS => 'accepted',
        ZatcaDocument::STATUS_REJECTED               => 'rejected',
        ZatcaDocument::STATUS_SUBMITTING             => 'submitted',
        ZatcaDocument::STATUS_UNCERTAIN              => 'submitted',
        ZatcaDocument::STATUS_PENDING                => 'pending',
        ZatcaDocument::STATUS_SIGNED                 => 'pending',
        ZatcaDocument::STATUS_TECHNICAL_FAILED       => 'pending',
    ];

    public function __construct(
        private readonly ZatcaInvoiceDataMapper $mapper,
        private readonly ZatcaUblXmlBuilder $xmlBuilder,
        private readonly ZatcaDigitalSignatureService $signatureService,
        private readonly ZatcaQrCodeService $qrCodeService,
        private readonly ZatcaChainService $chainService,
        private readonly ZatcaDocumentRouter $router,
        private readonly ZatcaCanonicalizationService $canonicalizer,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function syncSaleOrder(
        SaleOrder $order,
        ?int $egsUnitId = null,
        ?int $userId = null,
        array $context = [],
    ): ZatcaDocument {
        return $this->syncDocument($order, $egsUnitId, $userId, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function syncSaleReturn(
        SaleReturn $saleReturn,
        ?int $egsUnitId = null,
        ?int $userId = null,
        array $context = [],
    ): ZatcaDocument {
        return $this->syncDocument($saleReturn, $egsUnitId, $userId, $context);
    }

    /**
     * Unified entry point for SaleOrder and SaleReturn synchronization.
     *
     * @param  array<string, mixed>  $context
     */
    public function syncDocument(
        mixed $commercialDoc,
        ?int $egsUnitId = null,
        ?int $userId = null,
        array $context = [],
    ): ZatcaDocument {
        if (! $commercialDoc instanceof SaleOrder && ! $commercialDoc instanceof SaleReturn) {
            throw new InvalidArgumentException('نوع المستند غير مدعوم للمزامنة مع ZATCA؛ المسموح SaleOrder أو SaleReturn فقط.');
        }

        $this->assertCommercialDocumentEligible($commercialDoc);

        [$businessId, $branchId] = $this->resolveDocumentScope($commercialDoc);
        $documentType = $commercialDoc::zatcaDocumentType();
        $documentId = (int) $commercialDoc->getKey();

        $unit = $this->resolveEgsUnitForDocument($commercialDoc, $egsUnitId);

        $latestDoc = ZatcaDocument::where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->orderByDesc('attempt_number')
            ->first();

        // 1. Already accepted -> idempotent return without HTTP or new ICV
        if ($latestDoc && in_array($latestDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)) {
            $this->syncCommercialSummary($commercialDoc, $latestDoc, $unit->portal_mode);

            return $latestDoc;
        }

        // 2. Uncertain -> block blind re-submission; require manual reconcileUncertain()
        if ($latestDoc && $latestDoc->status === ZatcaDocument::STATUS_UNCERTAIN) {
            $reconcileMsg = "المستند ({$latestDoc->uuid}) في حالة غير مؤكدة (uncertain) ويتطلب مصالحة يدوية عبر reconcileUncertain() قبل أي إعادة إرسال.";
            $this->syncCommercialSummary($commercialDoc, $latestDoc, $unit->portal_mode, $reconcileMsg);
            $this->writeSyncLog(
                documentType: $documentType,
                documentId: $documentId,
                branchId: $branchId,
                portalMode: $unit->portal_mode,
                status: 'uncertain',
                requestPayload: [
                    'uuid'        => $latestDoc->uuid,
                    'icv'         => $latestDoc->icv,
                    'egs_unit_id' => $unit->id,
                    'action'      => 'blocked_blind_retry',
                ],
                responsePayload: $latestDoc->zatca_response,
                errorMessage: $reconcileMsg,
                userId: $userId,
            );

            return $latestDoc;
        }

        // Guard core production calls before committing or submitting
        if ($unit->portal_mode === 'core' && ! config('zatca.allow_production_calls', false)) {
            $guardMsg = 'الاتصال المباشر ببيئة الإنتاج الفعلية لـ ZATCA (core) معطّل حالياً بموجب ضوابط الأمان (ZATCA_ALLOW_PRODUCTION_CALLS=false).';
            $this->writeSyncLog(
                documentType: $documentType,
                documentId: $documentId,
                branchId: $branchId,
                portalMode: $unit->portal_mode,
                status: 'blocked',
                requestPayload: [
                    'egs_unit_id' => $unit->id,
                    'portal_mode' => $unit->portal_mode,
                ],
                responsePayload: null,
                errorMessage: $guardMsg,
                userId: $userId,
            );

            throw new RuntimeException($guardMsg);
        }

        // 3. Reuse existing signed or technical_failed document (same signed_xml_path, no new ICV/XML)
        if ($latestDoc && in_array($latestDoc->status, [ZatcaDocument::STATUS_SIGNED, ZatcaDocument::STATUS_TECHNICAL_FAILED], true)) {
            if ((int) $latestDoc->egs_unit_id !== (int) $unit->id) {
                throw new DomainException('لا يمكن إعادة إرسال مستند موقّع عبر وحدة EGS مختلفة عن الوحدة التي أصدرته.');
            }

            $docToSubmit = $latestDoc;
        } else {
            // 4. New document or re-issue after rejection
            $docToSubmit = $this->buildAndCommitDocument($commercialDoc, $unit, $businessId, $branchId, $context);
        }

        try {
            $finalDoc = $this->router->routeAndSubmit($docToSubmit, $businessId, $branchId);
        } catch (Throwable $e) {
            $this->writeSyncLog(
                documentType: $documentType,
                documentId: $documentId,
                branchId: $branchId,
                portalMode: $unit->portal_mode,
                status: 'failed',
                requestPayload: [
                    'uuid'        => $docToSubmit->uuid,
                    'icv'         => $docToSubmit->icv,
                    'egs_unit_id' => $unit->id,
                ],
                responsePayload: null,
                errorMessage: $e->getMessage(),
                userId: $userId,
            );

            throw $e;
        }

        $this->syncCommercialSummary($commercialDoc, $finalDoc, $unit->portal_mode);

        $this->writeSyncLog(
            documentType: $documentType,
            documentId: $documentId,
            branchId: $branchId,
            portalMode: $unit->portal_mode,
            status: $this->mapSyncLogStatus($finalDoc->status),
            requestPayload: [
                'uuid'                 => $finalDoc->uuid,
                'icv'                  => $finalDoc->icv,
                'egs_unit_id'          => $unit->id,
                'invoice_type'         => $finalDoc->invoice_type,
                'invoice_type_code'    => $finalDoc->invoice_type_code,
                'invoice_type_subcode' => $finalDoc->invoice_type_subcode,
                'attempt_number'       => $finalDoc->attempt_number,
            ],
            responsePayload: $finalDoc->zatca_response,
            errorMessage: $finalDoc->error_message,
            userId: $userId,
        );

        return $finalDoc;
    }

    /**
     * Resolve and validate the active EGS unit for the document's (business_id, branch_id).
     */
    public function resolveEgsUnitForDocument(SaleOrder|SaleReturn $commercialDoc, ?int $egsUnitId = null): ZatcaEgsUnit
    {
        [$businessId, $branchId] = $this->resolveDocumentScope($commercialDoc);

        if ($egsUnitId !== null) {
            $unit = ZatcaEgsUnit::where('id', $egsUnitId)->first();
            if (! $unit) {
                throw new DomainException("وحدة EGS المحددة ({$egsUnitId}) غير موجودة.");
            }
            if ((int) $unit->business_id !== $businessId || (int) $unit->branch_id !== $branchId) {
                throw new DomainException('رفض عزل المنشآت/الفروع: وحدة EGS المحددة لا تتبع منشأة أو فرع المستند.');
            }
            if (! $unit->is_active) {
                throw new DomainException('وحدة EGS المحددة معطّلة ولا يمكن استخدامها للمزامنة.');
            }

            return $unit;
        }

        $unit = ZatcaEgsUnit::where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN onboarding_status = ? THEN 0 ELSE 1 END", [ZatcaEgsUnit::STATUS_ACTIVE])
            ->orderByDesc('id')
            ->first();

        if (! $unit) {
            throw new DomainException("لا توجد وحدة EGS نشطة مرتبطة بالمنشأة ({$businessId}) والفرع ({$branchId}).");
        }

        return $unit;
    }

    public function mapZatcaStatusToLegacy(?string $zatcaStatus): string
    {
        return self::LEGACY_STATUS_MAP[$zatcaStatus ?? ''] ?? 'pending';
    }

    private function assertCommercialDocumentEligible(SaleOrder|SaleReturn $commercialDoc): void
    {
        if (in_array($commercialDoc->status, ['draft', 'cancelled'], true)) {
            throw new DomainException('لا يمكن مزامنة مستند مسودة أو ملغى مع ZATCA أو حجز رقم ICV له.');
        }

        if ($commercialDoc instanceof SaleReturn && $commercialDoc->status !== 'confirmed') {
            throw new DomainException('لا يمكن مزامنة مرتجع مبيعات غير مؤكد مع ZATCA.');
        }
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveDocumentScope(SaleOrder|SaleReturn $commercialDoc): array
    {
        $branchId = (int) $commercialDoc->branch_id;
        if ($branchId <= 0) {
            throw new DomainException('المستند التجاري غير مرتبط بفرع صالح.');
        }

        $branch = Branch::withoutGlobalScope(BranchScope::class)->find($branchId);
        if (! $branch || ! $branch->business_id) {
            throw new DomainException('تعذر تحديد المنشأة التابعة لفرع المستند التجاري.');
        }

        return [(int) $branch->business_id, $branchId];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function buildAndCommitDocument(
        SaleOrder|SaleReturn $commercialDoc,
        ZatcaEgsUnit $unit,
        int $businessId,
        int $branchId,
        array $context,
    ): ZatcaDocument {
        $dto = $commercialDoc instanceof SaleOrder
            ? $this->mapper->fromSaleOrder($commercialDoc, $context)
            : $this->mapper->fromSaleReturn($commercialDoc, $context);

        return $this->chainService->commitDocumentToChain(
            unit: $unit,
            baseData: $dto,
            documentType: $commercialDoc::zatcaDocumentType(),
            documentId: (int) $commercialDoc->getKey(),
            pipelineCallback: function (ZatcaInvoiceData $chainedData, ZatcaEgsUnit $lockedUnit, ?ZatcaEgsCertificate $cert): array {
                if (! $cert) {
                    throw new DomainException('لا توجد شهادة توقيع نشطة لوحدة EGS في البيئة الحالية.');
                }

                $unsignedXml = $this->xmlBuilder->buildUnsignedXml($chainedData);
                $signed = $this->signatureService->signWithEgsCertificate($unsignedXml, $cert);
                $qr = $this->qrCodeService->generateFromSignedXml($signed['signed_xml']);
                $finalSignedXml = $this->qrCodeService->injectQrIntoSignedXml($signed['signed_xml'], $qr);

                return [
                    'unsigned_xml' => $unsignedXml,
                    'signed_xml'   => $finalSignedXml,
                    'invoice_hash' => $signed['invoice_hash'],
                    'qr_code'      => $qr,
                ];
            },
            expectedBusinessId: $businessId,
            expectedBranchId: $branchId,
        );
    }

    private function syncCommercialSummary(
        SaleOrder|SaleReturn $commercialDoc,
        ZatcaDocument $zatcaDoc,
        string $portalMode,
        ?string $overrideError = null,
    ): void {
        $qrCode = $zatcaDoc->qr_code;

        // For cleared B2B Standard documents, extract the Authority-stamped QR from cleared_xml_path when available
        if (
            $zatcaDoc->invoice_type === 'standard'
            && in_array($zatcaDoc->status, [ZatcaDocument::STATUS_CLEARED, ZatcaDocument::STATUS_ACCEPTED_WITH_WARNINGS], true)
            && ! empty($zatcaDoc->cleared_xml_path)
            && Storage::disk('local')->exists($zatcaDoc->cleared_xml_path)
        ) {
            $extractedQr = $this->extractQrFromXml((string) Storage::disk('local')->get($zatcaDoc->cleared_xml_path));
            if ($extractedQr !== null && $extractedQr !== '') {
                $qrCode = $extractedQr;
            }
        }

        $legacyStatus = $this->mapZatcaStatusToLegacy($zatcaDoc->status);
        $errorText = $overrideError ?? $zatcaDoc->error_message;
        if (in_array($zatcaDoc->status, ZatcaSubmissionSupport::TERMINAL_ACCEPTED_STATUSES, true)) {
            $errorText = null;
        }

        $commercialDoc->update([
            'zatca_uuid'         => $zatcaDoc->uuid,
            'invoice_hash'       => $zatcaDoc->invoice_hash,
            'qr_code'            => $qrCode,
            'zatca_status'       => $legacyStatus,
            'zatca_submitted_at' => $zatcaDoc->submitted_at ?? $zatcaDoc->accepted_at ?? now(),
            'zatca_portal_mode'  => $portalMode,
            'zatca_error'        => $errorText,
        ]);
    }

    private function extractQrFromXml(string $xml): ?string
    {
        try {
            $dom = $this->canonicalizer->load($xml);
            $xp = $this->canonicalizer->xpath($dom);
            $nodes = $xp->query("/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='QR']/cac:Attachment/cbc:EmbeddedDocumentBinaryObject");
            if ($nodes && $nodes->length > 0) {
                $val = trim((string) $nodes->item(0)?->nodeValue);

                return $val !== '' ? $val : null;
            }
        } catch (Throwable) {
            // Fall back to ZatcaDocument::qr_code if cleared XML QR tag is absent or unreadable
        }

        return null;
    }

    private function mapSyncLogStatus(string $zatcaDocStatus): string
    {
        return match ($zatcaDocStatus) {
            ZatcaDocument::STATUS_ACCEPTED_WITH_WARNINGS => 'accepted_warnings',
            default                                      => mb_substr($zatcaDocStatus, 0, 20),
        };
    }

    /**
     * @param  array<string, mixed>|null  $requestPayload
     * @param  array<string, mixed>|null  $responsePayload
     */
    private function writeSyncLog(
        string $documentType,
        int $documentId,
        int $branchId,
        string $portalMode,
        string $status,
        ?array $requestPayload,
        ?array $responsePayload,
        ?string $errorMessage,
        ?int $userId,
    ): void {
        ZatcaSyncLog::create([
            'document_type'    => $documentType,
            'document_id'      => $documentId,
            'branch_id'        => $branchId,
            'portal_mode'      => $portalMode,
            'status'           => mb_substr($status, 0, 20),
            'request_payload'  => $requestPayload !== null ? $this->sanitizePayload($requestPayload) : null,
            'response_payload' => $responsePayload !== null ? $this->sanitizePayload($responsePayload) : null,
            'error_message'    => $errorMessage !== null ? $this->sanitizeString($errorMessage) : null,
            'user_id'          => $userId ?? Auth::id(),
        ]);
    }

    private function sanitizePayload(mixed $value): mixed
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && preg_match('/csid|secret|private_key|authorization|otp|password|token/i', $key)) {
                    $clean[$key] = '***REDACTED***';
                } else {
                    $clean[$key] = $this->sanitizePayload($item);
                }
            }

            return $clean;
        }

        if (is_string($value)) {
            return $this->sanitizeString($value);
        }

        return $value;
    }

    private function sanitizeString(string $text): string
    {
        $text = preg_replace('/-----BEGIN [A-Z0-9 ]+-----.*?-----END [A-Z0-9 ]+-----/s', '***REDACTED_PEM***', $text) ?? $text;
        $text = preg_replace('/Basic\s+[A-Za-z0-9+\/=]+/i', 'Basic ***REDACTED***', $text) ?? $text;

        return $text;
    }
}
