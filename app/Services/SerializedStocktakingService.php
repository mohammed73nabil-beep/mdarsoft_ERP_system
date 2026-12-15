<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Business;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SerializedStocktakingService
{
    public const STATUS_LABELS = [
        'in_stock'    => 'متاح بالمخزون',
        'sold'        => 'مباع',
        'returned'    => 'مرتجع',
        'damaged'     => 'تالف',
        'transferred' => 'محوّل',
    ];

    /**
     * Compute pre-tax, tax, and post-tax amounts with bcmath (4-decimal precision).
     */
    public function computeTaxBreakdown(string|float|int $baseAmount, string|float|int $taxRate, string $taxType = 'exclusive'): array
    {
        $base = number_format((float) $baseAmount, 4, '.', '');
        $rate = number_format((float) $taxRate, 4, '.', '');

        if (bccomp($rate, '0.0000', 4) <= 0) {
            return [
                'pre_tax'  => $base,
                'tax'      => '0.0000',
                'post_tax' => $base,
            ];
        }

        if ($taxType === 'inclusive') {
            $divisor = bcadd('1', bcdiv($rate, '100', 6), 6);
            $preTax = bcdiv($base, $divisor, 4);
            $tax = bcsub($base, $preTax, 4);
            $postTax = bcadd($preTax, $tax, 4);
        } else {
            $preTax = $base;
            $tax = bcdiv(bcmul($preTax, $rate, 6), '100', 4);
            $postTax = bcadd($preTax, $tax, 4);
        }

        return [
            'pre_tax'  => $preTax,
            'tax'      => $tax,
            'post_tax' => $postTax,
        ];
    }

    /**
     * Build the base query for serialized devices scoped to allowed warehouses and filters.
     */
    public function buildSerialsQuery(Request $request, array $allowedWarehouseIds): Builder
    {
        $query = ProductSerial::query()
            ->with([
                'product:id,name,sku,barcode,category_id,brand_id,tax_id,tax_type,cost_price,selling_price,tracking_type',
                'product.category:id,name',
                'product.brand:id,name',
                'product.tax:id,name,rate',
                'variation:id,product_id,name,sku,cost_price,selling_price',
                'warehouse:id,name,branch_id',
                'warehouse.branch:id,name',
            ]);

        if (empty($allowedWarehouseIds)) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('warehouse_id', $allowedWarehouseIds);
        }

        if ($request->filled('branch_id')) {
            $branchId = (int) $request->input('branch_id');
            $query->whereHas('warehouse', fn ($q) => $q->where('branch_id', $branchId));
        }

        if ($request->filled('warehouse_id')) {
            $warehouseId = (int) $request->input('warehouse_id');
            if (in_array($warehouseId, $allowedWarehouseIds, true)) {
                $query->where('warehouse_id', $warehouseId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->input('category_id');
            $query->whereHas('product', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($request->filled('brand_id')) {
            $brandId = (int) $request->input('brand_id');
            $query->whereHas('product', fn ($q) => $q->where('brand_id', $brandId));
        }

        $status = $request->input('status', 'in_stock');
        if ($status !== 'all' && $status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('imei1', 'like', "%{$search}%")
                    ->orWhere('imei2', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    });
            });
        }

        return $query->latest('id');
    }

    /**
     * Transform a single ProductSerial into a structured report row.
     * Cost fields are strictly omitted when $canViewCost is false.
     */
    public function transformSerialRow(ProductSerial $serial, bool $canViewCost): array
    {
        $product = $serial->product;
        $variation = $serial->variation;
        $warehouse = $serial->warehouse;

        $taxRate = (string) ($product?->tax?->rate ?? '0');
        $taxType = (string) ($product?->tax_type ?? 'exclusive');

        $rawSale = $variation?->selling_price ?? $product?->selling_price ?? 0;
        $saleTax = $this->computeTaxBreakdown($rawSale, $taxRate, $taxType);

        $row = [
            'id'            => $serial->id,
            'product_name'  => $product?->name ?? '—',
            'variation'     => $variation?->name ?? '—',
            'sku'           => $variation?->sku ?: ($product?->sku ?? ''),
            'barcode'       => $product?->barcode ?? '',
            'category'      => $product?->category?->name ?? '—',
            'brand'         => $product?->brand?->name ?? '—',
            'branch'        => $warehouse?->branch?->name ?? '—',
            'warehouse'     => $warehouse?->name ?? '—',
            'serial_number' => (string) $serial->serial_number,
            'imei1'         => (string) ($serial->imei1 ?? ''),
            'imei2'         => (string) ($serial->imei2 ?? ''),
            'status'        => $serial->status,
            'status_label'  => self::STATUS_LABELS[$serial->status] ?? $serial->status,
            'quantity'      => 1,
            'tax_rate'      => round((float) $taxRate, 2),
            'tax_type'      => $taxType,
            'sale_pre_tax'  => round((float) $saleTax['pre_tax'], 2),
            'sale_tax'      => round((float) $saleTax['tax'], 2),
            'sale_post_tax' => round((float) $saleTax['post_tax'], 2),
            'notes'         => $serial->notes ?? '',
            'created_at'    => $serial->created_at ? $serial->created_at->format('Y-m-d H:i') : '',
        ];

        if ($canViewCost) {
            $rawCost = $serial->cost_price ?? $variation?->cost_price ?? $product?->cost_price ?? 0;
            $costTax = $this->computeTaxBreakdown($rawCost, $taxRate, $taxType);
            $row['cost_pre_tax'] = round((float) $costTax['pre_tax'], 2);
            $row['cost_tax'] = round((float) $costTax['tax'], 2);
            $row['cost_post_tax'] = round((float) $costTax['post_tax'], 2);
        }

        return $row;
    }

    /**
     * Compute aggregate KPIs across the entire filtered result set.
     */
    public function computeKpis(Builder $query, bool $canViewCost): array
    {
        $items = (clone $query)->get();
        $totalDevices = $items->count();
        $totalSalePre = 0.0;
        $totalSalePost = 0.0;
        $totalCostPre = 0.0;
        $totalCostPost = 0.0;

        foreach ($items as $serial) {
            $row = $this->transformSerialRow($serial, $canViewCost);
            $totalSalePre += $row['sale_pre_tax'];
            $totalSalePost += $row['sale_post_tax'];
            if ($canViewCost) {
                $totalCostPre += $row['cost_pre_tax'];
                $totalCostPost += $row['cost_post_tax'];
            }
        }

        $kpis = [
            'total_devices'       => $totalDevices,
            'total_sale_pre_tax'  => round($totalSalePre, 2),
            'total_sale_post_tax' => round($totalSalePost, 2),
        ];

        if ($canViewCost) {
            $kpis['total_cost_pre_tax'] = round($totalCostPre, 2);
            $kpis['total_cost_post_tax'] = round($totalCostPost, 2);
        }

        return $kpis;
    }

    /**
     * Build non-serialized stock balances rows for Sheet 2 of the Excel export.
     */
    public function getNonSerializedBalanceRows(Request $request, array $allowedWarehouseIds, bool $canViewCost): array
    {
        $query = StockBalance::query()
            ->with([
                'product:id,name,sku,barcode,category_id,brand_id,tax_id,tax_type,cost_price,selling_price,tracking_type',
                'product.tax:id,rate',
                'variation:id,name,sku,cost_price,selling_price',
                'warehouse:id,name,branch_id',
            ])
            ->whereHas('product', fn ($q) => $q->where('tracking_type', 'none'))
            ->where('quantity', '>', 0);

        if (empty($allowedWarehouseIds)) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('warehouse_id', $allowedWarehouseIds);
        }

        if ($request->filled('warehouse_id')) {
            $wid = (int) $request->input('warehouse_id');
            if (in_array($wid, $allowedWarehouseIds, true)) {
                $query->where('warehouse_id', $wid);
            }
        }

        if ($request->filled('branch_id')) {
            $bid = (int) $request->input('branch_id');
            $query->whereHas('warehouse', fn ($q) => $q->where('branch_id', $bid));
        }

        $rows = [];
        foreach ($query->get() as $bal) {
            $prod = $bal->product;
            if (! $prod) {
                continue;
            }
            $var = $bal->variation;
            $qty = (float) $bal->quantity;
            $taxRate = (string) ($prod->tax?->rate ?? '0');
            $taxType = (string) ($prod->tax_type ?? 'exclusive');

            $rawSale = $var?->selling_price ?? $prod->selling_price ?? 0;
            $saleTax = $this->computeTaxBreakdown($rawSale, $taxRate, $taxType);

            $row = [
                'product_name'  => $prod->name,
                'variation'     => $var?->name ?? '—',
                'sku'           => $var?->sku ?: ($prod->sku ?? ''),
                'warehouse'     => $bal->warehouse?->name ?? '—',
                'quantity'      => round($qty, 2),
                'sale_pre_tax'  => round((float) $saleTax['pre_tax'], 2),
                'sale_post_tax' => round((float) $saleTax['post_tax'], 2),
                'total_sale'    => round((float) $saleTax['post_tax'] * $qty, 2),
            ];

            if ($canViewCost) {
                $rawCost = $bal->avg_cost > 0 ? $bal->avg_cost : ($var?->cost_price ?? $prod->cost_price ?? 0);
                $costTax = $this->computeTaxBreakdown($rawCost, $taxRate, $taxType);
                $row['cost_pre_tax'] = round((float) $costTax['pre_tax'], 2);
                $row['cost_post_tax'] = round((float) $costTax['post_tax'], 2);
                $row['total_cost'] = round((float) $costTax['post_tax'] * $qty, 2);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Stream a 3-sheet Excel (.xlsx) workbook for Serialized + Non-Serialized Stocktaking.
     */
    public function exportXlsx(Request $request, array $allowedWarehouseIds, bool $canViewCost): StreamedResponse
    {
        $query = $this->buildSerialsQuery($request, $allowedWarehouseIds);
        $serialModels = $query->get();
        $serialRows = $serialModels->map(fn ($s) => $this->transformSerialRow($s, $canViewCost))->all();
        $nonSerialRows = $this->getNonSerializedBalanceRows($request, $allowedWarehouseIds, $canViewCost);

        $spreadsheet = new Spreadsheet();

        // === Sheet 1: الأجهزة بالسيريال ===
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('الأجهزة بالسيريال');
        $sheet1->setRightToLeft(true);

        $headers1 = ['#', 'اسم المنتج', 'التباين / المواصفات', 'SKU', 'الباركود', 'التصنيف', 'العلامة التجارية', 'الفرع', 'المستودع', 'رقم السيريال', 'IMEI 1', 'IMEI 2', 'الحالة', 'الكمية'];
        if ($canViewCost) {
            $headers1 = array_merge($headers1, ['التكلفة قبل الضريبة', 'ضريبة التكلفة', 'التكلفة بعد الضريبة']);
        }
        $headers1 = array_merge($headers1, ['نسبة الضريبة (%)', 'سعر البيع قبل الضريبة', 'ضريبة البيع', 'سعر البيع بعد الضريبة', 'ملاحظات', 'تاريخ الإدخال']);

        $this->writeHeaderRow($sheet1, 1, $headers1);

        $stringCols = ['sku', 'barcode', 'serial_number', 'imei1', 'imei2'];
        $r = 2;
        $sumCostPre = 0.0;
        $sumCostTax = 0.0;
        $sumCostPost = 0.0;
        $sumSalePre = 0.0;
        $sumSaleTax = 0.0;
        $sumSalePost = 0.0;

        foreach ($serialRows as $idx => $row) {
            $col = 1;
            $cells = [
                ['val' => $idx + 1, 'type' => 'num'],
                ['val' => $row['product_name'], 'type' => 'str'],
                ['val' => $row['variation'], 'type' => 'str'],
                ['val' => $row['sku'], 'type' => 'explicit_str'],
                ['val' => $row['barcode'], 'type' => 'explicit_str'],
                ['val' => $row['category'], 'type' => 'str'],
                ['val' => $row['brand'], 'type' => 'str'],
                ['val' => $row['branch'], 'type' => 'str'],
                ['val' => $row['warehouse'], 'type' => 'str'],
                ['val' => $row['serial_number'], 'type' => 'explicit_str'],
                ['val' => $row['imei1'], 'type' => 'explicit_str'],
                ['val' => $row['imei2'], 'type' => 'explicit_str'],
                ['val' => $row['status_label'], 'type' => 'str'],
                ['val' => 1, 'type' => 'num'],
            ];

            if ($canViewCost) {
                $cells[] = ['val' => $row['cost_pre_tax'], 'type' => 'money'];
                $cells[] = ['val' => $row['cost_tax'], 'type' => 'money'];
                $cells[] = ['val' => $row['cost_post_tax'], 'type' => 'money'];
                $sumCostPre += $row['cost_pre_tax'];
                $sumCostTax += $row['cost_tax'];
                $sumCostPost += $row['cost_post_tax'];
            }

            $cells[] = ['val' => $row['tax_rate'], 'type' => 'money'];
            $cells[] = ['val' => $row['sale_pre_tax'], 'type' => 'money'];
            $cells[] = ['val' => $row['sale_tax'], 'type' => 'money'];
            $cells[] = ['val' => $row['sale_post_tax'], 'type' => 'money'];
            $cells[] = ['val' => $row['notes'], 'type' => 'str'];
            $cells[] = ['val' => $row['created_at'], 'type' => 'str'];

            $sumSalePre += $row['sale_pre_tax'];
            $sumSaleTax += $row['sale_tax'];
            $sumSalePost += $row['sale_post_tax'];

            foreach ($cells as $c) {
                $coord = Coordinate::stringFromColumnIndex($col) . $r;
                if ($c['type'] === 'explicit_str') {
                    $sheet1->setCellValueExplicit($coord, $this->sanitizeCell((string) $c['val']), DataType::TYPE_STRING);
                } elseif ($c['type'] === 'money') {
                    $sheet1->setCellValue($coord, (float) $c['val']);
                    $sheet1->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
                } elseif ($c['type'] === 'num') {
                    $sheet1->setCellValue($coord, (int) $c['val']);
                } else {
                    $sheet1->setCellValue($coord, $this->sanitizeCell((string) $c['val']));
                }
                $col++;
            }
            $r++;
        }

        // Totals row for Sheet 1
        $sheet1->setCellValue("B{$r}", 'الإجمالي');
        $sheet1->setCellValue("N{$r}", count($serialRows));
        $colIdx = 15;
        if ($canViewCost) {
            foreach ([$sumCostPre, $sumCostTax, $sumCostPost] as $val) {
                $coord = Coordinate::stringFromColumnIndex($colIdx++) . $r;
                $sheet1->setCellValue($coord, round($val, 2));
                $sheet1->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
            }
        }
        $colIdx++; // skip tax_rate
        foreach ([$sumSalePre, $sumSaleTax, $sumSalePost] as $val) {
            $coord = Coordinate::stringFromColumnIndex($colIdx++) . $r;
            $sheet1->setCellValue($coord, round($val, 2));
            $sheet1->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet1->getStyle("A{$r}:" . Coordinate::stringFromColumnIndex(count($headers1)) . $r)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet1, count($headers1));

        // === Sheet 2: الأصناف بالكمية ===
        $sheet2 = new Worksheet($spreadsheet, 'الأصناف بالكمية');
        $spreadsheet->addSheet($sheet2);
        $sheet2->setRightToLeft(true);

        $headers2 = ['اسم المنتج', 'التباين', 'SKU', 'المستودع', 'الكمية'];
        if ($canViewCost) {
            $headers2 = array_merge($headers2, ['التكلفة قبل الضريبة', 'التكلفة بعد الضريبة', 'إجمالي التكلفة']);
        }
        $headers2 = array_merge($headers2, ['سعر البيع قبل الضريبة', 'سعر البيع بعد الضريبة', 'إجمالي البيع']);
        $this->writeHeaderRow($sheet2, 1, $headers2);

        $r2 = 2;
        $nonSerialQty = 0.0;
        $nonSerialTotalCost = 0.0;
        $nonSerialTotalSale = 0.0;

        foreach ($nonSerialRows as $nr) {
            $c = 1;
            $sheet2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r2, $this->sanitizeCell($nr['product_name']));
            $sheet2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r2, $this->sanitizeCell($nr['variation']));
            $sheet2->setCellValueExplicit(Coordinate::stringFromColumnIndex($c++) . $r2, $this->sanitizeCell($nr['sku']), DataType::TYPE_STRING);
            $sheet2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r2, $this->sanitizeCell($nr['warehouse']));
            $sheet2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r2, $nr['quantity']);
            $nonSerialQty += $nr['quantity'];

            if ($canViewCost) {
                foreach ([$nr['cost_pre_tax'], $nr['cost_post_tax'], $nr['total_cost']] as $v) {
                    $coord = Coordinate::stringFromColumnIndex($c++) . $r2;
                    $sheet2->setCellValue($coord, $v);
                    $sheet2->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
                }
                $nonSerialTotalCost += $nr['total_cost'];
            }
            foreach ([$nr['sale_pre_tax'], $nr['sale_post_tax'], $nr['total_sale']] as $v) {
                $coord = Coordinate::stringFromColumnIndex($c++) . $r2;
                $sheet2->setCellValue($coord, $v);
                $sheet2->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $nonSerialTotalSale += $nr['total_sale'];
            $r2++;
        }
        $this->autoSizeColumns($sheet2, count($headers2));

        // === Sheet 3: ملخص الجرد ===
        $sheet3 = new Worksheet($spreadsheet, 'ملخص الجرد');
        $spreadsheet->addSheet($sheet3);
        $sheet3->setRightToLeft(true);

        $businessName = Business::query()->value('name') ?? config('app.name', 'نظام ERP المحاسبي');
        $summaryRows = [
            ['اسم المنشأة', $businessName],
            ['تاريخ التصدير', now()->format('Y-m-d H:i:s')],
            ['فلتر الحالة', $request->input('status', 'in_stock')],
            ['إجمالي الأجهزة بالسيريال', count($serialRows)],
            ['إجمالي كميات الأصناف غير المتتبعة بالسيريال', round($nonSerialQty, 2)],
            ['إجمالي القيمة البيعية للأجهزة (قبل الضريبة)', round($sumSalePre, 2)],
            ['إجمالي القيمة البيعية للأجهزة (بعد الضريبة)', round($sumSalePost, 2)],
            ['إجمالي القيمة البيعية للأصناف بالكمية', round($nonSerialTotalSale, 2)],
        ];
        if ($canViewCost) {
            $summaryRows[] = ['إجمالي تكلفة الأجهزة (قبل الضريبة)', round($sumCostPre, 2)];
            $summaryRows[] = ['إجمالي تكلفة الأجهزة (بعد الضريبة)', round($sumCostPost, 2)];
            $summaryRows[] = ['إجمالي تكلفة الأصناف بالكمية', round($nonSerialTotalCost, 2)];
        }

        $this->writeHeaderRow($sheet3, 1, ['البيان', 'القيمة']);
        $r3 = 2;
        foreach ($summaryRows as [$label, $val]) {
            $sheet3->setCellValue("A{$r3}", $this->sanitizeCell((string) $label));
            if (is_numeric($val)) {
                $sheet3->setCellValue("B{$r3}", (float) $val);
                $sheet3->getStyle("B{$r3}")->getNumberFormat()->setFormatCode('#,##0.00');
            } else {
                $sheet3->setCellValue("B{$r3}", $this->sanitizeCell((string) $val));
            }
            $r3++;
        }
        $this->autoSizeColumns($sheet3, 2);

        $filename = 'stocktaking_serials_' . date('Y-m-d_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Stream a UTF-8 BOM CSV export for Serialized Stocktaking.
     */
    public function exportCsv(Request $request, array $allowedWarehouseIds, bool $canViewCost): StreamedResponse
    {
        $query = $this->buildSerialsQuery($request, $allowedWarehouseIds);
        $rows = $query->get()->map(fn ($s) => $this->transformSerialRow($s, $canViewCost))->all();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="stocktaking_serials_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($rows, $canViewCost) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $cols = ['#', 'اسم المنتج', 'التباين', 'SKU', 'الباركود', 'التصنيف', 'العلامة التجارية', 'الفرع', 'المستودع', 'رقم السيريال', 'IMEI 1', 'IMEI 2', 'الحالة', 'الكمية'];
            if ($canViewCost) {
                $cols = array_merge($cols, ['التكلفة قبل الضريبة', 'ضريبة التكلفة', 'التكلفة بعد الضريبة']);
            }
            $cols = array_merge($cols, ['نسبة الضريبة (%)', 'سعر البيع قبل الضريبة', 'ضريبة البيع', 'سعر البيع بعد الضريبة', 'ملاحظات', 'تاريخ الإدخال']);
            fputcsv($handle, $cols);

            foreach ($rows as $idx => $row) {
                $line = [
                    $idx + 1,
                    $this->sanitizeCell($row['product_name']),
                    $this->sanitizeCell($row['variation']),
                    $this->sanitizeCell($row['sku']),
                    $this->sanitizeCell($row['barcode']),
                    $this->sanitizeCell($row['category']),
                    $this->sanitizeCell($row['brand']),
                    $this->sanitizeCell($row['branch']),
                    $this->sanitizeCell($row['warehouse']),
                    $this->sanitizeCell($row['serial_number']),
                    $this->sanitizeCell($row['imei1']),
                    $this->sanitizeCell($row['imei2']),
                    $this->sanitizeCell($row['status_label']),
                    1,
                ];
                if ($canViewCost) {
                    $line[] = number_format($row['cost_pre_tax'], 2, '.', '');
                    $line[] = number_format($row['cost_tax'], 2, '.', '');
                    $line[] = number_format($row['cost_post_tax'], 2, '.', '');
                }
                $line[] = number_format($row['tax_rate'], 2, '.', '');
                $line[] = number_format($row['sale_pre_tax'], 2, '.', '');
                $line[] = number_format($row['sale_tax'], 2, '.', '');
                $line[] = number_format($row['sale_post_tax'], 2, '.', '');
                $line[] = $this->sanitizeCell($row['notes']);
                $line[] = $row['created_at'];

                fputcsv($handle, $line);
            }

            fclose($handle);
        }, 200, $headers);
    }

    private function writeHeaderRow(Worksheet $sheet, int $rowNum, array $headers): void
    {
        foreach ($headers as $idx => $title) {
            $coord = Coordinate::stringFromColumnIndex($idx + 1) . $rowNum;
            $sheet->setCellValue($coord, $this->sanitizeCell($title));
        }

        $lastCoord = Coordinate::stringFromColumnIndex(count($headers)) . $rowNum;
        $sheet->getStyle("A{$rowNum}:{$lastCoord}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '10243E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    private function autoSizeColumns(Worksheet $sheet, int $colCount): void
    {
        for ($i = 1; $i <= $colCount; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }

    private function sanitizeCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $first = $value[0] ?? '';
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
