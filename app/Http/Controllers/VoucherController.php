<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Treasury;
use App\Models\Voucher;
use App\Services\JournalService;
use App\Services\VoucherService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller
{
    public function __construct(
        protected VoucherService $voucherService,
        protected JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.vouchers.view'), 403, 'غير مصرح لك بعرض السندات.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $query = Voucher::query()
            ->with([
                'branch:id,name',
                'treasury:id,name',
                'bankAccount:id,bank_name,account_number',
                'paymentMethod:id,name,type',
                'contraAccount:id,code,name,name_ar',
                'contact:id,name,type',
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

        if ($request->filled('type') && in_array($request->input('type'), ['receipt', 'payment'], true)) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('treasury_id')) {
            $query->where('treasury_id', (int) $request->input('treasury_id'));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['draft', 'posted', 'cancelled'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('contraAccount', fn ($aq) => $aq
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                    )
                    ->orWhereHas('contact', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $totalsQuery = (clone $query)->where('status', '!=', 'cancelled');
        $totalReceipts = round((float) (clone $totalsQuery)->where('type', 'receipt')->sum('amount'), 4);
        $totalPayments = round((float) (clone $totalsQuery)->where('type', 'payment')->sum('amount'), 4);
        $netBalance    = round($totalReceipts - $totalPayments, 4);

        $perPage = in_array((int) $request->input('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $vouchers = $query->paginate($perPage)->withQueryString();

        $treasuriesQuery = Treasury::where('is_active', true)->orderBy('name');
        if (! $canViewAllBranches && ! $user->branch_id) {
            $treasuriesQuery->whereRaw('1 = 0');
        }

        return Inertia::render('GeneralLedger/Vouchers/Index', [
            'vouchers'   => $vouchers,
            'treasuries' => $treasuriesQuery->get(['id', 'name', 'branch_id']),
            'branches'   => $canViewAllBranches ? Branch::where('is_active', true)->get(['id', 'name']) : [],
            'summary'    => [
                'total_receipts' => $totalReceipts,
                'total_payments' => $totalPayments,
                'net_balance'    => $netBalance,
            ],
            'filters' => [
                'type'        => (string) $request->input('type', 'all'),
                'treasury_id' => (string) $request->input('treasury_id', ''),
                'status'      => (string) $request->input('status', 'all'),
                'date_from'   => (string) $request->input('date_from', ''),
                'date_to'     => (string) $request->input('date_to', ''),
                'search'      => (string) $request->input('search', ''),
                'branch_id'   => (string) $request->input('branch_id', ''),
                'per_page'    => $perPage,
            ],
            'can' => [
                'create_receipt'    => (bool) $user->can('general_accounts.receipt_voucher_create.view'),
                'create_payment'    => (bool) $user->can('general_accounts.payment_voucher_create.view'),
                'edit'              => (bool) $user->can('vouchers.edit'),
                'delete'            => (bool) $user->can('vouchers.delete'),
                'print'             => (bool) $user->can('vouchers.print'),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function createReceipt(Request $request): Response
    {
        abort_unless($request->user()?->can('general_accounts.receipt_voucher_create.view'), 403, 'غير مصرح لك بإنشاء سند استلام نقدي.');

        return $this->renderCreateForm($request, 'receipt');
    }

    public function createPayment(Request $request): Response
    {
        abort_unless($request->user()?->can('general_accounts.payment_voucher_create.view'), 403, 'غير مصرح لك بإنشاء سند صرف نقدي.');

        return $this->renderCreateForm($request, 'payment');
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $postImmediately = ! ($validated['save_as_draft'] ?? false);

        try {
            $voucher = $this->voucherService->create($validated, $postImmediately);
        } catch (ClosedFiscalYearException | DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.vouchers.show', $voucher->id)
            ->with('success', $postImmediately ? "تم حفظ وترحيل السند رقم {$voucher->voucher_number} بنجاح." : "تم حفظ مسودة السند رقم {$voucher->voucher_number} بنجاح.");
    }

    public function show(Request $request, Voucher $voucher): Response
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.vouchers.view'), 403, 'غير مصرح لك بعرض السند.');
        $this->assertBranchAccess($user, $voucher);

        $voucher->load([
            'branch:id,name',
            'fiscalYear:id,name',
            'treasury:id,name,account_id',
            'bankAccount:id,bank_name,account_number,account_id',
            'paymentMethod:id,name,type',
            'contraAccount:id,code,name,name_ar',
            'contact:id,name,type,phone',
            'costCenter:id,code,name',
            'creator:id,name',
            'journalEntries' => fn ($q) => $q->with(['lines.account:id,code,name,name_ar'])->orderBy('id'),
        ]);

        return Inertia::render('GeneralLedger/Vouchers/Show', [
            'voucher' => $voucher,
            'can'     => [
                'edit'   => (bool) $user->can('vouchers.edit'),
                'delete' => (bool) $user->can('vouchers.delete'),
                'print'  => (bool) $user->can('vouchers.print'),
            ],
        ]);
    }

    public function edit(Request $request, Voucher $voucher): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('vouchers.edit'), 403, 'غير مصرح لك بتعديل السند.');
        $this->assertBranchAccess($user, $voucher);

        if ($voucher->status !== 'draft') {
            return redirect()
                ->route('general_accounts.vouchers.show', $voucher->id)
                ->withErrors(['error' => 'لا يمكن تعديل سند مرحّل أو ملغي.']);
        }

        $formProps = $this->buildFormDependencies($request);

        return Inertia::render('GeneralLedger/Vouchers/Form', [
            ...$formProps,
            'mode'        => 'edit',
            'voucherType' => $voucher->type,
            'voucher'     => $voucher,
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        try {
            $this->voucherService->updateDraft($voucher, $request->validated());
        } catch (ClosedFiscalYearException | DomainException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.vouchers.show', $voucher->id)
            ->with('success', "تم تحديث مسودة السند رقم {$voucher->voucher_number} بنجاح.");
    }

    public function post(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('vouchers.edit'), 403, 'غير مصرح لك بترحيل السند.');
        $this->assertBranchAccess($user, $voucher);

        try {
            $this->voucherService->postDraft($voucher);
        } catch (ClosedFiscalYearException | DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.vouchers.show', $voucher->id)
            ->with('success', "تم ترحيل السند رقم {$voucher->voucher_number} وقيده المحاسبي بنجاح.");
    }

    public function cancel(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('vouchers.delete'), 403, 'غير مصرح لك بإلغاء السند.');
        $this->assertBranchAccess($user, $voucher);

        try {
            $this->voucherService->cancel($voucher, $request->input('reason'));
        } catch (ClosedFiscalYearException | DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts.vouchers.show', $voucher->id)
            ->with('success', "تم إلغاء السند رقم {$voucher->voucher_number} وعكس قيده المحاسبي بنجاح.");
    }

    public function destroy(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('vouchers.delete'), 403, 'غير مصرح لك بحذف السند.');
        $this->assertBranchAccess($user, $voucher);

        try {
            $this->voucherService->deleteDraft($voucher);
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('general_accounts_vouchers')
            ->with('success', 'تم حذف مسودة السند بنجاح.');
    }

    public function print(Request $request, Voucher $voucher): Response
    {
        $user = $request->user();
        abort_unless($user?->can('vouchers.print'), 403, 'غير مصرح لك بطباعة السند.');
        $this->assertBranchAccess($user, $voucher);

        $voucher->load([
            'branch:id,name,phone,address',
            'treasury:id,name',
            'bankAccount:id,bank_name,account_number',
            'paymentMethod:id,name,type',
            'contraAccount:id,code,name,name_ar',
            'contact:id,name,phone',
            'costCenter:id,code,name',
            'creator:id,name',
        ]);

        $business = Business::first(['id', 'name', 'name_en', 'tax_number', 'phone', 'address']);

        return Inertia::render('GeneralLedger/Vouchers/Print', [
            'voucher'  => $voucher,
            'business' => $business,
        ]);
    }

    private function renderCreateForm(Request $request, string $type): Response
    {
        return Inertia::render('GeneralLedger/Vouchers/Form', [
            ...$this->buildFormDependencies($request),
            'mode'        => 'create',
            'voucherType' => $type,
            'voucher'     => null,
        ]);
    }

    private function buildFormDependencies(Request $request): array
    {
        $user = $request->user();
        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));

        $branchesQuery = Branch::where('is_active', true)->orderBy('id');
        if (! $canViewAllBranches) {
            if ($user?->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } else {
                $branchesQuery->whereRaw('1 = 0');
            }
        }

        $branchScopeId = $canViewAllBranches ? null : ($user?->branch_id ? (int) $user->branch_id : -1);
        $balances = $this->journalService->accountBalancesSummary($branchScopeId);

        $treasuriesQuery = Treasury::where('is_active', true)->orderByDesc('is_default')->orderBy('name');
        $bankAccountsQuery = BankAccount::where('is_active', true)->orderBy('bank_name');
        if (! $canViewAllBranches && ! $user?->branch_id) {
            $treasuriesQuery->whereRaw('1 = 0');
            $bankAccountsQuery->whereRaw('1 = 0');
        }

        $treasuries = $treasuriesQuery->get(['id', 'branch_id', 'name', 'account_id', 'is_default'])->map(function (Treasury $t) use ($balances) {
            $stats = $balances[(int) $t->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            return [
                'id'         => $t->id,
                'branch_id'  => $t->branch_id,
                'name'       => $t->name,
                'account_id' => $t->account_id,
                'is_default' => (bool) $t->is_default,
                'balance'    => (float) $this->journalService->scaledUnitsToDecimal($stats['debit_units'] - $stats['credit_units']),
            ];
        })->values();

        $bankAccounts = $bankAccountsQuery->get(['id', 'branch_id', 'bank_name', 'account_number', 'account_id'])->map(function (BankAccount $b) use ($balances) {
            $stats = $balances[(int) $b->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
            return [
                'id'             => $b->id,
                'branch_id'      => $b->branch_id,
                'bank_name'      => $b->bank_name,
                'account_number' => $b->account_number,
                'account_id'     => $b->account_id,
                'balance'        => (float) $this->journalService->scaledUnitsToDecimal($stats['debit_units'] - $stats['credit_units']),
            ];
        })->values();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->whereIn('type', ['cash', 'bank', 'network'])
            ->get(['id', 'name', 'type', 'account_id'])
            ->map(function (PaymentMethod $pm) use ($balances) {
                $stats = $balances[(int) $pm->account_id] ?? ['debit_units' => 0, 'credit_units' => 0];
                return [
                    'id'         => $pm->id,
                    'name'       => $pm->name,
                    'type'       => $pm->type,
                    'account_id' => $pm->account_id,
                    'balance'    => (float) $this->journalService->scaledUnitsToDecimal($stats['debit_units'] - $stats['credit_units']),
                ];
            })->values();

        $accounts = Account::where('is_active', true)
            ->where('is_header', false)
            ->where('is_parent', false)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar', 'type'])
            ->map(fn (Account $a) => [
                'id'   => $a->id,
                'code' => $a->code,
                'name' => $a->name_ar ?: $a->name,
                'type' => $a->type,
            ])->values();

        return [
            'branches'          => $branchesQuery->get(['id', 'name']),
            'fiscalYears'       => FiscalYear::where('status', 'open')->orderByDesc('id')->get(['id', 'name', 'start_date', 'end_date']),
            'paymentMethods'    => $paymentMethods,
            'treasuries'        => $treasuries,
            'bankAccounts'      => $bankAccounts,
            'accounts'          => $accounts,
            'contacts'          => Contact::where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']),
            'costCenters'       => CostCenter::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'defaultBranchId'   => $user?->branch_id,
            'canViewAllBranches'=> $canViewAllBranches,
        ];
    }

    private function assertBranchAccess($user, Voucher $voucher): void
    {
        if ($user && ! $user->can('branches.view_all')) {
            if (! $user->branch_id || (int) $voucher->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بالوصول إلى سند تابع لفرع آخر.');
            }
        }
    }
}
