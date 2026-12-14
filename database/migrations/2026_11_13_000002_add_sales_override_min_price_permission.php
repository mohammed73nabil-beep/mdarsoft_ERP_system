<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $perm1 = Permission::firstOrCreate(['name' => 'sales.override_min_price', 'guard_name' => 'web']);
        $perm2 = Permission::firstOrCreate(['name' => 'pos.override_price', 'guard_name' => 'web']);
        $perm3 = Permission::firstOrCreate(['name' => 'pos.override_min_price', 'guard_name' => 'web']);

        $adminRoles = Role::whereIn('name', ['admin', 'مدير النظام'])->get();
        foreach ($adminRoles as $role) {
            $role->givePermissionTo([$perm1, $perm2, $perm3]);
        }

        // امنح sales.override_min_price لأي دور يملك pos.override_price أو pos.override_min_price
        $rolesWithPosOverride = Role::whereHas('permissions', fn ($q) =>
            $q->whereIn('name', ['pos.override_price', 'pos.override_min_price'])
        )->get();

        foreach ($rolesWithPosOverride as $role) {
            $role->givePermissionTo('sales.override_min_price');
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'sales.override_min_price',
            'pos.override_min_price',
        ])->delete();
    }
};

