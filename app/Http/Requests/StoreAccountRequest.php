<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('accounts.view') || $this->user()?->can('accounting.view'));
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')],
            'name' => ['nullable', 'string', 'max:191'],
            'name_ar' => ['nullable', 'string', 'max:191'],
            'name_en' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'nature' => ['nullable', Rule::in(['debit', 'credit'])],
            'parent_id' => ['nullable', 'exists:accounts,id'],
            'is_header' => ['nullable', 'boolean'],
            'is_parent' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Must have either name or name_ar
            if (empty($this->name) && empty($this->name_ar)) {
                $validator->errors()->add('name', 'اسم الحساب مطلوب.');
            }

            // Prevent adding a child under an account that already has journal lines or exceeds 5 levels
            if ($this->filled('parent_id')) {
                $parent = Account::find($this->parent_id);
                if ($parent) {
                    if ($parent->level >= 5) {
                        $validator->errors()->add('parent_id', 'الحد الأقصى لمستويات دليل الحسابات هو 5 مستويات.');
                    }
                    if (Schema::hasTable('journal_lines') && $parent->journalLines()->exists()) {
                        $validator->errors()->add('parent_id', 'لا يمكن إضافة حساب فرعي تحت حساب مرتبط بقيود يومية.');
                    }
                }
            }
        });
    }
}
