<?php

namespace Tests\Feature\Notifications;

use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NotificationTemplatesTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithPermissions(array $permissions): User
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $user = User::factory()->create([
            'is_active' => true,
            'allow_login' => true,
            'must_change_password' => false,
        ]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_permission_boundaries_for_notification_templates(): void
    {
        $viewerOnly = $this->createUserWithPermissions(['notification_templates.view']);
        $noPerms = $this->createUserWithPermissions([]);

        $this->actingAs($noPerms)
            ->get('/notifications/templates')
            ->assertForbidden();

        $this->actingAs($viewerOnly)
            ->get('/notifications/templates')
            ->assertOk();

        $this->actingAs($viewerOnly)
            ->get('/notifications/templates/create')
            ->assertForbidden();

        $this->actingAs($viewerOnly)
            ->post('/notifications/templates', [
                'name' => 'اختبار',
                'event' => 'sale_order.created',
                'channel' => 'sms',
                'body' => 'فاتورة {{invoice_number}}',
            ])
            ->assertForbidden();
    }

    public function test_crud_clone_toggle_and_active_delete_protection(): void
    {
        $manager = $this->createUserWithPermissions([
            'notification_templates.view',
            'notification_templates.create',
            'notification_templates.edit',
            'notification_templates.delete',
        ]);

        // 1. Create valid WhatsApp template
        $this->actingAs($manager)
            ->post('/notifications/templates', [
                'name' => 'تنبيه فاتورة بيع',
                'event' => 'sale_order.created',
                'channel' => 'whatsapp',
                'body' => 'مرحباً {{customer_name}}، تم إصدار الفاتورة {{invoice_number}} بقيمة {{total_amount}}.',
                'is_active' => true,
            ])
            ->assertRedirect();

        $template = NotificationTemplate::firstOrFail();
        $this->assertTrue($template->is_active);
        $this->assertNull($template->subject);

        // 2. Show details JSON
        $this->actingAs($manager)
            ->getJson("/notifications/templates/{$template->id}")
            ->assertOk()
            ->assertJsonPath('template.id', $template->id)
            ->assertJsonPath('preview.unsupported_variables', []);

        // 3. Update to email requires subject
        $this->actingAs($manager)
            ->put("/notifications/templates/{$template->id}", [
                'name' => 'تنبيه فاتورة بيع محدث',
                'event' => 'sale_order.created',
                'channel' => 'email',
                'subject' => '',
                'body' => 'تم إصدار الفاتورة {{invoice_number}}',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('subject');

        // 4. Update with valid email subject
        $this->actingAs($manager)
            ->put("/notifications/templates/{$template->id}", [
                'name' => 'تنبيه فاتورة بيع محدث',
                'event' => 'sale_order.created',
                'channel' => 'email',
                'subject' => 'فاتورة {{invoice_number}}',
                'body' => 'مرحباً {{customer_name}}، تم إصدار الفاتورة {{invoice_number}}.',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertSame('email', $template->fresh()->channel);

        // 5. Duplicate creates inactive copy
        $this->actingAs($manager)
            ->post("/notifications/templates/{$template->id}/duplicate")
            ->assertRedirect();

        $this->assertSame(2, NotificationTemplate::count());
        $copy = NotificationTemplate::latest('id')->first();
        $this->assertStringContainsString('(نسخة)', $copy->name);
        $this->assertFalse($copy->is_active);

        // 6. Active template cannot be deleted
        $this->actingAs($manager)
            ->delete("/notifications/templates/{$template->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('notification_templates', ['id' => $template->id]);

        // 7. Toggle active -> false, then delete succeeds
        $this->actingAs($manager)
            ->post("/notifications/templates/{$template->id}/toggle-active")
            ->assertRedirect();
        $this->assertFalse($template->fresh()->is_active);

        $this->actingAs($manager)
            ->delete("/notifications/templates/{$template->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('notification_templates', ['id' => $template->id]);
    }

    public function test_rejects_invalid_channel_and_unsupported_variables(): void
    {
        $manager = $this->createUserWithPermissions([
            'notification_templates.view',
            'notification_templates.create',
        ]);

        // Invalid channel
        $this->actingAs($manager)
            ->post('/notifications/templates', [
                'name' => 'قناة غير مدعومة',
                'event' => 'sale_order.created',
                'channel' => 'telegram',
                'body' => 'نص تجريبي',
            ])
            ->assertSessionHasErrors('channel');

        // Unsupported variable for sale_order.created
        $this->actingAs($manager)
            ->post('/notifications/templates', [
                'name' => 'متغير غير مدعوم',
                'event' => 'sale_order.created',
                'channel' => 'sms',
                'body' => 'رصيد {{unknown_secret_var}}',
            ])
            ->assertSessionHasErrors('body');
    }
}
