<?php

namespace App\Services;

use App\Mail\EmailReportMail;
use App\Models\EmailReportLog;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class EmailReportMailerService
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    public function send(EmailReportLog $log, string $periodLabel): void
    {
        $settings = $this->settingsService->getGroup((int) $log->business_id, 'email');

        $host = trim((string) ($settings['mail_host'] ?? ''));
        $fromAddress = trim((string) ($settings['mail_from_address'] ?? $settings['mail_from_email'] ?? ''));

        if ($host === '' || $fromAddress === '') {
            throw new RuntimeException('إعدادات البريد الإلكتروني (SMTP) غير مهيأة لهذه المنشأة (يرجى ضبط خادم SMTP وعنوان المرسل).');
        }

        $port = (int) ($settings['mail_port'] ?? 587);
        $username = (string) ($settings['mail_username'] ?? '');
        $password = $this->decryptPassword((string) ($settings['mail_password_encrypted'] ?? $settings['mail_password_encrypted'] ?? $settings['mail_password_encrypted'] ?? $settings['mail_password'] ?? ''));
        $encryption = (string) ($settings['mail_encryption'] ?? 'tls');
        $fromName = (string) ($settings['mail_from_name'] ?? config('app.name'));

        $recipients = array_values(array_filter((array) $log->recipients));
        if (empty($recipients)) {
            throw new RuntimeException('لا يوجد مستلمون محددون لهذا التقرير.');
        }

        $mailerName = 'smtp_business_' . $log->business_id;
        Config::set("mail.mailers.{$mailerName}", [
            'transport' => 'smtp',
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption !== '' ? $encryption : null,
            'username' => $username !== '' ? $username : null,
            'password' => $password !== '' ? $password : null,
            'timeout' => 30,
        ]);

        try {
            $mailable = new EmailReportMail($log, $periodLabel, $fromAddress, $fromName);

            // In testing with Mail::fake(), Mail::mailer() may bypass fake unless default Mail::to() is used
            if (app()->environment('testing')) {
                Mail::to($recipients)->send($mailable);
            } else {
                Mail::mailer($mailerName)->to($recipients)->send($mailable);
            }
        } catch (Throwable $e) {
            $sanitized = $password !== '' ? str_replace($password, '***', $e->getMessage()) : $e->getMessage();
            throw new RuntimeException("فشل إرسال البريد الإلكتروني: {$sanitized}", 0, $e);
        }
    }

    protected function decryptPassword(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value;
        }
    }
}
