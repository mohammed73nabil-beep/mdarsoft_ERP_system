<?php

namespace App\Exceptions;

use RuntimeException;

class HeaderAccountPostingException extends RuntimeException
{
    public function __construct(string $message = 'لا يمكن الترحيل على حساب رئيسي (header) — يُرحَّل فقط على الحسابات الفرعية.')
    {
        parent::__construct($message);
    }
}
