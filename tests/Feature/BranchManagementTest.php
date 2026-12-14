<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        Permission::findOrCreate('branches.view', 'web');
        Permission::findOrCreate('branches.create', 'web');
        Permission::findOrCreate('branches.edit', 'web');

        $user = User::factory()->create();
        $user->givePermissionTo(['branches.view', 'branches.create', 'branches.edit']);

        return $user;
    }

    public function test_unauthorized_user_cannot_access_or_modify_branches(): void
    {
        $user = User::factory()->create();
        $business = Business::create(['name' => 'منشأة 1']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع 1', 'code' => 'BR-1', 'is_active' => true]);

        $this->actingAs($user)->get('/settings/branches')->assertForbidden();
        $this->actingAs($user)->post('/settings/branches', ['name' => 'x', 'code' => 'x'])->assertForbidden();
        $this->actingAs($user)->put("/settings/branches/{$branch->id}", ['name' => 'x', 'code' => 'x'])->assertForbidden();
        $this->actingAs($user)->patch("/settings/branches/{$branch->id}/toggle-active")->assertForbidden();
    }

    public function test_can_create_and_update_branch_with_warehouse_and_treasury(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الفروع']);

        $this->actingAs($user)->post('/settings/branches', [
            'name'    => 'فرع جدة',
            'code'    => 'BR-JED',
            'phone'   => '0501234567',
            'address' => 'جدة - طريق الملك',
        ])->assertRedirect();

        $branch = Branch::where('code', 'BR-JED')->firstOrFail();
        $this->assertSame($business->id, (int) $branch->business_id);
        $this->assertDatabaseHas('warehouses', ['branch_id' => $branch->id, 'is_default' => true]);
        $this->assertDatabaseHas('treasuries', ['branch_id' => $branch->id, 'is_default' => true]);

        $this->actingAs($user)->put("/settings/branches/{$branch->id}", [
            'name'    => 'فرع جدة المحدث',
            'code'    => 'BR-JED',
            'phone'   => '0509999999',
            'address' => 'جدة - حي الروضة',
        ])->assertRedirect();

        $branch->refresh();
        $this->assertSame('فرع جدة المحدث', $branch->name);
        $this->assertSame('0509999999', $branch->phone);
    }

    public function test_can_toggle_branch_active_status_but_cannot_disable_last_active_branch(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة التفعيل']);
        $b1 = Branch::create(['business_id' => $business->id, 'name' => 'رئيسي', 'code' => 'BR-01', 'is_active' => true]);
        $b2 = Branch::create(['business_id' => $business->id, 'name' => 'فرعي', 'code' => 'BR-02', 'is_active' => true]);

        // Disable b2
        $this->actingAs($user)->patch("/settings/branches/{$b2->id}/toggle-active")->assertRedirect();
        $this->assertFalse((bool) $b2->fresh()->is_active);

        // Attempt to disable last active branch (b1) -> should fail with error
        $this->actingAs($user)->patch("/settings/branches/{$b1->id}/toggle-active")->assertSessionHasErrors('branch');
        $this->assertTrue((bool) $b1->fresh()->is_active);
    }

    public function test_isolates_branches_between_businesses(): void
    {
        $user = $this->createAuthorizedUser();
        $b1 = Business::create(['name' => 'منشأة 1']);
        $b2 = Business::create(['name' => 'منشأة 2']);

        $otherBranch = Branch::create(['business_id' => $b2->id, 'name' => 'فرع آخر', 'code' => 'BR-OTHER', 'is_active' => true]);

        $this->actingAs($user)
            ->put("/settings/branches/{$otherBranch->id}", ['name' => 'اختراق', 'code' => 'BR-OTHER'])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch("/settings/branches/{$otherBranch->id}/toggle-active")
            ->assertForbidden();
    }
}
