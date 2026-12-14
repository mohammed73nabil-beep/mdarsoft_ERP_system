<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    private const PERMISSIONS = [
        'bank_transfers.view',
        'bank_transfers.create',
        'bank_transfers.edit',
        'bank_transfers.post',
        'bank_transfers.cancel',
        'bank_transfers.delete',
        'bank_transfers.print',
    ];

    public function up(): void
    {
        Schema::create('bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['transfer', 'deposit', 'withdrawal']);
            $table->string('transfer_number', 30);
            $table->date('date');
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('from_treasury_id')->nullable()->constrained('treasuries')->restrictOnDelete();
            $table->foreignId('from_bank_account_id')->nullable()->constrained('bank_accounts')->restrictOnDelete();
            $table->foreignId('to_treasury_id')->nullable()->constrained('treasuries')->restrictOnDelete();
            $table->foreignId('to_bank_account_id')->nullable()->constrained('bank_accounts')->restrictOnDelete();
            $table->decimal('amount', 18, 4);
            $table->decimal('fees', 18, 4)->default(0);
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted');
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['fiscal_year_id', 'branch_id', 'transfer_number'], 'uq_bt_fy_branch_no');
            $table->index(['type', 'date'], 'idx_bt_type_date');
            $table->index(['branch_id', 'date'], 'idx_bt_branch_date');
            $table->index('status', 'idx_bt_status');
        });

        // Database-level CHECK constraints (ADR-55)
        DB::statement('ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_amount_pos CHECK (amount > 0)');
        DB::statement('ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_fees_zero CHECK (fees = 0)');
        DB::statement('ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_from_one CHECK ((from_treasury_id IS NOT NULL AND from_bank_account_id IS NULL) OR (from_treasury_id IS NULL AND from_bank_account_id IS NOT NULL))');
        DB::statement('ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_to_one CHECK ((to_treasury_id IS NOT NULL AND to_bank_account_id IS NULL) OR (to_treasury_id IS NULL AND to_bank_account_id IS NOT NULL))');
        DB::statement('ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_not_same_party CHECK (NOT (from_treasury_id IS NOT NULL AND to_treasury_id IS NOT NULL AND from_treasury_id = to_treasury_id) AND NOT (from_bank_account_id IS NOT NULL AND to_bank_account_id IS NOT NULL AND from_bank_account_id = to_bank_account_id))');
        DB::statement("ALTER TABLE bank_transfers ADD CONSTRAINT chk_bt_type_parties CHECK ((type = 'deposit' AND from_treasury_id IS NOT NULL AND to_bank_account_id IS NOT NULL) OR (type = 'withdrawal' AND from_bank_account_id IS NOT NULL AND to_treasury_id IS NOT NULL) OR (type = 'transfer'))");

        $perms = [];
        foreach (self::PERMISSIONS as $name) {
            $perms[] = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            $role->givePermissionTo($perms);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfers');

        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
