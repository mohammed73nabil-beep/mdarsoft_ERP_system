<?php

namespace Tests\Feature;

use App\Models\BarcodeSetting;
use App\Models\Business;
use App\Models\InvoiceLayout;
use App\Models\ReceiptPrinter;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SettingsBatchesTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        Permission::findOrCreate('business.view', 'web');
        Permission::findOrCreate('business.edit', 'web');

        $user = User::factory()->create();
        $user->givePermissionTo(['business.view', 'business.edit']);

        return $user;
    }

    public function test_batch1_invoice_layouts_barcodes_printers_and_tax_groups(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الدفعة 1']);

        // Invoice Layout
        $this->actingAs($user)->post('/settings/invoice-layouts', [
            'name' => 'قالب ضريبي A4',
            'is_default' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('invoice_layouts', ['business_id' => $business->id, 'name' => 'قالب ضريبي A4', 'is_default' => true]);

        // Barcode Setting
        $this->actingAs($user)->post('/settings/barcodes', [
            'name' => 'ملصق 50x25',
            'sticker_type' => 'sheet',
            'width' => 50,
            'height' => 25,
            'paper_width' => 210,
            'is_default' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('barcode_settings', ['business_id' => $business->id, 'name' => 'ملصق 50x25']);

        // Receipt Printer
        $this->actingAs($user)->post('/settings/receipt-printers', [
            'name' => 'طابعة كاشير 1',
            'connection_type' => 'network',
            'capability_profile' => 'default',
            'char_per_line' => 42,
            'ip_address' => '192.168.1.50',
            'port' => 9100,
        ])->assertRedirect();
        $this->assertDatabaseHas('receipt_printers', ['business_id' => $business->id, 'name' => 'طابعة كاشير 1']);

        // Tax Group
        $tax = Tax::create(['name' => 'ضريبة 15%', 'rate' => 15, 'type' => 'percentage', 'tax_type' => 'vat_output', 'is_active' => true]);
        $this->actingAs($user)->post('/settings/tax-groups', [
            'name' => 'مجموعة ضريبية',
            'tax_ids' => [$tax->id],
            'is_active' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('tax_groups', ['business_id' => $business->id, 'name' => 'مجموعة ضريبية', 'rate' => 15.00]);
    }

    public function test_batch2_and_batch3_settings_groups_and_secret_encryption(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الدفعات 2 و 3']);

        // Batch 2: Sales settings group
        $this->actingAs($user)->put('/settings/business/group/sale', [
            'default_sale_discount' => 5,
            'allow_overselling' => false,
        ])->assertRedirect();

        $sale = app(SettingsService::class)->getGroup($business->id, 'sale');
        $this->assertSame(5, $sale['default_sale_discount']);
        $this->assertFalse($sale['allow_overselling']);

        // Batch 3: Email SMTP with encrypted password
        $this->actingAs($user)->put('/settings/business/group/email', [
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_password' => 'super-secret-pass',
        ])->assertRedirect();

        $email = app(SettingsService::class)->getGroup($business->id, 'email');
        $this->assertArrayNotHasKey('mail_password', $email);
        $this->assertArrayHasKey('mail_password_encrypted', $email);
        $this->assertSame('super-secret-pass', Crypt::decryptString($email['mail_password_encrypted']));

        // Excluded modules tab cannot be updated via group endpoint
        $this->actingAs($user)->put('/settings/business/group/modules', ['pos' => false])->assertNotFound();
    }
}
