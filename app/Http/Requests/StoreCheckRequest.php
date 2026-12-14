<?php

namespace App\Http\Requests;

use App\Models\Check;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return match ($this->input('type')) {
            Check::TYPE_RECEIVED => $user->can('general_accounts.received_check_create.view'),
            Check::TYPE_ISSUED => $user->can('general_accounts.issued_check_create.view'),
            default => $user->can('general_accounts.received_check_create.view')
                || $user->can('general_accounts.issued_check_create.view'),
        };
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if ($user && ! $user->can('branches.view_all') && $user->branch_id) {
            $this->merge(['branch_id' => $user->branch_id]);
        }
    }

    public function rules(): array
    {
        return [
            'type'              => ['required', Rule::in(Check::TYPES)],
            'check_number'      => ['required', 'string', 'max:50'],
            'bank_name'         => ['nullable', 'string', 'max:150'],
            'bank_account_id'   => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'date'              => ['required', 'date'],
            'due_date'          => ['nullable', 'date'],
            'amount'            => ['required', 'numeric', 'gt:0'],
            'contact_id'        => ['nullable', 'integer', 'exists:contacts,id'],
            'contra_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'cost_center_id'    => ['nullable', 'integer', 'exists:cost_centers,id'],
            'fiscal_year_id'    => ['required', 'integer', 'exists:fiscal_years,id'],
            'branch_id'         => ['required', 'integer', 'exists:branches,id'],
            'notes'             => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'         => 'يرجى تحديد نوع الشيك.',
            'check_number.required' => 'يرجى إدخال رقم الشيك.',
            'date.required'         => 'تاريخ التحرير مطلوب.',
            'amount.required'       => 'قيمة الشيك مطلوبة.',
            'amount.gt'             => 'يجب أن تكون قيمة الشيك أكبر من الصفر.',
        ];
    }
}
