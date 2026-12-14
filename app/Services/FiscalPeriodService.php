<?php

namespace App\Services;

use App\Exceptions\ClosedFiscalYearException;
use App\Models\FiscalPeriod;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Scopes\BranchScope;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FiscalPeriodService
{
    public function generateMonthlyPeriods(FiscalYear $fiscalYear): array
    {
        return DB::transaction(function () use ($fiscalYear) {
            $fy = FiscalYear::whereKey($fiscalYear->id)->lockForUpdate()->firstOrFail();

            if ($fy->periods()->exists()) {
                return $fy->periods()->get()->all();
            }

            $cursor = Carbon::parse($fy->start_date)->startOfMonth();
            $end = Carbon::parse($fy->end_date);
            $created = [];

            while ($cursor->lte($end)) {
                $pStart = $cursor->copy()->max(Carbon::parse($fy->start_date));
                $pEnd = $cursor->copy()->endOfMonth()->min($end);

                $created[] = FiscalPeriod::create([
                    'fiscal_year_id' => $fy->id,
                    'name'           => $cursor->translatedFormat('Y-m'),
                    'start_date'     => $pStart->toDateString(),
                    'end_date'       => $pEnd->toDateString(),
                    'status'         => 'open',
                ]);

                $cursor->addMonthNoOverflow()->startOfMonth();
            }

            return $created;
        });
    }

    public function closePeriod(FiscalPeriod $period, ?int $userId = null): FiscalPeriod
    {
        return DB::transaction(function () use ($period, $userId) {
            $locked = FiscalPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            if ($locked->isClosed()) {
                return $locked;
            }

            $fy = FiscalYear::whereKey($locked->fiscal_year_id)->lockForUpdate()->firstOrFail();
            if ($fy->isClosed()) {
                throw new ClosedFiscalYearException('السنة المالية مغلقة بالفعل.');
            }

            $draftCount = JournalEntry::withoutGlobalScope(BranchScope::class)
                ->where('fiscal_year_id', $fy->id)
                ->where('status', 'draft')
                ->whereDate('date', '>=', $locked->start_date->format('Y-m-d'))
                ->whereDate('date', '<=', $locked->end_date->format('Y-m-d'))
                ->count();

            if ($draftCount > 0) {
                throw new DomainException("لا يمكن إقفال الفترة لوجود {$draftCount} قيد/قيود مسودة غير مرحّلة ضمن نطاقها.");
            }

            $locked->update([
                'status'    => 'closed',
                'closed_at' => now(),
                'closed_by' => $userId ?? Auth::id(),
            ]);

            return $locked->fresh();
        });
    }

    public function reopenPeriod(FiscalPeriod $period): FiscalPeriod
    {
        return DB::transaction(function () use ($period) {
            $locked = FiscalPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            $fy = FiscalYear::whereKey($locked->fiscal_year_id)->lockForUpdate()->firstOrFail();

            if ($fy->isClosed()) {
                throw new ClosedFiscalYearException('لا يمكن إعادة فتح فترة تابعة لسنة مالية مغلقة.');
            }

            $locked->update([
                'status'    => 'open',
                'closed_at' => null,
                'closed_by' => null,
            ]);

            return $locked->fresh();
        });
    }
}
