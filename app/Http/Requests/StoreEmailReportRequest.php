<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEmailReportRequest extends FormRequest
{
    public const REPORT_SCOPES = [
        'all_reports_summary' => ['summary'],
        'sales' => ['summary', 'detailed', 'by_branch'],
        'purchases' => ['summary', 'detailed'],
        'expenses' => ['by_category', 'detailed'],
        'profit_loss' => ['summary'],
        'stock_balances' => ['all_warehouses', 'low_stock'],
        'treasury_bank_movements' => ['all_accounts', 'treasuries_only', 'banks_only'],
        'daily_financial_summary' => ['daily_snapshot'],
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('email_reports.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->recipients)) {
            $this->merge([
                'recipients' => array_values(array_map(
                    fn ($email) => is_string($email) ? strtolower(trim($email)) : $email,
                    $this->recipients
                )),
            ]);
        }

        if ($this->branch_id === '') {
            $this->merge(['branch_id' => null]);
        }
        if ($this->date_from === '') {
            $this->merge(['date_from' => null]);
        }
        if ($this->date_to === '') {
            $this->merge(['date_to' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'report_type' => ['required', 'string', Rule::in(array_keys(self::REPORT_SCOPES))],
            'description' => ['nullable', 'string', 'max:2000'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'data_scope' => ['required', 'string', 'max:60'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'send_time' => ['required', 'date_format:H:i'],
            'day_of_week' => ['nullable', 'required_if:frequency,weekly', Rule::in(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'])],
            'day_of_month' => ['nullable', 'required_if:frequency,monthly', 'integer', 'min:1', 'max:31'],
            'is_active' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['active', 'paused'])],
            'recipients' => ['required', 'array', 'min:1', 'max:20'],
            'recipients.*' => ['required', 'email:rfc', 'distinct', 'max:191'],
            'file_format' => ['required', Rule::in(['pdf', 'excel'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $type = $this->input('report_type');
            $scope = $this->input('data_scope');
            if ($type && isset(self::REPORT_SCOPES[$type]) && ! in_array($scope, self::REPORT_SCOPES[$type], true)) {
                $v->errors()->add('data_scope', 'نطاق البيانات غير متوافق مع نوع التقرير المختار.');
            }

            $hasFrom = $this->filled('date_from');
            $hasTo = $this->filled('date_to');
            if ($hasFrom !== $hasTo) {
                $v->errors()->add('date_to', 'يجب تحديد تاريخ البداية وتاريخ النهاية معاً أو تركهما فارغين.');
            }
        });
    }
}
