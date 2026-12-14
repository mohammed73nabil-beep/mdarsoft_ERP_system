<?php

namespace App\Services\Zatca;

use InvalidArgumentException;
use RuntimeException;

class ZatcaCryptoService
{
    public const CURVE_NAME = 'secp256k1';
    public const DIGEST_ALG = 'sha256';
    public const TEMPLATE_OID = '1.3.6.1.4.1.311.20.2';

    // DER-encoded OID 1.3.6.1.4.1.311.20.2 (Microsoft/ZATCA Certificate Template Name)
    private const DER_TEMPLATE_OID_HEX = '06092b0601040182371402';
    // DER-encoded OID 2.5.29.17 (subjectAltName)
    private const DER_SAN_OID_HEX = '0603551d11';

    public function __construct()
    {
        if (! extension_loaded('openssl')) {
            throw new RuntimeException('امتداد OpenSSL غير مفعّل في بيئة PHP الحالية.');
        }

        $curves = openssl_get_curve_names() ?: [];
        if (! in_array(self::CURVE_NAME, $curves, true)) {
            throw new RuntimeException('منحنى التشفير الرسمي لـ ZATCA (secp256k1) غير مدعوم في نسخة OpenSSL الحالية.');
        }
    }

    /**
     * Generate a ZATCA-compliant ECDSA secp256k1 key pair (Private & Public PEM).
     *
     * @return array{private_key_pem: string, public_key_pem: string, curve: string}
     */
    public function generateKeyPair(): array
    {
        $tempConfig = $this->writeTempOpenSslConfig($this->buildMinimalKeygenConfig());

        try {
            $options = [
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name'       => self::CURVE_NAME,
                'config'           => $tempConfig,
            ];

            $pkey = openssl_pkey_new($options);
            if ($pkey === false) {
                throw new RuntimeException('تعذّر توليد مفتاح التشفير ECDSA secp256k1 عبر OpenSSL.');
            }

            $privateKeyPem = '';
            if (! openssl_pkey_export($pkey, $privateKeyPem, null, $options) || $privateKeyPem === '') {
                throw new RuntimeException('تعذّر تصدير المفتاح الخاص بصيغة PEM.');
            }

            $details = openssl_pkey_get_details($pkey);
            if (! is_array($details) || empty($details['key']) || ($details['ec']['curve_name'] ?? null) !== self::CURVE_NAME) {
                throw new RuntimeException('فشل التحقق من منحنى المفتاح المولّد (المطلوب secp256k1).');
            }

            return [
                'private_key_pem' => $privateKeyPem,
                'public_key_pem'  => (string) $details['key'],
                'curve'           => self::CURVE_NAME,
            ];
        } finally {
            $this->cleanupTempFile($tempConfig);
        }
    }

    /**
     * Generate a ZATCA-compliant X.509 CSR signed with ECDSA-SHA256 over secp256k1,
     * embedding OID 1.3.6.1.4.1.311.20.2 and subjectAltName dirName attributes.
     *
     * @return array{
     *     private_key_pem: string,
     *     public_key_pem: string,
     *     csr_pem: string,
     *     csr_base64: string,
     *     template_name: string,
     *     verification: array<string, mixed>
     * }
     */
    public function generateCsr(ZatcaCsrData $data, ?string $existingPrivateKeyPem = null): array
    {
        if ($existingPrivateKeyPem !== null) {
            $publicKeyPem = $this->extractAndValidatePublicKey($existingPrivateKeyPem);
            $privateKeyPem = $existingPrivateKeyPem;
        } else {
            $pair = $this->generateKeyPair();
            $privateKeyPem = $pair['private_key_pem'];
            $publicKeyPem = $pair['public_key_pem'];
        }

        $tempConfig = $this->writeTempOpenSslConfig($this->buildCsrOpenSslConfig($data));

        try {
            $pkey = openssl_pkey_get_private($privateKeyPem);
            if ($pkey === false) {
                throw new InvalidArgumentException('المفتاح الخاص المقدم لتوليد CSR غير صالح.');
            }

            $dn = [
                'countryName'            => $data->countryName,
                'organizationalUnitName' => $data->organizationUnitName,
                'organizationName'       => $data->organizationName,
                'commonName'             => $data->commonName,
            ];

            $csrOptions = [
                'digest_alg'     => self::DIGEST_ALG,
                'req_extensions' => 'req_ext',
                'config'         => $tempConfig,
            ];

            $csr = openssl_csr_new($dn, $pkey, $csrOptions);
            if ($csr === false) {
                throw new RuntimeException('تعذّر إنشاء طلب توقيع الشهادة (CSR) وفق مواصفات ZATCA.');
            }

            $csrPem = '';
            if (! openssl_csr_export($csr, $csrPem) || $csrPem === '') {
                throw new RuntimeException('تعذّر تصدير طلب توقيع الشهادة (CSR) بصيغة PEM.');
            }

            $verification = $this->verifyKeyPairAndCsr($privateKeyPem, $csrPem, $data);

            return [
                'private_key_pem' => $privateKeyPem,
                'public_key_pem'  => $publicKeyPem,
                'csr_pem'         => $csrPem,
                'csr_base64'      => base64_encode($csrPem),
                'template_name'   => $data->templateName(),
                'verification'    => $verification,
            ];
        } finally {
            $this->cleanupTempFile($tempConfig);
        }
    }

    /**
     * Strictly verify that the private key, public key, CSR subject, curve,
     * ZATCA template OID (1.3.6.1.4.1.311.20.2), and subjectAltName directory fields
     * are valid, matched, and conform to official ZATCA standards.
     *
     * @return array<string, mixed>
     */
    public function verifyKeyPairAndCsr(string $privateKeyPem, string $csrPem, ?ZatcaCsrData $expected = null): array
    {
        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if ($privateKey === false) {
            throw new InvalidArgumentException('المفتاح الخاص غير صالح ولا يمكن قراءته.');
        }

        $privDetails = openssl_pkey_get_details($privateKey);
        if (! is_array($privDetails) || ($privDetails['type'] ?? null) !== OPENSSL_KEYTYPE_EC) {
            throw new InvalidArgumentException('نوع المفتاح الخاص غير متوافق؛ المطلوب مفتاح EC.');
        }

        $privCurve = $privDetails['ec']['curve_name'] ?? '';
        if ($privCurve !== self::CURVE_NAME) {
            throw new InvalidArgumentException("منحنى المفتاح الخاص ({$privCurve}) مخالف لمواصفات ZATCA (secp256k1).");
        }

        $csrPub = openssl_csr_get_public_key($csrPem);
        if ($csrPub === false) {
            throw new InvalidArgumentException('طلب توقيع الشهادة (CSR) تالف أو غير صالح.');
        }

        $csrPubDetails = openssl_pkey_get_details($csrPub);
        if (! is_array($csrPubDetails) || ($csrPubDetails['ec']['curve_name'] ?? '') !== self::CURVE_NAME) {
            throw new InvalidArgumentException('منحنى المفتاح العام داخل CSR غير مطابق لـ secp256k1.');
        }

        if (($csrPubDetails['key'] ?? '') !== ($privDetails['key'] ?? '')) {
            throw new InvalidArgumentException('المفتاح العام داخل CSR لا يطابق المفتاح الخاص.');
        }

        $subject = openssl_csr_get_subject($csrPem, true);
        if (! is_array($subject)) {
            throw new InvalidArgumentException('تعذّر قراءة بيانات Subject من CSR.');
        }

        $der = $this->pemToDer($csrPem);
        $derHex = bin2hex($der);

        if (! str_contains($derHex, self::DER_TEMPLATE_OID_HEX)) {
            throw new InvalidArgumentException('CSR يفتقد معرف قالب الشهادة الإلزامي لـ ZATCA (OID 1.3.6.1.4.1.311.20.2).');
        }

        if (! str_contains($derHex, self::DER_SAN_OID_HEX)) {
            throw new InvalidArgumentException('CSR يفتقد امتداد subjectAltName الإلزامي لـ ZATCA.');
        }

        if ($expected !== null) {
            $expectedSubjectMap = [
                'C'  => $expected->countryName,
                'OU' => $expected->organizationUnitName,
                'O'  => $expected->organizationName,
                'CN' => $expected->commonName,
            ];

            foreach ($expectedSubjectMap as $shortKey => $expectedValue) {
                $actualValue = (string) ($subject[$shortKey] ?? '');
                if ($actualValue !== $expectedValue) {
                    throw new InvalidArgumentException("قيمة الحقل [{$shortKey}] داخل CSR لا تطابق البيانات المطلوبة.");
                }
            }

            $requiredDerStrings = [
                'template_name'             => $expected->templateName(),
                'serial_number'             => $expected->serialNumber,
                'organization_identifier'   => $expected->organizationIdentifier,
                'invoice_type'              => $expected->invoiceType,
                'location_address'          => $expected->locationAddress,
                'business_category'         => $expected->businessCategory,
            ];

            foreach ($requiredDerStrings as $label => $needle) {
                if (! str_contains($der, $needle)) {
                    throw new InvalidArgumentException("امتداد CSR لا يحتوي على القيمة المتوقعة للحقل [{$label}].");
                }
            }
        }

        return [
            'valid'                => true,
            'curve'                => self::CURVE_NAME,
            'digest_alg'           => self::DIGEST_ALG,
            'public_key_matches'   => true,
            'template_oid_present' => true,
            'san_oid_present'      => true,
            'subject'              => [
                'C'  => $subject['C'] ?? null,
                'OU' => $subject['OU'] ?? null,
                'O'  => $subject['O'] ?? null,
                'CN' => $subject['CN'] ?? null,
            ],
        ];
    }

    public function extractAndValidatePublicKey(string $privateKeyPem): string
    {
        $pkey = openssl_pkey_get_private($privateKeyPem);
        if ($pkey === false) {
            throw new InvalidArgumentException('المفتاح الخاص غير صالح.');
        }

        $details = openssl_pkey_get_details($pkey);
        if (! is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC) {
            throw new InvalidArgumentException('نوع المفتاح الخاص يجب أن يكون EC.');
        }

        if (($details['ec']['curve_name'] ?? '') !== self::CURVE_NAME) {
            throw new InvalidArgumentException('منحنى المفتاح الخاص يجب أن يكون secp256k1.');
        }

        return (string) $details['key'];
    }

    private function pemToDer(string $csrPem): string
    {
        $stripped = preg_replace('/-----BEGIN [^-]+-----|-----END [^-]+-----|\s+/', '', $csrPem);
        $der = is_string($stripped) ? base64_decode($stripped, true) : false;

        if ($der === false || $der === '') {
            throw new InvalidArgumentException('فشل فك ترميز DER لطلب توقيع الشهادة (CSR).');
        }

        return $der;
    }

    private function buildMinimalKeygenConfig(): string
    {
        return implode("\n", [
            '[req]',
            'default_bits = 2048',
            'default_md = sha256',
            'distinguished_name = dn',
            '[dn]',
            '',
        ]);
    }

    private function buildCsrOpenSslConfig(ZatcaCsrData $data): string
    {
        $templateName = $this->escapeOpenSslValue($data->templateName());
        $sn = $this->escapeOpenSslValue($data->serialNumber);
        $uid = $this->escapeOpenSslValue($data->organizationIdentifier);
        $title = $this->escapeOpenSslValue($data->invoiceType);
        $address = $this->escapeOpenSslValue($data->locationAddress);
        $category = $this->escapeOpenSslValue($data->businessCategory);

        return implode("\n", [
            'utf8 = yes',
            'string_mask = utf8only',
            'oid_section = OIDs',
            '',
            '[OIDs]',
            'certificateTemplateName = ' . self::TEMPLATE_OID,
            '',
            '[req]',
            'default_bits = 2048',
            'prompt = no',
            'default_md = ' . self::DIGEST_ALG,
            'req_extensions = req_ext',
            'distinguished_name = dn',
            'utf8 = yes',
            'string_mask = utf8only',
            '',
            '[dn]',
            '',
            '[req_ext]',
            "certificateTemplateName = ASN1:PRINTABLESTRING:{$templateName}",
            'subjectAltName = ASN1:SEQUENCE:san_seq',
            '',
            '[san_seq]',
            'dirName = EXPLICIT:4,SEQUENCE:dirname_seq',
            '',
            '[dirname_seq]',
            'rdn_sn = SET:rdn_sn_set',
            'rdn_uid = SET:rdn_uid_set',
            'rdn_title = SET:rdn_title_set',
            'rdn_addr = SET:rdn_addr_set',
            'rdn_cat = SET:rdn_cat_set',
            '',
            '[rdn_sn_set]',
            'attr = SEQUENCE:sn_attr',
            '[sn_attr]',
            'oid = OID:2.5.4.4',
            "val = \"FORMAT:UTF8,UTF8:{$sn}\"",
            '',
            '[rdn_uid_set]',
            'attr = SEQUENCE:uid_attr',
            '[uid_attr]',
            'oid = OID:0.9.2342.19200300.100.1.1',
            "val = \"FORMAT:UTF8,UTF8:{$uid}\"",
            '',
            '[rdn_title_set]',
            'attr = SEQUENCE:title_attr',
            '[title_attr]',
            'oid = OID:2.5.4.12',
            "val = \"FORMAT:UTF8,UTF8:{$title}\"",
            '',
            '[rdn_addr_set]',
            'attr = SEQUENCE:addr_attr',
            '[addr_attr]',
            'oid = OID:2.5.4.26',
            "val = \"FORMAT:UTF8,UTF8:{$address}\"",
            '',
            '[rdn_cat_set]',
            'attr = SEQUENCE:cat_attr',
            '[cat_attr]',
            'oid = OID:2.5.4.15',
            "val = \"FORMAT:UTF8,UTF8:{$category}\"",
            '',
        ]);
    }

    private function escapeOpenSslValue(string $value): string
    {
        return str_replace(
            ['\\', '"', '$'],
            ['\\\\', '\\"', '\\$'],
            $value
        );
    }

    private function writeTempOpenSslConfig(string $contents): string
    {
        $dir = storage_path('app/zatca_tmp');
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            $dir = sys_get_temp_dir();
        }

        $tempPath = tempnam($dir, 'zatca_openssl_');
        if ($tempPath === false) {
            throw new RuntimeException('تعذّر إنشاء ملف إعدادات OpenSSL المؤقت.');
        }

        if (file_put_contents($tempPath, $contents) === false) {
            $this->cleanupTempFile($tempPath);
            throw new RuntimeException('تعذّر كتابة ملف إعدادات OpenSSL المؤقت.');
        }

        return $tempPath;
    }

    private function cleanupTempFile(string $path): void
    {
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}
