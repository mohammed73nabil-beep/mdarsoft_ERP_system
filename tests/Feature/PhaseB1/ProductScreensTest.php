<?php

namespace Tests\Feature\PhaseB1;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductSerial;
use App\Models\ProductVariation;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

/**
 * شاشات المنتجات (Inertia + RBAC)
 * يختبر:
 *   1. إرجاع 200 لمن يملك الصلاحية، و403 لمن لا يملكها
 *   2. منع تغيير tracking_type بعد وجود سيريالات
 *   3. CRUD الجداول المساعدة (categories, brands, units, warranties)
 *   4. تفعيل/تعطيل المنتج
 *   5. Quick-Query API
 */
class ProductScreensTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private User $admin;
    private User $noPermUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->admin      = $this->createAdminUser();
        $this->noPermUser = $this->createNoPermUser();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. قائمة المنتجات
    // ─────────────────────────────────────────────────────────────────────────

    public function test_products_index_returns_200_for_admin(): void
    {
        $response = $this->actingAs($this->admin)->get('/products');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Products/Index'));
    }

    public function test_products_index_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)->get('/products')->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. صفحة إنشاء المنتج
    // ─────────────────────────────────────────────────────────────────────────

    public function test_products_create_page_returns_200_for_admin(): void
    {
        $response = $this->actingAs($this->admin)->get('/products/create');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Products/Create'));
    }

    public function test_products_create_page_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)->get('/products/create')->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. حفظ منتج جديد
    // ─────────────────────────────────────────────────────────────────────────

    public function test_store_product_creates_record(): void
    {
        $unit = Unit::factory()->create();

        $this->actingAs($this->admin)->post('/products', [
            'name'           => 'جهاز اختبار',
            'sku'            => 'TEST-001',
            'type'           => 'single',
            'tracking_type'  => 'none',
            'unit_id'        => $unit->id,
            'cost_price'     => 100,
            'selling_price'  => 150,
            'alert_quantity' => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['sku' => 'TEST-001']);
    }

    public function test_store_product_rejects_duplicate_sku(): void
    {
        $unit = Unit::factory()->create();
        Product::factory()->create(['sku' => 'DUP-SKU', 'unit_id' => $unit->id]);

        $this->actingAs($this->admin)->post('/products', [
            'name'          => 'منتج آخر',
            'sku'           => 'DUP-SKU',
            'type'          => 'single',
            'tracking_type' => 'none',
            'unit_id'       => $unit->id,
            'cost_price'    => 50,
            'selling_price' => 80,
        ])->assertSessionHasErrors('sku');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. صفحة تعديل المنتج وعرضه
    // ─────────────────────────────────────────────────────────────────────────

    public function test_edit_product_page_returns_200(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->get("/products/{$product->id}/edit")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Products/Edit'));
    }

    public function test_edit_product_returns_403_without_permission(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->noPermUser)->get("/products/{$product->id}/edit")->assertStatus(403);
    }

    public function test_show_product_page_returns_200(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->get("/products/{$product->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Products/Show'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. حماية تغيير tracking_type بعد وجود سيريالات
    // ─────────────────────────────────────────────────────────────────────────

    public function test_update_tracking_type_blocked_after_serials_exist(): void
    {
        $unit    = Unit::factory()->create();
        $product = Product::factory()->create([
            'tracking_type' => 'serial',
            'unit_id'       => $unit->id,
        ]);

        // سيريال مسجّل = حركة موجودة
        ProductSerial::factory()->create([
            'product_id' => $product->id,
            'status'     => 'in_stock',
        ]);

        $this->actingAs($this->admin)->put("/products/{$product->id}", [
            'name'          => $product->name,
            'sku'           => $product->sku,
            'type'          => $product->type,
            'tracking_type' => 'none',   // محاولة تغيير محظورة
            'unit_id'       => $unit->id,
            'cost_price'    => $product->cost_price,
            'selling_price' => $product->selling_price,
        ])->assertSessionHasErrors('tracking_type');

        $this->assertDatabaseHas('products', [
            'id'            => $product->id,
            'tracking_type' => 'serial',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. تفعيل / تعطيل المنتج
    // ─────────────────────────────────────────────────────────────────────────

    public function test_toggle_active_flips_product_status(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)
            ->post("/products/{$product->id}/toggle-active")
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);

        $this->actingAs($this->admin)
            ->post("/products/{$product->id}/toggle-active")
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true]);
    }

    public function test_toggle_active_returns_403_without_permission(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->noPermUser)
            ->post("/products/{$product->id}/toggle-active")
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. شاشة السيريالات
    // ─────────────────────────────────────────────────────────────────────────

    public function test_serials_index_returns_200(): void
    {
        $this->actingAs($this->admin)->get('/products/serials')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Products/Serials'));
    }

    public function test_serials_index_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)->get('/products/serials')->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. جداول مساعدة – Categories
    // ─────────────────────────────────────────────────────────────────────────

    public function test_categories_index_returns_200(): void
    {
        $this->actingAs($this->admin)->get('/products/categories')->assertStatus(200);
    }

    public function test_categories_index_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)->get('/products/categories')->assertStatus(403);
    }

    public function test_store_category_creates_record(): void
    {
        $this->actingAs($this->admin)
            ->post('/products/categories', ['name' => 'إلكترونيات', 'is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('product_categories', ['name' => 'إلكترونيات']);
    }

    public function test_store_category_fails_without_name(): void
    {
        $this->actingAs($this->admin)
            ->post('/products/categories', [])
            ->assertSessionHasErrors('name');
    }

    public function test_update_category(): void
    {
        $cat = ProductCategory::factory()->create(['name' => 'قديم']);

        $this->actingAs($this->admin)
            ->put("/products/categories/{$cat->id}", ['name' => 'جديد', 'is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('product_categories', ['id' => $cat->id, 'name' => 'جديد']);
    }

    public function test_delete_category_without_products(): void
    {
        $cat = ProductCategory::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/products/categories/{$cat->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('product_categories', ['id' => $cat->id]);
    }

    public function test_delete_category_with_products_fails(): void
    {
        $cat  = ProductCategory::factory()->create();
        $unit = Unit::factory()->create();
        Product::factory()->create(['category_id' => $cat->id, 'unit_id' => $unit->id]);

        $this->actingAs($this->admin)
            ->delete("/products/categories/{$cat->id}")
            ->assertStatus(422);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 9. جداول مساعدة – Brands
    // ─────────────────────────────────────────────────────────────────────────

    public function test_brands_index_returns_200(): void
    {
        $this->actingAs($this->admin)->get('/products/brands')->assertStatus(200);
    }

    public function test_store_brand_creates_record(): void
    {
        $this->actingAs($this->admin)
            ->post('/products/brands', ['name' => 'Apple', 'is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', ['name' => 'Apple']);
    }

    public function test_delete_brand_with_products_fails(): void
    {
        $brand = Brand::factory()->create();
        $unit  = Unit::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id, 'unit_id' => $unit->id]);

        $this->actingAs($this->admin)
            ->delete("/products/brands/{$brand->id}")
            ->assertStatus(422);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 10. جداول مساعدة – Units
    // ─────────────────────────────────────────────────────────────────────────

    public function test_units_index_returns_200(): void
    {
        $this->actingAs($this->admin)->get('/products/units')->assertStatus(200);
    }

    public function test_store_unit_creates_record(): void
    {
        $this->actingAs($this->admin)
            ->post('/products/units', ['name' => 'قطعة', 'allow_decimal' => false, 'is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('units', ['name' => 'قطعة']);
    }

    public function test_store_unit_with_conversion(): void
    {
        $base = Unit::factory()->create(['name' => 'قطعة']);

        $this->actingAs($this->admin)->post('/products/units', [
            'name'            => 'كرتون',
            'base_unit_id'    => $base->id,
            'operator'        => '*',
            'operation_value' => 12,
            'is_active'       => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('units', [
            'name'            => 'كرتون',
            'base_unit_id'    => $base->id,
            'operation_value' => 12,
        ]);
    }

    public function test_delete_unit_with_products_fails(): void
    {
        $unit = Unit::factory()->create();
        Product::factory()->create(['unit_id' => $unit->id]);

        $this->actingAs($this->admin)
            ->delete("/products/units/{$unit->id}")
            ->assertStatus(422);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 11. جداول مساعدة – Warranties
    // ─────────────────────────────────────────────────────────────────────────

    public function test_warranties_index_returns_200(): void
    {
        $this->actingAs($this->admin)->get('/products/warranties')->assertStatus(200);
    }

    public function test_store_warranty_creates_record(): void
    {
        $this->actingAs($this->admin)
            ->post('/products/warranties', ['name' => 'ضمان سنة', 'duration_months' => 12])
            ->assertRedirect();

        $this->assertDatabaseHas('warranties', ['name' => 'ضمان سنة', 'duration_months' => 12]);
    }

    public function test_delete_warranty_with_products_fails(): void
    {
        $warranty = Warranty::factory()->create();
        $unit     = Unit::factory()->create();
        Product::factory()->create(['warranty_id' => $warranty->id, 'unit_id' => $unit->id]);

        $this->actingAs($this->admin)
            ->delete("/products/warranties/{$warranty->id}")
            ->assertStatus(422);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 12. Quick-Query API
    // ─────────────────────────────────────────────────────────────────────────

    public function test_quick_query_returns_json(): void
    {
        Product::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->getJson('/products/quick-query')
            ->assertStatus(200)
            ->assertJsonStructure([['id', 'name', 'sku']]);
    }

    public function test_quick_query_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)
            ->getJson('/products/quick-query')
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 13. تكرار المنتج (Duplicate Product)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_duplicate_product_clones_product_and_variations(): void
    {
        $unit = Unit::factory()->create();
        $product = Product::factory()->create([
            'name' => 'سامسونج S24 الترا',
            'sku' => 'S24-ULTRA',
            'barcode' => '8806091234567',
            'item_no' => 'ITM-9901',
            'supplier_product_code' => 'SUP-771',
            'unit_id' => $unit->id,
            'type' => 'variable',
            'cost_price' => 3200,
            'selling_price' => 4500,
        ]);

        ProductVariation::create([
            'product_id' => $product->id,
            'name' => 'لون أسود - 256GB',
            'sku' => 'S24-BLK-256',
            'cost_price' => 3200,
            'selling_price' => 4500,
        ]);

        $response = $this->actingAs($this->admin)->post("/products/{$product->id}/duplicate");
        $response->assertRedirect('/products');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'سامسونج S24 الترا (نسخة)',
            'unit_id' => $unit->id,
            'cost_price' => 3200,
            'selling_price' => 4500,
            'type' => 'variable',
        ]);

        $duplicate = Product::where('name', 'سامسونج S24 الترا (نسخة)')->first();
        $this->assertNotNull($duplicate);
        $this->assertStringStartsWith('S24-ULTRA-COPY-', $duplicate->sku);
        $this->assertCount(1, $duplicate->variations);
        $this->assertEquals('لون أسود - 256GB', $duplicate->variations->first()->name);
    }

    public function test_duplicate_product_rejects_unauthorized_user(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->noPermUser)
            ->post("/products/{$product->id}/duplicate")
            ->assertStatus(403);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 14. بيانات تقرير المخزون والفرز في شاشة المنتجات
    // ─────────────────────────────────────────────────────────────────────────

    public function test_products_index_passes_stock_balances_and_metrics_to_inertia(): void
    {
        $response = $this->actingAs($this->admin)->get('/products');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Index')
            ->has('products')
            ->has('stockBalances')
            ->has('stockReportMetrics')
            ->has('userBranch')
        );
    }

    public function test_products_index_supports_sorting_by_type_and_item_no(): void
    {
        $this->actingAs($this->admin)
            ->get('/products?sort_by=type&sort_direction=asc')
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->get('/products?sort_by=item_no&sort_direction=desc')
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->get('/products?sort_by=supplier_product_code&sort_direction=asc')
            ->assertStatus(200);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 15. طباعة الملصقات والباركود (Print Labels)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_print_labels_screen_returns_200_for_admin(): void
    {
        $response = $this->actingAs($this->admin)->get('/products/print-labels');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/PrintLabels')
            ->has('catalog')
            ->has('sellingPriceGroups')
            ->has('businessName')
        );
    }

    public function test_print_labels_screen_returns_403_without_permission(): void
    {
        $this->actingAs($this->noPermUser)
            ->get('/products/print-labels')
            ->assertStatus(403);
    }

    public function test_print_labels_screen_preloads_product_by_id(): void
    {
        $product = Product::factory()->create([
            'name' => 'شاومي ريدمي نوت 13',
            'sku' => 'NOTE13-PRO',
            'barcode' => '6941812700000',
        ]);

        $response = $this->actingAs($this->admin)->get("/products/print-labels?product_id={$product->id}");
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/PrintLabels')
            ->where('initialProduct.id', $product->id)
            ->where('initialProduct.name', 'شاومي ريدمي نوت 13')
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 16. اختبارات سلامة البيانات وعزل الفروع (تدقيق المنتجات)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_destroy_product_blocked_when_linked_to_serials(): void
    {
        $branch = \App\Models\Branch::factory()->create();
        $warehouse = \App\Models\Warehouse::factory()->create(['branch_id' => $branch->id]);
        $product = Product::factory()->create(['tracking_type' => 'serial']);

        ProductSerial::create([
            'product_id'    => $product->id,
            'warehouse_id'  => $warehouse->id,
            'serial_number' => 'SN-LOCK-001',
            'status'        => 'in_stock',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson("/products/{$product->id}")
            ->assertStatus(422);

        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_update_variable_product_rejects_duplicate_variation_sku(): void
    {
        $unit = Unit::factory()->create();
        $otherProduct = Product::factory()->create(['unit_id' => $unit->id, 'type' => 'variable']);
        ProductVariation::create([
            'product_id'    => $otherProduct->id,
            'name'          => 'تباين آخر',
            'sku'           => 'TAKEN-VAR-SKU',
            'cost_price'    => 10,
            'selling_price' => 20,
        ]);

        $product = Product::factory()->create(['unit_id' => $unit->id, 'type' => 'variable']);
        $var = ProductVariation::create([
            'product_id'    => $product->id,
            'name'          => 'تباين 1',
            'sku'           => 'OWN-VAR-SKU',
            'cost_price'    => 10,
            'selling_price' => 20,
        ]);

        $this->actingAs($this->admin)
            ->put("/products/{$product->id}", [
                'name'          => $product->name,
                'sku'           => $product->sku,
                'type'          => 'variable',
                'tracking_type' => 'none',
                'unit_id'       => $unit->id,
                'cost_price'    => 10,
                'selling_price' => 20,
                'variations'    => [
                    [
                        'id'            => $var->id,
                        'name'          => 'تباين 1',
                        'sku'           => 'TAKEN-VAR-SKU',
                        'cost_price'    => 10,
                        'selling_price' => 20,
                    ],
                ],
            ])
            ->assertSessionHasErrors('variations.0.sku');
    }

    public function test_update_variable_product_blocks_deleting_linked_variation(): void
    {
        $unit = Unit::factory()->create();
        $branch = \App\Models\Branch::factory()->create();
        $warehouse = \App\Models\Warehouse::factory()->create(['branch_id' => $branch->id]);

        $product = Product::factory()->create(['unit_id' => $unit->id, 'type' => 'variable']);
        $var1 = ProductVariation::create([
            'product_id'    => $product->id,
            'name'          => 'أسود',
            'sku'           => 'VAR-BLK-1',
            'cost_price'    => 10,
            'selling_price' => 20,
        ]);
        $var2 = ProductVariation::create([
            'product_id'    => $product->id,
            'name'          => 'أبيض',
            'sku'           => 'VAR-WHT-2',
            'cost_price'    => 10,
            'selling_price' => 20,
        ]);

        $fy = \App\Models\FiscalYear::factory()->create(['status' => 'open']);

        \App\Models\StockMovement::create([
            'fiscal_year_id' => $fy->id,
            'product_id'     => $product->id,
            'variation_id'   => $var2->id,
            'warehouse_id'   => $warehouse->id,
            'movement_type'  => 'opening_stock',
            'direction'      => 'in',
            'quantity'       => 5,
            'unit_cost'      => 10,
            'total_cost'     => 50,
            'reference_type' => 'opening_stock',
            'reference_id'   => 1,
            'created_by'     => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->putJson("/products/{$product->id}", [
                'name'          => $product->name,
                'sku'           => $product->sku,
                'type'          => 'variable',
                'tracking_type' => 'none',
                'unit_id'       => $unit->id,
                'cost_price'    => 10,
                'selling_price' => 20,
                'variations'    => [
                    [
                        'id'            => $var1->id,
                        'name'          => 'أسود',
                        'sku'           => 'VAR-BLK-1',
                        'cost_price'    => 10,
                        'selling_price' => 20,
                    ],
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('product_variations', ['id' => $var2->id]);
    }

    public function test_update_product_preserves_accounting_accounts_when_omitted(): void
    {
        $unit = Unit::factory()->create();
        $account = \App\Models\Account::create([
            'code'      => '410099',
            'name'      => 'حساب مبيعات اختبار',
            'type'      => 'revenue',
            'nature'    => 'credit',
            'is_active' => true,
            'is_header' => false,
        ]);

        $product = Product::factory()->create([
            'unit_id'           => $unit->id,
            'income_account_id' => $account->id,
        ]);

        $this->actingAs($this->admin)
            ->put("/products/{$product->id}", [
                'name'          => 'اسم محدث',
                'sku'           => $product->sku,
                'type'          => 'single',
                'tracking_type' => 'none',
                'unit_id'       => $unit->id,
                'cost_price'    => 50,
                'selling_price' => 90,
            ])
            ->assertRedirect();

        $this->assertEquals($account->id, $product->fresh()->income_account_id);
    }

    public function test_show_product_isolates_stock_balances_by_branch(): void
    {
        $branch1 = \App\Models\Branch::factory()->create(['name' => 'فرع الرياض']);
        $branch2 = \App\Models\Branch::factory()->create(['name' => 'فرع جدة']);
        $wh1 = \App\Models\Warehouse::factory()->create(['branch_id' => $branch1->id, 'name' => 'مخزن الرياض']);
        $wh2 = \App\Models\Warehouse::factory()->create(['branch_id' => $branch2->id, 'name' => 'مخزن جدة']);

        $product = Product::factory()->create();
        \App\Models\StockBalance::create([
            'product_id'   => $product->id,
            'warehouse_id' => $wh1->id,
            'quantity'     => 10,
        ]);
        \App\Models\StockBalance::create([
            'product_id'   => $product->id,
            'warehouse_id' => $wh2->id,
            'quantity'     => 25,
        ]);

        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'products.view', 'guard_name' => 'web']);
        $branchUser = User::factory()->create(['branch_id' => $branch1->id]);
        $branchUser->givePermissionTo($perm);

        $response = $this->actingAs($branchUser)->get("/products/{$product->id}");
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Show')
            ->has('product.stock_balances', 1)
            ->where('product.stock_balances.0.warehouse_id', $wh1->id)
        );
    }

    public function test_quick_query_isolates_serials_by_branch(): void
    {
        $branch1 = \App\Models\Branch::factory()->create();
        $branch2 = \App\Models\Branch::factory()->create();
        $wh2 = \App\Models\Warehouse::factory()->create(['branch_id' => $branch2->id]);

        $product = Product::factory()->create(['tracking_type' => 'serial']);
        ProductSerial::create([
            'product_id'    => $product->id,
            'warehouse_id'  => $wh2->id,
            'serial_number' => 'SN-BRANCH2-ONLY',
            'status'        => 'in_stock',
        ]);

        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'products.view', 'guard_name' => 'web']);
        $branchUser = User::factory()->create(['branch_id' => $branch1->id]);
        $branchUser->givePermissionTo($perm);

        $this->actingAs($branchUser)
            ->getJson('/products/quick-query?query=SN-BRANCH2-ONLY')
            ->assertStatus(200)
            ->assertJson(['found' => false]);
    }

    public function test_store_product_rejects_min_selling_price_greater_than_selling_price(): void
    {
        $unit = Unit::factory()->create();

        $this->actingAs($this->admin)
            ->post('/products', [
                'name'              => 'منتج حد أدنى',
                'sku'               => 'MIN-PRICE-ERR-1',
                'type'              => 'single',
                'tracking_type'     => 'none',
                'unit_id'           => $unit->id,
                'cost_price'        => 50,
                'selling_price'     => 100,
                'min_selling_price' => 120,
            ])
            ->assertSessionHasErrors('min_selling_price');

        $this->assertDatabaseMissing('products', ['sku' => 'MIN-PRICE-ERR-1']);
    }

    public function test_update_product_rejects_min_selling_price_greater_than_selling_price(): void
    {
        $unit = Unit::factory()->create();
        $product = Product::factory()->create([
            'unit_id'           => $unit->id,
            'cost_price'        => 50,
            'selling_price'     => 100,
            'min_selling_price' => 80,
        ]);

        $this->actingAs($this->admin)
            ->put("/products/{$product->id}", [
                'name'              => $product->name,
                'sku'               => $product->sku,
                'type'              => 'single',
                'tracking_type'     => 'none',
                'unit_id'           => $unit->id,
                'cost_price'        => 50,
                'selling_price'     => 100,
                'min_selling_price' => 150,
            ])
            ->assertSessionHasErrors('min_selling_price');

        $this->assertEquals(80.0, (float) $product->fresh()->min_selling_price);
    }
}
