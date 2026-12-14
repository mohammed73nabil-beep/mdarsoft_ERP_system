<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BusinessGeneralSettingsTest extends TestCase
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

    public function test_unauthorized_user_cannot_view_or_update_business_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/settings/business')
            ->assertForbidden();

        $this->actingAs($user)
            ->post('/settings/business', ['name' => 'Test'])
            ->assertForbidden();
    }

    public function test_can_save_and_retrieve_business_general_settings(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'شركة قديمة', 'decimal_places' => 2]);

        $response = $this->actingAs($user)->post('/settings/business', [
            'name'                        => 'شركة النخبة للتقنية',
            'decimal_places'              => 3,
            'start_date'                  => '2026-01-01',
            'default_profit_percent'      => 25.5,
            'currency_symbol_placement'   => 'before',
            'time_zone'                   => 'Asia/Riyadh',
            'fy_start_month'              => 1,
            'transaction_edit_days'       => 15,
            'date_format'                 => 'Y-m-d',
            'time_format'                 => '12',
            'quantity_precision'          => 2,
            'enable_cost_center_contacts' => true,
            'search_product_start_with'   => true,
            'statement_note'              => 'شكراً لتعاملكم معنا',
        ]);

        $response->assertRedirect();

        $business->refresh();
        $this->assertSame('شركة النخبة للتقنية', $business->name);
        $this->assertSame(3, (int) $business->decimal_places);

        $settings = app(SettingsService::class)->getGroup($business->id, 'business');
        $this->assertSame('2026-01-01', $settings['start_date']);
        $this->assertSame(25.5, $settings['default_profit_percent']);
        $this->assertSame('SAR', $settings['currency']);
        $this->assertSame('fifo', $settings['accounting_method']);
        $this->assertTrue($settings['enable_cost_center_contacts']);
        $this->assertSame('شكراً لتعاملكم معنا', $settings['statement_note']);
    }

    public function test_can_upload_and_replace_business_logo(): void
    {
        Storage::fake('public');
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'شركة الشعار', 'decimal_places' => 2]);

        $firstLogo = UploadedFile::fake()->image('logo1.png', 200, 200);

        $this->actingAs($user)->post('/settings/business', [
            'name'                      => 'شركة الشعار',
            'decimal_places'            => 2,
            'logo'                      => $firstLogo,
            'currency_symbol_placement' => 'after',
            'time_zone'                 => 'Asia/Riyadh',
            'fy_start_month'            => 1,
            'transaction_edit_days'     => 30,
            'date_format'               => 'd/m/Y',
            'time_format'               => '24',
            'quantity_precision'        => 2,
        ])->assertRedirect();

        $business->refresh();
        $firstPath = $business->logo;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $secondLogo = UploadedFile::fake()->image('logo2.png', 200, 200);

        $this->actingAs($user)->post('/settings/business', [
            'name'                      => 'شركة الشعار',
            'decimal_places'            => 2,
            'logo'                      => $secondLogo,
            'currency_symbol_placement' => 'after',
            'time_zone'                 => 'Asia/Riyadh',
            'fy_start_month'            => 1,
            'transaction_edit_days'     => 30,
            'date_format'               => 'd/m/Y',
            'time_format'               => '24',
            'quantity_precision'        => 2,
        ])->assertRedirect();

        $business->refresh();
        $this->assertNotSame($firstPath, $business->logo);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($business->logo);
    }

    public function test_validation_rejects_invalid_inputs(): void
    {
        $user = $this->createAuthorizedUser();
        Business::create(['name' => 'شركة التحقق', 'decimal_places' => 2]);

        $this->actingAs($user)->post('/settings/business', [
            'name'                      => '',
            'decimal_places'            => 9,
            'currency_symbol_placement' => 'invalid',
            'fy_start_month'            => 15,
        ])->assertSessionHasErrors(['name', 'decimal_places', 'currency_symbol_placement', 'fy_start_month']);
    }

    public function test_does_not_modify_fiscal_years_when_updating_business_settings(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'شركة الفترات', 'decimal_places' => 2]);
        $fy = FiscalYear::create([
            'business_id' => $business->id,
            'name'        => '2026',
            'start_date'  => '2026-01-01',
            'end_date'    => '2026-12-31',
            'status'      => 'open',
        ]);

        $this->actingAs($user)->post('/settings/business', [
            'name'                      => 'شركة الفترات',
            'decimal_places'            => 2,
            'currency_symbol_placement' => 'after',
            'time_zone'                 => 'Asia/Riyadh',
            'fy_start_month'            => 6,
            'transaction_edit_days'     => 30,
            'date_format'               => 'd/m/Y',
            'time_format'               => '24',
            'quantity_precision'        => 2,
        ])->assertRedirect();

        $fy->refresh();
        $this->assertSame('2026-01-01', $fy->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-31', $fy->end_date->format('Y-m-d'));
    }
}
