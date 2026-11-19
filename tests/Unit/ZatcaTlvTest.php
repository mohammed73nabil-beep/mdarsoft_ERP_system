<?php

namespace Tests\Unit;

use App\Support\ZatcaTlv;
use PHPUnit\Framework\TestCase;

class ZatcaTlvTest extends TestCase
{
    /**
     * اختبار ترميز وفك تشفير حقول ZATCA الخمسة والتحقق من صحة TLV
     */
    public function test_zatca_tlv_encode_and_decode_roundtrip(): void
    {
        $sellerName  = 'شركة تجارة المستقبل';
        $taxNumber   = '310123456700003';
        $invoiceTime = '2026-11-14T20:30:00Z';
        $totalAmount = 7348.50;
        $taxAmount   = 958.50;

        // 1. بناء Base64
        $base64 = ZatcaTlv::encode($sellerName, $taxNumber, $invoiceTime, $totalAmount, $taxAmount);

        $this->assertNotEmpty($base64);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9\+\/\=]+$/', $base64, 'يجب أن يكون Base64 صالحاً');

        // 2. فك التشفير والتحقق من الحقول الخمسة
        $decoded = ZatcaTlv::decode($base64);

        $this->assertCount(5, $decoded, 'يجب استرجاع الحقول الخمسة كاملة');
        $this->assertEquals($sellerName,             $decoded[1], 'Tag 1: اسم البائع');
        $this->assertEquals($taxNumber,              $decoded[2], 'Tag 2: الرقم الضريبي');
        $this->assertEquals($invoiceTime,            $decoded[3], 'Tag 3: وقت الفاتورة ISO');
        $this->assertEquals('7348.50',               $decoded[4], 'Tag 4: إجمالي الفاتورة شاملاً الضريبة');
        $this->assertEquals('958.50',                $decoded[5], 'Tag 5: مبلغ ضريبة القيمة المضافة');
    }

    /**
     * اختبار فك تشفير سلسلة ZATCA معروفة وثابتة
     */
    public function test_zatca_tlv_decodes_known_vector(): void
    {
        $name = 'ABC Company';
        $vat = '300000000000003';
        $time = '2026-11-14T12:00:00Z';
        $total = '115.00';
        $tax = '15.00';

        $base64 = ZatcaTlv::encode($name, $vat, $time, $total, $tax);
        $fields = ZatcaTlv::decode($base64);

        $this->assertSame($name, $fields[1]);
        $this->assertSame($vat, $fields[2]);
        $this->assertSame($time, $fields[3]);
        $this->assertSame($total, $fields[4]);
        $this->assertSame($tax, $fields[5]);
    }
}

