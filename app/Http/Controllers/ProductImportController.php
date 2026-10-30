<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOpeningStockRequest;
use App\Models\Brand;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Models\SellingPriceGroup;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductImportController extends Controller
{
    // ──────────────────────────────────────────────────────────────────────────
    // 1. شاشة استيراد المنتجات
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Show the product import page.
     */
    public function importIndex(Request $request): InertiaResponse
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك باستيراد المنتجات.');

        $categories   = ProductCategory::where('is_active', true)->orderBy('name')->get(['id', 'name', 'parent_id']);
        $brands       = Brand::orderBy('name')->get(['id', 'name']);
        $units        = Unit::orderBy('name')->get(['id', 'name', 'symbol']);
        $taxes        = Tax::orderBy('name')->get(['id', 'name', 'rate']);
        $priceGroups  = SellingPriceGroup::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Products/Import', [
            'categories'  => $categories,
            'brands'      => $brands,
            'units'       => $units,
            'taxes'       => $taxes,
            'priceGroups' => $priceGroups,
        ]);
    }

    /**
     * Download the products import template as CSV.
     */
    public function downloadProductTemplate(Request $request)
    {
        abort_unless($request->user()?->can('products.create'), 403);

        $headers = [
            'اسم المنتج (name)*',
            'SKU (sku)',
            'الباركود (barcode)',
            'نوع المنتج (type: single|variable|service)',
            'نوع تتبع المخزون (tracking_type: none|serial|batch)',
            'الصنف (category_name)',
            'الصنف الفرعي (sub_category_name)',
            'العلامة التجارية (brand_name)',
            'تنبيه الكمية (reorder_level)',
            'اسم الضريبة (tax_name)',
            'نوع الضريبة (tax_type: inclusive|exclusive)',
            'اسم الوحدة (unit_name)',
            'سعر الشراء (cost_price)',
            'سعر البيع (selling_price)',
            'أدنى سعر بيع (min_selling_price)',
            'هامش الربح % (profit_margin)',
            'الوزن (weight)',
            'egscode',
            'item_no',
            'كود المورد (supplier_product_code)',
            'وقت التحضير بالدقائق (preparation_time_in_minutes)',
            'الوصف (description)',
            'نوع الباركود (barcode_type: C128|EAN-13|UPC-A|EAN-8|ITF-14)',
            // اسعار المجموعات (يتكرر لكل مجموعة)
            'سعر المجموعة 1 (price_group_1_price)',
            'سعر المجموعة 2 (price_group_2_price)',
            'سعر المجموعة 3 (price_group_3_price)',
            // للتباينات
            'اسم التباين 1 (variation_1_name)',
            'SKU التباين 1 (variation_1_sku)',
            'سعر شراء التباين 1 (variation_1_cost)',
            'سعر بيع التباين 1 (variation_1_selling)',
            'باركود التباين 1 (variation_1_barcode)',
            'اسم التباين 2 (variation_2_name)',
            'SKU التباين 2 (variation_2_sku)',
            'سعر شراء التباين 2 (variation_2_cost)',
            'سعر بيع التباين 2 (variation_2_selling)',
            'باركود التباين 2 (variation_2_barcode)',
            // حقول السيريال
            'أرقام السيريال (serials - مفصولة بفاصلة)',
            // ملاحظات
            'ملاحظات (notes)',
            // secondary barcode
            'الباركود الثانوي (secondary_barcode)',
            // حقل مخصص 1
            'حقل مخصص 1 (custom_field_1)',
            'حقل مخصص 2 (custom_field_2)',
            'حقل مخصص 3 (custom_field_3)',
        ];

        $sampleRow = [
            'منتج تجريبي',     // name
            'PRD-001',          // sku
            '6290000000001',    // barcode
            'single',           // type
            'none',             // tracking_type
            'إلكترونيات',       // category
            '',                 // sub_category
            'سامسونج',          // brand
            '5',                // reorder_level
            'ضريبة القيمة المضافة 15%', // tax_name
            'exclusive',        // tax_type
            'قطعة',             // unit_name
            '100',              // cost_price
            '150',              // selling_price
            '120',              // min_selling_price
            '50',               // profit_margin
            '0.5',              // weight
            '',                 // egscode
            '',                 // item_no
            '',                 // supplier_product_code
            '',                 // preparation_time_in_minutes
            'منتج تجريبي للاستيراد', // description
            'C128',             // barcode_type
            '',                 // price_group_1
            '',                 // price_group_2
            '',                 // price_group_3
            '',                 // variation_1_name
            '',                 // variation_1_sku
            '',                 // variation_1_cost
            '',                 // variation_1_selling
            '',                 // variation_1_barcode
            '',                 // variation_2_name
            '',                 // variation_2_sku
            '',                 // variation_2_cost
            '',                 // variation_2_selling
            '',                 // variation_2_barcode
            '',                 // serials
            '',                 // notes
            '',                 // secondary_barcode
            '',                 // custom_field_1
            '',                 // custom_field_2
            '',                 // custom_field_3
        ];

        // Build CSV with UTF-8 BOM
        $bom = "\xEF\xBB\xBF";
        $csvRows = [];
        $csvRows[] = implode(',', array_map(fn($h) => '"' . str_replace('"', '""', $h) . '"', $headers));
        $csvRows[] = implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', $sampleRow));
        $csvContent = $bom . implode("\r\n", $csvRows);

        return Response::make($csvContent, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products_import_template.csv"',
        ]);
    }

    /**
     * Process the uploaded products CSV/Excel and import products.
     */
    public function importProducts(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك باستيراد المنتجات.');

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:10240'],
        ], [
            'import_file.required' => 'يرجى اختيار ملف للاستيراد.',
            'import_file.mimes'    => 'صيغة الملف غير مدعومة. يُرجى استخدام CSV أو Excel.',
            'import_file.max'      => 'حجم الملف لا يجوز أن يتجاوز 10 ميجابايت.',
        ]);

        $file = $request->file('import_file');
        $extension = strtolower($file->getClientOriginalExtension());

        // Read CSV rows
        $rows = [];
        if (in_array($extension, ['csv', 'txt'])) {
            $handle = fopen($file->getRealPath(), 'r');
            // Detect and strip BOM
            $firstLine = fgets($handle);
            $firstLine = ltrim($firstLine, "\xEF\xBB\xBF");
            rewind($handle);

            $headerRow = null;
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($headerRow === null) {
                    $headerRow = $row;
                    // strip BOM from first header cell
                    $headerRow[0] = ltrim($headerRow[0], "\xEF\xBB\xBF");
                    continue;
                }
                $rows[] = $row;
            }
            fclose($handle);
        } else {
            return redirect()->back()->withErrors(['import_file' => 'يرجى استخدام ملف CSV لحظياً. دعم Excel قيد الإضافة.']);
        }

        if (empty($rows)) {
            return redirect()->back()->withErrors(['import_file' => 'الملف لا يحتوي على بيانات.']);
        }

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $idx => $row) {
                $rowNum = $idx + 2; // header is row 1

                $name = trim($row[0] ?? '');
                if (empty($name)) {
                    $skipped++;
                    continue;
                }

                $sku = trim($row[1] ?? '') ?: 'PRD-' . strtoupper(Str::random(6));

                // Resolve relations by name
                $categoryId   = null;
                $subCatId     = null;
                $brandId      = null;
                $taxId        = null;
                $unitId       = null;

                if (!empty($row[5])) {
                    $cat = ProductCategory::where('name', trim($row[5]))->whereNull('parent_id')->first();
                    $categoryId = $cat?->id;
                }
                if (!empty($row[6]) && $categoryId) {
                    $subCat = ProductCategory::where('name', trim($row[6]))->where('parent_id', $categoryId)->first();
                    $subCatId = $subCat?->id;
                }
                if (!empty($row[7])) {
                    $brand   = Brand::firstOrCreate(['name' => trim($row[7])]);
                    $brandId = $brand->id;
                }
                if (!empty($row[9])) {
                    $tax   = Tax::where('name', trim($row[9]))->first();
                    $taxId = $tax?->id;
                }
                if (!empty($row[11])) {
                    $unit   = Unit::where('name', trim($row[11]))->orWhere('symbol', trim($row[11]))->first();
                    $unitId = $unit?->id;
                }
                $unitId = $unitId ?? Unit::first()?->id;

                $productType    = in_array(trim($row[3] ?? ''), ['single', 'variable', 'service']) ? trim($row[3]) : 'single';
                $trackingType   = in_array(trim($row[4] ?? ''), ['none', 'serial', 'batch']) ? trim($row[4]) : 'none';
                $taxType        = in_array(trim($row[10] ?? ''), ['inclusive', 'exclusive']) ? trim($row[10]) : 'exclusive';
                $barcodeType    = in_array(trim($row[22] ?? ''), ['C128', 'EAN-13', 'UPC-A', 'EAN-8', 'ITF-14']) ? trim($row[22]) : 'C128';

                $costPrice      = is_numeric($row[12] ?? '') ? (float) $row[12] : 0;
                $sellingPrice   = is_numeric($row[13] ?? '') ? (float) $row[13] : 0;
                $minSelling     = is_numeric($row[14] ?? '') ? (float) $row[14] : $sellingPrice;
                $reorderLevel   = is_numeric($row[8] ?? '')  ? (float) $row[8]  : 0;
                $weight         = is_numeric($row[16] ?? '') ? (float) $row[16] : null;
                $prepTime       = is_numeric($row[20] ?? '') ? (int)   $row[20] : null;

                // Check for duplicate SKU
                if (Product::where('sku', $sku)->exists()) {
                    $errors[] = "الصف {$rowNum}: SKU \"{$sku}\" مكرر – تم التخطي.";
                    $skipped++;
                    continue;
                }

                $product = Product::create([
                    'name'                        => $name,
                    'sku'                         => $sku,
                    'barcode'                     => trim($row[2] ?? '') ?: null,
                    'type'                        => $productType,
                    'tracking_type'               => $trackingType,
                    'category_id'                 => $categoryId,
                    'sub_category_id'             => $subCatId,
                    'brand_id'                    => $brandId,
                    'unit_id'                     => $unitId,
                    'tax_id'                      => $taxId,
                    'tax_type'                    => $taxType,
                    'barcode_type'                => $barcodeType,
                    'egscode'                     => trim($row[17] ?? '') ?: null,
                    'item_no'                     => trim($row[18] ?? '') ?: null,
                    'supplier_product_code'       => trim($row[19] ?? '') ?: null,
                    'reorder_level'               => $reorderLevel,
                    'cost_price'                  => $costPrice,
                    'selling_price'               => $sellingPrice,
                    'min_selling_price'           => $minSelling,
                    'weight'                      => $weight,
                    'preparation_time_in_minutes' => $prepTime,
                    'description'                 => trim($row[21] ?? '') ?: null,
                    'is_active'                   => true,
                ]);

                // Price groups (cols 23, 24, 25)
                $activeGroups = SellingPriceGroup::where('is_active', true)->orderBy('id')->take(3)->get();
                foreach ($activeGroups as $gIdx => $group) {
                    $pgPrice = trim($row[23 + $gIdx] ?? '');
                    if (is_numeric($pgPrice) && (float) $pgPrice > 0) {
                        \App\Models\ProductPriceGroupPrice::updateOrCreate(
                            ['product_id' => $product->id, 'selling_price_group_id' => $group->id, 'variation_id' => null],
                            ['price' => (float) $pgPrice]
                        );
                    }
                }

                // Create variations for variable products
                if ($productType === 'variable') {
                    for ($vi = 1; $vi <= 2; $vi++) {
                        $baseIdx    = 26 + (($vi - 1) * 5); // variation_1 starts at col 26 (0-indexed)
                        $varName    = trim($row[$baseIdx] ?? '');
                        if (empty($varName)) continue;

                        ProductVariation::create([
                            'product_id'   => $product->id,
                            'name'         => $varName,
                            'sku'          => trim($row[$baseIdx + 1] ?? '') ?: ($sku . '-V' . $vi),
                            'cost_price'   => is_numeric($row[$baseIdx + 2] ?? '') ? (float) $row[$baseIdx + 2] : $costPrice,
                            'selling_price'=> is_numeric($row[$baseIdx + 3] ?? '') ? (float) $row[$baseIdx + 3] : $sellingPrice,
                            'barcode'      => trim($row[$baseIdx + 4] ?? '') ?: null,
                        ]);
                    }
                }

                $imported++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['import_file' => 'حدث خطأ أثناء الاستيراد: ' . $e->getMessage()]);
        }

        $message = "تم استيراد {$imported} منتج بنجاح.";
        if ($skipped > 0) {
            $message .= " تم تخطي {$skipped} صف.";
        }

        return redirect()->route('products.index')->with('success', $message)
            ->with('importErrors', $errors);
    }

    /**
     * Download the serial import template CSV.
     */
    public function downloadSerialTemplate(Request $request)
    {
        abort_unless($request->user()?->can('products.create'), 403);

        $headers = ['SKU المنتج (product_sku)*', 'رقم السيريال (serial_number)*', 'IMEI 1', 'IMEI 2', 'سعر الشراء (cost_price)'];
        $sample  = ['PRD-001', 'SN123456789', '', '', '100'];

        $bom = "\xEF\xBB\xBF";
        $csvRows = [];
        $csvRows[] = implode(',', array_map(fn($h) => '"' . $h . '"', $headers));
        $csvRows[] = implode(',', array_map(fn($v) => '"' . $v . '"', $sample));

        return Response::make($bom . implode("\r\n", $csvRows), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="serials_import_template.csv"',
        ]);
    }

    /**
     * Process serial number import CSV.
     */
    public function importSerials(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك باستيراد أرقام السيريال.');

        $request->validate([
            'serial_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], ['serial_file.required' => 'يرجى اختيار ملف أرقام السيريال.']);

        $file     = $request->file('serial_file');
        $handle   = fopen($file->getRealPath(), 'r');
        $skipped  = 0;
        $imported = 0;
        $errors   = [];
        $isHeader = true;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($isHeader) { $isHeader = false; continue; }

                $sku    = ltrim(trim($row[0] ?? ''), "\xEF\xBB\xBF");
                $serial = trim($row[1] ?? '');

                if (empty($sku) || empty($serial)) { $skipped++; continue; }

                $product = Product::where('sku', $sku)->first();
                if (!$product) {
                    $errors[] = "SKU \"{$sku}\" غير موجود – تم التخطي.";
                    $skipped++;
                    continue;
                }

                $warehouseId = $this->getAllowedWarehouseIds($request->user())[0] ?? Warehouse::first()?->id;

                \App\Models\ProductSerial::firstOrCreate(
                    ['serial_number' => $serial, 'product_id' => $product->id],
                    [
                        'imei1'        => trim($row[2] ?? '') ?: null,
                        'imei2'        => trim($row[3] ?? '') ?: null,
                        'cost_price'   => is_numeric($row[4] ?? '') ? (float) $row[4] : ($product->cost_price ?? 0),
                        'status'       => 'in_stock',
                        'warehouse_id' => $warehouseId,
                    ]
                );
                $imported++;
            }
            fclose($handle);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return redirect()->back()->withErrors(['serial_file' => 'حدث خطأ: ' . $e->getMessage()]);
        }

        return redirect()->back()->with('success', "تم استيراد {$imported} رقم سيريال بنجاح." . ($skipped ? " تم تخطي {$skipped} صف." : ''));
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 2. شاشة تحديث أسعار المنتجات
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Show the update price page.
     */
    public function updatePriceIndex(Request $request): InertiaResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403, 'غير مصرح لك بتحديث أسعار المنتجات.');

        $priceGroups = SellingPriceGroup::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Products/UpdatePrice', [
            'priceGroups' => $priceGroups,
        ]);
    }

    /**
     * Download price update template CSV.
     */
    public function downloadPriceTemplate(Request $request)
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $headers = [
            'SKU (sku)*',
            'سعر الشراء الجديد (cost_price)',
            'سعر البيع الجديد (selling_price)',
            'أدنى سعر بيع (min_selling_price)',
            'سعر المجموعة 1 (price_group_1)',
            'سعر المجموعة 2 (price_group_2)',
            'سعر المجموعة 3 (price_group_3)',
        ];
        $sample = ['PRD-001', '100.00', '150.00', '120.00', '', '', ''];

        $bom = "\xEF\xBB\xBF";
        $csvRows = [
            implode(',', array_map(fn($h) => '"' . $h . '"', $headers)),
            implode(',', array_map(fn($v) => '"' . $v . '"', $sample)),
        ];

        return Response::make($bom . implode("\r\n", $csvRows), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="price_update_template.csv"',
        ]);
    }

    /**
     * Process the price update CSV.
     */
    public function updatePrices(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403, 'غير مصرح لك بتحديث أسعار المنتجات.');

        $request->validate([
            'price_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], ['price_file.required' => 'يرجى اختيار ملف تحديث الأسعار.']);

        $file     = $request->file('price_file');
        $handle   = fopen($file->getRealPath(), 'r');
        $updated  = 0;
        $skipped  = 0;
        $errors   = [];
        $isHeader = true;

        // Load active price groups
        $priceGroups = SellingPriceGroup::where('is_active', true)->orderBy('id')->get();

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($isHeader) { $isHeader = false; continue; }

                $sku = ltrim(trim($row[0] ?? ''), "\xEF\xBB\xBF");
                if (empty($sku)) { $skipped++; continue; }

                $product = Product::where('sku', $sku)->first();
                if (!$product) {
                    $errors[] = "SKU \"{$sku}\" غير موجود.";
                    $skipped++;
                    continue;
                }

                $updateData = [];
                if (is_numeric($row[1] ?? '')) $updateData['cost_price']      = (float) $row[1];
                if (is_numeric($row[2] ?? '')) $updateData['selling_price']   = (float) $row[2];
                if (is_numeric($row[3] ?? '')) $updateData['min_selling_price'] = (float) $row[3];

                if (!empty($updateData)) {
                    $product->update($updateData);
                }

                // Update price group prices (cols 4, 5, 6 → groups[0], [1], [2])
                foreach ($priceGroups as $pgIdx => $pg) {
                    $colIdx = 4 + $pgIdx;
                    if (isset($row[$colIdx]) && is_numeric($row[$colIdx])) {
                        \App\Models\ProductPriceGroupPrice::updateOrCreate(
                            ['product_id' => $product->id, 'selling_price_group_id' => $pg->id, 'variation_id' => null],
                            ['price' => (float) $row[$colIdx]]
                        );
                    }
                }

                $updated++;
            }
            fclose($handle);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return redirect()->back()->withErrors(['price_file' => 'حدث خطأ: ' . $e->getMessage()]);
        }

        return redirect()->back()->with('success', "تم تحديث أسعار {$updated} منتج بنجاح." . ($skipped ? " تم تخطي {$skipped} صف." : ''));
    }

    /**
     * Export current product prices as CSV.
     */
    public function exportPrices(Request $request)
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $products    = Product::with(['variations', 'priceGroupPrices.sellingPriceGroup'])
                             ->where('is_active', true)
                             ->orderBy('name')
                             ->get(['id', 'name', 'sku', 'cost_price', 'selling_price', 'min_selling_price']);

        $priceGroups = SellingPriceGroup::where('is_active', true)->orderBy('name')->get();

        $headerRow = ['الاسم', 'SKU', 'سعر الشراء', 'سعر البيع', 'أدنى سعر البيع'];
        foreach ($priceGroups as $pg) {
            $headerRow[] = 'سعر ' . $pg->name;
        }

        $bom = "\xEF\xBB\xBF";
        $csvRows = [implode(',', array_map(fn($h) => '"' . $h . '"', $headerRow))];

        foreach ($products as $product) {
            $row = [
                '"' . str_replace('"', '""', $product->name) . '"',
                '"' . ($product->sku ?? '') . '"',
                number_format($product->cost_price, 2),
                number_format($product->selling_price, 2),
                number_format($product->min_selling_price ?? 0, 2),
            ];
            foreach ($priceGroups as $pg) {
                $pgp = $product->priceGroupPrices->where('selling_price_group_id', $pg->id)->where('variation_id', null)->first();
                $row[] = $pgp ? number_format($pgp->selling_price, 2) : '';
            }
            $csvRows[] = implode(',', $row);
        }

        return Response::make($bom . implode("\r\n", $csvRows), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products_prices_' . now()->format('Ymd_His') . '.csv"',
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // 3. شاشة استيراد المخزون الافتتاحي
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Show the opening stock import page.
     */
    public function importOpeningStockIndex(Request $request): InertiaResponse
    {
        abort_unless($request->user()?->can('products.add_opening_stock.view'), 403, 'غير مصرح لك باستيراد المخزون الافتتاحي.');

        $user                = $request->user();
        $allowedWarehouseIds = $this->getAllowedWarehouseIds($user);
        $warehouses          = Warehouse::whereIn('id', $allowedWarehouseIds)->get(['id', 'name']);

        return Inertia::render('Products/ImportOpeningStock', [
            'warehouses' => $warehouses,
        ]);
    }

    /**
     * Download the opening stock import template CSV.
     */
    public function downloadOpeningStockTemplate(Request $request)
    {
        abort_unless($request->user()?->can('products.add_opening_stock.view'), 403);

        $headers = [
            'SKU المنتج (product_sku)*',
            'رقم التباين SKU (variation_sku)',
            'اسم المستودع (warehouse_name)*',
            'الكمية (quantity)*',
            'تكلفة الوحدة (unit_cost)',
            'ملاحظات (notes)',
        ];
        $sample = ['PRD-001', '', 'المستودع الرئيسي', '100', '50.00', ''];

        $bom = "\xEF\xBB\xBF";
        $csvRows = [
            implode(',', array_map(fn($h) => '"' . $h . '"', $headers)),
            implode(',', array_map(fn($v) => '"' . $v . '"', $sample)),
        ];

        return Response::make($bom . implode("\r\n", $csvRows), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="opening_stock_import_template.csv"',
        ]);
    }

    /**
     * Process the opening stock import CSV and create an opening stock voucher.
     */
    public function importOpeningStock(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('products.add_opening_stock.view'), 403, 'غير مصرح لك باستيراد المخزون الافتتاحي.');

        $request->validate([
            'opening_stock_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'warehouse_id'       => ['required', 'exists:warehouses,id'],
            'date'               => ['required', 'date'],
        ], [
            'opening_stock_file.required' => 'يرجى اختيار ملف المخزون الافتتاحي.',
            'warehouse_id.required'       => 'يرجى اختيار المستودع.',
            'date.required'               => 'يرجى تحديد تاريخ السند.',
        ]);

        $file      = $request->file('opening_stock_file');
        $handle    = fopen($file->getRealPath(), 'r');
        $lines     = [];
        $isHeader  = true;
        $errors    = [];

        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if ($isHeader) { $isHeader = false; continue; }

            $sku      = ltrim(trim($row[0] ?? ''), "\xEF\xBB\xBF");
            $varSku   = trim($row[1] ?? '');
            $qty      = is_numeric($row[3] ?? '') ? (float) $row[3] : 0;
            $unitCost = is_numeric($row[4] ?? '') ? (float) $row[4] : 0;

            if (empty($sku) || $qty <= 0) continue;

            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                $errors[] = "SKU \"{$sku}\" غير موجود – تم التخطي.";
                continue;
            }

            $variationId = null;
            if (!empty($varSku)) {
                $variation   = ProductVariation::where('sku', $varSku)->where('product_id', $product->id)->first();
                $variationId = $variation?->id;
            }

            $lines[] = [
                'product_id'   => $product->id,
                'variation_id' => $variationId,
                'quantity'     => $qty,
                'unit_cost'    => $unitCost ?: ($product->cost_price ?? 0),
                'total_line'   => $qty * ($unitCost ?: ($product->cost_price ?? 0)),
            ];
        }
        fclose($handle);

        if (empty($lines)) {
            return redirect()->back()->withErrors(['opening_stock_file' => 'الملف لا يحتوي على بيانات صالحة.']);
        }

        $user      = $request->user();
        $warehouse = Warehouse::findOrFail($request->warehouse_id);
        $branchId  = $warehouse->branch_id ?? $user->branch_id;
        $fiscalYear= FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();

        DB::beginTransaction();
        try {
            $openingStock = OpeningStock::create([
                'branch_id'      => $branchId,
                'fiscal_year_id' => $fiscalYear?->id,
                'date'           => $request->date,
                'notes'          => 'استيراد مخزون افتتاحي من ملف – ' . now()->format('Y-m-d H:i'),
                'status'         => 'draft',
                'created_by'     => $user->id,
            ]);

            foreach ($lines as $line) {
                OpeningStockLine::create([
                    'opening_stock_id' => $openingStock->id,
                    'product_id'       => $line['product_id'],
                    'variation_id'     => $line['variation_id'],
                    'warehouse_id'     => $warehouse->id,
                    'quantity'         => $line['quantity'],
                    'unit_cost'        => $line['unit_cost'],
                    'total_cost'       => $line['total_line'],
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['opening_stock_file' => 'حدث خطأ أثناء إنشاء السند: ' . $e->getMessage()]);
        }

        $message = 'تم إنشاء سند مخزون افتتاحي بـ ' . count($lines) . ' صنف بنجاح.';
        if (!empty($errors)) {
            $message .= ' (' . count($errors) . ' أصناف تم تخطيها).';
        }

        return redirect()->route('inventory.opening_stock.show', $openingStock->id)
            ->with('success', $message);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────────────────────────────────────

    protected function getAllowedWarehouseIds($user): array
    {
        if (!$user) return [];

        if ($user->can('branches.view_all')) {
            return Warehouse::pluck('id')->toArray();
        }

        if ($user->branch_id) {
            return Warehouse::where('branch_id', $user->branch_id)->pluck('id')->toArray();
        }

        return Warehouse::pluck('id')->toArray();
    }
}
