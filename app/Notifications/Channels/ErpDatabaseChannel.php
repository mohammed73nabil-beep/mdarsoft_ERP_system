<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

class ErpDatabaseChannel extends DatabaseChannel
{
    protected function buildPayload($notifiable, Notification $notification): array
    {
        $payload = parent::buildPayload($notifiable, $notification);

        if (method_exists($notification, 'dedupKey')) {
            $payload['dedup_key'] = $notification->dedupKey();
        }

        return $payload;
    }
}
