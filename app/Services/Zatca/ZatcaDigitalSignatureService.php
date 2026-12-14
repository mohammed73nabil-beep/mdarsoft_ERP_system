<?php

namespace App\Services\Zatca;

use App\Models\ZatcaEgsCertificate;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use DOMXPath;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * ZATCA XAdES-EPES enveloped signature (Security Features Implementation Standards).
 *
 * ZATCA profile specifics (differ from generic XMLDSig and are applied deliberately):
 *  - ds:SignatureValue = ECDSA-SHA256( invoice hash bytes ) using the EGS private key (secp256k1),
 *    i.e. the Cryptographic Stamp signs the 32-byte invoice hash, not the canonical SignedInfo.
 *  - Reference "invoiceSignedData" DigestValue = invoice hash (Base64 of binary SHA-256).
 *  - CertDigest and SignedProperties DigestValue = Base64( hex( SHA-256(...) ) ).
 */
class ZatcaDigitalSignatureService
{
    public const NS_DS = 'http://www.w3.org/2000/09/xmldsig#';
    public const NS_XADES = 'http://uri.etsi.org/01903/v1.3.2#';
    public const NS_SIG = 'urn:oasis:names:specification:ubl:schema:xsd:CommonSignatureComponents-2';
    public const NS_SAC = 'urn:oasis:names:specification:ubl:schema:xsd:SignatureAggregateComponents-2';
    public const NS_SBC = 'urn:oasis:names:specification:ubl:schema:xsd:SignatureBasicComponents-2';

    public const ALG_ECDSA_SHA256 = 'http://www.w3.org/2001/04/xmldsig-more#ecdsa-sha256';
    public const ALG_SHA256 = 'http://www.w3.org/2001/04/xmlenc#sha256';
    public const ALG_XPATH = 'http://www.w3.org/TR/1999/REC-xpath-19991116';
    public const EXTENSION_URI = 'urn:oasis:names:specification:ubl:dsig:enveloped:xades';
    public const SIGNATURE_ID = 'urn:oasis:names:specification:ubl:signature:Invoice';

    public function __construct(
        private readonly ZatcaCanonicalizationService $canonicalizer,
        private readonly ZatcaInvoiceHashService $hashService,
    ) {}

    /**
     * Sign using the EGS certificate record (encrypted private key is decrypted in memory only).
     *
     * @return array{signed_xml: string, invoice_hash: string, signature_value: string, signed_properties_digest: string, cert_digest: string, certificate: ZatcaCertificate}
     */
    public function signWithEgsCertificate(string $unsignedXml, ZatcaEgsCertificate $certRecord, ?CarbonInterface $signingTime = null): array
    {
        if ($certRecord->status !== ZatcaEgsCertificate::STATUS_ACTIVE || ! $certRecord->is_current) {
            throw new DomainException('لا يمكن التوقيع بشهادة EGS غير نشطة أو غير حالية.');
        }
        if (empty($certRecord->csid)) {
            throw new DomainException('شهادة EGS لا تحتوي على CSID صادرة من ZATCA.');
        }

        return $this->sign(
            unsignedXml: $unsignedXml,
            privateKeyPem: (string) $certRecord->private_key_encrypted,
            certificateInput: (string) $certRecord->csid,
            signingTime: $signingTime,
        );
    }

    /**
     * @return array{signed_xml: string, invoice_hash: string, signature_value: string, signed_properties_digest: string, cert_digest: string, certificate: ZatcaCertificate}
     */
    public function sign(string $unsignedXml, string $privateKeyPem, string $certificateInput, ?CarbonInterface $signingTime = null): array
    {
        $certificate = ZatcaCertificate::fromAny($certificateInput);

        $pkey = @openssl_pkey_get_private($privateKeyPem);
        if ($pkey === false) {
            throw new DomainException('تعذّر تحميل المفتاح الخاص لوحدة EGS.');
        }

        $details = openssl_pkey_get_details($pkey);
        if (($details['ec']['curve_name'] ?? '') !== ZatcaCryptoService::CURVE_NAME) {
            throw new DomainException('المفتاح الخاص ليس على المنحنى secp256k1.');
        }

        if (! openssl_x509_check_private_key($certificate->pem, $pkey)) {
            throw new DomainException('المفتاح الخاص لا يطابق شهادة وحدة EGS (Cryptographic Stamp).');
        }

        $dom = $this->canonicalizer->load($unsignedXml);
        $xp = $this->canonicalizer->xpath($dom);
        if ($xp->query('//ext:UBLExtensions')->length > 0 || $xp->query('/ubl:Invoice/cac:Signature')->length > 0) {
            throw new InvalidArgumentException('المستند موقّع مسبقاً؛ لا يجوز إعادة توقيعه.');
        }

        // 1. Invoice hash over the transformed + canonicalized document
        $invoiceHashBinary = $this->hashService->computeInvoiceHashBinary($unsignedXml);
        $invoiceHash = base64_encode($invoiceHashBinary);

        // 2. Cryptographic stamp: ECDSA-SHA256 over the invoice hash bytes
        $rawSignature = '';
        if (! openssl_sign($invoiceHashBinary, $rawSignature, $pkey, OPENSSL_ALGO_SHA256)) {
            throw new DomainException('فشل إنشاء الختم التشفيري (ECDSA).');
        }
        $signatureValue = base64_encode($rawSignature);

        $certDigest = $certificate->zatcaCertDigest();
        $signingTimeStr = ($signingTime ?? now())->copy()->utc()->format('Y-m-d\TH:i:s');

        // 3. Inject UBLExtensions (first child) and cac:Signature (after AdditionalDocumentReference)
        $root = $dom->documentElement;
        $extensions = $this->buildUblExtensions($dom, $certificate, $certDigest, $signingTimeStr, $invoiceHash, $signatureValue);
        $root->insertBefore($extensions, $root->firstChild);
        $this->insertCacSignature($dom, $xp);

        // 4. SignedProperties digest, computed over the element in its final document context
        $signedProps = $this->findOne($this->canonicalizer->xpath($dom), '//xades:SignedProperties');
        $signedPropsDigest = base64_encode(hash('sha256', $this->canonicalizer->canonicalizeElement($signedProps)));
        $this->findOne($this->canonicalizer->xpath($dom), "//ds:Reference[@URI='#xadesSignedProperties']/ds:DigestValue")
            ->nodeValue = $signedPropsDigest;

        $signedXml = (string) $dom->saveXML();

        // 5. Mandatory self-verification against ZATCA rules
        $verification = $this->verify($signedXml);
        if (! $verification['valid']) {
            throw new DomainException('فشل التحقق الذاتي من التوقيع: ' . implode(' | ', $verification['errors']));
        }

        return [
            'signed_xml'               => $signedXml,
            'invoice_hash'             => $invoiceHash,
            'signature_value'          => $signatureValue,
            'signed_properties_digest' => $signedPropsDigest,
            'cert_digest'              => $certDigest,
            'certificate'              => $certificate,
        ];
    }

    /**
     * Re-check a signed document using the same rules ZATCA applies:
     * invoice digest, ECDSA stamp over hash, SignedProperties digest, CertDigest, issuer/serial,
     * and structural placement.
     *
     * @return array{valid: bool, errors: array<int, string>, invoice_hash: ?string}
     */
    public function verify(string $signedXml): array
    {
        $errors = [];

        try {
            $dom = $this->canonicalizer->load($signedXml);
        } catch (Throwable $e) {
            return ['valid' => false, 'errors' => ['XML غير صالح: ' . $e->getMessage()], 'invoice_hash' => null];
        }

        $xp = $this->canonicalizer->xpath($dom);
        $root = $dom->documentElement;

        $first = $root->firstChild;
        while ($first && ! ($first instanceof DOMElement)) {
            $first = $first->nextSibling;
        }
        if (! $first || $first->localName !== 'UBLExtensions' || $first->namespaceURI !== ZatcaUblXmlBuilder::NS_EXT) {
            $errors[] = 'SIG-01: ext:UBLExtensions يجب أن يكون أول عنصر في الفاتورة.';
        }

        if ($this->text($xp, '/ubl:Invoice/cac:Signature/cbc:ID') !== self::SIGNATURE_ID
            || $this->text($xp, '/ubl:Invoice/cac:Signature/cbc:SignatureMethod') !== self::EXTENSION_URI) {
            $errors[] = 'SIG-02: عنصر cac:Signature مفقود أو قيمه غير مطابقة.';
        }

        $refDigest = $this->text($xp, "//ds:Reference[@Id='invoiceSignedData']/ds:DigestValue");
        $sigValue = $this->text($xp, '//ds:SignatureValue');
        $certBody = $this->text($xp, '//ds:X509Certificate');
        $propsDigest = $this->text($xp, "//ds:Reference[@URI='#xadesSignedProperties']/ds:DigestValue");
        $certDigest = $this->text($xp, '//xades:CertDigest/ds:DigestValue');
        $issuer = $this->text($xp, '//xades:IssuerSerial/ds:X509IssuerName');
        $serial = $this->text($xp, '//xades:IssuerSerial/ds:X509SerialNumber');

        $transforms = [];
        foreach ($xp->query("//ds:Reference[@Id='invoiceSignedData']/ds:Transforms/ds:Transform/ds:XPath") as $node) {
            $transforms[] = trim($node->nodeValue);
        }
        if ($transforms !== ZatcaCanonicalizationService::HASH_TRANSFORM_XPATHS) {
            $errors[] = 'SIG-03: تحويلات XPath في المرجع invoiceSignedData غير مطابقة لمواصفة ZATCA.';
        }

        $computedHash = $this->hashService->computeInvoiceHash($signedXml);
        if (! hash_equals($computedHash, $refDigest)) {
            $errors[] = 'SIG-04: DigestValue الخاص بالفاتورة لا يطابق Invoice Hash المحسوب.';
        }

        $certificate = null;
        try {
            $certificate = ZatcaCertificate::fromAny($certBody);
        } catch (Throwable) {
            $errors[] = 'SIG-05: الشهادة المضمنة في ds:X509Certificate غير صالحة.';
        }

        if ($certificate) {
            $sigBytes = base64_decode($sigValue, true);
            $verified = $sigBytes !== false
                ? openssl_verify(base64_decode($computedHash), $sigBytes, $certificate->publicKeyPem(), OPENSSL_ALGO_SHA256)
                : 0;
            if ($verified !== 1) {
                $errors[] = 'SIG-06: الختم التشفيري (ECDSA) لا يتحقق بالمفتاح العام للشهادة.';
            }

            if (! hash_equals($certificate->zatcaCertDigest(), $certDigest)) {
                $errors[] = 'SIG-07: CertDigest لا يطابق الشهادة المضمنة.';
            }
            if ($issuer !== $certificate->issuerName() || $serial !== $certificate->serialNumberDecimal()) {
                $errors[] = 'SIG-08: بيانات المُصدر أو الرقم التسلسلي للشهادة غير مطابقة.';
            }
        }

        $signedProps = $xp->query('//xades:SignedProperties')->item(0);
        if (! $signedProps instanceof DOMElement) {
            $errors[] = 'SIG-09: عنصر xades:SignedProperties مفقود.';
        } else {
            $expectedProps = base64_encode(hash('sha256', $this->canonicalizer->canonicalizeElement($signedProps)));
            if (! hash_equals($expectedProps, $propsDigest)) {
                $errors[] = 'SIG-10: DigestValue الخاص بـ SignedProperties غير مطابق.';
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors, 'invoice_hash' => $computedHash];
    }

    private function buildUblExtensions(
        DOMDocument $dom,
        ZatcaCertificate $certificate,
        string $certDigest,
        string $signingTime,
        string $invoiceHash,
        string $signatureValue,
    ): DOMElement {
        $ext = ZatcaUblXmlBuilder::NS_EXT;
        $cbc = ZatcaUblXmlBuilder::NS_CBC;
        $ds = self::NS_DS;

        $extensions = $dom->createElementNS($ext, 'ext:UBLExtensions');
        $extension = $this->child($dom, $extensions, $ext, 'ext:UBLExtension');
        $this->child($dom, $extension, $ext, 'ext:ExtensionURI', self::EXTENSION_URI);
        $content = $this->child($dom, $extension, $ext, 'ext:ExtensionContent');

        $docSigs = $this->child($dom, $content, self::NS_SIG, 'sig:UBLDocumentSignatures');
        $docSigs->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:sac', self::NS_SAC);
        $docSigs->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:sbc', self::NS_SBC);

        $sigInfo = $this->child($dom, $docSigs, self::NS_SAC, 'sac:SignatureInformation');
        $this->child($dom, $sigInfo, $cbc, 'cbc:ID', 'urn:oasis:names:specification:ubl:signature:1');
        $this->child($dom, $sigInfo, self::NS_SBC, 'sbc:ReferencedSignatureID', self::SIGNATURE_ID);

        $signature = $this->child($dom, $sigInfo, $ds, 'ds:Signature');
        $signature->setAttribute('Id', 'signature');

        $signedInfo = $this->child($dom, $signature, $ds, 'ds:SignedInfo');
        $this->child($dom, $signedInfo, $ds, 'ds:CanonicalizationMethod')
            ->setAttribute('Algorithm', ZatcaCanonicalizationService::C14N11_ALGORITHM);
        $this->child($dom, $signedInfo, $ds, 'ds:SignatureMethod')
            ->setAttribute('Algorithm', self::ALG_ECDSA_SHA256);

        $ref = $this->child($dom, $signedInfo, $ds, 'ds:Reference');
        $ref->setAttribute('Id', 'invoiceSignedData');
        $ref->setAttribute('URI', '');
        $transforms = $this->child($dom, $ref, $ds, 'ds:Transforms');
        foreach (ZatcaCanonicalizationService::HASH_TRANSFORM_XPATHS as $xpathExpr) {
            $t = $this->child($dom, $transforms, $ds, 'ds:Transform');
            $t->setAttribute('Algorithm', self::ALG_XPATH);
            $this->child($dom, $t, $ds, 'ds:XPath', $xpathExpr);
        }
        $this->child($dom, $transforms, $ds, 'ds:Transform')
            ->setAttribute('Algorithm', ZatcaCanonicalizationService::C14N11_ALGORITHM);
        $this->child($dom, $ref, $ds, 'ds:DigestMethod')->setAttribute('Algorithm', self::ALG_SHA256);
        $this->child($dom, $ref, $ds, 'ds:DigestValue', $invoiceHash);

        $propsRef = $this->child($dom, $signedInfo, $ds, 'ds:Reference');
        $propsRef->setAttribute('Type', 'http://www.w3.org/2000/09/xmldsig#SignatureProperties');
        $propsRef->setAttribute('URI', '#xadesSignedProperties');
        $this->child($dom, $propsRef, $ds, 'ds:DigestMethod')->setAttribute('Algorithm', self::ALG_SHA256);
        $this->child($dom, $propsRef, $ds, 'ds:DigestValue', 'PENDING');

        $this->child($dom, $signature, $ds, 'ds:SignatureValue', $signatureValue);

        $keyInfo = $this->child($dom, $signature, $ds, 'ds:KeyInfo');
        $x509Data = $this->child($dom, $keyInfo, $ds, 'ds:X509Data');
        $this->child($dom, $x509Data, $ds, 'ds:X509Certificate', $certificate->bodyBase64);

        $object = $this->child($dom, $signature, $ds, 'ds:Object');
        $qualifying = $this->child($dom, $object, self::NS_XADES, 'xades:QualifyingProperties');
        $qualifying->setAttribute('Target', 'signature');
        $signedProps = $this->child($dom, $qualifying, self::NS_XADES, 'xades:SignedProperties');
        $signedProps->setAttribute('Id', 'xadesSignedProperties');
        $signedProps->setIdAttribute('Id', true);

        $sigProps = $this->child($dom, $signedProps, self::NS_XADES, 'xades:SignedSignatureProperties');
        $this->child($dom, $sigProps, self::NS_XADES, 'xades:SigningTime', $signingTime);
        $signingCert = $this->child($dom, $sigProps, self::NS_XADES, 'xades:SigningCertificate');
        $cert = $this->child($dom, $signingCert, self::NS_XADES, 'xades:Cert');
        $certDigestNode = $this->child($dom, $cert, self::NS_XADES, 'xades:CertDigest');
        $this->child($dom, $certDigestNode, $ds, 'ds:DigestMethod')->setAttribute('Algorithm', self::ALG_SHA256);
        $this->child($dom, $certDigestNode, $ds, 'ds:DigestValue', $certDigest);
        $issuerSerial = $this->child($dom, $cert, self::NS_XADES, 'xades:IssuerSerial');
        $this->child($dom, $issuerSerial, $ds, 'ds:X509IssuerName', $certificate->issuerName());
        $this->child($dom, $issuerSerial, $ds, 'ds:X509SerialNumber', $certificate->serialNumberDecimal());

        return $extensions;
    }

    private function insertCacSignature(DOMDocument $dom, DOMXPath $xp): void
    {
        $refs = $xp->query('/ubl:Invoice/cac:AdditionalDocumentReference');
        if (! $refs || $refs->length === 0) {
            throw new InvalidArgumentException('المستند يفتقد عناصر AdditionalDocumentReference (ICV/PIH).');
        }

        $sig = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CAC, 'cac:Signature');
        $this->child($dom, $sig, ZatcaUblXmlBuilder::NS_CBC, 'cbc:ID', self::SIGNATURE_ID);
        $this->child($dom, $sig, ZatcaUblXmlBuilder::NS_CBC, 'cbc:SignatureMethod', self::EXTENSION_URI);

        $last = $refs->item($refs->length - 1);
        $last->parentNode->insertBefore($sig, $last->nextSibling);
    }

    private function child(DOMDocument $dom, DOMElement $parent, string $ns, string $qName, ?string $text = null): DOMElement
    {
        $el = $dom->createElementNS($ns, $qName);
        if ($text !== null) {
            $el->appendChild($dom->createTextNode($text));
        }
        $parent->appendChild($el);

        return $el;
    }

    private function findOne(DOMXPath $xp, string $query): DOMElement
    {
        $node = $xp->query($query)->item(0);
        if (! $node instanceof DOMElement) {
            throw new DomainException("عنصر التوقيع المطلوب غير موجود: {$query}");
        }

        return $node;
    }

    private function text(DOMXPath $xp, string $query): string
    {
        $node = $xp->query($query)->item(0);

        return $node ? trim((string) $node->nodeValue) : '';
    }
}
