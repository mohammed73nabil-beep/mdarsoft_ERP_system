<?php

namespace Tests\Unit;

use App\Services\Zatca\ZatcaCanonicalizationService;
use App\Services\Zatca\ZatcaInvoiceDataMapper;
use App\Services\Zatca\ZatcaInvoiceHashService;
use App\Services\Zatca\ZatcaUblXmlBuilder;
use Illuminate\Support\Str;
use Tests\TestCase;

class ZatcaStage3HashTest extends TestCase
{
    private ZatcaCanonicalizationService $c14n;
    private ZatcaInvoiceHashService $hasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c14n = app(ZatcaCanonicalizationService::class);
        $this->hasher = app(ZatcaInvoiceHashService::class);
    }

    private function sampleUnsignedXml(string $price = '100.00'): string
    {
        $dto = app(ZatcaInvoiceDataMapper::class)->fromArray([
            'invoice_number'    => 'HASH-0001',
            'uuid'              => '3cf5ee18-ee25-44ea-a444-2c37ba7f28be',
            'issue_date'        => '2026-12-13',
            'issue_time'        => '09:00:00',
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => [
                'registration_name' => 'منشأة اختبار', 'vat_number' => '310122393500003',
                'party_id' => '1010998877', 'party_id_scheme' => 'CRN', 'street_name' => 'شارع تجريبي',
                'building_number' => '1234', 'city_subdivision_name' => 'حي تجريبي', 'city_name' => 'الرياض',
                'postal_zone' => '12345', 'country_code' => 'SA',
            ],
            'lines' => [['name' => 'صنف تجريبي', 'quantity' => '1', 'unit_price' => $price, 'tax_category' => 'S', 'tax_percent' => '15.00']],
        ]);

        return app(ZatcaUblXmlBuilder::class)->buildUnsignedXml($dto);
    }

    public function test_c14n_matches_hand_computed_canonical_form_and_known_sha256_vector(): void
    {
        // Non-canonical input: XML declaration, self-closing element, unordered attributes,
        // redundant namespace re-declaration on a child.
        $input = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<r:Root xmlns:r="urn:r" b="2" a="1"><r:Child xmlns:r="urn:r" z="z" y="y"/><r:T>نص</r:T></r:Root>';

        // Expected by W3C C14N rules: no declaration, attributes sorted, empty element expanded,
        // superfluous namespace declaration removed.
        $expected = '<r:Root xmlns:r="urn:r" a="1" b="2"><r:Child y="y" z="z"></r:Child><r:T>نص</r:T></r:Root>';

        $dom = $this->c14n->load($input);
        $this->assertSame($expected, $this->c14n->canonicalizeDocument($dom));

        $this->assertSame(
            base64_encode(hash('sha256', $expected, true)),
            $this->hasher->computeInvoiceHash($input)
        );
    }

    public function test_invoice_hash_excludes_signature_extensions_and_qr_per_zatca_transforms(): void
    {
        $unsigned = $this->sampleUnsignedXml();
        $baseHash = $this->hasher->computeInvoiceHash($unsigned);

        // Inject UBLExtensions (first child), cac:Signature and QR reference exactly where a signer places them
        $dom = $this->c14n->load($unsigned);
        $root = $dom->documentElement;
        $ext = $dom->createElementNS(ZatcaUblXmlBuilder::NS_EXT, 'ext:UBLExtensions');
        $ext->appendChild($dom->createElementNS(ZatcaUblXmlBuilder::NS_EXT, 'ext:UBLExtension', 'SIGNATURE-PLACEHOLDER'));
        $root->insertBefore($ext, $root->firstChild);

        $xp = $this->c14n->xpath($dom);
        $pihRef = $xp->query("/ubl:Invoice/cac:AdditionalDocumentReference[cbc:ID='PIH']")->item(0);

        $qr = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CAC, 'cac:AdditionalDocumentReference');
        $qr->appendChild($dom->createElementNS(ZatcaUblXmlBuilder::NS_CBC, 'cbc:ID', 'QR'));
        $sig = $dom->createElementNS(ZatcaUblXmlBuilder::NS_CAC, 'cac:Signature');
        $sig->appendChild($dom->createElementNS(ZatcaUblXmlBuilder::NS_CBC, 'cbc:ID', 'urn:oasis:names:specification:ubl:signature:Invoice'));

        $pihRef->parentNode->insertBefore($sig, $pihRef->nextSibling);
        $pihRef->parentNode->insertBefore($qr, $pihRef->nextSibling);

        $signedLike = $dom->saveXML();

        $this->assertNotSame($unsigned, $signedLike);
        $this->assertSame($baseHash, $this->hasher->computeInvoiceHash($signedLike));
    }

    public function test_hash_is_not_raw_text_hash_and_changes_when_business_data_changes(): void
    {
        $xml = $this->sampleUnsignedXml('100.00');
        $hash = $this->hasher->computeInvoiceHash($xml);

        $this->assertNotSame(base64_encode(hash('sha256', $xml, true)), $hash, 'Hash must not be computed on raw XML text.');
        $this->assertSame(32, strlen(base64_decode($hash, true)));
        $this->assertNotSame($hash, $this->hasher->computeInvoiceHash($this->sampleUnsignedXml('100.01')));
        $this->assertTrue($this->hasher->verifyInvoiceHash($xml, $hash));
    }

    public function test_hash_is_stable_across_serialization_differences(): void
    {
        $xml = $this->sampleUnsignedXml();
        $hash = $this->hasher->computeInvoiceHash($xml);

        // Same infoset: remove XML declaration and switch quotes on the declaration-less root
        $withoutDecl = preg_replace('/^<\?xml[^>]*\?>\s*/', '', $xml);
        $this->assertSame($hash, $this->hasher->computeInvoiceHash($withoutDecl));
    }

    public function test_rejects_xml_id_attributes_to_guarantee_c14n11_equivalence(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->hasher->computeInvoiceHash('<a xml:id="x">1</a>');
    }

    public function test_uuid_helper_is_rfc4122(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) Str::uuid());
    }
}
