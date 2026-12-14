<?php

namespace Tests\Feature\Notifications;

use App\Events\ErpDomainEvent;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NotificationEventsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $permissions, ?int $branchId = null): User
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $user = User::factory()->create([
            'branch_id' => $branchId,
            'is_active' => true,
            'allow_login' => true,
            'must_change_password' => false,
        ]);
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_notification_is_not_sent_when_transaction_rolls_back(): void
    {
        $user = $this->makeUser(['notifications.view', 'sales.view']);

        try {
            DB::transaction(function (): void {
                DB::afterCommit(function (): void {
                    event(new ErpDomainEvent(
                        eventKey: 'sale_order.created',
                        variables: [
                            'customer_name' => 'عميل ملغى',
                            'invoice_number' => 'INV-ROLLBACK-1',
                            'total_amount' => '100.00 ر.س',
                        ],
                        requiredPermission: 'sales.view',
                        dedupKey: 'sale_order.created:rollback-test',
                    ));
                });

                throw new \RuntimeException('Simulated financial failure');
            });
        } catch (\RuntimeException) {
            // Expected rollback
        }

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_prevents_duplicate_notifications_with_same_dedup_key(): void
    {
        $user = $this->makeUser(['notifications.view', 'sales.view']);

        $event = new ErpDomainEvent(
            eventKey: 'sale_order.created',
            variables: [
                'customer_name' => 'عميل النور',
                'invoice_number' => 'INV-001',
                'total_amount' => '500.00 ر.س',
            ],
            requiredPermission: 'sales.view',
            dedupKey: 'sale_order.created:1001',
        );

        event($event);
        event($event);

        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_respects_branch_isolation_and_module_permissions(): void
    {
        $business = Business::create(['name' => 'شركة الاختبار']);
        $branchA = Branch::create(['business_id' => $business->id, 'name' => 'الفرع أ', 'code' => 'BR-A']);
        $branchB = Branch::create(['business_id' => $business->id, 'name' => 'الفرع ب', 'code' => 'BR-B']);

        $userBranchA = $this->makeUser(['notifications.view', 'sales.view'], $branchA->id);
        $userBranchB = $this->makeUser(['notifications.view', 'sales.view'], $branchB->id);
        $userNoSales = $this->makeUser(['notifications.view'], $branchA->id);
        $supervisor = $this->makeUser(['notifications.view', 'sales.view', 'branches.view_all'], $branchB->id);

        event(new ErpDomainEvent(
            eventKey: 'sale_order.created',
            variables: [
                'customer_name' => 'عميل أ',
                'invoice_number' => 'INV-A-1',
                'total_amount' => '250.00 ر.س',
            ],
            branchId: $branchA->id,
            actionUrl: '/sales/55',
            requiredPermission: 'sales.view',
            dedupKey: 'sale_order.created:55',
        ));

        $this->assertSame(1, $userBranchA->notifications()->count());
        $this->assertSame(0, $userBranchB->notifications()->count());
        $this->assertSame(0, $userNoSales->notifications()->count());
        $this->assertSame(1, $supervisor->notifications()->count());
    }

    public function test_real_contact_creation_renders_active_template_and_notifies(): void
    {
        $user = $this->makeUser(['notifications.view', 'contacts.customers.view']);

        NotificationTemplate::create([
            'name' => 'قالب عميل جديد',
            'event' => 'contact.created',
            'channel' => 'whatsapp',
            'body' => 'تم تسجيل {{contact_type}}: {{contact_name}} بنجاح',
            'is_active' => true,
        ]);

        Contact::create([
            'type' => 'customer',
            'name' => 'شركة المستقبل',
            'phone' => '0509998877',
            'is_active' => true,
        ]);

        $notif = $user->notifications()->first();
        $this->assertNotNull($notif);
        $this->assertSame('تم تسجيل عميل: شركة المستقبل بنجاح', $notif->data['message']);
        $this->assertSame('contact.created', $notif->data['event']);
    }
}
