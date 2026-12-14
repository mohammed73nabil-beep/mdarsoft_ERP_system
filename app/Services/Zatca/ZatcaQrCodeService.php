<?php

namespace App\Services\Zatca;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;

/**
 * ZATCA Phase 2 QR Code Service (Tags 1–9 TLV Base64):
 *  Tag 1: Seller Name (UTF-8)
 *  Tag 2: VAT Registration Number (15 digits)
 *  Tag 3: Time Stamp (YYYY-MM-DDTHH:MM:SS or ISO 8601)
 *  Tag 4: Invoice Total (with VAT, 2 decimals)
 *  Tag 5: VAT Total (2 decimals)
 *  Tag 6: Invoice Hash (Base64 string of SHA-256 binary hash)
 *  Tag 7: ECDSA Signature (raw binary bytes of ds:SignatureValue)
 *  Tag 8: ECDSA Public Key (SubjectPublicKeyInfo DER bytes)
 *  Tag 9: Cryptographic Stamp (CA signature bytes over the X.509 certificate; mandatory for Simplified B2C)
 *
 * Supports multi-byte TLV lengths (1-byte <128, or ASN.1 DER 0x81/0x82 length encoding for >127 bytes).
 */
class ZatcaQrCodeService
{
    public function __construct(
        private readonly ZatcaCanonicalizationService $canonicalizer,
        private readonly ZatcaInvoiceHashService $hashService,
    ) {}

    /**
     * Generate Phase 2 QR Base64 TLV directly from a signed XML document so that
     * every tag (1..9) is guaranteed to match the signed XML.
     */
    public function generateFromSignedXml(string $signedXml): string
    {
        $dom = $this->canonicalizer->load($signedXml);
        $xp = $this->canonicalizer->xpath($dom);

        $sellerName = $this->val($xp, '/ubl:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyLegalEntity/cbc:RegistrationName');
        $vatNumber = $this->val($xp, '/ubl:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyTaxScheme/cbc:CompanyID');
        $issueDate = $this->val($xp, '/ubl:Invoice/cbc:IssueDate');
        $issueTime = rtrim($this->val($xp, '/ubl:Invoice/cbc:IssueTime'), 'Z');
        $timestamp = "{$issueDate}T{$issueTime}";
        $totalIncl = $this->val($xp, '/ubl:Invoice/cac:LegalMonetaryTotal/cbc:TaxInclusiveAmount');
        $taxTotal = $this->val($xp, '/ubl:Invoice/cac:TaxTotal[2]/cbc:TaxAmount')
            ?: $this->val($xp, '/ubl:Invoice/cac:TaxTotal[1]/cbc:TaxAmount');

        $invoiceHash = $this->val($xp, "//ds:Reference[@Id='invoiceSignedData']/ds:DigestValue");
        $signatureBase64 = $this->val($xp, '//ds:SignatureValue');
        $certBase64 = $this->val($xp, '//ds:X509Certificate');

        foreach ([
            'sellerName'  => $sellerName,
            'vatNumber'   => $vatNumber,
            'issueDate'   => $issueDate,
            'issueTime'   => $issueTime,
            'totalIncl'   => $totalIncl,
            'taxTotal'    => $taxTotal,
            'invoiceHash' => $invoiceHash,
            'signature'   => $signatureBase64,
            'certificate' => $certBase64,
        ] as $field => $val) {
            if ($val === '') {
                throw new InvalidArgumentException("لا يمكن توليد رمز QR للمرحلة الثانية: الحقل [{$field}] مفقود في XML الموقع.");
            }
        }

        $signatureBytes = base64_decode($signatureBase64, true);
        if ($signatureBytes === false || $signatureBytes === '') {
            throw new InvalidArgumentException('قيمة التوقيع الرقمي ds:SignatureValue غير صالحة.');
        }

        $certificate = ZatcaCertificate::fromAny($certBase64);

        $tlv = $this->tlv(1, $sellerName)
             . $this->tlv(2, $vatNumber)
             . $this->tlv(3, $timestamp)
             . $this->tlv(4, $totalIncl)
             . $this->tlv(5, $taxTotal)
             . $this->tlv(6, $invoiceHash)
             . $this->tlv(7, $signatureBytes)
             . $this->tlv(8, $certificate->publicKeyDer())
             . $this->tlv(9, $certificate->certificateSignatureBytes());

        return base64_encode($tlv);
    }

    /**
     * Inject or replace <cac:AdditionalDocumentReference><cbc:ID>QR</cbc:ID>... into the signed XML
     * right after the PIH AdditionalDocumentReference (per UBL 2.1 schema order).
     * Because QR is excluded by ZATCA's XPath transform, Invoice Hash remains identical.
     */
    public function injectQrIntoSignedXml(string $signedXml, string $qrBase64): string
    {
        $dom = $this->canonicalizer->load($signedXml);
        $xp = $this->canonicalizer->xpath($dom);

        $existing = $xp->query("/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='QR']");
        if ($existing && $existing->length > 0) {
            $objNode = $xp->query('cac:Attachment/cbc:EmbeddedDocumentBinaryObject', $existing->item(0))->item(0);
            if ($objNode) {
                $objNode->nodeValue = $qrBase64;

                return (string) $dom->saveXML();
            }
        }

        $pihNode = $xp->query("/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='PIH']")->item(0);
        if (! $pihNode || ! $pihNode->parentNode) {
            throw new InvalidArgumentException('عنصر PIH مفقود؛ تعذّر تحديد موضع حقن رمز QR.');
        }

        $qrRef = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CAC, 'cac:AdditionalDocumentReference');
        $idEl = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CBC, 'cbc:ID');
        $idEl->appendChild($dom->createTextNode('QR'));
        $qrRef->appendChild($idEl);

        $attEl = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CAC, 'cac:Attachment');
        $binEl = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CBC, 'cbc:EmbeddedDocumentBinaryObject');
        $binEl->setAttribute('mimeCode', 'text/plain');
        $binEl->appendChild($dom->createTextNode($qrBase64));
        $attEl->appendChild($binEl);
        $qrRef->appendChild($attEl);

        $pihNode->parentNode->insertBefore($qrRef, $pihNode->nextSibling);

        return (string) $dom->saveXML();
    }

    /**
     * Decode Phase 2 Base64 TLV QR string into Tag => RawBytes map.
     *
     * @return array<int, string>
     */
    public function decode(string $qrBase64): array
    {
        $binary = base64_decode($qrBase64, true);
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('سلسلة QR Base64 غير صالحة.');
        }

        $tags = [];
        $offset = 0;
        $totalLen = strlen($binary);

        while ($offset < $totalLen) {
            if ($offset + 2 > $totalLen) {
                throw new InvalidArgumentException('بنية TLV في رمز QR مبتورة.');
            }

            $tag = ord($binary[$offset]);
            $lenByte = ord($binary[$offset + 1]);
            $offset += 2;

            if ($lenByte < 0x80) {
                $length = $lenByte;
            } else {
                $numOctets = $lenByte & 0x7F;
                if ($numOctets < 1 || $numOctets > 2 || $offset + $numOctets > $totalLen) {
                    throw new InvalidArgumentException('ترميز طول TLV غير صالح.');
                }
                $length = 0;
                for ($i = 0; $i < $numOctets; $i++) {
                    $length = ($length << 8) | ord($binary[$offset++]);
                }
            }

            if ($offset + $length > $totalLen) {
                throw new InvalidArgumentException("طول القيمة في Tag {$tag} يتجاوز نهاية رمز QR.");
            }

            $tags[$tag] = substr($binary, $offset, $length);
            $offset += $length;
        }

        return $tags;
    }

    /**
     * Verify that all 9 TLV tags exist and strictly match the signed XML document.
     *
     * @return array{valid: bool, errors: array<int, string>, tags: array<int, string>}
     */
    public function verifyAgainstSignedXml(string $qrBase64, string $signedXml): array
    {
        $errors = [];
        $tags = $this->decode($qrBase64);

        for ($t = 1; $t <= 9; $t++) {
            if (! array_key_exists($t, $tags) || $tags[$t] === '') {
                $errors[] = "QR-TAG-{$t}: الحقل رقم {$t} مفقود أو فارغ في رمز QR.";
            }
        }

        if (! empty($errors)) {
            return ['valid' => false, 'errors' => $errors, 'tags' => $tags];
        }

        $dom = $this->canonicalizer->load($signedXml);
        $xp = $this->canonicalizer->xpath($dom);

        $expectedSeller = $this->val($xp, '/ubl:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyLegalEntity/cbc:RegistrationName');
        $expectedVat = $this->val($xp, '/ubl:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyTaxScheme/cbc:CompanyID');
        $expectedTs = $this->val($xp, '/ubl:Invoice/cbc:IssueDate') . 'T' . rtrim($this->val($xp, '/ubl:Invoice/cbc:IssueTime'), 'Z');
        $expectedTotal = $this->val($xp, '/ubl:Invoice/cac:LegalMonetaryTotal/cbc:TaxInclusiveAmount');
        $expectedTax = $this->val($xp, '/ubl:Invoice/cac:TaxTotal[2]/cbc:TaxAmount');
        $expectedHash = $this->hashService->computeInvoiceHash($signedXml);
        $expectedSig = base64_decode($this->val($xp, '//ds:SignatureValue'), true);
        $cert = ZatcaCertificate::fromAny($this->val($xp, '//ds:X509Certificate'));

        if ($tags[1] !== $expectedSeller) {
            $errors[] = 'QR-MISMATCH-1: اسم البائع في QR لا يطابق XML.';
        }
        if ($tags[2] !== $expectedVat) {
            $errors[] = 'QR-MISMATCH-2: الرقم الضريبي في QR لا يطابق XML.';
        }
        if ($tags[3] !== $expectedTs) {
            $errors[] = 'QR-MISMATCH-3: الطابع الزمني في QR لا يطابق XML.';
        }
        if ($tags[4] !== $expectedTotal) {
            $errors[] = 'QR-MISMATCH-4: الإجمالي شامل الضريبة في QR لا يطابق XML.';
        }
        if ($tags[5] !== $expectedTax) {
            $errors[] = 'QR-MISMATCH-5: مبلغ الضريبة في QR لا يطابق XML.';
        }
        if (! hash_equals($expectedHash, $tags[6])) {
            $errors[] = 'QR-MISMATCH-6: Invoice Hash في QR لا يطابق Hash المستند.';
        }
        if ($expectedSig === false || ! hash_equals($expectedSig, $tags[7])) {
            $errors[] = 'QR-MISMATCH-7: التوقيع الرقمي في QR لا يطابق SignatureValue في XML.';
        }
        if (! hash_equals($cert->publicKeyDer(), $tags[8])) {
            $errors[] = 'QR-MISMATCH-8: المفتاح العام في QR لا يطابق الشهادة.';
        }
        if (! hash_equals($cert->certificateSignatureBytes(), $tags[9])) {
            $errors[] = 'QR-MISMATCH-9: ختم الشهادة في QR لا يطابق توقيع الشهادة.';
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
            'tags'   => $tags,
        ];
    }

    private function tlv(int $tag, string $bytes): string
    {
        $len = strlen($bytes);
        if ($len < 0x80) {
            $lenEncoded = chr($len);
        } elseif ($len <= 0xFF) {
            $lenEncoded = "\x81" . chr($len);
        } else {
            $lenEncoded = "\x82" . pack('n', $len);
        }

        return chr($tag) . $lenEncoded . $bytes;
    }

    private function val(DOMXPath $xp, string $expr): string
    {
        $node = $xp->query($expr)->item(0);

        return $node ? trim((string) $node->nodeValue) : '';
    }
}
