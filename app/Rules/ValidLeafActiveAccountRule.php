<?php

namespace App\Rules;

use App\Models\Account;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates that an account_id references an active, non-header, leaf GL account.
 */
class ValidLeafActiveAccountRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        $account = Account::find($value);
        if (! $account) {
            $fail('الحساب المحاسبي المحدد غير موجود.');
            return;
        }

        if (! $account->is_active) {
            $fail('لا يمكن الربط بحساب محاسبي معطل. يرجى اختيار حساب نشط.');
            return;
        }

        if ($account->is_header || $account->is_parent || $account->children()->exists()) {
            $fail('لا يمكن الربط بحساب تجميعي أو رئيسي. يرجى اختيار حساب فرعي غير تجميعي.');
        }
    }
}
