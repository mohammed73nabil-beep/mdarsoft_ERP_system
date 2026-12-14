<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ErpDomainEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $eventKey,
        public readonly array $variables,
        public readonly ?int $branchId = null,
        public readonly ?string $actionUrl = null,
        public readonly ?string $requiredPermission = null,
        public readonly string $type = 'info',
        public readonly string $dedupKey = '',
        public readonly ?string $customTitle = null,
        public readonly ?string $customMessage = null,
    ) {
    }
}
