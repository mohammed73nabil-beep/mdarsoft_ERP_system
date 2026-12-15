<?php

namespace App\Mail;

use App\Models\EmailReportLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class EmailReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public EmailReportLog $log,
        public string $periodLabel,
        public ?string $fromAddress = null,
        public ?string $fromName = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->fromAddress ? new \Illuminate\Mail\Mailables\Address($this->fromAddress, $this->fromName ?? config('app.name')) : null,
            subject: "تقرير بريدي: {$this->log->report_name} ({$this->periodLabel})",
        );
    }

    public function content(): Content
    {
        $branchName = $this->log->branch_name ?? 'جميع الفروع';
        $typeLabel = $this->log->report_type === 'all_reports_summary'
            ? 'التقرير الشامل الموحد (ملخص كامل التقارير)'
            : $this->log->report_type;

        $summaryTableHtml = '';
        if ($this->log->report_type === 'all_reports_summary') {
            try {
                $report = $this->log->email_report_id
                    ? \App\Models\EmailReport::query()->find($this->log->email_report_id)
                    : null;
                $summary = app(\App\Services\EmailReportGeneratorService::class)
                    ->buildAllReportsExecutiveSummary($this->log, $report);

                $rowsHtml = '';
                foreach ($summary['kpis'] as $kpi) {
                    $rowsHtml .= "<tr>
                        <td style='padding:8px 12px;border:1px solid #cbd5e1;font-weight:bold;'>" . e($kpi['label']) . "</td>
                        <td style='padding:8px 12px;border:1px solid #cbd5e1;text-align:left;font-family:monospace;'>" . e($kpi['value']) . " ر.س</td>
                    </tr>";
                }
                $summaryTableHtml = "
                    <h3 style='color:#1E6CB6; margin:16px 0 8px 0; font-size:15px;'>الملخص التنفيذي للتقارير السبعة</h3>
                    <table style='width:100%; max-width:520px; border-collapse:collapse; font-size:13px; margin-bottom:16px;'>
                        <thead>
                            <tr style='background:#f1f5f9;'>
                                <th style='padding:8px 12px;border:1px solid #cbd5e1;text-align:right;'>المؤشر</th>
                                <th style='padding:8px 12px;border:1px solid #cbd5e1;text-align:left;'>القيمة</th>
                            </tr>
                        </thead>
                        <tbody>{$rowsHtml}</tbody>
                    </table>";
            } catch (\Throwable) {
                $summaryTableHtml = '';
            }
        }

        $html = "
        <div dir='rtl' style='font-family: Tahoma, Arial, sans-serif; color: #0f172a; line-height: 1.7;'>
            <h2 style='color: #0B1F3A; margin-bottom: 8px;'>{$this->log->report_name}</h2>
            <p>مرحباً،</p>
            <p>مرفق لكم التقرير البريدي المجدول بالتفاصيل التالية:</p>
            <ul>
                <li><strong>نوع التقرير:</strong> {$typeLabel}</li>
                <li><strong>الفرع:</strong> {$branchName}</li>
                <li><strong>الفترة المغطاة:</strong> {$this->periodLabel}</li>
                <li><strong>صيغة الملف:</strong> " . strtoupper($this->log->file_format) . "</li>
            </ul>
            {$summaryTableHtml}
            <p style='color: #64748b; font-size: 12px;'>تم إرسال هذه الرسالة تلقائياً من نظام ERP المحاسبي.</p>
        </div>";

        return new Content(
            htmlString: $html,
        );
    }

    public function attachments(): array
    {
        if (empty($this->log->file_path)) {
            return [];
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($this->log->file_path)) {
            return [];
        }

        return [
            Attachment::fromPath($disk->path($this->log->file_path)),
        ];
    }
}
