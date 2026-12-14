<?php

namespace Tests\Feature\PhaseB2;

use App\Models\Brand;
use App\Models\Branch;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductSerial;
use App\Models\ProductVariation;
use App\Models\SellingPriceGroup;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class ProductImportTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private User $admin;
    private User $noPermUser;
    private Branch $branch;
    private Warehouse $warehouse;
    private Unit $unit;
    private ProductCategory $category;
    private Brand $brand;
    private Tax $tax;
    private FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();
        $this->admin = $this->createAdminUser();
        $this->noPermUser = $this->createNoPermUser();

        $this->branch = Branch::factory()->create();
        $this->warehouse = Warehouse::factory()->create([
            'branch_id' => $this->branch->id,
            'name'      => 'المستودع التجريبي',
            'is_active' => true,
        ]);
        $this->unit = Unit::factory()->create(['name' => 'قطعة']);
        $this->category = ProductCategory::factory()->create(['name' => 'إلكترونيات']);
        $this->brand = Brand::factory()->create(['name' => 'سامسونج']);
        $this->tax = Tax::factory()->create(['name' => 'ضريبة القيمة المضافة 15%', 'rate' => 15]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 1. شاشة استيراد المنتجات (Import Products)
    // ──────────────────────────────────────────────────────────────────────────

    public function test_import_products_page_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.import.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products/Import')
            ->has('categories')
            ->has('brands')
            ->has('units')
            ->has('taxes')
            ->has('priceGroups')
        );
    }

    public function test_import_products_page_forbidden_for_unauthorized_user(): void
    {
        $response = $this->actingAs($this->noPermUser)->get(route('products.import.index'));
        $response->assertStatus(403);
    }

    public function test_download_product_template_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.import.template'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('products_import_template.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('اسم المنتج (name)*', $response->getContent());
    }

    public function test_download_serial_template_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.import.serial_template'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('serials_import_template.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('product_sku', $response->getContent());
    }

    public function test_import_products_creates_single_product_from_csv(): void
    {
        $csvContent = implode("\r\n", [
            'اسم المنتج (name)*,SKU (sku),الباركود (barcode),نوع المنتج (type),نوع تتبع المخزون (tracking_type),الصنف,الصنف الفرعي,العلامة التجارية,تنبيه الكمية,اسم الضريبة,نوع الضريبة,اسم الوحدة,سعر الشراء (cost_price),سعر البيع (selling_price),أدنى سعر بيع,هامش الربح,الوزن,egscode,item_no,كود المورد,وقت التحضير,الوصف,نوع الباركود',
            'تلفزيون 55 بوصة,TV-55-4K,6281001234567,single,serial,إلكترونيات,,سامسونج,5,ضريبة القيمة المضافة 15%,exclusive,قطعة,1200,1800,1600,50,15,EGS-TV-01,ITM-55,SUP-99,10,شاشة سمارت,C128',
        ]);

        $file = UploadedFile::fake()->createWithContent('products.csv', "\xEF\xBB\xBF" . $csvContent);

        $response = $this->actingAs($this->admin)->post(route('products.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name'          => 'تلفزيون 55 بوصة',
            'sku'           => 'TV-55-4K',
            'barcode'       => '6281001234567',
            'type'          => 'single',
            'tracking_type' => 'serial',
            'cost_price'    => 1200,
            'selling_price' => 1800,
            'weight'        => 15,
            'egscode'       => 'EGS-TV-01',
            'item_no'       => 'ITM-55',
        ]);
    }

    public function test_import_products_creates_variable_product_and_price_groups(): void
    {
        $priceGroup = SellingPriceGroup::factory()->create(['name' => 'سعر الجملة', 'is_active' => true]);

        $headers = [
            'name', 'sku', 'barcode', 'type', 'tracking_type', 'category', 'sub_category', 'brand',
            'reorder_level', 'tax_name', 'tax_type', 'unit_name', 'cost_price', 'selling_price',
            'min_price', 'margin', 'weight', 'egscode', 'item_no', 'supplier_code', 'prep_time',
            'description', 'barcode_type',
            'price_group_1', 'price_group_2', 'price_group_3',
            'var1_name', 'var1_sku', 'var1_cost', 'var1_selling', 'var1_barcode',
            'var2_name', 'var2_sku', 'var2_cost', 'var2_selling', 'var2_barcode',
        ];

        $row = [
            'قميص قطني فاخر', 'SHIRT-001', '628000001', 'variable', 'none', '', '', '',
            '10', '', 'exclusive', 'قطعة', '50', '90',
            '', '', '0.3', '', '', '', '',
            'قميص صيفي قطن 100%', 'C128',
            '80', '', '', // price group 1
            'أبيض - L', 'SHIRT-WHT-L', '50', '90', '628000002',
            'أزرق - XL', 'SHIRT-BLU-XL', '55', '95', '628000003',
        ];

        $csv = implode(',', $headers) . "\r\n" . implode(',', $row);
        $file = UploadedFile::fake()->createWithContent('variable_products.csv', $csv);

        $response = $this->actingAs($this->admin)->post(route('products.import.process'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $product = Product::where('sku', 'SHIRT-001')->first();
        $this->assertNotNull($product);
        $this->assertEquals('variable', $product->type);

        $this->assertDatabaseHas('product_variations', [
            'product_id' => $product->id,
            'name'       => 'أبيض - L',
            'sku'        => 'SHIRT-WHT-L',
        ]);
        $this->assertDatabaseHas('product_variations', [
            'product_id' => $product->id,
            'name'       => 'أزرق - XL',
            'sku'        => 'SHIRT-BLU-XL',
        ]);
    }

    public function test_import_serials_from_csv(): void
    {
        $product = Product::factory()->create([
            'name'          => 'iPhone 15 Pro',
            'sku'           => 'IPHONE-15-PRO',
            'tracking_type' => 'serial',
            'unit_id'       => $this->unit->id,
        ]);

        $csv = implode("\r\n", [
            'SKU (sku)*,رقم السيريال (serial_number)*,IMEI 1,IMEI 2,سعر التكلفة',
            'IPHONE-15-PRO,SN-IP15-001,358999000111222,358999000111223,3800',
            'IPHONE-15-PRO,SN-IP15-002,358999000111333,358999000111334,3800',
        ]);

        $file = UploadedFile::fake()->createWithContent('serials.csv', $csv);

        $response = $this->actingAs($this->admin)->post(route('products.import.serials'), [
            'serial_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('product_serials', [
            'product_id'    => $product->id,
            'serial_number' => 'SN-IP15-001',
            'imei1'         => '358999000111222',
            'status'        => 'in_stock',
        ]);
        $this->assertDatabaseHas('product_serials', [
            'product_id'    => $product->id,
            'serial_number' => 'SN-IP15-002',
            'imei1'         => '358999000111333',
            'status'        => 'in_stock',
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 2. شاشة تحديث أسعار المنتجات (Update Prices)
    // ──────────────────────────────────────────────────────────────────────────

    public function test_update_price_page_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.update_price.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products/UpdatePrice')
            ->has('priceGroups')
        );
    }

    public function test_update_price_page_forbidden_for_unauthorized_user(): void
    {
        $response = $this->actingAs($this->noPermUser)->get(route('products.update_price.index'));
        $response->assertStatus(403);
    }

    public function test_download_price_template_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.update_price.template'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('price_update_template.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('SKU (sku)*', $response->getContent());
    }

    public function test_export_prices_csv(): void
    {
        Product::factory()->create([
            'name'          => 'لابتوب ديل',
            'sku'           => 'DELL-XPS-13',
            'cost_price'    => 3500,
            'selling_price' => 4500,
            'unit_id'       => $this->unit->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('products.update_price.export'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('products_prices_', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('DELL-XPS-13', $response->getContent());
    }

    public function test_export_prices_csv_includes_price_group_prices(): void
    {
        $priceGroup = SellingPriceGroup::factory()->create(['name' => 'سعر الجملة', 'is_active' => true]);
        $product = Product::factory()->create([
            'name'          => 'شاشة سامسونج',
            'sku'           => 'SAM-MON-27',
            'cost_price'    => 700,
            'selling_price' => 950,
            'unit_id'       => $this->unit->id,
        ]);
        \App\Models\ProductPriceGroupPrice::create([
            'product_id'             => $product->id,
            'selling_price_group_id' => $priceGroup->id,
            'variation_id'           => null,
            'price'                  => 825.50,
        ]);

        $response = $this->actingAs($this->admin)->get(route('products.update_price.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('SAM-MON-27', $response->getContent());
        $this->assertStringContainsString('825.5', $response->getContent());
    }

    public function test_update_prices_from_csv(): void
    {
        $product = Product::factory()->create([
            'sku'           => 'PRD-UPD-01',
            'cost_price'    => 100,
            'selling_price' => 150,
            'unit_id'       => $this->unit->id,
        ]);

        $csv = implode("\r\n", [
            'SKU (sku)*,سعر الشراء الجديد (cost_price),سعر البيع الجديد (selling_price),أدنى سعر بيع (min_selling_price)',
            'PRD-UPD-01,130.00,195.00,180.00',
        ]);

        $file = UploadedFile::fake()->createWithContent('price_update.csv', $csv);

        $response = $this->actingAs($this->admin)->post(route('products.update_price.process'), [
            'price_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $product->refresh();
        $this->assertEquals(130.00, $product->cost_price);
        $this->assertEquals(195.00, $product->selling_price);
        $this->assertEquals(180.00, $product->min_selling_price);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 3. شاشة استيراد المخزون الافتتاحي (Import Opening Stock)
    // ──────────────────────────────────────────────────────────────────────────

    public function test_import_opening_stock_page_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.import_opening_stock.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Products/ImportOpeningStock')
            ->has('warehouses')
        );
    }

    public function test_import_opening_stock_page_forbidden_for_unauthorized_user(): void
    {
        $response = $this->actingAs($this->noPermUser)->get(route('products.import_opening_stock.index'));
        $response->assertStatus(403);
    }

    public function test_download_opening_stock_template_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.import_opening_stock.template'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('opening_stock_import_template.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('SKU المنتج (product_sku)*', $response->getContent());
    }

    public function test_import_opening_stock_from_csv_creates_voucher_and_lines(): void
    {
        $product = Product::factory()->create([
            'sku'        => 'STK-PRD-01',
            'cost_price' => 75.00,
            'unit_id'    => $this->unit->id,
        ]);

        $csv = implode("\r\n", [
            'SKU المنتج (product_sku)*,رقم التباين SKU (variation_sku),اسم المستودع (warehouse_name)*,الكمية (quantity)*,تكلفة الوحدة (unit_cost),ملاحظات (notes)',
            'STK-PRD-01,,المستودع التجريبي,80,75.00,رصيد افتتاحي أولي',
        ]);

        $file = UploadedFile::fake()->createWithContent('opening_stock.csv', $csv);

        $response = $this->actingAs($this->admin)->post(route('products.import_opening_stock.process'), [
            'warehouse_id'       => $this->warehouse->id,
            'date'               => now()->toDateString(),
            'opening_stock_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $openingStock = OpeningStock::where('branch_id', $this->branch->id)->latest()->first();
        $this->assertNotNull($openingStock);

        $this->assertDatabaseHas('opening_stock_lines', [
            'opening_stock_id' => $openingStock->id,
            'product_id'       => $product->id,
            'warehouse_id'     => $this->warehouse->id,
            'quantity'         => 80,
            'unit_cost'        => 75.00,
        ]);
    }
}
