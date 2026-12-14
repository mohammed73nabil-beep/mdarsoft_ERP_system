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
        if (! Schema::hasTable('notification_templates')) {
            Schema::create('notification_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 191);
                $table->string('event', 100);
                $table->enum('channel', ['sms', 'email', 'whatsapp']);
                $table->string('subject', 255)->nullable();
                $table->text('body');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['event', 'channel', 'is_active'], 'idx_nt_event_channel_active');
            });
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->string('dedup_key', 191)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['notifiable_type', 'notifiable_id', 'dedup_key'], 'idx_notif_user_dedup');
            });
        }

        if (! Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->boolean('sound_enabled')->default(true);
                $table->unsignedTinyInteger('sound_volume')->default(25);
                $table->string('sound_tone', 30)->default('chime');
                $table->boolean('is_muted')->default(false);
                $table->timestamps();
            });
        }

        // Seed Spatie permissions for Notification Templates & Notification Center
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'notification_templates.view',
            'notification_templates.create',
            'notification_templates.edit',
            'notification_templates.delete',
            'notifications.view',
        ];

        foreach ($permissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        foreach (['مدير النظام', 'admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_templates');
    }
};
