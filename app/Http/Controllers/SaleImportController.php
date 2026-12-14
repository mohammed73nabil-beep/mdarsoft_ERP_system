<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\ImportBatch;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\SaleService;
use App\Services\DocumentSequenceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleImportController extends Controller
{
    public function __construct(
        protected SaleService $saleService,
        protected DocumentSequenceService $sequenceService
    ) {}

    /**
     * صفحة استيراد المبيعات (الشاشة 16)
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('sales.import') || $user?->can('sales.all.view') || $user?->can('sales.create.view'),
            403,
            'غير مصرح لك بالوصول لصفحة استيراد المبيعات.'
        );

        $branchesQuery = Branch::where('is_active', true);
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }
        $branches = $branchesQuery->select('id', 'name')->get();

        $warehousesQuery = Warehouse::where('is_active', true);
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $warehousesQuery->where('branch_id', $user->branch_id);
        }
        $warehouses = $warehousesQuery->select('id', 'name', 'branch_id')->get();

        // سجل عمليات الاستيراد السابقة مع عزل الفروع
        $batchesQuery = ImportBatch::query()->with(['user:id,name', 'branch:id,name', 'warehouse:id,name']);
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $batchesQuery->where('branch_id', $user->branch_id);
        }
        $importBatches = $batchesQuery->latest('id')->paginate(10)->withQueryString();

        // دليل الحقول القابلة للاستيراد طبقاً للمرجع
        $columnsGuide = [
            ['name' => 'invoice_no', 'label' => 'الفاتورة رقم', 'required' => false, 'desc' => 'رقم الفاتورة المرجعي (توليد تلقائي إن ترك فارغاً)'],
            ['name' => 'customer_name', 'label' => 'اسم العميل', 'required' => false, 'desc' => 'اسم العميل (الافتراضي: عميل نقدي عام)'],
            ['name' => 'customer_phone', 'label' => 'رقم هاتف العميل', 'required' => false, 'desc' => 'هاتف العميل للبحث عنه أو إنشائه'],
            ['name' => 'customer_email', 'label' => 'البريد الإلكتروني', 'required' => false, 'desc' => 'بريد العميل إن وجد'],
            ['name' => 'sale_date', 'label' => 'تاريخ البيع', 'required' => false, 'desc' => 'تاريخ الفاتورة بصيغة YYYY-MM-DD'],
            ['name' => 'product_name', 'label' => 'اسم المنتج', 'required' => false, 'desc' => 'اسم المنتج للتأكيد والمطابقة'],
            ['name' => 'product_sku', 'label' => 'رمز المنتج SKU', 'required' => true, 'desc' => 'كود المنتج أو الباركود للبحث عنه بالمخزون'],
            ['name' => 'quantity', 'label' => 'الكمية', 'required' => true, 'desc' => 'الكمية المباعة (عدد موجب > 0)'],
            ['name' => 'product_unit', 'label' => 'وحدة المنتج', 'required' => false, 'desc' => 'اسم أو رمز وحدة الصنف'],
            ['name' => 'unit_price', 'label' => 'سعر الوحدة', 'required' => true, 'desc' => 'سعر بيع الحبة قبل الضريبة'],
            ['name' => 'item_tax', 'label' => 'ضريبة البند', 'required' => false, 'desc' => 'مبلغ ضريبة البند (تُحسب تلقائياً من إعداد الصنف إن تركت فارغة)'],
            ['name' => 'item_discount', 'label' => 'خصم البند', 'required' => false, 'desc' => 'مبلغ الخصم على هذا الصنف'],
            ['name' => 'item_description', 'label' => 'وصف السلعة', 'required' => false, 'desc' => 'ملاحظات وتفاصيل إضافية للسطر'],
            ['name' => 'order_total', 'label' => 'الطلب الكلي', 'required' => false, 'desc' => 'إجمالي الفاتورة شاملاً الضريبة والخصم للتأكيد'],
        ];

        return Inertia::render('Sales/Import', [
            'branches' => $branches,
            'warehouses' => $warehouses,
            'columnsGuide' => $columnsGuide,
            'importBatches' => $importBatches,
            'maxRowsLimit' => 500,
        ]);
    }

    /**
     * تنزيل ملف القالب CSV المرجعي مع حماية Formula Injection
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sales_import_template.csv"',
        ];

        $columns = [
            'invoice_no',
            'customer_name',
            'customer_phone',
            'customer_email',
            'sale_date',
            'product_name',
            'product_sku',
            'quantity',
            'product_unit',
            'unit_price',
            'item_tax',
            'item_discount',
            'item_description',
            'order_total',
        ];

        $exampleRow = [
            'INV-IMP-001',
            'شركة الأفق للمقاولات',
            '0551234567',
            'info@alofooq.sa',
            date('Y-m-d'),
            'شاشة سامسونج 27 بوصة',
            'SAM-27',
            '2',
            'حبة',
            '500.00',
            '150.00',
            '0.00',
            'توريد أجهزة مكتبية',
            '1150.00',
        ];

        $sanitize = function (array $row) {
            return array_map(function ($val) {
                if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@'])) {
                    return "'" . $val;
                }
                return $val;
            }, $row);
        };

        return response()->stream(function () use ($columns, $exampleRow, $sanitize) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($handle, $columns);
            fputcsv($handle, $sanitize($exampleRow));
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * مراجعة قبل الترحيل (Dry-Run):
     * تشغيل نفس المسار كاملاً داخل Transaction مع DB::rollBack()
     * دون كتابة أي سجل فعلي بقاعدة البيانات
     */
    public function dryRun(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('sales.import') || $user?->can('sales.create.view'),
            403,
            'غير مصرح لك بإجراء استيراد المبيعات.'
        );

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $request->branch_id) {
            abort(403, 'غير مصرح لك بالاستيراد لفرع آخر.');
        }

        $branchId = (int) $request->branch_id;
        $warehouseId = (int) $request->warehouse_id;
        $file = $request->file('file');

        // فحص البصمة لمنع تكرار الملف
        $fileHash = hash_file('sha256', $file->getRealPath());
        $alreadyImported = ImportBatch::where('branch_id', $branchId)->where('file_hash', $fileHash)->exists();

        try {
            $parsed = $this->parseCsvRows($file);
            $rows = $parsed['rows'];

            if (count($rows) > 500) {
                throw new Exception("تجاوز الملف الحد الأقصى المسموح به (500 صف). عدد الصفوف الحالية: " . count($rows));
            }

            $fiscalYear = FiscalYear::where('status', 'open')->first();
            if (!$fiscalYear) {
                throw new Exception('لا توجد سنة مالية مفتوحة للاستيراد.');
            }

            $invoicesGroups = $this->groupRowsIntoInvoices($rows);
            $previewInvoices = [];
            $errors = [];

            if ($alreadyImported) {
                $errors[] = [
                    'line' => 1,
                    'message' => 'تنبيه: تم استيراد هذا الملف مسبقاً لهذا الفرع. سيفشل الاستيراد النهائي لمنع التكرار.',
                ];
            }

            // تنفيذ التحقق والمحاكاة داخل Transaction ثم التراجع rollback
            DB::transaction(function () use ($invoicesGroups, $branchId, $warehouseId, $fiscalYear, $user, &$previewInvoices, &$errors) {
                foreach ($invoicesGroups as $invoiceKey => $items) {
                    $firstRow = $items[0]['data'];
                    $saleDate = !empty($firstRow['sale_date']) ? $firstRow['sale_date'] : (!empty($firstRow['date']) ? $firstRow['date'] : date('Y-m-d'));

                    // فحص أو إنشاء العميل المؤقت
                    $contact = $this->resolveOrCreateContact($firstRow, $branchId);

                    try {
                        $linesForService = $this->buildLinesForService($items, $warehouseId);

                        $payload = [
                            'date' => $saleDate,
                            'order_number' => (!empty($firstRow['invoice_no']) && !str_starts_with($firstRow['invoice_no'], 'AUTO_')) ? $firstRow['invoice_no'] : null,
                            'fiscal_year_id' => $fiscalYear->id,
                            'contact_id' => $contact->id,
                            'branch_id' => $branchId,
                            'warehouse_id' => $warehouseId,
                            'user_id' => $user->id,
                            'status' => 'confirmed',
                            'lines' => $linesForService,
                        ];

                        // تجربة الإنشاء الفعلي عبر SaleService لاختبار المخزون والقيود والمواصفات
                        $order = $this->saleService->create($payload);

                        $previewInvoices[] = [
                            'key' => $invoiceKey,
                            'order_number' => $order->order_number,
                            'customer_name' => $contact->name,
                            'sale_date' => $saleDate,
                            'lines_count' => count($linesForService),
                            'subtotal' => (float) $order->subtotal,
                            'tax_amount' => (float) $order->tax_amount,
                            'total_amount' => (float) $order->total_amount,
                            'status' => 'valid',
                            'message' => 'صحيحة وقابلة للترحيل',
                        ];
                    } catch (Exception $e) {
                        $firstLineNum = $items[0]['line'];
                        $errors[] = [
                            'line' => $firstLineNum,
                            'invoice_key' => $invoiceKey,
                            'message' => "السطر {$firstLineNum} (فاتورة {$invoiceKey}): " . $e->getMessage(),
                        ];
                        $previewInvoices[] = [
                            'key' => $invoiceKey,
                            'order_number' => $firstRow['invoice_no'] ?? 'تلقائي',
                            'customer_name' => $contact?->name ?? 'غير محدد',
                            'sale_date' => $saleDate,
                            'lines_count' => count($items),
                            'subtotal' => 0,
                            'tax_amount' => 0,
                            'total_amount' => 0,
                            'status' => 'invalid',
                            'message' => $e->getMessage(),
                        ];
                    }
                }

                // دائماً rollback في وضع Dry-run لعدم كتابة أي سجل
                DB::rollBack();
            });

            $result = [
                'success' => count($errors) === 0,
                'total_invoices' => count($invoicesGroups),
                'valid_invoices' => count(array_filter($previewInvoices, fn($i) => $i['status'] === 'valid')),
                'invalid_invoices' => count(array_filter($previewInvoices, fn($i) => $i['status'] === 'invalid')),
                'total_amount' => array_sum(array_column($previewInvoices, 'total_amount')),
                'invoices' => $previewInvoices,
                'errors' => $errors,
                'file_hash' => $fileHash,
                'already_imported' => $alreadyImported,
            ];

            if ($request->wantsJson()) {
                return response()->json($result);
            }

            return back()->with('dry_run_preview', $result);

        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => [['line' => 1, 'message' => $e->getMessage()]],
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * معالجة استيراد المبيعات ذرياً (كل شيء أو لا شيء عبر Transaction)
     * يمر كل سطر وفاتورة عبر SaleService::create لتطبيق حركة المخزون، سجل العميل، والسيريالات.
     */
    public function process(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('sales.import') || $user?->can('sales.create.view'),
            403,
            'غير مصرح لك بإجراء استيراد المبيعات.'
        );

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $request->branch_id) {
            abort(403, 'غير مصرح لك بالاستيراد لفرع آخر.');
        }

        $branchId = (int) $request->branch_id;
        $warehouseId = (int) $request->warehouse_id;
        $file = $request->file('file');

        // 1. فحص بصمة الملف لمنع التكرار في نفس الفرع
        $fileHash = hash_file('sha256', $file->getRealPath());
        if (ImportBatch::where('branch_id', $branchId)->where('file_hash', $fileHash)->exists()) {
            return back()->with('error', 'تم استيراد هذا الملف مسبقاً لهذا الفرع. لمنع التكرار لا يمكن إعادة استيراد نفس الملف.');
        }

        // 2. قراءة الصفوف وفحص الحد الأقصى (500 صف)
        try {
            $parsed = $this->parseCsvRows($file);
            $rows = $parsed['rows'];
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        if (count($rows) > 500) {
            return back()->with('error', 'تجاوز الملف الحد الأقصى المسموح به (500 صف). يرجى تجزئة الملف إلى ملفات أصغر.');
        }

        // 3. السنة المالية المفتوحة
        $fiscalYear = FiscalYear::where('status', 'open')->first();
        if (!$fiscalYear) {
            return back()->with('error', 'لا توجد سنة مالية مفتوحة للاستيراد.');
        }

        $invoicesGroups = $this->groupRowsIntoInvoices($rows);

        // 4. تنفيذ الدفعة ذرياً عبر SaleService داخل Transaction واحدة
        try {
            DB::transaction(function () use ($invoicesGroups, $branchId, $warehouseId, $fiscalYear, $user, $fileHash) {
                $batchNumber = 'IMP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
                $batch = ImportBatch::create([
                    'batch_number' => $batchNumber,
                    'imported_at' => now(),
                    'user_id' => $user->id,
                    'branch_id' => $branchId,
                    'warehouse_id' => $warehouseId,
                    'file_hash' => $fileHash,
                    'invoices_count' => count($invoicesGroups),
                    'total_amount' => 0,
                    'status' => 'completed',
                ]);

                $batchTotal = 0.0;

                foreach ($invoicesGroups as $invoiceKey => $items) {
                    $firstRow = $items[0]['data'];
                    $saleDate = !empty($firstRow['sale_date']) ? $firstRow['sale_date'] : (!empty($firstRow['date']) ? $firstRow['date'] : date('Y-m-d'));

                    // حل أو إنشاء العميل
                    $contact = $this->resolveOrCreateContact($firstRow, $branchId);

                    // بناء الأسطر مع فحص الأصناف
                    $linesForService = $this->buildLinesForService($items, $warehouseId);

                    $orderNumber = (!empty($firstRow['invoice_no']) && !str_starts_with($firstRow['invoice_no'], 'AUTO_'))
                        ? $firstRow['invoice_no']
                        : null;

                    $salePayload = [
                        'date' => $saleDate,
                        'order_number' => $orderNumber,
                        'fiscal_year_id' => $fiscalYear->id,
                        'contact_id' => $contact->id,
                        'branch_id' => $branchId,
                        'warehouse_id' => $warehouseId,
                        'user_id' => $user->id,
                        'import_batch_id' => $batch->id,
                        'status' => 'confirmed',
                        'lines' => $linesForService,
                    ];

                    try {
                        $order = $this->saleService->create($salePayload);
                    } catch (Exception $e) {
                        $failedLine = $items[0]['line'];
                        throw new Exception("السطر {$failedLine} (فاتورة {$invoiceKey}): " . $e->getMessage());
                    }

                    $batchTotal += (float) $order->total_amount;
                }

                $batch->update(['total_amount' => $batchTotal]);
            });
        } catch (Exception $e) {
            return back()->with('error', 'فشلت معالجة ملف الاستيراد وتم التراجع عن كافة العمليات بالكامل (الاستيراد ذري): ' . $e->getMessage());
        }

        return back()->with('success', "تم استيراد مبيعات الملف بنجاح وحفظها بدفعة جديدة.");
    }

    /**
     * حظر حذف دفعة الاستيراد (ADR-46)
     * أي طلب لحذف دفعة مرحّلة يُرجع كود 422 ورسالة عربية صريحة.
     */
    public function destroyBatch(ImportBatch $batch, Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('sales.import') || $user?->can('sales.all.view'),
            403,
            'غير مصرح لك بإلغاء هذه الدفعة.'
        );

        if ($user && !$user->can('branches.view_all') && $user->branch_id && $user->branch_id != $batch->branch_id) {
            abort(403, 'غير مصرح لك بإلغاء دفعة تابعة لفرع آخر.');
        }

        $message = 'لا يمكن حذف دفعة الاستيراد؛ الفواتير المرحّلة لا تُحذف طبقاً للسياسة المالية (ADR-46) للحفاظ على سلامة المخزون وقيود الحسابات والسيريالات.';

        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message)->setStatusCode(422);
    }

    /**
     * دالة مساعدة لقراءة وتنظيف أسطر ملف CSV
     */
    private function parseCsvRows($file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if (!$handle) {
            throw new Exception('تعذر فتح الملف المرفوع.');
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            throw new Exception('الملف المرفوع فارغ أو بتنسيق غير صالح.');
        }

        $cleanHeader = array_map(function ($col) {
            return strtolower(trim(preg_replace('/[\xEF\xBB\xBF]/', '', $col)));
        }, $header);

        $rows = [];
        $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (empty(array_filter($row))) {
                continue;
            }
            $rowData = [];
            foreach ($cleanHeader as $idx => $key) {
                $rowData[$key] = trim($row[$idx] ?? '');
            }
            $rows[] = ['line' => $rowNum, 'data' => $rowData];
        }
        fclose($handle);

        if (empty($rows)) {
            throw new Exception('الملف لا يحتوي على أسطر بيانات قابلة للاستيراد.');
        }

        return ['rows' => $rows];
    }

    /**
     * تجميع الأسطر حسب رقم الفاتورة أو العميل والتاريخ
     */
    private function groupRowsIntoInvoices(array $rows): array
    {
        $invoicesGroups = [];
        foreach ($rows as $item) {
            $d = $item['data'];
            $invoiceKey = !empty($d['invoice_no'])
                ? $d['invoice_no']
                : ('AUTO_' . ($d['customer_phone'] ?? $d['customer_name'] ?? $d['customer_phone_or_name'] ?? 'WALKIN') . '_' . ($d['sale_date'] ?? $d['date'] ?? date('Y-m-d')));
            $invoicesGroups[$invoiceKey][] = $item;
        }
        return $invoicesGroups;
    }

    /**
     * حل العميل بالهاتف أو الاسم أو إنشاؤه تلقائياً
     */
    private function resolveOrCreateContact(array $firstRow, int $branchId): Contact
    {
        $phone = $firstRow['customer_phone'] ?? null;
        $name = $firstRow['customer_name'] ?? null;

        if (empty($phone) && empty($name) && !empty($firstRow['customer_phone_or_name'])) {
            $val = trim($firstRow['customer_phone_or_name']);
            if (preg_match('/^[0-9+\s\-]+$/', $val)) {
                $phone = $val;
            } else {
                $name = $val;
            }
        }

        $contact = null;
        if (!empty($phone)) {
            $contact = Contact::where('phone', $phone)->first();
        }
        if (!$contact && !empty($name)) {
            $contact = Contact::where('name', $name)->first();
        }
        if (!$contact) {
            $customerName = !empty($name) ? $name : (!empty($phone) ? "عميل {$phone}" : 'عميل نقدي عام (استيراد)');
            $contact = Contact::create([
                'name' => $customerName,
                'phone' => $phone,
                'email' => $firstRow['customer_email'] ?? null,
                'type' => 'customer',
                'is_active' => true,
            ]);
        }
        return $contact;
    }

    /**
     * تجهيز الأسطر لتمريرها لمحرك SaleService::create
     */
    private function buildLinesForService(array $items, int $warehouseId): array
    {
        $linesData = [];

        foreach ($items as $item) {
            $d = $item['data'];
            $sku = $d['product_sku'] ?? ($d['product_sku_or_barcode'] ?? '');
            if (empty($sku)) {
                throw new Exception("السطر {$item['line']}: رمز المنتج (SKU) مطلوب.");
            }

            $variationId = null;
            $variation = \App\Models\ProductVariation::where('sku', $sku)->orWhere('barcode', $sku)->first();
            if ($variation) {
                $product = $variation->product;
                $variationId = $variation->id;
            } else {
                $product = Product::where('sku', $sku)
                    ->orWhere('barcode', $sku)
                    ->first();
            }

            if (!$product && !empty($d['product_name'])) {
                $product = Product::where('name', $d['product_name'])->first();
            }

            if (!$product) {
                throw new Exception("السطر {$item['line']}: لم يتم العثور على الصنف برمز ({$sku}).");
            }

            // إذا كان الصنف متغيراً (variable) ولم يُحدد المتغير صراحة، نربطه بمتغير الصنف الذي يتوفر له رصيد في المستودع
            if ($product->type === 'variable' && !$variationId) {
                $stockVarId = \App\Models\StockBalance::where('product_id', $product->id)
                    ->where('warehouse_id', $warehouseId)
                    ->whereNotNull('variation_id')
                    ->where('quantity', '>', 0)
                    ->value('variation_id');

                $variationId = $stockVarId ?: $product->variations()->first()?->id;
            }

            $quantity = (float) ($d['quantity'] ?? 1);
            if ($quantity <= 0) {
                throw new Exception("السطر {$item['line']}: كمية الصنف يجب أن تكون أكبر من صفر.");
            }

            // فحص أصناف السيريال: السيريال لا يمكن استيراده عشوائياً بدون تحديد أرقام السيريال
            if ($product->tracking_type === 'serial') {
                throw new Exception("السطر {$item['line']}: المنتج ({$product->name}) خاضع لتتبع السيريال (Serial Number) ولا يمكن استيراده عبر ملف مبيعات عام دون تخصيص السيريالات.");
            }

            $unitPrice = (float) ($d['unit_price'] ?? $product->selling_price);
            $discount = (float) ($d['item_discount'] ?? ($d['discount_amount'] ?? 0));

            $unitId = $product->unit_id;
            if (!empty($d['product_unit'])) {
                $foundUnit = Unit::where('name', $d['product_unit'])->first();
                if ($foundUnit) {
                    $unitId = $foundUnit->id;
                }
            }

            $linePayload = [
                'product_id' => $product->id,
                'variation_id' => $variationId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'unit_id' => $unitId,
                'notes' => $d['item_description'] ?? null,
            ];

            if (isset($d['item_tax']) && $d['item_tax'] !== '') {
                $linePayload['tax_amount'] = (float) $d['item_tax'];
            }

            $linesData[] = $linePayload;
        }

        return $linesData;
    }
}
