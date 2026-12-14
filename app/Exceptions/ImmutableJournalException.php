<?php

namespace App\Exceptions;

use RuntimeException;

class ImmutableJournalException extends RuntimeException
{
    public function __construct(string $message = 'لا يمكن تعديل أو حذف قيد مرحَّل أو سطوره — التصحيح بقيد عكسي.')
    {
        parent::__construct($message);
    }
}
