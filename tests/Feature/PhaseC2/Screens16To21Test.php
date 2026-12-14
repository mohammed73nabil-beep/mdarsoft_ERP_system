<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactLedgerEntry;
use App\Models\Discount;
use App\Models\FiscalYear;
use App\Models\ImportBatch;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PosCheckoutService;
use App\Support\ZatcaTlv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Screens16To21Test extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch1;
    protected Branch $branch2;
    protected Warehouse $warehouse1;
    protected Warehouse $warehouse2;
    protected FiscalYear $fiscalYear;
    protected User $adminUser;
    protected User $branch1User;
    protected User $branch2User;
    protected User $unauthorizedUser;
    protected Contact $customer;
    protected ContactGroup $customerGroup;
    protected Unit $unit;
    protected Product $product;
    protected PaymentMethod $paymentMethod;
    protected PaymentMethod $cashMethod;
    protected Treasury $treasury;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create(['tax_number' => '300000000000003']);
        $this->branch1 = Branch::factory()->create(['name' => 'فرع الرياض']);
        $this->branch2 = Branch::factory()->create(['name' => 'فرع جدة']);

        $this->warehouse1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id, 'name' => 'مستودع الرياض']);
        $this->warehouse2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id, 'name' => 'مستودع جدة']);

        $this->treasury = Treasury::factory()->create([
            'name' => 'خزينة الفرع الرئيسية',
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);

        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);

        $this->customerGroup = ContactGroup::create([
            'name' => 'عملاء الجملة المميزين',
            'discount_percentage' => 5,
        ]);

        $this->customer = Contact::factory()->customer()->create([
            'name' => 'شركة الفهد التجارية',
            'phone' => '0551122334',
            'contact_group_id' => $this->customerGroup->id,
            'tax_number' => '300123456700003',
        ]);

        $this->unit = Unit::factory()->create(['name' => 'قطعة']);

        $this->product = Product::factory()->create([
            'unit_id' => $this->unit->id,
            'name' => 'طابعة ليزر HP',
            'sku' => 'HP-L100',
            'barcode' => '628100123456',
            'selling_price' => 800,
            'tracking_type' => 'none',
        ]);

        $this->paymentMethod = PaymentMethod::factory()->create(['name' => 'تحويل بنكي', 'type' => 'bank']);
        $this->cashMethod = PaymentMethod::factory()->create(['name' => 'كاش نقدي', 'type' => 'cash']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
            'sales.import',
            'branches.view_all',
            'reports.view_cost',
            'pos.screen',
            'pos.checkout',
            'pos.discount',
            'sales.discounts.view',
        ];

        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
        }

        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->givePermissionTo($permissions);

        $salesRole = Role::findOrCreate('sales_branch', 'web');
        $salesRole->givePermissionTo([
            'sales.all.view',
            'sales.create.view',
            'sales.import',
            'sales.discounts.view',
            'pos.screen',
            'pos.checkout',
            'pos.discount',
        ]);

        $this->adminUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->adminUser->assignRole($adminRole);

        $this->branch1User = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->branch1User->assignRole($salesRole);

        $this->branch2User = User::factory()->create(['branch_id' => $this->branch2->id]);
        $this->branch2User->assignRole($salesRole);

        $this->unauthorizedUser = User::factory()->create(['branch_id' => $this->branch1->id]);
    }

    /**
     * 1. فحص الشاشة 16: استيراد المبيعات بنجاح عبر SaleService مع حركة المخزون وسجل العميل وحفظ import_batch_id
     */
    public function test_screen_16_sales_import_success_with_service_movements_and_ledger(): void
    {
        // رصيد مخزون أولي
        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity' => 50,
            'avg_cost' => 500,
        ]);

        $csvHeader = "invoice_no,customer_name,customer_phone,customer_email,sale_date,product_name,product_sku,quantity,product_unit,unit_price,item_tax,item_discount,item_description,order_total\n";
        $csvRow1 = "INV-IMP-101,شركة الفهد التجارية,0551122334,test@test.com," . now()->toDateString() . ",طابعة ليزر HP,HP-L100,2,قطعة,800,0,0,مبيعات استيراد,1600\n";
        $file = UploadedFile::fake()->createWithContent('import1.csv', $csvHeader . $csvRow1);

        $res = $this->actingAs($this->branch1User)->post('/sales/import', [
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'file' => $file,
        ]);

        $res->assertRedirect();
        $this->assertDatabaseHas('import_batches', [
            'branch_id' => $this->branch1->id,
            'invoices_count' => 1,
        ]);

        $batch = ImportBatch::latest('id')->first();
        $this->assertNotNull($batch->file_hash, 'تم حفظ بصمة الملف لمنع التكرار');

        $order = SaleOrder::where('order_number', 'INV-IMP-101')->first();
        $this->assertNotNull($order, 'الفاتورة أُنشئت بنجاح');
        $this->assertEquals($batch->id, $order->import_batch_id, 'رُبطت الفاتورة بدفعة الاستيراد');

        // تحقق من حركة المخزون التي نفذها SaleService
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'type' => 'sale_out',
            'reference_type' => 'SaleOrder',
            'reference_id' => $order->id,
        ]);

        // تحقق من قيد سجل العميل (الذمم المدينة)
        $this->assertDatabaseHas('contact_ledger_entries', [
            'contact_id' => $this->customer->id,
            'reference_type' => 'SaleOrder',
            'reference_id' => $order->id,
        ]);
    }

    /**
     * 2. فحص الشاشة 16: الفشل الذري (تراجع كامل عند نقص المخزون في أي فاتورة بالدفعة)
     */
    public function test_screen_16_sales_import_atomic_rollback_on_insufficient_stock(): void
    {
        // رصيد مخزون قليل لا يكفي الفاتورة الثانية
        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity' => 2,
            'avg_cost' => 500,
        ]);

        $csvHeader = "invoice_no,customer_name,customer_phone,customer_email,sale_date,product_name,product_sku,quantity,product_unit,unit_price,item_tax,item_discount,item_description,order_total\n";
        // الفاتورة 1 تطلب 2 (تستنفد المخزون)
        $csvRow1 = "INV-ATOMIC-1,شركة الفهد,0551122334,,2026-11-18,طابعة ليزر HP,HP-L100,2,قطعة,800,0,0,,1600\n";
        // الفاتورة 2 تطلب 5 (تفشل لنقص الرصيد)
        $csvRow2 = "INV-ATOMIC-2,شركة الفهد,0551122334,,2026-11-18,طابعة ليزر HP,HP-L100,5,قطعة,800,0,0,,4000\n";
        $file = UploadedFile::fake()->createWithContent('atomic_fail.csv', $csvHeader . $csvRow1 . $csvRow2);

        $initialOrdersCount = SaleOrder::count();
        $initialMovementsCount = StockMovement::count();
        $initialBatchesCount = ImportBatch::count();

        $res = $this->actingAs($this->branch1User)->post('/sales/import', [
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'file' => $file,
        ]);

        $res->assertSessionHas('error');
        // تأكيد التراجع الذري: لا فاتورة أُنشئت ولا حركة مخزون ولا دفعة
        $this->assertEquals($initialOrdersCount, SaleOrder::count(), 'الاستيراد ذري: لم تُنشأ أي فاتورة');
        $this->assertEquals($initialMovementsCount, StockMovement::count(), 'الاستيراد ذري: لم تُسجل أي حركة مخزون');
        $this->assertEquals($initialBatchesCount, ImportBatch::count(), 'الاستيراد ذري: لم تُنشأ أي دفعة');
    }

    /**
     * 3. فحص الشاشة 16: منع تكرار الملف لنفس الفرع بواسطة البصمة Hash
     */
    public function test_screen_16_sales_import_rejects_duplicate_file_upload(): void
    {
        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity' => 100,
            'avg_cost' => 500,
        ]);

        $csvContent = "invoice_no,customer_name,customer_phone,customer_email,sale_date,product_name,product_sku,quantity,product_unit,unit_price,item_tax,item_discount,item_description,order_total\n" .
                      "INV-DUP-1,مؤسسة النور,0559988776,info@nour.sa,2026-11-18,طابعة ليزر HP,HP-L100,1,قطعة,800,0,0,,800\n";

        $file1 = UploadedFile::fake()->createWithContent('unique_file.csv', $csvContent);
        $res1 = $this->actingAs($this->branch1User)->post('/sales/import', [
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'file' => $file1,
        ]);
        $res1->assertSessionHas('success');

        // إعادة رفع نفس الملف بنفس المحتوى والبصمة
        $file2 = UploadedFile::fake()->createWithContent('unique_file.csv', $csvContent);
        $res2 = $this->actingAs($this->branch1User)->post('/sales/import', [
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'file' => $file2,
        ]);
        $res2->assertSessionHas('error');
        $this->assertStringContainsString('تم استيراد هذا الملف مسبقاً لهذا الفرع', session('error'));
    }

    /**
     * 4. فحص الشاشة 16: مراجعة قبل الترحيل Dry-Run لا تكتب أي سجل في قاعدة البيانات
     */
    public function test_screen_16_sales_import_dry_run_persists_nothing(): void
    {
        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity' => 50,
            'avg_cost' => 500,
        ]);

        $csvContent = "invoice_no,customer_name,customer_phone,customer_email,sale_date,product_name,product_sku,quantity,product_unit,unit_price,item_tax,item_discount,item_description,order_total\n" .
                      "INV-DRY-1,مؤسسة التقنية,0551239876,,2026-11-18,طابعة ليزر HP,HP-L100,1,قطعة,800,0,0,,800\n";
        $file = UploadedFile::fake()->createWithContent('dry_run.csv', $csvContent);

        $initialOrdersCount = SaleOrder::count();
        $initialBatchesCount = ImportBatch::count();
        $initialMovementsCount = StockMovement::count();

        $res = $this->actingAs($this->branch1User)->postJson('/sales/import/dry-run', [
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'file' => $file,
        ]);

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'total_invoices' => 1,
                'valid_invoices' => 1,
                'invalid_invoices' => 0,
            ]);

        // تأكيد عدم كتابة أي سجل في قاعدة البيانات
        $this->assertEquals($initialOrdersCount, SaleOrder::count(), 'Dry-run لم يحفظ أي فاتورة');
        $this->assertEquals($initialBatchesCount, ImportBatch::count(), 'Dry-run لم يحفظ أي دفعة');
        $this->assertEquals($initialMovementsCount, StockMovement::count(), 'Dry-run لم يسجل حركات مخزون');
    }

    /**
     * 5. فحص الشاشة 16: حظر حذف الدفعة (ADR-46) ويرجع كود 422
     */
    public function test_screen_16_destroy_batch_is_blocked_with_422_adr46(): void
    {
        $batch = ImportBatch::create([
            'batch_number' => 'IMP-20261118-TEST1',
            'imported_at' => now(),
            'user_id' => $this->branch1User->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'invoices_count' => 1,
            'total_amount' => 1000,
            'status' => 'completed',
        ]);

        // طلب الحذف JSON
        $resJson = $this->actingAs($this->adminUser)->deleteJson("/sales/import/batches/{$batch->id}");
        $resJson->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'لا يمكن حذف دفعة الاستيراد؛ الفواتير المرحّلة لا تُحذف طبقاً للسياسة المالية (ADR-46) للحفاظ على سلامة المخزون وقيود الحسابات والسيريالات.',
            ]);

        // الدفعة لم تُحذف
        $this->assertDatabaseHas('import_batches', ['id' => $batch->id]);
    }

    /**
     * 6. فحص الشاشة 16: الصلاحيات 403 وعزل الفروع
     */
    public function test_screen_16_permissions_and_branch_isolation(): void
    {
        // مستخدم غير مصرح
        $this->actingAs($this->unauthorizedUser)->get('/sales/import')->assertStatus(403);

        $file = UploadedFile::fake()->create('dummy.csv', 10);
        // مستخدم فرع 1 يحاول الاستيراد لفرع 2 -> 403
        $this->actingAs($this->branch1User)->post('/sales/import', [
            'branch_id' => $this->branch2->id,
            'warehouse_id' => $this->warehouse2->id,
            'file' => $file,
        ])->assertStatus(403);
    }

    /**
     * 7. فحص الشاشة 19: الفاتورة الإلكترونية ZATCA بالأعمدة السعودية الـ 12 والإحصاءات المحايدة
     */
    public function test_screen_19_zatca_saudi_columns_and_neutral_metrics(): void
    {
        SaleOrder::create([
            'order_number' => 'INV-SA-001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'subtotal' => 1000,
            'tax_amount' => 150,
            'total_amount' => 1150,
            'paid_amount' => 1150,
            'payment_status' => 'paid',
            'status' => 'confirmed',
            'zatca_status' => 'pending',
            'zatca_uuid' => '990e8400-e29b-41d4-a716-446655440000',
        ]);

        $res = $this->actingAs($this->adminUser)->get('/sales/electronic-invoice');
        $res->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Zatca/Index')
                    ->has('invoices.data', 1)
                    ->where('invoices.data.0.order_number', 'INV-SA-001')
                    ->has('stats.total')
                    ->has('stats.standard')
                    ->has('stats.simplified')
                    ->has('stats.total_vat')
            );
    }

    /**
     * 8. فحص الشاشة 20: التبويبات الخمسة وحجب تبويب التكلفة (reports.view_cost) خادمياً
     */
    public function test_screen_20_products_sales_tabs_and_cost_security(): void
    {
        $sale = SaleOrder::create([
            'order_number' => 'SO-COST-1',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'total_amount' => 1000,
            'status' => 'confirmed',
        ]);

        SaleOrderLine::create([
            'sale_order_id' => $sale->id,
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_id' => $this->unit->id,
            'unit_price' => 500,
            'cost_price' => 300,
            'tax_amount' => 150,
            'total_amount' => 1150,
        ]);

        // 8.1 مستخدم بدون صلاحية reports.view_cost:
        // محاولة طلب تبويب detailed_purchase تُرجع 403 خادمياً
        $this->actingAs($this->branch1User)
            ->get('/sales/reports/products-sales?tab=detailed_purchase')
            ->assertStatus(403);

        // في التبويب العادي: تكلفة الشراء والربح مجردة ومعدومة (null) على الخادم
        $resNormal = $this->actingAs($this->branch1User)->get('/sales/reports/products-sales');
        $resNormal->assertOk()
            ->assertInertia(fn ($page) =>
                $page->where('can_view_cost', false)
                    ->where('lines.data.0.cost_price', null)
                    ->where('lines.data.0.profit', null)
            );

        // 8.2 المدير يملك reports.view_cost:
        // يفتح تبويب detailed_purchase وتظهر له التكلفة والربح
        $resAdmin = $this->actingAs($this->adminUser)->get('/sales/reports/products-sales?tab=detailed_purchase');
        $resAdmin->assertOk()
            ->assertInertia(fn ($page) =>
                $page->where('can_view_cost', true)
                    ->where('lines.data.0.cost_price', fn ($val) => (float) $val == 300)
                    ->has('groupedByDate')
                    ->has('groupedByCategory')
                    ->has('groupedByBrand')
            );
    }

    /**
     * 9. فحص الخصومات: عزل الفروع في deactivateSelected يمنع مستخدم فرع من تعطيل خصومات فرع آخر (403)
     */
    public function test_discount_deactivate_selected_branch_isolation(): void
    {
        $discountB1 = Discount::create([
            'name' => 'خصم فرع الرياض',
            'type' => 'percentage',
            'value' => 10,
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);

        $discountB2 = Discount::create([
            'name' => 'خصم فرع جدة',
            'type' => 'percentage',
            'value' => 15,
            'branch_id' => $this->branch2->id,
            'is_active' => true,
        ]);

        // مستخدم فرع 1 يحاول تعطيل خصم فرع 2 -> 403
        $res = $this->actingAs($this->branch1User)->post('/sales/discounts/deactivate-selected', [
            'selected_ids' => [$discountB2->id],
        ]);
        $res->assertStatus(403);
        $this->assertTrue($discountB2->fresh()->is_active, 'لم يُعطل خصم فرع 2');

        // مستخدم فرع 1 يعطل خصم فرعه هو -> ينجح
        $resOk = $this->actingAs($this->branch1User)->post('/sales/discounts/deactivate-selected', [
            'selected_ids' => [$discountB1->id],
        ]);
        $resOk->assertRedirect();
        $this->assertFalse($discountB1->fresh()->is_active, 'عُطل خصم فرع 1 بنجاح');
    }

    /**
     * 10. فحص المرتجع النقدي: يُخصم المرتجع النقدي من كاش الوردية في تفاصيل الوردية
     */
    public function test_pos_cash_return_is_deducted_from_shift_cash(): void
    {
        $session = PosSession::create([
            'session_number' => 'POS-20261118-0001',
            'fiscal_year_id' => $this->fiscalYear->id,
            'user_id' => $this->branch1User->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'treasury_id' => $this->treasury->id,
            'opening_balance' => 500,
            'expected_closing' => 500,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // بيع نقدي في هذه الجلسة بقيمة 1000
        $sale = SaleOrder::create([
            'order_number' => 'POS-INV-10',
            'pos_session_id' => $session->id,
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'subtotal' => 1000,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);

        SalePayment::create([
            'sale_order_id' => $sale->id,
            'date' => now()->toDateString(),
            'amount' => 1000,
            'payment_method_id' => $this->cashMethod->id,
        ]);

        // مرتجع مبيعات نقدي بقيمة 300 للفاتورة المباعة بالوردية
        SaleReturn::create([
            'return_number' => 'SR-2026-001',
            'date' => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'original_sale_id' => $sale->id,
            'contact_id' => $this->customer->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'total_amount' => 300,
            'refund_method' => 'cash',
            'status' => 'confirmed',
        ]);

        $res = $this->actingAs($this->branch1User)->get('/sales/pos');
        $res->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Pos/Screen')
                    ->has('shiftSummary', fn ($sum) =>
                        $sum->where('opening_balance', 500)
                            ->where('total_sales', 1000)
                            ->where('total_returns', 300)
                            ->where('cash_returns', 300)
                            ->where('net_cash', 700) // 1000 كاش مبيعات - 300 مرتجع كاش = 700
                            ->where('expected_cash', 1200) // 500 افتتاح + 700 صافي كاش = 1200
                            ->etc()
                    )
            );
    }

    /**
     * 11. فحص QR/TLV: استخدام strlen بالبايت لا بعدد المحارف، وفك اسم منشأة عربي سليم
     */
    public function test_zatca_tlv_byte_length_round_trip_with_arabic_seller_name(): void
    {
        $arabicName = 'شركة الأفق الذكية للحلول التقنية والمقاولات العامة ذ.م.م';
        $taxNumber = '300000000000003';
        $timestamp = '2026-11-18T19:00:00Z';
        $total = '1150.00';
        $vat = '150.00';

        $base64 = ZatcaTlv::encode($arabicName, $taxNumber, $timestamp, $total, $vat);
        $this->assertNotEmpty($base64);

        $decoded = ZatcaTlv::decode($base64);
        $this->assertEquals($arabicName, $decoded[1], 'اسم المنشأة العربي فُك سليماً بالبايتات');
        $this->assertEquals($taxNumber, $decoded[2]);
        $this->assertEquals($timestamp, $decoded[3]);
        $this->assertEquals($total, $decoded[4]);
        $this->assertEquals($vat, $decoded[5]);
    }

    /**
     * 12. فحص POS: تطبيق خصم حقيقي وحسابه في PosCheckoutService
     */
    public function test_pos_checkout_with_real_discount_applied(): void
    {
        StockBalance::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $this->warehouse1->id,
            'quantity' => 20,
            'avg_cost' => 500,
        ]);

        $session = PosSession::create([
            'session_number' => 'POS-DISC-001',
            'fiscal_year_id' => $this->fiscalYear->id,
            'user_id' => $this->branch1User->id,
            'branch_id' => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'treasury_id' => $this->treasury->id,
            'opening_balance' => 200,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $discount = Discount::create([
            'name' => 'خصم العيد 10%',
            'type' => 'percentage',
            'value' => 10,
            'priority' => 1,
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);

        $checkoutService = app(PosCheckoutService::class);
        $sale = $checkoutService->checkout([
            'pos_session_id' => $session->id,
            'contact_id' => $this->customer->id,
            'discount_id' => $discount->id,
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 1,
                    'unit_price' => 800,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 720, // 800 - 10% (80) = 720
                ],
            ],
        ], $this->branch1User);

        $this->assertEquals(80, (float) $sale->discount_amount, 'حُسب خصم 10% بقيمة 80 ريال');
        $this->assertEquals(720, (float) $sale->total_amount, 'الإجمالي بعد الخصم 720 ريال');
    }
}
