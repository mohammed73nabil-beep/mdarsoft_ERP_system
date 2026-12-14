<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AccountingSettingsController extends Controller
{
    private const EXPECTED_TYPES = [
        'sales_revenue'          => 'revenue',
        'other_revenue'          => 'revenue',
        'inventory_gain'         => 'revenue',
        'ar'                     => 'asset',
        'input_tax'              => 'asset',
        'inventory'              => 'asset',
        'cash'                   => 'asset',
        'bank'                   => 'asset',
        'network'                => 'asset',
        'notes_receivable'       => 'asset',
        'ap'                     => 'liability',
        'output_tax'             => 'liability',
        'notes_payable'          => 'liability',
        'opening_balances'       => 'equity',
        'cogs'                   => 'expense',
        'purchase_cost_variance' => 'expense',
        'inventory_loss'         => 'expense',
        'damaged_loss'           => 'expense',
        'rounding_diff'          => 'expense',
    ];

    private const SETTING_DEFINITIONS = [
        ['key' => 'sales_revenue', 'label' => 'حساب إيرادات المبيعات', 'group' => 'المبيعات'],
        ['key' => 'ar', 'label' => 'حساب الذمم المدينة (العملاء)', 'group' => 'المبيعات'],
        ['key' => 'output_tax', 'label' => 'حساب ضريبة المخرجات (VAT)', 'group' => 'المبيعات'],
        ['key' => 'cogs', 'label' => 'حساب تكلفة البضاعة المباعة (COGS)', 'group' => 'المبيعات'],
        ['key' => 'ap', 'label' => 'حساب الذمم الدائنة (الموردين)', 'group' => 'المشتريات'],
        ['key' => 'input_tax', 'label' => 'حساب ضريبة المدخلات (VAT)', 'group' => 'المشتريات'],
        ['key' => 'purchase_cost_variance', 'label' => 'حساب فروقات تكلفة المشتريات', 'group' => 'المشتريات'],
        ['key' => 'inventory', 'label' => 'حساب المخزون', 'group' => 'المخزون'],
        ['key' => 'inventory_gain', 'label' => 'حساب مكاسب جرد المخزون', 'group' => 'المخزون'],
        ['key' => 'inventory_loss', 'label' => 'حساب خسائر جرد المخزون', 'group' => 'المخزون'],
        ['key' => 'damaged_loss', 'label' => 'حساب خسائر المخزون التالف', 'group' => 'المخزون'],
        ['key' => 'cash', 'label' => 'حساب الصندوق الرئيسي', 'group' => 'النقدية والبنوك'],
        ['key' => 'bank', 'label' => 'حساب البنك الرئيسي', 'group' => 'النقدية والبنوك'],
        ['key' => 'network', 'label' => 'حساب شبكة الدفع', 'group' => 'النقدية والبنوك'],
        ['key' => 'notes_receivable', 'label' => 'حساب أوراق القبض (شيكات واردة)', 'group' => 'النقدية والبنوك'],
        ['key' => 'notes_payable', 'label' => 'حساب أوراق الدفع (شيكات صادرة)', 'group' => 'النقدية والبنوك'],
        ['key' => 'opening_balances', 'label' => 'حساب الأرصدة الافتتاحية', 'group' => 'أخرى'],
        ['key' => 'rounding_diff', 'label' => 'حساب فروق التقريب', 'group' => 'أخرى'],
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.settings.view') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض إعدادات المحاسبة.'
        );

        $saved = AccountingSetting::query()->pluck('account_id', 'key')->all();
        $accountsByCode = Account::query()->pluck('id', 'code')->all();

        $settings = array_map(function (array $def) use ($saved, $accountsByCode) {
            $defaultCode = AccountingSetting::DEFAULT_CODE_MAP[$def['key']] ?? null;
            $accountId = $saved[$def['key']] ?? ($defaultCode ? ($accountsByCode[$defaultCode] ?? null) : null);

            return [
                'key'          => $def['key'],
                'label'        => $def['label'],
                'group'        => $def['group'],
                'default_code' => $defaultCode,
                'account_id'   => $accountId ? (int) $accountId : '',
            ];
        }, self::SETTING_DEFINITIONS);

        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_header', false)
            ->where('is_parent', false)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar', 'type']);

        return Inertia::render('Accounting/Settings/Index', [
            'settings' => $settings,
            'accounts' => $accounts,
            'can'      => [
                'edit' => (bool) ($user?->can('accounting.settings.edit') || $user?->can('accounting.view')),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.settings.edit') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بتعديل إعدادات المحاسبة.'
        );

        $validKeys = array_keys(AccountingSetting::DEFAULT_CODE_MAP);

        $validated = $request->validate([
            'settings'              => ['required', 'array'],
            'settings.*.key'        => ['required', 'string', 'in:' . implode(',', $validKeys)],
            'settings.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
        ]);

        $accountIds = array_unique(array_map(fn ($s) => (int) $s['account_id'], $validated['settings']));
        $accounts = Account::whereIn('id', $accountIds)->withCount('children')->get()->keyBy('id');

        foreach ($validated['settings'] as $item) {
            $acc = $accounts->get((int) $item['account_id']);
            if (!$acc || !$acc->is_active || $acc->is_header || $acc->is_parent || $acc->children_count > 0) {
                return redirect()->back()->withErrors([
                    'error' => "الحساب المحدد للبند ({$item['key']}) يجب أن يكون حساباً فرعياً نشطاً وقابلاً للترحيل.",
                ]);
            }
            $expectedType = self::EXPECTED_TYPES[$item['key']] ?? null;
            if ($expectedType && $acc->type !== $expectedType) {
                return redirect()->back()->withErrors([
                    'error' => "نوع الحساب المحدد للبند ({$item['key']}) لا يتوافق مع الطبيعة المحاسبية المطلوبة ({$expectedType}).",
                ]);
            }
        }

        DB::transaction(function () use ($validated, $user) {
            foreach ($validated['settings'] as $item) {
                AccountingSetting::updateOrCreate(
                    ['key' => $item['key']],
                    [
                        'account_id' => (int) $item['account_id'],
                        'updated_by' => $user?->id,
                    ]
                );
            }
        });

        return redirect()->back()->with('success', 'تم حفظ إعدادات التوجيه المحاسبي بنجاح.');
    }
}
