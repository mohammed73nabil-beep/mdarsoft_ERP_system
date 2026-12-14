<?php

namespace App\Exceptions;

use RuntimeException;

class UnbalancedJournalException extends RuntimeException
{
    public function __construct(string $message = 'مجموع المدين لا يساوي مجموع الدائن في القيد اليومي.')
    {
        parent::__construct($message);
    }
}
