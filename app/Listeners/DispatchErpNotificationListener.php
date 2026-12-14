<?php

namespace App\Listeners;

use App\Events\ErpDomainEvent;
use App\Services\NotificationDispatchService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class DispatchErpNotificationListener implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        private readonly NotificationDispatchService $dispatcher
    ) {
    }

    public function handle(ErpDomainEvent $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
