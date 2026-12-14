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
        'checks.execute',
        'checks.edit_action',
        'checks.cancel',
        'checks.print',
    ];

    public function up(): void
    {
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 30);
            $table->enum('type', ['issued', 'received']);
            $table->string('check_number', 50);
            $table->string('bank_name', 150)->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->restrictOnDelete();
            $table->date('date');
            $table->date('due_date')->nullable();
            $table->decimal('amount', 18, 4);
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            $table->foreignId('contra_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('checks_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->enum('status', ['pending', 'deposited', 'collected', 'endorsed', 'bounced', 'cancelled'])->default('pending');
            $table->foreignId('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['fiscal_year_id', 'branch_id', 'document_number'], 'uq_checks_fy_branch_doc');
            $table->index(['type', 'status', 'due_date', 'contact_id'], 'idx_checks_type_status_due');
            $table->index(['branch_id', 'date'], 'idx_checks_branch_date');
            $table->index('check_number', 'idx_checks_number');
        });

        DB::statement('ALTER TABLE checks ADD CONSTRAINT chk_checks_amount_pos CHECK (amount > 0)');

        Schema::create('check_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('check_id')->constrained('checks')->restrictOnDelete();
            $table->enum('action', ['collect', 'deposit', 'endorse', 'bounce', 'cancel', 'return']);
            $table->date('date');
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->foreignId('treasury_id')->nullable()->constrained('treasuries')->restrictOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->restrictOnDelete();
            $table->foreignId('target_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->boolean('is_reverted')->default(false);
            $table->timestamp('reverted_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['check_id', 'date'], 'idx_chk_tx_check_date');
            $table->index(['action', 'date'], 'idx_chk_tx_action_date');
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
        Schema::dropIfExists('check_transactions');
        Schema::dropIfExists('checks');

        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
