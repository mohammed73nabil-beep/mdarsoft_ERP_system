<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TreasuriesAndBankAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fiscalYear;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $bankAccountGl;
    protected Account $headerAccount;
    protected Account $inactiveAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business   = Business::firstOrFail();
        $this->branch1    = Branch::firstOrFail();
        $this->branch2    = Branch::factory()->create([
            'business_id' => $this->business->id,
            'name'        => 'فرع جدة',
            'code'        => 'JED',
            'is_active'   => true,
        ]);
        $this->fiscalYear = FiscalYear::firstOrFail();
        $this->admin      = User::where('email', 'admin@erp.local')->firstOrFail();

        $this->cashAccount   = Account::where('code', '1111')->firstOrFail();
        $this->bankAccountGl = Account::where('code', '1121')->firstOrFail();
        $this->headerAccount = Account::where('is_header', true)->firstOrFail();
        $this->inactiveAccount = Account::factory()->create([
            'code'      => '1199',
            'name'      => 'حساب معطل',
            'name_ar'   => 'حساب معطل',
            'type'      => 'asset',
            'nature'    => 'debit',
            'is_header' => false,
            'is_parent' => false,
            'is_active' => false,
        ]);
    }

    private function createUserWithPermissions(array $permissions, ?int $branchId = null): User
    {
        $role = Role::create(['name' => 'role_' . uniqid(), 'guard_name' => 'web']);
        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role->syncPermissions($permissions);

        $user = User::factory()->create([
            'branch_id' => $branchId,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_permissions_are_enforced_for_treasuries_and_bank_accounts(): void
    {
        $noPermsUser = $this->createUserWithPermissions([], $this->branch1->id);

        $this->actingAs($noPermsUser)->get('/general-ledger')->assertStatus(403);
        $this->actingAs($noPermsUser)->get('/general-ledger/treasuries')->assertStatus(403);
        $this->actingAs($noPermsUser)->post('/general-ledger/treasuries', [])->assertStatus(403);
        $this->actingAs($noPermsUser)->get('/general-ledger/bank-accounts')->assertStatus(403);
        $this->actingAs($noPermsUser)->post('/general-ledger/bank-accounts', [])->assertStatus(403);

        $viewOnlyUser = $this->createUserWithPermissions([
            'treasuries.view',
            'bank_accounts.view',
        ], $this->branch1->id);

        $this->actingAs($viewOnlyUser)->get('/general-ledger')->assertStatus(200);
        $this->actingAs($viewOnlyUser)->get('/general-ledger/treasuries')->assertStatus(200);
        $this->actingAs($viewOnlyUser)->get('/general-ledger/bank-accounts')->assertStatus(200);
        $this->actingAs($viewOnlyUser)->post('/general-ledger/treasuries', [
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة غير مصرحة',
            'account_id' => $this->cashAccount->id,
        ])->assertStatus(403);
        $this->actingAs($viewOnlyUser)->post('/general-ledger/bank-accounts', [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك غير مصرح',
            'account_number' => '999999',
            'account_id'     => $this->bankAccountGl->id,
        ])->assertStatus(403);

        $treasury = Treasury::where('branch_id', $this->branch1->id)->firstOrFail();
        $bank     = BankAccount::where('branch_id', $this->branch1->id)->firstOrFail();

        $this->actingAs($viewOnlyUser)->put("/general-ledger/treasuries/{$treasury->id}", [
            'branch_id'  => $this->branch1->id,
            'name'       => 'تعديل غير مصرح',
            'account_id' => $this->cashAccount->id,
        ])->assertStatus(403);
        $this->actingAs($viewOnlyUser)->post("/general-ledger/treasuries/{$treasury->id}/toggle-active")->assertStatus(403);
        $this->actingAs($viewOnlyUser)->delete("/general-ledger/treasuries/{$treasury->id}")->assertStatus(403);

        $this->actingAs($viewOnlyUser)->put("/general-ledger/bank-accounts/{$bank->id}", [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'تعديل غير مصرح',
            'account_number' => $bank->account_number,
            'account_id'     => $this->bankAccountGl->id,
        ])->assertStatus(403);
        $this->actingAs($viewOnlyUser)->post("/general-ledger/bank-accounts/{$bank->id}/toggle-active")->assertStatus(403);
        $this->actingAs($viewOnlyUser)->delete("/general-ledger/bank-accounts/{$bank->id}")->assertStatus(403);
    }

    public function test_treasury_and_bank_account_crud_lifecycle_and_default_uniqueness(): void
    {
        $this->actingAs($this->admin);

        // Create second treasury in branch1 and set as default
        $resp = $this->post('/general-ledger/treasuries', [
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة المعرض المسائية',
            'account_id' => $this->cashAccount->id,
            'is_default' => true,
            'is_active'  => true,
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHasNoErrors();

        $newTreasury = Treasury::where('name', 'خزينة المعرض المسائية')->firstOrFail();
        $oldDefault  = Treasury::where('name', 'الخزينة الرئيسية')->firstOrFail();

        $this->assertTrue($newTreasury->is_default);
        $this->assertFalse($oldDefault->is_default);

        // Restore old default so we can edit/toggle/delete newTreasury
        $this->put("/general-ledger/treasuries/{$oldDefault->id}", [
            'branch_id'  => $this->branch1->id,
            'name'       => $oldDefault->name,
            'account_id' => $oldDefault->account_id,
            'is_default' => true,
            'is_active'  => true,
        ])->assertSessionHasNoErrors();

        $newTreasury->refresh();
        $this->assertFalse($newTreasury->is_default);

        // Toggle active
        $this->post("/general-ledger/treasuries/{$newTreasury->id}/toggle-active")->assertSessionHasNoErrors();
        $this->assertFalse($newTreasury->fresh()->is_active);

        // Delete unused treasury
        $this->delete("/general-ledger/treasuries/{$newTreasury->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('treasuries', ['id' => $newTreasury->id]);

        // BankAccount CRUD
        $bankResp = $this->post('/general-ledger/bank-accounts', [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'البنك الأهلي السعودي',
            'account_number' => '123456789012',
            'iban'           => 'SA442000000123456789012',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);
        $bankResp->assertRedirect();
        $bankResp->assertSessionHasNoErrors();

        $bank = BankAccount::where('account_number', '123456789012')->firstOrFail();

        $this->put("/general-ledger/bank-accounts/{$bank->id}", [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'البنك الأهلي SNB',
            'account_number' => '123456789012',
            'iban'           => 'SA442000000123456789012',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ])->assertSessionHasNoErrors();
        $this->assertEquals('البنك الأهلي SNB', $bank->fresh()->bank_name);

        $this->post("/general-ledger/bank-accounts/{$bank->id}/toggle-active")->assertSessionHasNoErrors();
        $this->assertFalse($bank->fresh()->is_active);

        $this->delete("/general-ledger/bank-accounts/{$bank->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('bank_accounts', ['id' => $bank->id]);
    }

    public function test_account_linking_rejects_header_and_inactive_accounts(): void
    {
        $this->actingAs($this->admin);

        // Reject header account on Treasury
        $this->post('/general-ledger/treasuries', [
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة بحساب تجميعي',
            'account_id' => $this->headerAccount->id,
        ])->assertSessionHasErrors('account_id');

        // Reject inactive account on Treasury
        $this->post('/general-ledger/treasuries', [
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة بحساب معطل',
            'account_id' => $this->inactiveAccount->id,
        ])->assertSessionHasErrors('account_id');

        // Reject header account on BankAccount
        $this->post('/general-ledger/bank-accounts', [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك بحساب تجميعي',
            'account_number' => '111222333',
            'account_id'     => $this->headerAccount->id,
        ])->assertSessionHasErrors('account_id');

        // Reject inactive account on BankAccount
        $this->post('/general-ledger/bank-accounts', [
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك بحساب معطل',
            'account_number' => '444555666',
            'account_id'     => $this->inactiveAccount->id,
        ])->assertSessionHasErrors('account_id');
    }

    public function test_branch_isolation_prevents_viewing_or_mutating_other_branch_records(): void
    {
        $t1 = Treasury::where('branch_id', $this->branch1->id)->firstOrFail();
        $t2 = Treasury::factory()->create([
            'branch_id'  => $this->branch2->id,
            'name'       => 'خزينة جدة',
            'account_id' => $this->cashAccount->id,
            'is_default' => true,
            'is_active'  => true,
        ]);

        $b1 = BankAccount::where('branch_id', $this->branch1->id)->firstOrFail();
        $b2 = BankAccount::factory()->create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك جدة',
            'account_number' => 'JED-998877',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $branch1User = $this->createUserWithPermissions([
            'treasuries.view', 'treasuries.create', 'treasuries.edit',
            'bank_accounts.view', 'bank_accounts.create', 'bank_accounts.edit',
        ], $this->branch1->id);

        $this->actingAs($branch1User);

        // Index only shows branch1 records
        $this->get('/general-ledger/treasuries')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('GeneralLedger/Treasuries/Index')
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1->id)
            );

        $this->get('/general-ledger/bank-accounts')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('GeneralLedger/BankAccounts/Index')
                ->has('bankAccounts', 1)
                ->where('bankAccounts.0.id', $b1->id)
            );

        // Cannot create in branch2
        $this->post('/general-ledger/treasuries', [
            'branch_id'  => $this->branch2->id,
            'name'       => 'اختراق خزينة',
            'account_id' => $this->cashAccount->id,
        ])->assertSessionHasErrors('branch_id');

        $this->post('/general-ledger/bank-accounts', [
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'اختراق بنك',
            'account_number' => 'HACK-001',
            'account_id'     => $this->bankAccountGl->id,
        ])->assertSessionHasErrors('branch_id');

        // Cannot access/mutate branch2 records (BranchScope hides them with 404)
        $this->put("/general-ledger/treasuries/{$t2->id}", [
            'branch_id'  => $this->branch2->id,
            'name'       => 'تعديل مرفوض',
            'account_id' => $this->cashAccount->id,
        ])->assertStatus(404);
        $this->post("/general-ledger/treasuries/{$t2->id}/toggle-active")->assertStatus(404);
        $this->delete("/general-ledger/treasuries/{$t2->id}")->assertStatus(404);

        $this->put("/general-ledger/bank-accounts/{$b2->id}", [
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'تعديل مرفوض',
            'account_number' => $b2->account_number,
            'account_id'     => $this->bankAccountGl->id,
        ])->assertStatus(404);
        $this->post("/general-ledger/bank-accounts/{$b2->id}/toggle-active")->assertStatus(404);
        $this->delete("/general-ledger/bank-accounts/{$b2->id}")->assertStatus(404);

        // Admin with branches.view_all sees both branches
        $this->actingAs($this->admin)
            ->get('/general-ledger/treasuries')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->has('treasuries', 2));
    }

    public function test_prevents_deactivating_or_deleting_treasury_and_bank_with_active_links(): void
    {
        $this->actingAs($this->admin);

        $defaultTreasury = Treasury::where('branch_id', $this->branch1->id)
            ->where('is_default', true)
            ->firstOrFail();

        // Default treasury cannot be deactivated or deleted
        $this->post("/general-ledger/treasuries/{$defaultTreasury->id}/toggle-active")
            ->assertSessionHasErrors('error');
        $this->assertTrue($defaultTreasury->fresh()->is_active);

        $this->delete("/general-ledger/treasuries/{$defaultTreasury->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('treasuries', ['id' => $defaultTreasury->id]);

        // Non-default treasury with an open POS session cannot be deactivated or deleted
        $posTreasury = Treasury::factory()->create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة كاشير',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active'  => true,
        ]);
        $warehouse = Warehouse::where('branch_id', $this->branch1->id)->firstOrFail();
        $cashier   = User::factory()->create(['branch_id' => $this->branch1->id]);

        PosSession::create([
            'session_number'  => 'POS-GUARD-01',
            'branch_id'       => $this->branch1->id,
            'warehouse_id'    => $warehouse->id,
            'treasury_id'     => $posTreasury->id,
            'user_id'         => $cashier->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'opened_at'       => now(),
            'opening_balance' => 100,
            'status'          => 'open',
        ]);

        $this->post("/general-ledger/treasuries/{$posTreasury->id}/toggle-active")
            ->assertSessionHasErrors('error');
        $this->assertTrue($posTreasury->fresh()->is_active);

        $this->delete("/general-ledger/treasuries/{$posTreasury->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('treasuries', ['id' => $posTreasury->id]);

        // Treasury and BankAccount linked to SalePayment / PurchasePayment cannot be deleted
        $payTreasury = Treasury::factory()->create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة مدفوعات',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active'  => true,
        ]);
        $payBank = BankAccount::factory()->create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك مدفوعات',
            'account_number' => 'PAY-001',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $customer      = Contact::factory()->customer()->create();
        $paymentMethod = PaymentMethod::firstOrFail();
        $saleOrder     = SaleOrder::create([
            'order_number'   => 'INV-GUARD-01',
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $customer->id,
            'branch_id'      => $this->branch1->id,
            'warehouse_id'   => $warehouse->id,
            'user_id'        => $this->admin->id,
            'total_amount'   => 200,
            'paid_amount'    => 200,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        SalePayment::create([
            'sale_order_id'     => $saleOrder->id,
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $paymentMethod->id,
            'treasury_id'       => $payTreasury->id,
            'created_by'        => $this->admin->id,
        ]);

        SalePayment::create([
            'sale_order_id'     => $saleOrder->id,
            'date'              => now()->toDateString(),
            'amount'            => 100,
            'payment_method_id' => $paymentMethod->id,
            'bank_account_id'   => $payBank->id,
            'created_by'        => $this->admin->id,
        ]);

        $this->delete("/general-ledger/treasuries/{$payTreasury->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('treasuries', ['id' => $payTreasury->id]);

        $this->delete("/general-ledger/bank-accounts/{$payBank->id}")
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('bank_accounts', ['id' => $payBank->id]);
    }

    public function test_sales_purchases_and_pos_filter_treasuries_and_banks_by_branch_and_active_status(): void
    {
        $t1Active = Treasury::where('branch_id', $this->branch1->id)->where('is_active', true)->firstOrFail();
        Treasury::factory()->create([
            'branch_id'  => $this->branch1->id,
            'name'       => 'خزينة فرع 1 معطلة',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active'  => false,
        ]);
        $t2 = Treasury::factory()->create([
            'branch_id'  => $this->branch2->id,
            'name'       => 'خزينة فرع 2',
            'account_id' => $this->cashAccount->id,
            'is_default' => true,
            'is_active'  => true,
        ]);

        $b1Active = BankAccount::where('branch_id', $this->branch1->id)->where('is_active', true)->firstOrFail();
        BankAccount::factory()->create([
            'branch_id'      => $this->branch1->id,
            'bank_name'      => 'بنك فرع 1 معطل',
            'account_number' => 'INACT-01',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => false,
        ]);
        BankAccount::factory()->create([
            'branch_id'      => $this->branch2->id,
            'bank_name'      => 'بنك فرع 2',
            'account_number' => 'BR2-01',
            'account_id'     => $this->bankAccountGl->id,
            'is_active'      => true,
        ]);

        $branch1Staff = $this->createUserWithPermissions([
            'sales.all.view',
            'sales.create.view',
            'purchases.list.view',
            'purchases.create.view',
        ], $this->branch1->id);

        $this->actingAs($branch1Staff);

        // Sales index & create only see active branch1 treasuries and bank accounts
        $this->get('/sales/all')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1Active->id)
                ->has('bankAccounts', 1)
                ->where('bankAccounts.0.id', $b1Active->id)
            );

        $this->get('/sales/create')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1Active->id)
                ->has('bankAccounts', 1)
                ->where('bankAccounts.0.id', $b1Active->id)
            );

        // Purchases index & create only see active branch1 treasuries and bank accounts
        $this->get('/purchases/list')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1Active->id)
                ->has('bankAccounts', 1)
                ->where('bankAccounts.0.id', $b1Active->id)
            );

        $this->get('/purchases/create')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1Active->id)
                ->has('bankAccounts', 1)
                ->where('bankAccounts.0.id', $b1Active->id)
            );

        // POS screen only sees active branch1 treasuries
        $this->get('/sales/pos')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('treasuries', 1)
                ->where('treasuries.0.id', $t1Active->id)
            );

        // POS open rejects treasury from branch2
        $warehouse1 = Warehouse::where('branch_id', $this->branch1->id)->firstOrFail();
        $this->post('/sales/pos/open', [
            'branch_id'       => $this->branch1->id,
            'warehouse_id'    => $warehouse1->id,
            'treasury_id'     => $t2->id,
            'fiscal_year_id'  => $this->fiscalYear->id,
            'opening_balance' => 100,
        ])->assertSessionHasErrors('treasury_id');
    }
}
