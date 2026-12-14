<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Treasury;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GeneralLedgerController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('general_accounts.view')
            || $user?->can('treasuries.view')
            || $user?->can('bank_accounts.view')
            || $user?->can('bank_transfers.view')
            || $user?->can('general_accounts.bank_transfers.view')
            || $user?->can('general_accounts.checks_report.view'),
            403,
            'غير مصرح لك بالوصول إلى قسم الحسابات العامة.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $branchScopeId = $canViewAllBranches
            ? null
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $treasuriesQuery = Treasury::query();
        $bankAccountsQuery = BankAccount::query();

        if (! $canViewAllBranches && ! $user?->branch_id) {
            $treasuriesQuery->whereRaw('1 = 0');
            $bankAccountsQuery->whereRaw('1 = 0');
        }

        $treasuriesCount = (clone $treasuriesQuery)->count();
        $activeTreasuriesCount = (clone $treasuriesQuery)->where('is_active', true)->count();
        $bankAccountsCount = (clone $bankAccountsQuery)->count();
        $activeBankAccountsCount = (clone $bankAccountsQuery)->where('is_active', true)->count();

        $accountBalances = $this->journalService->accountBalancesSummary($branchScopeId);

        $treasuryAccountIds = (clone $treasuriesQuery)->pluck('account_id')->unique()->filter();
        $bankAccountIds = (clone $bankAccountsQuery)->pluck('account_id')->unique()->filter();

        $treasuryUnits = 0;
        foreach ($treasuryAccountIds as $accId) {
            $stats = $accountBalances[(int) $accId] ?? ['debit_units' => 0, 'credit_units' => 0];
            $treasuryUnits += ($stats['debit_units'] - $stats['credit_units']);
        }

        $bankUnits = 0;
        foreach ($bankAccountIds as $accId) {
            $stats = $accountBalances[(int) $accId] ?? ['debit_units' => 0, 'credit_units' => 0];
            $bankUnits += ($stats['debit_units'] - $stats['credit_units']);
        }

        return Inertia::render('GeneralLedger/Index', [
            'summary' => [
                'treasuries_count'         => $treasuriesCount,
                'active_treasuries_count'  => $activeTreasuriesCount,
                'treasuries_balance'       => (float) $this->journalService->scaledUnitsToDecimal($treasuryUnits),
                'bank_accounts_count'      => $bankAccountsCount,
                'active_bank_accounts_count' => $activeBankAccountsCount,
                'bank_accounts_balance'    => (float) $this->journalService->scaledUnitsToDecimal($bankUnits),
            ],
            'can' => [
                'treasuries'     => (bool) $user?->can('treasuries.view'),
                'bank_accounts'  => (bool) $user?->can('bank_accounts.view'),
                'bank_transfers' => (bool) ($user?->can('bank_transfers.view') || $user?->can('general_accounts.bank_transfers.view')),
                'checks'         => (bool) ($user?->can('general_accounts.checks_report.view') || $user?->can('general_accounts.checks_transactions.view')),
                'statements'     => (bool) ($user?->can('general_accounts.treasury_statement.view') || $user?->can('general_accounts.bank_statement.view') || $user?->can('accounting.view')),
            ],
        ]);
    }
}
