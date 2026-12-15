<?php

namespace App\Services;

use App\Models\Business;
use App\Models\EmailReport;
use App\Models\EmailReportLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class EmailReportGeneratorService
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    /**
     * Generate the report attachment on the private 'local' disk and return metadata.
     */
    public function generate(EmailReportLog $log, ?EmailReport $report = null): array
    {
        $businessId = (int) $log->business_id;
        $branchId = $log->branch_id ? (int) $log->branch_id : null;
        $timezone = $this->resolveTimezone($businessId);

        [$from, $to] = $this->resolveDateRange($report, $timezone);

        $disk = Storage::disk('local');
        $dir = "email-reports/{$businessId}";
        if (! $disk->exists($dir)) {
            $disk->makeDirectory($dir);
        }

        $ext = $log->file_format === 'excel'
            ? (class_exists(Spreadsheet::class) ? 'xlsx' : 'csv')
            : (class_exists(Mpdf::class) ? 'pdf' : 'html');
        $safeBase = 'report_' . $log->id . '_' . now()->format('Ymd_His');
        $relativePath = "{$dir}/{$safeBase}.{$ext}";
        $fullPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $disk->path($relativePath));
        $parentDir = dirname($fullPath);
        if (! is_dir($parentDir)) {
            @mkdir($parentDir, 0755, true);
        }

        $businessName = Business::query()->whereKey($businessId)->value('name') ?? config('app.name', 'نظام ERP المحاسبي');

        $meta = [
            'title' => $log->report_name,
            'report_type' => $log->report_type,
            'business_name' => $businessName,
            'branch_name' => $log->branch_name ?? 'جميع الفروع',
            'period' => "{$from->toDateString()} إلى {$to->toDateString()}",
            'generated_at' => now($timezone)->format('Y-m-d H:i:s'),
        ];

        if ($log->report_type === 'all_reports_summary') {
            $summary = $this->buildAllReportsSummary($businessId, $branchId, $from, $to);
            if ($log->file_format === 'excel') {
                $this->writeAllReportsXlsx($fullPath, $meta, $summary);
            } else {
                $this->writeAllReportsPdf($fullPath, $meta, $summary);
            }
            $rowsCount = array_sum(array_map(fn ($s) => count($s['rows']), $summary['sections']));
        } else {
            $rows = $this->buildReportRows($log->report_type, $businessId, $branchId, $from, $to);
            if ($log->file_format === 'excel') {
                $this->writeXlsx($fullPath, $meta, $rows);
            } else {
                $this->writePdf($fullPath, $meta, $rows);
            }
            $rowsCount = count($rows);
        }

        if (! is_file($fullPath) || filesize($fullPath) === 0) {
            throw new RuntimeException('فشل توليد ملف التقرير المرفق.');
        }

        return [
            'file_path' => $relativePath,
            'period_from' => $from->toDateString(),
            'period_to' => $to->toDateString(),
            'rows_count' => $rowsCount,
        ];
    }

    /**
     * Public helper used by EmailReportMail to render executive KPIs in email body.
     */
    public function buildAllReportsExecutiveSummary(EmailReportLog $log, ?EmailReport $report = null): array
    {
        $businessId = (int) $log->business_id;
        $branchId = $log->branch_id ? (int) $log->branch_id : null;
        $timezone = $this->resolveTimezone($businessId);
        [$from, $to] = $this->resolveDateRange($report, $timezone);

        return $this->buildAllReportsSummary($businessId, $branchId, $from, $to);
    }

    protected function resolveTimezone(int $businessId): string
    {
        try {
            $tz = $this->settingsService->get($businessId, 'business', 'timezone');
            if (is_string($tz) && $tz !== '') {
                return $tz;
            }
        } catch (\Throwable) {
            // Fallback to app timezone
        }

        return (string) config('app.timezone', 'Asia/Riyadh');
    }

    protected function resolveDateRange(?EmailReport $report, string $timezone): array
    {
        $now = Carbon::now($timezone);
        $scope = $report?->data_scope ?? 'today';

        return match ($scope) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'last_week' => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'custom' => [
                $report?->date_from ? Carbon::parse($report->date_from, $timezone)->startOfDay() : $now->copy()->startOfMonth(),
                $report?->date_to ? Carbon::parse($report->date_to, $timezone)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    /**
     * Aggregate all 7 core ERP reports safely (each isolated in try/catch).
     */
    protected function buildAllReportsSummary(int $businessId, ?int $branchId, Carbon $from, Carbon $to): array
    {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $fromDt = $from->toDateTimeString();
        $toDt = $to->toDateTimeString();

        // 1. Sales (ملخص المبيعات)
        $salesCount = 0;
        $salesTotal = 0.0;
        $salesTax = 0.0;
        $salesPaid = 0.0;
        $salesReturnsTotal = 0.0;
        $salesRows = [];
        try {
            if (Schema::hasTable('sale_orders')) {
                $q = DB::table('sale_orders as so')
                    ->join('branches as b', 'b.id', '=', 'so.branch_id')
                    ->where('b.business_id', $businessId)
                    ->whereBetween('so.date', [$fromDate, $toDate])
                    ->whereNotIn('so.status', ['cancelled', 'draft']);
                if ($branchId !== null) {
                    $q->where('so.branch_id', $branchId);
                }
                $salesCount = (int) (clone $q)->count();
                $salesTotal = (float) ((clone $q)->sum('so.total_amount') ?? 0);
                $salesTax = (float) ((clone $q)->sum('so.tax_amount') ?? 0);
                $salesPaid = (float) ((clone $q)->sum('so.paid_amount') ?? 0);
            }
            if (Schema::hasTable('sale_returns')) {
                $rq = DB::table('sale_returns as sr')
                    ->join('branches as b', 'b.id', '=', 'sr.branch_id')
                    ->where('b.business_id', $businessId)
                    ->whereBetween('sr.date', [$fromDate, $toDate]);
                if ($branchId !== null) {
                    $rq->where('sr.branch_id', $branchId);
                }
                $salesReturnsTotal = (float) ($rq->sum('sr.total_amount') ?? 0);
            }
            if ($salesCount > 0 || $salesReturnsTotal > 0) {
                $salesRows = [
                    ['البند' => 'عدد فواتير المبيعات', 'العدد / القيمة' => (string) $salesCount, 'المبلغ (ر.س)' => $this->fmt($salesTotal)],
                    ['البند' => 'ضريبة المبيعات', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($salesTax)],
                    ['البند' => 'المحصّل من المبيعات', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($salesPaid)],
                    ['البند' => 'مرتجعات المبيعات', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($salesReturnsTotal)],
                    ['البند' => 'صافي المبيعات', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($salesTotal - $salesReturnsTotal)],
                ];
            }
        } catch (\Throwable) {
            // Isolated section failure
        }

        // 2. Purchases (ملخص المشتريات)
        $purchasesCount = 0;
        $purchasesTotal = 0.0;
        $purchasesTax = 0.0;
        $purchasesPaid = 0.0;
        $purchasesRows = [];
        try {
            if (Schema::hasTable('purchase_orders')) {
                $q = DB::table('purchase_orders as po')
                    ->join('branches as b', 'b.id', '=', 'po.branch_id')
                    ->where('b.business_id', $businessId)
                    ->whereBetween('po.date', [$fromDate, $toDate])
                    ->whereNotIn('po.status', ['cancelled', 'draft']);
                if ($branchId !== null) {
                    $q->where('po.branch_id', $branchId);
                }
                $purchasesCount = (int) (clone $q)->count();
                $purchasesTotal = (float) ((clone $q)->sum('po.total_amount') ?? 0);
                $purchasesTax = (float) ((clone $q)->sum('po.tax_amount') ?? 0);
                $purchasesPaid = (float) ((clone $q)->sum('po.paid_amount') ?? 0);
            }
            if ($purchasesCount > 0) {
                $purchasesRows = [
                    ['البند' => 'عدد فواتير المشتريات', 'العدد / القيمة' => (string) $purchasesCount, 'المبلغ (ر.س)' => $this->fmt($purchasesTotal)],
                    ['البند' => 'ضريبة المشتريات', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($purchasesTax)],
                    ['البند' => 'المدفوع للموردين', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($purchasesPaid)],
                ];
            }
        } catch (\Throwable) {
            // Isolated section failure
        }

        // 3. Expenses (ملخص المصروفات)
        $expensesCount = 0;
        $expensesTotal = 0.0;
        $expensesRows = [];
        try {
            if (Schema::hasTable('expenses')) {
                $q = DB::table('expenses')
                    ->where('business_id', $businessId)
                    ->whereBetween('expense_date', [$fromDate, $toDate]);
                if ($branchId !== null) {
                    $q->where('branch_id', $branchId);
                }
                $expensesCount = (int) (clone $q)->count();
                $expensesTotal = (float) ((clone $q)->sum('total_amount') ?? 0);
                if ($expensesCount > 0) {
                    $expensesRows = [
                        ['البند' => 'عدد سندات المصروفات', 'العدد / القيمة' => (string) $expensesCount, 'المبلغ (ر.س)' => $this->fmt($expensesTotal)],
                    ];
                }
            }
        } catch (\Throwable) {
            // Isolated section failure
        }

        // 4. Profit & Loss (ملخص الأرباح والخسائر)
        $netSales = $salesTotal - $salesReturnsTotal;
        $netProfit = $netSales - $purchasesTotal - $expensesTotal;
        $profitLossRows = [
            ['البند' => 'صافي إيرادات المبيعات', 'العدد / القيمة' => (string) $salesCount, 'المبلغ (ر.س)' => $this->fmt($netSales)],
            ['البند' => 'إجمالي المشتريات', 'العدد / القيمة' => (string) $purchasesCount, 'المبلغ (ر.س)' => $this->fmt($purchasesTotal)],
            ['البند' => 'إجمالي المصروفات التشغيلية', 'العدد / القيمة' => (string) $expensesCount, 'المبلغ (ر.س)' => $this->fmt($expensesTotal)],
            ['البند' => $netProfit >= 0 ? 'صافي الربح التقديري' : 'صافي الخسارة التقديرية', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($netProfit)],
        ];

        // 5. Stock Balances (ملخص أرصدة المخزون)
        $stockSkuCount = 0;
        $stockTotalQty = 0.0;
        $stockValuation = 0.0;
        $stockRows = [];
        try {
            if (Schema::hasTable('stock_balances') && Schema::hasTable('warehouses')) {
                $q = DB::table('stock_balances as sb')
                    ->join('warehouses as w', 'w.id', '=', 'sb.warehouse_id')
                    ->join('branches as b', 'b.id', '=', 'w.branch_id')
                    ->where('b.business_id', $businessId);
                if ($branchId !== null) {
                    $q->where('w.branch_id', $branchId);
                }
                $stockSkuCount = (int) (clone $q)->where('sb.quantity', '>', 0)->count();
                $stockTotalQty = (float) ((clone $q)->sum('sb.quantity') ?? 0);
                $stockValuation = (float) ((clone $q)->selectRaw('COALESCE(SUM(sb.quantity * sb.avg_cost), 0) as val')->value('val') ?? 0);
                if ($stockSkuCount > 0 || $stockTotalQty > 0) {
                    $stockRows = [
                        ['البند' => 'الأصناف المتوفرة بالمستودعات', 'العدد / القيمة' => (string) $stockSkuCount, 'المبلغ (ر.س)' => $this->fmt($stockValuation)],
                        ['البند' => 'إجمالي الكميات بالمخزون', 'العدد / القيمة' => number_format($stockTotalQty, 2, '.', ''), 'المبلغ (ر.س)' => $this->fmt($stockValuation)],
                    ];
                }
            }
        } catch (\Throwable) {
            // Isolated section failure
        }

        // 6. Treasuries & Banks (ملخص حركة الخزائن والبنوك)
        $treasuryBalance = 0.0;
        $bankBalance = 0.0;
        $treasuryRows = [];
        try {
            $treasuryCount = 0;
            $bankCount = 0;
            if (Schema::hasTable('treasuries')) {
                $tq = DB::table('treasuries')->where('business_id', $businessId);
                if ($branchId !== null) {
                    $tq->where('branch_id', $branchId);
                }
                $treasuryCount = (int) (clone $tq)->count();
                $treasuryBalance = (float) ((clone $tq)->sum('current_balance') ?? 0);
            }
            if (Schema::hasTable('bank_accounts')) {
                $bq = DB::table('bank_accounts')->where('business_id', $businessId);
                if ($branchId !== null) {
                    $bq->where('branch_id', $branchId);
                }
                $bankCount = (int) (clone $bq)->count();
                $bankBalance = (float) ((clone $bq)->sum('current_balance') ?? 0);
            }
            if ($treasuryCount > 0 || $bankCount > 0) {
                $treasuryRows = [
                    ['البند' => 'أرصدة الخزائن النقدية', 'العدد / القيمة' => (string) $treasuryCount, 'المبلغ (ر.س)' => $this->fmt($treasuryBalance)],
                    ['البند' => 'أرصدة الحسابات البنكية', 'العدد / القيمة' => (string) $bankCount, 'المبلغ (ر.س)' => $this->fmt($bankBalance)],
                    ['البند' => 'إجمالي السيولة المتاحة', 'العدد / القيمة' => (string) ($treasuryCount + $bankCount), 'المبلغ (ر.س)' => $this->fmt($treasuryBalance + $bankBalance)],
                ];
            }
        } catch (\Throwable) {
            // Isolated section failure
        }
        $totalLiquidity = $treasuryBalance + $bankBalance;

        // 7. Daily Financial Summary (التقرير المالي اليومي المختصر)
        $dailyRows = [
            ['البند' => 'المبيعات للفترة', 'العدد / القيمة' => (string) $salesCount, 'المبلغ (ر.س)' => $this->fmt($netSales)],
            ['البند' => 'المشتريات للفترة', 'العدد / القيمة' => (string) $purchasesCount, 'المبلغ (ر.س)' => $this->fmt($purchasesTotal)],
            ['البند' => 'المصروفات للفترة', 'العدد / القيمة' => (string) $expensesCount, 'المبلغ (ر.س)' => $this->fmt($expensesTotal)],
            ['البند' => 'السيولة النقدية والبنكية', 'العدد / القيمة' => '-', 'المبلغ (ر.س)' => $this->fmt($totalLiquidity)],
        ];

        $emptyRow = [['البند' => 'لا توجد بيانات في هذه الفترة', 'العدد / القيمة' => '0', 'المبلغ (ر.س)' => '0.00']];

        return [
            'kpis' => [
                ['label' => 'إجمالي المبيعات', 'value' => $this->fmt($netSales)],
                ['label' => 'إجمالي المشتريات', 'value' => $this->fmt($purchasesTotal)],
                ['label' => 'إجمالي المصروفات', 'value' => $this->fmt($expensesTotal)],
                ['label' => 'صافي الربح / الخسارة', 'value' => $this->fmt($netProfit)],
                ['label' => 'أرصدة النقدية والبنوك', 'value' => $this->fmt($totalLiquidity)],
                ['label' => 'قيمة المخزون', 'value' => $this->fmt($stockValuation)],
            ],
            'sections' => [
                ['key' => 'sales', 'sheet' => 'المبيعات', 'title' => '1. ملخص المبيعات', 'rows' => ! empty($salesRows) ? $salesRows : $emptyRow],
                ['key' => 'purchases', 'sheet' => 'المشتريات', 'title' => '2. ملخص المشتريات', 'rows' => ! empty($purchasesRows) ? $purchasesRows : $emptyRow],
                ['key' => 'expenses', 'sheet' => 'المصروفات', 'title' => '3. ملخص المصروفات', 'rows' => ! empty($expensesRows) ? $expensesRows : $emptyRow],
                ['key' => 'profit_loss', 'sheet' => 'الأرباح والخسائر', 'title' => '4. ملخص الأرباح والخسائر', 'rows' => $profitLossRows],
                ['key' => 'stock_balances', 'sheet' => 'أرصدة المخزون', 'title' => '5. ملخص أرصدة المخزون', 'rows' => ! empty($stockRows) ? $stockRows : $emptyRow],
                ['key' => 'treasury_bank_movements', 'sheet' => 'الخزائن والبنوك', 'title' => '6. ملخص حركة الخزائن والبنوك', 'rows' => ! empty($treasuryRows) ? $treasuryRows : $emptyRow],
                ['key' => 'daily_financial_summary', 'sheet' => 'الملخص المالي اليومي', 'title' => '7. التقرير المالي اليومي المختصر', 'rows' => $dailyRows],
            ],
        ];
    }

    protected function fmt(float $val): string
    {
        return number_format($val, 2, '.', '');
    }

    protected function buildReportRows(string $reportType, int $businessId, ?int $branchId, Carbon $from, Carbon $to): array
    {
        $rows = [];

        if (Schema::hasTable('sale_orders')) {
            try {
                $salesQuery = DB::table('sale_orders as so')
                    ->join('branches as b', 'b.id', '=', 'so.branch_id')
                    ->where('b.business_id', $businessId)
                    ->whereBetween('so.date', [$from->toDateString(), $to->toDateString()]);

                if ($branchId !== null) {
                    $salesQuery->where('so.branch_id', $branchId);
                }

                $salesCount = (int) (clone $salesQuery)->count();
                $salesTotal = (float) ((clone $salesQuery)->sum('so.total_amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي فواتير المبيعات', 'العدد / القيمة' => (string) $salesCount, 'المبلغ (ر.س)' => $this->fmt($salesTotal)];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (Schema::hasTable('purchase_orders')) {
            try {
                $purchaseQuery = DB::table('purchase_orders as po')
                    ->join('branches as b', 'b.id', '=', 'po.branch_id')
                    ->where('b.business_id', $businessId)
                    ->whereBetween('po.date', [$from->toDateString(), $to->toDateString()]);

                if ($branchId !== null) {
                    $purchaseQuery->where('po.branch_id', $branchId);
                }

                $purchaseCount = (int) (clone $purchaseQuery)->count();
                $purchaseTotal = (float) ((clone $purchaseQuery)->sum('po.total_amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي فواتير المشتريات', 'العدد / القيمة' => (string) $purchaseCount, 'المبلغ (ر.س)' => $this->fmt($purchaseTotal)];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (Schema::hasTable('expenses')) {
            try {
                $expQuery = DB::table('expenses')
                    ->where('business_id', $businessId)
                    ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()]);

                if ($branchId !== null) {
                    $expQuery->where('branch_id', $branchId);
                }

                $expCount = (int) (clone $expQuery)->count();
                $expTotal = (float) ((clone $expQuery)->sum('total_amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي المصروفات', 'العدد / القيمة' => (string) $expCount, 'المبلغ (ر.س)' => $this->fmt($expTotal)];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (empty($rows)) {
            $rows[] = ['البند' => "ملخص التقرير ({$reportType})", 'العدد / القيمة' => '0', 'المبلغ (ر.س)' => '0.00'];
        }

        return $rows;
    }

    protected function writeAllReportsPdf(string $fullPath, array $meta, array $summary): void
    {
        $kpiHtml = '<table style="width:100%; border-collapse:collapse; margin-bottom:18px;"><tr>';
        foreach ($summary['kpis'] as $idx => $kpi) {
            if ($idx > 0 && $idx % 3 === 0) {
                $kpiHtml .= '</tr><tr>';
            }
            $kpiHtml .= '<td style="width:33.3%; padding:10px; border:1px solid #cbd5e1; background:#f8fafc; text-align:center;">'
                . '<div style="font-size:11px; color:#475569; margin-bottom:4px;">' . e($kpi['label']) . '</div>'
                . '<div style="font-size:15px; font-weight:bold; color:#0B1F3A;">' . e($kpi['value']) . ' ر.س</div>'
                . '</td>';
        }
        $kpiHtml .= '</tr></table>';

        $sectionsHtml = '';
        foreach ($summary['sections'] as $section) {
            $rowsHtml = '';
            foreach ($section['rows'] as $row) {
                $rowsHtml .= '<tr>'
                    . '<td style="padding:7px;border:1px solid #cbd5e1;">' . e($row['البند']) . '</td>'
                    . '<td style="padding:7px;border:1px solid #cbd5e1;text-align:center;">' . e($row['العدد / القيمة']) . '</td>'
                    . '<td style="padding:7px;border:1px solid #cbd5e1;text-align:left;">' . e($row['المبلغ (ر.س)']) . '</td>'
                    . '</tr>';
            }

            $sectionsHtml .= '<h3 style="margin:16px 0 6px 0; color:#1E6CB6; font-size:14px; border-bottom:1px solid #e2e8f0; padding-bottom:4px;">'
                . e($section['title'])
                . '</h3>'
                . '<table style="width:100%; border-collapse:collapse; font-size:12px; margin-bottom:12px;">'
                . '<thead><tr style="background:#f1f5f9;">'
                . '<th style="padding:7px;border:1px solid #cbd5e1;text-align:right;">البند</th>'
                . '<th style="padding:7px;border:1px solid #cbd5e1;text-align:center;">العدد / القيمة</th>'
                . '<th style="padding:7px;border:1px solid #cbd5e1;text-align:left;">المبلغ (ر.س)</th>'
                . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table>';
        }

        $html = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>' . e($meta['title']) . '</title></head>'
            . '<body style="font-family: Tahoma, Arial, sans-serif; color: #0f172a;">'
            . '<div style="border-bottom:3px solid #1E6CB6; padding-bottom:10px; margin-bottom:16px;">'
            . '<div style="font-size:12px; color:#1E6CB6; font-weight:bold;">' . e($meta['business_name']) . '</div>'
            . '<h2 style="margin:4px 0; color:#0B1F3A;">' . e($meta['title']) . '</h2>'
            . '<p style="margin:0; font-size:11px; color:#475569;">'
            . 'الفرع: ' . e($meta['branch_name']) . ' | الفترة: ' . e($meta['period']) . ' | تاريخ التوليد: ' . e($meta['generated_at'])
            . '</p></div>'
            . '<h3 style="margin:0 0 8px 0; color:#0B1F3A; font-size:14px;">الملخص التنفيذي</h3>'
            . $kpiHtml
            . $sectionsHtml
            . '</body></html>';

        if (class_exists(Mpdf::class)) {
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'dejavusans',
                'directionality' => 'rtl',
                'tempDir' => sys_get_temp_dir(),
            ]);
            $mpdf->WriteHTML($html);
            $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);
            return;
        }

        file_put_contents($fullPath, $html);
    }

    protected function writeAllReportsXlsx(string $fullPath, array $meta, array $summary): void
    {
        if (class_exists(Spreadsheet::class)) {
            $spreadsheet = new Spreadsheet();

            // Sheet 1: الملخص التنفيذي
            $execSheet = $spreadsheet->getActiveSheet();
            $execSheet->setTitle('الملخص التنفيذي');
            $execSheet->setRightToLeft(true);
            $execSheet->setCellValue('A1', $this->sanitizeCell($meta['title']));
            $execSheet->setCellValue('A2', $this->sanitizeCell("{$meta['business_name']} | الفرع: {$meta['branch_name']} | الفترة: {$meta['period']}"));
            $execSheet->setCellValue('A4', 'المؤشر التنفيذي');
            $execSheet->setCellValue('B4', 'القيمة (ر.س)');
            $rowNum = 5;
            foreach ($summary['kpis'] as $kpi) {
                $execSheet->setCellValue("A{$rowNum}", $this->sanitizeCell($kpi['label']));
                $execSheet->setCellValue("B{$rowNum}", $this->sanitizeCell($kpi['value']));
                $rowNum++;
            }

            // Sheets 2..8: Each of the 7 reports
            foreach ($summary['sections'] as $section) {
                $sheet = new Worksheet($spreadsheet, $section['sheet']);
                $spreadsheet->addSheet($sheet);
                $sheet->setRightToLeft(true);
                $sheet->setCellValue('A1', $this->sanitizeCell($section['title']));
                $sheet->setCellValue('A2', $this->sanitizeCell("الفرع: {$meta['branch_name']} | الفترة: {$meta['period']}"));
                $sheet->setCellValue('A4', 'البند');
                $sheet->setCellValue('B4', 'العدد / القيمة');
                $sheet->setCellValue('C4', 'المبلغ (ر.س)');
                $r = 5;
                foreach ($section['rows'] as $row) {
                    $sheet->setCellValue("A{$r}", $this->sanitizeCell($row['البند']));
                    $sheet->setCellValue("B{$r}", $this->sanitizeCell($row['العدد / القيمة']));
                    $sheet->setCellValue("C{$r}", $this->sanitizeCell($row['المبلغ (ر.س)']));
                    $r++;
                }
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($fullPath);
            return;
        }

        // CSV fallback with UTF-8 BOM + formula-injection sanitization
        $handle = fopen($fullPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('تعذر فتح ملف التقرير للكتابة.');
        }

        try {
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [$this->sanitizeCell($meta['title'])]);
            fputcsv($handle, [$this->sanitizeCell("{$meta['business_name']} | الفرع: {$meta['branch_name']} | الفترة: {$meta['period']}")]);
            fputcsv($handle, ['الملخص التنفيذي', 'القيمة (ر.س)']);
            foreach ($summary['kpis'] as $kpi) {
                fputcsv($handle, [$this->sanitizeCell($kpi['label']), $this->sanitizeCell($kpi['value'])]);
            }

            foreach ($summary['sections'] as $section) {
                fputcsv($handle, []);
                fputcsv($handle, [$this->sanitizeCell($section['title'])]);
                fputcsv($handle, ['البند', 'العدد / القيمة', 'المبلغ (ر.س)']);
                foreach ($section['rows'] as $row) {
                    fputcsv($handle, [
                        $this->sanitizeCell($row['البند']),
                        $this->sanitizeCell($row['العدد / القيمة']),
                        $this->sanitizeCell($row['المبلغ (ر.س)']),
                    ]);
                }
            }
        } finally {
            fclose($handle);
        }
    }

    protected function writePdf(string $fullPath, array $meta, array $rows): void
    {
        $rowsHtml = '';
        foreach ($rows as $row) {
            $rowsHtml .= '<tr>'
                . '<td style="padding:8px;border:1px solid #cbd5e1;">' . e($row['البند']) . '</td>'
                . '<td style="padding:8px;border:1px solid #cbd5e1;text-align:center;">' . e($row['العدد / القيمة']) . '</td>'
                . '<td style="padding:8px;border:1px solid #cbd5e1;text-align:left;">' . e($row['المبلغ (ر.س)']) . '</td>'
                . '</tr>';
        }

        $html = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>' . e($meta['title']) . '</title></head><body style="font-family: Tahoma, Arial, sans-serif; color: #0f172a;">'
            . '<h2 style="margin:0 0 6px 0; color:#0B1F3A;">' . e($meta['title']) . '</h2>'
            . '<p style="margin:0 0 14px 0; font-size:12px; color:#475569;">'
            . 'الفرع: ' . e($meta['branch_name']) . ' | الفترة: ' . e($meta['period']) . ' | تاريخ التوليد: ' . e($meta['generated_at'])
            . '</p>'
            . '<table style="width:100%; border-collapse:collapse; font-size:13px;">'
            . '<thead><tr style="background:#f1f5f9;">'
            . '<th style="padding:8px;border:1px solid #cbd5e1;text-align:right;">البند</th>'
            . '<th style="padding:8px;border:1px solid #cbd5e1;text-align:center;">العدد / القيمة</th>'
            . '<th style="padding:8px;border:1px solid #cbd5e1;text-align:left;">المبلغ (ر.س)</th>'
            . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></body></html>';

        if (class_exists(Mpdf::class)) {
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'dejavusans',
                'directionality' => 'rtl',
                'tempDir' => sys_get_temp_dir(),
            ]);
            $mpdf->WriteHTML($html);
            $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);
            return;
        }

        file_put_contents($fullPath, $html);
    }

    protected function writeXlsx(string $fullPath, array $meta, array $rows): void
    {
        if (class_exists(Spreadsheet::class)) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setRightToLeft(true);

            $sheet->setCellValue('A1', $this->sanitizeCell($meta['title']));
            $sheet->setCellValue('A2', $this->sanitizeCell("الفرع: {$meta['branch_name']} | الفترة: {$meta['period']}"));

            $sheet->setCellValue('A4', 'البند');
            $sheet->setCellValue('B4', 'العدد / القيمة');
            $sheet->setCellValue('C4', 'المبلغ (ر.س)');

            $rowNum = 5;
            foreach ($rows as $row) {
                $sheet->setCellValue("A{$rowNum}", $this->sanitizeCell($row['البند']));
                $sheet->setCellValue("B{$rowNum}", $this->sanitizeCell($row['العدد / القيمة']));
                $sheet->setCellValue("C{$rowNum}", $this->sanitizeCell($row['المبلغ (ر.س)']));
                $rowNum++;
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($fullPath);
            return;
        }

        // Fallback: Excel-compatible UTF-8 BOM CSV with formula-injection sanitization
        $handle = fopen($fullPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('تعذر فتح ملف التقرير للكتابة.');
        }

        try {
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [$this->sanitizeCell($meta['title'])]);
            fputcsv($handle, [$this->sanitizeCell("الفرع: {$meta['branch_name']} | الفترة: {$meta['period']}")]);
            fputcsv($handle, ['البند', 'العدد / القيمة', 'المبلغ (ر.س)']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $this->sanitizeCell($row['البند']),
                    $this->sanitizeCell($row['العدد / القيمة']),
                    $this->sanitizeCell($row['المبلغ (ر.س)']),
                ]);
            }
        } finally {
            fclose($handle);
        }
    }

    protected function sanitizeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
