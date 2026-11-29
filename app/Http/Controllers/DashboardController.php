<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $canViewFinance   = $user?->can('accounting.view')
            || $user?->can('reports.profit_loss.view')
            || $user?->can('accounts.view')
            || $user?->can('general_accounts.view');
        $canViewAccounts  = (bool) $user?->can('accounts.view');
        $canCreateJournal = (bool) ($user?->can('accounting.view') || $user?->can('journal.create'));

        // لا تُرسَل المؤشرات المالية إلا لمن يملك صلاحية محاسبية
        $stats = null;
        if ($canViewFinance) {
            $stats = [
                'totalRevenue'        => number_format(0, 2),
                'totalExpenses'       => number_format(0, 2),
                'netProfit'           => number_format(0, 2),
                'cashBankBalance'     => number_format(0, 2),
                'activeAccountsCount' => Account::count(),
                'totalJournalsCount'  => 0,
            ];
        }

        // لا يُرسَل دليل الحسابات إلا لمن يملك accounts.view
        $recentAccounts = null;
        if ($canViewAccounts) {
            $recentAccounts = Account::where('is_active', true)
                ->where('is_header', false)
                ->orderBy('code')
                ->take(6)
                ->get();
        }

        // بطاقات الوصول السريع تطابق صلاحيات menu.config.js
        $allModules = [
            ['key' => 'sales',      'title' => 'المبيعات',          'link' => '/sales',      'permission' => 'sales.view',      'color' => 'from-[#1E6CB6] to-[#15528A]'],
            ['key' => 'purchases',  'title' => 'المشتريات',         'link' => '/purchases',  'permission' => 'purchases.view',  'color' => 'from-[#6366F1] to-[#4F46E5]'],
            ['key' => 'inventory',  'title' => 'المخازن',           'link' => '/inventory',  'permission' => 'inventory.view',  'color' => 'from-[#10B981] to-[#059669]'],
            ['key' => 'accounts',   'title' => 'الحسابات والشجرة',  'link' => '/accounts',   'permission' => 'accounts.view',   'color' => 'from-[#0284C7] to-[#0369A1]'],
            ['key' => 'accounting', 'title' => 'القيود والمحاسبة',  'link' => '/accounting', 'permission' => 'accounting.view', 'color' => 'from-[#8B5CF6] to-[#7C3AED]'],
            ['key' => 'products',   'title' => 'المنتجات',          'link' => '/products',   'permission' => 'products.view',   'color' => 'from-[#F97316] to-[#EA580C]'],
        ];

        $modules = array_values(array_filter(
            $allModules,
            fn (array $m) => $user && $user->can($m['permission'])
        ));

        return Inertia::render('Dashboard', [
            'stats'          => $stats,
            'recentAccounts' => $recentAccounts,
            'modules'        => $modules,
            'abilities'      => [
                'view_finance'   => (bool) $canViewFinance,
                'view_accounts'  => $canViewAccounts,
                'create_journal' => $canCreateJournal,
            ],
        ]);
    }
}
