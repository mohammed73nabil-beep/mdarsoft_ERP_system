<?php

namespace Tests\Feature\PhaseB1;

use App\Models\ProductVariation;
use App\Models\VariationTemplate;
use App\Models\VariationTemplateValue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class VariationTemplateTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private User $admin;
    private User $noPermUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->admin       = $this->createAdminUser();
        $this->noPermUser  = $this->createNoPermUser();
    }

    /* ──────────────────────────────────────
     * INDEX
     * ────────────────────────────────────── */

    public function test_variations_index_returns_200_for_admin(): void
    {
        VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->admin)->get('/products/variations');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Variations')
            ->has('templates.data', 1)
            ->where('templates.data.0.name', 'اللون')
        );
    }

    public function test_variations_index_returns_403_for_unauthorized_user(): void
    {
        $response = $this->actingAs($this->noPermUser)->get('/products/variations');

        $response->assertStatus(403);
    }

    public function test_variations_index_search_filters_by_name(): void
    {
        VariationTemplate::create(['name' => 'اللون']);
        VariationTemplate::create(['name' => 'المقاس']);
        VariationTemplate::create(['name' => 'الوزن']);

        $response = $this->actingAs($this->admin)->get('/products/variations?search=مقاس');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('templates.data', 1)
            ->where('templates.data.0.name', 'المقاس')
        );
    }

    public function test_variations_index_pagination_works(): void
    {
        VariationTemplate::factory()->count(30)->create();

        $response = $this->actingAs($this->admin)->get('/products/variations?per_page=10');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->has('templates.data', 10)
            ->where('templates.per_page', 10)
        );
    }

    /* ──────────────────────────────────────
     * STORE
     * ────────────────────────────────────── */

    public function test_store_creates_template_with_values(): void
    {
        $response = $this->actingAs($this->admin)->post('/products/variations', [
            'name'   => 'اللون',
            'values' => ['أحمر', 'أخضر', 'أزرق'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('variation_templates', ['name' => 'اللون']);
        $this->assertDatabaseHas('variation_template_values', ['value' => 'أحمر']);
        $this->assertDatabaseHas('variation_template_values', ['value' => 'أخضر']);
        $this->assertDatabaseHas('variation_template_values', ['value' => 'أزرق']);
        $this->assertEquals(3, VariationTemplateValue::count());
    }

    public function test_store_creates_template_without_values(): void
    {
        $response = $this->actingAs($this->admin)->post('/products/variations', [
            'name' => 'مادة الخامة',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('variation_templates', ['name' => 'مادة الخامة']);
        $this->assertEquals(0, VariationTemplateValue::count());
    }

    public function test_store_requires_name(): void
    {
        $response = $this->actingAs($this->admin)->post('/products/variations', [
            'name'   => '',
            'values' => ['قيمة'],
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_rejects_duplicate_name(): void
    {
        VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->admin)->post('/products/variations', [
            'name' => 'اللون',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_returns_403_for_unauthorized(): void
    {
        $response = $this->actingAs($this->noPermUser)->post('/products/variations', [
            'name' => 'اختبار',
        ]);

        $response->assertStatus(403);
    }

    /* ──────────────────────────────────────
     * UPDATE
     * ────────────────────────────────────── */

    public function test_update_modifies_template_name_and_values(): void
    {
        $tpl = VariationTemplate::create(['name' => 'قديم']);
        $tpl->values()->create(['value' => 'قيمة قديمة']);

        $response = $this->actingAs($this->admin)->put("/products/variations/{$tpl->id}", [
            'name'   => 'جديد',
            'values' => ['قيمة جديدة 1', 'قيمة جديدة 2'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('variation_templates', ['id' => $tpl->id, 'name' => 'جديد']);
        $this->assertDatabaseMissing('variation_template_values', ['value' => 'قيمة قديمة']);
        $this->assertDatabaseHas('variation_template_values', ['value' => 'قيمة جديدة 1']);
        $this->assertDatabaseHas('variation_template_values', ['value' => 'قيمة جديدة 2']);
    }

    public function test_update_rejects_duplicate_name_for_other_template(): void
    {
        $tpl1 = VariationTemplate::create(['name' => 'اللون']);
        $tpl2 = VariationTemplate::create(['name' => 'المقاس']);

        $response = $this->actingAs($this->admin)->put("/products/variations/{$tpl2->id}", [
            'name' => 'اللون',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_update_allows_same_name_for_same_template(): void
    {
        $tpl = VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->admin)->put("/products/variations/{$tpl->id}", [
            'name'   => 'اللون',
            'values' => ['أحمر'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('variation_templates', ['id' => $tpl->id, 'name' => 'اللون']);
    }

    public function test_update_returns_403_for_unauthorized(): void
    {
        $tpl = VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->noPermUser)->put("/products/variations/{$tpl->id}", [
            'name' => 'اللون جديد',
        ]);

        $response->assertStatus(403);
    }

    /* ──────────────────────────────────────
     * DESTROY
     * ────────────────────────────────────── */

    public function test_destroy_deletes_unused_template(): void
    {
        $tpl = VariationTemplate::create(['name' => 'اللون']);
        $tpl->values()->create(['value' => 'أحمر']);

        $response = $this->actingAs($this->admin)->delete("/products/variations/{$tpl->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('variation_templates', ['id' => $tpl->id]);
        $this->assertDatabaseMissing('variation_template_values', ['variation_template_id' => $tpl->id]);
    }

    public function test_destroy_returns_403_for_unauthorized(): void
    {
        $tpl = VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->noPermUser)->delete("/products/variations/{$tpl->id}");

        $response->assertStatus(403);
    }

    public function test_destroy_returns_422_when_template_used_in_products(): void
    {
        // نُنشئ قالباً وتباين منتج يستخدم اسم قيمته
        $tpl = VariationTemplate::create(['name' => 'اللون']);
        $tpl->values()->create(['value' => 'أحمر']);

        // نحاكي ProductVariation بنفس اسم القيمة (نُعطّل FK مؤقتاً)
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        \DB::table('product_variations')->insert([
            'name'           => 'أحمر',
            'sku'            => 'TEST-SKU-001',
            'product_id'     => 999,
            'cost_price'     => 0,
            'selling_price'  => 0,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $response = $this->actingAs($this->admin)->delete("/products/variations/{$tpl->id}");

        $response->assertRedirect();                                  // redirect back
        $response->assertSessionHas('error');                        // مع رسالة خطأ
        $this->assertDatabaseHas('variation_templates', ['id' => $tpl->id]);  // لم يُحذف
    }

    /* ──────────────────────────────────────
     * JSON responses
     * ────────────────────────────────────── */

    public function test_index_returns_json_when_requested(): void
    {
        VariationTemplate::create(['name' => 'اللون']);

        $response = $this->actingAs($this->admin)
            ->getJson('/products/variations');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);
    }

    public function test_store_returns_json_201_when_json_request(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/products/variations', [
                'name'   => 'المقاس',
                'values' => ['صغير', 'وسط', 'كبير'],
            ]);

        $response->assertStatus(201);
        $response->assertJsonFragment(['message' => 'تم إضافة قالب التباين بنجاح.']);
    }

    public function test_destroy_returns_json_422_when_template_used_in_products_via_json(): void
    {
        $tpl = VariationTemplate::create(['name' => 'اللون']);
        $tpl->values()->create(['value' => 'أحمر']);

        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        \DB::table('product_variations')->insert([
            'name'           => 'أحمر',
            'sku'            => 'TEST-SKU-002',
            'product_id'     => 998,
            'cost_price'     => 0,
            'selling_price'  => 0,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
        \DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $response = $this->actingAs($this->admin)
            ->deleteJson("/products/variations/{$tpl->id}");

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'لا يمكن حذف قالب تباين مستخدم في منتجات.']);
    }
}
