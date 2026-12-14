<?php

namespace App\Services\Zatca;

use App\Models\ZatcaDocument;
use App\Services\Zatca\Exceptions\ZatcaApiException;

/**
 * Stage 4C: Simplified Invoice Reporting Service (POST /invoices/reporting/single).
 *
 * Handles Simplified (02xxxxx) Tax Invoices (388), Credit Notes (381), and Debit Notes (383).
 * Inspects reportingStatus & validationResults explicitly instead of relying on HTTP 200 alone.
 */
class ZatcaReportingService
{
    public function __construct(
        private readonly ZatcaApiClient $apiClient,
        private readonly ZatcaSubmissionSupport $support,
    ) {}

    public function report(
        ZatcaDocument $document,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $allowUncertainRetry = false,
    ): ZatcaDocument {
        $prepared = $this->support->prepareForSubmission(
            document: $document,
            expectedInvoiceType: 'simplified',
            expectedBusinessId: $expectedBusinessId,
            expectedBranchId: $expectedBranchId,
            allowUncertainRetry: $allowUncertainRetry,
        );

        /** @var ZatcaDocument $lockedDoc */
        $lockedDoc = $prepared['document'];
        $unit = $prepared['unit'];
        $cert = $prepared['certificate'];

        try {
            $result = $this->apiClient->reportInvoice(
                portalMode: $unit->portal_mode,
                productionCsid: (string) $cert->csid,
                productionSecret: (string) $cert->secret_encrypted,
                payload: [
                    'invoiceHash' => (string) $lockedDoc->invoice_hash,
                    'uuid'        => (string) $lockedDoc->uuid,
                    'invoice'     => $prepared['invoice_base64'],
                ],
            );
        } catch (ZatcaApiException $e) {
            return $this->support->handleSubmissionException($lockedDoc, $e);
        }

        $httpStatus = (int) $result['http_status'];
        $body = $result['body'];
        $reportingStatus = strtoupper((string) ($body['reportingStatus'] ?? ''));
        $validationStatus = strtoupper((string) ($body['validationResults']['status'] ?? ''));
        $warnings = $this->support->extractWarnings($body);
        $errors = $this->support->extractErrors($body);

        // Never treat HTTP 200 alone as accepted without inspecting reportingStatus & validationResults
        if ($reportingStatus !== 'REPORTED' || $validationStatus === 'ERROR') {
            $lockedDoc->update([
                'status'           => 'rejected',
                'last_http_status' => $httpStatus,
                'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
                'zatca_response'   => $body,
                'error_message'    => ! empty($errors)
                    ? implode(' | ', $errors)
                    : "لم يتم قبول الإبلاغ في Reporting (reportingStatus={$reportingStatus}).",
            ]);

            return $lockedDoc->fresh();
        }

        $finalStatus = (! empty($warnings) || $validationStatus === 'WARNING')
            ? 'accepted_with_warnings'
            : 'reported';

        $lockedDoc->update([
            'status'           => $finalStatus,
            'last_http_status' => $httpStatus,
            'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
            'zatca_response'   => $body,
            'error_message'    => null,
            'accepted_at'      => now(),
        ]);

        return $lockedDoc->fresh();
    }
}
