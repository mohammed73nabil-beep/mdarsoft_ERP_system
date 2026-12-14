<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingOverviewController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.view') || $user?->can('accounts.view') || $user?->can('journal.view'),
            403,
            'غير مصرح لك بعرض لوحة المحاسبة.'
        );

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $accounts = Account::query()->orderBy('code')->get();
        $directStats = $this->journalService->accountBalancesSummary($selectedBranchId);

        $categoryUnits = [
            'asset'     => 0,
            'liability' => 0,
            'equity'    => 0,
            'revenue'   => 0,
            'expense'   => 0,
        ];

        $categoryCounts = [
            'asset'     => 0,
            'liability' => 0,
            'equity'    => 0,
            'revenue'   => 0,
            'expense'   => 0,
        ];

        foreach ($accounts as $account) {
            if (isset($categoryCounts[$account->type])) {
                $categoryCounts[$account->type]++;
            }
            $stat = $directStats[$account->id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $naturalUnits = $account->nature === 'credit'
                ? ($stat['credit_units'] - $stat['debit_units'])
                : ($stat['debit_units'] - $stat['credit_units']);

            if (isset($categoryUnits[$account->type])) {
                $categoryUnits[$account->type] += $naturalUnits;
            }
        }

        $netProfitUnits = $categoryUnits['revenue'] - $categoryUnits['expense'];

        $entriesQuery = JournalEntry::query();
        if ($selectedBranchId === -1) {
            $entriesQuery->whereRaw('1 = 0');
        } elseif ($selectedBranchId !== null && $selectedBranchId > 0) {
            $entriesQuery->where('branch_id', $selectedBranchId);
        }

        $entryStatusCounts = (clone $entriesQuery)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $recentEntries = (clone $entriesQuery)
            ->with(['lines:id,journal_entry_id,debit,credit', 'createdBy:id,name', 'branch:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function (JournalEntry $entry) {
                $debitUnits = 0;
                $creditUnits = 0;
                foreach ($entry->lines as $line) {
                    $debitUnits += $this->journalService->decimalToScaledUnits((string) $line->debit);
                    $creditUnits += $this->journalService->decimalToScaledUnits((string) $line->credit);
                }

                return [
                    'id'            => $entry->id,
                    'entry_number'  => $entry->entry_number,
                    'date'          => $entry->date?->format('Y-m-d'),
                    'description'   => $entry->description,
                    'status'        => $entry->status,
                    'entry_subtype' => $entry->entry_subtype,
                    'branch_name'   => $entry->branch?->name,
                    'created_by'    => $entry->createdBy?->name,
                    'total_debit'   => (float) $this->journalService->scaledUnitsToDecimal($debitUnits),
                    'total_credit'  => (float) $this->journalService->scaledUnitsToDecimal($creditUnits),
                ];
            })
            ->values();

        $categoryBreakdown = [
            ['type' => 'asset', 'label' => 'الأصول', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['asset']), 'count' => $categoryCounts['asset'], 'color' => '#1E6CB6'],
            ['type' => 'liability', 'label' => 'الالتزامات', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['liability']), 'count' => $categoryCounts['liability'], 'color' => '#F97316'],
            ['type' => 'equity', 'label' => 'حقوق الملكية', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['equity']), 'count' => $categoryCounts['equity'], 'color' => '#8B5CF6'],
            ['type' => 'revenue', 'label' => 'الإيرادات', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['revenue']), 'count' => $categoryCounts['revenue'], 'color' => '#10B981'],
            ['type' => 'expense', 'label' => 'المصروفات', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['expense']), 'count' => $categoryCounts['expense'], 'color' => '#EF4444'],
        ];

        $metrics = [
            'assets'           => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['asset']),
            'liabilities'      => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['liability']),
            'equity'           => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['equity']),
            'revenue'          => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['revenue']),
            'expense'          => (float) $this->journalService->scaledUnitsToDecimal($categoryUnits['expense']),
            'net_profit'       => (float) $this->journalService->scaledUnitsToDecimal($netProfitUnits),
            'total_accounts'   => $accounts->count(),
            'active_accounts'  => $accounts->where('is_active', true)->count(),
            'posted_entries'   => (int) ($entryStatusCounts['posted'] ?? 0),
            'draft_entries'    => (int) ($entryStatusCounts['draft'] ?? 0),
            'reversed_entries' => (int) ($entryStatusCounts['reversed'] ?? 0),
        ];

        return Inertia::render('Accounting/Overview', [
            'metrics'           => $metrics,
            'categoryBreakdown' => $categoryBreakdown,
            'recentEntries'     => $recentEntries,
            'branches'          => $canViewAllBranches
                ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
                : [],
            'filters'           => [
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
            ],
            'can'               => [
                'view_all_branches' => $canViewAllBranches,
                'create_journal'    => (bool) ($user?->can('journal.create') || $user?->can('accounting.view')),
                'view_accounts'     => (bool) ($user?->can('accounts.view') || $user?->can('accounts.list.view')),
            ],
        ]);
    }
}
