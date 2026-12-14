<?php

namespace App\Services\Zatca\Exceptions;

use RuntimeException;
use Throwable;

class ZatcaApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly bool $isNetworkOrUncertain = false,
        public readonly array $zatcaErrors = [],
        public readonly array $responseBody = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0, $previous);
    }
}
