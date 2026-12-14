<?php

namespace Tests\Feature\PhaseD3;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\Treasury;
use App\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BankTransfersFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected FiscalYear $fy1;
    protected FiscalYear $fy2;
    protected User $admin;
    protected Account $cashAccount;
    protected Account $bankAccountGl;
    protected Treasury $treasury1;
    protected Treasury $treasury2;
    protected BankAccount $bank1;
    protected BankAccount $bank2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->business = Business::first();
        $this->branch1 = Branch::first();
        $this->branch2 = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'فرع جدة',
            'code' => 'JED',
            'is_active' => true,
        ]);

        $this->fy1 = FiscalYear::first();
        $this->fy2 = FiscalYear::create([
            'business_id' => $this->business->id,
            'name' => 'السنة المالية القادمة',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
            'status' => 'open',
        ]);

        $this->admin = User::where('email', 'admin@example.com')->first()
            ?? User::factory()->create(['branch_id' => $this->branch1->id]);

        $this->cashAccount = Account::where('code', '1111')->firstOrFail();
        $this->bankAccountGl = Account::where('code', '1121')->firstOrFail();

        $this->treasury1 = Treasury::withoutGlobalScopes()->where('branch_id', $this->branch1->id)->firstOrFail();
        $this->treasury2 = Treasury::create([
            'branch_id' => $this->branch1->id,
            'name' => 'خزينة فرعية',
            'account_id' => $this->cashAccount->id,
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->bank1 = BankAccount::create([
            'branch_id' => $this->branch1->id,
            'bank_name' => 'بنك الراجحي',
            'account_number' => '1110001',
            'iban' => 'SA1100000000000000000001',
            'account_id' => $this->bankAccountGl->id,
            'is_active' => true,
        ]);

        $this->bank2 = BankAccount::create([
            'branch_id' => $this->branch1->id,
            'bank_name' => 'البنك الأهلي',
            'account_number' => '2220002',
            'iban' => 'SA2200000000000000000002',
            'account_id' => $this->bankAccountGl->id,
            'is_active' => true,
        ]);
    }

    public function test_bank_transfers_table_has_expected_columns_and_no_duplicate_account_columns(): void
    {
        $this->assertTrue(Schema::hasTable('bank_transfers'));

        $expectedColumns = [
            'id',
            'type',
            'transfer_number',
            'date',
            'fiscal_year_id',
            'branch_id',
            'from_treasury_id',
            'from_bank_account_id',
            'to_treasury_id',
            'to_bank_account_id',
            'amount',
            'fees',
            'cost_center_id',
            'status',
            'reference',
            'notes',
            'created_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ];

        foreach ($expectedColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('bank_transfers', $column),
                "Expected column '{$column}' on bank_transfers table."
            );
        }

        $this->assertFalse(Schema::hasColumn('bank_transfers', 'from_account_id'));
        $this->assertFalse(Schema::hasColumn('bank_transfers', 'to_account_id'));
    }

    public function test_composite_unique_constraint_allows_same_number_across_branches_and_fiscal_years(): void
    {
        $baseRow = [
            'type' => 'deposit',
            'transfer_number' => 'TRF-00001',
            'date' => $this->fy1->start_date,
            'fiscal_year_id' => $this->fy1->id,
            'branch_id' => $this->branch1->id,
            'from_treasury_id' => $this->treasury1->id,
            'from_bank_account_id' => null,
            'to_treasury_id' => null,
            'to_bank_account_id' => $this->bank1->id,
            'amount' => 1000.0000,
            'fees' => 0.0000,
            'status' => 'posted',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('bank_transfers')->insert($baseRow);

        // Same number in another branch -> allowed
        DB::table('bank_transfers')->insert(array_merge($baseRow, [
            'branch_id' => $this->branch2->id,
        ]));

        // Same number in another fiscal year -> allowed
        DB::table('bank_transfers')->insert(array_merge($baseRow, [
            'fiscal_year_id' => $this->fy2->id,
            'date' => $this->fy2->start_date,
        ]));

        // Duplicate (fiscal_year_id, branch_id, transfer_number) -> rejected
        $this->expectException(QueryException::class);
        DB::table('bank_transfers')->insert($baseRow);
    }

    public function test_database_check_constraints_enforce_valid_amounts_fees_and_party_combinations(): void
    {
        $validDeposit = [
            'type' => 'deposit',
            'transfer_number' => 'TRF-10001',
            'date' => $this->fy1->start_date,
            'fiscal_year_id' => $this->fy1->id,
            'branch_id' => $this->branch1->id,
            'from_treasury_id' => $this->treasury1->id,
            'from_bank_account_id' => null,
            'to_treasury_id' => null,
            'to_bank_account_id' => $this->bank1->id,
            'amount' => 500.0000,
            'fees' => 0.0000,
            'status' => 'posted',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Valid deposit, withdrawal, and transfer
        DB::table('bank_transfers')->insert($validDeposit);
        DB::table('bank_transfers')->insert(array_merge($validDeposit, [
            'type' => 'withdrawal',
            'transfer_number' => 'TRF-10002',
            'from_treasury_id' => null,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id' => $this->treasury1->id,
            'to_bank_account_id' => null,
        ]));
        DB::table('bank_transfers')->insert(array_merge($validDeposit, [
            'type' => 'transfer',
            'transfer_number' => 'TRF-10003',
            'from_treasury_id' => null,
            'from_bank_account_id' => $this->bank1->id,
            'to_treasury_id' => null,
            'to_bank_account_id' => $this->bank2->id,
        ]));

        $invalidCases = [
            'zero_amount' => array_merge($validDeposit, ['transfer_number' => 'TRF-E1', 'amount' => 0]),
            'nonzero_fees' => array_merge($validDeposit, ['transfer_number' => 'TRF-E2', 'fees' => 15.0]),
            'both_from_set' => array_merge($validDeposit, ['transfer_number' => 'TRF-E3', 'from_bank_account_id' => $this->bank1->id]),
            'both_from_null' => array_merge($validDeposit, ['transfer_number' => 'TRF-E4', 'from_treasury_id' => null]),
            'both_to_set' => array_merge($validDeposit, ['transfer_number' => 'TRF-E5', 'to_treasury_id' => $this->treasury2->id]),
            'same_bank_transfer' => array_merge($validDeposit, [
                'type' => 'transfer',
                'transfer_number' => 'TRF-E6',
                'from_treasury_id' => null,
                'from_bank_account_id' => $this->bank1->id,
                'to_treasury_id' => null,
                'to_bank_account_id' => $this->bank1->id,
            ]),
            'deposit_wrong_direction' => array_merge($validDeposit, [
                'type' => 'deposit',
                'transfer_number' => 'TRF-E7',
                'from_treasury_id' => null,
                'from_bank_account_id' => $this->bank1->id,
                'to_treasury_id' => $this->treasury1->id,
                'to_bank_account_id' => null,
            ]),
            'withdrawal_wrong_direction' => array_merge($validDeposit, [
                'type' => 'withdrawal',
                'transfer_number' => 'TRF-E8',
            ]),
        ];

        foreach ($invalidCases as $case => $row) {
            try {
                DB::table('bank_transfers')->insert($row);
                $this->fail("Expected QueryException for invalid case: {$case}");
            } catch (QueryException $e) {
                $this->assertNotEmpty($e->getMessage(), "Case {$case} threw QueryException as expected.");
            }
        }
    }

    public function test_treasury_and_bank_account_cannot_be_deactivated_or_deleted_when_linked_to_bank_transfers(): void
    {
        DB::table('bank_transfers')->insert([
            'type' => 'deposit',
            'transfer_number' => 'TRF-20001',
            'date' => $this->fy1->start_date,
            'fiscal_year_id' => $this->fy1->id,
            'branch_id' => $this->branch1->id,
            'from_treasury_id' => $this->treasury2->id,
            'from_bank_account_id' => null,
            'to_treasury_id' => null,
            'to_bank_account_id' => $this->bank1->id,
            'amount' => 250.0000,
            'fees' => 0.0000,
            'status' => 'posted',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($this->treasury2->hasOperationalLinks());
        $this->assertTrue($this->bank1->hasOperationalLinks());

        try {
            $this->treasury2->update(['is_active' => false]);
            $this->fail('Expected DomainException when deactivating linked treasury.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تحويلات', $e->getMessage());
        }

        try {
            $this->treasury2->delete();
            $this->fail('Expected DomainException when deleting linked treasury.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تحويلات', $e->getMessage());
        }

        try {
            $this->bank1->update(['is_active' => false]);
            $this->fail('Expected DomainException when deactivating linked bank account.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تحويلات', $e->getMessage());
        }

        try {
            $this->bank1->delete();
            $this->fail('Expected DomainException when deleting linked bank account.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('تحويلات', $e->getMessage());
        }
    }

    public function test_bank_transfer_permissions_exist_have_arabic_labels_and_are_assigned_to_admin(): void
    {
        $expectedPermissions = [
            'general_accounts.bank_transfers.view',
            'general_accounts.bank_deposit_create.view',
            'general_accounts.bank_withdrawal_create.view',
            'bank_transfers.view',
            'bank_transfers.create',
            'bank_transfers.edit',
            'bank_transfers.post',
            'bank_transfers.cancel',
            'bank_transfers.delete',
            'bank_transfers.print',
        ];

        $labels = json_decode(file_get_contents(resource_path('js/config/permissionLabels.json')), true);
        $this->assertIsArray($labels);
        $this->assertArrayHasKey('bank_transfers', $labels['groups'] ?? []);

        $adminRole = Role::whereIn('name', ['admin', 'مدير النظام'])->first();
        $this->assertNotNull($adminRole);

        foreach ($expectedPermissions as $permName) {
            $perm = Permission::where('name', $permName)->first();
            $this->assertNotNull($perm, "Permission '{$permName}' should exist.");
            $this->assertTrue($adminRole->hasPermissionTo($permName), "Admin role should have '{$permName}'.");
            $this->assertArrayHasKey($permName, $labels['permissions'] ?? [], "Arabic label missing for '{$permName}'.");
        }
    }
}
