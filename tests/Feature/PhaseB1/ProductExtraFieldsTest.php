<?php

namespace Tests\Feature\PhaseB1;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductRackLocation;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class ProductExtraFieldsTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private User $admin;
    private ProductCategory $category;
    private ProductCategory $subCategory;
    private Brand $brand;
    private Unit $unit;
    private Warehouse $warehouse1;
    private Warehouse $warehouse2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->admin = $this->createAdminUser();

        $this->category = ProductCategory::factory()->create(['name' => 'إلكترونيات']);
        $this->subCategory = ProductCategory::factory()->create([
            'name' => 'هواتف ذكية',
            'parent_id' => $this->category->id,
        ]);
        $this->brand = Brand::factory()->create(['name' => 'Apple']);
        $this->unit = Unit::factory()->create(['name' => 'قطعة']);

        $this->warehouse1 = Warehouse::factory()->create([
            'name' => 'المستودع الرئيسي',
            'code' => 'WH-MAIN',
            'is_active' => true,
        ]);
        $this->warehouse2 = Warehouse::factory()->create([
            'name' => 'مستودع الرياض',
            'code' => 'WH-RUH',
            'is_active' => true,
        ]);
    }

    public function test_create_product_page_renders_with_warehouses_and_barcode_types(): void
    {
        $response = $this->actingAs($this->admin)->get('/products/create');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Create')
            ->has('warehouses', 2)
            ->has('barcodeTypes')
            ->where('barcodeTypes.0.id', 'C128')
        );
    }

    public function test_store_product_saves_all_batch2_extra_fields_and_rack_locations(): void
    {
        $payload = [
            'type' => 'single',
            'name' => 'آيفون 16 برو ماكس',
            'sku' => 'IPH16PM-256',
            'barcode' => '628100000001',
            'barcode_type' => 'C128',
            'egscode' => 'EG-100200300',
            'item_no' => 'ITEM-00192',
            'supplier_product_code' => 'SUPP-APPLE-99',
            'category_id' => $this->category->id,
            'sub_category_id' => $this->subCategory->id,
            'brand_id' => $this->brand->id,
            'unit_id' => $this->unit->id,
            'tracking_type' => 'serial',
            'tax_type' => 'exclusive',
            'cost_price' => 3500.00,
            'selling_price' => 4500.00,
            'min_selling_price' => 4200.00,
            'reorder_level' => 10,
            'weight' => 0.2270,
            'preparation_time_in_minutes' => 15,
            'description' => 'أحدث إصدار من هواتف آبل',
            'is_active' => true,
            'rack_locations' => [
                [
                    'warehouse_id' => $this->warehouse1->id,
                    'rack_location' => 'رف A-12',
                ],
                [
                    'warehouse_id' => $this->warehouse2->id,
                    'rack_location' => 'ممر 4 - طابق 2',
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post('/products', $payload);

        $response->assertRedirect('/products');

        $product = Product::where('sku', 'IPH16PM-256')->first();
        $this->assertNotNull($product);
        $this->assertEquals('C128', $product->barcode_type);
        $this->assertEquals('EG-100200300', $product->egscode);
        $this->assertEquals('ITEM-00192', $product->item_no);
        $this->assertEquals('SUPP-APPLE-99', $product->supplier_product_code);
        $this->assertEquals($this->subCategory->id, $product->sub_category_id);
        $this->assertEquals('exclusive', $product->tax_type);
        $this->assertEquals('0.2270', (string) $product->weight);
        $this->assertEquals(15, $product->preparation_time_in_minutes);

        // Verify rack locations
        $this->assertCount(2, $product->rackLocations);
        $this->assertDatabaseHas('product_rack_locations', [
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse1->id,
            'rack_location' => 'رف A-12',
        ]);
        $this->assertDatabaseHas('product_rack_locations', [
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse2->id,
            'rack_location' => 'ممر 4 - طابق 2',
        ]);
    }

    public function test_store_product_handles_brochure_upload(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('catalog.pdf', 500, 'application/pdf');

        $payload = [
            'type' => 'single',
            'name' => 'طابعة ليزر صناعية',
            'sku' => 'PRNT-IND-500',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'cost_price' => 2000.00,
            'selling_price' => 3000.00,
            'tracking_type' => 'none',
            'brochure' => $file,
        ];

        $response = $this->actingAs($this->admin)->post('/products', $payload);

        $response->assertRedirect('/products');

        $product = Product::where('sku', 'PRNT-IND-500')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->brochure);
        $this->assertStringStartsWith('/storage/products/brochures/', $product->brochure);
        $rawPath = str_replace('/storage/', '', $product->brochure);
        Storage::disk('public')->assertExists($rawPath);
    }

    public function test_edit_product_page_renders_with_rack_locations_and_extra_fields(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'sub_category_id' => $this->subCategory->id,
            'barcode_type' => 'EAN13',
            'egscode' => 'EG-9988',
            'tax_type' => 'inclusive',
            'weight' => 1.5,
            'preparation_time_in_minutes' => 30,
        ]);

        ProductRackLocation::create([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse1->id,
            'rack_location' => 'R-101',
        ]);

        $response = $this->actingAs($this->admin)->get("/products/{$product->id}/edit");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Products/Edit')
            ->where('product.barcode_type', 'EAN13')
            ->where('product.egscode', 'EG-9988')
            ->where('product.tax_type', 'inclusive')
            ->where('product.sub_category_id', $this->subCategory->id)
            ->has('product.rack_locations', 1)
            ->has('warehouses', 2)
            ->has('barcodeTypes')
        );
    }

    public function test_update_product_updates_extra_fields_and_syncs_rack_locations(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'barcode_type' => 'C128',
            'tax_type' => 'exclusive',
        ]);

        ProductRackLocation::create([
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse1->id,
            'rack_location' => 'قديم 1',
        ]);

        $updatePayload = [
            'type' => 'single',
            'name' => 'اسم منتج محدث',
            'sku' => $product->sku,
            'barcode_type' => 'UPCA',
            'egscode' => 'EG-NEW-CODE',
            'item_no' => 'ITM-999',
            'supplier_product_code' => 'SUPP-NEW',
            'category_id' => $this->category->id,
            'sub_category_id' => $this->subCategory->id,
            'unit_id' => $product->unit_id ?? $this->unit->id,
            'tracking_type' => 'none',
            'cost_price' => 500,
            'selling_price' => 750,
            'tax_type' => 'inclusive',
            'weight' => 2.75,
            'preparation_time_in_minutes' => 45,
            'rack_locations' => [
                [
                    'warehouse_id' => $this->warehouse1->id,
                    'rack_location' => 'جديد A',
                ],
                [
                    'warehouse_id' => $this->warehouse2->id,
                    'rack_location' => 'جديد B',
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->put("/products/{$product->id}", $updatePayload);

        $response->assertRedirect('/products');

        $product->refresh();
        $this->assertEquals('UPCA', $product->barcode_type);
        $this->assertEquals('EG-NEW-CODE', $product->egscode);
        $this->assertEquals('ITM-999', $product->item_no);
        $this->assertEquals('SUPP-NEW', $product->supplier_product_code);
        $this->assertEquals('inclusive', $product->tax_type);
        $this->assertEquals($this->subCategory->id, $product->sub_category_id);
        $this->assertEquals('2.7500', (string) $product->weight);
        $this->assertEquals(45, $product->preparation_time_in_minutes);

        // Old rack location was replaced
        $this->assertDatabaseMissing('product_rack_locations', [
            'product_id' => $product->id,
            'rack_location' => 'قديم 1',
        ]);

        $this->assertCount(2, $product->rackLocations);
        $this->assertDatabaseHas('product_rack_locations', [
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse1->id,
            'rack_location' => 'جديد A',
        ]);
        $this->assertDatabaseHas('product_rack_locations', [
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse2->id,
            'rack_location' => 'جديد B',
        ]);
    }

    public function test_update_product_can_replace_brochure_file(): void
    {
        Storage::fake('public');

        $initialFile = UploadedFile::fake()->create('old_doc.pdf', 100, 'application/pdf');
        $initialPath = $initialFile->store('products/brochures', 'public');

        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'brochure' => '/storage/' . $initialPath,
        ]);

        Storage::disk('public')->assertExists($initialPath);

        $newFile = UploadedFile::fake()->create('new_catalog.pdf', 300, 'application/pdf');

        $payload = [
            'type' => 'single',
            'name' => $product->name,
            'sku' => $product->sku,
            'category_id' => $this->category->id,
            'unit_id' => $product->unit_id ?? $this->unit->id,
            'tracking_type' => 'none',
            'cost_price' => 100,
            'selling_price' => 150,
            'brochure' => $newFile,
        ];

        $response = $this->actingAs($this->admin)->put("/products/{$product->id}", $payload);

        $response->assertRedirect('/products');

        $product->refresh();
        $this->assertNotNull($product->brochure);
        $this->assertNotEquals('/storage/' . $initialPath, $product->brochure);

        // Old brochure deleted from disk
        Storage::disk('public')->assertMissing($initialPath);

        // New brochure exists on disk
        $newRawPath = str_replace('/storage/', '', $product->brochure);
        Storage::disk('public')->assertExists($newRawPath);
    }
}

