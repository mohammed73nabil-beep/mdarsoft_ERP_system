<?php

namespace Tests\Feature\PhaseB1;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Product;
use App\Models\ProductPriceGroupPrice;
use App\Models\SellingPriceGroup;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class SellingPriceGroupTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private User $admin;
    private User $noPermUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->admin = $this->createAdminUser();
        $this->noPermUser = $this->createNoPermUser();
    }

    public function test_selling_price_groups_index_returns_200_for_admin(): void
    {
        SellingPriceGroup::create([
            'name' => 'سعر الجملة',
            'description' => 'مجموعة أسعار لتجار الجملة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get('/products/selling-price-groups');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/SellingPriceGroups')
            ->has('groups.data', 1)
            ->where('groups.data.0.name', 'سعر الجملة')
        );
    }

    public function test_selling_price_groups_index_returns_403_for_unauthorized_user(): void
    {
        $response = $this->actingAs($this->noPermUser)->get('/products/selling-price-groups');

        $response->assertStatus(403);
    }

    public function test_selling_price_groups_index_search_and_pagination(): void
    {
        SellingPriceGroup::create(['name' => 'جملة كبار العملاء', 'description' => 'VIP', 'is_active' => true]);
        SellingPriceGroup::create(['name' => 'قطاعي عادي', 'description' => 'تجزئة', 'is_active' => true]);
        SellingPriceGroup::create(['name' => 'موزعين فرعيين', 'description' => 'موزع', 'is_active' => false]);

        // Search test
        $response = $this->actingAs($this->admin)->get('/products/selling-price-groups?search=جملة');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('groups.data', 1)
            ->where('groups.data.0.name', 'جملة كبار العملاء')
        );

        // Status filter test
        $responseInactive = $this->actingAs($this->admin)->get('/products/selling-price-groups?is_active=0');
        $responseInactive->assertStatus(200);
        $responseInactive->assertInertia(fn ($page) => $page
            ->has('groups.data', 1)
            ->where('groups.data.0.name', 'موزعين فرعيين')
        );
    }

    public function test_selling_price_groups_store_creates_group_successfully(): void
    {
        $payload = [
            'name' => 'سعر كبار الشخصيات VIP',
            'description' => 'تخفيض خاص 10%',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->admin)->post('/products/selling-price-groups', $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('selling_price_groups', [
            'name' => 'سعر كبار الشخصيات VIP',
            'description' => 'تخفيض خاص 10%',
            'is_active' => true,
        ]);
    }

    public function test_selling_price_groups_store_validation_errors(): void
    {
        SellingPriceGroup::create(['name' => 'مجموعة مكررة', 'is_active' => true]);

        // Missing name
        $response = $this->actingAs($this->admin)->post('/products/selling-price-groups', [
            'name' => '',
        ]);
        $response->assertSessionHasErrors('name');

        // Duplicate name
        $responseDup = $this->actingAs($this->admin)->post('/products/selling-price-groups', [
            'name' => 'مجموعة مكررة',
        ]);
        $responseDup->assertSessionHasErrors('name');
    }

    public function test_selling_price_groups_update_successfully(): void
    {
        $group = SellingPriceGroup::create([
            'name' => 'سعر قديم',
            'description' => 'وصف قديم',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put("/products/selling-price-groups/{$group->id}", [
            'name' => 'سعر محدث جديد',
            'description' => 'وصف محدث',
            'is_active' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('selling_price_groups', [
            'id' => $group->id,
            'name' => 'سعر محدث جديد',
            'description' => 'وصف محدث',
            'is_active' => false,
        ]);
    }

    public function test_selling_price_groups_toggle_active(): void
    {
        $group = SellingPriceGroup::create([
            'name' => 'مجموعة للتعطيل',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post("/products/selling-price-groups/{$group->id}/toggle-active");

        $response->assertRedirect();
        $this->assertFalse($group->fresh()->is_active);

        // Toggle back to active
        $this->actingAs($this->admin)->post("/products/selling-price-groups/{$group->id}/toggle-active");
        $this->assertTrue($group->fresh()->is_active);
    }

    public function test_selling_price_groups_destroy_unlinked_group_successfully(): void
    {
        $group = SellingPriceGroup::create([
            'name' => 'مجموعة غير مستخدمة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete("/products/selling-price-groups/{$group->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('selling_price_groups', [
            'id' => $group->id,
        ]);
    }

    public function test_selling_price_groups_destroy_prevented_when_linked_to_product_prices(): void
    {
        $unit = Unit::create(['name' => 'حبة', 'short_name' => 'حبة', 'is_active' => true]);
        $product = Product::create([
            'name' => 'جوال آيفون',
            'sku' => 'IPHONE-15',
            'unit_id' => $unit->id,
            'tracking_type' => 'none',
            'cost_price' => 3000,
            'selling_price' => 3500,
        ]);

        $group = SellingPriceGroup::create(['name' => 'جملة تجار', 'is_active' => true]);

        ProductPriceGroupPrice::create([
            'product_id' => $product->id,
            'selling_price_group_id' => $group->id,
            'price' => 3200,
        ]);

        $response = $this->actingAs($this->admin)->delete("/products/selling-price-groups/{$group->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('selling_price_groups', ['id' => $group->id]);

        // Check JSON response returns 422
        $responseJson = $this->actingAs($this->admin)->deleteJson("/products/selling-price-groups/{$group->id}");
        $responseJson->assertStatus(422);
    }

    public function test_selling_price_groups_destroy_prevented_when_linked_to_contacts(): void
    {
        $group = SellingPriceGroup::create(['name' => 'مجموعة عملاء مميزين', 'is_active' => true]);

        Contact::create([
            'type' => 'customer',
            'name' => 'شركة التقنية',
            'code' => 'CUS-VIP-01',
            'selling_price_group_id' => $group->id,
        ]);

        $response = $this->actingAs($this->admin)->delete("/products/selling-price-groups/{$group->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('selling_price_groups', ['id' => $group->id]);
    }

    public function test_selling_price_groups_destroy_prevented_when_linked_to_contact_groups(): void
    {
        $group = SellingPriceGroup::create(['name' => 'مجموعة تسعير مشتركة', 'is_active' => true]);

        ContactGroup::create([
            'type' => 'customer',
            'name' => 'فئة العملاء الذهبية',
            'selling_price_group_id' => $group->id,
        ]);

        $response = $this->actingAs($this->admin)->delete("/products/selling-price-groups/{$group->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('selling_price_groups', ['id' => $group->id]);
    }

    public function test_unauthorized_user_cannot_store_update_or_delete_selling_price_group(): void
    {
        $group = SellingPriceGroup::create(['name' => 'مجموعة تجريبية', 'is_active' => true]);

        $this->actingAs($this->noPermUser)
            ->post('/products/selling-price-groups', ['name' => 'جديد'])
            ->assertStatus(403);

        $this->actingAs($this->noPermUser)
            ->put("/products/selling-price-groups/{$group->id}", ['name' => 'محدث'])
            ->assertStatus(403);

        $this->actingAs($this->noPermUser)
            ->post("/products/selling-price-groups/{$group->id}/toggle-active")
            ->assertStatus(403);

        $this->actingAs($this->noPermUser)
            ->delete("/products/selling-price-groups/{$group->id}")
            ->assertStatus(403);
    }

    public function test_role_name_alone_without_permission_cannot_bypass_rbac(): void
    {
        $group = SellingPriceGroup::create(['name' => 'مجموعة محمية', 'is_active' => true]);
        $adminRoleUser = User::factory()->create();
        $adminRoleUser->assignRole('admin');

        $this->actingAs($adminRoleUser)
            ->get('/products/selling-price-groups')
            ->assertStatus(403);

        $this->actingAs($adminRoleUser)
            ->post('/products/selling-price-groups', ['name' => 'تجاوز'])
            ->assertStatus(403);

        $this->actingAs($adminRoleUser)
            ->put("/products/selling-price-groups/{$group->id}", ['name' => 'تجاوز'])
            ->assertStatus(403);

        $this->actingAs($adminRoleUser)
            ->post("/products/selling-price-groups/{$group->id}/toggle-active")
            ->assertStatus(403);

        $this->actingAs($adminRoleUser)
            ->delete("/products/selling-price-groups/{$group->id}")
            ->assertStatus(403);
    }
}
