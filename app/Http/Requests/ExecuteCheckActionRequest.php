<?php

namespace App\Http\Requests;

use App\Models\CheckTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExecuteCheckActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($this->input('action') === CheckTransaction::ACTION_CANCEL) {
            return $user->can('checks.cancel')
                || $user->can('checks.execute')
                || $user->can('general_accounts.checks_transactions.view');
        }

        return $user->can('checks.execute')
            || $user->can('general_accounts.checks_transactions.view')
            || $user->can('checks.edit_action');
    }

    public function rules(): array
    {
        return [
            'action' => [
                'required',
                Rule::in([
                    CheckTransaction::ACTION_COLLECT,
                    CheckTransaction::ACTION_DEPOSIT,
                    CheckTransaction::ACTION_ENDORSE,
                    CheckTransaction::ACTION_BOUNCE,
                    CheckTransaction::ACTION_CANCEL,
                ]),
            ],
            'date'              => ['required', 'date'],
            'treasury_id'       => ['nullable', 'integer', 'exists:treasuries,id'],
            'bank_account_id'   => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'target_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'contact_id'        => ['nullable', 'integer', 'exists:contacts,id'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ];
    }
}
