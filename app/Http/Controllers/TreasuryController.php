<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTreasuryRequest;
use App\Http\Requests\UpdateTreasuryRequest;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Treasury;
use App\Services\JournalService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TreasuryController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('treasuries.view'), 403, 'غير مصرح لك بعرض الخزائن.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user->branch_id ? (int) $user->branch_id : -1);

        $query = Treasury::query()
            ->with([
                'branch:id,name,code',
                'account:id,code,name,name_ar,type,is_active',
            ])
            ->orderByDesc('is_default')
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
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($aq) => $aq
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                    )
                    ->orWhereHas('branch', fn ($bq) => $bq->where('name', 'like', "%{$search}%"));
            });
        }

        $treasuries = $query->get();
        $accountBalances = $this->journalService->accountBalancesSummary($selectedBranchId);

        $rows = $treasuries->map(function (Treasury $treasury) use ($accountBalances) {
            $stats = $accountBalances[(int) $treasury->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $balanceUnits = $stats['debit_units'] - $stats['credit_units'];
            $hasOpenSession = $treasury->hasOpenPosSession();
            $hasLinks = $treasury->hasOperationalLinks();

            return [
                'id'                    => $treasury->id,
                'branch_id'             => $treasury->branch_id,
                'branch_name'           => $treasury->branch?->name,
                'name'                  => $treasury->name,
                'account_id'            => $treasury->account_id,
                'account_code'          => $treasury->account?->code,
                'account_name'          => $treasury->account?->name_ar ?: $treasury->account?->name,
                'is_default'            => (bool) $treasury->is_default,
                'is_active'             => (bool) $treasury->is_active,
                'balance'               => (float) $this->journalService->scaledUnitsToDecimal($balanceUnits),
                'balance_decimal'       => $this->journalService->scaledUnitsToDecimal($balanceUnits),
                'has_open_session'      => $hasOpenSession,
                'has_operational_links' => $hasLinks,
                'created_at'            => $treasury->created_at?->format('Y-m-d'),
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

        return Inertia::render('GeneralLedger/Treasuries/Index', [
            'treasuries' => $rows,
            'branches'   => $branchesQuery->get(['id', 'name']),
            'accounts'   => $leafAccounts->map(fn (Account $a) => [
                'id'   => $a->id,
                'code' => $a->code,
                'name' => $a->name_ar ?: $a->name,
                'type' => $a->type,
            ])->values(),
            'metrics' => [
                'total_count'   => $rows->count(),
                'active_count'  => $rows->where('is_active', true)->count(),
                'default_count' => $rows->where('is_default', true)->count(),
                'total_balance' => (float) $rows->sum('balance'),
            ],
            'filters' => [
                'search'    => (string) $request->input('search', ''),
                'branch_id' => $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'is_active' => (string) $request->input('is_active', 'all'),
            ],
            'defaultBranchId' => $user->branch_id,
            'can' => [
                'create'            => (bool) $user->can('treasuries.create'),
                'edit'              => (bool) $user->can('treasuries.edit'),
                'delete'            => (bool) $user->can('treasuries.edit'),
                'toggle_active'     => (bool) $user->can('treasuries.edit'),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function store(StoreTreasuryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_default'] = (bool) ($validated['is_default'] ?? false);
        $validated['is_active'] = $validated['is_default'] ? true : (bool) ($validated['is_active'] ?? true);

        try {
            DB::transaction(fn () => Treasury::create($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم إضافة الخزينة بنجاح.');
    }

    public function update(UpdateTreasuryRequest $request, Treasury $treasury): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_default'] = (bool) ($validated['is_default'] ?? $treasury->is_default);
        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = (bool) $validated['is_active'];
        }

        try {
            DB::transaction(fn () => $treasury->update($validated));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم تحديث بيانات الخزينة بنجاح.');
    }

    public function toggleActive(Request $request, Treasury $treasury): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('treasuries.edit'), 403, 'غير مصرح لك بتعديل حالة الخزينة.');

        if (! $user->can('branches.view_all') && (! $user->branch_id || (int) $treasury->branch_id !== (int) $user->branch_id)) {
            abort(403, 'غير مصرح لك بتعديل خزينة تابعة لفرع آخر.');
        }

        try {
            DB::transaction(fn () => $treasury->update(['is_active' => ! $treasury->is_active]));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        $msg = $treasury->is_active ? 'تم تفعيل الخزينة بنجاح.' : 'تم تعطيل الخزينة بنجاح.';

        return redirect()->back()->with('success', $msg);
    }

    public function destroy(Request $request, Treasury $treasury): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('treasuries.edit'), 403, 'غير مصرح لك بحذف الخزينة.');

        if (! $user->can('branches.view_all') && (! $user->branch_id || (int) $treasury->branch_id !== (int) $user->branch_id)) {
            abort(403, 'غير مصرح لك بحذف خزينة تابعة لفرع آخر.');
        }

        try {
            DB::transaction(fn () => $treasury->delete());
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        } catch (QueryException $e) {
            return redirect()->back()->withErrors(['error' => 'لا يمكن حذف هذه الخزينة لارتباطها بعمليات مالية أو جلسات نقطة بيع قائمة.']);
        }

        return redirect()->back()->with('success', 'تم حذف الخزينة بنجاح.');
    }
}
