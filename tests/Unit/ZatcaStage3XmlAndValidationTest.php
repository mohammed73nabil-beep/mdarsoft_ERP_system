<?php

namespace Tests\Unit;

use App\Services\Zatca\ZatcaInvoiceDataMapper;
use App\Services\Zatca\ZatcaUblXmlBuilder;
use App\Services\Zatca\ZatcaXmlValidator;
use Illuminate\Support\Str;
use Tests\TestCase;

class ZatcaStage3XmlAndValidationTest extends TestCase
{
    private ZatcaInvoiceDataMapper $mapper;
    private ZatcaUblXmlBuilder $builder;
    private ZatcaXmlValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mapper = app(ZatcaInvoiceDataMapper::class);
        $this->builder = app(ZatcaUblXmlBuilder::class);
        $this->validator = app(ZatcaXmlValidator::class);
    }

    /**
     * @return array<string, string>
     */
    private function sampleSupplier(): array
    {
        return [
            'registration_name'     => 'شركة النخبة للتقنية التجريبية',
            'vat_number'            => '310122393500003',
            'party_id'              => '1010998877',
            'party_id_scheme'       => 'CRN',
            'street_name'           => 'طريق الملك فهد',
            'building_number'       => '4210',
            'plot_identification'   => '1234',
            'city_subdivision_name' => 'حي العليا',
            'city_name'             => 'الرياض',
            'postal_zone'           => '12211',
            'country_code'          => 'SA',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function sampleB2BCustomer(): array
    {
        return [
            'registration_name'     => 'مؤسسة الأفق التجارية التجريبية',
            'vat_number'            => '310987654300003',
            'party_id'              => '1010554433',
            'party_id_scheme'       => 'CRN',
            'street_name'           => 'شارع التخصصي',
            'building_number'       => '7321',
            'city_subdivision_name' => 'حي المعذر',
            'city_name'             => 'الرياض',
            'postal_zone'           => '12331',
            'country_code'          => 'SA',
        ];
    }

    public function test_builds_and_validates_standard_b2b_388_tax_invoice_with_discounts_and_charges(): void
    {
        $dto = $this->mapper->fromArray([
            'invoice_number'       => 'INV-STD-0001',
            'uuid'                 => (string) Str::uuid(),
            'issue_date'           => '2026-12-13',
            'issue_time'           => '10:15:30',
            'invoice_type'         => 'standard',
            'invoice_type_code'    => '388',
            'actual_delivery_date' => '2026-12-13',
            'supplier'             => $this->sampleSupplier(),
            'customer'             => $this->sampleB2BCustomer(),
            'lines'                => [
                [
                    'name'             => 'جهاز نقاط بيع ذكي',
                    'sku'              => 'POS-PRO-01',
                    'quantity'         => '2',
                    'unit_code'        => 'PCE',
                    'unit_price'       => '1000.00',
                    'allowance_amount' => '100.00', // net line = 1900.00
                    'tax_category'     => 'S',
                    'tax_percent'      => '15.00',
                ],
            ],
            'allowance_charges' => [
                [
                    'charge_indicator' => false,
                    'reason'           => 'خصم عميل جملة',
                    'amount'           => '100.00',
                    'tax_category'     => 'S',
                    'tax_percent'      => '15.00',
                ],
                [
                    'charge_indicator' => true,
                    'reason'           => 'شحن سريع',
                    'amount'           => '50.00',
                    'tax_category'     => 'S',
                    'tax_percent'      => '15.00',
                ],
            ],
        ]);

        // Net taxable = 1900 - 100 + 50 = 1850.00; VAT 15% = 277.50; Total = 2127.50
        $this->assertSame('1900.00', $dto->lineExtensionAmount);
        $this->assertSame('1850.00', $dto->taxExclusiveAmount);
        $this->assertSame('277.50', $dto->taxAmount);
        $this->assertSame('2127.50', $dto->taxInclusiveAmount);

        $xml = $this->builder->buildUnsignedXml($dto);
        $validation = $this->validator->validate($xml);

        $this->assertTrue($validation['valid'], implode(' | ', $validation['errors']));
    }

    public function test_builds_and_validates_simplified_b2c_388_tax_invoice_without_buyer_details(): void
    {
        $dto = $this->mapper->fromArray([
            'invoice_number'    => 'POS-SIMP-0042',
            'uuid'              => (string) Str::uuid(),
            'issue_date'        => '2026-12-13',
            'issue_time'        => '14:22:05',
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => $this->sampleSupplier(),
            'customer'          => null, // Walk-in cash customer allowed in Simplified B2C
            'lines'             => [
                [
                    'name'         => 'سماعة لاسلكية',
                    'quantity'     => '1',
                    'unit_code'    => 'PCE',
                    'unit_price'   => '200.00',
                    'tax_category' => 'S',
                    'tax_percent'  => '15.00',
                ],
            ],
        ]);

        $xml = $this->builder->buildUnsignedXml($dto);
        $validation = $this->validator->validate($xml);

        $this->assertTrue($validation['valid'], implode(' | ', $validation['errors']));
        $this->assertStringContainsString('name="0200000">388<', $xml);
    }

    public function test_builds_and_validates_381_credit_note_and_383_debit_note(): void
    {
        foreach (['381' => 'مرتجع بضاعة معيبة', '383' => 'تعديل فرق سعر توريد'] as $code => $reason) {
            $dto = $this->mapper->fromArray([
                'invoice_number'       => "NOTE-{$code}-01",
                'uuid'                 => (string) Str::uuid(),
                'issue_date'           => '2026-12-13',
                'issue_time'           => '16:00:00',
                'invoice_type'         => 'standard',
                'invoice_type_code'    => $code,
                'billing_reference_id' => 'INV-STD-0001',
                'instruction_note'     => $reason,
                'supplier'             => $this->sampleSupplier(),
                'customer'             => $this->sampleB2BCustomer(),
                'lines'                => [
                    [
                        'name'         => 'بند تسوية',
                        'quantity'     => '1',
                        'unit_code'    => 'PCE',
                        'unit_price'   => '100.00',
                        'tax_category' => 'S',
                        'tax_percent'  => '15.00',
                    ],
                ],
            ]);

            $xml = $this->builder->buildUnsignedXml($dto);
            $validation = $this->validator->validate($xml);

            $this->assertTrue($validation['valid'], "Code {$code} failed: " . implode(' | ', $validation['errors']));
            $this->assertStringContainsString('<cac:BillingReference>', $xml);
            $this->assertStringContainsString("<cbc:InstructionNote>{$reason}</cbc:InstructionNote>", $xml);
        }
    }

    public function test_supports_all_four_vat_categories_s_z_e_and_o(): void
    {
        // S + Z + E together in one multi-rate invoice
        $mixedDto = $this->mapper->fromArray([
            'invoice_number'       => 'INV-VAT-MIX',
            'uuid'                 => (string) Str::uuid(),
            'invoice_type'         => 'standard',
            'invoice_type_code'    => '388',
            'actual_delivery_date' => '2026-12-13',
            'supplier'             => $this->sampleSupplier(),
            'customer'             => $this->sampleB2BCustomer(),
            'lines'                => [
                [
                    'name'         => 'صنف خاضع 15%',
                    'quantity'     => '1',
                    'unit_price'   => '100.00',
                    'tax_category' => 'S',
                    'tax_percent'  => '15.00',
                ],
                [
                    'name'                      => 'جهاز طبي خاضع لنسبة الصفر',
                    'quantity'                  => '1',
                    'unit_price'                => '200.00',
                    'tax_category'              => 'Z',
                    'tax_percent'               => '0.00',
                    'tax_exemption_reason_code' => 'VATEX-SA-35',
                    'tax_exemption_reason'      => 'الأدوية والمعدات الطبية المؤهلة',
                ],
                [
                    'name'                      => 'خدمة مالية معفاة',
                    'quantity'                  => '1',
                    'unit_price'                => '300.00',
                    'tax_category'              => 'E',
                    'tax_percent'               => '0.00',
                    'tax_exemption_reason_code' => 'VATEX-SA-29',
                    'tax_exemption_reason'      => 'خدمات مالية معفاة من الضريبة',
                ],
            ],
        ]);

        $mixedXml = $this->builder->buildUnsignedXml($mixedDto);
        $resMixed = $this->validator->validate($mixedXml);
        $this->assertTrue($resMixed['valid'], implode(' | ', $resMixed['errors']));
        $this->assertSame('600.00', $mixedDto->taxExclusiveAmount);
        $this->assertSame('15.00', $mixedDto->taxAmount);
        $this->assertSame('615.00', $mixedDto->taxInclusiveAmount);

        // Standalone 'O' (Out of Scope) invoice
        $oosDto = $this->mapper->fromArray([
            'invoice_number'    => 'INV-VAT-OOS',
            'uuid'              => (string) Str::uuid(),
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => $this->sampleSupplier(),
            'lines'             => [
                [
                    'name'                      => 'توريد خارج نطاق الضريبة',
                    'quantity'                  => '1',
                    'unit_price'                => '500.00',
                    'tax_category'              => 'O',
                    'tax_percent'               => '0.00',
                    'tax_exemption_reason_code' => 'VATEX-SA-OOS',
                    'tax_exemption_reason'      => 'غير خاضع لضريبة القيمة المضافة',
                ],
            ],
        ]);

        $oosXml = $this->builder->buildUnsignedXml($oosDto);
        $resOos = $this->validator->validate($oosXml);
        $this->assertTrue($resOos['valid'], implode(' | ', $resOos['errors']));
    }

    public function test_validator_rejects_business_rule_and_schema_violations(): void
    {
        // 1. Standard invoice missing Buyer & Delivery -> fails BR-KSA-15, BR-07, BR-KSA-10, BR-KSA-14
        $badStdDto = $this->mapper->fromArray([
            'invoice_number'    => 'BAD-STD-1',
            'invoice_type'      => 'standard',
            'invoice_type_code' => '388',
            'supplier'          => $this->sampleSupplier(),
            'customer'          => null,
            'lines'             => [['name' => 'Item', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00']],
        ]);
        $badStdRes = $this->validator->validate($this->builder->buildUnsignedXml($badStdDto));
        $this->assertFalse($badStdRes['valid']);
        $this->assertStringContainsString('BR-KSA-15', implode(' ', $badStdRes['errors']));
        $this->assertStringContainsString('BR-07', implode(' ', $badStdRes['errors']));

        // 2. Credit Note (381) without BillingReference or InstructionNote -> fails BR-KSA-56 & BR-KSA-17
        $badCnDto = $this->mapper->fromArray([
            'invoice_number'    => 'BAD-CN-1',
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '381',
            'supplier'          => $this->sampleSupplier(),
            'lines'             => [['name' => 'Item', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00']],
        ]);
        $badCnRes = $this->validator->validate($this->builder->buildUnsignedXml($badCnDto));
        $this->assertFalse($badCnRes['valid']);
        $this->assertStringContainsString('BR-KSA-56', implode(' ', $badCnRes['errors']));
        $this->assertStringContainsString('BR-KSA-17', implode(' ', $badCnRes['errors']));

        // 3. Mixing 'O' (Out of Scope) with 'S' -> fails BR-O-11
        $badMixDto = $this->mapper->fromArray([
            'invoice_number'    => 'BAD-MIX-O',
            'invoice_type'      => 'simplified',
            'invoice_type_code' => '388',
            'supplier'          => $this->sampleSupplier(),
            'lines'             => [
                ['name' => 'S Item', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'S', 'tax_percent' => '15.00'],
                ['name' => 'O Item', 'quantity' => '1', 'unit_price' => '100.00', 'tax_category' => 'O', 'tax_percent' => '0.00', 'tax_exemption_reason_code' => 'VATEX-SA-OOS', 'tax_exemption_reason' => 'OOS'],
            ],
        ]);
        $badMixRes = $this->validator->validate($this->builder->buildUnsignedXml($badMixDto));
        $this->assertFalse($badMixRes['valid']);
        $this->assertStringContainsString('BR-O-11', implode(' ', $badMixRes['errors']));
    }
}
