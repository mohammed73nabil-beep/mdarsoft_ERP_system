<?php

namespace App\Services\Zatca;

use App\Models\ZatcaDocument;
use App\Services\Zatca\Exceptions\ZatcaApiException;
use Illuminate\Support\Facades\Storage;

/**
 * Stage 4B: Standard Invoice Clearance Service (POST /invoices/clearance/single).
 *
 * Handles Standard (01xxxxx) Tax Invoices (388), Credit Notes (381), and Debit Notes (383).
 * Verifies clearanceStatus, validationResults, and identity/hash consistency of the cleared XML
 * returned by ZATCA while preserving the original signed XML untouched.
 */
class ZatcaClearanceService
{
    public function __construct(
        private readonly ZatcaApiClient $apiClient,
        private readonly ZatcaSubmissionSupport $support,
        private readonly ZatcaCanonicalizationService $canonicalizer,
        private readonly ZatcaInvoiceHashService $hashService,
    ) {}

    public function clear(
        ZatcaDocument $document,
        ?int $expectedBusinessId = null,
        ?int $expectedBranchId = null,
        bool $allowUncertainRetry = false,
    ): ZatcaDocument {
        $prepared = $this->support->prepareForSubmission(
            document: $document,
            expectedInvoiceType: 'standard',
            expectedBusinessId: $expectedBusinessId,
            expectedBranchId: $expectedBranchId,
            allowUncertainRetry: $allowUncertainRetry,
        );

        /** @var ZatcaDocument $lockedDoc */
        $lockedDoc = $prepared['document'];
        $unit = $prepared['unit'];
        $cert = $prepared['certificate'];

        try {
            $result = $this->apiClient->clearInvoice(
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
        $clearanceStatus = strtoupper((string) ($body['clearanceStatus'] ?? ''));
        $validationStatus = strtoupper((string) ($body['validationResults']['status'] ?? ''));
        $warnings = $this->support->extractWarnings($body);
        $errors = $this->support->extractErrors($body);

        // Never treat HTTP 200 alone as accepted without inspecting clearanceStatus & validationResults
        if ($clearanceStatus !== 'CLEARED' || $validationStatus === 'ERROR') {
            $lockedDoc->update([
                'status'           => 'rejected',
                'last_http_status' => $httpStatus,
                'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
                'zatca_response'   => $body,
                'error_message'    => ! empty($errors)
                    ? implode(' | ', $errors)
                    : "لم يتم اعتماد الفاتورة في Clearance (clearanceStatus={$clearanceStatus}).",
            ]);

            return $lockedDoc->fresh();
        }

        // Decode & verify returned clearedInvoice XML against the requested document
        $clearedBase64 = trim((string) ($body['clearedInvoice'] ?? ''));
        $clearedXml = $clearedBase64 !== '' ? base64_decode($clearedBase64, true) : false;

        if ($clearedXml === false || trim((string) $clearedXml) === '') {
            $lockedDoc->update([
                'status'           => 'technical_failed',
                'last_http_status' => $httpStatus,
                'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
                'zatca_response'   => $body,
                'error_message'    => 'استجابة Clearance من ZATCA مقبولة ولكن حقل clearedInvoice مفقود أو تالف.',
            ]);

            return $lockedDoc->fresh();
        }

        $identityError = $this->verifyClearedXmlMatchesDocument($lockedDoc, $prepared['signed_xml'], (string) $clearedXml);
        if ($identityError !== null) {
            $lockedDoc->update([
                'status'           => 'technical_failed',
                'last_http_status' => $httpStatus,
                'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
                'zatca_response'   => $body,
                'error_message'    => $identityError,
            ]);

            return $lockedDoc->fresh();
        }

        $clearedPath = str_replace('_signed.xml', '_cleared.xml', (string) $lockedDoc->signed_xml_path);
        if ($clearedPath === $lockedDoc->signed_xml_path) {
            $clearedPath = "zatca/{$lockedDoc->business_id}/{$lockedDoc->branch_id}/unit_{$lockedDoc->egs_unit_id}/icv_{$lockedDoc->icv}_{$lockedDoc->uuid}_cleared.xml";
        }

        Storage::disk('local')->put($clearedPath, (string) $clearedXml);

        $finalStatus = (! empty($warnings) || $validationStatus === 'WARNING')
            ? 'accepted_with_warnings'
            : 'cleared';

        $lockedDoc->update([
            'cleared_xml_path' => $clearedPath,
            'status'           => $finalStatus,
            'last_http_status' => $httpStatus,
            'zatca_warnings'   => ! empty($warnings) ? $warnings : null,
            'zatca_response'   => $body,
            'error_message'    => null,
            'accepted_at'      => now(),
        ]);

        return $lockedDoc->fresh();
    }

    /**
     * ZATCA's cleared XML may inject the Authority's cryptographic stamp and QR code inside
     * UBLExtensions/QR, so byte-for-byte equality with signed XML is NOT expected.
     * Instead, verify UUID, ID, and canonical Invoice Hash match the requested document.
     */
    private function verifyClearedXmlMatchesDocument(
        ZatcaDocument $doc,
        string $sentSignedXml,
        string $clearedXml,
    ): ?string {
        try {
            $sentDom = $this->canonicalizer->load($sentSignedXml);
            $sentXp = $this->canonicalizer->xpath($sentDom);
            $sentId = trim((string) $sentXp->query('/ubl:Invoice/cbc:ID')->item(0)?->nodeValue);

            $clearedDom = $this->canonicalizer->load($clearedXml);
            $clearedXp = $this->canonicalizer->xpath($clearedDom);
            $clearedUuid = trim((string) $clearedXp->query('/ubl:Invoice/cbc:UUID')->item(0)?->nodeValue);
            $clearedId = trim((string) $clearedXp->query('/ubl:Invoice/cbc:ID')->item(0)?->nodeValue);
        } catch (\Throwable $e) {
            return 'ملف clearedInvoice المعاد من ZATCA ليس مستند XML صالحاً: ' . $e->getMessage();
        }

        if ($clearedUuid !== (string) $doc->uuid || ($sentId !== '' && $clearedId !== $sentId)) {
            return "عدم تطابق هوية المستند المعاد من ZATCA (UUID={$clearedUuid}, ID={$clearedId}) مع المستند المرسل ({$doc->uuid}, {$sentId}).";
        }

        if (! $this->hashService->verifyInvoiceHash($clearedXml, (string) $doc->invoice_hash)) {
            return 'تعارض بصمة الفاتورة (Invoice Hash) في المستند المعاد من ZATCA مقارنة بالمستند الأصلي المرسل.';
        }

        return null;
    }
}
