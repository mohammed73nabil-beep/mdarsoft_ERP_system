<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBankAccountRequest;
use App\Http\Requests\UpdateBankAccountRequest;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Services\JournalService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('bank_accounts.view'), 403, 'غير مصرح لك بعرض الحسابات البنكية.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user->branch_id ? (int) $user->branch_id : -1);

        $query = BankAccount::query()
            ->with([
                'branch:id,name,code',
                'account:id,code,name,name_ar,type,is_active',
            ])
            ->orderBy('id');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        }

        if ($request->filled('is_active') && $request->input('is_active') !== 'all') {
            $query->where('is_active', $request->input('is_active') === '1');
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('bank_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%")
                    ->orWhere('iban', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($aq) => $aq
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                    )
                    ->orWhereHas('branch', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $bankAccounts = $query->get();
        $accountBalances = $this->journalService->accountBalancesSummary($selectedBranchId);

        $rows = $bankAccounts->map(function (BankAccount $bank) use ($accountBalances) {
            $stats = $accountBalances[(int) $bank->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $balanceUnits = $stats['debit_units'] - $stats['credit_units'];
            $hasLinks = $bank->hasOperationalLinks();

            return [
                'id'                    => $bank->id,
                'branch_id'             => $bank->branch_id,
                'branch_name'           => $bank->branch?->name,
                'bank_name'             => $bank->bank_name,
                'account_number'        => $bank->account_number,
                'iban'                  => $bank->iban,
                'account_id'            => $bank->account_id,
                'account_code'          => $bank->account?->code,
                'account_name'          => $bank->account?->name_ar ?: $bank->account?->name,
                'is_active'             => (bool) $bank->is_active,
                'balance'               => (float) $this->journalService->scaledUnitsToDecimal($balanceUnits),
                'balance_decimal'       => $this->journalService->scaledUnitsToDecimal($balanceUnits),
                'has_operational_links' => $hasLinks,
                'created_at'            => $bank->created_at?->format('Y-m-d'),
            ];
        })->values();

        $branchesQuery = Branch::query()->where('is_active', true)->orderBy('id');
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $leafAccounts = Account::query()
            ->where('is_active', true)
            ->where('is_header', false)
            ->where('is_parent', false)
            ->whereDoesntHave('children')
            ->orderByRaw("CASE WHEN type = 'asset' THEN 0 ELSE 1 END")
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar', 'type']);

        return Inertia::render('GeneralLedger/BankAccounts/Index', [
            'bankAccounts' => $rows,
            'branches'     => $branchesQuery->get(['id', 'name']),
            'accounts'     => $leafAccounts->map(fn (Account $a) => [
                'id'   => $a->id,
                'code' => $a->code,
                'name' => $a->name_ar ?: $a->name,
                'type' => $a->type,
            ])->values(),
            'metrics' => [
                'total_count'   => $rows->count(),
                'active_count'  => $rows->where('is_active', true)->count(),
                'total_balance' => (float) $rows->sum('balance'),
            ],
            'filters' => [
                'search'    => (string) $request->input('search', ''),
                'branch_id' => $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'is_active' => (string) $request->input('is_active', 'all'),
            ],
            'defaultBranchId' => $user->branch_id,
            'can' => [
                'create'            => (bool) $user->can('bank_accounts.create'),
                'edit'              => (bool) $user->can('bank_accounts.edit'),
                'delete'            => (bool) $user->can('bank_accounts.edit'),
                'toggle_active'     => (bool) $user->can('bank_accounts.edit'),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function store(StoreBankAccountRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        try {
            DB::transaction(fn () => BankAccount::create($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم إضافة الحساب البنكي بنجاح.');
    }

    public function update(UpdateBankAccountRequest $request, BankAccount $bankAccount): RedirectResponse
    {
        $validated = $request->validated();
        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = (bool) $validated['is_active'];
        }

        try {
            DB::transaction(fn () => $bankAccount->update($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم تحديث بيانات الحساب البنكي بنجاح.');
    }

    public function toggleActive(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_accounts.edit'), 403, 'غير مصرح لك بتعديل حالة الحساب البنكي.');

        if (! $user->can('branches.view_all') && (! $user->branch_id || (int) $bankAccount->branch_id !== (int) $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل حساب بنكي تابع لفرع آخر.');
        }

        try {
            DB::transaction(fn () => $bankAccount->update(['is_active' => ! $bankAccount->is_active]));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        $msg = $bankAccount->is_active ? 'تم تفعيل الحساب البنكي بنجاح.' : 'تم تعطيل الحساب البنكي بنجاح.';

        return redirect()->back()->with('success', $msg);
    }

    public function destroy(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_accounts.edit'), 403, 'غير مصرح لك بحذف الحساب البنكي.');

        if (! $user->can('branches.view_all') && (! $user->branch_id || (int) $bankAccount->branch_id !== (int) $user->branch_id)) {
            abort(403, 'غير مصرح لك بحذف حساب بنكي تابع لفرع آخر.');
        }

        try {
            DB::transaction(fn () => $bankAccount->delete());
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        } catch (QueryException $e) {
            return redirect()->back()->withErrors(['error' => 'لا يمكن حذف هذا الحساب البنكي لارتباطه بمدفوعات أو عمليات قائمة.']);
        }

        return redirect()->back()->with('success', 'تم حذف الحساب البنكي بنجاح.');
    }
}
