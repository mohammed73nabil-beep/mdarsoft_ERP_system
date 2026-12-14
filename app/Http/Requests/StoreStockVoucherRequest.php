<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        $type = $this->input('type');
        if ($type === 'delivery_voucher') {
            return $user->can('inventory.delivery_voucher.view');
        }

        return $user->can('inventory.receiving_voucher.view');
    }

    public function rules(): array
    {
        return [
            'type'         => ['required', 'in:receiving_voucher,delivery_voucher'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'contact_id'   => ['nullable', 'exists:contacts,id'],
            'cost_center_id' => ['nullable', 'exists:cost_centers,id'],
            'external_reference' => ['nullable', 'string', 'max:100'],
            'attachment'   => ['nullable', 'file', 'max:10240'],
            'date'         => ['required', 'date'],
            'notes'        => ['nullable', 'string', 'max:1000'],
            'shipping_status'     => ['nullable', 'string', 'max:50'],
            'shipping_company'    => ['nullable', 'string', 'max:100'],
            'payment_method'      => ['nullable', 'string', 'max:50'],
            'payment_status'      => ['nullable', 'string', 'max:50'],
            'total_before_tax'    => ['nullable', 'numeric'],
            'tax_amount'          => ['nullable', 'numeric'],
            'discount_amount'     => ['nullable', 'numeric'],
            'final_total'         => ['nullable', 'numeric'],
            'paid_amount'         => ['nullable', 'numeric'],
            'due_amount'          => ['nullable', 'numeric'],
            'return_due_amount'   => ['nullable', 'numeric'],
            'lines'        => ['required', 'array', 'min:1'],
            'lines.*.product_id'        => ['required', 'exists:products,id'],
            'lines.*.variation_id'      => ['nullable', 'exists:product_variations,id'],
            'lines.*.adjusted_quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost'         => ['nullable', 'numeric', 'min:0'],
            'lines.*.item_no'           => ['nullable', 'string', 'max:50'],
            'lines.*.supplier_code'     => ['nullable', 'string', 'max:50'],
            'lines.*.custom_field_4'    => ['nullable', 'string', 'max:255'],
            'lines.*.serial_id'         => ['nullable', 'exists:product_serials,id'],
            'lines.*.serials'           => ['nullable', 'array'],
            'lines.*.serials.*.serial_number' => ['nullable', 'string', 'max:100'],
            'lines.*.serials.*.imei1'         => ['nullable', 'string', 'max:20'],
            'lines.*.serials.*.imei2'         => ['nullable', 'string', 'max:20'],
            'lines.*.serials.*.cost_price'    => ['nullable', 'numeric', 'min:0'],
            'lines.*.notes'             => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * After-validation: enforce contact type constraint.
     * - delivery_voucher  → contact must be customer or both
     * - receiving_voucher → contact must be supplier or both
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $contactId = $this->input('contact_id');
            $type      = $this->input('type');

            if (!$contactId || !$type) {
                return;
            }

            $contact = \App\Models\Contact::find($contactId);
            if (!$contact) {
                return; // already caught by exists rule
            }

            if ($type === 'delivery_voucher' && !in_array($contact->type, ['customer', 'both'])) {
                $v->errors()->add('contact_id', 'إذن الصرف يقبل جهات من نوع عميل (customer) أو كلاهما (both) فقط.');
            }

            if ($type === 'receiving_voucher' && !in_array($contact->type, ['supplier', 'both'])) {
                $v->errors()->add('contact_id', 'إذن الإضافة يقبل جهات من نوع مورّد (supplier) أو كلاهما (both) فقط.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'يرجى اختيار المستودع.',
            'date.required'         => 'يرجى تحديد التاريخ.',
            'lines.required'        => 'يجب إضافة بند واحد على الأقل في السند.',
            'lines.min'             => 'يجب إضافة بند واحد على الأقل في السند.',
            'lines.*.adjusted_quantity.gt' => 'يجب أن تكون الكمية أكبر من الصفر.',
        ];
    }
}
