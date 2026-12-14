<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('accounts.edit');
    }

    public function rules(): array
    {
        $accountId = $this->route('account') instanceof Account
            ? $this->route('account')->id
            : $this->route('account');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts', 'code')->ignore($accountId)],
            'name' => ['nullable', 'string', 'max:191'],
            'name_ar' => ['nullable', 'string', 'max:191'],
            'name_en' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'sub_account_type' => ['nullable', 'string', 'max:100'],
            'account_detail' => ['nullable', 'string', 'max:100'],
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
            $account = $this->route('account') instanceof Account
                ? $this->route('account')
                : Account::find($this->route('account'));

            if (!$account) {
                return;
            }

            // Prevent changing code of is_system account
            if ($account->is_system && $this->filled('code') && $this->code !== $account->code) {
                $validator->errors()->add('code', 'لا يمكن تعديل كود الحساب النظامي الأساسي.');
            }

            // Prevent self-parenting
            if ($this->filled('parent_id') && (int) $this->parent_id === (int) $account->id) {
                $validator->errors()->add('parent_id', 'لا يمكن أن يكون الحساب أباً لنفسه.');
            }

            // Prevent circular parenting (child cannot become parent of its ancestor)
            if ($this->filled('parent_id') && in_array((int) $this->parent_id, $account->getAllDescendantIds(), true)) {
                $validator->errors()->add('parent_id', 'لا يمكن تعيين حساب فرعي كأب للحساب الحالي لمنع الحلقات الدائرية.');
            }

            // Must have either name or name_ar if name fields are present
            if (($this->has('name') || $this->has('name_ar')) && empty($this->name) && empty($this->name_ar)) {
                $validator->errors()->add('name_ar', 'اسم الحساب مطلوب.');
            }

            $subtreeHasLines = $account->hasSubtreeJournalLines();

            // Prevent moving an account (or parent with descendants) that has journal lines
            $requestedParentId = $this->filled('parent_id') ? (int) $this->parent_id : null;
            $currentParentId = $account->parent_id ? (int) $account->parent_id : null;
            if ($this->has('parent_id') && $requestedParentId !== $currentParentId && $subtreeHasLines) {
                $validator->errors()->add('parent_id', 'لا يمكن نقل حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية إلى أب جديد.');
            }

            // Prevent reclassifying type or nature when account or any descendant has journal lines
            $effectiveType = $this->type;
            if ($requestedParentId) {
                $parentForType = Account::find($requestedParentId);
                if ($parentForType) {
                    $effectiveType = $parentForType->type;
                }
            }
            if ($subtreeHasLines && (($this->filled('type') && $this->type !== $account->type) || ($effectiveType && $effectiveType !== $account->type))) {
                $validator->errors()->add('type', 'لا يمكن تغيير نوع حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية.');
            }
            if ($subtreeHasLines && $this->filled('nature') && $this->nature !== $account->nature) {
                $validator->errors()->add('nature', 'لا يمكن تغيير طبيعة حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية.');
            }

            // Prevent attaching under a parent that already has journal lines or exceeds 5 levels
            if ($this->filled('parent_id')) {
                $parent = Account::find($this->parent_id);
                if ($parent) {
                    if ($parent->level >= 5 || (($parent->level + 1 + $account->getMaxDescendantDepth()) > 5)) {
                        $validator->errors()->add('parent_id', 'الحد الأقصى لمستويات دليل الحسابات هو 5 مستويات.');
                    }
                    if (Schema::hasTable('journal_lines') && $parent->journalLines()->exists()) {
                        $validator->errors()->add('parent_id', 'لا يمكن إضافة حساب فرعي تحت حساب مرتبط بقيود يومية.');
                    }
                }
            }

            // Prevent clearing summary flags when account has children
            $wantsSummary = null;
            if ($this->has('is_header') || $this->has('is_parent')) {
                $wantsSummary = $this->boolean('is_header') || $this->boolean('is_parent');
            }

            if ($wantsSummary === false && $account->children()->exists()) {
                $validator->errors()->add('is_header', 'لا يمكن تحويل حساب يحتوي على حسابات فرعية إلى حساب غير تجميعي.');
            }

            if ($wantsSummary === true && Schema::hasTable('journal_lines') && $account->journalLines()->exists()) {
                $validator->errors()->add('is_header', 'لا يمكن تحويل حساب مرتبط بقيود يومية إلى حساب تجميعي.');
            }
        });
    }
}
