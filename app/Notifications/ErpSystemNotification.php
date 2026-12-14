<?php

namespace App\Notifications;

use App\Notifications\Channels\ErpDatabaseChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ErpSystemNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly array $payload,
        private readonly ?string $dedupKey = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return [ErpDatabaseChannel::class];
    }

    public function dedupKey(): ?string
    {
        return $this->dedupKey;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => (string) ($this->payload['title'] ?? 'إشعار نظام'),
            'message' => (string) ($this->payload['message'] ?? ''),
            'department' => (string) ($this->payload['department'] ?? 'general'),
            'department_label' => (string) ($this->payload['department_label'] ?? 'النظام'),
            'type' => (string) ($this->payload['type'] ?? 'info'),
            'event' => (string) ($this->payload['event'] ?? ''),
            'icon' => (string) ($this->payload['icon'] ?? 'Bell'),
            'action_url' => $this->payload['action_url'] ?? null,
            'required_permission' => $this->payload['required_permission'] ?? null,
        ];
    }
}
