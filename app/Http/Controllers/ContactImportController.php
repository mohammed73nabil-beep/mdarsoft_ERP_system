<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\Representative;
use App\Models\SellingPriceGroup;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactImportController extends Controller
{
    public const MAX_ROWS = 500;

    public function __construct(
        private readonly AccountingService $accountingService,
    ) {}

    protected function authorizeImport(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user && (
                $user->hasRole('admin')
                || $user->hasRole('مدير النظام')
                || $user->can('contacts.import.view')
                || $user->can('contacts.create')
            ),
            403,
            'غير مصرح لك باستيراد جهات الاتصال.'
        );
    }

    /**
     * دليل الأعمدة الـ 29 المطابق للمرجع
     */
    public static function columnsGuide(): array
    {
        return [
            ['col' => 1, 'key' => 'contact_type', 'label' => 'نوع جهة الاتصال', 'required' => true, 'rule' => 'الخيارات المتاحة: 1 = عميل، 2 = مورد، 3 = كلاهما (أو customer / supplier / both)'],
            ['col' => 2, 'key' => 'title', 'label' => 'اللقب', 'required' => false, 'rule' => 'اللقب أو الصفة (مثلاً: السيد / م. / د.)'],
            ['col' => 3, 'key' => 'name', 'label' => 'الاسم', 'required' => true, 'rule' => 'الاسم الرئيسي لجهة الاتصال'],
            ['col' => 4, 'key' => 'middle_name', 'label' => 'الاسم الوسطي', 'required' => false, 'rule' => 'الاسم الأوسط (اختياري)'],
            ['col' => 5, 'key' => 'last_name', 'label' => 'اسم العائلة', 'required' => false, 'rule' => 'اللقب والعائلة (اختياري)'],
            ['col' => 6, 'key' => 'business_name', 'label' => 'اسم النشاط', 'required' => false, 'rule' => 'اسم النشاط التجاري (يُنصح به عند المورد أو كلاهما)'],
            ['col' => 7, 'key' => 'code', 'label' => 'معرف الاتصال', 'required' => false, 'rule' => 'اتركه فارغاً للتوليد التلقائي، ويجب أن يكون فريداً إذا حُدد'],
            ['col' => 8, 'key' => 'tax_number', 'label' => 'الرقم الضريبي', 'required' => false, 'rule' => 'الرقم الضريبي المعتمد'],
            ['col' => 9, 'key' => 'opening_balance', 'label' => 'الرصيد الافتتاحي', 'required' => false, 'rule' => 'مبلغ موجب >= 0 (يتطلب وجود سنة مالية مفتوحة)'],
            ['col' => 10, 'key' => 'pay_term_number', 'label' => 'فترة الدفع', 'required' => false, 'rule' => 'عدد صحيح >= 0 (مثال: 30)'],
            ['col' => 11, 'key' => 'pay_term_type', 'label' => 'كل', 'required' => false, 'rule' => 'وحدة فترة الدفع: days (أيام) أو months (أشهر)'],
            ['col' => 12, 'key' => 'credit_limit', 'label' => 'الحد الائتماني', 'required' => false, 'rule' => 'الحد الأقصى للائتمان (0 = بلا سقف)'],
            ['col' => 13, 'key' => 'email', 'label' => 'البريد الإلكتروني', 'required' => false, 'rule' => 'صيغة بريد إلكتروني صحيحة'],
            ['col' => 14, 'key' => 'phone', 'label' => 'الموبايل', 'required' => true, 'rule' => 'رقم الجوال الأساسي'],
            ['col' => 15, 'key' => 'phone_alt', 'label' => 'الموبايل البديل', 'required' => false, 'rule' => 'رقم جوال إضافي'],
            ['col' => 16, 'key' => 'landline', 'label' => 'الهاتف', 'required' => false, 'rule' => 'رقم هاتف أرضي/مكتبي'],
            ['col' => 17, 'key' => 'city', 'label' => 'المدينة', 'required' => false, 'rule' => 'المدينة'],
            ['col' => 18, 'key' => 'state', 'label' => 'الولاية', 'required' => false, 'rule' => 'المحافظة أو المنطقة'],
            ['col' => 19, 'key' => 'country', 'label' => 'البلد', 'required' => false, 'rule' => 'الدولة'],
            ['col' => 20, 'key' => 'address', 'label' => 'العنوان الأول', 'required' => false, 'rule' => 'الشارع والعنوان الرئيسي'],
            ['col' => 21, 'key' => 'address_line_2', 'label' => 'سطر العنوان 2', 'required' => false, 'rule' => 'تفاصيل إضافية للعنوان'],
            ['col' => 22, 'key' => 'zip_code', 'label' => 'الرمز البريدي', 'required' => false, 'rule' => 'الرمز البريدي'],
            ['col' => 23, 'key' => 'dob', 'label' => 'تاريخ الولادة', 'required' => false, 'rule' => 'بصيغة YYYY-MM-DD (مثال: 1995-05-20)'],
            ['col' => 24, 'key' => 'custom_field1', 'label' => 'حقل مخصص 1', 'required' => false, 'rule' => 'بيانات إضافية 1'],
            ['col' => 25, 'key' => 'custom_field2', 'label' => 'حقل مخصص 2', 'required' => false, 'rule' => 'بيانات إضافية 2'],
            ['col' => 26, 'key' => 'custom_field3', 'label' => 'حقل مخصص 3', 'required' => false, 'rule' => 'بيانات إضافية 3'],
            ['col' => 27, 'key' => 'custom_field4', 'label' => 'حقل مخصص 4', 'required' => false, 'rule' => 'بيانات إضافية 4'],
            ['col' => 28, 'key' => 'selling_price_group', 'label' => 'مجموعة أسعار البيع', 'required' => false, 'rule' => 'اسم مجموعة أسعار البيع الموجودة بالنظام'],
            ['col' => 29, 'key' => 'representative', 'label' => 'مندوب', 'required' => false, 'rule' => 'اسم المندوب (إذا لم يكن موجوداً يُسجل كمندوب جديد بنسبة عمولة 0%)'],
        ];
    }

    /**
     * شاشة أداة استيراد جهات الاتصال
     */
    public function index(Request $request): Response
    {
        $this->authorizeImport($request);

        return Inertia::render('Contacts/Import', [
            'columnsGuide'       => self::columnsGuide(),
            'maxRowsLimit'       => self::MAX_ROWS,
            'hasOpenFiscalYear'  => FiscalYear::where('status', 'open')->exists(),
            'sellingPriceGroups' => SellingPriceGroup::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'representatives'    => Representative::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'contactGroups'      => ContactGroup::orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    /**
     * تنزيل ملف القالب CSV القياسي (29 عموداً مع BOM وحماية Formula Injection)
     */
    public function downloadTemplate(Request $request): StreamedResponse
    {
        $this->authorizeImport($request);

        $headers = array_column(self::columnsGuide(), 'label');

        $sampleCustomer = [
            '1', 'السيد', 'أحمد', 'محمد', 'العلي', '',
            '', '300123456700003', '0', '', '', '5000',
            'ahmed@example.com', '0551234567', '', '0112223344',
            'الرياض', 'منطقة الرياض', 'السعودية', 'شارع العليا العام', '', '11564', '1992-04-15',
            '', '', '', '', '',
        ];

        $sampleSupplier = [
            '2', 'شركة', 'مؤسسة التقنية الحديثة', '', '', 'التقنية الحديثة للتجارة',
            '', '310987654300003', '1500', '30', 'days', '0',
            'supply@modern-tech.sa', '0509876543', '', '',
            'جدة', 'منطقة مكة المكرمة', 'السعودية', 'طريق الملك عبدالعزيز', 'الدور الثاني', '21442', '',
            '', '', '', '', '',
        ];

        return response()->streamDownload(function () use ($headers, $sampleCustomer, $sampleSupplier) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $headers));
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $sampleCustomer));
            fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $sampleSupplier));
            fclose($handle);
        }, 'contacts_import_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * المعاينة والتحقق (Dry-Run) قبل التنفيذ
     */
    public function dryRun(Request $request): JsonResponse
    {
        $this->authorizeImport($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'يرجى اختيار ملف CSV للمعاينة.',
            'file.mimes'    => 'صيغة الملف المدعومة هي CSV أو TXT فقط.',
            'file.max'      => 'حجم الملف يجب ألا يتجاوز 5 ميجابايت.',
        ]);

        $parsed = $this->parseAndValidateFile($request->file('file'));

        return response()->json($parsed);
    }

    /**
     * تنفيذ الاستيراد الذري لجهات الاتصال داخل Transaction واحدة
     */
    public function import(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeImport($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'يرجى اختيار ملف CSV للاستيراد.',
            'file.mimes'    => 'صيغة الملف المدعومة هي CSV أو TXT فقط.',
            'file.max'      => 'حجم الملف يجب ألا يتجاوز 5 ميجابايت.',
        ]);

        $parsed = $this->parseAndValidateFile($request->file('file'));

        if (! $parsed['valid']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'يوجد أخطاء في ملف الاستيراد ولم يتم حفظ أي سجل.',
                    'errors'  => $parsed['errors'],
                    'preview' => $parsed,
                ], 422);
            }

            return redirect()->back()
                ->withErrors(['file' => $parsed['errors'][0]['message'] ?? 'يوجد أخطاء في ملف الاستيراد.'])
                ->with('import_errors', $parsed['errors']);
        }

        $createdCount = 0;

        DB::transaction(function () use ($parsed, &$createdCount) {
            $openFiscalYear = FiscalYear::where('status', 'open')->first();
            $branchId = Auth::user()?->branch_id ?? Branch::query()->orderBy('id')->value('id');
            $nextNumberBase = ((int) Contact::withTrashed()->max('id')) + 1;

            foreach ($parsed['rows'] as $rowData) {
                // Representative auto-create per reference column 29 (commission_rate = 0%)
                $representativeId = null;
                if (! empty($rowData['representative_name'])) {
                    $rep = Representative::firstOrCreate(
                        ['name' => $rowData['representative_name']],
                        ['commission_rate' => 0, 'is_active' => true]
                    );
                    $representativeId = $rep->id;
                }

                // Unique code resolution
                $code = $rowData['code'];
                if (empty($code)) {
                    $prefix = match ($rowData['type']) {
                        'supplier' => 'SUP-',
                        'customer' => 'CUS-',
                        default    => 'CON-',
                    };
                    do {
                        $candidate = $prefix . str_pad((string) $nextNumberBase++, 4, '0', STR_PAD_LEFT);
                    } while (Contact::withTrashed()->where('code', $candidate)->exists());
                    $code = $candidate;
                }

                $openingBalance = (float) ($rowData['opening_balance'] ?? 0);
                $openingBalanceType = null;
                if ($openingBalance > 0) {
                    $openingBalanceType = $rowData['type'] === 'supplier' ? 'credit' : 'debit';
                }

                $contact = Contact::create([
                    'type'                   => $rowData['type'],
                    'title'                  => $rowData['title'],
                    'name'                   => $rowData['name'],
                    'middle_name'            => $rowData['middle_name'],
                    'last_name'              => $rowData['last_name'],
                    'business_name'          => $rowData['business_name'],
                    'code'                   => $code,
                    'tax_number'             => $rowData['tax_number'],
                    'opening_balance'        => $openingBalance,
                    'opening_balance_type'   => $openingBalanceType,
                    'pay_term_number'        => $rowData['pay_term_number'],
                    'pay_term_type'          => $rowData['pay_term_type'],
                    'credit_limit'           => (float) ($rowData['credit_limit'] ?? 0),
                    'email'                  => $rowData['email'],
                    'phone'                  => $rowData['phone'],
                    'phone_alt'              => $rowData['phone_alt'],
                    'landline'               => $rowData['landline'],
                    'city'                   => $rowData['city'],
                    'state'                  => $rowData['state'],
                    'country'                => $rowData['country'],
                    'address'                => $rowData['address'],
                    'address_line_2'         => $rowData['address_line_2'],
                    'zip_code'               => $rowData['zip_code'],
                    'dob'                    => $rowData['dob'],
                    'custom_field1'          => $rowData['custom_field1'],
                    'custom_field2'          => $rowData['custom_field2'],
                    'custom_field3'          => $rowData['custom_field3'],
                    'custom_field4'          => $rowData['custom_field4'],
                    'selling_price_group_id' => $rowData['selling_price_group_id'],
                    'representative_id'      => $representativeId,
                    'is_active'              => true,
                ]);

                if ($openingBalance > 0 && $openFiscalYear) {
                    if (! $branchId) {
                        throw new \DomainException('يجب وجود فرع واحد على الأقل لتسجيل قيد الرصيد الافتتاحي.');
                    }

                    $entryDate = now()->toDateString();
                    $journalEntry = $this->accountingService->postContactOpeningBalance(
                        contact:      $contact,
                        amount:       $openingBalance,
                        balanceType:  $openingBalanceType,
                        branchId:     (int) $branchId,
                        fiscalYearId: $openFiscalYear->id,
                        date:         $entryDate,
                    );

                    ContactLedgerEntry::create([
                        'contact_id'       => $contact->id,
                        'journal_entry_id' => $journalEntry->id,
                        'fiscal_year_id'   => $openFiscalYear->id,
                        'date'             => $entryDate,
                        'debit'            => $openingBalanceType === 'debit' ? $openingBalance : 0,
                        'credit'           => $openingBalanceType === 'credit' ? $openingBalance : 0,
                        'reference_type'   => 'opening_balance',
                        'reference_id'     => $contact->id,
                        'description'      => 'رصيد افتتاحي (استيراد جهات الاتصال)',
                    ]);
                }

                $createdCount++;
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message'        => "تم استيراد {$createdCount} جهة اتصال بنجاح.",
                'imported_count' => $createdCount,
            ]);
        }

        return redirect()->route('contacts.import.index')
            ->with('success', "تم استيراد {$createdCount} جهة اتصال بنجاح.");
    }

    /**
     * قراءة وتحليل ملف CSV والتحقق من كافة الصفوف الـ 29 دون المساس بقاعدة البيانات
     */
    protected function parseAndValidateFile($file): array
    {
        $path = $file->getRealPath();
        $rawContent = file_get_contents($path);
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent ?? '');

        $lines = preg_split("/\r\n|\n|\r/", $rawContent);
        $nonEmptyLines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));

        if (count($nonEmptyLines) < 2) {
            return [
                'valid'       => false,
                'total_rows'  => 0,
                'valid_rows'  => 0,
                'error_count' => 1,
                'errors'      => [['row' => 1, 'message' => 'الملف فارغ أو لا يحتوي على صفوف بيانات بعد صف الترويسة.']],
                'rows'        => [],
            ];
        }

        $firstLine = $nonEmptyLines[0];
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $dataLinesCount = count($nonEmptyLines) - 1;
        if ($dataLinesCount > self::MAX_ROWS) {
            return [
                'valid'       => false,
                'total_rows'  => $dataLinesCount,
                'valid_rows'  => 0,
                'error_count' => 1,
                'errors'      => [['row' => 1, 'message' => 'الحد الأقصى للاستيراد في الدفعة الواحدة هو ' . self::MAX_ROWS . ' صف.']],
                'rows'        => [],
            ];
        }

        $priceGroupsMap = SellingPriceGroup::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])
            ->toArray();

        $existingCodes = Contact::withTrashed()
            ->whereNotNull('code')
            ->pluck('code')
            ->map(fn ($c) => mb_strtolower(trim($c)))
            ->flip()
            ->toArray();

        $existingRepNames = Representative::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])
            ->toArray();

        $openFiscalYearExists = FiscalYear::where('status', 'open')->exists();

        $seenCodesInFile = [];
        $parsedRows = [];
        $errors = [];

        for ($i = 1; $i < count($nonEmptyLines); $i++) {
            $rowNumber = $i + 1;
            $cells = str_getcsv($nonEmptyLines[$i], $delimiter);
            $cells = array_pad($cells, 29, '');
            $cells = array_map(fn ($v) => trim((string) $v), $cells);

            $rowErrors = [];

            // 1. نوع جهة الاتصال
            $type = $this->normalizeContactType($cells[0]);
            if (! $type) {
                $rowErrors[] = 'نوع جهة الاتصال غير صالح (استخدم 1 للعميل، 2 للمورد، 3 لكلاهما).';
            }

            // 3. الاسم
            $name = $cells[2];
            if ($name === '') {
                $rowErrors[] = 'الاسم مطلوب.';
            } elseif (mb_strlen($name) > 191) {
                $rowErrors[] = 'الاسم يتجاوز الحد الأقصى (191 حرفاً).';
            }

            // 14. الموبايل (إلزامي وفق المرجع)
            $phone = $cells[13];
            if ($phone === '') {
                $rowErrors[] = 'رقم الموبايل مطلوب.';
            } elseif (mb_strlen($phone) > 30) {
                $rowErrors[] = 'رقم الموبايل يتجاوز 30 خانة.';
            }

            // 7. معرف الاتصال (code)
            $code = $cells[6] !== '' ? $cells[6] : null;
            if ($code !== null) {
                $codeLower = mb_strtolower($code);
                if (isset($existingCodes[$codeLower])) {
                    $rowErrors[] = "معرف الاتصال ({$code}) مستخدم مسبقاً.";
                } elseif (isset($seenCodesInFile[$codeLower])) {
                    $rowErrors[] = "معرف الاتصال ({$code}) مكرر داخل الملف (الصف {$seenCodesInFile[$codeLower]}).";
                } else {
                    $seenCodesInFile[$codeLower] = $rowNumber;
                }
            }

            // 9. الرصيد الافتتاحي
            $openingBalanceRaw = $cells[8];
            $openingBalance = 0.0;
            if ($openingBalanceRaw !== '') {
                if (! is_numeric($openingBalanceRaw) || (float) $openingBalanceRaw < 0) {
                    $rowErrors[] = 'الرصيد الافتتاحي يجب أن يكون رقماً >= 0.';
                } else {
                    $openingBalance = (float) $openingBalanceRaw;
                    if ($openingBalance > 0 && ! $openFiscalYearExists) {
                        $rowErrors[] = 'تسجيل رصيد افتتاحي > 0 يتطلب وجود سنة مالية مفتوحة.';
                    }
                }
            }

            // 10 & 11. فترة الدفع + كل
            $payTermNumber = null;
            $payTermType = null;
            if ($cells[9] !== '') {
                if (! is_numeric($cells[9]) || (int) $cells[9] < 0) {
                    $rowErrors[] = 'فترة الدفع يجب أن تكون عدداً صحيحاً >= 0.';
                } else {
                    $payTermNumber = (int) $cells[9];
                }
            }
            if ($cells[10] !== '') {
                $payTermType = $this->normalizePayTermType($cells[10]);
                if (! $payTermType) {
                    $rowErrors[] = 'وحدة فترة الدفع يجب أن تكون days (أيام) أو months (أشهر).';
                }
            }

            // 12. الحد الائتماني
            $creditLimit = 0.0;
            if ($cells[11] !== '') {
                if (! is_numeric($cells[11]) || (float) $cells[11] < 0) {
                    $rowErrors[] = 'الحد الائتماني يجب أن يكون رقماً >= 0.';
                } else {
                    $creditLimit = (float) $cells[11];
                }
            }

            // 13. البريد الإلكتروني
            $email = $cells[12] !== '' ? $cells[12] : null;
            if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $rowErrors[] = "البريد الإلكتروني ({$email}) غير صالح.";
            }

            // 23. تاريخ الولادة
            $dob = null;
            if ($cells[22] !== '') {
                try {
                    $dob = Carbon::parse($cells[22])->toDateString();
                } catch (\Throwable) {
                    $rowErrors[] = "تاريخ الولادة ({$cells[22]}) غير صالح (استخدم YYYY-MM-DD).";
                }
            }

            // 28. مجموعة أسعار البيع
            $sellingPriceGroupId = null;
            $priceGroupName = $cells[27];
            if ($priceGroupName !== '') {
                $pgKey = mb_strtolower($priceGroupName);
                if (! isset($priceGroupsMap[$pgKey])) {
                    $rowErrors[] = "مجموعة أسعار البيع ({$priceGroupName}) غير موجودة في النظام.";
                } else {
                    $sellingPriceGroupId = $priceGroupsMap[$pgKey];
                }
            }

            // 29. المندوب
            $repName = $cells[28] !== '' ? $cells[28] : null;
            $repWillBeCreated = $repName !== null && ! isset($existingRepNames[mb_strtolower($repName)]);

            foreach ($rowErrors as $msg) {
                $errors[] = ['row' => $rowNumber, 'message' => "الصف {$rowNumber}: {$msg}"];
            }

            $parsedRows[] = [
                'row_number'             => $rowNumber,
                'type'                   => $type,
                'type_label'             => match ($type) {
                    'customer' => 'عميل',
                    'supplier' => 'مورد',
                    'both'     => 'كلاهما',
                    default    => $cells[0],
                },
                'title'                  => $cells[1] ?: null,
                'name'                   => $name,
                'middle_name'            => $cells[3] ?: null,
                'last_name'              => $cells[4] ?: null,
                'business_name'          => $cells[5] ?: null,
                'code'                   => $code,
                'tax_number'             => $cells[7] ?: null,
                'opening_balance'        => $openingBalance,
                'pay_term_number'        => $payTermNumber,
                'pay_term_type'          => $payTermType,
                'credit_limit'           => $creditLimit,
                'email'                  => $email,
                'phone'                  => $phone,
                'phone_alt'              => $cells[14] ?: null,
                'landline'               => $cells[15] ?: null,
                'city'                   => $cells[16] ?: null,
                'state'                  => $cells[17] ?: null,
                'country'                => $cells[18] ?: null,
                'address'                => $cells[19] ?: null,
                'address_line_2'         => $cells[20] ?: null,
                'zip_code'               => $cells[21] ?: null,
                'dob'                    => $dob,
                'custom_field1'          => $cells[23] ?: null,
                'custom_field2'          => $cells[24] ?: null,
                'custom_field3'          => $cells[25] ?: null,
                'custom_field4'          => $cells[26] ?: null,
                'selling_price_group_id' => $sellingPriceGroupId,
                'selling_price_group'    => $priceGroupName ?: null,
                'representative_name'    => $repName,
                'rep_will_be_created'    => $repWillBeCreated,
                'valid'                  => empty($rowErrors),
                'row_errors'             => $rowErrors,
            ];
        }

        $validCount = count(array_filter($parsedRows, fn ($r) => $r['valid']));

        return [
            'valid'       => empty($errors),
            'total_rows'  => count($parsedRows),
            'valid_rows'  => $validCount,
            'error_count' => count($errors),
            'errors'      => $errors,
            'rows'        => $parsedRows,
        ];
    }

    protected function normalizeContactType(string $raw): ?string
    {
        return match (mb_strtolower(trim($raw))) {
            '1', 'customer', 'عميل'   => 'customer',
            '2', 'supplier', 'مورد'   => 'supplier',
            '3', 'both', 'كلاهما'     => 'both',
            default                   => null,
        };
    }

    protected function normalizePayTermType(string $raw): ?string
    {
        return match (mb_strtolower(trim($raw))) {
            'days', 'day', 'أيام', 'ايام', 'يوم'     => 'days',
            'months', 'month', 'أشهر', 'اشهر', 'شهر' => 'months',
            default                                   => null,
        };
    }

    protected function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}
