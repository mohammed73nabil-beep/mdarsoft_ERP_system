<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $shipmentsCreate = Permission::firstOrCreate([
            'name' => 'shipments.create',
            'guard_name' => 'web',
        ]);

        $salesCreateView = Permission::where('name', 'sales.create.view')->first();
        if ($salesCreateView) {
            $roles = Role::permission('sales.create.view')->get();
            foreach ($roles as $role) {
                if (!$role->hasPermissionTo('shipments.create')) {
                    $role->givePermissionTo($shipmentsCreate);
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Idempotent migration without destructive rollback on shared permissions
    }
};

