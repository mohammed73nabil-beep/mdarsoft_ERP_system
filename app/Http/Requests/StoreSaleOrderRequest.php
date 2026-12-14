<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('sales.create.view');
    }

    public function rules(): array
    {
        return [
            'contact_id'          => [
                'nullable',
                Rule::exists('contacts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true)
                    ->whereIn('type', ['customer', 'both']),
            ],
            'branch_id'           => ['required', 'exists:branches,id'],
            'warehouse_id'        => ['required', 'exists:warehouses,id'],
            'date'                => ['required', 'date'],
            'pos_session_id'      => ['nullable', 'exists:pos_sessions,id'],
            'representative_id'   => ['nullable', 'exists:representatives,id'],
            'shipping_company_id' => ['nullable', 'exists:shipping_companies,id'],
            'discount_id'         => ['nullable', 'exists:discounts,id'],
            'discount_type'       => ['nullable', 'in:percentage,fixed,from_table'],
            'discount_value'      => ['nullable', 'numeric', 'min:0'],
            'shipping_amount'     => ['nullable', 'numeric', 'min:0'],
            'shipping_address'    => ['nullable', 'string', 'max:1000'],
            'notes'               => ['nullable', 'string', 'max:1000'],
            'staff_notes'         => ['nullable', 'string', 'max:2000'],
            'cost_center_id'      => ['nullable', 'exists:cost_centers,id'],
            'selling_price_group_id' => ['nullable', 'exists:selling_price_groups,id'],
            'payment_term_number' => ['nullable', 'integer', 'min:0'],
            'payment_term_type'   => ['nullable', 'in:days,months'],
            'document'            => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'source_draft_id'     => ['nullable', 'exists:sale_drafts,id'],
            'source_quotation_id' => ['nullable', 'exists:quotations,id'],
            'save_as'             => ['nullable', 'in:invoice,draft,quotation'],
            'payments'            => ['nullable', 'array'],
            'payments.*.amount'   => ['required_with:payments', 'numeric', 'gt:0'],
            'payments.*.payment_method_id' => ['required_with:payments', 'exists:payment_methods,id'],
            'payments.*.treasury_id'       => ['nullable', 'exists:treasuries,id'],
            'payments.*.bank_account_id'   => ['nullable', 'exists:bank_accounts,id'],
            'payments.*.date'              => ['nullable', 'date'],
            'payments.*.reference'         => ['nullable', 'string', 'max:100'],
            'payments.*.notes'             => ['nullable', 'string', 'max:500'],
            'payments.*.note'              => ['nullable', 'string', 'max:500'],
            'lines'               => ['required', 'array', 'min:1'],
            'lines.*.product_id'        => ['required', 'exists:products,id'],
            'lines.*.variation_id'      => ['nullable', 'exists:product_variations,id'],
            'lines.*.unit_id'           => ['nullable', 'exists:units,id'],
            'lines.*.quantity'          => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price'        => ['required', 'numeric', 'min:0'],
            'lines.*.discount_type'     => ['nullable', 'in:percentage,fixed,from_table'],
            'lines.*.discount_value'    => ['nullable', 'numeric', 'min:0'],
            'lines.*.discount_amount'   => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_id'            => ['nullable', 'exists:taxes,id'],
            'lines.*.tax_amount'        => ['nullable', 'numeric', 'min:0'],
            'lines.*.total_amount'      => ['nullable', 'numeric', 'min:0'],
            'lines.*.serial_ids'        => ['nullable', 'array'],
            'lines.*.serial_ids.*'      => ['integer', 'exists:product_serials,id'],
            'lines.*.notes'             => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required'          => 'يجب تحديد الفرع.',
            'warehouse_id.required'       => 'يجب تحديد المستودع.',
            'date.required'               => 'تاريخ الفاتورة مطلوب.',
            'lines.required'              => 'يجب إضافة سطر بيع واحد على الأقل.',
            'lines.min'                   => 'يجب إضافة سطر بيع واحد على الأقل.',
            'lines.*.product_id.required' => 'يجب اختيار المنتج لكل سطر.',
            'lines.*.quantity.required'   => 'الكمية مطلوبة.',
            'lines.*.quantity.gt'         => 'الكمية يجب أن تكون أكبر من الصفر.',
            'lines.*.unit_price.required' => 'سعر البيع للوحدة مطلوب.',
        ];
    }
}
