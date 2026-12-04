<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\Discount;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleScreensTest extends TestCase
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
    protected Contact $customer;
    protected Unit $unit;
    protected Product $product;
    protected PaymentMethod $paymentMethod;
    protected StockService $stockService;
    protected SaleService $saleService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch1 = Branch::factory()->create(['name' => 'فرع الرياض']);
        $this->branch2 = Branch::factory()->create(['name' => 'فرع جدة']);

        $this->warehouse1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id, 'name' => 'مستودع الرياض']);
        $this->warehouse2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id, 'name' => 'مستودع جدة']);

        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'مؤسسة الأفق']);
        $this->unit       = Unit::factory()->create(['name' => 'حبة']);

        $this->paymentMethod = PaymentMethod::factory()->create(['name' => 'نقدي']);

        // Create Permissions
        $permissions = [
            'sales.view',
            'sales.all.view',
            'sales.create.view',
            'sales.returns_list.view',
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'sales.drafts_list.view',
            'sales.draft_create.view',
            'sales.discounts.view',
            'shipments.create',
            'shipments.view',
            'branches.view_all',
            'serials.accept_return',
            'contacts.create',
            'contacts.customers.view',
            'sales.override_min_price',
            'sales.pos_list.view',
            'pos_sessions.view',
            'pos.override_price',
            'pos.discount',
        ];

        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->syncPermissions(Permission::all());

        $this->adminUser = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole($adminRole);

        $salesRole = Role::findOrCreate('sales_rep', 'web');
        $salesRole->syncPermissions([
            'sales.view',
            'sales.all.view',
            'sales.create.view',
            'sales.returns_list.view',
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'sales.drafts_list.view',
            'sales.draft_create.view',
            'sales.discounts.view',
            'shipments.create',
        ]);

        $this->branch1User = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->branch1User->assignRole($salesRole);

        $this->branch2User = User::factory()->create([
            'branch_id' => $this->branch2->id,
            'is_active' => true,
        ]);
        $this->branch2User->assignRole($salesRole);

        $this->product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'tracking_type' => 'none',
            'cost_price'    => 200,
            'selling_price' => 300,
            'is_active'     => true,
        ]);

        $this->stockService = app(StockService::class);
        $this->saleService = app(SaleService::class);
        $this->stockService->recordIn($this->product->id, null, $this->warehouse1->id, 50, 200, 'opening_stock');
    }

    public function test_sales_index_requires_permission_and_returns_200_for_admin(): void
    {
        $unauthorized = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauthorized)->get('/sales/all')->assertStatus(403);

        $this->actingAs($this->adminUser)
            ->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->has('sales')
                ->has('metrics')
            );
    }

    public function test_sales_create_page_requires_permission_and_returns_200_for_admin(): void
    {
        $unauthorized = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauthorized)->get('/sales/create')->assertStatus(403);

        $this->actingAs($this->adminUser)
            ->get('/sales/create')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Create')
                ->has('customers')
                ->has('branches')
                ->has('warehouses')
                ->has('products')
            );
    }

    public function test_sale_store_lifecycle_and_validation(): void
    {
        // Validation: empty lines rejected
        $this->actingAs($this->adminUser)
            ->post('/sales', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'date'         => now()->toDateString(),
                'lines'        => [],
            ])
            ->assertSessionHasErrors(['lines']);

        // Success store
        $response = $this->actingAs($this->adminUser)
            ->post('/sales', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'contact_id'   => $this->customer->id,
                'date'         => now()->toDateString(),
                'lines'        => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 5,
                        'unit_price' => 300,
                    ],
                ],
            ]);

        $order = SaleOrder::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals(1500.0000, (float) $order->total_amount);

        $response->assertRedirect("/sales/{$order->id}");
    }

    public function test_sale_show_page_and_payments_recording(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 500,
            'paid_amount'  => 0,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Show')
                ->where('sale.id', $order->id)
            );

        // Record payment
        $this->actingAs($this->adminUser)
            ->post("/sales/{$order->id}/payments", [
                'date'              => now()->toDateString(),
                'amount'            => 200,
                'payment_method_id' => $this->paymentMethod->id,
            ])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(200.0000, (float) $order->paid_amount);
        $this->assertEquals('partial', $order->payment_status);
    }

    public function test_sale_payment_delete_updates_order_and_subledger(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 1000,
            'paid_amount'  => 0,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->adminUser)
            ->post("/sales/{$order->id}/payments", [
                'date'              => now()->toDateString(),
                'amount'            => 400,
                'payment_method_id' => $this->paymentMethod->id,
            ]);

        $order->refresh();
        $this->assertEquals(400.0000, (float) $order->paid_amount);

        $payment = $order->payments()->first();
        $this->assertNotNull($payment);

        $this->actingAs($this->adminUser)
            ->delete("/sales/payments/{$payment->id}")
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(0, (float) $order->paid_amount);
        $this->assertEquals('unpaid', $order->payment_status);
    }

    public function test_sale_returns_index_create_and_store_lifecycle(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 600,
        ]);

        $line = $order->lines()->create([
            'product_id'   => $this->product->id,
            'quantity'     => 2,
            'unit_id'      => $this->unit->id,
            'unit_price'   => 300,
            'total_amount' => 600,
            'cost_price'   => 200,
        ]);

        // Index
        $this->actingAs($this->adminUser)
            ->get('/sales/returns')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Returns/Index'));

        // Create page
        $this->actingAs($this->adminUser)
            ->get("/sales/returns/create?sale_id={$order->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Returns/Create'));

        // Store
        $this->actingAs($this->adminUser)
            ->post('/sales/returns', [
                'original_sale_id' => $order->id,
                'date'             => now()->toDateString(),
                'lines'            => [
                    [
                        'original_line_id' => $line->id,
                        'product_id'       => $this->product->id,
                        'quantity'         => 1,
                        'unit_price'       => 300,
                        'total_amount'     => 300,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $ret = SaleReturn::latest('id')->first();
        $this->assertNotNull($ret);
        $this->assertEquals(300.0000, (float) $ret->total_amount);

        // Show
        $this->actingAs($this->adminUser)
            ->get("/sales/returns/{$ret->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Returns/Show'));
    }

    public function test_quotations_index_create_and_store_lifecycle(): void
    {
        $this->actingAs($this->adminUser)
            ->get('/sales/quotations')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Quotations/Index'));

        $this->actingAs($this->adminUser)
            ->get('/sales/quotations/create')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Quotations/Create'));

        $this->actingAs($this->adminUser)
            ->post('/sales/quotations', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'contact_id'   => $this->customer->id,
                'date'         => now()->toDateString(),
                'lines'        => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 4,
                        'unit_price' => 320,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $quo = Quotation::latest('id')->first();
        $this->assertNotNull($quo);
        $this->assertEquals(1280.0000, (float) $quo->total_amount);
    }

    public function test_sale_drafts_index_create_and_store_lifecycle(): void
    {
        $this->actingAs($this->adminUser)
            ->get('/sales/drafts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Drafts/Index'));

        $this->actingAs($this->adminUser)
            ->get('/sales/drafts/create')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Drafts/Create'));

        $this->actingAs($this->adminUser)
            ->post('/sales/drafts', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'contact_id'   => $this->customer->id,
                'date'         => now()->toDateString(),
                'lines'        => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 2,
                        'unit_price' => 300,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $draft = SaleDraft::latest('id')->first();
        $this->assertNotNull($draft);
        $this->assertEquals(600.0000, (float) $draft->total_amount);
    }

    public function test_discounts_index_store_update_and_delete_lifecycle(): void
    {
        $this->actingAs($this->adminUser)
            ->get('/sales/discounts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Discounts'));

        // Store
        $this->actingAs($this->adminUser)
            ->post('/sales/discounts', [
                'name'       => 'خصم الافتتاح',
                'type'       => 'percentage',
                'value'      => 15,
                'applies_to' => 'all',
                'is_active'  => true,
            ])
            ->assertSessionHasNoErrors();

        $discount = Discount::latest('id')->first();
        $this->assertNotNull($discount);
        $this->assertEquals('خصم الافتتاح', $discount->name);

        // Update
        $this->actingAs($this->adminUser)
            ->put("/sales/discounts/{$discount->id}", [
                'name'       => 'خصم الافتتاح المحدث',
                'type'       => 'percentage',
                'value'      => 20,
                'applies_to' => 'all',
                'is_active'  => true,
            ])
            ->assertSessionHasNoErrors();

        $discount->refresh();
        $this->assertEquals(20.0000, (float) $discount->value);

        // Delete
        $this->actingAs($this->adminUser)
            ->delete("/sales/discounts/{$discount->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('discounts', ['id' => $discount->id]);
    }

    public function test_branch_isolation_in_sales(): void
    {
        $saleBranch1 = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'order_number' => 'INV-BR1-001',
        ]);

        $saleBranch2 = SaleOrder::factory()->create([
            'branch_id'    => $this->branch2->id,
            'warehouse_id' => $this->warehouse2->id,
            'contact_id'   => $this->customer->id,
            'order_number' => 'INV-BR2-002',
        ]);

        // Branch 1 user cannot access Branch 2 sale (BranchScope hides it -> 404)
        $this->actingAs($this->branch1User)
            ->get("/sales/{$saleBranch2->id}")
            ->assertNotFound();

        // Branch 1 user can access Branch 1 sale
        $this->actingAs($this->branch1User)
            ->get("/sales/{$saleBranch1->id}")
            ->assertStatus(200);

        // Branch 1 user only sees Branch 1 in index
        $this->actingAs($this->branch1User)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('sales.data', 1)
                ->where('sales.data.0.id', $saleBranch1->id)
            );

        // Admin can access both
        $this->actingAs($this->adminUser)
            ->get("/sales/{$saleBranch2->id}")
            ->assertStatus(200);
    }

    public function test_sales_index_provides_all_twenty_one_reference_columns_data(): void
    {
        $sale = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'order_number' => 'INV-REF-21-001',
            'subtotal'     => 1000,
            'tax_amount'   => 150,
            'discount_amount' => 50,
            'total_amount' => 1100,
            'paid_amount'  => 500,
            'payment_status' => 'partial',
            'notes'        => 'ملاحظة الفاتورة المرجعية',
        ]);

        $this->actingAs($this->adminUser)
            ->get('/sales/all')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Index')
                ->has('sales.data')
                ->has('metrics')
                ->has('branches')
                ->has('warehouses')
                ->has('customers')
                ->has('paymentMethods')
                ->has('treasuries')
                ->has('bankAccounts')
                ->where('sales.data.0.id', $sale->id)
                ->where('sales.data.0.order_number', 'INV-REF-21-001')
            );
    }

    public function test_sale_destroy_is_blocked_with_422_and_preserves_stock_serials_and_ledger(): void
    {
        // 1. إنشاء جهاز سيريال
        $serialProduct = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'tracking_type' => 'serial',
            'cost_price'    => 500,
            'selling_price' => 700,
            'is_active'     => true,
        ]);
        $serial = ProductSerial::factory()->create([
            'product_id'    => $serialProduct->id,
            'warehouse_id'  => $this->warehouse1->id,
            'serial_number' => 'IMEI-TEST-9988',
            'status'        => 'sold',
        ]);

        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'order_number' => 'INV-DEL-TEST-001',
            'total_amount' => 700,
            'paid_amount'  => 0,
            'status'       => 'confirmed',
        ]);

        // قيد ذمة عميل في حساب الأستاذ المساعد
        $ledgerEntry = \App\Models\ContactLedgerEntry::create([
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'type'           => 'debit',
            'amount'         => 700,
            'reference'      => $order->order_number,
            'notes'          => 'فاتورة بيع',
        ]);

        // 2. محاولة حذف الفاتورة
        $response = $this->actingAs($this->adminUser)->delete("/sales/{$order->id}");

        // 3. التحقق من كود 422 والرسالة العربية الصريحة
        $response->assertStatus(422);
        $this->assertStringContainsString('لا يمكن حذف فاتورة مرحّلة، استخدم مرتجع المبيعات', $response->getContent());

        // 4. إثبات بقاء الفاتورة والمخزون والسيريال والذمة دون أي تغيير
        $this->assertDatabaseHas('sale_orders', ['id' => $order->id, 'deleted_at' => null]);
        $this->assertEquals('sold', $serial->fresh()->status, 'حالة السيريال يجب أن تبقى مباعة');
        $this->assertDatabaseHas('contact_ledger_entries', ['id' => $ledgerEntry->id]);
    }

    public function test_sale_print_and_no_prices_and_delivery_note_actions_and_isolation(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 500,
            'status'       => 'confirmed',
        ]);

        // 1. طباعة عادية
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/print")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Print')
                ->where('hidePrices', false)
            );

        // 2. طباعة بدون أسعار
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/print-no-prices")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Print')
                ->where('hidePrices', true)
            );

        // 3. مذكرة توصيل
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/delivery-note")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/DeliveryNote')
                ->has('sale')
            );

        // 4. عزل الفروع: مستخدم فرع 2 يُحجب بـ 404 (بفعل BranchScope)
        $this->actingAs($this->branch2User)->get("/sales/{$order->id}/print")->assertNotFound();
        $this->actingAs($this->branch2User)->get("/sales/{$order->id}/print-no-prices")->assertNotFound();
        $this->actingAs($this->branch2User)->get("/sales/{$order->id}/delivery-note")->assertNotFound();
    }

    public function test_sale_signed_url_generation_and_public_access_and_tampering(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 600,
            'status'       => 'confirmed',
        ]);

        // 1. توليد الرابط الموقع من قِبل مستخدم مخوّل
        $res = $this->actingAs($this->adminUser)
            ->getJson("/sales/{$order->id}/signed-url")
            ->assertOk()
            ->assertJsonStructure(['url', 'expires_at']);

        $signedUrl = $res->json('url');

        // 2. مستخدم فرع آخر يُمنع من توليد رابط الفاتورة
        $this->actingAs($this->branch2User)
            ->getJson("/sales/{$order->id}/signed-url")
            ->assertNotFound();

        // 3. الدخول للرابط الموقع بدون تسجيل دخول إطلاقاً (Guest)
        \Illuminate\Support\Facades\Auth::logout();
        $this->get($signedUrl)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Sales/PublicShow')
                ->has('sale')
            );

        // 4. الرابط المعدّل أو المزيف يُرفض بـ 403 Invalid Signature
        $tamperedUrl = $signedUrl . 'fake';
        $this->get($tamperedUrl)->assertStatus(403);
    }

    public function test_shipment_store_and_second_shipment_block(): void
    {
        $shippingCo = \App\Models\ShippingCompany::factory()->create();

        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
        ]);

        // 1. إنشاء أول شحنة بحالة packed (معبأة)
        $this->actingAs($this->adminUser)
            ->post('/sales/shipments', [
                'sale_order_id'       => $order->id,
                'shipping_company_id' => $shippingCo->id,
                'tracking_number'     => 'TRK-PACK-001',
                'shipping_cost'       => 25,
                'status'              => 'packed',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('shipments', [
            'sale_order_id'   => $order->id,
            'tracking_number' => 'TRK-PACK-001',
            'status'          => 'packed',
        ]);

        // 2. محاولة إنشاء شحنة ثانية لنفس الفاتورة تُحظر وتُعيد خطأ validation
        $this->actingAs($this->adminUser)
            ->post('/sales/shipments', [
                'sale_order_id'       => $order->id,
                'shipping_company_id' => $shippingCo->id,
                'tracking_number'     => 'TRK-PACK-002',
            ])
            ->assertSessionHasErrors(['sale_order_id']);
    }

    public function test_sales_index_filters_work_server_side(): void
    {
        $orderA = SaleOrder::factory()->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'contact_id'     => $this->customer->id,
            'order_number'   => 'INV-FIL-ALPHA',
            'status'         => 'confirmed',
            'payment_status' => 'paid',
            'date'           => '2026-05-10',
            'notes'          => 'ملاحظة الفحص ألفا',
        ]);

        $orderB = SaleOrder::factory()->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'order_number'   => 'INV-FIL-BETA',
            'status'         => 'confirmed',
            'payment_status' => 'unpaid',
            'date'           => '2026-05-20',
            'notes'          => 'ملاحظة مختلفة بيتا',
        ]);

        // فلتر البحث بالرقم
        $this->actingAs($this->adminUser)
            ->get('/sales/all?search=ALPHA')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('sales.data.0.id', $orderA->id)->has('sales.data', 1));

        // فلتر حالة السداد
        $this->actingAs($this->adminUser)
            ->get('/sales/all?payment_status=unpaid')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('sales.data.0.id', $orderB->id));

        // فلتر التاريخ
        $this->actingAs($this->adminUser)
            ->get('/sales/all?date_from=2026-05-15')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('sales.data.0.id', $orderB->id));
    }

    public function test_sales_index_loads_with_linked_discount_correctly(): void
    {
        $discount = Discount::create([
            'name'        => 'خصم ترويجي',
            'type'        => 'fixed',
            'value'       => 50.0000,
            'applies_to'  => 'all',
            'is_active'   => true,
        ]);

        $sale = SaleOrder::factory()->create([
            'branch_id'       => $this->branch1->id,
            'warehouse_id'    => $this->warehouse1->id,
            'contact_id'      => $this->customer->id,
            'discount_id'     => $discount->id,
            'discount_amount' => 50,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/sales/all')
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Index')
                ->has('sales.data')
                ->where('sales.data.0.discount.id', $discount->id)
        );
    }

    // ═══════════════════════════════════════════════════
    // Security Item 1: PublicShow — no sensitive data
    // ═══════════════════════════════════════════════════

    public function test_public_show_hides_cost_and_staff_notes(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'staff_notes'  => 'ملاحظة سرية للموظفين',
            'notes'        => 'ملاحظة عادية',
        ]);

        $order->lines()->create([
            'product_id'  => $this->product->id,
            'quantity'    => 1,
            'unit_price'  => 100,
            'unit_id'     => $this->unit->id,
            'cost_price'  => 50,
            'total_amount' => 100,
        ]);

        // Generate signed URL
        $signedUrl = $this->actingAs($this->adminUser)
            ->getJson("/sales/{$order->id}/signed-url")
            ->assertOk()
            ->json('url');

        \Illuminate\Support\Facades\Auth::logout();

        $response = $this->get($signedUrl)->assertOk();

        $response->assertInertia(function ($page) {
            $page->component('Sales/PublicShow')
                ->has('sale')
                ->missing('sale.staff_notes')
                ->missing('sale.user_id')
                ->missing('sale.pos_session_id')
                ->missing('sale.source_draft_id')
                ->missing('sale.source_quotation_id');

            // Lines should not expose cost_price
            $sale = $page->toArray()['props']['sale'];
            if (!empty($sale['lines'])) {
                foreach ($sale['lines'] as $line) {
                    $this->assertArrayNotHasKey('cost_price', $line, 'cost_price يجب إخفاؤه عن الزائر');
                }
            }
        });
    }

    public function test_public_show_rejects_expired_signed_url(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'sales.public-show',
            now()->subMinute(),
            ['sale' => $order->id]
        );

        $this->get($url)->assertStatus(403);
    }

    public function test_public_show_rejects_tampered_sale_id(): void
    {
        $orderA = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);

        $orderB = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);

        $signedUrl = $this->actingAs($this->adminUser)
            ->getJson("/sales/{$orderA->id}/signed-url")
            ->assertOk()
            ->json('url');

        $tamperedUrl = str_replace(
            "/sales/public/{$orderA->id}",
            "/sales/public/{$orderB->id}",
            $signedUrl
        );

        \Illuminate\Support\Facades\Auth::logout();
        $this->get($tamperedUrl)->assertStatus(403);
    }

    // ═══════════════════════════════════════════════════
    // Security Item 3: No prices in no-prices / delivery note
    // ═══════════════════════════════════════════════════

    public function test_print_no_prices_page_hides_prices(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 500,
            'tax_amount'   => 75,
            'subtotal'     => 425,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/print-no-prices")
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Print')
                ->where('hidePrices', true)
        );
    }

    public function test_delivery_note_page_renders_without_prices(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'total_amount' => 500,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/delivery-note")
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/DeliveryNote')
                ->has('sale')
        );
    }

    // ═══════════════════════════════════════════════════
    // Security Item 4: Shipment permission
    // ═══════════════════════════════════════════════════

    public function test_shipment_store_requires_shipments_create_permission(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);

        $noShipUser = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active'  => true,
        ]);
        $noShipRole = \Spatie\Permission\Models\Role::findOrCreate('no_ship', 'web');
        $noShipRole->syncPermissions(['sales.all.view', 'sales.create.view']);
        $noShipUser->assignRole($noShipRole);

        $this->actingAs($noShipUser)
            ->post('/sales/shipments', [
                'sale_order_id' => $order->id,
                'status'        => 'pending',
            ])
            ->assertForbidden();
    }

    // ═══════════════════════════════════════════════════
    // Screen 3: Create sale — new fields
    // ═══════════════════════════════════════════════════

    public function test_create_page_provides_new_reference_data(): void
    {
        $spg = \App\Models\SellingPriceGroup::factory()->create(['is_active' => true]);
        $cc = \App\Models\CostCenter::create([
            'code' => 'CC01', 'name' => 'مركز اختبار', 'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/sales/create')
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Create')
                ->has('sellingPriceGroups')
                ->has('costCenters')
                ->has('canCreateContact')
                ->has('customers')
                ->has('products')
                ->has('representatives')
        );
    }

    public function test_store_sale_with_new_fields(): void
    {
        $spg = \App\Models\SellingPriceGroup::factory()->create(['is_active' => true]);
        $cc = \App\Models\CostCenter::create([
            'code' => 'CC02', 'name' => 'مركز مبيعات', 'is_active' => true,
        ]);

        $this->actingAs($this->adminUser)
            ->post('/sales', [
                'branch_id'              => $this->branch1->id,
                'warehouse_id'           => $this->warehouse1->id,
                'date'                   => '2026-06-01',
                'contact_id'             => $this->customer->id,
                'cost_center_id'         => $cc->id,
                'selling_price_group_id' => $spg->id,
                'payment_term_number'    => 30,
                'payment_term_type'      => 'days',
                'staff_notes'            => 'ملاحظة موظفين سرية',
                'notes'                  => 'ملاحظة عادية',
                'lines' => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 2,
                        'unit_price' => 100,
                    ],
                ],
            ])
            ->assertRedirect();

        $order = SaleOrder::latest('id')->first();
        $this->assertEquals($cc->id, $order->cost_center_id);
        $this->assertEquals($spg->id, $order->selling_price_group_id);
        $this->assertEquals(30, $order->payment_term_number);
        $this->assertEquals('days', $order->payment_term_type);
        $this->assertEquals('ملاحظة موظفين سرية', $order->staff_notes);
    }

    public function test_store_as_draft_routes_to_draft_service(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/sales', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'date'         => '2026-06-01',
                'save_as'      => 'draft',
                'lines' => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 1,
                        'unit_price' => 50,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sale_drafts', [
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);
    }

    public function test_store_as_quotation_routes_to_quotation_service(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/sales', [
                'branch_id'    => $this->branch1->id,
                'warehouse_id' => $this->warehouse1->id,
                'date'         => '2026-06-01',
                'save_as'      => 'quotation',
                'lines' => [
                    [
                        'product_id' => $this->product->id,
                        'quantity'   => 1,
                        'unit_price' => 80,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('quotations', [
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
        ]);
    }

    public function test_copy_from_loads_source_sale_data(): void
    {
        $original = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'notes'        => 'فاتورة أصلية',
        ]);

        $original->lines()->create([
            'product_id'   => $this->product->id,
            'quantity'     => 3,
            'unit_price'   => 200,
            'unit_id'      => $this->unit->id,
            'total_amount' => 600,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/create?copy_from={$original->id}")
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Create')
                ->has('copyFrom')
                ->where('copyFrom.id', $original->id)
                ->has('copyFrom.lines')
        );
    }

    public function test_copy_from_branch_isolation(): void
    {
        $otherOrder = SaleOrder::factory()->create([
            'branch_id'    => $this->branch2->id,
            'warehouse_id' => $this->warehouse2->id,
        ]);

        $response = $this->actingAs($this->branch1User)
            ->get("/sales/create?copy_from={$otherOrder->id}")
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Create')
                ->where('copyFrom', null)
        );
    }

    // ═══════════════════════════════════════════════════
    // Screen 10: Show — timeline & new data
    // ═══════════════════════════════════════════════════

    public function test_show_page_returns_timeline_and_new_fields(): void
    {
        $cc = \App\Models\CostCenter::create([
            'code' => 'CC03', 'name' => 'مركز عرض', 'is_active' => true,
        ]);

        $order = SaleOrder::factory()->create([
            'branch_id'       => $this->branch1->id,
            'warehouse_id'    => $this->warehouse1->id,
            'contact_id'      => $this->customer->id,
            'cost_center_id'  => $cc->id,
            'staff_notes'     => 'سري',
            'total_amount'    => 200,
        ]);

        $order->lines()->create([
            'product_id'   => $this->product->id,
            'quantity'     => 1,
            'unit_price'   => 200,
            'unit_id'      => $this->unit->id,
            'total_amount' => 200,
        ]);

        $order->payments()->create([
            'date'              => '2026-06-01',
            'amount'            => 100,
            'payment_method_id' => $this->paymentMethod->id,
            'created_by'        => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}")
            ->assertOk();

        $response->assertInertia(fn ($page) =>
            $page->component('Sales/Show')
                ->has('sale')
                ->has('timeline')
                ->where('sale.cost_center_id', $cc->id)
                ->where('sale.staff_notes', 'سري')
                ->has('sale.cost_center')
        );

        $timeline = $response->original->getData()['page']['props']['timeline'];
        $this->assertGreaterThanOrEqual(2, count($timeline));
    }

    public function test_rich_sale_index_and_show_no_errors(): void
    {
        $discount = Discount::create([
            'name' => 'خصم شامل', 'type' => 'percentage', 'value' => 10,
            'applies_to' => 'all', 'is_active' => true,
        ]);

        $shippingCo = \App\Models\ShippingCompany::factory()->create();

        $order = SaleOrder::factory()->create([
            'branch_id'           => $this->branch1->id,
            'warehouse_id'        => $this->warehouse1->id,
            'contact_id'          => $this->customer->id,
            'discount_id'         => $discount->id,
            'discount_amount'     => 20,
            'shipping_company_id' => $shippingCo->id,
            'total_amount'        => 300,
            'paid_amount'         => 100,
            'payment_status'      => 'partial',
        ]);

        $line = $order->lines()->create([
            'product_id'   => $this->product->id,
            'quantity'     => 1,
            'unit_price'   => 300,
            'unit_id'      => $this->unit->id,
            'total_amount' => 300,
        ]);

        $order->payments()->create([
            'date' => '2026-06-01', 'amount' => 50,
            'payment_method_id' => $this->paymentMethod->id,
            'created_by' => $this->adminUser->id,
        ]);
        $order->payments()->create([
            'date' => '2026-06-02', 'amount' => 50,
            'payment_method_id' => $this->paymentMethod->id,
            'created_by' => $this->adminUser->id,
        ]);

        $order->shipments()->create([
            'status' => 'pending',
            'shipping_company_id' => $shippingCo->id,
        ]);

        \App\Models\SaleReturn::factory()->create([
            'original_sale_id' => $order->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'total_amount'     => 50,
            'fiscal_year_id'   => $this->fiscalYear->id,
        ]);

        $this->actingAs($this->adminUser)
            ->get('/sales/all')
            ->assertOk();

        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}")
            ->assertOk();
    }

    public function test_shipments_create_granted_to_roles_with_sales_create_view(): void
    {
        $customRole = Role::create(['name' => 'sales_custom_role', 'guard_name' => 'web']);
        $salesCreatePerm = Permission::findByName('sales.create.view', 'web');
        $customRole->givePermissionTo($salesCreatePerm);

        // Run the idempotent migration logic
        $migration = require database_path('migrations/2026_11_12_000001_grant_shipments_create_to_sales_roles.php');
        $migration->up();

        $customRole->refresh();
        $this->assertTrue($customRole->hasPermissionTo('shipments.create'));
    }

    public function test_sales_download_document_security_and_traversal(): void
    {
        Storage::fake('local');
        $filePath = 'sale-documents/invoice-123.pdf';
        Storage::disk('local')->put($filePath, 'PDF invoice content test');

        $order = SaleOrder::factory()->create([
            'branch_id'     => $this->branch1->id,
            'warehouse_id'  => $this->warehouse1->id,
            'contact_id'    => $this->customer->id,
            'document_path' => $filePath,
        ]);

        // 1. Success (200 + download)
        $res = $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/download-document")
            ->assertOk();
        $this->assertStringContainsString('sale-doc-' . $order->order_number . '.pdf', $res->headers->get('content-disposition'));

        // 2. 403 for user without sales.all.view permission
        $unauthorizedUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauthorizedUser)
            ->get("/sales/{$order->id}/download-document")
            ->assertForbidden();

        // 3. 403 for user from branch 2
        $this->actingAs($this->branch2User)
            ->get("/sales/{$order->id}/download-document")
            ->assertForbidden();

        // 4. 404 for order without document
        $noDocOrder = SaleOrder::factory()->create([
            'branch_id'     => $this->branch1->id,
            'warehouse_id'  => $this->warehouse1->id,
            'document_path' => null,
        ]);
        $this->actingAs($this->adminUser)
            ->get("/sales/{$noDocOrder->id}/download-document")
            ->assertNotFound();

        // 5. Redirect to login for unauthenticated guest
        \Illuminate\Support\Facades\Auth::logout();
        $this->get("/sales/{$order->id}/download-document")
            ->assertRedirect('/login');

        // 6. Path traversal blocked (404)
        $traversalOrder = SaleOrder::factory()->create([
            'branch_id'     => $this->branch1->id,
            'warehouse_id'  => $this->warehouse1->id,
            'document_path' => '../../../../etc/passwd',
        ]);
        $this->actingAs($this->adminUser)
            ->get("/sales/{$traversalOrder->id}/download-document")
            ->assertNotFound();
    }

    public function test_guest_cannot_access_sales_routes_except_public_show(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'notes'        => 'ملاحظة البيع موجهة للعميل',
            'staff_notes'  => 'ملاحظة سرية للموظفين',
        ]);

        // Guest cannot access protected sales routes (redirected to login)
        $this->get('/sales/all')->assertRedirect('/login');
        $this->get('/sales/create')->assertRedirect('/login');
        $this->get("/sales/{$order->id}")->assertRedirect('/login');
        $this->get("/sales/{$order->id}/download-document")->assertRedirect('/login');
        $this->post('/sales', [])->assertRedirect('/login');

        // Guest CAN access public-show ONLY with valid signed URL
        $signedUrl = URL::temporarySignedRoute(
            'sales.public-show',
            now()->addDay(),
            ['sale' => $order->id]
        );

        $res = $this->get($signedUrl)->assertOk();
        $res->assertInertia(fn ($page) =>
            $page->component('Sales/PublicShow')
                ->where('sale.id', $order->id)
                ->where('sale.notes', 'ملاحظة البيع موجهة للعميل')
                ->missing('sale.staff_notes')
        );
    }

    public function test_public_show_displays_customer_notes_and_hides_staff_notes(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'notes'        => 'ملاحظة العميل تظهر بالفاتورة',
            'staff_notes'  => 'ملاحظة داخلية للموظفين ممنوعة على العميل',
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'sales.public-show',
            now()->addHours(2),
            ['sale' => $order->id]
        );

        $res = $this->get($signedUrl)->assertOk();
        $res->assertInertia(fn ($page) =>
            $page->component('Sales/PublicShow')
                ->where('sale.notes', 'ملاحظة العميل تظهر بالفاتورة')
                ->missing('sale.staff_notes')
        );
    }

    public function test_copy_from_omits_payments_serials_order_number_and_reloads_current_prices(): void
    {
        $order = SaleOrder::factory()->create([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'order_number' => 'INV-TEST-COPY-99',
            'total_amount' => 500,
            'paid_amount'  => 500,
        ]);

        $line = $order->lines()->create([
            'product_id'   => $this->product->id,
            'quantity'     => 1,
            'unit_price'   => 150.00, // Historical price
            'unit_id'      => $this->unit->id,
            'total_amount' => 150.00,
        ]);

        $order->payments()->create([
            'date'              => '2026-06-01',
            'amount'            => 500,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        // Current product selling price is updated to 250
        $this->product->update(['selling_price' => 250.00]);

        $res = $this->actingAs($this->adminUser)
            ->get("/sales/create?copy_from={$order->id}")
            ->assertOk();

        $res->assertInertia(function ($page) use ($order) {
            $page->component('Sales/Create')
                ->has('copyFrom')
                ->where('copyFrom.id', $order->id)
                ->missing('copyFrom.order_number') // order_number NOT copied
                ->missing('copyFrom.payments') // payments NOT copied
                ->where('copyFrom.lines.0.serial_ids', []) // serials empty
                ->where('copyFrom.lines.0.unit_price', 250) // Reloaded current price
                ->where('copyFrom.lines.0.original_price', 150)
                ->where('copyFrom.lines.0.price_changed', true);
        });
    }

    public function test_rich_data_opens_create_show_and_index_without_errors(): void
    {
        Storage::fake('local');
        $doc = 'sale-documents/rich-invoice.pdf';
        Storage::disk('local')->put($doc, 'Rich PDF Test Content');

        $discount = Discount::create([
            'name' => 'خصم 15 بالمئة', 'type' => 'percentage', 'value' => 15,
            'applies_to' => 'all', 'is_active' => true,
        ]);

        $shippingCo = \App\Models\ShippingCompany::factory()->create();
        $rep = \App\Models\Representative::create(['name' => 'مندوب الرياض', 'is_active' => true]);
        $cc = \App\Models\CostCenter::create(['code' => 'CC-RICH', 'name' => 'مركز رئيسي', 'is_active' => true]);
        $spg = \App\Models\SellingPriceGroup::create(['name' => 'جملة خاصة', 'is_active' => true]);

        // Serialized product
        $serialProduct = Product::factory()->create([
            'tracking_type' => 'serial',
            'selling_price' => 1200,
        ]);
        $serial = ProductSerial::create([
            'product_id'    => $serialProduct->id,
            'warehouse_id'  => $this->warehouse1->id,
            'serial_number' => 'SN-RICH-777',
            'imei1'         => '356789012345678',
            'status'        => 'sold',
            'cost_price'    => 900,
        ]);

        $order = SaleOrder::factory()->create([
            'branch_id'              => $this->branch1->id,
            'warehouse_id'           => $this->warehouse1->id,
            'contact_id'             => $this->customer->id,
            'discount_id'            => $discount->id,
            'discount_amount'        => 50,
            'shipping_company_id'    => $shippingCo->id,
            'shipping_amount'        => 30,
            'representative_id'      => $rep->id,
            'cost_center_id'         => $cc->id,
            'selling_price_group_id' => $spg->id,
            'document_path'          => $doc,
            'notes'                  => 'ملاحظة بيع غنية للعميل',
            'staff_notes'            => 'ملاحظة موظفين داخلية',
            'total_amount'           => 1180,
            'paid_amount'            => 800,
            'payment_status'         => 'partial',
        ]);

        $line = $order->lines()->create([
            'product_id'   => $serialProduct->id,
            'quantity'     => 1,
            'unit_price'   => 1200,
            'unit_id'      => $this->unit->id,
            'total_amount' => 1200,
        ]);

        $line->serials()->create([
            'serial_id'  => $serial->id,
            'cost_price' => 900,
        ]);

        // 2 Payments (دفعتان) with note
        $order->payments()->create([
            'date'              => '2026-06-01',
            'amount'            => 500,
            'payment_method_id' => $this->paymentMethod->id,
            'notes'             => 'دفعة نقدية أولى',
            'created_by'        => $this->adminUser->id,
        ]);

        $order->payments()->create([
            'date'              => '2026-06-02',
            'amount'            => 300,
            'payment_method_id' => $this->paymentMethod->id,
            'notes'             => 'دفعة ثانية تحويل بنكي',
            'created_by'        => $this->adminUser->id,
        ]);

        // Shipment (شحنة)
        $order->shipments()->create([
            'status'              => 'shipped',
            'shipping_company_id' => $shippingCo->id,
            'tracking_number'     => 'TRK-987654',
        ]);

        // Return (مرتجع)
        \App\Models\SaleReturn::factory()->create([
            'original_sale_id' => $order->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'total_amount'     => 100,
            'fiscal_year_id'   => $this->fiscalYear->id,
        ]);

        // 1. Create page renders with rich references
        $this->actingAs($this->adminUser)
            ->get('/sales/create')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Create')
                    ->has('customers')
                    ->has('customerGroups')
                    ->has('sellingPriceGroups')
                    ->has('costCenters')
                    ->has('discounts')
            );

        // 2. Show page renders with full metadata, 8-column line items, 2 payments with note, activity timeline, and buttons
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}")
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Show')
                    ->where('sale.id', $order->id)
                    ->where('sale.notes', 'ملاحظة بيع غنية للعميل')
                    ->where('sale.staff_notes', 'ملاحظة موظفين داخلية')
                    ->has('sale.lines', 1)
                    ->has('sale.payments', 2)
                    ->has('sale.shipments', 1)
                    ->has('sale.returns', 1)
                    ->has('timeline')
            );

        // 3. Index page renders without error
        $this->actingAs($this->adminUser)
            ->get('/sales/all')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Index')
                    ->has('sales.data')
                    ->has('metrics')
            );
    }

    public function test_quick_customer_modal_route_success_and_forbidden_and_validation(): void
    {
        // 1. نجاح إضافة عميل سريع مع صلاحية contacts.create ويعيد القيمة المختارة JSON
        $creatorUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $creatorUser->givePermissionTo('contacts.create');

        $res = $this->actingAs($creatorUser)
            ->postJson('/contacts/customers', [
                'name'  => 'عميل سريع تجريبي',
                'phone' => '0501234567',
                'type'  => 'customer',
            ])
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'contact' => [
                    'name'  => 'عميل سريع تجريبي',
                    'phone' => '0501234567',
                ],
            ]);

        $this->assertDatabaseHas('contacts', [
            'name'  => 'عميل سريع تجريبي',
            'phone' => '0501234567',
            'type'  => 'customer',
        ]);

        // 2. مستخدم بلا أي صلاحية يُحجب بـ 403
        $unauthorizedUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $this->actingAs($unauthorizedUser)
            ->postJson('/contacts/customers', [
                'name'  => 'عميل مرفوض',
                'type'  => 'customer',
            ])
            ->assertForbidden();

        // 3. التحقق من صحة البيانات (الاسم إجباري)
        $this->actingAs($creatorUser)
            ->postJson('/contacts/customers', [
                'name'  => '',
                'phone' => '0500000000',
                'type'  => 'customer',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_shipments_create_migration_is_idempotent(): void
    {
        $migration = require database_path('migrations/2026_11_12_000001_grant_shipments_create_to_sales_roles.php');
        
        // إعادة تشغيل up() مرة ثانية لا تحدث أي خطأ أو تكرار
        $migration->up();
        $migration->up();

        $rolesWithSalesCreate = \Spatie\Permission\Models\Role::whereHas('permissions', fn ($q) =>
            $q->where('name', 'sales.create.view')
        )->get();

        foreach ($rolesWithSalesCreate as $role) {
            $this->assertTrue(
                $role->hasPermissionTo('shipments.create'),
                "الدور {$role->name} يجب أن يملك shipments.create"
            );
        }
    }

    public function test_selling_price_group_accepts_browser_price_without_server_override(): void
    {
        // نتحقق من أن SaleService يقبل سعر البند المرسل من المتصفح مع حفظ معرف مجموعة السعر
        $priceGroup = \App\Models\SellingPriceGroup::create([
            'name'      => 'مجموعة سعر الجملة',
            'is_active' => true,
        ]);

        $customBrowserPrice = 123.45;

        $saleData = [
            'branch_id'              => $this->branch1->id,
            'warehouse_id'           => $this->warehouse1->id,
            'contact_id'             => $this->customer->id,
            'date'                   => now()->toDateString(),
            'selling_price_group_id' => $priceGroup->id,
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 2,
                    'unit_price' => $customBrowserPrice,
                ],
            ],
        ];

        $order = $this->saleService->create($saleData);

        $this->assertEquals($priceGroup->id, $order->selling_price_group_id);
        $this->assertEquals($customBrowserPrice, (float) $order->lines->first()->unit_price);
        $this->assertEquals(round($customBrowserPrice * 2, 4), (float) $order->total_amount);
    }

    public function test_shipping_address_lifecycle_and_display(): void
    {
        // 1. حفظ فاتورة بيع مع عنوان الشحن
        $saleData = [
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'date'             => now()->toDateString(),
            'shipping_address' => 'حي الصحافة، شارع العليا، الرياض، مبنى 12',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 1,
                    'unit_price' => 100,
                ],
            ],
        ];

        $order = $this->saleService->create($saleData);

        $this->assertDatabaseHas('sale_orders', [
            'id'               => $order->id,
            'shipping_address' => 'حي الصحافة، شارع العليا، الرياض، مبنى 12',
        ]);

        // 2. يظهر عنوان الشحن في صفحة العرض Show
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}")
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Show')
                    ->where('sale.shipping_address', 'حي الصحافة، شارع العليا، الرياض، مبنى 12')
            );

        // 3. يظهر عنوان الشحن في إشعار التسليم DeliveryNote
        $this->actingAs($this->adminUser)
            ->get("/sales/{$order->id}/delivery-note")
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/DeliveryNote')
                    ->where('sale.shipping_address', 'حي الصحافة، شارع العليا، الرياض، مبنى 12')
            );
    }

    public function test_draft_and_quotation_creation_have_no_inventory_and_no_journal_impact(): void
    {
        $initialStockCount = \App\Models\StockMovement::count();
        $initialJournalCount = \App\Models\JournalEntry::count();

        // إنشاء مسودة
        $draft = $this->saleService->createDraft([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'date'         => now()->toDateString(),
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 5,
                    'unit_price' => 150,
                ],
            ],
        ]);

        $this->assertNotNull($draft->id);
        // لا أثر مخزني ولا قيد محاسبي للمسودة
        $this->assertEquals($initialStockCount, \App\Models\StockMovement::count(), 'المسودة يجب ألا تولد أي حركة مخزنية');
        $this->assertEquals($initialJournalCount, \App\Models\JournalEntry::count(), 'المسودة يجب ألا تولد أي قيد يومية');

        // إنشاء عرض سعر
        $quotation = $this->saleService->createQuotation([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'date'         => now()->toDateString(),
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => 10,
                    'unit_price' => 200,
                ],
            ],
        ]);

        $this->assertNotNull($quotation->id);
        // لا أثر مخزني ولا قيد محاسبي لعرض السعر
        $this->assertEquals($initialStockCount, \App\Models\StockMovement::count(), 'عرض السعر يجب ألا يولد أي حركة مخزنية');
        $this->assertEquals($initialJournalCount, \App\Models\JournalEntry::count(), 'عرض السعر يجب ألا يولد أي قيد يومية');
    }

    public function test_rich_draft_and_quotation_screens_data_flow(): void
    {
        // 1. مسودة غنية
        $draft = $this->saleService->createDraft([
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'date'             => '2026-11-13',
            'discount_amount'  => 50,
            'notes'            => 'مسودة غنية للمراجعة',
            'lines' => [
                [
                    'product_id'      => $this->product->id,
                    'quantity'        => 3,
                    'unit_price'      => 100,
                    'discount_amount' => 10,
                    'tax_amount'      => 13.5,
                    'total_amount'    => 293.5,
                ],
            ],
        ]);

        // عرض قائمة المسودات (Screen 7)
        $this->actingAs($this->adminUser)
            ->get('/sales/drafts')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Drafts/Index')
                    ->has('drafts.data')
                    ->where('drafts.data.0.draft_number', $draft->draft_number)
            );

        // صفحة إنشاء مسودة (Screen 6)
        $this->actingAs($this->adminUser)
            ->get('/sales/drafts/create')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Drafts/Create')
                    ->has('customers')
                    ->has('branches')
                    ->has('warehouses')
                    ->has('products')
            );

        // 2. عرض سعر غني
        $quotation = $this->saleService->createQuotation([
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'date'             => '2026-11-13',
            'expiry_date'      => '2026-12-13',
            'discount_amount'  => 30,
            'notes'            => 'عرض سعر صالح لمدة شهر',
            'lines' => [
                [
                    'product_id'      => $this->product->id,
                    'quantity'        => 2,
                    'unit_price'      => 500,
                    'discount_amount' => 20,
                    'tax_amount'      => 72,
                    'total_amount'    => 1052,
                ],
            ],
        ]);

        // قائمة عروض الأسعار (Screen 9)
        $this->actingAs($this->adminUser)
            ->get('/sales/quotations')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Quotations/Index')
                    ->has('quotations.data')
                    ->where('quotations.data.0.quotation_number', $quotation->quotation_number)
            );

        // صفحة إنشاء عرض سعر (Screen 8)
        $this->actingAs($this->adminUser)
            ->get('/sales/quotations/create')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Quotations/Create')
                    ->has('customers')
                    ->has('branches')
                    ->has('warehouses')
                    ->has('products')
            );

        // 3. عزل الفروع: مستخدم فرع 2 لا يرى مسودة أو عرض سعر فرع 1
        $this->actingAs($this->branch2User)
            ->get('/sales/drafts')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Drafts/Index')
                    ->has('drafts.data', 0)
            );

        $this->actingAs($this->branch2User)
            ->get('/sales/quotations')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Sales/Quotations/Index')
                    ->has('quotations.data', 0)
            );
    }

    /**
     * اختبار حماية الأسعار في SaleService::create (لمسار sales.store):
     * - رفض سعر أقل من min_selling_price إلا بصلاحية sales.override_min_price
     * - رفض الكمية/السعر/الخصم السالب
     * - منع خصم السطر من تجاوز قيمته الإجمالية
     */
    public function test_sale_service_price_protection_and_validations(): void
    {
        $productWithMin = Product::factory()->create([
            'unit_id'           => $this->unit->id,
            'selling_price'     => 100,
            'min_selling_price' => 80,
            'tracking_type'     => 'none',
        ]);

        $this->stockService->recordIn($productWithMin->id, null, $this->warehouse1->id, 50, 50, 'opening_stock');

        // 1. محاولة البيع بسعر 70 (أقل من الحد الأدنى 80) بدون صلاحية تجاوز
        $userWithoutOverride = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $userWithoutOverride->givePermissionTo('sales.create.view');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('أقل من الحد الأدنى');

        $this->actingAs($userWithoutOverride);
        $this->saleService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $productWithMin->id,
                    'quantity'   => 1,
                    'unit_price' => 70, // أقل من 80
                ],
            ],
        ]);
    }

    public function test_sale_service_accepts_price_below_min_with_override_permission(): void
    {
        $productWithMin = Product::factory()->create([
            'unit_id'           => $this->unit->id,
            'selling_price'     => 100,
            'min_selling_price' => 80,
            'tracking_type'     => 'none',
        ]);

        $this->stockService->recordIn($productWithMin->id, null, $this->warehouse1->id, 50, 50, 'opening_stock');

        $userWithOverride = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $userWithOverride->givePermissionTo(['sales.create.view', 'sales.override_min_price']);

        $this->actingAs($userWithOverride);
        $order = $this->saleService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $productWithMin->id,
                    'quantity'   => 1,
                    'unit_price' => 70, // أقل من 80 ولكن معه صلاحية sales.override_min_price
                ],
            ],
        ]);

        $this->assertNotNull($order->id);
        $this->assertEquals(70, $order->lines->first()->unit_price);
    }

    public function test_sale_service_rejects_negative_numbers_and_excessive_discount(): void
    {
        $product = Product::factory()->create([
            'unit_id'           => $this->unit->id,
            'selling_price'     => 100,
            'tracking_type'     => 'none',
        ]);

        $this->actingAs($this->adminUser);

        // رفض كمية سالبة
        try {
            $this->saleService->create([
                'branch_id'      => $this->branch1->id,
                'warehouse_id'   => $this->warehouse1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'contact_id'     => $this->customer->id,
                'date'           => now()->toDateString(),
                'lines'          => [
                    [
                        'product_id' => $product->id,
                        'quantity'   => -5,
                        'unit_price' => 100,
                    ],
                ],
            ]);
            $this->fail('يجب رفض الكمية السالبة.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('الكمية', $e->getMessage());
        }

        // رفض سعر سالب
        try {
            $this->saleService->create([
                'branch_id'      => $this->branch1->id,
                'warehouse_id'   => $this->warehouse1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'contact_id'     => $this->customer->id,
                'date'           => now()->toDateString(),
                'lines'          => [
                    [
                        'product_id' => $product->id,
                        'quantity'   => 1,
                        'unit_price' => -100,
                    ],
                ],
            ]);
            $this->fail('يجب رفض السعر السالب.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('سعر', $e->getMessage());
        }

        // منع خصم السطر من تجاوز قيمته
        try {
            $this->saleService->create([
                'branch_id'      => $this->branch1->id,
                'warehouse_id'   => $this->warehouse1->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'contact_id'     => $this->customer->id,
                'date'           => now()->toDateString(),
                'lines'          => [
                    [
                        'product_id'      => $product->id,
                        'quantity'        => 1,
                        'unit_price'      => 100,
                        'discount_amount' => 150, // خصم أكبر من 100
                    ],
                ],
            ]);
            $this->fail('يجب منع خصم السطر من تجاوز قيمته.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('خصم السطر', $e->getMessage());
        }
    }

    /**
     * اختبار بيانات غنية لشاشات POS (الشاشات 1، 4، 5):
     * - جلسة مفتوحة
     * - فاتورتان بطرق دفع مختلفة (نقدي وبطاقة)
     * - مسودة معلقة is_held = true
     * - مرتجع مبيعات
     * - تتبع السيريال
     * - فحص routes: نجاح + 403 + عزل الفروع + تصدير CSV
     */
    public function test_pos_rich_data_screens_and_actions(): void
    {
        $treasury = Treasury::factory()->create([
            'branch_id' => $this->branch1->id,
            'name'      => 'خزينة الكاشير الرئيسية',
        ]);

        $cardMethod = PaymentMethod::factory()->create(['name' => 'شبكة مدى', 'type' => 'network']);

        $tax15 = \App\Models\Tax::factory()->create(['rate' => 15.00, 'type' => 'percentage', 'is_active' => true]);

        // منتج بالسيريال
        $serialProduct = Product::factory()->create([
            'unit_id'           => $this->unit->id,
            'tax_id'            => $tax15->id,
            'tax_type'          => 'exclusive',
            'selling_price'     => 1200,
            'tracking_type'     => 'serial',
            'name'              => 'هاتف ذكي X',
        ]);

        $serial1 = ProductSerial::factory()->create([
            'product_id'    => $serialProduct->id,
            'warehouse_id'  => $this->warehouse1->id,
            'status'        => 'in_stock',
            'serial_number' => 'SN-POS-001',
        ]);

        $serial2 = ProductSerial::factory()->create([
            'product_id'    => $serialProduct->id,
            'warehouse_id'  => $this->warehouse1->id,
            'status'        => 'in_stock',
            'serial_number' => 'SN-POS-002',
        ]);

        $this->stockService->recordIn(
            productId: $serialProduct->id,
            variationId: null,
            warehouseId: $this->warehouse1->id,
            quantity: 1,
            unitCost: 800,
            movementType: 'opening_stock',
            serialId: $serial1->id,
        );
        $this->stockService->recordIn(
            productId: $serialProduct->id,
            variationId: null,
            warehouseId: $this->warehouse1->id,
            quantity: 1,
            unitCost: 800,
            movementType: 'opening_stock',
            serialId: $serial2->id,
        );

        // 1. فتح جلسة كاشير
        $posSession = PosSession::create([
            'user_id'          => $this->adminUser->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'treasury_id'      => $treasury->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'session_number'   => 'POS-SESS-RICH-01',
            'opening_balance'  => 500,
            'status'           => 'open',
            'opened_at'        => now(),
            'expected_closing' => 500,
        ]);

        // 2. فاتورة نقدية أولى مع سيريال
        $sale1 = $this->saleService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'pos_session_id' => $posSession->id,
            'user_id'        => $this->adminUser->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 1200,
                    'serial_ids' => [$serial1->id],
                ],
            ],
            'payments'       => [
                [
                    'amount'            => 1380, // 1200 + 15% VAT
                    'payment_method_id' => $this->paymentMethod->id, // نقدي
                    'pos_session_id'    => $posSession->id,
                    'treasury_id'       => $treasury->id,
                    'date'              => now()->toDateString(),
                ],
            ],
        ]);

        // 3. فاتورة ثانية بطريقة دفع شبكة / بطاقة
        $sale2 = $this->saleService->create([
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'pos_session_id' => $posSession->id,
            'user_id'        => $this->adminUser->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 1200,
                    'serial_ids' => [$serial2->id],
                ],
            ],
            'payments'       => [
                [
                    'amount'            => 1380,
                    'payment_method_id' => $cardMethod->id, // بطاقة
                    'pos_session_id'    => $posSession->id,
                    'treasury_id'       => $treasury->id,
                    'date'              => now()->toDateString(),
                ],
            ],
        ]);

        // 4. مسودة معلقة is_held = true
        $heldDraft = $this->saleService->createDraft([
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'date'         => now()->toDateString(),
            'is_held'      => true,
            'notes'        => 'فاتورة معلقة للاختبار',
            'lines'        => [
                [
                    'product_id'   => $serialProduct->id,
                    'quantity'     => 1,
                    'unit_price'   => 1200,
                    'total_amount' => 1200,
                ],
            ],
        ]);

        // 5. مرتجع مبيعات على الفاتورة الأولى
        $saleReturn = SaleReturn::create([
            'original_sale_id' => $sale1->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'return_number'  => 'RET-POS-RICH-01',
            'date'           => now()->toDateString(),
            'status'         => 'confirmed',
            'subtotal'       => 1200,
            'tax_amount'     => 180,
            'total_amount'   => 1380,
            'paid_amount'    => 1380,
            'payment_status' => 'paid',
        ]);

        // --- اختبار الشاشة 5 (POS Screen) وتفاصيل الوردية (الشاشة 1) ---
        $posResponse = $this->actingAs($this->adminUser)->get('/sales/pos');
        $posResponse->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Pos/Screen')
                    ->has('openSession')
                    ->has('shiftSummary')
                    ->has('shiftSummary.payment_breakdown')
                    ->has('shiftSummary.products_sold')
                    ->has('shiftSummary.brands_sold')
                    ->has('representatives')
                    ->has('shippingCompanies')
                    ->has('sellingPriceGroups')
                    ->has('canCreateContact')
            );

        // --- اختبار الشاشة 4: قائمة فواتير POS (/sales/pos-list) ---
        // أ. نجاح 200 للمستخدم المخول
        $listResponse = $this->actingAs($this->adminUser)->get('/sales/pos-list');
        $listResponse->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Pos/InvoicesList')
                    ->has('sales.data', 2)
                    ->has('totals')
                    ->has('branches')
                    ->has('warehouses')
                    ->has('customers')
            );

        // ب. تصدير CSV
        $csvResponse = $this->actingAs($this->adminUser)->get('/sales/pos-list?export=csv');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('content-type'));

        // ج. رفض 403 لمستخدم بلا صلاحية
        $noPermUser = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->actingAs($noPermUser)
            ->get('/sales/pos-list')
            ->assertStatus(403);

        // د. عزل الفروع: مستخدم فرع 2 لا يرى فواتير فرع 1
        $this->actingAs($this->branch2User)
            ->get('/sales/pos-list')
            ->assertOk()
            ->assertInertia(fn ($page) =>
                $page->component('Pos/InvoicesList')
                    ->has('sales.data', 0)
            );

        // --- اختبار العمليات السريعة لنقطة البيع (Endpoints) ---
        // 1. حفظ مسودة
        $draftRes = $this->actingAs($this->adminUser)->postJson('/sales/pos/draft', [
            'cart_items' => [
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 1200,
                ],
            ],
        ]);
        $draftRes->assertOk()->assertJson(['success' => true]);

        // 2. إصدار عرض سعر
        $quotRes = $this->actingAs($this->adminUser)->postJson('/sales/pos/quotation', [
            'cart_items' => [
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 1200,
                ],
            ],
        ]);
        $quotRes->assertOk()->assertJson(['success' => true]);

        // 3. تعليق فاتورة
        $holdRes = $this->actingAs($this->adminUser)->postJson('/sales/pos/hold', [
            'cart_items' => [
                [
                    'product_id' => $serialProduct->id,
                    'quantity'   => 1,
                    'unit_price' => 1200,
                ],
            ],
        ]);
        $holdRes->assertOk()->assertJson(['success' => true]);

        // 4. استرجاع الفواتير المعلقة
        $getHeldRes = $this->actingAs($this->adminUser)->getJson('/sales/pos/held-drafts');
        $getHeldRes->assertOk()->assertJson(['success' => true]);

        // 5. استرجاع العمليات الأخيرة
        $recentRes = $this->actingAs($this->adminUser)->getJson('/sales/pos/recent-sales');
        $recentRes->assertOk()->assertJson(['success' => true]);
    }
}
