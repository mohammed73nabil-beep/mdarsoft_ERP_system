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
        $html = "
        <div dir='rtl' style='font-family: Tahoma, Arial, sans-serif; color: #0f172a; line-height: 1.7;'>
            <h2 style='color: #0B1F3A; margin-bottom: 8px;'>{$this->log->report_name}</h2>
            <p>مرحباً،</p>
            <p>مرفق لكم التقرير البريدي المجدول بالتفاصيل التالية:</p>
            <ul>
                <li><strong>نوع التقرير:</strong> {$this->log->report_type}</li>
                <li><strong>الفرع:</strong> {$branchName}</li>
                <li><strong>الفترة المغطاة:</strong> {$this->periodLabel}</li>
                <li><strong>صيغة الملف:</strong> " . strtoupper($this->log->file_format) . "</li>
            </ul>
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
