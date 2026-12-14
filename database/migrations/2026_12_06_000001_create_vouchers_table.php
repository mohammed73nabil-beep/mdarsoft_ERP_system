<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['payment', 'receipt']);
            $table->string('voucher_number', 30);
            $table->date('date');
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('treasury_id')->nullable()->constrained('treasuries')->restrictOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->restrictOnDelete();
            $table->foreignId('contra_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->decimal('amount', 18, 4);
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted');
            $table->text('description')->nullable();
            $table->string('reference', 100)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['fiscal_year_id', 'branch_id', 'voucher_number'], 'uq_vouchers_fy_branch_no');
            $table->index(['type', 'date', 'contact_id']);
            $table->index(['branch_id', 'date']);
            $table->index('status');
        });

        // Add granular voucher permissions without conflicting with existing general_accounts.* permissions
        $perms = [
            Permission::firstOrCreate(['name' => 'vouchers.edit', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'vouchers.delete', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'vouchers.print', 'guard_name' => 'web']),
        ];

        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            $role->givePermissionTo($perms);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');

        Permission::whereIn('name', [
            'vouchers.edit',
            'vouchers.delete',
            'vouchers.print',
        ])->delete();
    }
};
