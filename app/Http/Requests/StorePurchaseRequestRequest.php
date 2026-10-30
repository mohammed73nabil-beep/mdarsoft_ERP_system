<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.order_request.view') ?? true;
    }

    public function rules(): array
    {
        return [
            'request_number'      => ['nullable', 'string', 'max:50', 'unique:purchase_requests,request_number'],
            'date'                => ['required', 'date'],
            'delivery_date'       => ['nullable', 'date'],
            'supplier_id'         => ['required', 'exists:contacts,id'],
            'branch_id'           => ['required', 'exists:branches,id'],
            'warehouse_id'        => ['required', 'exists:warehouses,id'],
            'fiscal_year_id'      => ['nullable', 'exists:fiscal_years,id'],
            'payment_term_number' => ['nullable', 'integer', 'min:0'],
            'payment_term_type'   => ['nullable', 'in:days,months'],
            'shipping_details'    => ['nullable', 'string', 'max:1000'],
            'shipping_address'    => ['nullable', 'string', 'max:1000'],
            'shipping_charges'    => ['nullable', 'numeric', 'min:0'],
            'shipping_status'     => ['nullable', 'string', 'max:50'],
            'delivered_to'        => ['nullable', 'string', 'max:191'],
            'notes'               => ['nullable', 'string', 'max:1000'],
            'cost_center_id'      => ['nullable', 'exists:cost_centers,id'],
            'document'            => ['nullable', 'string', 'max:500'],
            'shipping_documents'  => ['nullable', 'string', 'max:500'],
            'document_file'       => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'shipping_doc_file'   => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            'lines'                    => ['required', 'array', 'min:1'],
            'lines.*.product_id'       => ['required', 'exists:products,id'],
            'lines.*.variation_id'     => ['nullable', 'exists:product_variations,id'],
            'lines.*.quantity'         => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost'        => ['required', 'numeric', 'min:0'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_id'           => ['nullable', 'exists:taxes,id'],
            'lines.*.tax_amount'       => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required'               => 'تاريخ الطلبية مطلوب.',
            'supplier_id.required'        => 'يجب اختيار المورد.',
            'supplier_id.exists'          => 'المورد المحدد غير صالح.',
            'branch_id.required'          => 'يجب اختيار الفرع.',
            'warehouse_id.required'       => 'يجب اختيار المستودع.',
            'lines.required'              => 'يجب إضافة سطر طلبية واحد على الأقل.',
            'lines.min'                   => 'يجب إضافة سطر طلبية واحد على الأقل.',
            'lines.*.product_id.required' => 'يجب اختيار المنتج لكل سطر.',
            'lines.*.quantity.gt'         => 'الكمية يجب أن تكون أكبر من صفر.',
            'lines.*.unit_cost.min'       => 'سعر الوحدة لا يمكن أن يكون سالباً.',
        ];
    }
}

