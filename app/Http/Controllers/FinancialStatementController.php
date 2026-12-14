<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\FiscalYear;
use App\Models\Scopes\BranchScope;
use App\Models\Treasury;
use App\Services\FinancialStatementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialStatementController extends Controller
{
    public function __construct(
        protected FinancialStatementService $statementService,
    ) {}

    public function treasuryStatement(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.treasury_statement.view'), 403, 'غير مصرح لك بعرض كشف حركة الخزينة.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $treasuriesQuery = Treasury::query()
            ->with('account:id,code,name,name_ar')
            ->orderBy('name');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $treasuriesQuery->where('branch_id', $user->branch_id);
            } else {
                $treasuriesQuery->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $treasuriesQuery->where('branch_id', (int) $request->input('branch_id'));
        }

        $treasuries = $treasuriesQuery->get();

        $selectedTreasury = null;
        if ($request->filled('treasury_id')) {
            $selectedTreasury = Treasury::withoutGlobalScope(BranchScope::class)
                ->with(['branch:id,name', 'account:id,code,name,name_ar'])
                ->findOrFail((int) $request->input('treasury_id'));

            if (! $canViewAllBranches && (int) $selectedTreasury->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بعرض كشف خزينة لفرع آخر.');
            }
        } elseif ($treasuries->isNotEmpty()) {
            $selectedTreasury = $treasuries->firstWhere('is_default', true) ?? $treasuries->first();
        }

        $fiscalYearId = $request->filled('fiscal_year_id') ? (int) $request->input('fiscal_year_id') : null;
        $dateFrom = $request->input('date_from') ?: null;
        $dateTo = $request->input('date_to') ?: null;
        $subtype = $request->input('entry_subtype') ?: null;

        $statement = $selectedTreasury
            ? $this->statementService->accountStatement(
                accountId: (int) $selectedTreasury->account_id,
                branchId: (int) $selectedTreasury->branch_id,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                entrySubtype: $subtype,
                fiscalYearId: $fiscalYearId,
            )
            : ['opening_balance' => '0.0000', 'total_debit' => '0.0000', 'total_credit' => '0.0000', 'closing_balance' => '0.0000', 'rows' => []];

        if (in_array($request->query('export'), ['csv', 'excel'], true)) {
            $headers = ['التاريخ', 'نوع المعاملة', 'رقم المستند', 'رقم القيد', 'البيان', 'مدين', 'دائن', 'الرصيد الجاري'];
            $rows = array_map(fn ($r) => [
                $r['date'],
                $r['type_label'],
                $r['document_number'],
                $r['entry_number'],
                $r['description'],
                $r['debit'],
                $r['credit'],
                $r['running_balance'],
            ], $statement['rows']);

            return $this->streamCsv('treasury-statement', $headers, $rows, $request->query('export') === 'excel');
        }

        return Inertia::render('GeneralLedger/Statements/TreasuryStatement', [
            'treasuries'       => $treasuries,
            'selectedTreasury' => $selectedTreasury,
            'statement'        => $statement,
            'branches'         => $this->accessibleBranches($user),
            'fiscalYears'      => FiscalYear::query()->select('id', 'name', 'start_date', 'end_date', 'status')->orderByDesc('start_date')->get(),
            'filters'          => $request->only(['treasury_id', 'branch_id', 'fiscal_year_id', 'date_from', 'date_to', 'entry_subtype']),
            'can'              => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function bankStatement(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->can('general_accounts.bank_statement.view'), 403, 'غير مصرح لك بعرض كشف حركة البنك.');

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $banksQuery = BankAccount::query()
            ->with('account:id,code,name,name_ar')
            ->orderBy('bank_name');

        if (! $canViewAllBranches) {
            if ($user->branch_id) {
                $banksQuery->where('branch_id', $user->branch_id);
            } else {
                $banksQuery->whereRaw('1 = 0');
            }
        } elseif ($request->filled('branch_id')) {
            $banksQuery->where('branch_id', (int) $request->input('branch_id'));
        }

        $bankAccounts = $banksQuery->get();

        $selectedBank = null;
        if ($request->filled('bank_account_id')) {
            $selectedBank = BankAccount::withoutGlobalScope(BranchScope::class)
                ->with(['branch:id,name', 'account:id,code,name,name_ar'])
                ->findOrFail((int) $request->input('bank_account_id'));

            if (! $canViewAllBranches && (int) $selectedBank->branch_id !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بعرض كشف حساب بنكي لفرع آخر.');
            }
        } elseif ($bankAccounts->isNotEmpty()) {
            $selectedBank = $bankAccounts->first();
        }

        $fiscalYearId = $request->filled('fiscal_year_id') ? (int) $request->input('fiscal_year_id') : null;
        $dateFrom = $request->input('date_from') ?: null;
        $dateTo = $request->input('date_to') ?: null;
        $subtype = $request->input('entry_subtype') ?: null;

        $statement = $selectedBank
            ? $this->statementService->accountStatement(
                accountId: (int) $selectedBank->account_id,
                branchId: (int) $selectedBank->branch_id,
                dateFrom: $dateFrom,
                dateTo: $dateTo,
                entrySubtype: $subtype,
                fiscalYearId: $fiscalYearId,
            )
            : ['opening_balance' => '0.0000', 'total_debit' => '0.0000', 'total_credit' => '0.0000', 'closing_balance' => '0.0000', 'rows' => []];

        if (in_array($request->query('export'), ['csv', 'excel'], true)) {
            $headers = ['التاريخ', 'نوع المعاملة', 'رقم المستند', 'رقم القيد', 'البيان', 'مدين', 'دائن', 'الرصيد الجاري'];
            $rows = array_map(fn ($r) => [
                $r['date'],
                $r['type_label'],
                $r['document_number'],
                $r['entry_number'],
                $r['description'],
                $r['debit'],
                $r['credit'],
                $r['running_balance'],
            ], $statement['rows']);

            return $this->streamCsv('bank-statement', $headers, $rows, $request->query('export') === 'excel');
        }

        return Inertia::render('GeneralLedger/Statements/BankStatement', [
            'bankAccounts' => $bankAccounts,
            'selectedBank' => $selectedBank,
            'statement'    => $statement,
            'branches'     => $this->accessibleBranches($user),
            'fiscalYears'  => FiscalYear::query()->select('id', 'name', 'start_date', 'end_date', 'status')->orderByDesc('start_date')->get(),
            'filters'      => $request->only(['bank_account_id', 'branch_id', 'fiscal_year_id', 'date_from', 'date_to', 'entry_subtype']),
            'can'          => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    public function reports(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('general_accounts.treasury_statement.view')
            || $user?->can('general_accounts.bank_statement.view')
            || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض التقارير المالية.'
        );

        $canViewAllBranches = (bool) $user->can('branches.view_all');
        $branchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user->branch_id ? (int) $user->branch_id : -1);

        $dateFrom = $request->input('date_from') ?: null;
        $dateTo = $request->input('date_to') ?: null;
        $fiscalYearId = $request->filled('fiscal_year_id') ? (int) $request->input('fiscal_year_id') : null;
        $tab = $request->input('tab') ?: 'treasuries';

        $treasuryBalances = $this->statementService->treasuryBalances($branchId, $dateTo);
        $bankBalances = $this->statementService->bankAccountBalances($branchId, $dateTo);
        $receiptsPayments = $this->statementService->receiptsAndPaymentsReport($branchId, $dateFrom, $dateTo, $request->input('voucher_type'));
        $transfersReport = $this->statementService->bankTransfersReport($branchId, $dateFrom, $dateTo, $request->input('transfer_type'));
        $checksReport = $this->statementService->checksStatusReport($branchId, $dateFrom, $dateTo, $request->input('check_type'), $request->input('check_status'));
        $periodSummary = $this->statementService->periodMovementsSummary($branchId, $dateFrom, $dateTo, $fiscalYearId);

        if (in_array($request->query('export'), ['csv', 'excel'], true)) {
            $isExcel = $request->query('export') === 'excel';
            return match ($tab) {
                'banks' => $this->streamCsv(
                    'bank-balances',
                    ['البنك', 'رقم الحساب', 'الفرع', 'الحساب المحاسبي', 'مدين', 'دائن', 'الرصيد'],
                    array_map(fn ($r) => [$r['bank_name'], $r['account_number'], $r['branch_name'], "{$r['account_code']} - {$r['account_name']}", $r['debit'], $r['credit'], $r['balance']], $bankBalances['rows']),
                    $isExcel
                ),
                'receipts_payments' => $this->streamCsv(
                    'receipts-payments',
                    ['رقم السند', 'النوع', 'التاريخ', 'الفرع', 'القناة', 'الحساب المقابل', 'الجهة', 'المبلغ', 'البيان'],
                    array_map(fn ($r) => [$r['voucher_number'], $r['type'] === 'receipt' ? 'قبض' : 'صرف', $r['date'], $r['branch_name'], $r['channel'], $r['contra_account'], $r['contact_name'], $r['amount'], $r['description']], $receiptsPayments['rows']),
                    $isExcel
                ),
                'transfers' => $this->streamCsv(
                    'bank-transfers-report',
                    ['رقم المستند', 'النوع', 'التاريخ', 'الفرع', 'المصدر', 'الوجهة', 'المبلغ', 'ملاحظات'],
                    array_map(fn ($r) => [$r['transfer_number'], $r['type'], $r['date'], $r['branch_name'], $r['from_label'], $r['to_label'], $r['amount'], $r['notes']], $transfersReport['rows']),
                    $isExcel
                ),
                'checks' => $this->streamCsv(
                    'checks-status-report',
                    ['رقم المستند', 'رقم الشيك', 'النوع', 'الحالة', 'تاريخ التحرير', 'الاستحقاق', 'الجهة', 'البنك', 'المبلغ'],
                    array_map(fn ($r) => [$r['document_number'], $r['check_number'], $r['type'], $r['status'], $r['date'], $r['due_date'], $r['contact_name'], $r['bank_name'], $r['amount']], $checksReport['rows']),
                    $isExcel
                ),
                'period_summary' => $this->streamCsv(
                    'period-movements-summary',
                    ['نوع الحركة', 'عدد القيود', 'إجمالي المدين', 'إجمالي الدائن'],
                    array_map(fn ($r) => [$r['label'], $r['entries_count'], $r['total_debit'], $r['total_credit']], $periodSummary['rows']),
                    $isExcel
                ),
                default => $this->streamCsv(
                    'treasury-balances',
                    ['الخزينة', 'الفرع', 'الحساب المحاسبي', 'مدين', 'دائن', 'الرصيد'],
                    array_map(fn ($r) => [$r['name'], $r['branch_name'], "{$r['account_code']} - {$r['account_name']}", $r['debit'], $r['credit'], $r['balance']], $treasuryBalances['rows']),
                    $isExcel
                ),
            };
        }

        return Inertia::render('GeneralLedger/Statements/Reports', [
            'tab'              => $tab,
            'treasuryBalances' => $treasuryBalances,
            'bankBalances'     => $bankBalances,
            'receiptsPayments' => $receiptsPayments,
            'transfersReport'  => $transfersReport,
            'checksReport'     => $checksReport,
            'periodSummary'    => $periodSummary,
            'branches'         => $this->accessibleBranches($user),
            'fiscalYears'      => FiscalYear::query()->select('id', 'name', 'start_date', 'end_date', 'status')->orderByDesc('start_date')->get(),
            'filters'          => $request->only(['tab', 'branch_id', 'fiscal_year_id', 'date_from', 'date_to', 'voucher_type', 'transfer_type', 'check_type', 'check_status']),
            'can'              => ['view_all_branches' => $canViewAllBranches],
        ]);
    }

    private function accessibleBranches($user)
    {
        return $user->can('branches.view_all')
            ? Branch::query()->select('id', 'name')->where('is_active', true)->orderBy('name')->get()
            : Branch::query()->select('id', 'name')->whereKey($user->branch_id ?: 0)->get();
    }

    private function streamCsv(string $prefix, array $headers, array $rows, bool $isExcel = false): StreamedResponse
    {
        $ext = $isExcel ? 'xls' : 'csv';
        $filename = "{$prefix}-" . now()->format('Ymd-His') . ".{$ext}";

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel Arabic support
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers));
            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => $isExcel ? 'application/vnd.ms-excel; charset=UTF-8' : 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
