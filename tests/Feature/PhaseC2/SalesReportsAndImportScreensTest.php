<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalesReportsAndImportScreensTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $adminUser;
    protected Contact $customer;
    protected Contact $supplier;
    protected Unit $unit;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'الفرع الرئيسي']);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'المستودع الرئيسي']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'شركة الأفق']);
        $this->supplier   = Contact::factory()->supplier()->create(['name' => 'مورد التوريدات']);
        $this->unit       = Unit::factory()->create(['name' => 'حبة']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
        ];

        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo($permissions);

        $this->adminUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->adminUser->assignRole($role);

        $this->product = Product::factory()->create([
            'unit_id' => $this->unit->id,
            'name' => 'شاشة سامسونج 27 بوصة',
            'sku' => 'SAM-27',
            'barcode' => '8801234567890',
        ]);
    }

    public function test_purchases_and_sales_report_renders_with_metrics(): void
    {
        // إنشاء حركة مبيعات
        SaleOrder::create([
            'order_number' => 'SO-1001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'subtotal' => 1000,
            'tax_amount' => 150,
            'total_amount' => 1150,
            'paid_amount' => 1150,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        // إنشاء حركة مشتريات
        PurchaseOrder::create([
            'order_number' => 'PO-1001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'subtotal' => 800,
            'tax_amount' => 120,
            'total_amount' => 920,
            'paid_amount' => 920,
            'payment_status' => 'paid',
            'status' => 'received',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/sales/purchases-and-sales');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Reports/PurchasesAndSales')
                ->has('metrics')
                ->where('metrics.total_sales', 1150)
                ->where('metrics.total_purchases', 920)
                ->where('metrics.difference', 230)
        );
    }

    public function test_sales_payment_report_renders_with_payments(): void
    {
        $sale = SaleOrder::create([
            'order_number' => 'SO-1002',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'total_amount' => 500,
            'paid_amount' => 500,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        $paymentMethod = PaymentMethod::factory()->create(['name' => 'شبكة مدى']);

        SalePayment::create([
            'sale_order_id' => $sale->id,
            'date' => now()->toDateString(),
            'amount' => 500,
            'payment_method_id' => $paymentMethod->id,
            'reference' => 'TXN-9988',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/sales/reports/sales-report');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Reports/SalesPaymentReport')
                ->has('payments.data', 1)
                ->where('summary.total_amount', 500)
        );
    }

    public function test_products_sales_report_renders_with_line_items(): void
    {
        $sale = SaleOrder::create([
            'order_number' => 'SO-1003',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        SaleOrderLine::create([
            'sale_order_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_id' => $this->unit->id,
            'unit_price' => 500,
            'tax_amount' => 150,
            'total_amount' => 1150,
        ]);

        $response = $this->actingAs($this->adminUser)->get('/sales/reports/products-sales');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Reports/ProductsSales')
                ->has('lines.data', 1)
                ->where('summary.total_quantity', 2)
        );
    }

    public function test_products_returns_report_renders(): void
    {
        $sale = SaleOrder::create([
            'order_number' => 'SO-1004',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        $saleLine = SaleOrderLine::create([
            'sale_order_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_id' => $this->unit->id,
            'unit_price' => 500,
            'tax_amount' => 150,
            'total_amount' => 1150,
        ]);

        $saleReturn = SaleReturn::create([
            'return_number' => 'RET-1001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'original_sale_id' => $sale->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'total_amount' => 500,
            'tax_amount' => 75,
            'status' => 'confirmed',
        ]);

        SaleReturnLine::create([
            'sale_return_id' => $saleReturn->id,
            'original_line_id' => $saleLine->id,
            'product_id' => $this->product->id,
            'quantity' => 1,
            'unit_id' => $this->unit->id,
            'unit_price' => 500,
            'return_cost_price' => 400,
            'tax_amount' => 75,
            'total_amount' => 575,
        ]);

        $response = $this->actingAs($this->adminUser)->get('/sales/reports/products-returns');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Reports/ProductsReturns')
                ->has('lines.data', 1)
                ->where('summary.total_quantity', 1)
        );
    }

    public function test_zatca_electronic_invoices_screen_renders(): void
    {
        SaleOrder::create([
            'order_number' => 'SO-1005',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'total_amount' => 1150,
            'paid_amount' => 1150,
            'payment_status' => 'paid',
            'status' => 'confirmed',
            'zatca_status' => 'submitted',
            'zatca_uuid' => '550e8400-e29b-41d4-a716-446655440000',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/sales/electronic-invoice');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Zatca/Index')
                ->has('invoices.data', 1)
                ->where('stats.reported', 1)
        );
    }

    public function test_sale_import_screen_and_template_download(): void
    {
        // 1. شاشة الاستيراد
        $response = $this->actingAs($this->adminUser)->get('/sales/import');
        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Import')
                ->has('branches')
                ->has('columnsGuide')
        );

        // 2. تحميل القالب CSV
        $templateResponse = $this->actingAs($this->adminUser)->get('/sales/import/template');
        $templateResponse->assertOk();
        $templateResponse->assertHeader('Content-Disposition', 'attachment; filename="sales_import_template.csv"');

        // 3. معالجة ملف استيراد سليم
        \App\Models\StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 20,
            'avg_cost' => 300,
        ]);

        $csvContent = "customer_phone_or_name,date,product_sku_or_barcode,quantity,unit_price\n";
        $csvContent .= "0501234567,2026-11-01,SAM-27,2,500\n";

        $file = UploadedFile::fake()->createWithContent('sales.csv', $csvContent);

        $postResponse = $this->actingAs($this->adminUser)->post('/sales/import', [
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'file' => $file,
        ]);

        $postResponse->assertSessionHas('success');
    }
}
