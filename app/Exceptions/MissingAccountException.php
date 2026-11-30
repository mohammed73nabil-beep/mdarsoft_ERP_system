<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a required chart-of-accounts entry cannot be resolved
 * for an auto-generated journal entry.
 *
 * The message is always in Arabic so it surfaces correctly in the UI.
 */
class MissingAccountException extends RuntimeException
{
}
