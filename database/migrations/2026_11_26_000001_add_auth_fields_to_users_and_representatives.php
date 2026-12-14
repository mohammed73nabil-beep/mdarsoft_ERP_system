<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. حقول إضافية لجدول users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 60)->nullable()->unique()->after('email');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('username');
            }
            if (!Schema::hasColumn('users', 'allow_login')) {
                $table->boolean('allow_login')->default(true)->after('is_active');
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('allow_login');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            }
        });

        // 2. حقول إضافية لجدول representatives
        Schema::table('representatives', function (Blueprint $table) {
            if (!Schema::hasColumn('representatives', 'email')) {
                $table->string('email', 191)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('representatives', 'address')) {
                $table->text('address')->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['username', 'phone', 'allow_login', 'must_change_password', 'last_login_at'],
                fn($col) => Schema::hasColumn('users', $col)
            ));
        });

        Schema::table('representatives', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['email', 'address'],
                fn($col) => Schema::hasColumn('representatives', $col)
            ));
        });
    }
};
