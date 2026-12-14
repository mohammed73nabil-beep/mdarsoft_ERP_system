<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\ErpSystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $permissions): User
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

    public function test_separates_notification_center_permission_from_template_management(): void
    {
        $reader = $this->createUser(['notifications.view']);
        $templateOnly = $this->createUser(['notification_templates.view']);

        $this->actingAs($reader)->get('/notifications')->assertOk();
        $this->actingAs($reader)->get('/notifications/overview')->assertOk();
        $this->actingAs($reader)->get('/notifications/settings')->assertOk();
        $this->actingAs($reader)->get('/notifications/templates')->assertForbidden();

        $this->actingAs($templateOnly)->get('/notifications')->assertForbidden();
        $this->actingAs($templateOnly)->get('/notifications/overview')->assertOk();
        $this->actingAs($templateOnly)->get('/notifications/settings')->assertForbidden();
        $this->actingAs($templateOnly)->get('/notifications/feed')->assertForbidden();
    }

    public function test_user_cannot_view_or_mark_another_users_notification(): void
    {
        $userA = $this->createUser(['notifications.view']);
        $userB = $this->createUser(['notifications.view']);

        $userB->notify(new ErpSystemNotification([
            'title' => 'إشعار خاص بالمستخدم ب',
            'message' => 'بيانات سرية',
            'department' => 'sales',
            'department_label' => 'المبيعات',
            'type' => 'info',
            'event' => 'sale_order.created',
            'icon' => 'ShoppingCart',
        ]));

        $notifB = $userB->notifications()->firstOrFail();

        // User A feed is empty
        $this->actingAs($userA)
            ->getJson('/notifications/feed')
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonCount(0, 'latest');

        // User A cannot mark User B's notification as read
        $this->actingAs($userA)
            ->postJson("/notifications/{$notifB->id}/read")
            ->assertNotFound();

        $this->assertNull($notifB->fresh()->read_at);
    }

    public function test_hides_action_url_when_user_lacks_required_document_permission(): void
    {
        $noSalesPerm = $this->createUser(['notifications.view']);
        $withSalesPerm = $this->createUser(['notifications.view', 'sales.view']);

        $payload = [
            'title' => 'فاتورة بيع جديدة',
            'message' => 'تم إصدار فاتورة',
            'department' => 'sales',
            'department_label' => 'المبيعات',
            'type' => 'success',
            'event' => 'sale_order.created',
            'icon' => 'ShoppingCart',
            'action_url' => '/sales/42',
            'required_permission' => 'sales.view',
        ];

        $noSalesPerm->notify(new ErpSystemNotification($payload));
        $withSalesPerm->notify(new ErpSystemNotification($payload));

        $this->actingAs($noSalesPerm)
            ->getJson('/notifications/feed')
            ->assertOk()
            ->assertJsonPath('latest.0.action_url', null);

        $this->actingAs($withSalesPerm)
            ->getJson('/notifications/feed')
            ->assertOk()
            ->assertJsonPath('latest.0.action_url', '/sales/42');
    }

    public function test_mark_read_mark_all_read_and_sound_preferences(): void
    {
        $user = $this->createUser(['notifications.view']);

        $user->notify(new ErpSystemNotification(['title' => 'أول', 'message' => 'رسالة 1', 'event' => 'sale_order.created']));
        $user->notify(new ErpSystemNotification(['title' => 'ثاني', 'message' => 'رسالة 2', 'event' => 'sale_order.created']));

        $firstId = $user->notifications()->latest('created_at')->first()->id;

        // Default preferences: volume 25, enabled true, tone chime
        $this->actingAs($user)
            ->getJson('/notifications/feed')
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('preferences.sound_volume', 25)
            ->assertJsonPath('preferences.sound_enabled', true)
            ->assertJsonPath('preferences.sound_tone', 'chime')
            ->assertJsonPath('preferences.is_muted', false);

        // Mark one read
        $this->actingAs($user)
            ->postJson("/notifications/{$firstId}/read")
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Mark all read
        $this->actingAs($user)
            ->postJson('/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Update sound preferences
        $this->actingAs($user)
            ->putJson('/notifications/preferences', [
                'sound_enabled' => true,
                'sound_volume' => 40,
                'sound_tone' => 'soft_bell',
                'is_muted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('preferences.sound_volume', 40)
            ->assertJsonPath('preferences.sound_tone', 'soft_bell')
            ->assertJsonPath('preferences.is_muted', true);

        // Invalid tone / volume rejected
        $this->actingAs($user)
            ->putJson('/notifications/preferences', [
                'sound_enabled' => true,
                'sound_volume' => 150,
                'sound_tone' => 'invalid_tone',
            ])
            ->assertStatus(422);
    }
}
