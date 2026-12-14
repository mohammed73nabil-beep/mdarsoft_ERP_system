<?php

namespace App\Services\Zatca;

use App\Models\SaleReturn;
use App\Models\ZatcaDocument;
use DomainException;

/**
 * Stage 4D: ZATCA Document Router & Safe Lifecycle / Reconciliation Manager.
 *
 * Routing rules per ZATCA official specification:
 *  - Standard (01xxxxx) Tax Invoice (388), Credit Note (381), Debit Note (383) -> Clearance
 *  - Simplified (02xxxxx) Tax Invoice (388), Credit Note (381), Debit Note (383) -> Reporting
 *  - Never routes by invoice_type_code alone or customer VAT number alone.
 *  - For Credit/Debit Notes tied to an original SaleOrder, enforces classification consistency.
 */
class ZatcaDocumentRouter
{
    public const CHANNEL_CLEARANCE = 'clearance';
    public const CHANNEL_REPORTING = 'reporting';

    public function __construct(
        private readonly ZatcaClearanceService $clearanceService,
        private readonly ZatcaReportingService $reportingService,
    ) {}

    public function resolveChannel(ZatcaDocument $document): string
    {
        $type = (string) $document->invoice_type;
        $subcode = (string) $document->invoice_type_subcode;

        if ($type === 'standard') {
            if (! str_starts_with($subcode, '01')) {
                throw new DomainException(
                    "تعارض تصنيف المستند: النوع [standard] لا يتطابق مع الكود الفرعي [{$subcode}]."
                );
            }
            $this->assertNoteMatchesOriginalSale($document);

            return self::CHANNEL_CLEARANCE;
        }

        if ($type === 'simplified') {
            if (! str_starts_with($subcode, '02')) {
                throw new DomainException(
                    "تعارض تصنيف المستند: النوع [simplified] لا يتطابق مع الكود الفرعي [{$subcode}]."
                );
            }
            $this->assertNoteMatchesOriginalSale($document);

            return self::CHANNEL_REPORTING;
        }

        throw new DomainException("تصنيف فاتورة ZATCA غير معروف: [{$type}].");
    }

    /**
     * Route and submit an eligible document (pending, signed, technical_failed)
     * to Clearance or Reporting. Blocks blind re-submission of uncertain documents.
     */
    public function routeAndSubmit(
        ZatcaDocument $document,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
    ): ZatcaDocument {
        $channel = $this->resolveChannel($document);

        return $channel === self::CHANNEL_CLEARANCE
            ? $this->clearanceService->clear($document, $expectedBusinessId, $expectedBranchId, false)
            : $this->reportingService->report($document, $expectedBusinessId, $expectedBranchId, false);
    }

    /**
     * Safe reconciliation path for 'uncertain' documents (after timeout/network drop).
     * ZATCA does NOT provide a status-query API; therefore the operator must verify on
     * the FATOORA portal whether the UUID was actually accepted or not received:
     *  - If not received ('retry_same_xml'): re-submits the EXACT same signed_xml_path (same UUID, ICV, PIH, Hash).
     *  - If already accepted on FATOORA portal ('confirm_accepted'): marks the document cleared/reported
     *    without creating a duplicate submission or consuming a new ICV.
     */
    public function reconcileUncertain(
        ZatcaDocument $document,
        string $resolutionAction,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        ?string $portalNote = null,
    ): ZatcaDocument {
        if ($expectedBusinessId !== null && (int) $document->business_id !== $expectedBusinessId) {
            throw new DomainException('رفض عزل المنشآت: المستند الضريبي لا يتبع المنشأة المحددة.');
        }

        if ($expectedBranchId !== null && (int) $document->branch_id !== $expectedBranchId) {
            throw new DomainException('رفض عزل الفروع: المستند الضريبي لا يتبع الفرع المحدد.');
        }

        if ($document->status !== 'uncertain') {
            throw new DomainException("المصالحة متاحة فقط للمستندات بحالة uncertain (الحالة الحالية: {$document->status}).");
        }

        $channel = $this->resolveChannel($document);

        if ($resolutionAction === 'retry_same_xml') {
            return $channel === self::CHANNEL_CLEARANCE
                ? $this->clearanceService->clear($document, $expectedBusinessId, $expectedBranchId, true)
                : $this->reportingService->report($document, $expectedBusinessId, $expectedBranchId, true);
        }

        if ($resolutionAction === 'confirm_accepted') {
            $resolvedStatus = $channel === self::CHANNEL_CLEARANCE ? 'cleared' : 'reported';

            $document->update([
                'status'        => $resolvedStatus,
                'accepted_at'   => $document->accepted_at ?? now(),
                'error_message' => null,
                'zatca_response' => array_merge(
                    is_array($document->zatca_response) ? $document->zatca_response : [],
                    [
                        'manual_reconciliation' => true,
                        'reconciled_at'         => now()->toIso8601String(),
                        'reconciliation_note'   => $portalNote ?: 'تم تأكيد القبول يدوياً بعد مراجعة بوابة فاتورة.',
                    ]
                ),
            ]);

            return $document->fresh();
        }

        throw new DomainException("إجراء المصالحة غير مدعوم: {$resolutionAction}");
    }

    private function assertNoteMatchesOriginalSale(ZatcaDocument $document): void
    {
        if ($document->document_type !== 'SaleReturn' || ! in_array($document->invoice_type_code, ['381', '383'], true)) {
            return;
        }

        $saleReturn = SaleReturn::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->find($document->document_id);
        if (! $saleReturn || ! $saleReturn->original_sale_id) {
            return;
        }

        $origDoc = ZatcaDocument::where('document_type', 'SaleOrder')
            ->where('document_id', $saleReturn->original_sale_id)
            ->orderByDesc('attempt_number')
            ->first();

        if ($origDoc && $origDoc->invoice_type !== $document->invoice_type) {
            throw new DomainException(
                "تعارض تصنيف الإشعار: الفاتورة الأصلية من نوع [{$origDoc->invoice_type}] بينما الإشعار [{$document->invoice_type}]."
            );
        }
    }
}
