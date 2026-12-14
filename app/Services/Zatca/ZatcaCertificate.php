<?php

namespace App\Services\Zatca;

use InvalidArgumentException;

/**
 * Loads and inspects the X.509 certificate issued by ZATCA (CSID / BinarySecurityToken)
 * without ever exposing private material.
 */
final class ZatcaCertificate
{
    private function __construct(
        public readonly string $bodyBase64,
        public readonly string $der,
        public readonly string $pem,
    ) {}

    /**
     * Accepts: ZATCA binarySecurityToken (base64 of the base64 certificate body),
     * a raw base64 certificate body, or a PEM certificate.
     */
    public static function fromAny(string $input): self
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            throw new InvalidArgumentException('شهادة EGS فارغة.');
        }

        if (str_contains($trimmed, 'BEGIN CERTIFICATE')) {
            $body = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $trimmed);

            return self::fromBody((string) $body);
        }

        $clean = preg_replace('/\s+/', '', $trimmed);
        $decoded = base64_decode((string) $clean, true);
        if ($decoded === false || $decoded === '') {
            throw new InvalidArgumentException('ترميز شهادة EGS غير صالح.');
        }

        // DER starts with SEQUENCE (0x30); otherwise it is the ZATCA double-encoded token
        if ($decoded[0] === "\x30") {
            return self::fromBody((string) $clean);
        }

        return self::fromBody(trim($decoded));
    }

    private static function fromBody(string $body): self
    {
        $body = (string) preg_replace('/\s+/', '', $body);
        $der = base64_decode($body, true);
        if ($der === false || $der === '' || $der[0] !== "\x30") {
            throw new InvalidArgumentException('محتوى شهادة X.509 غير صالح.');
        }

        $pem = "-----BEGIN CERTIFICATE-----\n" . chunk_split($body, 64, "\n") . "-----END CERTIFICATE-----\n";
        if (@openssl_x509_read($pem) === false) {
            throw new InvalidArgumentException('تعذّر قراءة شهادة X.509 الخاصة بوحدة EGS.');
        }

        return new self($body, $der, $pem);
    }

    /** ZATCA CertDigest: Base64( hex( SHA-256( base64 certificate body string ) ) ) */
    public function zatcaCertDigest(): string
    {
        return base64_encode(hash('sha256', $this->bodyBase64));
    }

    /** Issuer as "CN=..., DC=..., DC=..." (reverse of DER order, as used by ZATCA) */
    public function issuerName(): string
    {
        $parsed = openssl_x509_parse($this->pem, true);
        $issuer = is_array($parsed['issuer'] ?? null) ? $parsed['issuer'] : [];

        $flat = [];
        foreach ($issuer as $key => $value) {
            foreach ((array) $value as $v) {
                $flat[] = "{$key}={$v}";
            }
        }

        return implode(', ', array_reverse($flat));
    }

    public function serialNumberDecimal(): string
    {
        $parsed = openssl_x509_parse($this->pem, true);
        $serial = (string) ($parsed['serialNumber'] ?? '');

        if ($serial !== '' && preg_match('/^\d+$/', $serial)) {
            return $serial;
        }

        $hex = (string) ($parsed['serialNumberHex'] ?? '');
        if ($hex === '' || ! ctype_xdigit($hex)) {
            throw new InvalidArgumentException('تعذّر قراءة الرقم التسلسلي للشهادة.');
        }

        $dec = '0';
        foreach (str_split(strtolower($hex)) as $digit) {
            $dec = bcadd(bcmul($dec, '16'), (string) hexdec($digit));
        }

        return $dec;
    }

    /** SubjectPublicKeyInfo DER bytes (QR Tag 8) */
    public function publicKeyDer(): string
    {
        $pub = openssl_pkey_get_public($this->pem);
        $details = $pub ? openssl_pkey_get_details($pub) : false;
        if (! is_array($details) || empty($details['key'])) {
            throw new InvalidArgumentException('تعذّر استخراج المفتاح العام من الشهادة.');
        }

        $body = preg_replace('/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s+/', '', (string) $details['key']);

        return (string) base64_decode((string) $body, true);
    }

    public function publicKeyPem(): string
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_public($this->pem));

        return (string) ($details['key'] ?? '');
    }

    /**
     * Certificate signatureValue bytes (QR Tag 9 — the issuing CA's signature over the certificate).
     * Certificate ::= SEQUENCE { tbsCertificate, signatureAlgorithm, signatureValue BIT STRING }
     */
    public function certificateSignatureBytes(): string
    {
        $offset = 0;
        [$tag, $len, $hdr] = self::readTlv($this->der, $offset);
        if ($tag !== 0x30) {
            throw new InvalidArgumentException('بنية الشهادة غير صالحة (Certificate SEQUENCE).');
        }

        $pos = $hdr;
        // skip tbsCertificate and signatureAlgorithm
        for ($i = 0; $i < 2; $i++) {
            [, $l, $h] = self::readTlv($this->der, $pos);
            $pos += $h + $l;
        }

        [$bitTag, $bitLen, $bitHdr] = self::readTlv($this->der, $pos);
        if ($bitTag !== 0x03 || $bitLen < 2) {
            throw new InvalidArgumentException('تعذّر قراءة توقيع الشهادة (BIT STRING).');
        }

        // Drop the leading "unused bits" byte
        return substr($this->der, $pos + $bitHdr + 1, $bitLen - 1);
    }

    /**
     * @return array{0: int, 1: int, 2: int} [tag, contentLength, headerLength]
     */
    private static function readTlv(string $der, int $offset): array
    {
        if (! isset($der[$offset + 1])) {
            throw new InvalidArgumentException('بيانات DER مقطوعة.');
        }

        $tag = ord($der[$offset]);
        $first = ord($der[$offset + 1]);

        if ($first < 0x80) {
            return [$tag, $first, 2];
        }

        $numBytes = $first & 0x7F;
        if ($numBytes < 1 || $numBytes > 4) {
            throw new InvalidArgumentException('طول DER غير مدعوم.');
        }

        $len = 0;
        for ($i = 0; $i < $numBytes; $i++) {
            $len = ($len << 8) | ord($der[$offset + 2 + $i]);
        }

        return [$tag, $len, 2 + $numBytes];
    }
}
