<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchInvoiceSetting;
use App\Models\Business;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BranchInvoiceSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        Permission::findOrCreate('branches.view', 'web');
        Permission::findOrCreate('branches.edit', 'web');

        $user = User::factory()->create();
        $user->givePermissionTo(['branches.view', 'branches.edit']);

        return $user;
    }

    public function test_unauthorized_user_cannot_view_or_update_branch_invoice_settings(): void
    {
        $user = User::factory()->create();
        $business = Business::create(['name' => 'منشأة 1']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع 1', 'code' => 'BR-1', 'is_active' => true]);

        $this->actingAs($user)
            ->get("/settings/branches/{$branch->id}/invoice-settings")
            ->assertForbidden();

        $this->actingAs($user)
            ->put("/settings/branches/{$branch->id}/invoice-settings", [
                'printer_type' => 'browser',
                'auto_print' => true,
                'sale_invoice_layout' => 'default',
                'pos_invoice_layout' => 'default',
            ])
            ->assertForbidden();
    }

    public function test_returns_safe_defaults_when_no_settings_saved(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الافتراضي']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع رئيسي', 'code' => 'BR-DEF', 'is_active' => true]);

        $this->actingAs($user)
            ->get("/settings/branches/{$branch->id}/invoice-settings")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Settings/BranchInvoiceSettings')
                ->where('setting.printer_type', 'browser')
                ->where('setting.auto_print', false)
                ->where('setting.sale_invoice_layout', 'default')
                ->where('setting.pos_invoice_layout', 'default')
            );
    }

    public function test_can_save_and_retrieve_branch_invoice_settings_independently(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الفروع']);
        $b1 = Branch::create(['business_id' => $business->id, 'name' => 'فرع 1', 'code' => 'BR-01', 'is_active' => true]);
        $b2 = Branch::create(['business_id' => $business->id, 'name' => 'فرع 2', 'code' => 'BR-02', 'is_active' => true]);

        $this->actingAs($user)
            ->put("/settings/branches/{$b1->id}/invoice-settings", [
                'printer_type'        => 'browser',
                'auto_print'          => true,
                'sale_invoice_layout' => 'default',
                'pos_invoice_layout'  => 'default',
            ])
            ->assertRedirect();

        $this->assertTrue((bool) BranchInvoiceSetting::where('branch_id', $b1->id)->firstOrFail()->auto_print);
        $this->assertNull(BranchInvoiceSetting::where('branch_id', $b2->id)->first());

        // Business general settings must remain unaffected
        $this->assertSame([], app(SettingsService::class)->getGroup($business->id, 'business'));
    }

    public function test_prevents_access_to_branch_outside_current_business(): void
    {
        $user = $this->createAuthorizedUser();
        $b1 = Business::create(['name' => 'منشأة 1']);
        $b2 = Business::create(['name' => 'منشأة 2']);
        $otherBranch = Branch::create(['business_id' => $b2->id, 'name' => 'فرع آخر', 'code' => 'BR-OUT', 'is_active' => true]);

        $this->actingAs($user)
            ->get("/settings/branches/{$otherBranch->id}/invoice-settings")
            ->assertForbidden();

        $this->actingAs($user)
            ->put("/settings/branches/{$otherBranch->id}/invoice-settings", [
                'printer_type'        => 'browser',
                'auto_print'          => true,
                'sale_invoice_layout' => 'default',
                'pos_invoice_layout'  => 'default',
            ])
            ->assertForbidden();
    }

    public function test_validation_rejects_invalid_values(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة التحقق']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع', 'code' => 'BR-VAL', 'is_active' => true]);

        $this->actingAs($user)
            ->put("/settings/branches/{$branch->id}/invoice-settings", [
                'printer_type'        => 'invalid_printer',
                'auto_print'          => 'not_bool',
                'sale_invoice_layout' => 'unknown',
                'pos_invoice_layout'  => 'unknown',
            ])
            ->assertSessionHasErrors(['printer_type', 'auto_print', 'sale_invoice_layout', 'pos_invoice_layout']);
    }
}
