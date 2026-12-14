<?php

namespace App\Services\Zatca;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

/**
 * Applies the exact ZATCA hashing transforms (Security Features Implementation Standards §
 * Invoice Hash / ds:Reference "invoiceSignedData"):
 *
 *   1. not(//ancestor-or-self::ext:UBLExtensions)
 *   2. not(//ancestor-or-self::cac:Signature)
 *   3. not(//ancestor-or-self::cac:AdditionalDocumentReference[cbc:ID='QR'])
 *   4. Canonicalization http://www.w3.org/2006/12/xml-c14n11 (without comments)
 *
 * Implementation note on C14N 1.1: libxml2 (PHP DOM) exposes inclusive C14N 1.0 and exclusive C14N.
 * C14N 1.1 differs from inclusive C14N 1.0 ONLY in the handling of inherited xml:id / xml:base /
 * xml:space attributes on document subsets. ZATCA invoices are canonicalized as a whole document
 * (not a subset) and never carry xml:* attributes, so the canonical octets are identical.
 * The service rejects any input containing xml:id / xml:base to keep that guarantee explicit.
 */
class ZatcaCanonicalizationService
{
    public const C14N11_ALGORITHM = 'http://www.w3.org/2006/12/xml-c14n11';

    /** XPath transforms exactly as published in the ZATCA ds:Reference */
    public const HASH_TRANSFORM_XPATHS = [
        'not(//ancestor-or-self::ext:UBLExtensions)',
        'not(//ancestor-or-self::cac:Signature)',
        "not(//ancestor-or-self::cac:AdditionalDocumentReference[cbc:ID='QR'])",
    ];

    public function canonicalizeForInvoiceHash(string $xml): string
    {
        $dom = $this->load($xml);
        $this->removeExcludedNodes($dom);

        return $this->canonicalizeDocument($dom);
    }

    public function canonicalizeDocument(DOMDocument $dom): string
    {
        $this->assertNoXmlIdOrBase($dom);

        $c14n = $dom->documentElement?->C14N(false, false);
        if ($c14n === false || $c14n === null || $c14n === '') {
            throw new InvalidArgumentException('فشل تطبيق التطبيع القياسي C14N على مستند XML.');
        }

        return $c14n;
    }

    /**
     * Canonicalize a single element in its document context (inherits in-scope namespaces),
     * as required for same-document ds:Reference URI="#id" without explicit transforms.
     */
    public function canonicalizeElement(DOMElement $element): string
    {
        $c14n = $element->C14N(false, false);
        if ($c14n === false || $c14n === '') {
            throw new InvalidArgumentException('فشل تطبيع العنصر المرجعي C14N.');
        }

        return $c14n;
    }

    public function removeExcludedNodes(DOMDocument $dom): void
    {
        $xp = $this->xpath($dom);

        $queries = [
            '//ext:UBLExtensions',
            '//cac:Signature',
            "//cac:AdditionalDocumentReference[cbc:ID='QR']",
        ];

        foreach ($queries as $query) {
            $nodes = $xp->query($query);
            if (! $nodes) {
                continue;
            }
            // Collect first, then remove (live NodeList safety)
            $toRemove = [];
            foreach ($nodes as $node) {
                $toRemove[] = $node;
            }
            foreach ($toRemove as $node) {
                $node->parentNode?->removeChild($node);
            }
        }
    }

    public function load(string $xml): DOMDocument
    {
        if (trim($xml) === '') {
            throw new InvalidArgumentException('محتوى XML فارغ.');
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        // preserveWhiteSpace=true: whitespace text nodes are part of the signed content and must not be altered
        $dom->preserveWhiteSpace = true;
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded || ! $dom->documentElement) {
            throw new InvalidArgumentException('تعذّر تحليل مستند XML لغرض التطبيع.');
        }

        return $dom;
    }

    public function xpath(DOMDocument $dom): DOMXPath
    {
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('ubl', ZatcaUblXmlBuilder::NS_INVOICE);
        $xp->registerNamespace('cac', ZatcaUblXmlBuilder::NS_CAC);
        $xp->registerNamespace('cbc', ZatcaUblXmlBuilder::NS_CBC);
        $xp->registerNamespace('ext', ZatcaUblXmlBuilder::NS_EXT);
        $xp->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
        $xp->registerNamespace('xades', 'http://uri.etsi.org/01903/v1.3.2#');
        $xp->registerNamespace('sig', 'urn:oasis:names:specification:ubl:schema:xsd:CommonSignatureComponents-2');
        $xp->registerNamespace('sac', 'urn:oasis:names:specification:ubl:schema:xsd:SignatureAggregateComponents-2');
        $xp->registerNamespace('sbc', 'urn:oasis:names:specification:ubl:schema:xsd:SignatureBasicComponents-2');

        return $xp;
    }

    private function assertNoXmlIdOrBase(DOMDocument $dom): void
    {
        $xp = new DOMXPath($dom);
        $hits = $xp->query('//@*[namespace-uri()="http://www.w3.org/XML/1998/namespace" and (local-name()="id" or local-name()="base")]');
        if ($hits && $hits->length > 0) {
            throw new InvalidArgumentException('المستند يحتوي على xml:id أو xml:base؛ غير مدعوم في تطبيع ZATCA.');
        }
    }
}
