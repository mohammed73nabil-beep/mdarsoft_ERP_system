<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('customer_group_id') && ! $this->filled('contact_group_id')) {
            $this->merge(['contact_group_id' => $this->input('customer_group_id')]);
        }
    }

    public function authorize(): bool
    {
        $type = $this->input('type');
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('مدير النظام') || $user->hasRole('admin')) {
            return true;
        }

        if ($type === 'supplier') {
            return $user->can('contacts.suppliers.view') || $user->can('contacts.create');
        }

        if ($type === 'customer') {
            return $user->can('contacts.customers.view') || $user->can('contacts.create');
        }

        return $user->can('contacts.view') || $user->can('contacts.create');
    }

    public function rules(): array
    {
        return [
            'type'                   => ['required', 'in:customer,supplier,both'],
            'name'                   => ['required', 'string', 'max:191'],
            'code'                   => ['nullable', 'string', 'max:50', 'unique:contacts,code'],
            'phone'                  => ['nullable', 'string', 'max:30'],
            'phone_alt'              => ['nullable', 'string', 'max:30'],
            'email'                  => ['nullable', 'email', 'max:191'],
            'address'                => ['nullable', 'string'],
            'tax_number'             => ['nullable', 'string', 'max:50'],
            'contact_group_id'       => ['nullable', 'exists:contact_groups,id'],
            'representative_id'      => ['nullable', 'exists:representatives,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'credit_limit'           => ['nullable', 'numeric', 'min:0'],
            'opening_balance'        => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type'   => ['nullable', 'in:debit,credit'],
            'is_active'              => ['nullable', 'boolean'],
            'notes'                  => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم جهة التعامل مطلوب.',
            'type.required' => 'نوع جهة التعامل مطلوب.',
            'code.unique'   => 'كود جهة التعامل مستخدم بالفعل.',
            'email.email'   => 'صيغة البريد الإلكتروني غير صحيحة.',
        ];
    }
}
