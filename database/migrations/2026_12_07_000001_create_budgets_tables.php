<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    private const PERMISSIONS = [
        'accounting.budgets.view',
        'accounting.budgets.create',
        'accounting.budgets.edit',
        'accounting.budgets.approve',
        'accounting.budgets.delete',
    ];

    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->string('name', 150);
            $table->enum('period_type', ['annual', 'quarterly', 'monthly'])->default('annual');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'approved'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'fiscal_year_id', 'status'], 'idx_budgets_branch_fy_status');
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('planned_amount', 18, 4)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['budget_id', 'account_id'], 'uq_budget_lines_budget_account');
        });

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
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budgets');
        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
