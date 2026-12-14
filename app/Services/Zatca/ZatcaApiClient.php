<?php

namespace App\Services\Zatca;

use App\Services\Zatca\Exceptions\ZatcaApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class ZatcaApiClient
{
    private const UNCERTAIN_HTTP_STATUSES = [408, 502, 503, 504];

    /**
     * Stage A: Request Compliance CSID using Base64-encoded PEM CSR and single-use OTP.
     *
     * @return array<string, mixed>
     */
    public function issueComplianceCsid(string $portalMode, string $csrBase64, string $otp): array
    {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.compliance_csid', '/compliance'));

        return $this->send(
            method: 'POST',
            url: $url,
            headers: [
                'OTP' => $otp,
            ],
            payload: [
                'csr' => $csrBase64,
            ],
            secretsToRedact: [$otp]
        );
    }

    /**
     * Stage B: Submit a compliance invoice/note check using Compliance CSID & Secret.
     *
     * @param  array{invoiceHash: string, uuid: string, invoice: string}  $payload
     * @return array<string, mixed>
     */
    public function checkComplianceInvoice(
        string $portalMode,
        string $complianceCsid,
        string $complianceSecret,
        array $payload,
    ): array {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.compliance_invoices', '/compliance/invoices'));
        $basicToken = base64_encode("{$complianceCsid}:{$complianceSecret}");

        return $this->send(
            method: 'POST',
            url: $url,
            headers: [
                'Authorization'   => "Basic {$basicToken}",
                'Accept-Language' => (string) config('zatca.http.accept_language', 'ar'),
            ],
            payload: [
                'invoiceHash' => $payload['invoiceHash'],
                'uuid'        => $payload['uuid'],
                'invoice'     => $payload['invoice'],
            ],
            secretsToRedact: [$complianceCsid, $complianceSecret, $basicToken]
        );
    }

    /**
     * Stage C: Request Production CSID using Compliance CSID, Secret, and compliance_request_id.
     *
     * @return array<string, mixed>
     */
    public function issueProductionCsid(
        string $portalMode,
        string $complianceCsid,
        string $complianceSecret,
        string $complianceRequestId,
    ): array {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.production_csids', '/production/csids'));
        $basicToken = base64_encode("{$complianceCsid}:{$complianceSecret}");

        return $this->send(
            method: 'POST',
            url: $url,
            headers: [
                'Authorization' => "Basic {$basicToken}",
            ],
            payload: [
                'compliance_request_id' => $complianceRequestId,
            ],
            secretsToRedact: [$complianceCsid, $complianceSecret, $basicToken]
        );
    }

    /**
     * Certificate Renewal: Renew Production CSID via PATCH /production/csids with OTP and new CSR.
     *
     * @return array<string, mixed>
     */
    public function renewProductionCsid(
        string $portalMode,
        string $currentProductionCsid,
        string $currentProductionSecret,
        string $newCsrBase64,
        string $otp,
    ): array {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.production_csids', '/production/csids'));
        $basicToken = base64_encode("{$currentProductionCsid}:{$currentProductionSecret}");

        return $this->send(
            method: 'PATCH',
            url: $url,
            headers: [
                'Authorization'   => "Basic {$basicToken}",
                'OTP'             => $otp,
                'Accept-Language' => (string) config('zatca.http.accept_language', 'ar'),
            ],
            payload: [
                'csr' => $newCsrBase64,
            ],
            secretsToRedact: [$currentProductionCsid, $currentProductionSecret, $basicToken, $otp]
        );
    }

    /**
     * Stage 4B: Clear a Standard (B2B) Tax Invoice or Credit/Debit Note via POST /invoices/clearance/single.
     *
     * @param  array{invoiceHash: string, uuid: string, invoice: string}  $payload
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function clearInvoice(
        string $portalMode,
        string $productionCsid,
        string $productionSecret,
        array $payload,
    ): array {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.clearance_single', '/invoices/clearance/single'));
        $basicToken = base64_encode("{$productionCsid}:{$productionSecret}");

        return $this->sendWithMeta(
            method: 'POST',
            url: $url,
            headers: [
                'Authorization'    => "Basic {$basicToken}",
                'Accept-Language'  => (string) config('zatca.http.accept_language', 'ar'),
                'Clearance-Status' => '1',
            ],
            payload: [
                'invoiceHash' => $payload['invoiceHash'],
                'uuid'        => $payload['uuid'],
                'invoice'     => $payload['invoice'],
            ],
            secretsToRedact: [$productionCsid, $productionSecret, $basicToken]
        );
    }

    /**
     * Stage 4C: Report a Simplified (B2C) Tax Invoice or Credit/Debit Note via POST /invoices/reporting/single.
     *
     * @param  array{invoiceHash: string, uuid: string, invoice: string}  $payload
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function reportInvoice(
        string $portalMode,
        string $productionCsid,
        string $productionSecret,
        array $payload,
    ): array {
        $url = $this->buildUrl($portalMode, (string) config('zatca.paths.reporting_single', '/invoices/reporting/single'));
        $basicToken = base64_encode("{$productionCsid}:{$productionSecret}");

        return $this->sendWithMeta(
            method: 'POST',
            url: $url,
            headers: [
                'Authorization'   => "Basic {$basicToken}",
                'Accept-Language' => (string) config('zatca.http.accept_language', 'ar'),
            ],
            payload: [
                'invoiceHash' => $payload['invoiceHash'],
                'uuid'        => $payload['uuid'],
                'invoice'     => $payload['invoice'],
            ],
            secretsToRedact: [$productionCsid, $productionSecret, $basicToken]
        );
    }

    public function resolveBaseUrl(string $portalMode): string
    {
        if (! in_array($portalMode, ZatcaCsrData::ALLOWED_PORTAL_MODES, true)) {
            throw new InvalidArgumentException("بيئة ZATCA غير مدعومة: {$portalMode}");
        }

        if ($portalMode === 'core' && ! config('zatca.allow_production_calls', false)) {
            throw new RuntimeException(
                'الاتصال المباشر ببيئة الإنتاج الفعلية لـ ZATCA (core) معطّل حالياً بموجب ضوابط الأمان (ZATCA_ALLOW_PRODUCTION_CALLS=false).'
            );
        }

        $baseUrl = trim((string) config("zatca.environments.{$portalMode}.base_url", ''));
        if ($baseUrl === '') {
            throw new RuntimeException("لم يتم ضبط عنوان البوابة لبيئة ZATCA [{$portalMode}].");
        }

        return rtrim($baseUrl, '/');
    }

    private function buildUrl(string $portalMode, string $path): string
    {
        $baseUrl = $this->resolveBaseUrl($portalMode);

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * Execute HTTP call without automatic retries (to protect single-use OTPs and avoid duplicate CSIDs),
     * while sanitizing any credentials from errors.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $secretsToRedact
     * @return array<string, mixed>
     */
    private function send(
        string $method,
        string $url,
        array $headers,
        array $payload,
        array $secretsToRedact = [],
    ): array {
        return $this->sendWithMeta($method, $url, $headers, $payload, $secretsToRedact)['body'];
    }

    /**
     * Execute HTTP call without automatic retries (to protect single-use OTPs and avoid duplicate submissions),
     * returning both HTTP status and decoded JSON body while sanitizing any credentials from errors/body.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $secretsToRedact
     * @return array{http_status: int, body: array<string, mixed>}
     */
    private function sendWithMeta(
        string $method,
        string $url,
        array $headers,
        array $payload,
        array $secretsToRedact = [],
    ): array {
        try {
            /** @var Response $response */
            $response = $this->newRequest($headers)->send($method, $url, [
                'json' => $payload,
            ]);
        } catch (ConnectionException $e) {
            $safeDetail = $this->redactSecrets($e->getMessage(), $secretsToRedact);

            throw new ZatcaApiException(
                message: "انقطع الاتصال أو انتهت مهلة الاستجابة مع بوابة ZATCA (حالة الطلب غير مؤكدة): {$safeDetail}",
                httpStatus: null,
                isNetworkOrUncertain: true,
                zatcaErrors: [],
                responseBody: [],
            );
        }

        $status = $response->status();
        $decoded = $response->json();
        $bodyArray = is_array($decoded) ? $this->redactArraySecrets($decoded, $secretsToRedact) : [];

        if ($response->successful()) {
            return [
                'http_status' => $status,
                'body'        => $bodyArray,
            ];
        }

        $isUncertain = in_array($status, self::UNCERTAIN_HTTP_STATUSES, true);
        $extractedErrors = $this->extractSafeErrorList($bodyArray, $secretsToRedact);
        $summary = $this->formatErrorSummary($status, $extractedErrors, $response->body(), $secretsToRedact);

        throw new ZatcaApiException(
            message: $summary,
            httpStatus: $status,
            isNetworkOrUncertain: $isUncertain,
            zatcaErrors: $extractedErrors,
            responseBody: $bodyArray,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $secretsToRedact
     * @return array<string, mixed>
     */
    private function redactArraySecrets(array $data, array $secretsToRedact): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = $this->redactSecrets($value, $secretsToRedact);
            } elseif (is_array($value)) {
                $data[$key] = $this->redactArraySecrets($value, $secretsToRedact);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function newRequest(array $headers): PendingRequest
    {
        return Http::timeout((int) config('zatca.http.timeout', 25))
            ->connectTimeout((int) config('zatca.http.connect_timeout', 10))
            ->acceptJson()
            ->asJson()
            ->withHeaders(array_merge([
                'Accept-Version' => (string) config('zatca.http.accept_version', 'V2'),
            ], $headers));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<int, string>  $secretsToRedact
     * @return array<int, string>
     */
    private function extractSafeErrorList(array $body, array $secretsToRedact): array
    {
        $messages = [];

        if (! empty($body['errors']) && is_array($body['errors'])) {
            foreach ($body['errors'] as $err) {
                if (is_string($err)) {
                    $messages[] = $this->redactSecrets($err, $secretsToRedact);
                } elseif (is_array($err)) {
                    $text = (string) ($err['message'] ?? $err['code'] ?? '');
                    if ($text !== '') {
                        $messages[] = $this->redactSecrets($text, $secretsToRedact);
                    }
                }
            }
        }

        if (isset($body['validationResults']['errorMessages']) && is_array($body['validationResults']['errorMessages'])) {
            foreach ($body['validationResults']['errorMessages'] as $err) {
                if (is_array($err)) {
                    $code = (string) ($err['code'] ?? '');
                    $msg = (string) ($err['message'] ?? '');
                    $combined = trim("{$code}: {$msg}", ': ');
                    if ($combined !== '') {
                        $messages[] = $this->redactSecrets($combined, $secretsToRedact);
                    }
                }
            }
        }

        foreach (['message', 'error', 'dispositionMessage'] as $key) {
            if (! empty($body[$key]) && is_string($body[$key])) {
                $messages[] = $this->redactSecrets($body[$key], $secretsToRedact);
            }
        }

        return array_values(array_unique(array_filter($messages)));
    }

    /**
     * @param  array<int, string>  $errors
     * @param  array<int, string>  $secretsToRedact
     */
    private function formatErrorSummary(int $status, array $errors, string $rawBody, array $secretsToRedact): string
    {
        if (! empty($errors)) {
            return "رفضت بوابة ZATCA الطلب (HTTP {$status}): " . implode(' | ', $errors);
        }

        $snippet = mb_substr(trim($this->redactSecrets($rawBody, $secretsToRedact)), 0, 200, 'UTF-8');

        return $snippet !== ''
            ? "فشل طلب بوابة ZATCA (HTTP {$status}): {$snippet}"
            : "فشل طلب بوابة ZATCA برمز حالة HTTP {$status}.";
    }

    /**
     * @param  array<int, string>  $secrets
     */
    private function redactSecrets(string $text, array $secrets): string
    {
        $clean = $text;
        foreach ($secrets as $secret) {
            $trimmed = trim($secret);
            if ($trimmed !== '' && strlen($trimmed) >= 4) {
                $clean = str_replace($trimmed, '[REDACTED]', $clean);
            }
        }

        return $clean;
    }
}
