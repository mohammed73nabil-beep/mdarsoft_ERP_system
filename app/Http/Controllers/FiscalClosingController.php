<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Models\FiscalPeriod;
use App\Models\FiscalYear;
use App\Services\FiscalPeriodService;
use App\Services\YearEndClosingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FiscalClosingController extends Controller
{
    public function __construct(
        private readonly FiscalPeriodService $periodService,
        private readonly YearEndClosingService $closingService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('fiscal_periods.view') || $user?->can('fiscal_years.view') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض الفترات والإقفال المالي.'
        );

        $fiscalYears = FiscalYear::with(['periods.closedBy:id,name', 'closedBy:id,name'])
            ->orderByDesc('start_date')
            ->get();

        $selectedFyId = $request->filled('fiscal_year_id')
            ? (int) $request->input('fiscal_year_id')
            : ($fiscalYears->firstWhere('status', 'open')?->id ?? $fiscalYears->first()?->id);

        $selectedFy = $selectedFyId ? $fiscalYears->firstWhere('id', $selectedFyId) : null;
        $nextFy = $selectedFy
            ? $fiscalYears
                ->filter(fn (FiscalYear $fy) => $fy->business_id === $selectedFy->business_id && $fy->start_date > $selectedFy->end_date)
                ->sortBy('start_date')
                ->first()
            : null;
        $preClose = $selectedFy ? $this->closingService->preCloseCheck($selectedFy) : null;
        $closingReport = $selectedFy && $selectedFy->isClosed()
            ? $this->closingService->buildClosingReport($selectedFy, $nextFy?->id)
            : null;

        return Inertia::render('Accounting/Closing/Index', [
            'fiscalYears'   => $fiscalYears,
            'selectedFy'    => $selectedFy,
            'preClose'      => $preClose,
            'closingReport' => $closingReport,
            'can'           => [
                'manage_periods' => (bool) $user?->can('fiscal_periods.manage'),
                'close_year'     => (bool) $user?->can('fiscal_years.close'),
            ],
        ]);
    }

    public function generatePeriods(Request $request, FiscalYear $fiscalYear): RedirectResponse
    {
        abort_unless($request->user()?->can('fiscal_periods.manage'), 403, 'غير مصرح لك بإدارة الفترات المالية.');

        $this->periodService->generateMonthlyPeriods($fiscalYear);

        return redirect()->back()->with('success', 'تم توليد الفترات الشهرية للسنة المالية بنجاح.');
    }

    public function closePeriod(Request $request, FiscalPeriod $fiscalPeriod): RedirectResponse
    {
        abort_unless($request->user()?->can('fiscal_periods.manage'), 403, 'غير مصرح لك بإقفال الفترات المالية.');

        try {
            $this->periodService->closePeriod($fiscalPeriod, $request->user()?->id);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', "تم إقفال الفترة ({$fiscalPeriod->name}) بنجاح.");
    }

    public function reopenPeriod(Request $request, FiscalPeriod $fiscalPeriod): RedirectResponse
    {
        abort_unless($request->user()?->can('fiscal_periods.manage'), 403, 'غير مصرح لك بإعادة فتح الفترات المالية.');

        try {
            $this->periodService->reopenPeriod($fiscalPeriod);
        } catch (ClosedFiscalYearException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', "تم إعادة فتح الفترة ({$fiscalPeriod->name}) بنجاح.");
    }

    public function closeYear(Request $request, FiscalYear $fiscalYear): RedirectResponse
    {
        abort_unless($request->user()?->can('fiscal_years.close'), 403, 'غير مصرح لك بإقفال السنة المالية.');

        $nextFyId = $request->filled('next_fiscal_year_id') ? (int) $request->input('next_fiscal_year_id') : null;

        try {
            $this->closingService->closeYear($fiscalYear, $nextFyId, $request->user()?->id);
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', "تم إقفال السنة المالية ({$fiscalYear->name}) وترحيل القيود الختامية بنجاح.");
    }
}
