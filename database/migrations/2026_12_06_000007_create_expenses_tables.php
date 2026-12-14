<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 191);
                $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('expense_number', 30)->unique();
                $table->date('date');
                $table->foreignId('fiscal_year_id')->constrained('fiscal_years');
                $table->foreignId('category_id')->constrained('expense_categories');
                $table->foreignId('branch_id')->constrained('branches');
                $table->decimal('amount', 18, 4);
                $table->foreignId('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
                $table->decimal('tax_amount', 18, 4)->default(0);
                $table->decimal('total_amount', 18, 4);
                $table->foreignId('payment_method_id')->constrained('payment_methods');
                $table->foreignId('treasury_id')->nullable()->constrained('treasuries')->nullOnDelete();
                $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
                $table->string('reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['date', 'category_id', 'branch_id'], 'idx_expenses_date_cat_branch');
            });
        }

        // Seed granular permissions for Expenses module
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'expenses.view',
            'expenses.list.view',
            'expenses.create.view',
            'expenses.edit',
            'expenses.delete',
            'expenses.print',
            'expenses.categories.view',
            'expenses.categories.create',
            'expenses.categories.edit',
            'expenses.categories.delete',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole = Role::where('name', 'مدير النظام')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permissions);
        }

        $accountantRole = Role::where('name', 'محاسب')->first();
        if ($accountantRole) {
            $accountantRole->givePermissionTo($permissions);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
