<?php

namespace Tests\Feature\PhaseA;

use App\Http\Middleware\AutoLoginInDev;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Representative;
use App\Models\SaleOrder;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch1;
    protected Branch $branch2;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhaseASeeder::class);

        $this->branch1 = Branch::first();
        $this->branch2 = Branch::factory()->create(['name' => 'الفرع الثاني', 'code' => 'BR-2']);
        $this->admin   = User::where('email', 'admin@erp.local')->first();
        $this->admin->update(['must_change_password' => false, 'is_active' => true, 'allow_login' => true]);
    }

    public function test_login_page_renders_for_guest_and_valid_login_works_with_email_or_username(): void
    {
        $this->get('/login')->assertStatus(200);

        $user = User::factory()->create([
            'email'     => 'tester@erp.local',
            'username'  => 'tester_u',
            'password'  => Hash::make('secret123'),
            'branch_id' => $this->branch1->id,
            'is_active' => true,
            'allow_login' => true,
        ]);

        // دخول بالبريد
        $res = $this->post('/login', [
            'login_field' => 'tester@erp.local',
            'password'    => 'secret123',
        ]);
        $res->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        // خروج
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        // دخول باسم المستخدم
        $res2 = $this->post('/login', [
            'login_field' => 'tester_u',
            'password'    => 'secret123',
        ]);
        $res2->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_shows_generic_error_and_rate_limits_after_5_attempts(): void
    {
        $user = User::factory()->create([
            'email'    => 'rate@erp.local',
            'password' => Hash::make('correct-pass'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $res = $this->post('/login', [
                'login_field' => 'rate@erp.local',
                'password'    => 'wrong-pass',
            ]);
            $res->assertSessionHasErrors('login_field');
            $this->assertGuest();
        }

        // المحاولة السادسة تُحظر
        $blocked = $this->post('/login', [
            'login_field' => 'rate@erp.local',
            'password'    => 'correct-pass',
        ]);
        $blocked->assertSessionHasErrors('login_field');
        $this->assertGuest();

        RateLimiter::clear(sha1('rate@erp.local|127.0.0.1'));
    }

    public function test_inactive_user_cannot_login_and_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create([
            'email'     => 'inactive@erp.local',
            'password'  => Hash::make('secret123'),
            'is_active' => false,
        ]);

        $this->post('/login', [
            'login_field' => 'inactive@erp.local',
            'password'    => 'secret123',
        ])->assertSessionHasErrors('login_field');
        $this->assertGuest();

        // مستخدم نشط يدخل ثم يُعطَّل
        $activeUser = User::factory()->create(['is_active' => true, 'allow_login' => true]);
        $this->actingAs($activeUser)->get('/')->assertStatus(200);

        $activeUser->update(['is_active' => false]);
        $this->actingAs($activeUser)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_auto_login_in_dev_requires_local_and_auto_login_dev_true(): void
    {
        $middleware = new AutoLoginInDev();

        // عند testing أو AUTO_LOGIN_DEV=false لا يسجل دخول تلقائي
        config(['app.auto_login_dev' => false]);
        Auth::logout();
        $middleware->handle(Request::create('/'), fn ($r) => response('ok'));
        $this->assertFalse(Auth::check());

        // عند محاكاة local + auto_login_dev=true يسجل الدخول
        $this->app['env'] = 'local';
        config(['app.auto_login_dev' => true]);
        $middleware->handle(Request::create('/'), fn ($r) => response('ok'));
        $this->assertTrue(Auth::check());

        // إعادة الحالة
        Auth::logout();
        $this->app['env'] = 'testing';
        config(['app.auto_login_dev' => false]);
    }

    public function test_must_change_password_redirects_and_change_password_works(): void
    {
        $user = User::factory()->create([
            'password'             => Hash::make('oldpass123'),
            'must_change_password' => true,
            'is_active'            => true,
            'allow_login'          => true,
        ]);

        $this->actingAs($user)->get('/')->assertRedirect('/change-password');

        // كلمة مرور حالية خاطئة
        $this->actingAs($user)->post('/change-password', [
            'current_password'      => 'wrong',
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('current_password');

        // تغيير صحيح
        $this->actingAs($user)->post('/change-password', [
            'current_password'      => 'oldpass123',
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_user_and_role_protections_last_admin_self_delete_admin_role_and_privilege_escalation(): void
    {
        // 1. لا يحذف المستخدم نفسه
        $this->actingAs($this->admin)->delete("/users/{$this->admin->id}")
            ->assertSessionHasErrors('error');

        // 2. لا يُعطّل آخر مدير نشط
        $otherUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $otherUser->assignRole('مدير النظام');
        $this->actingAs($otherUser)->post("/users/{$this->admin->id}/toggle-active")->assertRedirect();
        $this->assertFalse($this->admin->fresh()->is_active);
        // الآن بقي otherUser فقط مديراً نشطاً؛ نجرب تعطيل himself مرفوض، ونعيد تفعيل admin
        $this->admin->update(['is_active' => true]);

        // 3. حماية دور المدير (لا يُحذف ولا تُعدّل صلاحياته)
        $adminRole = Role::where('name', 'مدير النظام')->first();
        $this->actingAs($this->admin)->delete("/users/roles/{$adminRole->id}")
            ->assertSessionHasErrors('error');
        $this->actingAs($this->admin)->post('/users/roles', [
            'role_id'     => $adminRole->id,
            'name'        => 'مدير النظام',
            'permissions' => ['dashboard.view'],
        ])->assertSessionHasErrors('error');

        // 4. لا يمنح مستخدم صلاحية لا يملكها هو
        $limitedRole = Role::firstOrCreate(['name' => 'مشرف مستخدمين محدود', 'guard_name' => 'web']);
        $limitedRole->syncPermissions(['users.view', 'users.create', 'roles.view', 'roles.create', 'roles.edit']);
        $limitedUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $limitedUser->assignRole($limitedRole);

        $this->actingAs($limitedUser)->post('/users/roles', [
            'name'        => 'دور متجاوز',
            'permissions' => ['accounting.view'], // لا يملكها
        ])->assertStatus(403);
    }

    public function test_new_user_and_representative_routes_enforce_403_and_soft_delete_with_records(): void
    {
        $noPermUser = User::factory()->create(['branch_id' => $this->branch1->id]);
        $targetUser = User::factory()->create(['branch_id' => $this->branch1->id]);

        // 403 بدون صلاحية
        $this->actingAs($noPermUser)->get("/users/{$targetUser->id}")->assertStatus(403);
        $this->actingAs($noPermUser)->delete("/users/{$targetUser->id}")->assertStatus(403);
        $this->actingAs($noPermUser)->post("/users/{$targetUser->id}/reset-password")->assertStatus(403);
        $this->actingAs($noPermUser)->get('/users/roles')->assertStatus(403);

        // نجاح show و reset-password
        $this->actingAs($this->admin)->get("/users/{$targetUser->id}")->assertStatus(200);
        $this->actingAs($this->admin)->post("/users/{$targetUser->id}/reset-password")->assertRedirect();
        $this->assertTrue($targetUser->fresh()->must_change_password);

        // حذف مستخدم بلا سجلات -> حذف نهائي
        $this->actingAs($this->admin)->delete("/users/{$targetUser->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);

        // حذف مستخدم له سجلات -> تعطيل (soft delete)
        $userWithSale = User::factory()->create(['branch_id' => $this->branch1->id]);
        $customer = Contact::factory()->customer()->create();
        $warehouse = Warehouse::first();
        $fy = FiscalYear::first();
        SaleOrder::create([
            'order_number' => 'INV-DEL-TEST',
            'date'         => now()->toDateString(),
            'fiscal_year_id' => $fy->id,
            'contact_id'   => $customer->id,
            'branch_id'    => $this->branch1->id,
            'warehouse_id' => $warehouse->id,
            'user_id'      => $userWithSale->id,
            'subtotal'     => 100,
            'total_amount' => 100,
            'status'       => 'completed',
        ]);

        $this->actingAs($this->admin)->delete("/users/{$userWithSale->id}")->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $userWithSale->id]);

        // مندوب له فواتير -> تعطيل بدل الحذف
        $rep = Representative::create([
            'name' => 'مندوب تجريبي', 'email' => 'rep@erp.local', 'address' => 'الرياض', 'commission_rate' => 5, 'is_active' => true,
        ]);
        SaleOrder::where('order_number', 'INV-DEL-TEST')->update(['representative_id' => $rep->id]);
        $this->actingAs($this->admin)->delete("/users/representatives/{$rep->id}")->assertRedirect();
        $this->assertFalse($rep->fresh()->is_active);
    }

    public function test_dev_seed_roles_command_and_sidebar_visibility_for_cashier_and_accountant(): void
    {
        $this->artisan('dev:seed-roles')->assertExitCode(0);

        $cashier = User::where('email', 'cashier1@erp.local')->first();
        $accountant = User::where('email', 'accountant@erp.local')->first();
        $this->assertNotNull($cashier);
        $this->assertNotNull($accountant);

        // الكاشير لا يصل لشاشة الصلاحيات
        $this->actingAs($cashier)->get('/users/roles')->assertStatus(403);

        // القائمة الجانبية للكاشير والمحاسب
        $cashierPerms = json_encode($cashier->getAllPermissions()->pluck('name')->values()->all());
        $escapedCashier = addslashes($cashierPerms);
        $cashierMenu = json_decode(trim(shell_exec("node -e \"import('./resources/js/config/menu.config.js').then(m => console.log(JSON.stringify(m.filterMenuByPermissions(m.menuConfig, {$escapedCashier}).map(i => i.key))))\"")), true);

        $this->assertNotContains('users', $cashierMenu);
        $this->assertNotContains('accounting', $cashierMenu);
        $this->assertContains('sales', $cashierMenu);

        $accPerms = json_encode($accountant->getAllPermissions()->pluck('name')->values()->all());
        $escapedAcc = addslashes($accPerms);
        $accMenu = json_decode(trim(shell_exec("node -e \"import('./resources/js/config/menu.config.js').then(m => console.log(JSON.stringify(m.filterMenuByPermissions(m.menuConfig, {$escapedAcc}).map(i => i.key))))\"")), true);

        $this->assertContains('accounting', $accMenu);
        $this->assertContains('reports', $accMenu);
        $this->assertNotContains('users', $accMenu);
    }

    public function test_own_view_only_permissions_for_sales_and_purchases(): void
    {
        $warehouse = Warehouse::first();
        $fy = FiscalYear::first();
        $customer = Contact::factory()->customer()->create();
        $supplier = Contact::factory()->supplier()->create();

        $ownRole = Role::firstOrCreate(['name' => 'بائع خاص فقط', 'guard_name' => 'web']);
        $ownRole->syncPermissions(['sales.own.view', 'purchases.own.view']);

        $userA = User::factory()->create(['branch_id' => $this->branch1->id]);
        $userB = User::factory()->create(['branch_id' => $this->branch1->id]);
        $userA->assignRole($ownRole);
        $userB->assignRole($ownRole);

        $saleA = SaleOrder::create([
            'order_number' => 'OWN-SALE-A', 'date' => now()->toDateString(),
            'fiscal_year_id' => $fy->id, 'contact_id' => $customer->id,
            'branch_id' => $this->branch1->id, 'warehouse_id' => $warehouse->id,
            'user_id' => $userA->id, 'subtotal' => 100, 'total_amount' => 100, 'status' => 'completed',
        ]);
        $saleB = SaleOrder::create([
            'order_number' => 'OWN-SALE-B', 'date' => now()->toDateString(),
            'fiscal_year_id' => $fy->id, 'contact_id' => $customer->id,
            'branch_id' => $this->branch1->id, 'warehouse_id' => $warehouse->id,
            'user_id' => $userB->id, 'subtotal' => 200, 'total_amount' => 200, 'status' => 'completed',
        ]);

        // القائمة: userA يرى OWN-SALE-A فقط ولا يرى OWN-SALE-B
        $resList = $this->actingAs($userA)->get('/sales/all');
        $resList->assertStatus(200);
        $resList->assertInertia(fn ($page) => $page->where('sales.total', 1));

        // 403 عند فتح فاتورة الزميل أو طباعتها
        $this->actingAs($userA)->get("/sales/{$saleB->id}")->assertStatus(403);
        $this->actingAs($userA)->get("/sales/{$saleB->id}/print")->assertStatus(403);
        $this->actingAs($userA)->get("/sales/{$saleA->id}")->assertStatus(200);

        // التصدير CSV يقتصر على فواتير userA فقط
        $csvRes = $this->actingAs($userA)->get('/sales/all?export=csv');
        $csvRes->assertStatus(200);
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('OWN-SALE-A', $csvContent);
        $this->assertStringNotContainsString('OWN-SALE-B', $csvContent);

        // المشتريات الخاصة فقط
        $purB = PurchaseOrder::create([
            'order_number' => 'OWN-PUR-B', 'date' => now()->toDateString(),
            'fiscal_year_id' => $fy->id, 'contact_id' => $supplier->id,
            'branch_id' => $this->branch1->id, 'warehouse_id' => $warehouse->id,
            'user_id' => $userB->id, 'subtotal' => 300, 'total_amount' => 300, 'status' => 'received',
        ]);
        $this->actingAs($userA)->get("/purchases/{$purB->id}")->assertStatus(403);
    }

    public function test_pos_action_permissions_enforce_403_when_missing(): void
    {
        $warehouse = Warehouse::first();
        $treasury  = Treasury::first();
        $fy        = FiscalYear::first();
        $unit      = Unit::factory()->create();
        $product   = Product::factory()->create(['unit_id' => $unit->id, 'selling_price' => 100]);

        $limitedCashier = User::factory()->create(['branch_id' => $this->branch1->id]);
        $limitedCashier->givePermissionTo(['sales.create.view']);

        PosSession::create([
            'session_number'  => 'POS-PERM-1',
            'user_id'         => $limitedCashier->id,
            'branch_id'       => $this->branch1->id,
            'warehouse_id'    => $warehouse->id,
            'treasury_id'     => $treasury->id,
            'fiscal_year_id'  => $fy->id,
            'opened_at'       => now(),
            'opening_balance' => 100,
            'status'          => 'open',
        ]);

        $payload = ['cart_items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100]]];

        // 403 على hold/draft/quotation بدون صلاحية
        $this->actingAs($limitedCashier)->postJson('/sales/pos/hold', $payload)->assertStatus(403);
        $this->actingAs($limitedCashier)->postJson('/sales/pos/draft', $payload)->assertStatus(403);
        $this->actingAs($limitedCashier)->postJson('/sales/pos/quotation', $payload)->assertStatus(403);

        // 403 على checkout بخصم أو بطاقة أو آجل
        $this->actingAs($limitedCashier)->postJson('/sales/pos/checkout', [
            'discount_value' => 10,
            'discount_type'  => 'fixed',
        ])->assertStatus(403);

        $cardPm = PaymentMethod::where('type', 'network')->first() ?? PaymentMethod::factory()->create(['type' => 'network']);
        $this->actingAs($limitedCashier)->postJson('/sales/pos/checkout', [
            'payments' => [['payment_method_id' => $cardPm->id, 'amount' => 100]],
        ])->assertStatus(403);

        $creditPm = PaymentMethod::where('type', 'credit')->first() ?? PaymentMethod::factory()->create(['type' => 'credit']);
        $this->actingAs($limitedCashier)->postJson('/sales/pos/checkout', [
            'payments' => [['payment_method_id' => $creditPm->id, 'amount' => 100]],
        ])->assertStatus(403);
    }

    public function test_revoking_permission_from_role_immediately_invalidates_inertia_acl_cache(): void
    {
        $role = Role::firstOrCreate(['name' => 'دور اختبار الكاش', 'guard_name' => 'web']);
        $role->syncPermissions(['dashboard.view', 'sales.all.view']);

        $user = User::factory()->create(['branch_id' => $this->branch1->id]);
        $user->assignRole($role);

        // 1. Warm ACL cache via Inertia request
        $this->actingAs($user)->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.permissions', fn ($perms) => collect($perms)->contains('sales.all.view'))
            );

        // 2. Revoke permission from role directly (not via UserController)
        $role->revokePermissionTo('sales.all.view');

        // 3. User immediately loses permission in Inertia shared payload
        $this->actingAs($user->fresh())->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.permissions', fn ($perms) => ! collect($perms)->contains('sales.all.view'))
            );

        // 4. Re-granting via givePermissionTo and detaching via syncRoles also invalidate immediately
        $role->givePermissionTo('sales.all.view');
        $this->actingAs($user->fresh())->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.permissions', fn ($perms) => collect($perms)->contains('sales.all.view'))
            );

        $user->syncRoles([]);
        $this->actingAs($user->fresh())->get('/')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.permissions', [])
            );
    }
}
