<?php

namespace Tests\Feature\PhaseA;

use App\Models\Branch;
use App\Models\Representative;
use App\Models\User;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuditScreenshotFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhaseASeeder::class);
        $this->artisan('dev:seed-roles')->assertExitCode(0);
    }

    public function test_dashboard_hides_financial_data_and_routes_return_403_for_cashier_and_storekeeper(): void
    {
        $cashier = User::where('email', 'cashier1@erp.local')->first();
        $storekeeper = User::where('email', 'storekeeper1@erp.local')->first();
        $accountant = User::where('email', 'accountant@erp.local')->first();
        $admin = User::where('email', 'admin@erp.local')->first();
        $admin->update(['must_change_password' => false]);

        // 1. الكاشير: لا مؤشرات مالية، لا دليل حسابات، بطاقات المبيعات والمنتجات فقط
        $this->actingAs($cashier)->get('/')->assertStatus(200)->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats', null)
            ->where('recentAccounts', null)
            ->where('abilities.view_finance', false)
            ->where('abilities.view_accounts', false)
            ->where('abilities.create_journal', false)
            ->where('modules', fn ($mods) => collect($mods)->pluck('key')->sort()->values()->all() === ['products', 'sales'])
        );

        // مسارات المحاسبة والحسابات تعطي 403 للكاشير
        $this->actingAs($cashier)->get('/accounts')->assertStatus(403);
        $this->actingAs($cashier)->get('/accounting')->assertStatus(403);
        $this->actingAs($cashier)->get('/accounting/journals')->assertStatus(403);
        $this->actingAs($cashier)->get('/journal')->assertStatus(403);

        // 2. أمين المخزن: لا مؤشرات مالية، بطاقات المخزون والمنتجات فقط
        $this->actingAs($storekeeper)->get('/')->assertStatus(200)->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats', null)
            ->where('recentAccounts', null)
            ->where('modules', fn ($mods) => collect($mods)->pluck('key')->sort()->values()->all() === ['inventory', 'products'])
        );
        $this->actingAs($storekeeper)->get('/accounts')->assertStatus(403);
        $this->actingAs($storekeeper)->get('/accounting')->assertStatus(403);

        // 3. المحاسب: يرى المؤشرات المالية وبطاقة المحاسبة (ولا يرى المخازن/المنتجات)
        $this->actingAs($accountant)->get('/')->assertStatus(200)->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('abilities.view_finance', true)
            ->where('abilities.create_journal', true)
            ->whereNot('stats', null)
            ->where('modules', fn ($mods) => collect($mods)->pluck('key')->sort()->values()->all() === ['accounting', 'accounts', 'purchases', 'sales'])
        );

        // 4. المدير: يرى كل المؤشرات والحسابات وكل البطاقات الست
        $this->actingAs($admin)->get('/')->assertStatus(200)->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('abilities.view_finance', true)
            ->where('abilities.view_accounts', true)
            ->whereNot('stats', null)
            ->whereNot('recentAccounts', null)
            ->has('modules', 6)
        );
    }

    public function test_header_receives_actual_logged_in_user_name_not_hardcoded_admin(): void
    {
        $cashier = User::where('email', 'cashier1@erp.local')->first();

        $this->actingAs($cashier)->get('/')->assertStatus(200)->assertInertia(fn ($page) => $page
            ->where('auth.user.name', 'كاشير فرع 1')
            ->where('auth.user.roles.0', 'كاشير')
        );
    }

    public function test_login_page_html_has_no_prefilled_admin_credentials(): void
    {
        $res = $this->get('/login');
        $res->assertStatus(200);
        $content = $res->getContent();
        $this->assertStringNotContainsString('admin@erp.local', $content);

        // والتحقق من ملف Login.jsx مباشرة بأنه لا يحوي القيم الافتراضية
        $jsx = file_get_contents(resource_path('js/Pages/Auth/Login.jsx'));
        $this->assertStringNotContainsString('admin@erp.local', $jsx);
        $this->assertStringContainsString("login_field: ''", $jsx);
        $this->assertStringContainsString("password: ''", $jsx);
    }

    public function test_all_permissions_in_database_have_arabic_labels_in_central_file(): void
    {
        $path = resource_path('js/config/permissionLabels.json');
        $this->assertFileExists($path);

        $data = json_decode(file_get_contents($path), true);
        $this->assertIsArray($data);
        $permLabels = $data['permissions'] ?? [];
        $groupLabels = $data['groups'] ?? [];

        $dbPermissions = DB::table('permissions')->pluck('name')->all();
        $this->assertNotEmpty($dbPermissions);

        $missingPerms = [];
        $missingGroups = [];
        foreach ($dbPermissions as $perm) {
            if (empty($permLabels[$perm])) {
                $missingPerms[] = $perm;
            }
            $group = strtolower(explode('.', $perm)[0] ?? '');
            if (empty($groupLabels[$group])) {
                $missingGroups[$group] = true;
            }
        }

        $this->assertEmpty($missingPerms, 'صلاحيات بدون تسمية عربية: ' . implode(', ', $missingPerms));
        $this->assertEmpty($missingGroups, 'مجموعات بدون تسمية عربية: ' . implode(', ', array_keys($missingGroups)));
    }

    public function test_representatives_search_pagination_and_server_export_with_403_protection(): void
    {
        $admin = User::where('email', 'admin@erp.local')->first();
        $admin->update(['must_change_password' => false]);
        $cashier = User::where('email', 'cashier1@erp.local')->first();

        for ($i = 1; $i <= 12; $i++) {
            Representative::create([
                'name'            => $i === 1 ? '=SUM(1,1) مندوب اختبار' : "مندوب {$i}",
                'email'           => "rep{$i}@erp.local",
                'phone'           => "05000000{$i}",
                'address'         => "الرياض حي {$i}",
                'commission_rate' => $i,
                'is_active'       => true,
            ]);
        }

        // بحث + per_page=10
        $this->actingAs($admin)->get('/users/representatives?per_page=10&search=مندوب 1')
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('Users/Representatives')
                ->where('filters.per_page', 10)
            );

        // تصدير CSV خادمي + تعقيم '='
        $csvRes = $this->actingAs($admin)->get('/users/representatives?export=csv');
        $csvRes->assertStatus(200);
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=SUM(1,1)", $csv);

        // مستخدم بلا صلاحية يأخذ 403 على القائمة والتصدير
        $this->actingAs($cashier)->get('/users/representatives')->assertStatus(403);
        $this->actingAs($cashier)->get('/users/representatives?export=csv')->assertStatus(403);
    }
}
