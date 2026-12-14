<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Tax;
use App\Models\Treasury;
use App\Services\ExpenseService;
use App\Services\JournalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        protected ExpenseService $expenseService,
        protected JournalService $journalService,
    ) {}

    public function index(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('expenses.view') || $user?->can('expenses.list.view'),
            403,
            'غير مصرح لك بعرض المصاريف.'
        );

        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $query = Expense::query()
            ->with([
                'branch:id,name',
                'category:id,name,account_id',
                'category.account:id,code,name,name_ar',
                'tax:id,name,rate,type',
                'paymentMethod:id,name,type',
                'treasury:id,name',
                'bankAccount:id,bank_name,account_number',
                'creator:id,name',
                'journalEntries' => fn ($q) => $q->select('id', 'journalable_type', 'journalable_id', 'entry_number', 'status'),
            ]);

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $query->where('expenses.branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $query->where('expenses.branch_id', (int) $request->input('branch_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('expenses.category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('payment_method_id')) {
            $query->where('expenses.payment_method_id', (int) $request->input('payment_method_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expenses.date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expenses.date', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('expenses.expense_number', 'like', "%{$search}%")
                    ->orWhere('expenses.reference', 'like', "%{$search}%")
                    ->orWhere('expenses.notes', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('branch', fn ($bq) => $bq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        // Totals calculation without float
        $taxUnits   = 0;
        $totalUnits = 0;
        foreach ((clone $query)->get(['expenses.tax_amount', 'expenses.total_amount']) as $row) {
            $taxUnits   += $this->journalService->decimalToScaledUnits((string) $row->tax_amount);
            $totalUnits += $this->journalService->decimalToScaledUnits((string) $row->total_amount);
        }

        // Sorting
        $sortBy  = (string) $request->input('sort_by', 'date');
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'reference'  => $query->orderBy('expenses.expense_number', $sortDir)->orderByDesc('expenses.id'),
            'tax_amount' => $query->orderBy('expenses.tax_amount', $sortDir)->orderByDesc('expenses.id'),
            'total_amount' => $query->orderBy('expenses.total_amount', $sortDir)->orderByDesc('expenses.id'),
            'notes'      => $query->orderBy('expenses.notes', $sortDir)->orderByDesc('expenses.id'),
            default      => $query->orderBy('expenses.date', $sortDir)->orderByDesc('expenses.id'),
        };

        if ($request->filled('export') && in_array($request->input('export'), ['csv', 'excel'], true)) {
            return $this->exportExpenses($query->get(), $request->input('export'));
        }

        $perPage = in_array((int) $request->input('per_page', 25), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $expenses = $query->paginate($perPage)->withQueryString();

        $expenses->getCollection()->transform(function (Expense $expense) {
            $postedEntry = $expense->journalEntries->firstWhere('status', 'posted');
            $expense->setAttribute('is_posted', (bool) $postedEntry);
            $expense->setAttribute('journal_entry_number', $postedEntry?->entry_number);
            return $expense;
        });

        return Inertia::render('Expenses/Index', [
            'expenses'       => $expenses,
            'branches'       => $canViewAllBranches
                ? Branch::where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : Branch::where('id', $user->branch_id)->get(['id', 'name']),
            'categories'     => ExpenseCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'paymentMethods' => PaymentMethod::where('is_active', true)
                ->whereIn('type', ['cash', 'bank', 'network'])
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
            'summary'        => [
                'tax_total'   => $this->journalService->scaledUnitsToDecimal($taxUnits),
                'grand_total' => $this->journalService->scaledUnitsToDecimal($totalUnits),
                'due_total'   => '0.0000',
            ],
            'filters'        => [
                'branch_id'         => $request->input('branch_id', ''),
                'category_id'       => $request->input('category_id', ''),
                'payment_method_id' => $request->input('payment_method_id', ''),
                'date_from'         => $request->input('date_from', ''),
                'date_to'           => $request->input('date_to', ''),
                'search'            => $request->input('search', ''),
                'sort_by'           => $sortBy,
                'sort_dir'          => $sortDir,
                'per_page'          => $perPage,
            ],
            'can'            => [
                'create' => (bool) $user->can('expenses.create.view'),
                'edit'   => (bool) $user->can('expenses.edit'),
                'delete' => (bool) $user->can('expenses.delete'),
                'print'  => (bool) ($user->can('expenses.print') || $user->can('expenses.list.view')),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->can('expenses.create.view'), 403, 'غير مصرح لك بإضافة مصروف.');

        return Inertia::render('Expenses/Form', $this->formProps($user));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! $user->can('branches.view_all') && (int) $validated['branch_id'] !== (int) $user->branch_id) {
            abort(403, 'غير مصرح لك بتسجيل مصروف على فرع آخر.');
        }

        try {
            $this->expenseService->create($validated);
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect('/expenses/list')->with('success', 'تم تسجيل المصروف بنجاح.');
    }

    public function show(Request $request, Expense $expense): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('expenses.view') || $user?->can('expenses.list.view'),
            403,
            'غير مصرح لك بعرض المصروف.'
        );
        $this->authorizeBranch($user, $expense);

        $expense->load([
            'branch:id,name',
            'fiscalYear:id,name,start_date,end_date',
            'category.account:id,code,name,name_ar',
            'tax:id,name,rate,type',
            'paymentMethod:id,name,type',
            'treasury:id,name',
            'bankAccount:id,bank_name,account_number',
            'creator:id,name',
            'journalEntries' => fn ($q) => $q->with('lines.account:id,code,name,name_ar')->orderBy('id'),
        ]);

        return Inertia::render('Expenses/Show', [
            'expense' => $expense,
            'can'     => [
                'edit'   => (bool) $user->can('expenses.edit'),
                'delete' => (bool) $user->can('expenses.delete'),
                'print'  => (bool) ($user->can('expenses.print') || $user->can('expenses.list.view')),
            ],
        ]);
    }

    public function edit(Request $request, Expense $expense): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('expenses.edit'), 403, 'غير مصرح لك بتعديل المصروف.');
        $this->authorizeBranch($user, $expense);

        if ($expense->hasPostedJournalEntry()) {
            return redirect("/expenses/{$expense->id}")
                ->withErrors(['error' => 'لا يمكن تعديل مصروف مرحّل محاسبياً. يرجى إلغاؤه عبر عكس القيد المحاسبي.']);
        }

        $props = $this->formProps($user);
        $props['expense'] = $expense->load(['category', 'tax', 'paymentMethod', 'treasury', 'bankAccount']);

        return Inertia::render('Expenses/Form', $props);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, $expense);

        $validated = $request->validated();
        if (! $user->can('branches.view_all') && (int) $validated['branch_id'] !== (int) $user->branch_id) {
            abort(403, 'غير مصرح لك بنقل المصروف إلى فرع آخر.');
        }

        try {
            $this->expenseService->update($expense, $validated);
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect('/expenses/list')->with('success', 'تم تحديث المصروف بنجاح.');
    }

    public function post(Request $request, Expense $expense): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('expenses.edit') || $user?->can('expenses.create.view'),
            403,
            'غير مصرح لك بترحيل المصروف.'
        );
        $this->authorizeBranch($user, $expense);

        try {
            $this->expenseService->post($expense);
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', 'تم ترحيل المصروف وتوليد القيد المحاسبي بنجاح.');
    }

    public function print(Request $request, Expense $expense): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('expenses.print') || $user?->can('expenses.list.view'),
            403,
            'غير مصرح لك بطباعة المصروف.'
        );
        $this->authorizeBranch($user, $expense);

        $expense->load([
            'branch:id,name',
            'category.account:id,code,name,name_ar',
            'tax:id,name,rate',
            'paymentMethod:id,name,type',
            'treasury:id,name',
            'bankAccount:id,bank_name,account_number',
            'creator:id,name',
        ]);

        return Inertia::render('Expenses/Print', [
            'expense'  => $expense,
            'business' => Business::first(['name', 'tax_number', 'phone', 'address']),
        ]);
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('expenses.delete'), 403, 'غير مصرح لك بحذف المصروف.');
        $this->authorizeBranch($user, $expense);

        try {
            $this->expenseService->delete($expense);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect('/expenses/list')->with('success', 'تم حذف المصروف وعكس أثره المحاسبي بنجاح.');
    }

    private function authorizeBranch($user, Expense $expense): void
    {
        if (! $user->can('branches.view_all') && (int) $expense->branch_id !== (int) $user->branch_id) {
            abort(403, 'غير مصرح لك بالوصول إلى مصروف فرع آخر.');
        }
    }

    private function formProps($user): array
    {
        $canViewAllBranches = (bool) $user->can('branches.view_all');

        $branches = $canViewAllBranches
            ? Branch::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : Branch::where('id', $user->branch_id)->where('is_active', true)->get(['id', 'name']);

        $treasuriesQuery = Treasury::where('is_active', true)->orderBy('name');
        $banksQuery      = BankAccount::where('is_active', true)->orderBy('bank_name');
        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $treasuriesQuery->where('branch_id', $user->branch_id);
                $banksQuery->where('branch_id', $user->branch_id);
            } else {
                $treasuriesQuery->whereRaw('1 = 0');
                $banksQuery->whereRaw('1 = 0');
            }
        }

        $openFiscalYears = FiscalYear::where('status', 'open')
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'start_date', 'end_date']);

        return [
            'branches'            => $branches,
            'categories'          => ExpenseCategory::where('is_active', true)->with('account:id,code,name,name_ar')->orderBy('name')->get(['id', 'name', 'account_id']),
            'taxes'               => Tax::where('is_active', true)->orderBy('name')->get(['id', 'name', 'rate', 'type']),
            'paymentMethods'      => PaymentMethod::where('is_active', true)
                ->whereIn('type', ['cash', 'bank', 'network'])
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
            'treasuries'          => $treasuriesQuery->get(['id', 'name', 'branch_id', 'is_default']),
            'bankAccounts'        => $banksQuery->get(['id', 'bank_name', 'account_number', 'branch_id']),
            'fiscalYears'         => $openFiscalYears,
            'defaultBranchId'     => $user->branch_id ?: ($branches->first()?->id ?? ''),
            'defaultFiscalYearId' => $openFiscalYears->first()?->id ?? '',
        ];
    }

    private function exportExpenses($rows, string $format): StreamedResponse
    {
        $filename = 'expenses_' . date('Y-m-d') . ($format === 'excel' ? '.xls' : '.csv');
        $sanitize = static function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'تاريخ',
                'الرقم المرجعي',
                'فئة المصروف',
                'الفرع',
                'حالة الدفع',
                'الضريبة',
                'الاجمالي',
                'دفع مستحق',
                'ملاحظة حول المصاريف',
                'أضيفت بواسطة',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->date ? $row->date->format('Y-m-d') : '',
                    $sanitize($row->reference ?: $row->expense_number),
                    $sanitize($row->category?->name ?? ''),
                    $sanitize($row->branch?->name ?? ''),
                    'مدفوع',
                    number_format((float) $row->tax_amount, 2, '.', ''),
                    number_format((float) $row->total_amount, 2, '.', ''),
                    '0.00',
                    $sanitize($row->notes ?? ''),
                    $sanitize($row->creator?->name ?? ''),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'excel'
                ? 'application/vnd.ms-excel; charset=UTF-8'
                : 'text/csv; charset=UTF-8',
        ]);
    }
}
