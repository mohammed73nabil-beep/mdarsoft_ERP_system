<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\FiscalPeriod;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Scopes\BranchScope;
use App\Support\AccountCodes;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class YearEndClosingService
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function preCloseCheck(FiscalYear $fiscalYear): array
    {
        $draftCount = JournalEntry::withoutGlobalScope(BranchScope::class)
            ->where('fiscal_year_id', $fiscalYear->id)
            ->where('status', 'draft')
            ->count();

        $openPeriodsCount = FiscalPeriod::where('fiscal_year_id', $fiscalYear->id)
            ->where('status', 'open')
            ->count();

        return [
            'draft_entries_count' => $draftCount,
            'open_periods_count'  => $openPeriodsCount,
            'is_closed'           => $fiscalYear->isClosed(),
            'is_ready'            => $draftCount === 0 && !$fiscalYear->isClosed(),
        ];
    }

    /**
     * Close a fiscal year:
     * 1. Validate zero drafts.
     * 2. Close open fiscal periods.
     * 3. Post closing entry per branch (Revenue & Expense -> 3200 Retained Earnings).
     * 4. Optionally carry forward permanent balances (Asset, Liability, Equity) to next open fiscal year.
     * 5. Mark FiscalYear closed.
     */
    public function closeYear(FiscalYear $fiscalYear, ?int $nextFiscalYearId = null, ?int $userId = null): array
    {
        return DB::transaction(function () use ($fiscalYear, $nextFiscalYearId, $userId) {
            $fy = FiscalYear::whereKey($fiscalYear->id)->lockForUpdate()->firstOrFail();

            if ($fy->isClosed()) {
                return $this->buildClosingReport($fy, $nextFiscalYearId);
            }

            $draftCount = JournalEntry::withoutGlobalScope(BranchScope::class)
                ->where('fiscal_year_id', $fy->id)
                ->where('status', 'draft')
                ->count();

            if ($draftCount > 0) {
                throw new DomainException("لا يمكن إقفال السنة المالية لوجود {$draftCount} قيد/قيود مسودة غير مرحّلة.");
            }

            $nextFy = null;
            if ($nextFiscalYearId !== null) {
                $nextFy = FiscalYear::whereKey($nextFiscalYearId)->lockForUpdate()->firstOrFail();
                if ($nextFy->isClosed()) {
                    throw new ClosedFiscalYearException('السنة المالية التالية المحددة مغلقة.');
                }
                if ($nextFy->start_date->format('Y-m-d') <= $fy->end_date->format('Y-m-d')) {
                    throw new DomainException('السنة المالية التالية يجب أن تبدأ بعد نهاية السنة الحالية.');
                }
            }

            // Close any remaining open periods
            FiscalPeriod::where('fiscal_year_id', $fy->id)
                ->where('status', 'open')
                ->update([
                    'status'    => 'closed',
                    'closed_at' => now(),
                    'closed_by' => $userId ?? Auth::id(),
                ]);

            $retainedAcc = Account::where('code', AccountCodes::RETAINED_EARNINGS)->first();
            if (!$retainedAcc) {
                throw new MissingAccountException('حساب الأرباح المبقاة (3200) غير موجود في دليل الحسابات.');
            }

            $branches = Branch::where('business_id', $fy->business_id)->orderBy('id')->get();
            $accounts = Account::orderBy('code')->get()->keyBy('id');

            foreach ($branches as $branch) {
                $this->postBranchClosingEntry($fy, $branch->id, $retainedAcc, $accounts, $userId);
                if ($nextFy) {
                    $this->postBranchOpeningCarryForward($fy, $nextFy, $branch->id, $accounts, $userId);
                }
            }

            $fy->close($userId ?? Auth::id());

            DB::afterCommit(function () use ($fy, $userId): void {
                $actor = \App\Models\User::find($userId ?? Auth::id());
                event(new \App\Events\ErpDomainEvent(
                    eventKey: 'admin.sensitive_action',
                    variables: [
                        'action_name' => 'إقفال السنة المالية',
                        'actor_name' => $actor?->name ?? 'مدير النظام',
                        'target_name' => $fy->name,
                        'action_date' => now()->format('Y-m-d'),
                    ],
                    branchId: null,
                    actionUrl: '/accounting/fiscal-closing',
                    requiredPermission: 'fiscal_years.close',
                    type: 'danger',
                    dedupKey: "admin.sensitive_action:fiscal_year_close:{$fy->id}",
                ));
            });

            return $this->buildClosingReport($fy->fresh(), $nextFiscalYearId);
        });
    }

    public function buildClosingReport(FiscalYear $fy, ?int $nextFiscalYearId = null): array
    {
        $closingEntries = JournalEntry::withoutGlobalScope(BranchScope::class)
            ->where('journalable_type', 'FiscalYear')
            ->where('journalable_id', $fy->id)
            ->where('entry_subtype', 'like', 'year_end_closing_b%')
            ->with(['branch:id,name', 'lines.account:id,code,name,name_ar'])
            ->get();

        $openingEntries = collect();
        if ($nextFiscalYearId) {
            $openingEntries = JournalEntry::withoutGlobalScope(BranchScope::class)
                ->where('journalable_type', 'FiscalYear')
                ->where('journalable_id', $nextFiscalYearId)
                ->where('entry_subtype', 'like', 'year_opening_b%')
                ->with(['branch:id,name', 'lines.account:id,code,name,name_ar'])
                ->get();
        }

        return [
            'fiscal_year'     => $fy,
            'closing_entries' => $closingEntries,
            'opening_entries' => $openingEntries,
        ];
    }

    private function postBranchClosingEntry(FiscalYear $fy, int $branchId, Account $retainedAcc, $accounts, ?int $userId): void
    {
        $subtype = "year_end_closing_b{$branchId}";
        $existing = JournalEntry::withoutGlobalScope(BranchScope::class)
            ->where('journalable_type', 'FiscalYear')
            ->where('journalable_id', $fy->id)
            ->where('entry_subtype', $subtype)
            ->first();

        if ($existing) {
            return;
        }

        $rows = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->where('je.fiscal_year_id', $fy->id)
            ->where('je.branch_id', $branchId)
            ->whereIn('a.type', ['revenue', 'expense'])
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) as d, COALESCE(SUM(jl.credit), 0) as c')
            ->groupBy('jl.account_id')
            ->get();

        $lines = [];
        $netUnits = 0; // positive = profit (credit to 3200), negative = loss (debit to 3200)

        foreach ($rows as $row) {
            $dUnits = $this->journalService->decimalToScaledUnits((string) $row->d);
            $cUnits = $this->journalService->decimalToScaledUnits((string) $row->c);
            $diff = $cUnits - $dUnits; // credit - debit
            if ($diff === 0) {
                continue;
            }

            $acc = $accounts->get((int) $row->account_id);
            $label = $acc ? ($acc->name_ar ?: $acc->name) : '';

            if ($diff > 0) {
                // Account has net credit balance -> debit it to zero
                $lines[] = [
                    'account_id'  => (int) $row->account_id,
                    'debit'       => $this->journalService->scaledUnitsToDecimal($diff),
                    'credit'      => '0.0000',
                    'description' => "إقفال حساب {$label}",
                ];
                $netUnits += $diff;
            } else {
                // Account has net debit balance -> credit it to zero
                $absDiff = abs($diff);
                $lines[] = [
                    'account_id'  => (int) $row->account_id,
                    'debit'       => '0.0000',
                    'credit'      => $this->journalService->scaledUnitsToDecimal($absDiff),
                    'description' => "إقفال حساب {$label}",
                ];
                $netUnits -= $absDiff;
            }
        }

        if (empty($lines)) {
            return;
        }

        if ($netUnits > 0) {
            $lines[] = [
                'account_id'  => $retainedAcc->id,
                'debit'       => '0.0000',
                'credit'      => $this->journalService->scaledUnitsToDecimal($netUnits),
                'description' => "ترحيل صافي ربح السنة المالية {$fy->name} للأرباح المبقاة",
            ];
        } elseif ($netUnits < 0) {
            $lines[] = [
                'account_id'  => $retainedAcc->id,
                'debit'       => $this->journalService->scaledUnitsToDecimal(abs($netUnits)),
                'credit'      => '0.0000',
                'description' => "ترحيل صافي خسارة السنة المالية {$fy->name} للأرباح المبقاة",
            ];
        }

        if (count($lines) < 2) {
            return;
        }

        $entry = $this->journalService->create([
            'date'             => $fy->end_date->format('Y-m-d'),
            'fiscal_year_id'   => $fy->id,
            'branch_id'        => $branchId,
            'description'      => "قيد إقفال السنة المالية {$fy->name}",
            'journalable_type' => 'FiscalYear',
            'journalable_id'   => $fy->id,
            'entry_subtype'    => $subtype,
            'created_by'       => $userId ?? Auth::id() ?? 1,
        ], $lines);

        $this->journalService->post($entry);
    }

    private function postBranchOpeningCarryForward(FiscalYear $closedFy, FiscalYear $nextFy, int $branchId, $accounts, ?int $userId): void
    {
        $subtype = "year_opening_b{$branchId}";
        $existing = JournalEntry::withoutGlobalScope(BranchScope::class)
            ->where('journalable_type', 'FiscalYear')
            ->where('journalable_id', $nextFy->id)
            ->where('entry_subtype', $subtype)
            ->first();

        if ($existing) {
            return;
        }

        $rowsQuery = DB::table('journal_lines as jl')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'jl.account_id')
            ->whereIn('je.status', ['posted', 'reversed'])
            ->where('je.branch_id', $branchId)
            ->whereDate('je.date', '<=', $closedFy->end_date->format('Y-m-d'))
            ->whereIn('a.type', ['asset', 'liability', 'equity']);

        $this->journalService->excludeYearOpeningEntries($rowsQuery, 'je');

        $rows = $rowsQuery
            ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) as d, COALESCE(SUM(jl.credit), 0) as c')
            ->groupBy('jl.account_id')
            ->get();

        $lines = [];
        foreach ($rows as $row) {
            $dUnits = $this->journalService->decimalToScaledUnits((string) $row->d);
            $cUnits = $this->journalService->decimalToScaledUnits((string) $row->c);
            $net = $dUnits - $cUnits;
            if ($net === 0) {
                continue;
            }

            $acc = $accounts->get((int) $row->account_id);
            $label = $acc ? ($acc->name_ar ?: $acc->name) : '';

            if ($net > 0) {
                $lines[] = [
                    'account_id'  => (int) $row->account_id,
                    'debit'       => $this->journalService->scaledUnitsToDecimal($net),
                    'credit'      => '0.0000',
                    'description' => "رصيد افتتاحي مرحّل – {$label}",
                ];
            } else {
                $lines[] = [
                    'account_id'  => (int) $row->account_id,
                    'debit'       => '0.0000',
                    'credit'      => $this->journalService->scaledUnitsToDecimal(abs($net)),
                    'description' => "رصيد افتتاحي مرحّل – {$label}",
                ];
            }
        }

        if (count($lines) < 2) {
            return;
        }

        $entry = $this->journalService->create([
            'date'             => $nextFy->start_date->format('Y-m-d'),
            'fiscal_year_id'   => $nextFy->id,
            'branch_id'        => $branchId,
            'description'      => "قيد افتتاحي مرحّل من السنة المالية {$closedFy->name}",
            'journalable_type' => 'FiscalYear',
            'journalable_id'   => $nextFy->id,
            'entry_subtype'    => $subtype,
            'doc_type'         => 'opening_balance',
            'created_by'       => $userId ?? Auth::id() ?? 1,
        ], $lines);

        $this->journalService->post($entry);
    }
}
