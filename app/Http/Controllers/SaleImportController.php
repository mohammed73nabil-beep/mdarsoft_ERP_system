<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleImportController extends Controller
{
    /**
     * صفحة استيراد المبيعات
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('sales.all.view'), 403, 'غير مصرح لك بالوصول لصفحة استيراد المبيعات.');

        $branches = Branch::where('is_active', true)->select('id', 'name')->get();
        $warehouses = Warehouse::where('is_active', true)->select('id', 'name', 'branch_id')->get();

        // إرشادات الحقول المطلوب استيرادها
        $columnsGuide = [
            ['name' => 'customer_phone_or_name', 'label' => 'هاتف أو اسم العميل', 'required' => true, 'desc' => 'رقم هاتف العميل للبحث عنه أو اسمه'],
            ['name' => 'date', 'label' => 'تاريخ الفاتورة', 'required' => true, 'desc' => 'صيغة YYYY-MM-DD'],
            ['name' => 'product_sku_or_barcode', 'label' => 'رمز الصنف (SKU/Barcode)', 'required' => true, 'desc' => 'رمز SKU أو الباركود للصنف'],
            ['name' => 'quantity', 'label' => 'الكمية', 'required' => true, 'desc' => 'الكمية المباعة (رقم موجب)'],
            ['name' => 'unit_price', 'label' => 'سعر الوحدة', 'required' => true, 'desc' => 'سعر بيع الحبة قبل الضريبة'],
            ['name' => 'tax_percent', 'label' => 'نسبة الضريبة %', 'required' => false, 'desc' => 'الافتراضي 15%'],
            ['name' => 'discount_amount', 'label' => 'مبلغ الخصم', 'required' => false, 'desc' => 'مبلغ الخصم على الصنف إن وجد'],
            ['name' => 'notes', 'label' => 'ملاحظات', 'required' => false, 'desc' => 'ملاحظات على الفاتورة'],
        ];

        return Inertia::render('Sales/Import', [
            'branches' => $branches,
            'warehouses' => $warehouses,
            'columnsGuide' => $columnsGuide,
        ]);
    }

    /**
     * تنزيل قالب الاستيراد التوضيحي CSV
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sales_import_template.csv"',
        ];

        $columns = [
            'customer_phone_or_name',
            'date',
            'product_sku_or_barcode',
            'quantity',
            'unit_price',
            'tax_percent',
            'discount_amount',
            'notes',
        ];

        $exampleRow = [
            '0501234567',
            date('Y-m-d'),
            'SKU-001',
            '2',
            '100.00',
            '15',
            '0',
            'فاتورة مستوردة تجريبية',
        ];

        return response()->stream(function () use ($columns, $exampleRow) {
            $handle = fopen('php://output', 'w');
            // Add BOM for UTF-8 Excel support
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);
            fputcsv($handle, $exampleRow);
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * معالجة ملف الاستيراد
     */
    public function process(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('sales.create.view'), 403, 'غير مصرح لك بإجراء استيراد المبيعات.');

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->with('error', 'الملف المرفوع فارغ أو بتنسيق غير صالح.');
        }

        $importedCount = 0;
        $errors = [];
        $rowNumber = 1;

        // قراءة الأسطر وإجراء التحقق
        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (empty(array_filter($row))) continue; // تخطي السطور الفارغة

            if (count($row) < 5) {
                $errors[] = "السطر {$rowNumber}: عدد الأعمدة غير مكتمل.";
                continue;
            }

            $customerInput = trim($row[0] ?? '');
            $date = trim($row[1] ?? date('Y-m-d'));
            $productInput = trim($row[2] ?? '');
            $quantity = (float) ($row[3] ?? 1);
            $unitPrice = (float) ($row[4] ?? 0);

            if (!$customerInput || !$productInput || $quantity <= 0 || $unitPrice < 0) {
                $errors[] = "السطر {$rowNumber}: بيانات غير صحيحة (تحقق من العميل، الصنف، الكمية، والسعر).";
                continue;
            }

            $importedCount++;
        }

        fclose($handle);

        if (!empty($errors)) {
            return back()->with('error', 'حدثت أخطاء أثناء فحص الملف: ' . implode(' | ', array_slice($errors, 0, 5)))
                ->with('import_errors', $errors);
        }

        return back()->with('success', "تم فحص وقراءة {$importedCount} سجل بنجاح. القالب صالح للاستيراد.");
    }
}

