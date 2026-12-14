<?php

namespace App\Services\Zatca;

use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use App\Services\Zatca\Exceptions\ZatcaApiException;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Shared locking, isolation, certificate resolution, and error-state persistence
 * for ZATCA Stage 4 Clearance and Reporting services.
 */
class ZatcaSubmissionSupport
{
    public const TERMINAL_ACCEPTED_STATUSES = [
        'cleared',
        'reported',
        'accepted_with_warnings',
    ];

    public const ELIGIBLE_SEND_STATUSES = [
        'pending',
        'signed',
        'technical_failed',
    ];

    public function __construct(
        private readonly ZatcaOnboardingService $onboardingService,
    ) {}

    /**
     * Lock the document row, verify scope/eligibility/environment, resolve the active
     * Production CSID, load the exact signed XML, and transition status to 'submitting'.
     *
     * @return array{
     *     document: ZatcaDocument,
     *     unit: ZatcaEgsUnit,
     *     certificate: ZatcaEgsCertificate,
     *     signed_xml: string,
     *     invoice_base64: string
     * }
     */
    public function prepareForSubmission(
        ZatcaDocument $document,
        string $expectedInvoiceType,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $allowUncertainRetry = false,
    ): array {
        return DB::transaction(function () use (
            $document,
            $expectedInvoiceType,
            $expectedBusinessId,
            $expectedBranchId,
            $allowUncertainRetry,
        ): array {
            /** @var ZatcaDocument $lockedDoc */
            $lockedDoc = ZatcaDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($expectedBusinessId !== null && (int) $lockedDoc->business_id !== $expectedBusinessId) {
                throw new DomainException('رفض عزل المنشآت: المستند الضريبي لا يتبع المنشأة المحددة.');
            }

            if ($expectedBranchId !== null && (int) $lockedDoc->branch_id !== $expectedBranchId) {
                throw new DomainException('رفض عزل الفروع: المستند الضريبي لا يتبع الفرع المحدد.');
            }

            if ($lockedDoc->invoice_type !== $expectedInvoiceType) {
                throw new DomainException(
                    "تعارض توجيه المستند: نوع المستند [{$lockedDoc->invoice_type}] لا يتطابق مع المسار المطلوب [{$expectedInvoiceType}]."
                );
            }

            if (in_array($lockedDoc->status, self::TERMINAL_ACCEPTED_STATUSES, true)) {
                throw new DomainException("المستند ({$lockedDoc->uuid}) مقبول نهائياً مسبقاً بحالة [{$lockedDoc->status}] ولا يجوز إعادة إرساله.");
            }

            if ($lockedDoc->status === 'rejected') {
                throw new DomainException('المستند مرفوض مسبقاً؛ يجب تصحيح البيانات وإعادة إصداره كمحاولة جديدة عبر سلسلة EGS بدلاً من إعادة إرساله.');
            }

            if ($lockedDoc->status === 'submitting') {
                throw new DomainException('المستند قيد الإرسال حالياً ولا يمكن إرساله مرتين بالتوازي.');
            }

            if ($lockedDoc->status === 'uncertain' && ! $allowUncertainRetry) {
                throw new DomainException(
                    "المستند ({$lockedDoc->uuid}) في حالة غير مؤكدة (uncertain) بعد انقطاع اتصال سابق؛ يُمنع إعادة الإرسال التلقائي قبل المصالحة والتحقق."
                );
            }

            $allowed = self::ELIGIBLE_SEND_STATUSES;
            if ($allowUncertainRetry) {
                $allowed[] = 'uncertain';
            }

            if (! in_array($lockedDoc->status, $allowed, true)) {
                throw new DomainException("حالة المستند [{$lockedDoc->status}] غير مؤهلة للإرسال.");
            }

            /** @var ZatcaEgsUnit $unit */
            $unit = ZatcaEgsUnit::where('id', $lockedDoc->egs_unit_id)->firstOrFail();
            if (! $unit->is_active) {
                throw new DomainException('وحدة EGS المرتبطة بالمستند معطّلة.');
            }

            if ((int) $unit->business_id !== (int) $lockedDoc->business_id || (int) $unit->branch_id !== (int) $lockedDoc->branch_id) {
                throw new DomainException('تعارض في عزل المنشأة أو الفرع بين المستند ووحدة EGS.');
            }

            // Strictly resolve active Production CSID in the exact same environment as the EGS unit
            $cert = $this->onboardingService->resolveValidCurrentCertificate(
                unit: $unit,
                certType: ZatcaEgsCertificate::TYPE_PRODUCTION,
                expectedBusinessId: (int) $lockedDoc->business_id,
                expectedBranchId: (int) $lockedDoc->branch_id,
            );

            if (empty($lockedDoc->signed_xml_path) || ! Storage::disk('local')->exists($lockedDoc->signed_xml_path)) {
                throw new DomainException('ملف XML الموقّع غير موجود في التخزين المحلي.');
            }

            $signedXml = (string) Storage::disk('local')->get($lockedDoc->signed_xml_path);
            if (trim($signedXml) === '') {
                throw new DomainException('ملف XML الموقّع فارغ.');
            }

            $isRetry = in_array($lockedDoc->status, ['technical_failed', 'uncertain'], true)
                || $lockedDoc->submitted_at !== null;

            $lockedDoc->update([
                'status'       => 'submitting',
                'send_retries' => $isRetry ? ((int) $lockedDoc->send_retries + 1) : (int) $lockedDoc->send_retries,
                'submitted_at' => now(),
            ]);

            return [
                'document'       => $lockedDoc->fresh(),
                'unit'           => $unit,
                'certificate'    => $cert,
                'signed_xml'     => $signedXml,
                'invoice_base64' => base64_encode($signedXml),
            ];
        });
    }

    /**
     * Persist exception outcome safely without losing the document, ICV, PIH, or signed XML.
     */
    public function handleSubmissionException(ZatcaDocument $document, ZatcaApiException $e): ZatcaDocument
    {
        $body = $e->responseBody;
        $warnings = $this->extractWarnings($body);

        if ($e->isNetworkOrUncertain) {
            $newStatus = 'uncertain';
        } elseif ($this->isBusinessRejection($e->httpStatus, $body)) {
            $newStatus = 'rejected';
        } else {
            // HTTP 401/403/500 or unexpected transport/auth error -> technical_failed
            $newStatus = 'technical_failed';
        }

        $document->update([
            'status'           => $newStatus,
            'last_http_status' => $e->httpStatus,
            'zatca_warnings'   => ! empty($warnings) ? $warnings : $document->zatca_warnings,
            'zatca_response'   => ! empty($body) ? $body : $document->zatca_response,
            'error_message'    => $e->getMessage(),
        ]);

        return $document->fresh();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<int, array<string, mixed>|string>
     */
    public function extractWarnings(array $body): array
    {
        $warnings = $body['validationResults']['warningMessages'] ?? [];

        return is_array($warnings) ? array_values($warnings) : [];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<int, string>
     */
    public function extractErrors(array $body): array
    {
        $raw = $body['validationResults']['errorMessages'] ?? [];
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (is_string($item)) {
                $out[] = $item;
            } elseif (is_array($item)) {
                $code = (string) ($item['code'] ?? '');
                $msg = (string) ($item['message'] ?? '');
                $combined = trim("{$code}: {$msg}", ': ');
                if ($combined !== '') {
                    $out[] = $combined;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function isBusinessRejection(?int $httpStatus, array $body): bool
    {
        if (in_array($httpStatus, [400, 422], true)) {
            return true;
        }

        $valStatus = strtoupper((string) ($body['validationResults']['status'] ?? ''));
        $clearance = strtoupper((string) ($body['clearanceStatus'] ?? ''));
        $reporting = strtoupper((string) ($body['reportingStatus'] ?? ''));

        return $valStatus === 'ERROR'
            || $clearance === 'NOT_CLEARED'
            || $reporting === 'NOT_REPORTED';
    }
}
