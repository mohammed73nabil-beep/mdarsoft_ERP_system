<?php

namespace App\Services\Zatca;

/**
 * ZATCA Invoice Hash = Base64( SHA-256_binary( C14N11( transformed XML ) ) ).
 *
 * The raw XML text is NEVER hashed directly: the XML declaration, UBLExtensions (signature),
 * cac:Signature and the QR AdditionalDocumentReference are excluded first, then canonicalized.
 * Consequently the hash is stable between the unsigned XML and the final signed+QR XML.
 */
class ZatcaInvoiceHashService
{
    public function __construct(
        private readonly ZatcaCanonicalizationService $canonicalizer,
    ) {}

    public function computeInvoiceHash(string $xml): string
    {
        return base64_encode($this->computeInvoiceHashBinary($xml));
    }

    public function computeInvoiceHashBinary(string $xml): string
    {
        $canonical = $this->canonicalizer->canonicalizeForInvoiceHash($xml);

        return hash('sha256', $canonical, true);
    }

    public function verifyInvoiceHash(string $xml, string $expectedBase64Hash): bool
    {
        return hash_equals($expectedBase64Hash, $this->computeInvoiceHash($xml));
    }
}
