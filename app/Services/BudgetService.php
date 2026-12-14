<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\FiscalYear;
use App\Models\Scopes\BranchScope;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    public function __construct(
        private readonly JournalService $journalService,
    ) {}

    public function create(array $data, array $lines): Budget
    {
        return DB::transaction(function () use ($data, $lines) {
            $fiscalYear = FiscalYear::whereKey($data['fiscal_year_id'])->lockForUpdate()->firstOrFail();
            if ($fiscalYear->isClosed()) {
                throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
            }

            $branch = Branch::whereKey($data['branch_id'])->firstOrFail();
            if (!$branch->is_active) {
                throw new DomainException('الفرع المحدد غير نشط.');
            }
            if ((int) $branch->business_id !== (int) $fiscalYear->business_id) {
                throw new DomainException('الفرع المحدد لا ينتمي لنفس منشأة السنة المالية.');
            }

            $this->validateDateRange($fiscalYear, $data['start_date'], $data['end_date']);
            $this->assertUniqueBudgetName((int) $branch->id, (int) $fiscalYear->id, trim((string) $data['name']));
            $this->validateLines($lines);

            $budget = Budget::create([
                'branch_id'      => $branch->id,
                'fiscal_year_id' => $fiscalYear->id,
                'name'           => trim((string) $data['name']),
                'period_type'    => $data['period_type'] ?? 'annual',
                'start_date'     => $data['start_date'],
                'end_date'       => $data['end_date'],
                'status'         => 'draft',
                'notes'          => $data['notes'] ?? null,
                'created_by'     => Auth::id() ?? $data['created_by'] ?? 1,
            ]);

            foreach ($lines as $line) {
                BudgetLine::create([
                    'budget_id'      => $budget->id,
                    'account_id'     => $line['account_id'],
                    'planned_amount' => $this->journalService->scaledUnitsToDecimal(
                        $this->journalService->decimalToScaledUnits((string) $line['planned_amount'])
                    ),
                    'notes'          => $line['notes'] ?? null,
                ]);
            }

            return $budget->fresh(['lines.account']);
        });
    }

    public function updateDraft(Budget $budget, array $data, array $lines): Budget
    {
        return DB::transaction(function () use ($budget, $data, $lines) {
            $locked = Budget::withoutGlobalScope(BranchScope::class)
                ->whereKey($budget->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'approved') {
                throw new DomainException('لا يمكن تعديل ميزانية معتمدة.');
            }

            $fiscalYear = FiscalYear::whereKey($data['fiscal_year_id'])->lockForUpdate()->firstOrFail();
            if ($fiscalYear->isClosed()) {
                throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
            }

            $branch = Branch::whereKey($data['branch_id'])->firstOrFail();
            if (!$branch->is_active) {
                throw new DomainException('الفرع المحدد غير نشط.');
            }
            if ((int) $branch->business_id !== (int) $fiscalYear->business_id) {
                throw new DomainException('الفرع المحدد لا ينتمي لنفس منشأة السنة المالية.');
            }

            $this->validateDateRange($fiscalYear, $data['start_date'], $data['end_date']);
            $this->assertUniqueBudgetName((int) $branch->id, (int) $fiscalYear->id, trim((string) $data['name']), (int) $locked->id);
            $this->validateLines($lines);

            $locked->update([
                'branch_id'      => $branch->id,
                'fiscal_year_id' => $fiscalYear->id,
                'name'           => trim((string) $data['name']),
                'period_type'    => $data['period_type'] ?? $locked->period_type,
                'start_date'     => $data['start_date'],
                'end_date'       => $data['end_date'],
                'notes'          => $data['notes'] ?? null,
            ]);

            $locked->lines()->delete();
            foreach ($lines as $line) {
                BudgetLine::create([
                    'budget_id'      => $locked->id,
                    'account_id'     => $line['account_id'],
                    'planned_amount' => $this->journalService->scaledUnitsToDecimal(
                        $this->journalService->decimalToScaledUnits((string) $line['planned_amount'])
                    ),
                    'notes'          => $line['notes'] ?? null,
                ]);
            }

            return $locked->fresh(['lines.account']);
        });
    }

    public function approve(Budget $budget, ?int $userId = null): Budget
    {
        return DB::transaction(function () use ($budget, $userId) {
            $locked = Budget::withoutGlobalScope(BranchScope::class)
                ->whereKey($budget->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'approved') {
                throw new DomainException('تم اعتماد هذه الميزانية مسبقاً.');
            }

            $fiscalYear = FiscalYear::whereKey($locked->fiscal_year_id)->lockForUpdate()->firstOrFail();
            if ($fiscalYear->isClosed()) {
                throw new ClosedFiscalYearException('لا يمكن تنفيذ العملية في سنة مالية مغلقة.');
            }

            $lines = $locked->lines()->with('account')->get();
            if ($lines->isEmpty()) {
                throw new DomainException('لا يمكن اعتماد ميزانية بدون بنود.');
            }

            foreach ($lines as $line) {
                $acc = $line->account;
                if (!$acc || !$acc->is_active || $acc->is_header || $acc->is_parent) {
                    throw new DomainException('لا يمكن اعتماد الميزانية لاحتوائها على حساب غير نشط أو تجميعي.');
                }
            }

            $locked->update([
                'status'      => 'approved',
                'approved_by' => $userId ?? Auth::id(),
                'approved_at' => now(),
            ]);

            return $locked->fresh(['lines.account']);
        });
    }

    public function deleteDraft(Budget $budget): void
    {
        DB::transaction(function () use ($budget) {
            $locked = Budget::withoutGlobalScope(BranchScope::class)
                ->whereKey($budget->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'approved') {
                throw new DomainException('لا يمكن حذف ميزانية معتمدة.');
            }
            $locked->lines()->delete();
            $locked->delete();
        });
    }

    public function compare(Budget $budget): array
    {
        $budget->loadMissing(['lines.account', 'branch:id,name', 'fiscalYear:id,name', 'creator:id,name', 'approver:id,name']);

        $accountIds = $budget->lines->pluck('account_id')->all();
        $actualMap = [];

        if (!empty($accountIds)) {
            $rowsQuery = DB::table('journal_lines as jl')
                ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
                ->whereIn('je.status', ['posted', 'reversed'])
                ->where('je.branch_id', $budget->branch_id)
                ->whereIn('jl.account_id', $accountIds)
                ->whereDate('je.date', '>=', $budget->start_date->format('Y-m-d'))
                ->whereDate('je.date', '<=', $budget->end_date->format('Y-m-d'));

            $this->journalService->excludeClosingAndYearOpeningEntries($rowsQuery, 'je');

            $rows = $rowsQuery
                ->selectRaw('jl.account_id, COALESCE(SUM(jl.debit), 0) as d, COALESCE(SUM(jl.credit), 0) as c')
                ->groupBy('jl.account_id')
                ->get();

            foreach ($rows as $r) {
                $actualMap[(int) $r->account_id] = [
                    'd' => $this->journalService->decimalToScaledUnits((string) $r->d),
                    'c' => $this->journalService->decimalToScaledUnits((string) $r->c),
                ];
            }
        }

        $totalPlannedUnits = 0;
        $totalActualUnits = 0;
        $lineRows = [];

        foreach ($budget->lines as $line) {
            $acc = $line->account;
            $plannedUnits = $this->journalService->decimalToScaledUnits((string) $line->planned_amount);
            $act = $actualMap[$line->account_id] ?? ['d' => 0, 'c' => 0];
            $actualUnits = $acc && $acc->nature === 'credit'
                ? ($act['c'] - $act['d'])
                : ($act['d'] - $act['c']);

            $varianceUnits = $actualUnits - $plannedUnits;
            [$variancePctNumeric, $variancePctDecimal] = $this->calculateVariancePercent($varianceUnits, $plannedUnits, $actualUnits);

            $totalPlannedUnits += $plannedUnits;
            $totalActualUnits += $actualUnits;

            $plannedDec  = $this->journalService->scaledUnitsToDecimal($plannedUnits);
            $actualDec   = $this->journalService->scaledUnitsToDecimal($actualUnits);
            $varianceDec = $this->journalService->scaledUnitsToDecimal($varianceUnits);

            $lineRows[] = [
                'id'                   => $line->id,
                'account_id'           => $line->account_id,
                'account_code'         => $acc?->code,
                'account_name'         => $acc?->name_ar ?: $acc?->name,
                'planned'              => json_decode($this->trimTrailingZeros($plannedDec)),
                'actual'               => json_decode($this->trimTrailingZeros($actualDec)),
                'variance'             => json_decode($this->trimTrailingZeros($varianceDec)),
                'planned_decimal'      => $plannedDec,
                'actual_decimal'       => $actualDec,
                'variance_decimal'     => $varianceDec,
                'variance_pct'         => $variancePctNumeric,
                'variance_pct_decimal' => $variancePctDecimal,
                'notes'                => $line->notes,
            ];
        }

        $totalVarianceUnits = $totalActualUnits - $totalPlannedUnits;
        [$totPctNumeric, $totPctDecimal] = $this->calculateVariancePercent($totalVarianceUnits, $totalPlannedUnits, $totalActualUnits);

        $totPlannedDec  = $this->journalService->scaledUnitsToDecimal($totalPlannedUnits);
        $totActualDec   = $this->journalService->scaledUnitsToDecimal($totalActualUnits);
        $totVarianceDec = $this->journalService->scaledUnitsToDecimal($totalVarianceUnits);

        return [
            'lines' => $lineRows,
            'totals' => [
                'planned'              => json_decode($this->trimTrailingZeros($totPlannedDec)),
                'actual'               => json_decode($this->trimTrailingZeros($totActualDec)),
                'variance'             => json_decode($this->trimTrailingZeros($totVarianceDec)),
                'planned_decimal'      => $totPlannedDec,
                'actual_decimal'       => $totActualDec,
                'variance_decimal'     => $totVarianceDec,
                'variance_pct'         => $totPctNumeric,
                'variance_pct_decimal' => $totPctDecimal,
            ],
        ];
    }

    /**
     * Integer-only basis-points calculation (1% = 100 bps) without float arithmetic.
     *
     * @return array{0: int|float|null, 1: string|null}
     */
    private function calculateVariancePercent(int $varianceUnits, int $plannedUnits, int $actualUnits): array
    {
        if ($plannedUnits === 0) {
            if ($actualUnits === 0) {
                return [0, '0.00'];
            }
            return [null, null];
        }

        $sign = $varianceUnits < 0 ? -1 : 1;
        $absVariance = abs($varianceUnits);
        $bps = intdiv(($absVariance * 10000) + intdiv($plannedUnits, 2), $plannedUnits) * $sign;

        $absBps = abs($bps);
        $whole = intdiv($absBps, 100);
        $frac = str_pad((string) ($absBps % 100), 2, '0', STR_PAD_LEFT);
        $prefix = $bps < 0 ? '-' : '';
        $decimalStr = "{$prefix}{$whole}.{$frac}";

        return [json_decode($this->trimTrailingZeros($decimalStr)), $decimalStr];
    }

    private function trimTrailingZeros(string $decimal): string
    {
        if (!str_contains($decimal, '.')) {
            return $decimal;
        }
        $trimmed = rtrim(rtrim($decimal, '0'), '.');
        return ($trimmed === '' || $trimmed === '-') ? '0' : $trimmed;
    }

    private function assertUniqueBudgetName(int $branchId, int $fiscalYearId, string $name, ?int $ignoreId = null): void
    {
        $query = Budget::withoutGlobalScope(BranchScope::class)
            ->where('branch_id', $branchId)
            ->where('fiscal_year_id', $fiscalYearId)
            ->where('name', $name);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new DomainException('توجد ميزانية بنفس الاسم مسجلة مسبقاً لهذا الفرع والسنة المالية.');
        }
    }

    private function validateDateRange(FiscalYear $fy, string $startDate, string $endDate): void
    {
        $fyStart = $fy->start_date->format('Y-m-d');
        $fyEnd = $fy->end_date->format('Y-m-d');
        if ($startDate > $endDate) {
            throw new DomainException('تاريخ البداية يجب أن يكون قبل أو يساوي تاريخ النهاية.');
        }
        if ($startDate < $fyStart || $endDate > $fyEnd) {
            throw new DomainException('نطاق تاريخ الميزانية يجب أن يقع ضمن السنة المالية المحددة.');
        }
    }

    private function validateLines(array $lines): void
    {
        if (empty($lines)) {
            throw new DomainException('يجب إضافة بند واحد على الأقل للميزانية.');
        }

        $seen = [];
        $accountIds = array_unique(array_map(fn ($l) => (int) $l['account_id'], $lines));
        $accounts = Account::whereIn('id', $accountIds)->withCount('children')->get()->keyBy('id');

        foreach ($lines as $idx => $line) {
            $rowNum = $idx + 1;
            $accId = (int) $line['account_id'];
            if (isset($seen[$accId])) {
                throw new DomainException("السطر {$rowNum}: لا يمكن تكرار الحساب نفسه داخل الميزانية.");
            }
            $seen[$accId] = true;

            $acc = $accounts->get($accId);
            if (!$acc || !$acc->is_active || $acc->is_header || $acc->is_parent || $acc->children_count > 0) {
                throw new DomainException("السطر {$rowNum}: يجب اختيار حساب فرعي نشط وقابل للترحيل.");
            }

            if (str_starts_with(trim((string) ($line['planned_amount'] ?? '0')), '-')) {
                throw new DomainException("السطر {$rowNum}: المبلغ التقديري لا يمكن أن يكون سالباً.");
            }

            $units = $this->journalService->decimalToScaledUnits((string) ($line['planned_amount'] ?? '0'));
            if ($units < 0) {
                throw new DomainException("السطر {$rowNum}: المبلغ التقديري لا يمكن أن يكون سالباً.");
            }
        }
    }
}
