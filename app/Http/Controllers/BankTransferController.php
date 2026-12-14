<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Http\Requests\StoreBankTransferRequest;
use App\Http\Requests\UpdateBankTransferRequest;
use App\Models\BankAccount;
use App\Models\BankTransfer;
use App\Models\Branch;
use App\Models\Business;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Services\BankTransferService;
use App\Services\JournalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankTransferController extends Controller
{
    public function __construct(
        protected BankTransferService $bankTransferService,
        protected JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('bank_transfers.view') || $user?->can('general_accounts.bank_transfers.view'),
            403,
            'غير مصرح لك بعرض التحويلات البنكية.'
        );

        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $query = BankTransfer::query()
            ->with([
                'branch:id,name',
                'fromTreasury:id,name',
                'fromBankAccount:id,bank_name,account_number',
                'toTreasury:id,name',
                'toBankAccount:id,bank_name,account_number',
                'costCenter:id,code,name',
                'creator:id,name',
            ])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }

        if ($request->filled('type') && in_array($request->input('type'), BankTransfer::TYPES, true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status') && in_array($request->input('status'), BankTransfer::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('treasury_id')) {
            $treasuryId = (int) $request->input('treasury_id');
            $query->where(fn ($q) => $q->where('from_treasury_id', $treasuryId)->orWhere('to_treasury_id', $treasuryId));
        }

        if ($request->filled('bank_account_id')) {
            $bankAccountId = (int) $request->input('bank_account_id');
            $query->where(fn ($q) => $q->where('from_bank_account_id', $bankAccountId)->orWhere('to_bank_account_id', $bankAccountId));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('transfer_number')) {
            $search = trim((string) $request->input('transfer_number'));
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $summaryQuery = (clone $query)->where('status', BankTransfer::STATUS_POSTED);
        $totalDeposits = (float) (clone $summaryQuery)->where('type', BankTransfer::TYPE_DEPOSIT)->sum('amount');
        $totalWithdrawals = (float) (clone $summaryQuery)->where('type', BankTransfer::TYPE_WITHDRAWAL)->sum('amount');
        $totalTransfers = (float) (clone $summaryQuery)->where('type', BankTransfer::TYPE_TRANSFER)->sum('amount');

        $transfers = $query->paginate(20)->withQueryString();

        $treasuriesQuery = Treasury::query()->select('id', 'branch_id', 'name', 'is_active')->orderBy('name');
        $bankAccountsQuery = BankAccount::query()->select('id', 'branch_id', 'bank_name', 'account_number', 'is_active')->orderBy('bank_name');
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $treasuriesQuery->where('branch_id', $user->branch_id);
                $bankAccountsQuery->where('branch_id', $user->branch_id);
            } else {
                $treasuriesQuery->whereRaw('1 = 0');
                $bankAccountsQuery->whereRaw('1 = 0');
            }
        }

        $branches = $canViewAllBranches
            ? Branch::query()->select('id', 'name')->where('is_active', true)->orderBy('name')->get()
            : Branch::query()->select('id', 'name')->whereKey($user->branch_id ?: 0)->get();

        return Inertia::render('GeneralLedger/BankTransfers/Index', [
            'transfers' => $transfers,
            'treasuries' => $treasuriesQuery->get(),
            'bankAccounts' => $bankAccountsQuery->get(),
            'branches' => $branches,
            'summary' => [
                'total_deposits' => round($totalDeposits, 4),
                'total_withdrawals' => round($totalWithdrawals, 4),
                'total_transfers' => round($totalTransfers, 4),
            ],
            'filters' => $request->only([
                'type',
                'transfer_number',
                'date_from',
                'date_to',
                'treasury_id',
                'bank_account_id',
                'status',
                'branch_id',
            ]),
            'can' => [
                'create_transfer' => (bool) $user->can('bank_transfers.create'),
                'create_deposit' => (bool) ($user->can('bank_transfers.create') || $user->can('general_accounts.bank_deposit_create.view')),
                'create_withdrawal' => (bool) ($user->can('bank_transfers.create') || $user->can('general_accounts.bank_withdrawal_create.view')),
                'edit' => (bool) $user->can('bank_transfers.edit'),
                'post' => (bool) $user->can('bank_transfers.post'),
                'cancel' => (bool) $user->can('bank_transfers.cancel'),
                'delete' => (bool) $user->can('bank_transfers.delete'),
                'print' => (bool) $user->can('bank_transfers.print'),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function createTransfer(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.create'), 403, 'غير مصرح لك بإنشاء تحويل بنكي.');

        return $this->renderForm($request, BankTransfer::TYPE_TRANSFER);
    }

    public function createDeposit(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('bank_transfers.create') || $user?->can('general_accounts.bank_deposit_create.view'),
            403,
            'غير مصرح لك بإنشاء إيداع بنكي.'
        );

        return $this->renderForm($request, BankTransfer::TYPE_DEPOSIT);
    }

    public function createWithdrawal(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('bank_transfers.create') || $user?->can('general_accounts.bank_withdrawal_create.view'),
            403,
            'غير مصرح لك بإنشاء سحب بنكي.'
        );

        return $this->renderForm($request, BankTransfer::TYPE_WITHDRAWAL);
    }

    public function store(StoreBankTransferRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $saveAsDraft = (bool) ($validated['save_as_draft'] ?? false);

        try {
            $transfer = $this->bankTransferService->create($validated, postImmediately: ! $saveAsDraft);
        } catch (ClosedFiscalYearException | DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.bank_transfers.show', $transfer->id)
            ->with('success', $saveAsDraft
                ? "تم حفظ المسودة رقم {$transfer->transfer_number} بنجاح."
                : "تم إنشاء وترحيل العملية رقم {$transfer->transfer_number} بنجاح.");
    }

    public function show(Request $request, int $bankTransfer): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('bank_transfers.view') || $user?->can('general_accounts.bank_transfers.view'),
            403,
            'غير مصرح لك بعرض تفاصيل التحويل.'
        );

        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        $bankTransfer->load([
            'branch:id,name',
            'fiscalYear:id,name,status',
            'fromTreasury:id,name,account_id',
            'fromTreasury.account:id,code,name,name_ar',
            'fromBankAccount:id,bank_name,account_number,account_id',
            'fromBankAccount.account:id,code,name,name_ar',
            'toTreasury:id,name,account_id',
            'toTreasury.account:id,code,name,name_ar',
            'toBankAccount:id,bank_name,account_number,account_id',
            'toBankAccount.account:id,code,name,name_ar',
            'costCenter:id,code,name',
            'creator:id,name',
            'journalEntries' => fn ($q) => $q->with([
                'lines' => fn ($lq) => $lq->with('account:id,code,name,name_ar')->orderBy('id'),
            ])->orderBy('id'),
        ]);

        return Inertia::render('GeneralLedger/BankTransfers/Show', [
            'transfer' => $bankTransfer,
            'can' => [
                'edit' => (bool) $user->can('bank_transfers.edit'),
                'post' => (bool) $user->can('bank_transfers.post'),
                'cancel' => (bool) $user->can('bank_transfers.cancel'),
                'delete' => (bool) $user->can('bank_transfers.delete'),
                'print' => (bool) $user->can('bank_transfers.print'),
            ],
        ]);
    }

    public function edit(Request $request, int $bankTransfer): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.edit'), 403, 'غير مصرح لك بتعديل التحويلات البنكية.');
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        if ($bankTransfer->status !== BankTransfer::STATUS_DRAFT) {
            return redirect()
                ->route('general_accounts.bank_transfers.show', $bankTransfer->id)
                ->withErrors(['error' => 'لا يمكن تعديل عملية تحويل بنكي مرحّلة أو ملغاة.']);
        }

        return $this->renderForm($request, $bankTransfer->type, $bankTransfer);
    }

    public function update(UpdateBankTransferRequest $request, int $bankTransfer): RedirectResponse
    {
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($request->user(), (int) $bankTransfer->branch_id);

        try {
            $updated = $this->bankTransferService->updateDraft($bankTransfer, $request->validated());
        } catch (ClosedFiscalYearException | DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.bank_transfers.show', $updated->id)
            ->with('success', "تم تحديث المسودة رقم {$updated->transfer_number} بنجاح.");
    }

    public function post(Request $request, int $bankTransfer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.post'), 403, 'غير مصرح لك بترحيل التحويلات البنكية.');
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        try {
            $posted = $this->bankTransferService->post($bankTransfer);
        } catch (ClosedFiscalYearException | DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.bank_transfers.show', $posted->id)
            ->with('success', "تم ترحيل العملية رقم {$posted->transfer_number} وإنشاء القيد المحاسبي.");
    }

    public function cancel(Request $request, int $bankTransfer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.cancel'), 403, 'غير مصرح لك بإلغاء التحويلات البنكية.');
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        try {
            $cancelled = $this->bankTransferService->cancel($bankTransfer, $request->input('reason'));
        } catch (ClosedFiscalYearException | DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.bank_transfers.show', $cancelled->id)
            ->with('success', "تم إلغاء العملية رقم {$cancelled->transfer_number} وعكس قيدها المحاسبي.");
    }

    public function destroy(Request $request, int $bankTransfer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.delete'), 403, 'غير مصرح لك بحذف التحويلات البنكية.');
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        try {
            $this->bankTransferService->deleteDraft($bankTransfer);
        } catch (DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts_bank_transfers')
            ->with('success', "تم حذف المسودة رقم {$bankTransfer->transfer_number} بنجاح.");
    }

    public function print(Request $request, int $bankTransfer): Response
    {
        $user = $request->user();
        abort_unless($user?->can('bank_transfers.print'), 403, 'غير مصرح لك بطباعة التحويلات البنكية.');
        $bankTransfer = BankTransfer::withoutGlobalScope(BranchScope::class)->findOrFail($bankTransfer);
        $this->assertBranchAccess($user, (int) $bankTransfer->branch_id);

        $bankTransfer->load([
            'branch:id,name',
            'fiscalYear:id,name',
            'fromTreasury:id,name',
            'fromBankAccount:id,bank_name,account_number,iban',
            'toTreasury:id,name',
            'toBankAccount:id,bank_name,account_number,iban',
            'costCenter:id,code,name',
            'creator:id,name',
        ]);

        return Inertia::render('GeneralLedger/BankTransfers/Print', [
            'transfer' => $bankTransfer,
            'business' => Business::query()->select('id', 'name', 'tax_number', 'phone', 'address', 'logo')->first(),
        ]);
    }

    private function renderForm(Request $request, string $type, ?BankTransfer $transfer = null): Response
    {
        $user = $request->user();
        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $treasuriesQuery = Treasury::query()
            ->with('account:id,code,name,name_ar')
            ->where('is_active', true)
            ->orderBy('name');
        $bankAccountsQuery = BankAccount::query()
            ->with('account:id,code,name,name_ar')
            ->where('is_active', true)
            ->orderBy('bank_name');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $treasuriesQuery->where('branch_id', $user->branch_id);
                $bankAccountsQuery->where('branch_id', $user->branch_id);
            } else {
                $treasuriesQuery->whereRaw('1 = 0');
                $bankAccountsQuery->whereRaw('1 = 0');
            }
        }

        $treasuries = $treasuriesQuery->get()->map(function (Treasury $t) {
            $bal = $this->journalService->accountBalance($t->account_id, null, (int) $t->branch_id);

            return [
                'id' => $t->id,
                'branch_id' => $t->branch_id,
                'name' => $t->name,
                'account_id' => $t->account_id,
                'account_label' => $t->account ? "{$t->account->code} - " . ($t->account->name_ar ?: $t->account->name) : '',
                'balance' => round($bal, 2),
                'is_default' => (bool) $t->is_default,
            ];
        });

        $bankAccounts = $bankAccountsQuery->get()->map(function (BankAccount $b) {
            $bal = $this->journalService->accountBalance($b->account_id, null, (int) $b->branch_id);

            return [
                'id' => $b->id,
                'branch_id' => $b->branch_id,
                'bank_name' => $b->bank_name,
                'account_number' => $b->account_number,
                'account_id' => $b->account_id,
                'account_label' => $b->account ? "{$b->account->code} - " . ($b->account->name_ar ?: $b->account->name) : '',
                'balance' => round($bal, 2),
            ];
        });

        $branches = $canViewAllBranches
            ? Branch::query()->select('id', 'name')->where('is_active', true)->orderBy('name')->get()
            : Branch::query()->select('id', 'name')->whereKey($user->branch_id ?: 0)->get();

        $fiscalYears = FiscalYear::query()
            ->select('id', 'name', 'start_date', 'end_date', 'status')
            ->where('status', 'open')
            ->orderByDesc('start_date')
            ->get();

        $costCenters = CostCenter::query()
            ->select('id', 'code', 'name')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return Inertia::render('GeneralLedger/BankTransfers/Form', [
            'mode' => $transfer ? 'edit' : 'create',
            'type' => $type,
            'transfer' => $transfer,
            'treasuries' => $treasuries,
            'bankAccounts' => $bankAccounts,
            'branches' => $branches,
            'fiscalYears' => $fiscalYears,
            'costCenters' => $costCenters,
            'defaultBranchId' => $transfer?->branch_id ?? ($user->branch_id ?: ($branches->first()->id ?? null)),
            'defaultFiscalYearId' => $transfer?->fiscal_year_id ?? ($fiscalYears->first()->id ?? null),
            'can' => [
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    private function assertBranchAccess($user, int $branchId): void
    {
        if (! $user->can('branches.view_all') && (int) $user->branch_id !== $branchId) {
            abort(403, 'غير مصرح لك بالوصول إلى عمليات فرع آخر.');
        }
    }
}
