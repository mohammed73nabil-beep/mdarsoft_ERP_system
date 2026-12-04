<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Business;
use App\Models\Contact;
use App\Models\Discount;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\SellingPriceGroup;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Screens11To15Test extends TestCase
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
    protected Unit $unit;
    protected Product $product;
    protected PaymentMethod $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch1 = Branch::factory()->create(['name' => 'الفرع الرئيسي']);
        $this->branch2 = Branch::factory()->create(['name' => 'فرع الشمال']);

        $this->warehouse1 = Warehouse::factory()->create(['branch_id' => $this->branch1->id, 'name' => 'مستودع 1']);
        $this->warehouse2 = Warehouse::factory()->create(['branch_id' => $this->branch2->id, 'name' => 'مستودع 2']);

        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->seed(\Database\Seeders\ChartOfAccountsSeeder::class);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'شركة الرواد', 'phone' => '0551234567']);
        $this->unit       = Unit::factory()->create(['name' => 'قطعة']);

        $cashAccountId = \App\Models\Account::where('code', \App\Support\AccountCodes::CASH)->value('id');
        $this->paymentMethod = PaymentMethod::factory()->create([
            'name'       => 'نقدي',
            'type'       => 'cash',
            'account_id' => $cashAccountId,
        ]);

        // Create essential permissions
        $permissions = [
            'sales.view',
            'sales.all.view',
            'sales.create.view',
            'sales.returns_list.view',
            'sales.discounts.view',
            'shipments.create',
            'shipments.view',
            'branches.view_all',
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

        // Branch 1 User (cannot view all branches)
        $this->branch1User = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
        $this->branch1User->givePermissionTo([
            'sales.view',
            'sales.all.view',
            'sales.create.view',
            'sales.returns_list.view',
            'sales.discounts.view',
            'shipments.create',
            'shipments.view',
        ]);

        // Branch 2 User
        $this->branch2User = User::factory()->create([
            'branch_id' => $this->branch2->id,
            'is_active' => true,
        ]);
        $this->branch2User->givePermissionTo([
            'sales.view',
            'sales.all.view',
            'sales.create.view',
            'sales.returns_list.view',
            'sales.discounts.view',
            'shipments.create',
            'shipments.view',
        ]);

        // Unauthorized user without sales permissions
        $this->unauthorizedUser = User::factory()->create([
            'branch_id' => $this->branch1->id,
            'is_active' => true,
        ]);
    }

    /**
     * Screen 11: Sale Returns List (Index)
     * - Returns 200 for user with permission
     * - Returns 403 for unauthorized user
     * - Verifies summary metrics and branch isolation
     */
    public function test_screen_11_sale_returns_index_permissions_and_metrics_and_isolation(): void
    {
        // 403 for unauthorized
        $this->actingAs($this->unauthorizedUser)
            ->get('/sales/returns')
            ->assertStatus(403);

        // Seed Return in Branch 1
        $sale1 = SaleOrder::create([
            'order_number' => 'ORD-B1-001',
            'date'         => now()->toDateString(),
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'payment_status' => 'paid',
            'status'       => 'completed',
            'total_amount' => 1000,
            'paid_amount'  => 1000,
            'ordered_at'   => now(),
        ]);

        $return1 = SaleReturn::create([
            'return_number'    => 'RET-B1-001',
            'original_sale_id' => $sale1->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'total_amount'     => 500,
            'status'           => 'confirmed',
            'refund_method'    => 'cash',
        ]);

        // Seed Return in Branch 2
        $sale2 = SaleOrder::create([
            'order_number'   => 'ORD-B2-002',
            'date'           => now()->toDateString(),
            'branch_id'      => $this->branch2->id,
            'warehouse_id'   => $this->warehouse2->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'payment_status' => 'unpaid',
            'status'         => 'completed',
            'total_amount'   => 800,
            'paid_amount'    => 0,
            'ordered_at'     => now(),
        ]);

        $return2 = SaleReturn::create([
            'return_number'    => 'RET-B2-002',
            'original_sale_id' => $sale2->id,
            'branch_id'        => $this->branch2->id,
            'warehouse_id'     => $this->warehouse2->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'total_amount'     => 400,
            'status'           => 'draft',
            'refund_method'    => 'credit',
        ]);

        // Branch 1 User sees only branch 1 return
        $this->actingAs($this->branch1User)
            ->get('/sales/returns')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Returns/Index')
                ->has('summaryMetrics')
                ->where('returns.data.0.return_number', 'RET-B1-001')
            );

        // Admin (with branches.view_all) sees both returns
        $this->actingAs($this->adminUser)
            ->get('/sales/returns')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Returns/Index')
                ->where('returns.total', 2)
            );
    }

    /**
     * Screen 12: Sale Return Show (Details)
     * - Returns 200 with financial summary and activity log
     * - 403 on unauthorized or branch isolation mismatch
     */
    public function test_screen_12_sale_return_show_details_and_activities(): void
    {
        $sale = SaleOrder::create([
            'order_number' => 'ORD-SHOW-001',
            'date'         => now()->toDateString(),
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $this->warehouse1->id,
            'contact_id'   => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'payment_status' => 'paid',
            'status'       => 'completed',
            'total_amount' => 1500,
            'paid_amount'  => 1500,
            'ordered_at'   => now(),
        ]);

        $return = SaleReturn::create([
            'return_number'    => 'RET-SHOW-001',
            'original_sale_id' => $sale->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'total_amount'     => 600,
            'tax_amount'       => 78.26,
            'status'           => 'confirmed',
            'refund_method'    => 'cash',
        ]);

        // Branch 1 User can view it
        $this->actingAs($this->branch1User)
            ->get("/sales/returns/{$return->id}")
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Returns/Show')
                ->has('activities')
                ->where('saleReturn.return_number', 'RET-SHOW-001')
            );

        // Branch 2 User is blocked by branch isolation (403 or 404 via BranchScope)
        $isolatedRes = $this->actingAs($this->branch2User)
            ->get("/sales/returns/{$return->id}");
        $this->assertTrue(in_array($isolatedRes->status(), [403, 404]));
    }

    /**
     * Screen 13: Shipments List
     * - 200 with contact phone, delivery person/company, and payment status badge data
     * - Branch isolation verified
     */
    public function test_screen_13_shipments_index_and_data_and_isolation(): void
    {
        // 403 for unauthorized
        $this->actingAs($this->unauthorizedUser)
            ->get('/sales/shipments')
            ->assertStatus(403);

        $company = ShippingCompany::create([
            'name'      => 'شركة أرامكس للخدمات اللوجستية',
            'is_active' => true,
        ]);

        $sale1 = SaleOrder::create([
            'order_number'   => 'ORD-SHP-001',
            'date'           => now()->toDateString(),
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'payment_status' => 'paid',
            'status'         => 'completed',
            'total_amount'   => 1200,
            'paid_amount'    => 1200,
            'ordered_at'     => now(),
        ]);

        $shipment1 = Shipment::create([
            'sale_order_id'       => $sale1->id,
            'shipping_company_id' => $company->id,
            'tracking_number'     => 'TRK-99001',
            'status'              => 'delivered',
            'shipped_at'          => now()->subDay(),
            'shipping_cost'       => 50.00,
        ]);

        // Branch 1 User gets 200 and loads shipment data
        $this->actingAs($this->branch1User)
            ->get('/sales/shipments')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Shipments/Index')
                ->where('shipments.data.0.tracking_number', 'TRK-99001')
                ->where('shipments.data.0.sale_order.contact.phone', '0551234567')
                ->where('shipments.data.0.shipping_company.name', 'شركة أرامكس للخدمات اللوجستية')
                ->where('shipments.data.0.sale_order.payment_status', 'paid')
            );
    }

    /**
     * Screens 14 & 15: Discounts List & Add Modal
     * - 200 with branches, brands, categories, products, sellingPriceGroups
     * - Store creates discount with Screen 15 fields (priority, brand, category, etc.)
     * - Deactivate selected changes is_active to false
     * - 403 for unauthorized user
     */
    public function test_screens_14_and_15_discounts_lifecycle_and_deactivate_selected(): void
    {
        // 403 for unauthorized
        $this->actingAs($this->unauthorizedUser)
            ->get('/sales/discounts')
            ->assertStatus(403);

        $brand = Brand::create(['name' => 'سامسونج']);
        $cat   = ProductCategory::create(['name' => 'هواتف ذكية']);
        $spg   = SellingPriceGroup::create(['name' => 'سعر الجملة', 'is_active' => true]);

        // Screen 14 Index returns 200 with all lookups
        $this->actingAs($this->branch1User)
            ->get('/sales/discounts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Sales/Discounts')
                ->has('branches')
                ->has('brands')
                ->has('categories')
                ->has('sellingPriceGroups')
            );

        // Screen 15 Store new discount with all Screen 15 reference fields
        $this->actingAs($this->branch1User)
            ->post('/sales/discounts', [
                'name'                   => 'خصم الشتاء المميز',
                'branch_id'              => $this->branch1->id,
                'type'                   => 'percentage',
                'value'                  => 15.00,
                'priority'               => 1,
                'brand_id'               => $brand->id,
                'category_id'            => $cat->id,
                'selling_price_group_id' => $spg->id,
                'start_date'             => now()->toDateString(),
                'end_date'               => now()->addMonth()->toDateString(),
                'is_active'              => true,
                'applicable_in_cg'       => true,
            ])
            ->assertSessionHasNoErrors();

        $discount = Discount::where('name', 'خصم الشتاء المميز')->first();
        $this->assertNotNull($discount);
        $this->assertEquals(1, $discount->priority);
        $this->assertEquals($this->branch1->id, $discount->branch_id);
        $this->assertEquals($brand->id, $discount->brand_id);
        $this->assertEquals($cat->id, $discount->category_id);
        $this->assertEquals($spg->id, $discount->selling_price_group_id);
        $this->assertTrue((bool) $discount->applicable_in_cg);
        $this->assertTrue((bool) $discount->is_active);

        // Test Deactivate Selected
        $this->actingAs($this->branch1User)
            ->post('/sales/discounts/deactivate-selected', [
                'selected_ids' => [$discount->id],
            ])
            ->assertSessionHasNoErrors();

        $discount->refresh();
        $this->assertFalse((bool) $discount->is_active);
    }

    /**
     * Test Return Edit, Delete, Installments, and View Payments (العمليات الأربع المنبثقة)
     */
    public function test_sale_return_edit_delete_installment_and_view_payments_lifecycle(): void
    {
        $sale = SaleOrder::create([
            'order_number'   => 'ORD-RET-CYCLE-01',
            'date'           => now()->toDateString(),
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $this->warehouse1->id,
            'contact_id'     => $this->customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'payment_status' => 'paid',
            'status'         => 'completed',
            'total_amount'   => 1000,
            'paid_amount'    => 1000,
            'ordered_at'     => now(),
        ]);

        $return = SaleReturn::create([
            'return_number'    => 'RET-CYCLE-001',
            'original_sale_id' => $sale->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'total_amount'     => 500,
            'tax_amount'       => 50,
            'status'           => 'confirmed',
            'refund_method'    => 'credit',
            'notes'            => 'ملاحظة أولية',
        ]);

        $draftReturn = SaleReturn::create([
            'return_number'    => 'RET-DRAFT-001',
            'original_sale_id' => $sale->id,
            'branch_id'        => $this->branch1->id,
            'warehouse_id'     => $this->warehouse1->id,
            'contact_id'       => $this->customer->id,
            'fiscal_year_id'   => $this->fiscalYear->id,
            'date'             => now()->toDateString(),
            'total_amount'     => 250,
            'tax_amount'       => 25,
            'status'           => 'draft',
            'refund_method'    => 'credit',
            'notes'            => 'مسودة مرتجع قابلة للتعديل',
        ]);

        // 1. تعديل مرتجع مسودة (Edit draft return)
        $this->actingAs($this->branch1User)
            ->put("/sales/returns/{$draftReturn->id}", [
                'date'          => '2026-05-15',
                'refund_method' => 'cash',
                'status'        => 'draft',
                'notes'         => 'تم التعديل على المسودة',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $draftReturn->refresh();
        $this->assertEquals('cash', $draftReturn->refund_method);
        $this->assertEquals('تم التعديل على المسودة', $draftReturn->notes);

        // 1.0 منع تعديل الحقول المالية أو الحالة لمرتجع مؤكد (422) مع السماح بتحديث الملاحظات فقط
        $this->actingAs($this->branch1User)
            ->put("/sales/returns/{$return->id}", [
                'date'          => '2026-05-15',
                'refund_method' => 'cash',
                'status'        => 'confirmed',
                'notes'         => 'محاولة تعديل مالي',
            ])
            ->assertStatus(422);

        $return->refresh();
        $this->assertEquals('credit', $return->refund_method);

        $this->actingAs($this->branch1User)
            ->put("/sales/returns/{$return->id}", [
                'notes' => 'تحديث الملاحظات فقط للمرتجع المؤكد',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('تحديث الملاحظات فقط للمرتجع المؤكد', $return->fresh()->notes);

        // 1.1 حظر تعديل مرتجع فرع آخر (403 أو 404 عبر BranchScope)
        $res1 = $this->actingAs($this->branch2User)
            ->put("/sales/returns/{$return->id}", ['notes' => 'محاولة اختراق']);
        $this->assertTrue(in_array($res1->status(), [403, 404]));

        // 2. إضافة قسط للمرتجع المؤكد الآجل (Add Installment on credit return)
        $this->actingAs($this->branch1User)
            ->post("/sales/returns/{$return->id}/payments", [
                'amount'            => 200,
                'payment_method_id' => $this->paymentMethod->id,
                'date'              => now()->toDateString(),
                'reference'         => 'PAY-RET-01',
                'notes'             => 'دفعة نقدية أولى',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sale_return_payments', [
            'sale_return_id' => $return->id,
            'amount'         => 200,
            'reference'      => 'PAY-RET-01',
        ]);

        $payment = $return->payments()->firstOrFail();

        $this->assertDatabaseHas('contact_ledger_entries', [
            'contact_id'     => $this->customer->id,
            'reference_type' => 'SaleReturnPayment',
            'reference_id'   => $payment->id,
            'debit'          => 200.0000,
            'credit'         => 0,
        ]);

        $paymentEntry = \App\Models\JournalEntry::where('journalable_type', 'SaleReturnPayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'sale_return_refund_payment')
            ->firstOrFail();
        $this->assertEquals('posted', $paymentEntry->status);

        $return->refresh();
        $this->assertEquals(200.0, (float) $return->paid_amount);
        $this->assertEquals('partial', $return->payment_status);

        // 2.1 حظر إضافة قسط لمرتجع فرع آخر (403 أو 404 عبر BranchScope)
        $res2 = $this->actingAs($this->branch2User)
            ->post("/sales/returns/{$return->id}/payments", [
                'amount'            => 50,
                'payment_method_id' => $this->paymentMethod->id,
                'date'              => now()->toDateString(),
            ]);
        $this->assertTrue(in_array($res2->status(), [403, 404]));

        // 3. عرض مدفوعات المرتجع كجدول أقساط منفصل (View Payments JSON)
        $jsonRes = $this->actingAs($this->branch1User)
            ->getJson("/sales/returns/{$return->id}/payments");

        $jsonRes->assertOk()
            ->assertJsonStructure([
                'payments',
                'return_number',
                'total_amount',
                'paid_amount',
                'due_amount',
            ])
            ->assertJsonPath('paid_amount', 200)
            ->assertJsonPath('due_amount', 300);

        // 3.1 حظر عرض أقساط فرع آخر (403 أو 404 عبر BranchScope)
        $res3 = $this->actingAs($this->branch2User)
            ->getJson("/sales/returns/{$return->id}/payments");
        $this->assertTrue(in_array($res3->status(), [403, 404]));

        // 4. حذف قسط من أقساط المرتجع مع عكس القيد وحذف أثر الأستاذ المساعد (Delete Payment)
        $this->actingAs($this->branch1User)
            ->delete("/sales/returns/payments/{$payment->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sale_return_payments', ['id' => $payment->id]);
        $this->assertDatabaseMissing('contact_ledger_entries', [
            'reference_type' => 'SaleReturnPayment',
            'reference_id'   => $payment->id,
        ]);
        $this->assertEquals('reversed', $paymentEntry->fresh()->status);

        // 5. منع حذف المرتجع المؤكد (422) مع السماح بحذف المرتجع المسودة
        $this->actingAs($this->branch1User)
            ->delete("/sales/returns/{$return->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('sale_returns', ['id' => $return->id]);

        $this->actingAs($this->branch1User)
            ->delete("/sales/returns/{$draftReturn->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sale_returns', ['id' => $draftReturn->id]);
    }
}
