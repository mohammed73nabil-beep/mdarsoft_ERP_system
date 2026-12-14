<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    private const PERMISSIONS = [
        'journal.view',
        'journal.edit',
        'journal.delete',
        'journal.print',
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('journal_lines', 'cost_center_id')) {
            Schema::table('journal_lines', function (Blueprint $table) {
                $table->foreignId('cost_center_id')
                    ->nullable()
                    ->after('account_id')
                    ->constrained('cost_centers')
                    ->nullOnDelete();
            });
        }

        Schema::table('accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts', 'sub_account_type')) {
                $table->string('sub_account_type', 100)->nullable()->after('type');
            }
            if (!Schema::hasColumn('accounts', 'account_detail')) {
                $table->string('account_detail', 100)->nullable()->after('sub_account_type');
            }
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
        if (Schema::hasColumn('journal_lines', 'cost_center_id')) {
            Schema::table('journal_lines', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cost_center_id');
            });
        }

        Schema::table('accounts', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['sub_account_type', 'account_detail'],
                fn (string $col) => Schema::hasColumn('accounts', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
