<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FinancialStatementItem;
use App\Support\AccountCodes;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function generalLedger(
        int $accountId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $branchId = null
    ): array {
        $account = Account::findOrFail($accountId);

        if ($branchId === -1) {
            return [
                'account'         => $account,
                'opening_balance' => 0.0,
                'total_debit'     => 0.0,
                'total_credit'    => 0.0,
                'closing_balance' => 0.0,
                'rows'            => [],
            ];
        }

        $openingUnits = 0;
        if ($dateFrom) {
            $openQuery = DB::table('journal_lines as jl')
                ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
                ->whereIn('je.status', ['posted', 'reversed'])
                ->where('jl.account_id', $accountId)
                ->whereDate('je.date', '<', $dateFrom);
            $this->journalService->excludeYearOpeningEntries($openQuery, 'je');

            if ($branchId !== null && $branchId > 0) {
                $openQuery->where('je.branch_id', $branchId);
            }

            $openRow = $openQuery
                ->selectRaw('COALESCE(SUM(jl.debit), 0) as d, COALESCE(SUM(jl.credit), 0) as c')
                ->first();

            $dUnits = $this->journalService->decimalToScaledUnits((string) ($openRow->d ?? '0'));
            $cUnits = $this->journalService->decimalToScaledUnits((string) ($openRow->c ?? '0'));
            $openingUnits = $account->nature === 'credit' ? ($cUnits - $dUnits) : ($dUnits - $cUnits);
        }

        $query = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->leftJoin('branches as b', 'b.id', '=', 'je.branch_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->where('jl.account_id', $accountId);
        $this->journalService->excludeYearOpeningEntries($query, 'je');

        if ($branchId !== null && $branchId > 0) {
            $query->where('je.branch_id', $branchId);
        }
        if ($dateFrom) {
            $query->whereDate('je.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('je.date', '<=', $dateTo);
        }

        $lines = $query
            ->select([
                'jl.id',
                'jl.journal_entry_id',
                'je.entry_number',
                'je.date',
                'je.status',
                'je.description as entry_description',
                'jl.description as line_description',
                'jl.debit',
                'jl.credit',
                'b.name as branch_name',
            ])
            ->orderBy('je.date')
            ->orderBy('je.id')
            ->orderBy('jl.id')
            ->get();

        $runningUnits = $openingUnits;
        $totalDebitUnits = 0;
        $totalCreditUnits = 0;
        $rows = [];

        foreach ($lines as $line) {
            $dUnits = $this->journalService->decimalToScaledUnits((string) $line->debit);
            $cUnits = $this->journalService->decimalToScaledUnits((string) $line->credit);
            $totalDebitUnits += $dUnits;
            $totalCreditUnits += $cUnits;

            $runningUnits += $account->nature === 'credit'
                ? ($cUnits - $dUnits)
                : ($dUnits - $cUnits);

            $rows[] = [
                'id'               => $line->id,
                'journal_entry_id' => $line->journal_entry_id,
                'entry_number'     => $line->entry_number,
                'date'             => $line->date,
                'status'           => $line->status,
                'branch_name'      => $line->branch_name ?? '—',
                'description'      => $line->line_description ?: ($line->entry_description ?: '—'),
                'debit'            => (float) $this->journalService->scaledUnitsToDecimal($dUnits),
                'credit'           => (float) $this->journalService->scaledUnitsToDecimal($cUnits),
                'running_balance'  => (float) $this->journalService->scaledUnitsToDecimal($runningUnits),
            ];
        }

        return [
            'account'         => $account,
            'opening_balance' => (float) $this->journalService->scaledUnitsToDecimal($openingUnits),
            'total_debit'     => (float) $this->journalService->scaledUnitsToDecimal($totalDebitUnits),
            'total_credit'    => (float) $this->journalService->scaledUnitsToDecimal($totalCreditUnits),
            'closing_balance' => (float) $this->journalService->scaledUnitsToDecimal($runningUnits),
            'rows'            => $rows,
        ];
    }

    public function trialBalance(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $branchId = null,
        ?int $maxLevel = null,
        ?string $accountType = null
    ): array {
        $accountsQuery = Account::query()->orderBy('code');
        if ($maxLevel !== null && $maxLevel > 0) {
            $accountsQuery->where('level', '<=', $maxLevel);
        }
        if ($accountType && $accountType !== 'all') {
            $accountsQuery->where('type', $accountType);
        }
        $accounts = $accountsQuery->get();

        if ($branchId === -1) {
            return ['rows' => [], 'totals' => $this->emptyTrialTotals(), 'is_balanced' => true];
        }

        $openingMap = [];
        if ($dateFrom) {
            $openQ = DB::table('journal_lines as jl')
                ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
                ->whereIn('je.status', ['posted', 'reversed'])
                ->whereDate('je.date', '<', $dateFrom);
            $this->journalService->excludeYearOpeningEntries($openQ, 'je');
            if ($branchId !== null && $branchId > 0) {
                $openQ->where('je.branch_id', $branchId);
            }
            foreach ($openQ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit),0) as d, COALESCE(SUM(jl.credit),0) as c')->groupBy('jl.account_id')->get() as $r) {
                $openingMap[(int) $r->account_id] = [
                    'd' => $this->journalService->decimalToScaledUnits((string) $r->d),
                    'c' => $this->journalService->decimalToScaledUnits((string) $r->c),
                ];
            }
        }

        $periodQ = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('je.status', ['posted', 'reversed']);
        $this->journalService->excludeYearOpeningEntries($periodQ, 'je');
        if ($branchId !== null && $branchId > 0) {
            $periodQ->where('je.branch_id', $branchId);
        }
        if ($dateFrom) {
            $periodQ->whereDate('je.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $periodQ->whereDate('je.date', '<=', $dateTo);
        }

        $periodMap = [];
        foreach ($periodQ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit),0) as d, COALESCE(SUM(jl.credit),0) as c')->groupBy('jl.account_id')->get() as $r) {
            $periodMap[(int) $r->account_id] = [
                'd' => $this->journalService->decimalToScaledUnits((string) $r->d),
                'c' => $this->journalService->decimalToScaledUnits((string) $r->c),
            ];
        }

        $rows = [];
        $totOpenD = 0; $totOpenC = 0;
        $totPerD = 0;  $totPerC = 0;
        $totCloseD = 0; $totCloseC = 0;

        foreach ($accounts as $acc) {
            $o = $openingMap[$acc->id] ?? ['d' => 0, 'c' => 0];
            $p = $periodMap[$acc->id] ?? ['d' => 0, 'c' => 0];

            $openNet = $o['d'] - $o['c'];
            $openD = $openNet > 0 ? $openNet : 0;
            $openC = $openNet < 0 ? abs($openNet) : 0;

            $closeNet = ($o['d'] + $p['d']) - ($o['c'] + $p['c']);
            $closeD = $closeNet > 0 ? $closeNet : 0;
            $closeC = $closeNet < 0 ? abs($closeNet) : 0;

            if ($openD === 0 && $openC === 0 && $p['d'] === 0 && $p['c'] === 0) {
                continue;
            }

            $totOpenD += $openD;   $totOpenC += $openC;
            $totPerD += $p['d'];   $totPerC += $p['c'];
            $totCloseD += $closeD; $totCloseC += $closeC;

            $rows[] = [
                'id'            => $acc->id,
                'code'          => $acc->code,
                'name'          => $acc->name_ar ?: $acc->name,
                'level'         => $acc->level,
                'type'          => $acc->type,
                'opening_debit' => (float) $this->journalService->scaledUnitsToDecimal($openD),
                'opening_credit'=> (float) $this->journalService->scaledUnitsToDecimal($openC),
                'period_debit'  => (float) $this->journalService->scaledUnitsToDecimal($p['d']),
                'period_credit' => (float) $this->journalService->scaledUnitsToDecimal($p['c']),
                'closing_debit' => (float) $this->journalService->scaledUnitsToDecimal($closeD),
                'closing_credit'=> (float) $this->journalService->scaledUnitsToDecimal($closeC),
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'opening_debit'  => (float) $this->journalService->scaledUnitsToDecimal($totOpenD),
                'opening_credit' => (float) $this->journalService->scaledUnitsToDecimal($totOpenC),
                'period_debit'   => (float) $this->journalService->scaledUnitsToDecimal($totPerD),
                'period_credit'  => (float) $this->journalService->scaledUnitsToDecimal($totPerC),
                'closing_debit'  => (float) $this->journalService->scaledUnitsToDecimal($totCloseD),
                'closing_credit' => (float) $this->journalService->scaledUnitsToDecimal($totCloseC),
            ],
            'is_balanced' => $totCloseD === $totCloseC && $totPerD === $totPerC,
        ];
    }

    public function incomeStatement(?string $dateFrom = null, ?string $dateTo = null, ?int $branchId = null): array
    {
        $summary = $this->periodAccountSummary($branchId, $dateFrom, $dateTo);
        $accounts = Account::query()->orderBy('code')->get()->keyBy('id');

        $configured = FinancialStatementItem::query()
            ->where('statement_type', 'income_statement')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($configured->isNotEmpty()) {
            $valuesById = [];
            $items = [];
            foreach ($configured as $item) {
                $units = 0;
                if ($item->item_type === 'accounts') {
                    foreach ($item->account_ids ?? [] as $accId) {
                        $acc = $accounts->get((int) $accId);
                        if (!$acc) continue;
                        $s = $summary[(int) $accId] ?? ['debit_units' => 0, 'credit_units' => 0];
                        $units += $acc->nature === 'credit'
                            ? ($s['credit_units'] - $s['debit_units'])
                            : ($s['debit_units'] - $s['credit_units']);
                    }
                } else {
                    foreach ($item->formula_json ?? [] as $part) {
                        $refUnits = $valuesById[(int) ($part['item_id'] ?? 0)] ?? 0;
                        $op = ($part['operator'] ?? '+') === '-' ? -1 : 1;
                        $units += $op * $refUnits;
                    }
                }
                $valuesById[$item->id] = $units;
                $items[] = [
                    'id'        => $item->id,
                    'name'      => $item->name,
                    'item_type' => $item->item_type,
                    'amount'    => (float) $this->journalService->scaledUnitsToDecimal($units),
                ];
            }

            $lastUnits = end($valuesById) ?: 0;
            return [
                'items'      => $items,
                'net_profit' => (float) $this->journalService->scaledUnitsToDecimal($lastUnits),
                'is_custom'  => true,
            ];
        }

        // Default dynamic calculation from Account types
        $revUnits = 0;
        $cogsUnits = 0;
        $opexUnits = 0;

        foreach ($accounts as $acc) {
            $s = $summary[$acc->id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $natural = $acc->nature === 'credit'
                ? ($s['credit_units'] - $s['debit_units'])
                : ($s['debit_units'] - $s['credit_units']);

            if ($acc->type === 'revenue') {
                $revUnits += $natural;
            } elseif ($acc->type === 'expense') {
                if (in_array($acc->code, [AccountCodes::COGS, AccountCodes::PURCHASE_COST_VARIANCE], true)) {
                    $cogsUnits += $natural;
                } else {
                    $opexUnits += $natural;
                }
            }
        }

        $grossProfitUnits = $revUnits - $cogsUnits;
        $netProfitUnits = $grossProfitUnits - $opexUnits;

        return [
            'items' => [
                ['id' => 'rev', 'name' => 'الإيرادات', 'item_type' => 'accounts', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($revUnits)],
                ['id' => 'cogs', 'name' => 'تكلفة الإيرادات (COGS)', 'item_type' => 'accounts', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($cogsUnits)],
                ['id' => 'gross', 'name' => 'مجمل الربح', 'item_type' => 'formula', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($grossProfitUnits)],
                ['id' => 'opex', 'name' => 'المصروفات التشغيلية والأخرى', 'item_type' => 'accounts', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($opexUnits)],
                ['id' => 'net', 'name' => 'صافي الربح / الخسارة', 'item_type' => 'formula', 'amount' => (float) $this->journalService->scaledUnitsToDecimal($netProfitUnits)],
            ],
            'net_profit' => (float) $this->journalService->scaledUnitsToDecimal($netProfitUnits),
            'is_custom'  => false,
        ];
    }

    public function balanceSheet(?string $asOf = null, ?int $branchId = null): array
    {
        $summary = $this->journalService->accountBalancesSummary($branchId, $asOf);
        $accounts = Account::query()->orderBy('code')->get();

        $assetUnits = 0;
        $liabilityUnits = 0;
        $equityUnits = 0;
        $revUnits = 0;
        $expUnits = 0;

        foreach ($accounts as $acc) {
            $s = $summary[$acc->id] ?? ['debit_units' => 0, 'credit_units' => 0];
            $natural = $acc->nature === 'credit'
                ? ($s['credit_units'] - $s['debit_units'])
                : ($s['debit_units'] - $s['credit_units']);

            match ($acc->type) {
                'asset'     => $assetUnits += $natural,
                'liability' => $liabilityUnits += $natural,
                'equity'    => $equityUnits += $natural,
                'revenue'   => $revUnits += $natural,
                'expense'   => $expUnits += $natural,
                default     => null,
            };
        }

        $netProfitUnits = $revUnits - $expUnits;
        $totalLiabilitiesAndEquityUnits = $liabilityUnits + $equityUnits + $netProfitUnits;
        $diffUnits = $assetUnits - $totalLiabilitiesAndEquityUnits;

        $configured = FinancialStatementItem::query()
            ->where('statement_type', 'balance_sheet')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $customItems = [];
        if ($configured->isNotEmpty()) {
            $accountsById = $accounts->keyBy('id');
            $valuesById = [];
            foreach ($configured as $item) {
                $units = 0;
                if ($item->item_type === 'accounts') {
                    foreach ($item->account_ids ?? [] as $accId) {
                        $acc = $accountsById->get((int) $accId);
                        if (!$acc) {
                            continue;
                        }
                        $s = $summary[(int) $accId] ?? ['debit_units' => 0, 'credit_units' => 0];
                        $units += $acc->nature === 'credit'
                            ? ($s['credit_units'] - $s['debit_units'])
                            : ($s['debit_units'] - $s['credit_units']);
                    }
                } else {
                    foreach ($item->formula_json ?? [] as $part) {
                        $refUnits = $valuesById[(int) ($part['item_id'] ?? 0)] ?? 0;
                        $op = ($part['operator'] ?? '+') === '-' ? -1 : 1;
                        $units += $op * $refUnits;
                    }
                }
                $valuesById[$item->id] = $units;
                $customItems[] = [
                    'id'        => $item->id,
                    'name'      => $item->name,
                    'item_type' => $item->item_type,
                    'amount'    => (float) $this->journalService->scaledUnitsToDecimal($units),
                ];
            }
        }

        return [
            'assets'                 => (float) $this->journalService->scaledUnitsToDecimal($assetUnits),
            'liabilities'            => (float) $this->journalService->scaledUnitsToDecimal($liabilityUnits),
            'equity'                 => (float) $this->journalService->scaledUnitsToDecimal($equityUnits),
            'net_profit'             => (float) $this->journalService->scaledUnitsToDecimal($netProfitUnits),
            'liabilities_and_equity' => (float) $this->journalService->scaledUnitsToDecimal($totalLiabilitiesAndEquityUnits),
            'difference'             => (float) $this->journalService->scaledUnitsToDecimal($diffUnits),
            'is_balanced'            => $diffUnits === 0,
            'items'                  => $customItems,
            'is_custom'              => $configured->isNotEmpty(),
        ];
    }

    public function cashFlow(?string $dateFrom = null, ?string $dateTo = null, ?int $branchId = null): array
    {
        $liquidCodes = [AccountCodes::CASH, AccountCodes::BANK, AccountCodes::NETWORK];
        $liquidAccounts = Account::whereIn('code', $liquidCodes)->orderBy('code')->get();
        $ids = $liquidAccounts->pluck('id')->all();

        if ($branchId === -1 || empty($ids)) {
            return [
                'accounts'        => [],
                'opening_balance' => 0.0,
                'total_inflow'    => 0.0,
                'total_outflow'   => 0.0,
                'net_change'      => 0.0,
                'closing_balance' => 0.0,
            ];
        }

        $openingUnits = 0;
        if ($dateFrom) {
            $openQ = DB::table('journal_lines as jl')
                ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
                ->whereIn('je.status', ['posted', 'reversed'])
                ->whereIn('jl.account_id', $ids)
                ->whereDate('je.date', '<', $dateFrom);
            $this->journalService->excludeYearOpeningEntries($openQ, 'je');
            if ($branchId !== null && $branchId > 0) {
                $openQ->where('je.branch_id', $branchId);
            }
            $r = $openQ->selectRaw('COALESCE(SUM(jl.debit),0) as d, COALESCE(SUM(jl.credit),0) as c')->first();
            $openingUnits = $this->journalService->decimalToScaledUnits((string) ($r->d ?? '0'))
                - $this->journalService->decimalToScaledUnits((string) ($r->c ?? '0'));
        }

        $periodQ = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereIn('jl.account_id', $ids);
        $this->journalService->excludeYearOpeningEntries($periodQ, 'je');
        if ($branchId !== null && $branchId > 0) {
            $periodQ->where('je.branch_id', $branchId);
        }
        if ($dateFrom) {
            $periodQ->whereDate('je.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $periodQ->whereDate('je.date', '<=', $dateTo);
        }

        $perRow = $periodQ->selectRaw('COALESCE(SUM(jl.debit),0) as d, COALESCE(SUM(jl.credit),0) as c')->first();
        $inflowUnits = $this->journalService->decimalToScaledUnits((string) ($perRow->d ?? '0'));
        $outflowUnits = $this->journalService->decimalToScaledUnits((string) ($perRow->c ?? '0'));
        $netChangeUnits = $inflowUnits - $outflowUnits;
        $closingUnits = $openingUnits + $netChangeUnits;

        return [
            'accounts'        => $liquidAccounts->map(fn ($a) => ['code' => $a->code, 'name' => $a->name_ar ?: $a->name])->values(),
            'opening_balance' => (float) $this->journalService->scaledUnitsToDecimal($openingUnits),
            'total_inflow'    => (float) $this->journalService->scaledUnitsToDecimal($inflowUnits),
            'total_outflow'   => (float) $this->journalService->scaledUnitsToDecimal($outflowUnits),
            'net_change'      => (float) $this->journalService->scaledUnitsToDecimal($netChangeUnits),
            'closing_balance' => (float) $this->journalService->scaledUnitsToDecimal($closingUnits),
        ];
    }

    private function periodAccountSummary(?int $branchId, ?string $dateFrom, ?string $dateTo): array
    {
        if ($branchId === -1) {
            return [];
        }

        $query = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('je.status', ['posted', 'reversed']);
        $this->journalService->excludeClosingAndYearOpeningEntries($query, 'je');

        if ($branchId !== null && $branchId > 0) {
            $query->where('je.branch_id', $branchId);
        }
        if ($dateFrom) {
            $query->whereDate('je.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('je.date', '<=', $dateTo);
        }

        $summary = [];
        foreach ($query->selectRaw('jl.account_id, COALESCE(SUM(jl.debit),0) as d, COALESCE(SUM(jl.credit),0) as c')->groupBy('jl.account_id')->get() as $row) {
            $summary[(int) $row->account_id] = [
                'debit_units'  => $this->journalService->decimalToScaledUnits((string) $row->d),
                'credit_units' => $this->journalService->decimalToScaledUnits((string) $row->c),
            ];
        }

        return $summary;
    }

    private function emptyTrialTotals(): array
    {
        return [
            'opening_debit'  => 0.0,
            'opening_credit' => 0.0,
            'period_debit'   => 0.0,
            'period_credit'  => 0.0,
            'closing_debit'  => 0.0,
            'closing_credit' => 0.0,
        ];
    }
}
