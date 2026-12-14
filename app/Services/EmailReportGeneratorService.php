<?php

namespace App\Services;

use App\Models\EmailReport;
use App\Models\EmailReportLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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
        $rows = $this->buildReportRows($log->report_type, $businessId, $branchId, $from, $to);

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

        $meta = [
            'title' => $log->report_name,
            'report_type' => $log->report_type,
            'branch_name' => $log->branch_name ?? 'جميع الفروع',
            'period' => "{$from->toDateString()} إلى {$to->toDateString()}",
            'generated_at' => now($timezone)->format('Y-m-d H:i:s'),
        ];

        if ($log->file_format === 'excel') {
            $this->writeXlsx($fullPath, $meta, $rows);
        } else {
            $this->writePdf($fullPath, $meta, $rows);
        }

        if (! is_file($fullPath) || filesize($fullPath) === 0) {
            throw new RuntimeException('فشل توليد ملف التقرير المرفق.');
        }

        return [
            'file_path' => $relativePath,
            'period_from' => $from->toDateString(),
            'period_to' => $to->toDateString(),
            'rows_count' => count($rows),
        ];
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

    protected function buildReportRows(string $reportType, int $businessId, ?int $branchId, Carbon $from, Carbon $to): array
    {
        $rows = [];

        if (Schema::hasTable('sales_invoices')) {
            try {
                $salesQuery = DB::table('sales_invoices')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);

                if ($branchId !== null) {
                    $salesQuery->where('branch_id', $branchId);
                }

                $salesCount = (int) (clone $salesQuery)->count();
                $salesTotal = (float) ((clone $salesQuery)->sum('total_amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي فواتير المبيعات', 'العدد / القيمة' => (string) $salesCount, 'المبلغ (ر.س)' => number_format($salesTotal, 2, '.', '')];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (Schema::hasTable('purchase_invoices')) {
            try {
                $purchaseQuery = DB::table('purchase_invoices')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);

                if ($branchId !== null) {
                    $purchaseQuery->where('branch_id', $branchId);
                }

                $purchaseCount = (int) (clone $purchaseQuery)->count();
                $purchaseTotal = (float) ((clone $purchaseQuery)->sum('total_amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي فواتير المشتريات', 'العدد / القيمة' => (string) $purchaseCount, 'المبلغ (ر.س)' => number_format($purchaseTotal, 2, '.', '')];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (Schema::hasTable('expenses')) {
            try {
                $expQuery = DB::table('expenses')
                    ->where('business_id', $businessId)
                    ->whereBetween('created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);

                if ($branchId !== null) {
                    $expQuery->where('branch_id', $branchId);
                }

                $expCount = (int) (clone $expQuery)->count();
                $expTotal = (float) ((clone $expQuery)->sum('amount') ?? 0);
                $rows[] = ['البند' => 'إجمالي المصروفات', 'العدد / القيمة' => (string) $expCount, 'المبلغ (ر.س)' => number_format($expTotal, 2, '.', '')];
            } catch (\Throwable) {
                // Skip if schema differs
            }
        }

        if (empty($rows)) {
            $rows[] = ['البند' => "ملخص التقرير ({$reportType})", 'العدد / القيمة' => '0', 'المبلغ (ر.س)' => '0.00'];
        }

        return $rows;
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
