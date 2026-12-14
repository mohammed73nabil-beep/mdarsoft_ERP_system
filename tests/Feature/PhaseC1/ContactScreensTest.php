<?php

namespace Tests\Feature\PhaseC1;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\Representative;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\SellingPriceGroup;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PosCheckoutService;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class ContactScreensTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    protected Business $business;
    protected FiscalYear $fiscalYear;
    protected ContactGroup $supplierGroup;
    protected ContactGroup $customerGroup;
    protected SellingPriceGroup $priceGroup;
    protected Representative $representative;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAdminGate();

        $this->business = Business::factory()->create();
        Branch::first() ?? Branch::factory()->create(['business_id' => $this->business->id]);
        $this->seed(\Database\Seeders\ChartOfAccountsSeeder::class);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);

        $this->supplierGroup = ContactGroup::factory()->create([
            'name' => 'موردو الأجهزة',
            'type' => 'supplier',
        ]);

        $this->customerGroup = ContactGroup::factory()->create([
            'name' => 'عملاء الجملة',
            'type' => 'customer',
        ]);

        $this->priceGroup = SellingPriceGroup::factory()->create();
        $this->representative = Representative::factory()->create();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. الموردين (Suppliers)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_suppliers_index_requires_permission_and_returns_200_for_admin(): void
    {
        $admin = $this->createAdminUser();
        $noPermUser = $this->createNoPermUser();

        // 403 without permission
        $this->actingAs($noPermUser)->get('/contacts/suppliers')->assertForbidden();

        // 200 for admin
        $response = $this->actingAs($admin)->get('/contacts/suppliers');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Contacts/Suppliers/Index'));
    }

    public function test_suppliers_create_page_and_store_lifecycle(): void
    {
        $admin = $this->createAdminUser();

        // Create page returns 200
        $this->actingAs($admin)->get('/contacts/suppliers/create')->assertOk();

        // Store supplier with custom code and opening balance
        $response = $this->actingAs($admin)->post('/contacts/suppliers', [
            'type'                 => 'supplier',
            'name'                 => 'شركة التقنية الحديثة',
            'code'                 => 'SUP-TECH-01',
            'phone'                => '0551122334',
            'email'                => 'tech@supplier.com',
            'contact_group_id'     => $this->supplierGroup->id,
            'opening_balance'      => 5000.00,
            'opening_balance_type' => 'credit',
            'credit_limit'         => 20000.00,
        ]);

        $supplier = Contact::where('code', 'SUP-TECH-01')->first();
        $this->assertNotNull($supplier);
        $this->assertEquals('supplier', $supplier->type);
        $this->assertEquals('شركة التقنية الحديثة', $supplier->name);

        $response->assertRedirect(route('contacts.suppliers.show', $supplier->id));

        // Sub-ledger initial opening balance entry was recorded
        $ledgerEntry = ContactLedgerEntry::where('contact_id', $supplier->id)
            ->where('reference_type', 'opening_balance')
            ->first();

        $this->assertNotNull($ledgerEntry);
        $this->assertEquals('5000.0000', $ledgerEntry->credit);
        $this->assertEquals('0.0000', $ledgerEntry->debit);
    }

    public function test_suppliers_show_and_edit_and_update(): void
    {
        $admin = $this->createAdminUser();

        $supplier = Contact::factory()->supplier()->create([
            'contact_group_id' => $this->supplierGroup->id,
        ]);

        // Show
        $this->actingAs($admin)->get("/contacts/suppliers/{$supplier->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Suppliers/Show'));

        // Edit
        $this->actingAs($admin)->get("/contacts/suppliers/{$supplier->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Suppliers/Edit'));

        // Update
        $this->actingAs($admin)->put("/contacts/suppliers/{$supplier->id}", [
            'type'  => 'supplier',
            'name'  => 'اسم مورد محدث',
            'phone' => '0599999999',
        ])->assertRedirect(route('contacts.suppliers.show', $supplier->id));

        $this->assertEquals('اسم مورد محدث', $supplier->fresh()->name);
        $this->assertEquals('0599999999', $supplier->fresh()->phone);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. العملاء (Customers)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_customers_index_requires_permission_and_returns_200_for_admin(): void
    {
        $admin = $this->createAdminUser();
        $noPermUser = $this->createNoPermUser();

        // 403 without permission
        $this->actingAs($noPermUser)->get('/contacts/customers')->assertForbidden();

        // 200 for admin
        $response = $this->actingAs($admin)->get('/contacts/customers');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Contacts/Customers/Index'));
    }

    public function test_customers_create_and_store_lifecycle(): void
    {
        $admin = $this->createAdminUser();

        // Create page returns 200
        $this->actingAs($admin)->get('/contacts/customers/create')->assertOk();

        // Store customer with auto generated code and opening balance
        $response = $this->actingAs($admin)->post('/contacts/customers', [
            'type'                 => 'customer',
            'name'                 => 'مؤسسة الأفق للتجارة',
            'phone'                => '0501234567',
            'contact_group_id'     => $this->customerGroup->id,
            'opening_balance'      => 1200.00,
            'opening_balance_type' => 'debit',
            'credit_limit'         => 10000.00,
        ]);

        $customer = Contact::where('name', 'مؤسسة الأفق للتجارة')->first();
        $this->assertNotNull($customer);
        $this->assertTrue(str_starts_with($customer->code, 'CUS-'));

        $response->assertRedirect(route('contacts.customers.show', $customer->id));

        // Sub-ledger debit entry created
        $ledgerEntry = ContactLedgerEntry::where('contact_id', $customer->id)
            ->where('reference_type', 'opening_balance')
            ->first();

        $this->assertNotNull($ledgerEntry);
        $this->assertEquals('1200.0000', $ledgerEntry->debit);
        $this->assertEquals('0.0000', $ledgerEntry->credit);
    }

    public function test_customers_show_and_edit_and_update(): void
    {
        $admin = $this->createAdminUser();

        $customer = Contact::factory()->customer()->create([
            'contact_group_id' => $this->customerGroup->id,
        ]);

        // Show
        $this->actingAs($admin)->get("/contacts/customers/{$customer->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Customers/Show'));

        // Edit
        $this->actingAs($admin)->get("/contacts/customers/{$customer->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Customers/Edit'));

        // Update
        $this->actingAs($admin)->put("/contacts/customers/{$customer->id}", [
            'type'  => 'customer',
            'name'  => 'عميل محدث',
            'phone' => '0588888888',
        ])->assertRedirect(route('contacts.customers.show', $customer->id));

        $this->assertEquals('عميل محدث', $customer->fresh()->name);
        $this->assertEquals('0588888888', $customer->fresh()->phone);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. كشف الحساب (Statement of Account / Contact Ledger)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_contact_statement_of_account_ledger_calculation_and_filtering(): void
    {
        $admin = $this->createAdminUser();

        $supplier = Contact::factory()->supplier()->create();

        // 1. Initial movement on 2026-01-01: Credit 10,000 (invoice)
        ContactLedgerEntry::create([
            'contact_id'     => $supplier->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-01',
            'debit'          => 0,
            'credit'         => 10000,
            'reference_type' => 'purchase_order',
            'reference_id'   => 1,
            'description'    => 'فاتورة مشتريات رقم 1',
        ]);

        // 2. Payment on 2026-01-15: Debit 3,000 (payment)
        ContactLedgerEntry::create([
            'contact_id'     => $supplier->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-15',
            'debit'          => 3000,
            'credit'         => 0,
            'reference_type' => 'payment',
            'reference_id'   => 1,
            'description'    => 'سند صرف سداد دفعة',
        ]);

        // 3. New Invoice on 2026-02-01: Credit 5,000
        ContactLedgerEntry::create([
            'contact_id'     => $supplier->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-02-01',
            'debit'          => 0,
            'credit'         => 5000,
            'reference_type' => 'purchase_order',
            'reference_id'   => 2,
            'description'    => 'فاتورة مشتريات رقم 2',
        ]);

        // Request full ledger (no date filter)
        $response = $this->actingAs($admin)->get("/contacts/{$supplier->id}/ledger");
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Contacts/Ledger/Show'));

        $summary = $response->viewData('page')['props']['summary'];
        $entries = $response->viewData('page')['props']['entries'];

        // Total debit = 3000, total credit = 15000, final payable balance = 12000
        $this->assertEquals(3000.0, $summary['period_debit']);
        $this->assertEquals(15000.0, $summary['period_credit']);
        $this->assertEquals(12000.0, $summary['closing_balance']);
        $this->assertCount(3, $entries);

        // Filter from 2026-01-20 to 2026-02-10
        // Previous balance before 2026-01-20 must be (10000 - 3000) = 7000
        $filteredResponse = $this->actingAs($admin)->get("/contacts/{$supplier->id}/ledger?date_from=2026-01-20&date_to=2026-02-10");
        $filteredResponse->assertOk();

        $filteredSummary = $filteredResponse->viewData('page')['props']['summary'];
        $filteredEntries = $filteredResponse->viewData('page')['props']['entries'];

        $this->assertEquals(7000.0, $filteredSummary['opening_balance']);
        $this->assertEquals(5000.0, $filteredSummary['period_credit']);
        $this->assertEquals(12000.0, $filteredSummary['closing_balance']);
        $this->assertCount(1, $filteredEntries);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. العمليات المشتركة (تفعيل/تعطيل، الحذف، ومجموعات العملاء)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_contact_toggle_active_status(): void
    {
        $admin = $this->createAdminUser();

        $contact = Contact::factory()->create(['is_active' => true]);

        $this->actingAs($admin)->post("/contacts/{$contact->id}/toggle-active");
        $this->assertFalse($contact->fresh()->is_active);

        $this->actingAs($admin)->post("/contacts/{$contact->id}/toggle-active");
        $this->assertTrue($contact->fresh()->is_active);
    }

    public function test_contact_delete_with_purchase_orders_is_prevented_and_unused_is_soft_deleted(): void
    {
        $admin = $this->createAdminUser();

        $supplierWithPO = Contact::factory()->supplier()->create();
        PurchaseOrder::factory()->create([
            'contact_id' => $supplierWithPO->id,
            'status'     => 'confirmed',
        ]);

        // Prevent deletion when purchase orders exist
        $response = $this->actingAs($admin)->delete("/contacts/{$supplierWithPO->id}");
        $response->assertSessionHasErrors(['contact']);
        $this->assertNotNull($supplierWithPO->fresh());

        // Unused customer can be soft deleted
        $unusedCustomer = Contact::factory()->customer()->create();
        $this->actingAs($admin)->delete("/contacts/{$unusedCustomer->id}")
            ->assertRedirect(route('contacts.customers.index'));

        $this->assertSoftDeleted('contacts', ['id' => $unusedCustomer->id]);
    }

    public function test_contact_groups_index_store_update_and_delete_lifecycle(): void
    {
        $admin = $this->createAdminUser();

        // Index
        $this->actingAs($admin)->get('/contacts/customer-groups')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Groups/Index'));

        // Store
        $this->actingAs($admin)->post('/contacts/customer-groups', [
            'name'             => 'كبار العملاء',
            'type'             => 'customer',
            'discount_percent' => 5.5,
        ])->assertSessionHas('success');

        $group = ContactGroup::where('name', 'كبار العملاء')->first();
        $this->assertNotNull($group);
        $this->assertEquals('5.50', $group->discount_percent);

        // Update
        $this->actingAs($admin)->put("/contacts/customer-groups/{$group->id}", [
            'name'             => 'عملاء VIP',
            'type'             => 'customer',
            'discount_percent' => 10.0,
        ])->assertSessionHas('success');

        $this->assertEquals('عملاء VIP', $group->fresh()->name);

        // Delete group without contacts
        $this->actingAs($admin)->delete("/contacts/customer-groups/{$group->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('contact_groups', ['id' => $group->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. اختبارات الأمان، الصلاحيات، منع التلاعب، وحماية العلاقات والحذف
    // ─────────────────────────────────────────────────────────────────────────

    public function test_toggle_active_enforces_strict_type_permissions(): void
    {
        $noPermUser = $this->createNoPermUser();

        Permission::firstOrCreate(['name' => 'contacts.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'contacts.customers.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'contacts.suppliers.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'contacts.edit', 'guard_name' => 'web']);

        $viewOnlyUser = User::factory()->create();
        $viewOnlyUser->givePermissionTo('contacts.view');

        $supplierViewOnlyUser = User::factory()->create();
        $supplierViewOnlyUser->givePermissionTo('contacts.suppliers.view');

        $customerEditorUser = User::factory()->create();
        $customerEditorUser->givePermissionTo(['contacts.customers.view', 'contacts.edit']);

        $supplierEditorUser = User::factory()->create();
        $supplierEditorUser->givePermissionTo(['contacts.suppliers.view', 'contacts.edit']);

        $supplier = Contact::factory()->supplier()->create(['is_active' => true]);
        $customer = Contact::factory()->customer()->create(['name' => 'عميل أصلي']);

        // View-only users (including contacts.suppliers.view without contacts.edit) get 403
        $this->actingAs($noPermUser)->post("/contacts/{$supplier->id}/toggle-active")->assertForbidden();
        $this->actingAs($viewOnlyUser)->post("/contacts/{$supplier->id}/toggle-active")->assertForbidden();
        $this->actingAs($supplierViewOnlyUser)->post("/contacts/{$supplier->id}/toggle-active")->assertForbidden();
        // Cross-type editor (customer editor on supplier) gets 403
        $this->actingAs($customerEditorUser)->post("/contacts/{$supplier->id}/toggle-active")->assertForbidden();
        $this->assertTrue($supplier->fresh()->is_active);

        // Authorized supplier editor succeeds
        $this->actingAs($supplierEditorUser)->post("/contacts/{$supplier->id}/toggle-active")->assertSessionHas('success');
        $this->assertFalse($supplier->fresh()->is_active);

        // AUDIT-017: Customer view-only cannot update customer (403), while customer editor succeeds
        $customerViewOnly = User::factory()->create();
        $customerViewOnly->givePermissionTo('contacts.customers.view');

        $this->actingAs($customerViewOnly)->put("/contacts/customers/{$customer->id}", [
            'type' => 'customer',
            'name' => 'تعديل غير مصرح',
        ])->assertForbidden();
        $this->assertSame('عميل أصلي', $customer->fresh()->name);

        $this->actingAs($customerEditorUser)->put("/contacts/customers/{$customer->id}", [
            'type' => 'customer',
            'name' => 'عميل محدّث بصلاحية كتابة',
        ])->assertRedirect();
        $this->assertSame('عميل محدّث بصلاحية كتابة', $customer->fresh()->name);
    }

    public function test_destroy_blocks_view_only_permissions_for_contacts_and_groups(): void
    {
        Permission::firstOrCreate(['name' => 'contacts.customers.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'contacts.customer_groups.view', 'guard_name' => 'web']);

        $customerUser = User::factory()->create();
        $customerUser->givePermissionTo('contacts.customers.view');

        $groupViewUser = User::factory()->create();
        $groupViewUser->givePermissionTo('contacts.customer_groups.view');

        $customer = Contact::factory()->customer()->create();
        $group = ContactGroup::factory()->create(['type' => 'customer']);

        $this->actingAs($customerUser)->delete("/contacts/{$customer->id}")->assertForbidden();
        $this->assertNull($customer->fresh()->deleted_at);

        $this->actingAs($groupViewUser)->delete("/contacts/customer-groups/{$group->id}")->assertForbidden();
        $this->assertDatabaseHas('contact_groups', ['id' => $group->id]);
    }

    public function test_update_contact_prevents_opening_balance_tampering_and_type_narrowing(): void
    {
        $admin = $this->createAdminUser();

        $supplier = Contact::factory()->supplier()->create([
            'opening_balance'      => 1000,
            'opening_balance_type' => 'credit',
            'credit_limit'         => 5000,
        ]);

        // Attempt to tamper with opening_balance on update
        $this->actingAs($admin)->put("/contacts/suppliers/{$supplier->id}", [
            'type'                 => 'supplier',
            'name'                 => $supplier->name,
            'opening_balance'      => 99999,
            'opening_balance_type' => 'credit',
            'credit_limit'         => 5000,
        ])->assertSessionHasErrors(['opening_balance']);

        $this->assertEquals('1000.0000', $supplier->fresh()->opening_balance);

        // Add a ledger entry and attempt to switch type from supplier to customer
        ContactLedgerEntry::create([
            'contact_id'     => $supplier->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-10',
            'debit'          => 0,
            'credit'         => 500,
            'reference_type' => 'purchase_order',
            'reference_id'   => 10,
            'description'    => 'فاتورة شراء',
        ]);

        $this->actingAs($admin)->put("/contacts/suppliers/{$supplier->id}", [
            'type'         => 'customer',
            'name'         => $supplier->name,
            'credit_limit' => 5000,
        ])->assertSessionHasErrors(['type']);

        $this->assertEquals('supplier', $supplier->fresh()->type);

        // Passing null credit_limit coalesces cleanly to 0
        $this->actingAs($admin)->put("/contacts/suppliers/{$supplier->id}", [
            'type'         => 'supplier',
            'name'         => 'مورد محدث',
            'credit_limit' => null,
        ])->assertSessionHas('success');

        $this->assertEquals('مورد محدث', $supplier->fresh()->name);
        $this->assertEquals('0.0000', $supplier->fresh()->credit_limit);
    }

    public function test_store_contact_validation_and_soft_delete_code_uniqueness(): void
    {
        $admin = $this->createAdminUser();

        // credit_limit: null (as from POS quick-add) is coalesced to 0.0000
        $this->actingAs($admin)->post('/contacts/customers', [
            'type'         => 'customer',
            'name'         => 'عميل سريع POS',
            'credit_limit' => null,
        ])->assertSessionHas('success');

        $quickCustomer = Contact::where('name', 'عميل سريع POS')->first();
        $this->assertNotNull($quickCustomer);
        $this->assertEquals('0.0000', $quickCustomer->credit_limit);
        $firstCode = $quickCustomer->code;

        // Incompatible group type is rejected
        $this->actingAs($admin)->post('/contacts/customers', [
            'type'             => 'customer',
            'name'             => 'عميل بمجموعة موردين',
            'contact_group_id' => $this->supplierGroup->id,
        ])->assertSessionHasErrors(['contact_group_id']);

        // contacts.view alone cannot create type='both'
        Permission::firstOrCreate(['name' => 'contacts.view', 'guard_name' => 'web']);
        $viewOnlyUser = User::factory()->create();
        $viewOnlyUser->givePermissionTo('contacts.view');

        $this->actingAs($viewOnlyUser)->post('/contacts/customers', [
            'type' => 'both',
            'name' => 'جهة مزدوجة غير مصرح بها',
        ])->assertForbidden();

        // Soft-deleting the first customer and creating another must not collide on auto code
        $quickCustomer->delete();

        $this->actingAs($admin)->post('/contacts/customers', [
            'type' => 'customer',
            'name' => 'عميل جديد بعد الحذف',
        ])->assertSessionHas('success');

        $secondCustomer = Contact::where('name', 'عميل جديد بعد الحذف')->first();
        $this->assertNotNull($secondCustomer);
        $this->assertNotEquals($firstCode, $secondCustomer->code);
    }

    public function test_delete_protection_covers_all_related_documents_ledger_and_cross_branch_records(): void
    {
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();
        $admin = $this->createAdminUser(['branch_id' => $branch1->id]);

        // 1. Cross-branch SaleOrder (in branch2 while user is bound to branch1)
        $customerWithOtherBranchSale = Contact::factory()->customer()->create();
        SaleOrder::factory()->create([
            'contact_id'     => $customerWithOtherBranchSale->id,
            'branch_id'      => $branch2->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$customerWithOtherBranchSale->id}")
            ->assertSessionHasErrors(['contact']);
        $this->assertNull($customerWithOtherBranchSale->fresh()->deleted_at);

        // 2. Quotation
        $customerWithQuotation = Contact::factory()->customer()->create();
        Quotation::factory()->create([
            'contact_id'     => $customerWithQuotation->id,
            'branch_id'      => $branch1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$customerWithQuotation->id}")
            ->assertSessionHasErrors(['contact']);

        // 3. SaleDraft
        $customerWithDraft = Contact::factory()->customer()->create();
        SaleDraft::factory()->create([
            'contact_id'     => $customerWithDraft->id,
            'branch_id'      => $branch1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$customerWithDraft->id}")
            ->assertSessionHasErrors(['contact']);

        // 4. PurchaseRequest
        $supplierWithPR = Contact::factory()->supplier()->create();
        $warehouse = Warehouse::factory()->create(['branch_id' => $branch1->id]);
        PurchaseRequest::create([
            'request_number' => 'PR-TEST-001',
            'date'           => '2026-01-10',
            'supplier_id'    => $supplierWithPR->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'status'         => 'ordered',
            'created_by'     => $admin->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$supplierWithPR->id}")
            ->assertSessionHasErrors(['contact']);

        // 5. StockAdjustment
        $contactWithAdj = Contact::factory()->supplier()->create();
        StockAdjustment::factory()->create([
            'contact_id'     => $contactWithAdj->id,
            'branch_id'      => $branch1->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'created_by'     => $admin->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$contactWithAdj->id}")
            ->assertSessionHasErrors(['contact']);

        // 6. JournalLine
        $contactWithJournal = Contact::factory()->customer()->create();
        $account = Account::factory()->create();
        $entry = JournalEntry::create([
            'entry_number'   => 'JE-TEST-001',
            'date'           => '2026-01-15',
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $branch1->id,
            'description'    => 'قيد مرتبط بعميل',
            'status'         => 'posted',
            'created_by'     => $admin->id,
        ]);
        JournalLine::create([
            'journal_entry_id' => $entry->id,
            'account_id'       => $account->id,
            'debit'            => 100,
            'credit'           => 0,
            'contact_id'       => $contactWithJournal->id,
        ]);
        $this->actingAs($admin)->delete("/contacts/{$contactWithJournal->id}")
            ->assertSessionHasErrors(['contact']);

        // 7. Opening balance ContactLedgerEntry
        $contactWithOpening = Contact::factory()->customer()->create(['opening_balance' => 250]);
        ContactLedgerEntry::create([
            'contact_id'     => $contactWithOpening->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-01',
            'debit'          => 250,
            'credit'         => 0,
            'reference_type' => 'opening_balance',
            'reference_id'   => $contactWithOpening->id,
            'description'    => 'رصيد افتتاحي',
        ]);
        $this->actingAs($admin)->delete("/contacts/{$contactWithOpening->id}")
            ->assertSessionHasErrors(['contact']);
    }

    public function test_inactive_and_wrong_type_contacts_are_blocked_in_sales_purchases_and_pos(): void
    {
        $admin = $this->createAdminUser();
        $branch = Branch::factory()->create();
        $warehouse = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $product = Product::factory()->create(['selling_price' => 100]);

        $inactiveCustomer = Contact::factory()->customer()->create(['is_active' => false]);
        $supplierOnly = Contact::factory()->supplier()->create(['is_active' => true]);
        $inactiveSupplier = Contact::factory()->supplier()->create(['is_active' => false]);
        $customerOnly = Contact::factory()->customer()->create(['is_active' => true]);

        // Sales order blocks inactive customer & supplier-only contact
        foreach ([$inactiveCustomer->id, $supplierOnly->id] as $badCustomerId) {
            $this->actingAs($admin)->post('/sales', [
                'contact_id'   => $badCustomerId,
                'branch_id'    => $branch->id,
                'warehouse_id' => $warehouse->id,
                'date'         => '2026-01-15',
                'lines'        => [
                    ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
                ],
            ])->assertSessionHasErrors(['contact_id']);
        }

        // Purchase order blocks inactive supplier & customer-only contact
        foreach ([$inactiveSupplier->id, $customerOnly->id] as $badSupplierId) {
            $this->actingAs($admin)->post('/purchases', [
                'contact_id'   => $badSupplierId,
                'branch_id'    => $branch->id,
                'warehouse_id' => $warehouse->id,
                'date'         => '2026-01-15',
                'lines'        => [
                    ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 50],
                ],
            ])->assertSessionHasErrors(['contact_id']);
        }

        // PosCheckoutService blocks inactive customer & supplier-only contact
        \App\Models\StockBalance::create([
            'product_id'   => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity'     => 10,
            'avg_cost'     => 50,
        ]);
        $posService = app(PosCheckoutService::class);
        $session = PosSession::factory()->create([
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'user_id'        => $admin->id,
            'status'         => 'open',
        ]);

        foreach ([$inactiveCustomer->id, $supplierOnly->id] as $badPosCustomerId) {
            $caught = false;
            try {
                $posService->checkout([
                    'pos_session_id' => $session->id,
                    'contact_id'     => $badPosCustomerId,
                    'is_credit'      => true,
                    'lines'          => [
                        ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
                    ],
                ], $admin);
            } catch (\InvalidArgumentException $e) {
                $caught = str_contains($e->getMessage(), 'غير نشط أو غير صالح');
            }
            $this->assertTrue($caught, "POS should reject contact_id={$badPosCustomerId}");
        }
    }

    public function test_ledger_permissions_document_links_and_csv_export(): void
    {
        $admin = $this->createAdminUser();
        Permission::firstOrCreate(['name' => 'contacts.customers.view', 'guard_name' => 'web']);
        $customerOnlyUser = User::factory()->create();
        $customerOnlyUser->givePermissionTo('contacts.customers.view');

        $supplier = Contact::factory()->supplier()->create();
        $this->actingAs($customerOnlyUser)->get("/contacts/{$supplier->id}/ledger")->assertForbidden();

        $customer = Contact::factory()->customer()->create(['name' => '=cmd|calc']);
        $saleOrder = SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
        ]);
        $salePayment = SalePayment::factory()->create([
            'sale_order_id' => $saleOrder->id,
            'created_by'    => $admin->id,
        ]);

        ContactLedgerEntry::create([
            'contact_id'     => $customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-10',
            'debit'          => 500,
            'credit'         => 0,
            'reference_type' => 'SaleOrder',
            'reference_id'   => $saleOrder->id,
            'description'    => '=SUM(A1:A2)',
        ]);
        ContactLedgerEntry::create([
            'contact_id'     => $customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-12',
            'debit'          => 0,
            'credit'         => 200,
            'reference_type' => 'SalePayment',
            'reference_id'   => $salePayment->id,
            'description'    => 'دفعة عميل',
        ]);

        $response = $this->actingAs($admin)->get("/contacts/{$customer->id}/ledger");
        $response->assertOk();
        $entries = collect($response->viewData('page')['props']['entries']);

        $this->assertEquals("/sales/{$saleOrder->id}", $entries[0]['document_url']);
        $this->assertEquals('فاتورة مبيعات', $entries[0]['reference_label']);
        $this->assertEquals("/sales/{$saleOrder->id}", $entries[1]['document_url']);
        $this->assertEquals('تحصيل مبيعات', $entries[1]['reference_label']);

        // CSV Export with UTF-8 BOM and formula sanitization
        $csvResponse = $this->actingAs($admin)->get("/contacts/{$customer->id}/ledger?export=csv");
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csvContent);
    }

    public function test_customers_and_suppliers_index_metrics_filters_csv_and_show_stats(): void
    {
        $admin = $this->createAdminUser();
        $rep2 = Representative::factory()->create(['name' => 'مندوب خاص']);

        $s1 = Contact::factory()->supplier()->create([
            'name'            => 'مورد مميز',
            'representative_id' => $rep2->id,
        ]);
        ContactLedgerEntry::create([
            'contact_id'     => $s1->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-05',
            'debit'          => 0,
            'credit'         => 4000,
            'reference_type' => 'opening_balance',
            'reference_id'   => $s1->id,
        ]);
        Contact::factory()->supplier()->count(12)->create();

        // Supplier index respects per_page, representative_id filter, and global metrics
        $supIndex = $this->actingAs($admin)->get('/contacts/suppliers?per_page=10&representative_id=' . $rep2->id);
        $supIndex->assertOk();
        $supProps = $supIndex->viewData('page')['props'];
        $this->assertCount(1, $supProps['suppliers']['data']);
        $this->assertEquals(10, $supProps['filters']['per_page']);
        $this->assertEquals(4000.0, (float) $supProps['metrics']['total_payable']);

        // Suppliers CSV export
        $supCsv = $this->actingAs($admin)->get('/contacts/suppliers?export=csv');
        $supCsv->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $supCsv->streamedContent());
        $this->assertStringContainsString('مورد مميز', $supCsv->streamedContent());

        // Customer show returns saleOrders, payments, is_unlimited_credit when credit_limit=0
        $customer = Contact::factory()->customer()->create(['credit_limit' => 0]);
        $sale = SaleOrder::factory()->create([
            'contact_id'     => $customer->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'total_amount'   => 1200,
            'paid_amount'    => 300,
            'status'         => 'confirmed',
        ]);
        SalePayment::factory()->create([
            'sale_order_id' => $sale->id,
            'amount'        => 300,
            'created_by'    => $admin->id,
        ]);

        $showResp = $this->actingAs($admin)->get("/contacts/customers/{$customer->id}");
        $showResp->assertOk();
        $showProps = $showResp->viewData('page')['props'];
        $this->assertTrue($showProps['stats']['is_unlimited_credit']);
        $this->assertNull($showProps['stats']['credit_balance']);
        $this->assertEquals(1200.0, (float) $showProps['stats']['total_sales']);
        $this->assertEquals(300.0, (float) $showProps['stats']['total_paid']);
        $this->assertEquals(900.0, (float) $showProps['stats']['unpaid_amount']);
        $this->assertCount(1, $showProps['payments']);
        $this->assertCount(1, $showProps['contact']['sale_orders']);

        // ContactGroup duplicate name rejected & search filter works
        ContactGroup::factory()->create(['name' => 'مجموعة التميز', 'type' => 'customer']);
        $this->actingAs($admin)->post('/contacts/customer-groups', [
            'name' => 'مجموعة التميز',
            'type' => 'customer',
        ])->assertSessionHasErrors(['name']);

        $grpResp = $this->actingAs($admin)->get('/contacts/customer-groups?search=التميز');
        $grpResp->assertOk();
        $grpProps = $grpResp->viewData('page')['props'];
        $this->assertCount(1, $grpProps['groups']['data']);
    }

    public function test_new_contact_opening_balances_post_gl_entries_and_link_ledger(): void
    {
        $admin = $this->createAdminUser();

        // 1. Supplier with credit opening balance (5000): Debit 3500, Credit 2100
        $this->actingAs($admin)->post('/contacts/suppliers', [
            'type'                 => 'supplier',
            'name'                 => 'مورد افتتاحي دائن',
            'opening_balance'      => 5000,
            'opening_balance_type' => 'credit',
            'is_active'            => true,
        ])->assertRedirect();

        $supCredit = Contact::where('name', 'مورد افتتاحي دائن')->firstOrFail();
        $supCreditEntry = \App\Models\JournalEntry::where('journalable_type', 'Contact')
            ->where('journalable_id', $supCredit->id)
            ->where('entry_subtype', 'contact_opening_balance')
            ->firstOrFail();
        $this->assertEquals('posted', $supCreditEntry->status);

        $supCreditLedger = ContactLedgerEntry::where('contact_id', $supCredit->id)
            ->where('reference_type', 'opening_balance')
            ->firstOrFail();
        $this->assertEquals($supCreditEntry->id, $supCreditLedger->journal_entry_id);

        // 2. Customer with debit opening balance (1200): Debit 1130, Credit 3500
        $this->actingAs($admin)->post('/contacts/customers', [
            'type'                 => 'customer',
            'name'                 => 'عميل افتتاحي مدين',
            'opening_balance'      => 1200,
            'opening_balance_type' => 'debit',
            'is_active'            => true,
        ])->assertRedirect();

        $custDebit = Contact::where('name', 'عميل افتتاحي مدين')->firstOrFail();
        $custDebitEntry = \App\Models\JournalEntry::where('journalable_type', 'Contact')
            ->where('journalable_id', $custDebit->id)
            ->where('entry_subtype', 'contact_opening_balance')
            ->firstOrFail();

        // 3. Customer with credit advance (300): Debit 3500, Credit 1130
        $this->actingAs($admin)->post('/contacts/customers', [
            'type'                 => 'customer',
            'name'                 => 'عميل رصيد دائن',
            'opening_balance'      => 300,
            'opening_balance_type' => 'credit',
            'is_active'            => true,
        ])->assertRedirect();

        // 4. Supplier with debit advance (400): Debit 2100, Credit 3500
        $this->actingAs($admin)->post('/contacts/suppliers', [
            'type'                 => 'supplier',
            'name'                 => 'مورد رصيد مدين',
            'opening_balance'      => 400,
            'opening_balance_type' => 'debit',
            'is_active'            => true,
        ])->assertRedirect();

        $journalService = app(\App\Services\JournalService::class);
        $arAcc = Account::where('code', \App\Support\AccountCodes::AR)->firstOrFail();
        $apAcc = Account::where('code', \App\Support\AccountCodes::AP)->firstOrFail();
        $obAcc = Account::where('code', \App\Support\AccountCodes::OPENING_BALANCES)->firstOrFail();

        // AR = 1200 - 300 = 900
        $this->assertEquals(900.0, round($journalService->accountBalance($arAcc), 4));
        // AP (credit-normal, accountBalance is debit - credit) = 400 - 5000 = -4600
        $this->assertEquals(-4600.0, round($journalService->accountBalance($apAcc), 4));
        // 3500 net: (5000 - 1200 + 300 - 400) debit = +3700
        $this->assertEquals(3700.0, round($journalService->accountBalance($obAcc), 4));
        $this->assertEquals($custDebitEntry->id, ContactLedgerEntry::where('contact_id', $custDebit->id)->value('journal_entry_id'));
    }
}
