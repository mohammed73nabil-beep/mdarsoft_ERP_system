<?php

namespace Tests\Unit;

use App\Support\NotificationEventRegistry;
use PHPUnit\Framework\TestCase;

class NotificationEventRegistryTest extends TestCase
{
    public function test_finds_unsupported_variables_for_event(): void
    {
        $unsupported = NotificationEventRegistry::findUnsupportedVariables(
            'sale_order.created',
            'فاتورة {{invoice_number}} للعميل {{customer_name}} و {{hacked_var}} و {{supplier_name}}'
        );

        $this->assertSame(['hacked_var', 'supplier_name'], $unsupported);
    }

    public function test_renders_preview_with_sample_data_and_channel_metadata(): void
    {
        $preview = NotificationEventRegistry::renderPreview(
            'sale_order.created',
            'email',
            'فاتورة {{invoice_number}}',
            'مرحباً {{customer_name}}، إجمالي الفاتورة {{total_amount}}'
        );

        $this->assertSame('email', $preview['channel']);
        $this->assertSame('فاتورة INV-2026-00125', $preview['subject']);
        $this->assertStringContainsString('مؤسسة النور للتجارة', $preview['body']);
        $this->assertSame([], $preview['unsupported_variables']);
        $this->assertNull($preview['sms_segments']);

        $smsPreview = NotificationEventRegistry::renderPreview(
            'sale_order.created',
            'sms',
            'سيتم تجاهله',
            'فاتورة {{invoice_number}}'
        );

        $this->assertNull($smsPreview['subject']);
        $this->assertSame(1, $smsPreview['sms_segments']);
    }
}
