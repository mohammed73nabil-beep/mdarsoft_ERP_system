<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Rules\VariableProductRequiresVariationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.edit') ?? false;
    }

    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : (int) $product;

        return [
            'type' => ['required', Rule::in(['single', 'variable', 'service'])],
            'name' => ['required', 'string', 'max:191'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'barcode' => ['nullable', 'string', 'max:100'],
            'barcode_type' => ['nullable', 'string', 'max:30'],
            'egscode' => ['nullable', 'string', 'max:100'],
            'item_no' => ['nullable', 'string', 'max:100'],
            'supplier_product_code' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'sub_category_id' => ['nullable', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'purchase_unit_id' => ['nullable', 'exists:units,id'],
            'warranty_id' => ['nullable', 'exists:warranties,id'],
            'tracking_type' => ['required', Rule::in(['none', 'serial'])],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'min_selling_price' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'tax_id' => ['nullable', 'exists:taxes,id'],
            'tax_type' => ['nullable', Rule::in(['exclusive', 'inclusive'])],
            'income_account_id' => ['nullable', 'exists:accounts,id'],
            'cogs_account_id' => ['nullable', 'exists:accounts,id'],
            'inventory_account_id' => ['nullable', 'exists:accounts,id'],
            'description' => ['nullable', 'string'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'preparation_time_in_minutes' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable'],
            'brochure' => ['nullable', 'file', 'max:10240'],
            'is_active' => ['nullable', 'boolean'],

            // Rack locations
            'rack_locations' => ['nullable', 'array'],
            'rack_locations.*.warehouse_id' => ['required_with:rack_locations', 'exists:warehouses,id'],
            'rack_locations.*.rack_location' => ['nullable', 'string', 'max:191'],

            'variations' => [
                'nullable',
                'array',
                new VariableProductRequiresVariationRule($this->input('type', 'single')),
            ],
            'variations.*.id' => ['nullable', 'integer'],
            'variations.*.name' => ['required_with:variations', 'string', 'max:191'],
            'variations.*.sku' => ['required_with:variations', 'string', 'max:100', 'distinct'],
            'variations.*.barcode' => ['nullable', 'string', 'max:100'],
            'variations.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'variations.*.selling_price' => ['nullable', 'numeric', 'min:0'],

            'price_group_prices' => ['nullable', 'array'],
            'price_group_prices.*.selling_price_group_id' => ['required_with:price_group_prices', 'exists:selling_price_groups,id'],
            'price_group_prices.*.price' => ['required_with:price_group_prices', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Product|int|string $product */
            $product = $this->route('product');
            if (!($product instanceof Product) && $product) {
                $product = Product::find($product);
            }
            if ($product instanceof Product) {
                // Prevent changing tracking_type if stock movements or serials exist
                if ($this->has('tracking_type') && $this->input('tracking_type') !== $product->tracking_type) {
                    if ($product->stockMovements()->exists() || $product->serials()->exists()) {
                        $validator->errors()->add('tracking_type', 'لا يمكن تغيير نوع التتبع بعد وجود حركات مخزون أو أجهزة مسجلة لهذا المنتج.');
                    }
                }
            }

            if ($this->input('type') === 'service' && $this->input('tracking_type') !== 'none') {
                $validator->errors()->add('tracking_type', 'خدمات لا يمكن تتبعها بالسيريال.');
            }

            if ($this->filled('min_selling_price') && $this->filled('selling_price')) {
                if ((float) $this->input('min_selling_price') > (float) $this->input('selling_price')) {
                    $validator->errors()->add('min_selling_price', 'الحد الأدنى لسعر البيع لا يمكن أن يتجاوز سعر البيع.');
                }
            }

            // التحقق من عدم تكرار SKU التباين مع تباينات أخرى في قاعدة البيانات
            if ($this->input('type') === 'variable' && is_array($this->input('variations'))) {
                foreach ($this->input('variations') as $idx => $v) {
                    $vSku = trim((string) ($v['sku'] ?? ''));
                    if ($vSku === '') {
                        continue;
                    }
                    $q = \App\Models\ProductVariation::where('sku', $vSku);
                    if (!empty($v['id'])) {
                        $q->where('id', '!=', (int) $v['id']);
                    }
                    if ($q->exists()) {
                        $validator->errors()->add("variations.{$idx}.sku", "رمز SKU التباين ({$vSku}) مستخدم مسبقاً.");
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم المنتج مطلوب.',
            'sku.required' => 'رمز SKU مطلوب.',
            'sku.unique' => 'رمز SKU مسجل مسبقاً لمستخدم آخر أو منتج آخر.',
            'unit_id.required' => 'يرجى اختيار الوحدة الأساسية للمنتج.',
            'cost_price.required' => 'سعر التكلفة (الشراء) مطلوب.',
            'selling_price.required' => 'سعر البيع مطلوب.',
        ];
    }
}
