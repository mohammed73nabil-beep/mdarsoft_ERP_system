<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    private array $newPermissions = [
        // POS permissions
        'pos.hold',
        'pos.draft',
        'pos.quotation',
        'pos.credit_sale',
        'pos.card',
        // Own-only view
        'sales.own.view',
        'purchases.own.view',
        // Representatives
        'representatives.delete',
        // Users management
        'users.manage',
    ];

    public function up(): void
    {
        foreach ($this->newPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Grant all new permissions to admin roles
        foreach (['مدير النظام', 'admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($this->newPermissions);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', $this->newPermissions)->delete();
    }
};
