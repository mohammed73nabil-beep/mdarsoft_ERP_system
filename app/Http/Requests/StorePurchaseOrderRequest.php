<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.create.view') ?? true;
    }

    public function rules(): array
    {
        return [
            // ── ربط بطلبية الشراء (ADR-33) ──
            'purchase_request_id'  => ['nullable', 'exists:purchase_requests,id'],

            // ── بيانات الرأس ──
            'contact_id'           => [
                'required',
                Rule::exists('contacts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true)
                    ->whereIn('type', ['supplier', 'both']),
            ],
            'branch_id'            => ['required', 'exists:branches,id'],
            'warehouse_id'         => ['required', 'exists:warehouses,id'],
            'date'                 => ['required', 'date'],
            'notes'                => ['nullable', 'string', 'max:1000'],
            'auto_receive'         => ['nullable', 'boolean'],

            // ── حقول ADR-28: شحن ──
            'shipping_amount'      => ['nullable', 'numeric', 'min:0'],
            'shipping_charges'     => ['nullable', 'numeric', 'min:0'],
            'shipping_details'     => ['nullable', 'string', 'max:500'],
            'shipping_address'     => ['nullable', 'string', 'max:500'],

            // ── حقول ADR-28: خصم الفاتورة ──
            'discount_type'        => ['nullable', 'in:fixed,percentage'],
            'discount_rate'        => ['nullable', 'numeric', 'min:0'],

            // ── حقول ADR-28: شروط الدفع ──
            'payment_term_number'  => ['nullable', 'integer', 'min:0'],
            'payment_term_type'    => ['nullable', 'in:days,months'],

            // ── حقول ADR-28: أخرى ──
            'cost_center_id'       => ['nullable', 'exists:cost_centers,id'],
            'invoice_tax_amount'   => ['nullable', 'numeric', 'min:0'],

            // ── وثيقة مرفقة (ملف أو مسار يُحفظ بعد الرفع في الكونترولر) ──
            'document'             => ['nullable', 'string', 'max:500'],
            'document_file'        => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],

            // ── دفعة فورية عند الحفظ ──
            'initial_payment'                    => ['nullable', 'array'],
            'initial_payment.amount'             => ['nullable', 'numeric', 'min:0.01'],
            'initial_payment.date'               => ['nullable', 'date'],
            'initial_payment.payment_method_id'  => ['nullable', 'exists:payment_methods,id'],
            'initial_payment.treasury_id'        => ['nullable', 'exists:treasuries,id'],
            'initial_payment.bank_account_id'    => ['nullable', 'exists:bank_accounts,id'],
            'initial_payment.reference'          => ['nullable', 'string', 'max:200'],
            'initial_payment.notes'              => ['nullable', 'string', 'max:500'],

            // ── أسطر الفاتورة ──
            'lines'                          => ['required', 'array', 'min:1'],
            'lines.*.purchase_request_line_id' => ['nullable', 'exists:purchase_request_lines,id'],
            'lines.*.product_id'             => ['required', 'exists:products,id'],
            'lines.*.variation_id'           => ['nullable', 'exists:product_variations,id'],
            'lines.*.unit_id'                => ['nullable', 'exists:units,id'],
            'lines.*.quantity'               => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost'              => ['required', 'numeric', 'min:0'],
            'lines.*.discount_amount'        => ['nullable', 'numeric', 'min:0'],
            'lines.*.discount_percent'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_id'                 => ['nullable', 'exists:taxes,id'],
            'lines.*.tax_amount'             => ['nullable', 'numeric', 'min:0'],
            'lines.*.total_amount'           => ['nullable', 'numeric', 'min:0'],
            'lines.*.profit_margin'          => ['nullable', 'numeric'],
            'lines.*.selling_price_inc_tax'  => ['nullable', 'numeric', 'min:0'],
            'lines.*.serial_ids'             => ['nullable', 'array'],
            'lines.*.serial_ids.*'           => ['integer', 'exists:product_serials,id'],
            'lines.*.expiry_date'            => ['nullable', 'date'],
            'lines.*.notes'                  => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_id.required'          => 'يجب تحديد المورد.',
            'contact_id.exists'            => 'المورد المحدد غير موجود.',
            'branch_id.required'           => 'يجب تحديد الفرع.',
            'warehouse_id.required'        => 'يجب تحديد المستودع.',
            'date.required'                => 'تاريخ الفاتورة مطلوب.',
            'discount_type.in'             => 'نوع الخصم يجب أن يكون fixed أو percentage.',
            'payment_term_type.in'         => 'نوع مدة الدفع يجب أن يكون days أو months.',
            'lines.required'               => 'يجب إضافة سطر شراء واحد على الأقل.',
            'lines.min'                    => 'يجب إضافة سطر شراء واحد على الأقل.',
            'lines.*.product_id.required'  => 'يجب اختيار المنتج لكل سطر.',
            'lines.*.quantity.required'    => 'الكمية مطلوبة.',
            'lines.*.quantity.gt'          => 'الكمية يجب أن تكون أكبر من الصفر.',
            'lines.*.unit_cost.required'   => 'سعر الشراء للوحدة مطلوب.',
            'lines.*.discount_percent.max' => 'نسبة خصم السطر لا تتجاوز 100%.',
        ];
    }
}
