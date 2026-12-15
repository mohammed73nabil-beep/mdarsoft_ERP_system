<?php

namespace App\Http\Requests;

use App\Models\ProductSerial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOpeningStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.add_opening_stock.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'warehouse_id'   => ['required', 'exists:warehouses,id'],
            'date'           => ['required', 'date'],
            'reference_no'   => ['nullable', 'string', 'max:100'],
            'purchase_order' => ['nullable', 'string', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:1000'],
            'lines'          => ['required', 'array', 'min:1'],
            'lines.*.product_id'   => ['required', 'exists:products,id'],
            'lines.*.variation_id' => ['nullable', 'exists:product_variations,id'],
            'lines.*.quantity'     => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost'    => ['required', 'numeric', 'min:0'],
            'lines.*.serials'      => ['nullable', 'array'],
            'lines.*.serials.*.serial_number' => ['nullable', 'string', 'max:100'],
            'lines.*.serials.*.imei1'         => ['nullable', 'string', 'max:20'],
            'lines.*.serials.*.imei2'         => ['nullable', 'string', 'max:20'],
            'lines.*.serials.*.cost_price'    => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'يرجى اختيار المستودع.',
            'date.required'         => 'يرجى تحديد التاريخ.',
            'lines.required'        => 'يجب إضافة صنف واحد على الأقل في السند.',
            'lines.min'             => 'يجب إضافة صنف واحد على الأقل في السند.',
            'lines.*.quantity.gt'   => 'يجب أن تكون الكمية أكبر من الصفر.',
            'lines.*.unit_cost.min' => 'يجب ألا تكون التكلفة سالبة.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $lines = $this->input('lines', []);
            if (! is_array($lines)) {
                return;
            }

            $seenSerials = [];
            $seenImeis = [];

            foreach ($lines as $lineIdx => $line) {
                $lineNum = $lineIdx + 1;
                $serials = $line['serials'] ?? [];
                if (! is_array($serials)) {
                    continue;
                }

                foreach ($serials as $sIdx => $serialItem) {
                    $sn = trim((string) ($serialItem['serial_number'] ?? ''));
                    $imei1 = trim((string) ($serialItem['imei1'] ?? ''));

                    if ($sn !== '') {
                        $snKey = mb_strtolower($sn);
                        if (isset($seenSerials[$snKey])) {
                            $v->errors()->add(
                                "lines.{$lineIdx}.serials.{$sIdx}.serial_number",
                                "رقم السيريال ({$sn}) مكرر في السطر {$lineNum} والسطر {$seenSerials[$snKey]}."
                            );
                        } else {
                            $seenSerials[$snKey] = $lineNum;
                        }

                        if (ProductSerial::where('serial_number', $sn)->where('status', 'in_stock')->exists()) {
                            $v->errors()->add(
                                "lines.{$lineIdx}.serials.{$sIdx}.serial_number",
                                "رقم السيريال ({$sn}) في السطر {$lineNum} مسجّل مسبقاً بحالة متاح بالمخزون."
                            );
                        }
                    }

                    if ($imei1 !== '') {
                        $imeiKey = mb_strtolower($imei1);
                        if (isset($seenImeis[$imeiKey])) {
                            $v->errors()->add(
                                "lines.{$lineIdx}.serials.{$sIdx}.imei1",
                                "رقم IMEI 1 ({$imei1}) مكرر في السطر {$lineNum} والسطر {$seenImeis[$imeiKey]}."
                            );
                        } else {
                            $seenImeis[$imeiKey] = $lineNum;
                        }

                        if (ProductSerial::where('imei1', $imei1)->exists()) {
                            $v->errors()->add(
                                "lines.{$lineIdx}.serials.{$sIdx}.imei1",
                                "رقم IMEI 1 ({$imei1}) في السطر {$lineNum} مسجّل مسبقاً في النظام."
                            );
                        }
                    }
                }
            }
        });
    }
}
