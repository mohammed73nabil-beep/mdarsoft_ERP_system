<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add optional reference fields to stock_adjustments
        Schema::table('stock_adjustments', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_adjustments', 'contact_id')) {
                $table->foreignId('contact_id')
                    ->nullable()
                    ->after('warehouse_id')
                    ->constrained('contacts')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_adjustments', 'cost_center_id')) {
                $table->foreignId('cost_center_id')
                    ->nullable()
                    ->after('contact_id')
                    ->constrained('cost_centers')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_adjustments', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('stock_adjustments', 'external_reference')) {
                $table->string('external_reference')->nullable()->after('attachment_path');
            }
        });

        // 2. Add shipping_cost to inventory_transfers
        Schema::table('inventory_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_transfers', 'shipping_cost')) {
                $table->decimal('shipping_cost', 15, 4)->default(0)->after('notes');
            }
        });

        // 3. Add damage_type and recovered_amount to damaged_stock
        Schema::table('damaged_stock', function (Blueprint $table) {
            if (!Schema::hasColumn('damaged_stock', 'damage_type')) {
                $table->string('damage_type', 20)->default('normal')->after('total_cost');
            }
            if (!Schema::hasColumn('damaged_stock', 'recovered_amount')) {
                $table->decimal('recovered_amount', 15, 4)->default(0)->after('damage_type');
            }
        });

        // 4. Create and assign inventory.view_cost permission idempotently
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(
            ['name' => 'inventory.view_cost', 'guard_name' => 'web']
        );

        // Assign to Super Admin / مدير النظام role
        $adminRoles = Role::whereIn('name', ['مدير النظام', 'admin', 'Super Admin'])->get();
        foreach ($adminRoles as $role) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            if (Schema::hasColumn('stock_adjustments', 'contact_id')) {
                $table->dropForeign(['contact_id']);
                $table->dropColumn('contact_id');
            }
            if (Schema::hasColumn('stock_adjustments', 'cost_center_id')) {
                $table->dropForeign(['cost_center_id']);
                $table->dropColumn('cost_center_id');
            }
            if (Schema::hasColumn('stock_adjustments', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
            if (Schema::hasColumn('stock_adjustments', 'external_reference')) {
                $table->dropColumn('external_reference');
            }
        });

        Schema::table('inventory_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_transfers', 'shipping_cost')) {
                $table->dropColumn('shipping_cost');
            }
        });

        Schema::table('damaged_stock', function (Blueprint $table) {
            if (Schema::hasColumn('damaged_stock', 'damage_type')) {
                $table->dropColumn('damage_type');
            }
            if (Schema::hasColumn('damaged_stock', 'recovered_amount')) {
                $table->dropColumn('recovered_amount');
            }
        });

        $permission = Permission::where('name', 'inventory.view_cost')->where('guard_name', 'web')->first();
        if ($permission) {
            $permission->delete();
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
