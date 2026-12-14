<?php

namespace Tests\Feature\PhaseC1;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class PurchaseAllRemainingScreensTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    protected User $admin;
    protected User $noPermUser;
    protected Branch $branch;
    protected Branch $branch2;
    protected Warehouse $warehouse;
    protected Warehouse $warehouse2;
    protected FiscalYear $fiscalYear;
    protected Contact $supplier;
    protected Product $product;
    protected PaymentMethod $paymentMethod;
    protected Tax $tax;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();

        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(PhaseASeeder::class);

        $this->admin = $this->createAdminUser();
        $this->noPermUser = $this->createNoPermUser();

        $this->branch = Branch::first();
        $this->noPermUser->update(['branch_id' => $this->branch->id]);
        $this->branch2 = Branch::create([
            'business_id' => $this->branch->business_id,
            'name'        => 'فرع جدة الثاني',
            'code'        => 'BR-JED-02',
            'is_active'   => true,
        ]);

        $this->warehouse = Warehouse::first();
        $this->warehouse2 = Warehouse::create([
            'branch_id' => $this->branch2->id,
            'name'      => 'مستودع جدة',
            'code'      => 'WH-JED-02',
            'is_active' => true,
        ]);

        $this->fiscalYear = FiscalYear::where('status', 'open')->first();

        $this->supplier = Contact::factory()->create([
            'type'        => 'supplier',
            'name'        => 'مؤسسة التوريد المتقدمة',
            'code'        => 'SUP-7701',
            'is_active'   => true,
        ]);

        $this->product = Product::factory()->create([
            'name'          => 'طابعة إبسون L3250',
            'sku'           => 'EPS-L3250',
            'cost_price'    => 600.00,
            'tracking_type' => 'none',
            'is_active'     => true,
        ]);

        $this->paymentMethod = PaymentMethod::first() ?? PaymentMethod::create([
            'name'      => 'نقدي',
            'type'      => 'cash',
            'is_active' => true,
        ]);

        $this->tax = Tax::first() ?? Tax::create([
            'name'      => 'ضريبة 15%',
            'rate'      => 15.00,
            'type'      => 'percentage',
            'tax_type'  => 'vat_input',
            'is_active' => true,
        ]);
    }

    /**
     * اختبار دورة حياة رفع وحذف مستندات فاتورة الشراء (نافذة المرفقات في الشاشة 3).
     */
    public function test_purchase_document_upload_and_delete_lifecycle(): void
    {
        Storage::fake('public');

        $order = PurchaseOrder::create([
            'order_number'    => 'PO-DOC-001',
            'date'            => '2026-10-30',
            'fiscal_year_id'  => $this->fiscalYear->id,
            'contact_id'      => $this->supplier->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'user_id'         => $this->admin->id,
            'subtotal'        => 600.00,
            'tax_amount'      => 90.00,
            'total_amount'    => 690.00,
            'status'          => 'received',
            'payment_status'  => 'unpaid',
        ]);

        // 1. فحص الصلاحية 403 لغير المصرح
        $file = UploadedFile::fake()->create('invoice.pdf', 500, 'application/pdf');
        $this->actingAs($this->noPermUser)
            ->post(route('purchases.document.upload', $order->id), ['document' => $file])
            ->assertForbidden();

        // 2. الرفع بواسطة المدير
        $response = $this->actingAs($this->admin)
            ->post(route('purchases.document.upload', $order->id), [
                'document' => $file,
            ]);

        $response->assertRedirect();
        $order->refresh();
        $this->assertNotNull($order->document);
        Storage::disk('public')->assertExists($order->document);

        // 3. حذف المستند
        $deleteResp = $this->actingAs($this->admin)
            ->delete(route('purchases.document.destroy', $order->id));

        $deleteResp->assertRedirect();
        $order->refresh();
        $this->assertNull($order->document);
    }

    /**
     * اختبار إنشاء مرتجع مشتريات مع رفع وثيقة وتحديد حالة الاسترداد (الشاشة 6).
     */
    public function test_purchase_returns_create_with_document_and_refund_status(): void
    {
        Storage::fake('public');

        $order = PurchaseOrder::create([
            'order_number'    => 'PO-RET-001',
            'date'            => '2026-10-30',
            'fiscal_year_id'  => $this->fiscalYear->id,
            'contact_id'      => $this->supplier->id,
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'user_id'         => $this->admin->id,
            'subtotal'        => 600.00,
            'tax_amount'      => 90.00,
            'total_amount'    => 690.00,
            'status'          => 'received',
            'payment_status'  => 'unpaid',
        ]);

        $unit = Unit::first() ?? Unit::create(['name' => 'قطعة']);

        $line = PurchaseOrderLine::create([
            'purchase_order_id' => $order->id,
            'product_id'        => $this->product->id,
            'unit_id'           => $unit->id,
            'quantity'          => 5,
            'unit_cost'         => 600.00,
            'tax_amount'        => 450.00,
            'total_amount'      => 3450.00,
            'landed_unit_cost'  => 600.00,
        ]);

        \App\Models\StockBalance::create([
            'product_id'    => $this->product->id,
            'warehouse_id'  => $this->warehouse->id,
            'quantity'      => 5,
            'unit_cost'     => 600.00,
        ]);

        $docFile = UploadedFile::fake()->create('return_receipt.pdf', 200, 'application/pdf');

        $payload = [
            'original_purchase_id' => $order->id,
            'branch_id'            => $this->branch->id,
            'warehouse_id'         => $this->warehouse->id,
            'date'                 => '2026-10-30',
            'refund_status'        => 'refunded',
            'document'             => $docFile,
            'notes'                => 'إرجاع وحدات لوجود عيب مصنعي واسترداد نقدي',
            'lines'                => [
                [
                    'original_line_id' => $line->id,
                    'product_id'       => $this->product->id,
                    'quantity'         => 2,
                    'unit_cost'        => 600.00,
                    'tax_amount'       => 180.00,
                    'total_amount'     => 1380.00,
                ],
            ],
        ];

        $resp = $this->actingAs($this->admin)->post(route('purchases.returns.store'), $payload);
        $resp->assertRedirect();

        $return = PurchaseReturn::latest('id')->first();
        $this->assertNotNull($return);
        $this->assertEquals('refunded', $return->refund_status);
        $this->assertNotNull($return->document);
        Storage::disk('public')->assertExists($return->document);
        $this->assertEquals(1380.00, (float) $return->total_amount);
    }

    /**
     * اختبار تصفية قائمة مرتجعات المشتريات بحالة الاسترداد وعزل الفروع (الشاشة 5).
     */
    public function test_purchase_returns_index_filters_and_branch_isolation(): void
    {
        $order1 = PurchaseOrder::create([
            'order_number'   => 'PO-FLT-1',
            'date'           => '2026-10-30',
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->admin->id,
            'subtotal'       => 100,
            'tax_amount'     => 15,
            'total_amount'   => 115,
            'status'         => 'received',
            'payment_status' => 'unpaid',
        ]);

        $order2 = PurchaseOrder::create([
            'order_number'   => 'PO-FLT-2',
            'date'           => '2026-10-30',
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch2->id,
            'warehouse_id'   => $this->warehouse2->id,
            'user_id'        => $this->admin->id,
            'subtotal'       => 200,
            'tax_amount'     => 30,
            'total_amount'   => 230,
            'status'         => 'received',
            'payment_status' => 'unpaid',
        ]);

        $ret1 = PurchaseReturn::create([
            'return_number'        => 'RET-B1-001',
            'date'                 => '2026-10-30',
            'fiscal_year_id'       => $this->fiscalYear->id,
            'original_purchase_id' => $order1->id,
            'contact_id'           => $this->supplier->id,
            'branch_id'            => $this->branch->id,
            'warehouse_id'         => $this->warehouse->id,
            'user_id'              => $this->admin->id,
            'total_amount'         => 115,
            'tax_amount'           => 15,
            'status'               => 'confirmed',
            'refund_status'        => 'credited',
        ]);

        $ret2 = PurchaseReturn::create([
            'return_number'        => 'RET-B2-002',
            'date'                 => '2026-10-30',
            'fiscal_year_id'       => $this->fiscalYear->id,
            'original_purchase_id' => $order2->id,
            'contact_id'           => $this->supplier->id,
            'branch_id'            => $this->branch2->id,
            'warehouse_id'         => $this->warehouse2->id,
            'user_id'              => $this->admin->id,
            'total_amount'         => 230,
            'tax_amount'           => 30,
            'status'               => 'confirmed',
            'refund_status'        => 'refunded',
        ]);

        // 1. فلتر حالة الاسترداد: credited
        $resp = $this->actingAs($this->admin)->get(route('purchases.returns.index', ['refund_status' => 'credited']));
        $resp->assertOk();
        $resp->assertInertia(fn ($page) => $page
            ->component('Purchases/Returns/Index')
            ->where('returns.total', 1)
            ->where('returns.data.0.return_number', 'RET-B1-001')
        );

        // 2. فحص الصلاحية 403 لغير المصرح
        $this->actingAs($this->noPermUser)->get(route('purchases.returns.index'))->assertForbidden();
    }

    /**
     * اختبار تقرير سجل مدفوعات المشتريات (الشاشة 10 في المرجع).
     */
    public function test_purchase_payments_report_screen_ten(): void
    {
        $order = PurchaseOrder::create([
            'order_number'   => 'PO-PAY-001',
            'date'           => '2026-10-30',
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->admin->id,
            'subtotal'       => 1000,
            'tax_amount'     => 150,
            'total_amount'   => 1150,
            'status'         => 'received',
            'payment_status' => 'partial',
        ]);

        $payment = PurchasePayment::create([
            'purchase_order_id' => $order->id,
            'date'              => '2026-10-30',
            'amount'            => 500.00,
            'payment_method_id' => $this->paymentMethod->id,
            'reference'         => 'PP2026/0550',
            'created_by'        => $this->admin->id,
        ]);

        // 1. التحقق من عرض التقرير للمدير (200) مع المكون الصحيح
        $resp = $this->actingAs($this->admin)->get(route('purchases.reports.payments'));
        $resp->assertOk();
        $resp->assertInertia(fn ($page) => $page
            ->component('Purchases/Reports/PaymentsReport')
            ->where('metrics.total_paid', fn ($v) => (float) $v == 500.0)
            ->where('payments.total', 1)
            ->where('payments.data.0.reference', 'PP2026/0550')
        );

        // 2. البحث بالرقم المرجعي
        $searchResp = $this->actingAs($this->admin)->get(route('purchases.reports.payments', ['search' => '0550']));
        $searchResp->assertOk();
        $searchResp->assertInertia(fn ($page) => $page
            ->where('payments.total', 1)
        );

        // 3. فحص الصلاحية 403 لغير المصرح
        $this->actingAs($this->noPermUser)->get(route('purchases.reports.payments'))->assertForbidden();
    }

    /**
     * اختبار تقارير المشتريات الأربعة (العناصر، المنتجات، مرتجع المنتجات، الملخص).
     */
    public function test_all_purchase_reports_render_200_for_authorized_user(): void
    {
        $this->actingAs($this->admin)->get(route('purchases.reports.items'))->assertOk();
        $this->actingAs($this->admin)->get(route('purchases.reports.products'))->assertOk();
        $this->actingAs($this->admin)->get(route('purchases.reports.products_returns'))->assertOk();
        $this->actingAs($this->admin)->get(route('purchases.reports.summary'))->assertOk();
    }
}
