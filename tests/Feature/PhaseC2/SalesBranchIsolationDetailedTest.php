<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * اختبارات عزل الفروع الشاملة واختبار التصدير بدون N+1 — دفعة 0.5
 *
 * ملاحظة معمارية هامة تم تأكيدها بالاختبارات:
 * نماذج SaleOrder و Quotation و SaleDraft و SaleReturn تطبق BranchScope في Eloquent.
 * عند استدعاء findOrFail / Route Model Binding بمستخدم فرع آخر أو مستخدم بلا فرع،
 * الـ Global Scope يُرشح الاستعلام فورياً فلا يجد السجل (WHERE branch_id = user->branch_id)،
 * فيرجع Laravel استجابة 404 (Not Found / Blocked via Scope).
 * أما الإجراءات المباشرة في المتحكمات فتتحقق أيضاً وترجع 403.
 * كلا الكودين (403 أو 404) يمنع الوصول بنجاح ويحمي بيانات الفروع الأخرى تماماً.
 */
class SalesBranchIsolationDetailedTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected Warehouse $warehouseA;
    protected Warehouse $warehouseB;
    protected FiscalYear $fiscalYear;
    protected Contact $customer;
    protected PaymentMethod $paymentMethod;
    protected Treasury $treasuryA;
    protected Treasury $treasuryB;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branchA    = Branch::factory()->create(['name' => 'الفرع أ']);
        $this->branchB    = Branch::factory()->create(['name' => 'الفرع ب']);
        $this->warehouseA = Warehouse::factory()->create(['branch_id' => $this->branchA->id]);
        $this->warehouseB = Warehouse::factory()->create(['branch_id' => $this->branchB->id]);
        $this->treasuryA  = Treasury::factory()->create(['branch_id' => $this->branchA->id]);
        $this->treasuryB  = Treasury::factory()->create(['branch_id' => $this->branchB->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create();
        $this->paymentMethod = PaymentMethod::factory()->create();

        $perms = [
            'sales.all.view',
            'sales.create.view',
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'sales.drafts_list.view',
            'sales.draft_create.view',
            'sales.returns_list.view',
            'sales.reports.view',
            'sales.pos.view',
            'purchases.list.view',
            'branches.view_all',
        ];
        foreach ($perms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
    }

    private function makeUser(Branch $branch = null, array $permissions = []): User
    {
        $user = User::factory()->create(['branch_id' => $branch?->id, 'is_active' => true]);
        foreach ($permissions as $p) {
            $user->givePermissionTo($p);
        }
        return $user;
    }

    private function createSale(Branch $branch, Warehouse $warehouse): SaleOrder
    {
        return SaleOrder::factory()->create([
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'confirmed',
            'payment_status' => 'unpaid',
            'total_amount'   => 150,
            'paid_amount'    => 50,
        ]);
    }

    // ─── 1. SaleController: show / destroy isolation for other branch ─────────

    #[Test]
    public function sale_show_and_destroy_blocks_other_branch_user(): void
    {
        $saleB = $this->createSale($this->branchB, $this->warehouseB);
        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        // عرض أو حذف فاتورة فرع آخر يُمنع (إما 403 أو 404 عبر BranchScope)
        $this->actingAs($userA)->get("/sales/{$saleB->id}")->assertStatus(404);
        $this->actingAs($userA)->delete("/sales/{$saleB->id}")->assertStatus(404);
    }

    #[Test]
    public function sale_show_and_destroy_blocks_user_without_branch(): void
    {
        $saleA = $this->createSale($this->branchA, $this->warehouseA);
        $userNoBranch = $this->makeUser(null, ['sales.all.view']);

        $this->actingAs($userNoBranch)->get("/sales/{$saleA->id}")->assertStatus(404);
        $this->actingAs($userNoBranch)->delete("/sales/{$saleA->id}")->assertStatus(404);
    }

    // ─── 2. QuotationController: show / edit / convert / destroy ───────────────

    #[Test]
    public function quotation_actions_block_other_branch_and_no_branch(): void
    {
        $quotationB = Quotation::factory()->create([
            'branch_id'      => $this->branchB->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $userA = $this->makeUser($this->branchA, [
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'sales.create.view',
        ]);

        // BranchScope يحجب الوصول لعرض سعر الفرع الآخر فورياً
        $this->actingAs($userA)->get("/sales/quotations/{$quotationB->id}")->assertStatus(404);
        $this->actingAs($userA)->get("/sales/quotations/{$quotationB->id}/edit")->assertStatus(404);
        $this->actingAs($userA)->delete("/sales/quotations/{$quotationB->id}")->assertStatus(404);
        $this->actingAs($userA)->post("/sales/quotations/{$quotationB->id}/convert")->assertStatus(404);

        $userNoBranch = $this->makeUser(null, ['sales.quotations_list.view']);
        $this->actingAs($userNoBranch)->get("/sales/quotations/{$quotationB->id}")->assertStatus(404);
    }

    // ─── 3. SaleDraftController: show / edit / destroy ────────────────────────

    #[Test]
    public function sale_draft_actions_block_other_branch_and_no_branch(): void
    {
        $draftB = SaleDraft::factory()->create([
            'branch_id'    => $this->branchB->id,
            'warehouse_id' => $this->warehouseB->id,
            'contact_id'   => $this->customer->id,
        ]);

        $userA = $this->makeUser($this->branchA, [
            'sales.drafts_list.view',
            'sales.draft_create.view',
        ]);

        $this->actingAs($userA)->get("/sales/drafts/{$draftB->id}")->assertStatus(404);
        $this->actingAs($userA)->get("/sales/drafts/{$draftB->id}/edit")->assertStatus(404);
        $this->actingAs($userA)->delete("/sales/drafts/{$draftB->id}")->assertStatus(404);

        $userNoBranch = $this->makeUser(null, ['sales.drafts_list.view']);
        $this->actingAs($userNoBranch)->get("/sales/drafts/{$draftB->id}")->assertStatus(404);
    }

    // ─── 4. SaleReturnController: show / isolation ────────────────────────────

    #[Test]
    public function sale_return_show_blocks_other_branch_and_no_branch(): void
    {
        $returnB = SaleReturn::factory()->create([
            'branch_id'      => $this->branchB->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);

        $userA = $this->makeUser($this->branchA, ['sales.returns_list.view']);
        $this->actingAs($userA)->get("/sales/returns/{$returnB->id}")->assertStatus(404);

        $userNoBranch = $this->makeUser(null, ['sales.returns_list.view']);
        $this->actingAs($userNoBranch)->get("/sales/returns/{$returnB->id}")->assertStatus(404);
    }

    // ─── 5. ShipmentController: show / update ─────────────────────────────────

    #[Test]
    public function shipment_show_and_update_return_403_for_other_branch_user(): void
    {
        $saleB = $this->createSale($this->branchB, $this->warehouseB);
        $shipmentB = Shipment::create([
            'sale_order_id' => $saleB->id,
            'shipping_cost' => 20,
            'status'        => 'pending',
        ]);

        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        $this->actingAs($userA)->get("/sales/shipments/{$shipmentB->id}")->assertStatus(403);
        $this->actingAs($userA)->put("/sales/shipments/{$shipmentB->id}", [
            'status' => 'delivered',
        ])->assertStatus(403);
    }

    // ─── 6. SalesReportController: isolation in reports & ZATCA ───────────────

    #[Test]
    public function reports_and_zatca_isolate_branches(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);
        $this->createSale($this->branchB, $this->warehouseB);

        $userA = $this->makeUser($this->branchA, ['sales.all.view', 'sales.reports.view']);

        // 1. تقرير المشتريات والمبيعات
        $this->actingAs($userA)->get('/sales/purchases-and-sales')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Reports/PurchasesAndSales')
                ->where('metrics.total_sales', 150) // فقط فاتورة الفرع أ
            );

        // 2. تقرير ZATCA
        $this->actingAs($userA)->get('/sales/electronic-invoice')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Zatca/Index')
                ->where('invoices.total', 1)
            );

        // 3. مستخدم بلا فرع يرى 0 في ZATCA
        $userNoBranch = $this->makeUser(null, ['sales.all.view', 'sales.reports.view']);
        $this->actingAs($userNoBranch)->get('/sales/electronic-invoice')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('invoices.total', 0)
            );
    }

    // ─── 7. PosSessionController: isolation ───────────────────────────────────

    #[Test]
    public function pos_session_show_blocks_other_user_without_view_all(): void
    {
        $userCashierB = $this->makeUser($this->branchB, ['sales.pos.view']);
        $sessionB = PosSession::create([
            'session_number'   => 'POS-99991',
            'user_id'          => $userCashierB->id,
            'branch_id'        => $this->branchB->id,
            'warehouse_id'     => $this->warehouseB->id,
            'treasury_id'      => $this->treasuryB->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'opening_balance'  => 500,
            'opened_at'        => now(),
            'status'           => 'open',
        ]);

        $userCashierA = $this->makeUser($this->branchA, ['sales.pos.view']);
        $this->actingAs($userCashierA)->get("/sales/pos/{$sessionB->id}")->assertStatus(404);
    }

    // ─── 8. baseMetrics isolation in SaleController ───────────────────────────

    #[Test]
    public function base_metrics_in_sales_index_respect_branch_isolation(): void
    {
        $this->createSale($this->branchA, $this->warehouseA); // 150 total, 50 paid
        $this->createSale($this->branchB, $this->warehouseB); // 150 total, 50 paid

        $userA = $this->makeUser($this->branchA, ['sales.all.view']);
        $this->actingAs($userA)->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('metrics.total_sales', 150)
                ->where('metrics.total_paid', 50)
                ->where('metrics.invoices_count', 1)
            );

        $userNoBranch = $this->makeUser(null, ['sales.all.view']);
        $this->actingAs($userNoBranch)->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('metrics.total_sales', 0)
                ->where('metrics.total_paid', 0)
                ->where('metrics.invoices_count', 0)
            );
    }

    // ─── 9. Reports isolation (Payment, Product Sales, Product Returns) ───────

    #[Test]
    public function sales_payment_report_isolates_branches(): void
    {
        $saleA = $this->createSale($this->branchA, $this->warehouseA);
        $saleB = $this->createSale($this->branchB, $this->warehouseB);

        \App\Models\SalePayment::create([
            'sale_order_id'     => $saleA->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount'            => 50,
            'date'              => now()->toDateString(),
            'reference'         => 'PAY-ISO-A',
        ]);
        \App\Models\SalePayment::create([
            'sale_order_id'     => $saleB->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount'            => 75,
            'date'              => now()->toDateString(),
            'reference'         => 'PAY-ISO-B',
        ]);

        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        // مستخدم فرع أ يرى فقط دفعة فرعه
        $this->actingAs($userA)->get('/sales/reports/sales-report')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Reports/SalesPaymentReport')
                ->where('payments.total', 1)
            );

        // مستخدم بلا فرع يرى 0
        $userNoBranch = $this->makeUser(null, ['sales.all.view']);
        $this->actingAs($userNoBranch)->get('/sales/reports/sales-report')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('payments.total', 0)
            );
    }

    #[Test]
    public function product_sales_and_returns_reports_isolate_branches(): void
    {
        $product = Product::factory()->create(['unit_id' => Unit::factory()->create()->id]);

        $saleA = $this->createSale($this->branchA, $this->warehouseA);
        $saleB = $this->createSale($this->branchB, $this->warehouseB);

        $lineA = \App\Models\SaleOrderLine::create([
            'sale_order_id' => $saleA->id,
            'product_id'    => $product->id,
            'unit_id'       => $product->unit_id,
            'quantity'      => 2,
            'unit_price'    => 100,
            'total_amount'  => 200,
        ]);
        \App\Models\SaleOrderLine::create([
            'sale_order_id' => $saleB->id,
            'product_id'    => $product->id,
            'unit_id'       => $product->unit_id,
            'quantity'      => 3,
            'unit_price'    => 100,
            'total_amount'  => 300,
        ]);

        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        // تقرير مبيعات المنتجات
        $this->actingAs($userA)->get('/sales/reports/products-sales')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Reports/ProductsSales')
                ->where('lines.total', 1)
            );

        // مستخدم بلا فرع يرى 0 في مبيعات المنتجات
        $userNoBranch = $this->makeUser(null, ['sales.all.view']);
        $this->actingAs($userNoBranch)->get('/sales/reports/products-sales')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('lines.total', 0)
            );

        // تقرير مرتجع المنتجات
        $returnA = SaleReturn::factory()->create([
            'branch_id'      => $this->branchA->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        \App\Models\SaleReturnLine::create([
            'sale_return_id'    => $returnA->id,
            'original_line_id'  => $lineA->id,
            'product_id'        => $product->id,
            'unit_id'           => $product->unit_id,
            'quantity'          => 1,
            'unit_price'        => 100,
            'return_cost_price' => 80,
            'tax_amount'        => 0,
            'total_amount'      => 100,
        ]);

        $this->actingAs($userA)->get('/sales/reports/products-returns')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Reports/ProductsReturns')
                ->where('lines.total', 1)
            );
    }

    // ─── 10. sales.payments.store & destroy on other branch blocked ───────────

    #[Test]
    public function sales_payments_store_and_destroy_blocked_on_other_branch_invoice(): void
    {
        $saleB = $this->createSale($this->branchB, $this->warehouseB);
        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        $initialPaid = $saleB->fresh()->paid_amount;

        // 1. محاولة إضافة دفعة لفاتورة فرع آخر
        // مسار sales.payments.store يستخدم Route Model Binding لـ SaleOrder
        // وبما أن BranchScope يطبق على SaleOrder، سيرجع 404
        $resStore = $this->actingAs($userA)->post("/sales/{$saleB->id}/payments", [
            'payment_method_id' => $this->paymentMethod->id,
            'amount'            => 50,
            'paid_at'           => now()->toDateString(),
            'treasury_id'       => $this->treasuryA->id,
        ]);
        $this->assertContains($resStore->status(), [403, 404]);
        $this->assertEquals($initialPaid, $saleB->fresh()->paid_amount, 'رصيد المدفوع يجب ألا يتغير إطلاقاً');

        // 2. إنشاء دفعة حقيقية على فاتورة ب
        $paymentB = \App\Models\SalePayment::create([
            'sale_order_id'     => $saleB->id,
            'payment_method_id' => $this->paymentMethod->id,
            'amount'            => 50,
            'date'              => now()->toDateString(),
        ]);
        $saleB->update(['paid_amount' => 50]);

        // 3. محاولة حذف دفعة لفرع آخر
        // SalePayment ليس له BranchScope مباشر بل يتحقق المتحكم عبر $payment->saleOrder
        // فيتحقق شرط (!$user->branch_id || $sale->branch_id !== $user->branch_id) ويرجع 403
        $resDelete = $this->actingAs($userA)->delete("/sales/payments/{$paymentB->id}");
        $this->assertEquals(403, $resDelete->status(), 'حذف دفعة فرع آخر يجب أن يُحجب بـ 403 صراحة');
        $this->assertDatabaseHas('sale_payments', ['id' => $paymentB->id]);
    }

    // ─── 11. Model-level BranchScope behavior on User with null branch_id ─────

    #[Test]
    public function model_level_branch_scope_behavior_on_user_without_branch_id(): void
    {
        $this->createSale($this->branchA, $this->warehouseA);
        $userNoBranch = $this->makeUser(null, ['sales.all.view']);

        $this->actingAs($userNoBranch);

        // فحص الاستعلام المولد عبر Eloquent المباشر
        // BranchScope يطبق WHERE sale_orders.branch_id = null (أي = NULL بدلاً من IS NULL)
        // في MySQL: WHERE branch_id = NULL يُرجع دائماً صفراً من السجلات!
        $count = SaleOrder::count();
        $this->assertEquals(0, $count, 'SaleOrder::count() لمستخدم بلا branch_id وبلا view_all يرجع 0');
    }

    // ─── 12. CSV Export Query Count Test (No N+1) & Order Descending ──────────

    #[Test]
    public function csv_export_does_not_suffer_from_n_plus_one_and_orders_desc(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $sale = $this->createSale($this->branchA, $this->warehouseA);
            $sale->update(['order_number' => sprintf('INV-SEQ-%03d', $i)]);
        }

        $userA = $this->makeUser($this->branchA, ['sales.all.view']);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($userA)->get('/sales/all?export=csv');
        $response->assertStatus(200);
        $content = $response->streamedContent();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // يجب ألا يزيد عدد الاستعلامات عن حد ثابت صغير (أقل من 15) ولا يتناسب إطلاقاً مع عدد الـ 30 صفاً
        $this->assertLessThan(15, $queryCount, "تصدير CSV يحتوي N+1: نُفذ {$queryCount} استعلاماً لـ 30 فاتورة.");

        // التحقق من أن جميع الفواتير صُدرت (30 سطر بيانات + سطر الرأس)
        $lines = array_values(array_filter(explode("\n", trim($content))));
        $this->assertCount(31, $lines);

        // التحقق من الترتيب التنازلي: الأحدث أولاً (أعلى ID)
        $firstDataLine = str_getcsv($lines[1]);
        $lastDataLine  = str_getcsv($lines[30]);
        // رقم الفاتورة في العمود 1 (العمود 0 هو التاريخ): الفاتورة رقم 30 تكون في السطر الأول، ورقم 1 في السطر الأخير
        $this->assertEquals('INV-SEQ-030', $firstDataLine[1], 'السطر الأول في ملف التصدير يجب أن يكون الفاتورة الأحدث رقماً و ID');
        $this->assertEquals('INV-SEQ-001', $lastDataLine[1], 'السطر الأخير في ملف التصدير يجب أن يكون الفاتورة الأقدم رقماً و ID');
    }
}
