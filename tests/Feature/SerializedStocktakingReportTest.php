<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ProductVariation;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OpeningStockService;
use App\Services\StockReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SerializedStocktakingReportTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private Branch $branchA;
    private Branch $branchB;
    private Warehouse $warehouseA;
    private Warehouse $warehouseB;
    private FiscalYear $fiscalYear;
    private Tax $vat15;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'inventory.view',
            'inventory.view_cost',
            'inventory.stocktaking_sale.view',
            'inventory.stocktaking_cost.view',
            'products.add_opening_stock.view',
            'branches.view_all',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->business = Business::create(['name' => 'مؤسسة الاختبار', 'is_active' => true]);
        $this->branchA = Branch::create(['business_id' => $this->business->id, 'name' => 'فرع أ', 'code' => 'BR-A', 'is_active' => true]);
        $this->branchB = Branch::create(['business_id' => $this->business->id, 'name' => 'فرع ب', 'code' => 'BR-B', 'is_active' => true]);

        $this->warehouseA = Warehouse::create(['branch_id' => $this->branchA->id, 'name' => 'مستودع أ', 'code' => 'WH-A', 'is_active' => true]);
        $this->warehouseB = Warehouse::create(['branch_id' => $this->branchB->id, 'name' => 'مستودع ب', 'code' => 'WH-B', 'is_active' => true]);

        $this->fiscalYear = FiscalYear::create([
            'business_id' => $this->business->id,
            'name' => '2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'open',
        ]);

        // Ensure required opening stock accounts exist
        Account::firstOrCreate(['code' => '1141'], ['name' => 'المخزون', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '3111'], ['name' => 'رأس المال / رصيد افتتاحي', 'type' => 'equity', 'is_active' => true]);

        $this->vat15 = Tax::firstOrCreate(['name' => 'ضريبة القيمة المضافة 15%'], ['rate' => 15, 'is_active' => true]);
        $this->unit = Unit::firstOrCreate(['name' => 'قطعة'], ['short_name' => 'قطعة']);
    }

    private function makeUser(Branch $branch, array $perms): User
    {
        $user = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
        $user->givePermissionTo($perms);
        return $user;
    }

    public function test_opening_stock_multi_cost_serials_and_stocktaking_report_and_xlsx_export(): void
    {
        $user = $this->makeUser($this->branchA, [
            'inventory.view',
            'inventory.view_cost',
            'products.add_opening_stock.view',
            'branches.view_all',
        ]);
        $this->actingAs($user);

        // Product 1: exclusive 15% VAT
        $iphoneExclusive = Product::create([
            'name' => 'iPhone 16 Pro Max',
            'sku' => 'IP16PM-BLK',
            'barcode' => '0123456789012',
            'unit_id' => $this->unit->id,
            'tax_id' => $this->vat15->id,
            'tax_type' => 'exclusive',
            'tracking_type' => 'serial',
            'cost_price' => 3000,
            'selling_price' => 4000,
            'is_active' => true,
        ]);

        $variation = ProductVariation::create([
            'product_id' => $iphoneExclusive->id,
            'name' => 'أسود 256GB',
            'sku' => 'IP16PM-BLK-256',
            'cost_price' => 3000,
            'selling_price' => 4000,
        ]);

        // Post 3 devices of the same product & variation with different costs: 3000, 3250, 3500
        $voucher = OpeningStock::create([
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id' => $this->branchA->id,
            'date' => '2026-06-01',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        $costs = [3000, 3250, 3500];
        $imeis = ['359123456789011', '359123456789012', '359123456789013'];
        foreach ($costs as $i => $c) {
            $serial = ProductSerial::create([
                'product_id' => $iphoneExclusive->id,
                'variation_id' => $variation->id,
                'serial_number' => 'SN-IP16-' . ($i + 1),
                'imei1' => $imeis[$i],
                'status' => 'in_stock',
                'warehouse_id' => $this->warehouseA->id,
                'cost_price' => $c,
            ]);

            OpeningStockLine::create([
                'opening_stock_id' => $voucher->id,
                'product_id' => $iphoneExclusive->id,
                'variation_id' => $variation->id,
                'warehouse_id' => $this->warehouseA->id,
                'serial_id' => $serial->id,
                'quantity' => 1,
                'unit_cost' => $c,
            ]);
        }

        app(OpeningStockService::class)->post($voucher);

        // Verify per-device cost_price & StockReconciliation
        $this->assertEquals(3000.0, (float) ProductSerial::where('serial_number', 'SN-IP16-1')->value('cost_price'));
        $this->assertEquals(3250.0, (float) ProductSerial::where('serial_number', 'SN-IP16-2')->value('cost_price'));
        $this->assertEquals(3500.0, (float) ProductSerial::where('serial_number', 'SN-IP16-3')->value('cost_price'));

        $reconcile = app(StockReconciliationService::class)->reconcile();
        $this->assertTrue($reconcile['is_clean']);

        // Also add an inclusive-tax device in branch B to test inclusive math & branch isolation
        $samsungInclusive = Product::create([
            'name' => 'Galaxy S25 Ultra',
            'sku' => 'GS25U',
            'unit_id' => $this->unit->id,
            'tax_id' => $this->vat15->id,
            'tax_type' => 'inclusive',
            'tracking_type' => 'serial',
            'cost_price' => 2300,
            'selling_price' => 3450,
            'is_active' => true,
        ]);

        ProductSerial::create([
            'product_id' => $samsungInclusive->id,
            'serial_number' => 'SN-GS25-B1',
            'imei1' => '869123456789001',
            'status' => 'in_stock',
            'warehouse_id' => $this->warehouseB->id,
            'cost_price' => 2300,
        ]);

        // View report as admin (sees all 4 devices)
        $this->actingAs($user)
            ->get('/inventory/reports/stocktaking-serials')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Inventory/Reports/StocktakingSerials')
                ->has('serials.data', 4)
                ->where('canViewCost', true)
            );

        // Verify inclusive tax math on Galaxy S25 Ultra (3450 / 1.15 = 3000 pre-tax, 450 tax)
        $this->actingAs($user)
            ->get('/inventory/reports/stocktaking-serials?search=SN-GS25-B1')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('serials.data', 1)
                ->where('serials.data.0.sale_pre_tax', 3000)
                ->where('serials.data.0.sale_tax', 450)
                ->where('serials.data.0.sale_post_tax', 3450)
                ->where('serials.data.0.cost_pre_tax', 2000)
                ->where('serials.data.0.cost_post_tax', 2300)
            );

        // Download .xlsx and verify 3 sheets & TYPE_STRING IMEI
        $response = $this->actingAs($user)
            ->get('/inventory/reports/stocktaking-serials/export');
        $response->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';
        file_put_contents($tmpFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $this->assertSame(3, $spreadsheet->getSheetCount());
            $this->assertSame('الأجهزة بالسيريال', $spreadsheet->getSheet(0)->getTitle());
            $this->assertSame('الأصناف بالكمية', $spreadsheet->getSheet(1)->getTitle());
            $this->assertSame('ملخص الجرد', $spreadsheet->getSheet(2)->getTitle());

            // Check IMEI 1 in Sheet 1 (column K = 11) is stored as string, not scientific notation
            $sheet1 = $spreadsheet->getSheet(0);
            $imeiCell = $sheet1->getCell('K2');
            $this->assertSame(DataType::TYPE_STRING, $imeiCell->getDataType());
            $this->assertMatchesRegularExpression('/^\d{15}$/', (string) $imeiCell->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_branch_isolation_and_hides_cost_columns_without_view_cost_permission(): void
    {
        $userNoCost = $this->makeUser($this->branchA, [
            'inventory.view',
        ]);

        $prod = Product::create([
            'name' => 'Pixel 9 Pro',
            'sku' => 'PX9P',
            'unit_id' => $this->unit->id,
            'tracking_type' => 'serial',
            'cost_price' => 2500,
            'selling_price' => 3200,
            'is_active' => true,
        ]);

        ProductSerial::create([
            'product_id' => $prod->id,
            'serial_number' => 'SN-A1',
            'status' => 'in_stock',
            'warehouse_id' => $this->warehouseA->id,
            'cost_price' => 2500,
        ]);

        ProductSerial::create([
            'product_id' => $prod->id,
            'serial_number' => 'SN-B1',
            'status' => 'in_stock',
            'warehouse_id' => $this->warehouseB->id,
            'cost_price' => 2500,
        ]);

        $this->actingAs($userNoCost)
            ->get('/inventory/reports/stocktaking-serials')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canViewCost', false)
                ->has('serials.data', 1)
                ->where('serials.data.0.serial_number', 'SN-A1')
                ->missing('serials.data.0.cost_pre_tax')
                ->missing('serials.data.0.cost_post_tax')
                ->missing('kpis.total_cost_pre_tax')
            );
    }
}
