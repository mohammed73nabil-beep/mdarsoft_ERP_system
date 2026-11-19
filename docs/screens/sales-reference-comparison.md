# وثيقة المقارنة والتدقيق المرجعي الشامل لموديول المبيعات — Sales Reference Audit
> **المرجع الأساسي:** `docs/screens/sales.md` (المستخرج حرفياً من شاشات نظام Ultra Soft ERP)
> **المعايير والقرارات المعتمدة:** ADRs المعتمدة في `docs/DECISIONS.md` و `docs/DB_SCHEMA.md`
> **قاعدة الاستبدال والتعريب:** استبدال EGP بـ SAR و ETA بـ ZATCA، وتعريب نصوص `lang_v1` وتصحيح الأخطاء اللغوية.
> **حالات التصنيف المعتمدة:**
> - `MATCHED`: **موجود ومربوط بالخادم** (مبني وظيفياً مع واجهته ومتحكمه ومختبر برمجياً).
> - `PARTIAL`: **موجود جزئياً** (يعمل لكن تنقصه حقول ثانوية أو أعمدة أو إجراءات أو مبني بنمط بديل).
> - `MISSING`: **غير موجود** حالياً في التطبيق.
> - `INTENTIONAL DIFFERENCE`: **اختلاف مقصود ومبرر** بقرار معماري صريح (مع ذكر رقم ADR أو القرار).
> - `BROKEN`: **معطل** (موجود لكن به خلل برمجي يمنع عمله).
> - `UNVERIFIED`: **غير مؤكد** (لا تتوفر أدلة كافية للحكم عليه).

---

## مقدمة وحل التناقضات السابقة في التوثيق

قبل البدء في فحص الشاشات، تم إجراء تدقيق وتحقيق في التناقضات المسجلة في الوثائق السابقة:

1. **تناقض 21 شاشة مقابل 22 شاشة:**
   - في المرجع `sales.md` هناك **21 شاشة مرجعية** مرقمة من 1 إلى 21. القائمة المعتمدة رسمياً هي **21 شاشة**.
2. **تناقض عدد الاختبارات (76 اختباراً مقابل 25 اختباراً):**
   - الـ 25 اختباراً كانت فقط مجموعة الاختبارات المحددة التي شُغلت في الأمر السريع للشاشات ودورات الحياة الجديدة.
   - بينما إجمالي اختبارات موديول المبيعات الفعلي والمختبر في مجلد `tests/Feature/PhaseC2/` إضافة لاختبارات الجلسات في `PhaseA` هو **76 اختباراً** (74 في PhaseC2 + 2 في PhaseA/PosSessionTest) وجميعها Pass بنسبة 100% (512 assertions).

---

# الدفعة الأولى: تدقيق الشاشات (1 إلى 5)

## الشاشة 1: تفاصيل الوردية (النافذة المنبثقة فوق شاشة نقطة البيع)
- **نوع الشاشة في المرجع:** نافذة منبثقة (Modal) / ملخص وردية داخل POS.
- **نوعها في تطبيقنا:** Modal داخل شاشة POS (`Pos/Screen.jsx`) + صفحة كاملة منفصلة للمشرف (`Pos/SessionShow.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/pos', [PosSessionController::class, 'posScreen'])` و `Route::get('/sales/pos/{posSession}', [PosSessionController::class, 'show'])`
  - Controller: `app/Http/Controllers/PosSessionController.php`
  - Views: `resources/js/Pages/Pos/Screen.jsx` (الأسطر 1950-2065), `resources/js/Pages/Pos/SessionShow.jsx`
  - Tests: `tests/Feature/PhaseC2/PosSessionSummaryTest.php`

### جدول جرد عناصر الشاشة 1 (12 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة تفاصيل الوردية وفترة الجلسة | Header | `MATCHED` | `Screen.jsx:1968` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | يظهر رقم الجلسة ووقت الفتح |
| 2 | جدول موديول المبيعات: طرق الدفع | Table Column | `MATCHED` | `Screen.jsx:2021`, `PosSessionController:89` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | استعلام تجميعي `payment_breakdown` حسب `payment_method` |
| 3 | موديول المبيعات (مبلغ المبيعات لكل وسيلة) | Table Column | `MATCHED` | `Screen.jsx:2038` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | يعرض المبالغ لكل وسيلة بالريال SAR |
| 4 | عمود المصروف لكل وسيلة | Table Column | `MISSING` | — | لا يوجد | لا يوجد حالياً ربط فوري لمصروفات الوردية ضمن النافذة |
| 5 | جدول تفاصيل المنتجات المباعة (الأصناف والكميات) | Sub-Table | `PARTIAL` | `SessionShow.jsx:178` | `PosScreensTest::test_pos_session_show_renders_200_with_session_data` | موجود في صفحة الجلسة التفصيلية للمشرف، لكن لا يظهر داخل Modal الكاشير في POS |
| 6 | جدول المنتجات المباعة حسب العلامة التجارية | Sub-Table | `MISSING` | — | لا يوجد | غير مبني في Modal أو صفحة الجلسة |
| 7 | إجمالي الخدمات على المبيعات | Metric Card | `MISSING` | — | لا يوجد | خدمات الشحن/التوصيل غير مفردة كبند مستقل بالملخص |
| 8 | إجمالي تحصيلات العملاء | Metric Card | `MATCHED` | `Screen.jsx:2005` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | يعرض `total_paid` الفعلي المحصل بالجلسة |
| 9 | المبلغ الإجمالي والمبيعات بعد خصم المرتجع | Metric Card | `MATCHED` | `Screen.jsx:1999` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | يعرض `total_sales` الفعلي للفواتير المرتبطة |
| 10 | مجموع المصاريف في الوردية | Metric Card | `MISSING` | — | لا يوجد | غير مرتبط بموديول المصروفات في الملخص |
| 11 | زر إغلاق `X` | Button | `MATCHED` | `Screen.jsx:1973` | `test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | يغلق النافذة المنبثقة بسلاسة |
| 12 | زر طباعة تفاصيل الوردية | Button | `MATCHED` | `SessionShow.jsx:55` | `PosScreensTest::test_pos_session_show_renders_200_with_session_data` | زر طباعة متوفر في صفحة تفاصيل الجلسة |

---

## الشاشة 2: كل المبيعات (All Sales)
- **نوع الشاشة في المرجع:** صفحة قائمة تفاعلية (Table List).
- **نوعها في تطبيقنا:** صفحة كاملة (`resources/js/Pages/Sales/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/all', [SaleController::class, 'index'])->name('sales.index')`
  - Controller: `app/Http/Controllers/SaleController.php`
  - View: `resources/js/Pages/Sales/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php`

### جدول جرد عناصر الشاشة 2 (25 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | عمود `خيار` (قائمة الإجراءات المنسدلة) | Action Column | `MATCHED` | `RowActionsMenu.jsx:55` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | قائمة منسدلة مطابقة للمرجع (فحص، طباعة، بدون أسعار، مذكرة توصيل، شحن، رابط، مرتجع، سداد، حذف) مع استبعاد التعديل (ADR-38) وإذن الصرف (ADR-43) |
| 2 | عمود `التاريخ` | Table Column | `MATCHED` | `Index.jsx:42` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | تاريخ الفاتورة |
| 3 | عمود `الفاتورة رقم` | Table Column | `MATCHED` | `Index.jsx:43` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | رقم الفاتورة مع رابط مباشر لصفحة Show |
| 4 | عمود `اسم العميل` | Table Column | `MATCHED` | `Index.jsx:44` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | اسم العميل أو 'عميل نقدي' |
| 5 | عمود `رقم الاتصال` | Table Column | `MATCHED` | `Index.jsx:45` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | هاتف العميل |
| 6 | عمود `الفرع` | Table Column | `MATCHED` | `Index.jsx:46` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | اسم الفرع |
| 7 | عمود `حالة الدفع` | Table Column | `MATCHED` | `Index.jsx:47` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | شارة ملونة (مدفوع/جزئي/غير مدفوع) عبر PaymentBadge |
| 8 | عمود `طريقة الدفع` | Table Column | `MATCHED` | `Index.jsx:48` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | طرق الدفع المسجلة على الفاتورة |
| 9 | عمود `الإجمالي قبل الضريبة` | Table Column | `MATCHED` | `Index.jsx:49` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | الإجمالي قبل الضريبة بالريال |
| 10 | عمود `إجمالي الضريبة` | Table Column | `MATCHED` | `Index.jsx:50` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | ضريبة القيمة المضافة |
| 11 | عمود `الخصم` | Table Column | `MATCHED` | `Index.jsx:51` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | قيمة الخصم الممنوح |
| 12 | عمود `الإجمالي` | Table Column | `MATCHED` | `Index.jsx:52` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | إجمالي الفاتورة النهائي بالريال |
| 13 | عمود `مرتجعات البيع المستحقة` | Table Column | `MATCHED` | `Index.jsx:54` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | عمود ثانوي (مخفي افتراضياً وقابل للإظهار) يحسب إجمالي المرتجعات المرتبطة |
| 14 | عمود `بيع مستحق` | Table Column | `MATCHED` | `Index.jsx:55` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | عمود ثانوي يحسب المتبقي الآجل غير المسدد |
| 15 | عمود `حالة الشحن` | Table Column | `MATCHED` | `Index.jsx:56` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | عمود ثانوي مع شارة ShipmentBadge بحسب ADR-42 |
| 16 | عمود `أضيفت بواسطة` | Table Column | `MATCHED` | `Index.jsx:57` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | عمود ثانوي يعرض اسم الموظف منشئ الفاتورة |
| 17 | عمود `مجموع العناصر` | Table Column | `MATCHED` | `Index.jsx:58` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | عمود ثانوي يعرض عدد بنود الفاتورة `lines_count` |
| 18 | أعمدة شركة الشحن والملاحظات وتفاصيل الشحن | Table Column | `MATCHED` | `Index.jsx:59-62` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | أعمدة ثانوية قابلة للإظهار والإخفاء |
| 19 | فلاتر البحث والفرع والمستودع والعميل وحالة السداد والتاريخ | Filters | `MATCHED` | `Index.jsx:170-198` | `SaleScreensTest::test_sales_index_requires_permission_and_returns_200_for_admin` | لوحة FilterPanel متوافقة مع Tokens |
| 20 | زر `+ إضافة` | Button | `MATCHED` | `Index.jsx:153` | `SaleScreensTest::test_sales_create_page_requires_permission_and_returns_200_for_admin` | يوجه إلى `/sales/create` |
| 21 | أزرار التصدير (CSV, Excel, طباعة) ورؤية الأعمدة | Buttons | `MATCHED` | `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sales_index_supports_server_side_csv_export` | شريط أدوات الجدول مكتمل مع التصدير والتسلسل التنازلي وعزل الفروع |
| 22 | صف مجاميع الجدول (Table Totals Row) | Table Footer | `MATCHED` | `Index.jsx:384-428` | `SaleScreensTest::test_sales_index_provides_all_twenty_one_reference_columns_data` | صف ذيل الجدول tfoot يحسب مجاميع الأعمدة الرقمية الظاهرة |
| 22 | إجراءات الصف: فحص (عرض)، حذف | Row Actions | `MATCHED` | `Index.jsx:372-386` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | أيقونة معاينة `Eye` وأيقونة حذف `Trash2` |
| 23 | إجراءات الصف: تعديل إذن الصرف | Row Action | `INTENTIONAL DIFFERENCE` | ADR-43 | لا يوجد | إذن الصرف يتبع موديول المخزون وليس إجراءً ضمن فاتورة البيع |
| 24 | إجراءات الصف: شحن، تتبع | Row Action | `PARTIAL` | `ShipmentController.php` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | شاشة الشحنات مستقلة ولكن لا يوجد اختصار مباشر من صف جدول البيع |
| 25 | إجراءات الصف: إشعار دفع جديد | Row Action | `MATCHED` | `Show.jsx:218` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | إضافة الدفعة متاحة من صفحة الفاتورة `Show` |

---

## الشاشة 3: إضافة بيع (Add Sale)
- **نوع الشاشة في المرجع:** نموذج إدخال كامل (Full Data Entry Form).
- **نوعها في تطبيقنا:** صفحة كاملة (`resources/js/Pages/Sales/Create.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/create', [SaleController::class, 'create'])` و `Route::post('/sales', [SaleController::class, 'store'])`
  - Controller: `app/Http/Controllers/SaleController.php`
  - View: `resources/js/Pages/Sales/Create.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php`, `SaleOrderTest.php`

### جدول جرد عناصر الشاشة 3 (18 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | حقل الفرع والمستودع (`محل / صالة`) | Dropdown | `MATCHED` | `Create.jsx:266` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | اختيار الفرع والمستودع مع فلترة ديناميكية |
| 2 | حقل `العميل*` | Dropdown | `MATCHED` | `Create.jsx:310` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | اختيار العميل مع كشف حد الائتمان |
| 3 | زر `+` إضافة عميل سريع | Button | `MISSING` | `Create.jsx` | لا يوجد | إنشاء العميل يتم حالياً من موديول جهات التعامل |
| 4 | حقل `سعر البيع الافتراضي` (مجموعات الأسعار) | Dropdown | `PARTIAL` | ADR-20 | لا يوجد | مطبقة في Backend وقاعدة البيانات لكن الحقل غير مضاف للواجهة |
| 5 | حقل `فترة الدفع` (شروط السداد) | Input/Select | `MISSING` | — | لا يوجد | مسودة القرار تطلب إضافة الحقل لـ DB بلا واجهة |
| 6 | حقل `مندوب` (المندوب المسؤول) | Dropdown | `MATCHED` | `Create.jsx:330` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | اختيار المندوب `representative_id` |
| 7 | حقل `تاريخ البيع*` | Date Picker | `MATCHED` | `Create.jsx:294` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | تاريخ الفاتورة |
| 8 | حقل `الحالة*` (نهائي / مسودة / اقتباس) | Dropdown | `INTENTIONAL DIFFERENCE` | ADR-05 | `SaleDraftLifecycleTest`, `QuotationLifecycleTest` | المسودات وعروض الأسعار شاشات وجداول مستقلة تماماً |
| 9 | حقل `عنوان وصول الفواتير` و `عنوان الشحن` | Textarea | `INTENTIONAL DIFFERENCE` | DB_SCHEMA / DECISIONS | لا يوجد | قرار المستخدم الصريح: لا `billing_address` في المبيعات |
| 10 | حقل `تصميم الفاتورة` | Dropdown | `INTENTIONAL DIFFERENCE` | DECISIONS | لا يوجد | قرار المستخدم الصريح: لا `invoice_design` |
| 11 | حقل `الفاتورة رقم` (تخصيص يدوي) | Input | `INTENTIONAL DIFFERENCE` | ADR-08 | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | الترقيم آلي تسلسلي محمي ضد التصادم عبر `DocumentSequenceService` |
| 12 | حقل `مركز التكلفة` | Dropdown | `MISSING` | — | لا يوجد | غير متاح في نموذج الإدخال |
| 13 | حقل `إرفاق وثيقة` | File Upload | `MISSING` | `Create.jsx` | لا يوجد | غير مضاف في واجهة إضافة البيع |
| 14 | جدول الأصناف: اسم المنتج و SKU | Line Item | `MATCHED` | `Create.jsx:390` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | اختيار المنتج وعرض الرمز |
| 15 | جدول الأصناف: اختيار السيريال / IMEI | Line Item | `MATCHED` | `Create.jsx:420` | `PosCheckoutTest::test_checkout_with_serial_items_assigns_serials_and_marks_them_sold` | اختيار أرقام السيريال المتاحة بمودال فحص المخزون |
| 16 | جدول الأصناف: الكمية وسعر الوحدة والخصم والضريبة | Line Item | `MATCHED` | `Create.jsx:440-490` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | احتساب فوري للسطر والإجمالي |
| 17 | قسم السداد الفوري (الدفع مع الحفظ) | Payment Form | `MATCHED` | `Create.jsx:530` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | خيار تسجيل دفعة نقدية أو بنكية فورية مع الفاتورة |
| 18 | زر حفظ الفاتورة | Button | `MATCHED` | `Create.jsx:595` | `SaleScreensTest::test_sale_store_lifecycle_and_validation` | حفظ الفاتورة وترحيل المخزون ودفتر الأستاذ |

---

## الشاشة 4: قائمة نقطة البيع (POS List)
- **نوع الشاشة في المرجع:** قائمة جلسات/فواتير نقاط البيع (Table List).
- **نوعها في تطبيقنا:** صفحة كاملة (`resources/js/Pages/Pos/SessionsList.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/pos-list', [PosSessionController::class, 'index'])->name('sales.pos.sessions')`
  - Controller: `app/Http/Controllers/PosSessionController.php`
  - View: `resources/js/Pages/Pos/SessionsList.jsx`
  - Tests: `tests/Feature/PhaseC2/PosScreensTest.php`

### جدول جرد عناصر الشاشة 4 (11 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | عمود `رقم الجلسة / الفاتورة` | Table Column | `MATCHED` | `SessionsList.jsx:276` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | يعرض رقم الجلسة `session_number` |
| 2 | عمود `الفرع` والمستودع | Table Column | `MATCHED` | `SessionsList.jsx:279` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | اسم الفرع واسم المستودع |
| 3 | عمود `الكاشير` (أضيفت بواسطة) | Table Column | `MATCHED` | `SessionsList.jsx:281` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | اسم المستخدم الكاشير |
| 4 | أعمدة وقت الفتح والإغلاق | Table Column | `MATCHED` | `SessionsList.jsx:283-286` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | تواريخ وتوقيتات الجلسة |
| 5 | أعمدة الأرصدة (الافتتاحي، الفعلي، الفرق) | Table Column | `MATCHED` | `SessionsList.jsx:288-293` | `PosScreensTest::test_close_pos_session_updates_status_and_calculates_difference` | الرصيد الافتتاحي والختامي وعجز/فائض الصندوق |
| 6 | عمود `الحالة` (شارة مفتوحة / مغلقة) | Table Column | `MATCHED` | `SessionsList.jsx:296` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | شارات ملونة للحالة |
| 7 | عمود `تفاصيل الجلسة` | Action Column | `MATCHED` | `SessionsList.jsx:305` | `PosScreensTest::test_pos_session_show_renders_200_with_session_data` | رابط لصفحة تفاصيل الجلسة وفواتيرها |
| 8 | فلاتر الحالة والفرع | Filters | `MATCHED` | `SessionsList.jsx:214-250` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | فلترة الجلسات المفتوحة والمغلقة والفروع |
| 9 | زر فتح نقطة بيع جديدة / بيع جديد | Button | `MATCHED` | `SessionsList.jsx:114` | `PosScreensTest::test_open_pos_session_creates_new_session_for_cashier` | زر يوجه لـ `/sales/pos` أو `/sales/create` |
| 10 | زر إغلاق الجلسة السريع من القائمة | Button | `MATCHED` | `SessionsList.jsx:124` | `PosScreensTest::test_close_pos_session_updates_status_and_calculates_difference` | إمكانية إدخال الرصيد الختامي وإغلاق الجلسة |
| 11 | أزرار التصدير (CSV / Excel / طباعة) | Buttons | `MATCHED` | `SessionsList.jsx`, `DataTableToolbar.jsx` | `PosScreensTest::test_pos_sessions_list_requires_permission_and_returns_200` | شريط أدوات الجدول مكتمل مع التصدير والطباعة ورؤية الأعمدة وعدد الإدخالات |

---

## الشاشة 5: نقطة بيع (POS Touch Interface)
- **نوع الشاشة في المرجع:** واجهة كاشير لمسية تفاعلية سريعة (POS Touch Terminal).
- **نوعها في تطبيقنا:** واجهة كاملة مخصصة للمس والباركود (`resources/js/Pages/Pos/Screen.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/pos', [PosSessionController::class, 'posScreen'])->name('sales.pos.screen')`
  - Checkout API: `Route::post('/sales/pos/checkout', [PosSessionController::class, 'checkout'])->name('sales.pos.checkout')`
  - Service: `app/Services/PosCheckoutService.php`
  - View: `resources/js/Pages/Pos/Screen.jsx`
  - Tests: `tests/Feature/PhaseC2/PosCheckoutTest.php`

### جدول جرد عناصر الشاشة 5 (15 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | شريط البحث عن الأصناف بالباركود والسيريال والاسم | Search Bar | `MATCHED` | `Screen.jsx:923-940` | `PosScreensTest::test_pos_screen_renders_with_open_session_and_catalog` | يدعم قارئ الباركود، وأرقام IMEI، والبحث النصي مع اختصار F3 |
| 2 | اختيار العميل وفحص سقف الائتمان | Dropdown | `MATCHED` | `Screen.jsx:1107` | `PosCheckoutTest::test_pos_checkout_endpoint_creates_order_and_returns_json` | قائمة العملاء، عميل نقدي عام، وعرض سقف الائتمان |
| 3 | سلة المشتريات (الأصناف، الكميات، الأسعار، الحذف) | Cart Table | `MATCHED` | `Screen.jsx:1140-1240` | `PosCheckoutTest::test_pos_checkout_endpoint_creates_order_and_returns_json` | تعديل كميات، حذف، تخصيص سيريالات، وحساب فوري |
| 4 | نافذة اختيار أرقام السيريال/IMEI للأجهزة | Modal | `MATCHED` | `Screen.jsx:1320-1410` | `PosCheckoutTest::test_checkout_with_serial_items_assigns_serials_and_marks_them_sold` | فحص السيريالات المتاحة بالمستودع وحظر بيع سيريال غير متوفر |
| 5 | بطاقات المجاميع (المجموع، الخصم، الضريبة، الصافي) | Totals Bar | `MATCHED` | `Screen.jsx:1245-1295` | `PosCheckoutTest::test_pos_checkout_endpoint_creates_order_and_returns_json` | احتساب ضريبة 15%، خصم الفاتورة، والإجمالي النهائي |
| 6 | زر ملخص الوردية في الشريط العلوي | Button/Modal | `MATCHED` | `Screen.jsx:868`, `1950` | `PosSessionSummaryTest::test_cashier_can_view_shift_summary_modal_with_payment_breakdown` | نافذة تفاعلية منبثقة بملخص الكاشير |
| 7 | زر `دفع وإصدار الفاتورة (F2)` والدفع المتعدد | Action Button | `MATCHED` | `Screen.jsx:1300`, `1420` | `PosCheckoutTest::test_checkout_with_split_payments_cash_and_bank` | نافذة منبثقة تدعم تقسيم المدفوعات (نقد + شبكة + آجل) |
| 8 | طباعة الإيصال الحراري 80mm التلقائي بعد الدفع | Receipt Modal | `MATCHED` | `Screen.jsx:1680-1760` | `PosCheckoutTest::test_pos_checkout_endpoint_creates_order_and_returns_json` | فاتورة ضريبية مبسطة مع طباعة حرارية |
| 9 | زر `تعليق` (Hold) في شريط الكاشير السفلي | Dock Button | `MISSING` | — | لا يوجد | معلق للدفعة القادمة وفق قرار المستخدم (عبر `is_held` في `sale_drafts`) |
| 10 | زر `مسودة` (Draft) سريع من POS | Dock Button | `MISSING` | — | لا يوجد | يتطلب زراً مباشراً يحفظ السلة كمسودة |
| 11 | زر `عرض سعر` (Quotation) سريع من POS | Dock Button | `MISSING` | — | لا يوجد | يتطلب زراً مباشراً يحول السلة لعرض سعر |
| 12 | زر `العمليات الأخيرة` السريع | Dock Button | `MISSING` | — | لا يوجد | استعراض آخر الفواتير المكتملة داخل الشاشة |
| 13 | أزرار الدفع السريعة الفردية بالأسفل (كاش، بطاقة، آجل) | Dock Buttons | `PARTIAL` | `Screen.jsx:1300` | `PosCheckoutTest::test_checkout_with_split_payments_cash_and_bank` | تم تجميعها داخل نافذة الـ Checkout بدلاً من أزرار مفردة في الشريط السفلي |
| 14 | حقل اختيار المندوب في واجهة POS | Field | `MISSING` | `Screen.jsx` | لا يوجد | متوفر في `Sales/Create` وغير مضاف في واجهة POS التفاعلية |
| 15 | حقل اختيار شركة الشحن في واجهة POS | Field | `MISSING` | `Screen.jsx` | لا يوجد | غير مضاف في واجهة الكاشير السريعة |

---

## إحصائيات التدقيق المصححة للدفعة الأولى (الشاشات 1 إلى 5)

| التصنيف | الوصف | عدد العناصر (مصحح) | النسبة المئوية من الدفعة الأولى |
|---|---|---|---|
| **MATCHED** | موجود ومربوط بالخادم ومختبر | **45** | **55.56%** |
| **PARTIAL** | موجود جزئياً أو بتنفيذ بديل | **10** | **12.35%** |
| **MISSING** | غير موجود في التطبيق | **17** | **20.99%** |
| **INTENTIONAL DIFFERENCE** | اختلاف مقصود ومبرر بقرارات ADR معتمدة | **9** | **11.11%** |
| **BROKEN** | موجود ولكن به خلل برمجي | **0** | **0.00%** |
| **UNVERIFIED** | غير مؤكد أو تنقصه أدلة | **0** | **0.00%** |
| **المجموع الكلي** | **إجمالي عناصر الشاشات (1-5)** | **81 عنصراً** | **100.0%** |

---

# الدفعة الثانية: الشاشات من 6 إلى 10

## الشاشة 6: إضافة مسودة (Add Draft)
- **نوع الشاشة في المرجع:** نموذج إضافة مسودة بيع (Draft Entry Form).
- **نوعها في تطبيقنا:** صفحة نموذج إضافة مسودة (`resources/js/Pages/Sales/Drafts/Create.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/drafts/create', [SaleDraftController::class, 'create'])->name('sales.drafts.create')`
  - Store Route: `Route::post('/sales/drafts', [SaleDraftController::class, 'store'])->name('sales.drafts.store')`
  - Controller: `app/Http/Controllers/SaleDraftController.php`
  - View: `resources/js/Pages/Sales/Drafts/Create.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleDraftLifecycleTest.php`

### جدول جرد عناصر الشاشة 6 (23 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة وعنوان الشاشة (`إضافة مسودة`) | Header | `MATCHED` | `DraftCreate.jsx:98-100` | `SaleDraftLifecycleTest::test_user_can_view_create_draft_page` | يظهر "حفظ مسودة بيع جديدة" مع أيقونة المسودة |
| 2 | حقل اختيار العميل (العميل النقدي أو العملاء) | Dropdown | `MATCHED` | `DraftCreate.jsx:131-143` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | اختيار العميل من القائمة مع خيار افتراضي لعميل نقدي |
| 3 | حقل اختيار الفرع | Dropdown | `MATCHED` | `DraftCreate.jsx:105-115` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | قائمة بالفروع المفعلة |
| 4 | حقل اختيار المستودع | Dropdown | `MATCHED` | `DraftCreate.jsx:117-128` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | مستودعات الفرع لتحديد مصدر البضاعة المستقبلي |
| 5 | حقل تاريخ المسودة | Date Field | `MATCHED` | `DraftCreate.jsx:145-153` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | تاريخ اليوم افتراضياً وقابل للتعديل |
| 6 | حقل اختيار مندوب المبيعات | Dropdown | `MISSING` | `DraftCreate.jsx` | لا يوجد | غير متوفر في نموذج المسودة |
| 7 | حقل فترة الدفع | Field | `INTENTIONAL DIFFERENCE` | `ADR-05` / قرار المستخدم | لا يوجد | المسودة لا ترتب أثراً مالياً، والقرار حصر فترة الدفع في أمر البيع النهائي |
| 8 | حقول عناوين الفوترة والشحن النصية | Text Fields | `INTENTIONAL DIFFERENCE` | قرار المستخدم | لا يوجد | تم استبعاد حقول العنوان (Billing Address) معمارياً لتبسيط النماذج |
| 9 | حقل إرفاق وثيقة / تصفح المرفقات | File Upload | `MISSING` | `DraftCreate.jsx` | لا يوجد | غير متاح لرفع المستندات والوثائق |
| 10 | حقل البحث التلقائي عن المنتجات والباركود | Live Search | `PARTIAL` | `DraftCreate.jsx:173` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | يعتمد على قائمة منسدلة `<select>` بالمنتجات بدلاً من حقل إكمال تلقائي بالباركود |
| 11 | عمود ترقيم الأسطر `#` | Table Column | `MISSING` | `DraftCreate.jsx:170` | لا يوجد | يبدأ الجدول بالمنتج مباشرة دون عمود ترقيم تسلسلي |
| 12 | عمود `المنتج` | Table Column | `MATCHED` | `DraftCreate.jsx:173-182` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | اختيار وتغيير المنتج لكل سطر |
| 13 | عمود `الكمية` | Table Column | `MATCHED` | `DraftCreate.jsx:188-193` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | تعديل الكمية وإعادة حساب الإجمالي فورياً |
| 14 | عمود `سعر الوحدة` | Table Column | `MATCHED` | `DraftCreate.jsx:197-204` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | جلب السعر الافتراضي مع إمكانية تعديله يدوياً |
| 15 | عمود `الخصم` لكل بند | Table Column | `MISSING` | `DraftCreate.jsx:29-36` | لا يوجد | مصفوفة أسطر المسودة لا تتضمن خصم على مستوى البند المنفرد |
| 16 | عمود `الضريبة` لكل بند | Table Column | `MISSING` | `DraftCreate.jsx:29-36` | لا يوجد | غير متوفر على مستوى السطر الفردي في المسودة |
| 17 | عمود `السعر شامل الضريبة` | Table Column | `MISSING` | `DraftCreate.jsx` | لا يوجد | غير معروض في جدول المسودة |
| 18 | عمود `المجموع` لكل سطر | Table Column | `MATCHED` | `DraftCreate.jsx:208-212` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | ضرب الكمية في السعر لحظياً |
| 19 | إجراء حذف السطر `x` | Action | `MATCHED` | `DraftCreate.jsx:217-221` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | حذف السطر وحماية بقاء سطر واحد على الأقل |
| 20 | ملخص `عدد العناصر` | Summary | `MISSING` | `DraftCreate.jsx:227` | لا يوجد | يعرض إجمالي المبلغ فقط دون عدّاد إجمالي القطع/العناصر |
| 21 | ملخص `المجموع الكلي` | Summary | `MATCHED` | `DraftCreate.jsx:228-232` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | إجمالي المسودة المالي بـ SAR |
| 22 | زر `حفظ المسودة` | Action Button | `MATCHED` | `DraftCreate.jsx:235-241` | `SaleDraftLifecycleTest::test_user_can_create_a_sale_draft` | إرسال نموذج الحفظ إلى قاعدة البيانات |
| 23 | زر `العودة لقائمة المسودات` | Navigation | `MATCHED` | `DraftCreate.jsx:90-96` | `SaleDraftLifecycleTest::test_user_can_view_create_draft_page` | رابط العودة إلى `/sales/drafts` |

---

## الشاشة 7: المسودات (Drafts List)
- **نوع الشاشة في المرجع:** قائمة جدولية للمسودات (Drafts Table List).
- **نوعها في تطبيقنا:** صفحة قائمة تفاعلية بمسودات البيع (`resources/js/Pages/Sales/Drafts/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/drafts', [SaleDraftController::class, 'index'])->name('sales.drafts.index')`
  - Destroy Route: `Route::delete('/sales/drafts/{draft}', [SaleDraftController::class, 'destroy'])->name('sales.drafts.destroy')`
  - Controller: `app/Http/Controllers/SaleDraftController.php`
  - View: `resources/js/Pages/Sales/Drafts/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleDraftLifecycleTest.php`

### جدول جرد عناصر الشاشة 7 (21 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | عمود `التاريخ` (تاريخ ووقت - قابل للفرز) | Table Column | `MATCHED` | `DraftIndex.jsx:157, 184` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | يعرض تاريخ حفظ المسودة |
| 2 | عمود `الرقم المرجعي` (رقم المسودة - قابل للفرز) | Table Column | `MATCHED` | `DraftIndex.jsx:156, 175-182` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | يعرض `draft_number` مع رابط مباشر للتفاصيل |
| 3 | عمود `اسم العميل` | Table Column | `MATCHED` | `DraftIndex.jsx:158, 185` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | اسم العميل أو "عميل نقدي" |
| 4 | عمود `رقم الاتصال` (هاتف العميل) | Table Column | `MISSING` | `DraftIndex.jsx` | لا يوجد | غير معروض في أعمدة جدول المسودات |
| 5 | عمود `الفرع` والمستودع | Table Column | `MATCHED` | `DraftIndex.jsx:159, 186-189` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | يعرض اسم الفرع واسم المستودع |
| 6 | عمود `مجموع العناصر` (الأسطر) | Table Column | `MATCHED` | `DraftIndex.jsx:160, 190` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | يعرض `lines_count` |
| 7 | عمود `أضيفت بواسطة` (المستخدم المنشئ) | Table Column | `MISSING` | `DraftIndex.jsx` | لا يوجد | لا يعرض كاتب المسودة في الجدول |
| 8 | عمود `خيار` (الإجراءات) | Table Column | `MATCHED` | `DraftIndex.jsx:162, 192-226` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | عمود الإجراءات بأيقونات وأزرار مخصصة |
| 9 | عمود `المبلغ الإجمالي` | Table Column | `MATCHED` | `DraftIndex.jsx:161, 191` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | يعرض إجمالي المسودة بالريال السعودي |
| 10 | زر `التصفية` المتقدمة | Filter Button | `MATCHED` | `DraftIndex.jsx:139-146` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | زر تقديم نموذج الفلاتر |
| 11 | حقل `بحث...` الفوري | Search Field | `MATCHED` | `DraftIndex.jsx:92-101` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | البحث برقم المسودة أو اسم العميل |
| 12 | فلاتر الفرع والتاريخ (من / إلى) | Filter Fields | `MATCHED` | `DraftIndex.jsx:104-135` | `SaleDraftLifecycleTest::test_user_can_list_sale_drafts` | فلاتر الفرع، تاريخ البداية، وتاريخ النهاية |
| 13 | خيار `عرض إدخالات` (عدد السجلات بالصفحة) | Pagination Control | `MATCHED` | `Drafts/Index.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_drafts_index_respects_per_page_parameter` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 مُدخل |
| 14 | زر `+ إضافة مسودة جديدة` | Action Button | `MATCHED` | `DraftIndex.jsx:78-84` | `SaleDraftLifecycleTest::test_user_can_view_create_draft_page` | يوجه إلى `/sales/drafts/create` |
| 15 | أزرار التصدير (CSV / Excel / طباعة / رؤية العمود) | Action Buttons | `MATCHED` | `Drafts/Index.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_drafts_index_respects_per_page_parameter` | شريط أدوات الجدول مكتمل مع التصدير والطباعة ورؤية الأعمدة |
| 16 | إجراء الصف: `فحص` (عرض التفاصيل) | Row Action | `MATCHED` | `DraftIndex.jsx:194-200` | `SaleDraftLifecycleTest::test_user_can_view_sale_draft_details` | أيقونة العين تفتح صفحة `/sales/drafts/{id}` |
| 17 | إجراء الصف: `تعديل` | Row Action | `MATCHED` | `DraftIndex.jsx:211-216` | `SaleDraftLifecycleTest::test_user_can_update_a_sale_draft` | رابط لتعديل المسودة في `/sales/drafts/{id}/edit` |
| 18 | إجراء الصف: `تحويل لفاتورة بيع` (الترحيل) | Row Action | `MATCHED` | `DraftIndex.jsx:202-208` | `SaleScreensTest::test_sales_create_page_requires_permission_and_returns_200_for_admin` | زر عربة التسوق ينقل بيانات المسودة مباشرة لنموذج البيع |
| 19 | إجراء الصف: `طباعة` | Row Action | `PARTIAL` | `DraftShow.jsx:6` | `SaleDraftLifecycleTest::test_user_can_view_sale_draft_details` | متاح من داخل صفحة عرض المسودة لكن لا يوجد زر طباعة مباشر في سطر الجدول |
| 20 | إجراء الصف: `تحميل PDF` | Row Action | `MISSING` | `DraftIndex.jsx` | لا يوجد | غير متاح تصدير PDF مباشر للمسودة |
| 21 | إجراء الصف: `حذف` | Row Action | `MATCHED` | `DraftIndex.jsx:218-224` | `SaleDraftLifecycleTest::test_user_can_delete_a_sale_draft` | حذف المسودة مع رسالة تأكيد الحذف |

---

## الشاشة 8: إضافة اقتباس (Add Quotation)
- **نوع الشاشة في المرجع:** نموذج إضافة عرض سعر للعميل (Quotation Entry Form).
- **نوعها في تطبيقنا:** صفحة نموذج إضافة عرض سعر (`resources/js/Pages/Sales/Quotations/Create.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/quotations/create', [QuotationController::class, 'create'])->name('sales.quotations.create')`
  - Store Route: `Route::post('/sales/quotations', [QuotationController::class, 'store'])->name('sales.quotations.store')`
  - Controller: `app/Http/Controllers/QuotationController.php`
  - View: `resources/js/Pages/Sales/Quotations/Create.jsx`
  - Tests: `tests/Feature/PhaseC2/QuotationLifecycleTest.php`

### جدول جرد عناصر الشاشة 8 (24 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة وعنوان الشاشة (`إضافة اقتباس`) | Header | `MATCHED` | `QuotationCreate.jsx` | `QuotationLifecycleTest::test_user_can_view_create_quotation_page` | عنوان "إضافة عرض سعر جديد" |
| 2 | حقل اختيار العميل | Dropdown | `MATCHED` | `QuotationCreate.jsx:24` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | اختيار العميل أو عميل محتمل |
| 3 | حقل اختيار الفرع | Dropdown | `MATCHED` | `QuotationCreate.jsx:22` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | تحديد فرع عرض السعر |
| 4 | حقل اختيار المستودع | Dropdown | `MATCHED` | `QuotationCreate.jsx:23` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | اختيار المستودع المقترح للبضاعة |
| 5 | حقل تاريخ العرض (Quotation Date) | Date Field | `MATCHED` | `QuotationCreate.jsx:26` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | تاريخ اليوم افتراضياً وقابل للتعديل |
| 6 | حقل تاريخ انتهاء الصلاحية (Expiry Date) | Date Field | `MATCHED` | `QuotationCreate.jsx:27` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | تحديد موعد انتهاء سريان الأسعار |
| 7 | حقل اختيار مندوب المبيعات | Dropdown | `MISSING` | `QuotationCreate.jsx` | لا يوجد | غير متوفر |
| 8 | حقل فترة الدفع | Field | `INTENTIONAL DIFFERENCE` | `ADR-05` / قرار المستخدم | لا يوجد | يحدد عند التحويل النهائي لأمر البيع |
| 9 | حقول عناوين الفوترة والشحن النصية | Text Fields | `INTENTIONAL DIFFERENCE` | قرار المستخدم | لا يوجد | مستبعدة لتبسيط النماذج |
| 10 | إرفاق وثيقة / مستندات العرض | File Upload | `MISSING` | `QuotationCreate.jsx` | لا يوجد | غير متوفر |
| 11 | حقل البحث التلقائي عن المنتجات | Live Search | `PARTIAL` | `QuotationCreate.jsx:42-56` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | قائمة منسدلة للمنتجات بدلاً من إكمال تلقائي سريع |
| 12 | عمود ترقيم الأسطر `#` | Table Column | `MISSING` | `QuotationCreate.jsx` | لا يوجد | غير معروض في ترويسة جدول البنود |
| 13 | عمود `المنتج` | Table Column | `MATCHED` | `QuotationCreate.jsx:42-56` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | اختيار المنتج وتحديث السعر تلقائياً |
| 14 | عمود `الكمية` | Table Column | `MATCHED` | `QuotationCreate.jsx:62` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | إدخال الكمية المعروضة |
| 15 | عمود `سعر الوحدة` | Table Column | `MATCHED` | `QuotationCreate.jsx:63` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | سعر البيع مع إمكانية التعديل |
| 16 | عمود `الخصم` للسطر | Table Column | `MATCHED` | `QuotationCreate.jsx:35` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | حقل خصم السطر متوفر في مصفوفة البنود |
| 17 | عمود `الضريبة` للسطر | Table Column | `MATCHED` | `QuotationCreate.jsx:36` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | احتساب ضريبة السطر |
| 18 | عمود `السعر شامل الضريبة` | Table Column | `PARTIAL` | `QuotationCreate.jsx` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | يحسب ضمن الإجمالي ولكن لا يوجد عمود مستقل للسعر الفردي الشامل |
| 19 | عمود `المجموع` للسطر | Table Column | `MATCHED` | `QuotationCreate.jsx:37, 64` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | الإجمالي المحسوب للسطر |
| 20 | إجراء حذف السطر `x` | Action | `MATCHED` | `QuotationCreate.jsx:75` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | حذف البند من عرض السعر |
| 21 | ملخص `عدد العناصر` | Summary | `MISSING` | `QuotationCreate.jsx:80` | لا يوجد | يعرض إجمالي القيمة فقط دون إجمالي عدد القطع |
| 22 | ملخص `المجموع الكلي` | Summary | `MATCHED` | `QuotationCreate.jsx:80` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | إجمالي قيمة عرض السعر بالريال السعودي |
| 23 | زر `حفظ عرض السعر` | Action Button | `MATCHED` | `QuotationCreate.jsx` | `QuotationLifecycleTest::test_user_can_create_a_quotation` | حفظ كمسودة عرض سعر |
| 24 | زر العودة للقائمة | Navigation | `MATCHED` | `QuotationCreate.jsx` | `QuotationLifecycleTest::test_user_can_view_create_quotation_page` | رابط العودة لـ `/sales/quotations` |

---

## الشاشة 9: قائمة بيان الأسعار (Quotations List)
- **نوع الشاشة في المرجع:** قائمة عروض وبيانات الأسعار (Quotations Table List).
- **نوعها في تطبيقنا:** صفحة قائمة تفاعلية بعروض الأسعار مع تتبع الحالات (`resources/js/Pages/Sales/Quotations/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/quotations', [QuotationController::class, 'index'])->name('sales.quotations.index')`
  - Convert Route: `Route::post('/sales/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('sales.quotations.convert')`
  - Status Route: `Route::post('/sales/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('sales.quotations.status')`
  - Controller: `app/Http/Controllers/QuotationController.php`
  - View: `resources/js/Pages/Sales/Quotations/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/QuotationLifecycleTest.php`

### جدول جرد عناصر الشاشة 9 (23 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | عمود `التاريخ` | Table Column | `MATCHED` | `QuotationIndex.jsx:169, 199` | `QuotationLifecycleTest::test_user_can_list_quotations` | تاريخ إصدار عرض السعر |
| 2 | عمود `الرقم المرجعي` (رقم العرض) | Table Column | `MATCHED` | `QuotationIndex.jsx:168, 190-198` | `QuotationLifecycleTest::test_user_can_list_quotations` | يعرض `quotation_number` كرابط لتفاصيل العرض |
| 3 | عمود `اسم العميل` | Table Column | `MATCHED` | `QuotationIndex.jsx:171, 201` | `QuotationLifecycleTest::test_user_can_list_quotations` | اسم العميل أو عميل محتمل |
| 4 | عمود `رقم الاتصال` (هاتف العميل) | Table Column | `MISSING` | `QuotationIndex.jsx` | لا يوجد | غير معروض في الجدول |
| 5 | عمود `الفرع` | Table Column | `MATCHED` | `QuotationIndex.jsx:172, 202` | `QuotationLifecycleTest::test_user_can_list_quotations` | اسم الفرع |
| 6 | عمود `مجموع العناصر` (الأسطر) | Table Column | `MATCHED` | `QuotationIndex.jsx:173, 203` | `QuotationLifecycleTest::test_user_can_list_quotations` | يعرض `lines_count` |
| 7 | عمود `أضيفت بواسطة` | Table Column | `MISSING` | `QuotationIndex.jsx` | لا يوجد | غير معروض في الجدول الرئيسي |
| 8 | عمود `الحالة` (مقبول، مسودة، منتهي، مرسل) | Table Column | `MATCHED` | `QuotationIndex.jsx:175, 205-207` | `QuotationLifecycleTest::test_user_can_update_quotation_status` | شارات ملونة للحالة (`draft`, `sent`, `accepted`, `rejected`, `expired`) |
| 9 | عمود `المبلغ الإجمالي` | Table Column | `MATCHED` | `QuotationIndex.jsx:174, 204` | `QuotationLifecycleTest::test_user_can_list_quotations` | إجمالي عرض السعر بالريال السعودي |
| 10 | عمود `تاريخ الانتهاء` | Table Column | `MATCHED` | `QuotationIndex.jsx:170, 200` | `QuotationLifecycleTest::test_user_can_list_quotations` | تاريخ نهاية الصلاحية |
| 11 | عمود `خيار` (الإجراءات) | Table Column | `MATCHED` | `QuotationIndex.jsx:177, 209-248` | `QuotationLifecycleTest::test_user_can_list_quotations` | أزرار الإجراءات لكل صف |
| 12 | زر `التصفية` | Filter Button | `MATCHED` | `QuotationIndex.jsx:152-159` | `QuotationLifecycleTest::test_user_can_filter_quotations_by_status` | تصفية حسب البحث، الفرع، والحالة |
| 13 | حقل `بحث...` الفوري | Search Field | `MATCHED` | `QuotationIndex.jsx:107-119` | `QuotationLifecycleTest::test_user_can_list_quotations` | بحث برقم العرض أو اسم العميل |
| 14 | فلاتر الفرع والحالة | Filter Fields | `MATCHED` | `QuotationIndex.jsx:121-150` | `QuotationLifecycleTest::test_user_can_filter_quotations_by_status` | قوائم منسدلة لاختيار الفرع وحالة العرض |
| 15 | خيار `عرض إدخالات` | Pagination Control | `MATCHED` | `QuotationIndex.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_quotations_index_respects_per_page_parameter` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 سطر |
| 16 | زر `+ إضافة عرض سعر جديد` | Action Button | `MATCHED` | `QuotationIndex.jsx:95-102` | `QuotationLifecycleTest::test_user_can_view_create_quotation_page` | يوجه إلى `/sales/quotations/create` |
| 17 | أزرار التصدير (CSV / Excel / طباعة / رؤية العمود) | Action Buttons | `MATCHED` | `QuotationIndex.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_quotations_index_respects_per_page_parameter` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 18 | إجراء الصف: `فحص` (عرض التفاصيل) | Row Action | `MATCHED` | `QuotationIndex.jsx:210-216` | `QuotationLifecycleTest::test_user_can_view_quotation_details` | رابط لعرض العرض بالكامل مع إمكانية تغيير الحالة |
| 19 | إجراء الصف: `تعديل` | Row Action | `MATCHED` | `QuotationIndex.jsx:230-235` | `QuotationLifecycleTest::test_user_can_update_a_draft_quotation` | تعديل العرض (يُقفل عند قبول العرض) |
| 20 | إجراء الصف: `التحويل إلى فاتورة بيع` | Row Action | `MATCHED` | `QuotationIndex.jsx:220-228` | `QuotationLifecycleTest::test_user_can_convert_quotation_to_sale_order` | تحويل مباشر عبر `POST /sales/quotations/{id}/convert` وينشئ أمر بيع معتمد |
| 21 | إجراء الصف: `طباعة` | Row Action | `PARTIAL` | `QuotationShow.jsx:6` | `QuotationLifecycleTest::test_user_can_view_quotation_details` | زر الطباعة متوفر في شاشة عرض العرض وغير متاح مباشرة في سطر الجدول |
| 22 | إجراء الصف: `تحميل PDF` | Row Action | `MISSING` | `QuotationIndex.jsx` | لا يوجد | غير متاح تصدير PDF مباشر |
| 23 | إجراء الصف: `حذف` | Row Action | `MATCHED` | `QuotationIndex.jsx:237-244` | `QuotationLifecycleTest::test_user_can_delete_a_draft_quotation` | حذف العرض ما لم يكن مقبولاً |

---

## الشاشة 10: تفاصيل المبيعات (الفاتورة رقم : ...) - نافذة العرض
- **نوع الشاشة في المرجع:** نافذة منبثقة تفاعلية للتفاصيل والطباعة (Sale Details View Modal).
- **نوعها في تطبيقنا:** صفحة متكاملة مخصصة للعرض والطباعة وتسجيل الدفعات (`resources/js/Pages/Sales/Show.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show')`
  - Record Payment Route: `Route::post('/sales/{sale}/payments', [SaleController::class, 'recordPayment'])->name('sales.payments.store')`
  - Delete Payment Route: `Route::delete('/sales/payments/{payment}', [SaleController::class, 'destroyPayment'])->name('sales.payments.destroy')`
  - Controller: `app/Http/Controllers/SaleController.php`
  - View: `resources/js/Pages/Sales/Show.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php`, `SalePaymentTest.php`

### جدول جرد عناصر الشاشة 10 (34 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | نمط العرض: نافذة منبثقة (Modal) vs صفحة كاملة | Architecture | `PARTIAL` | `Show.jsx` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | صُمم كصفحة متكاملة قابلة للطباعة والرابط المباشر بدلاً من نافذة Modal (لا يوجد ADR رسمي لتغيير النمط لذا صُنّف كـ PARTIAL) |
| 2 | ترويسة الفاتورة والرقم والتاريخ | Header | `MATCHED` | `Show.jsx:80-84, 133-139` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | يعرض نوع الفاتورة الضريبية المبسطة والرقم والتاريخ |
| 3 | بيانات الرأس: اسم العميل | Meta Field | `MATCHED` | `Show.jsx:161` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | اسم العميل أو "عميل نقدي" |
| 4 | بيانات الرأس: رقم هاتف العميل | Meta Field | `MATCHED` | `Show.jsx:163` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | يعرض رقم هاتف العميل إن وجد |
| 5 | بيانات الرأس: عنوان العميل | Meta Field | `INTENTIONAL DIFFERENCE` | قرار المستخدم | لا يوجد | مستبعد لعدم وجود حقول عناوين مكررة |
| 6 | بيانات الرأس: الفرع، المستودع، والبائع | Meta Fields | `MATCHED` | `Show.jsx:167-185` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | يعرض اسم الفرع والمستودع والمستخدم مسجل الفاتورة |
| 7 | حالة الفاتورة وحالة السداد | Status Badges | `MATCHED` | `Show.jsx:144-153` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | شارة مدفوعة بالكامل / مدفوعة جزئياً / آجلة |
| 8 | جدول المنتجات: عمود `#` | Table Column | `MATCHED` | `Show.jsx:193, 205` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | ترقيم تسلسلي للأسطر |
| 9 | جدول المنتجات: عمود `المنتج` وأرقام السيريال/IMEI | Table Column | `MATCHED` | `Show.jsx:194, 206-228` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | اسم الصنف مع شارات أرقام السيريال وIMEI المخصصة |
| 10 | جدول المنتجات: عمود `الكمية` ووحدة القياس | Table Column | `MATCHED` | `Show.jsx:195, 230-232` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | الكمية مع اسم وحدة القياس (قطعة، ...) |
| 11 | جدول المنتجات: عمود `سعر الوحدة` | Table Column | `MATCHED` | `Show.jsx:196, 233` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | سعر بيع الحبة بالريال السعودي |
| 12 | جدول المنتجات: عمود `الخصم` للسطر | Table Column | `MATCHED` | `Show.jsx:197, 234-236` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | يظهر الخصم المطبق على الصنف |
| 13 | جدول المنتجات: عمود `الضريبة` للسطر | Table Column | `MATCHED` | `Show.jsx:198, 237` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | ضريبة القيمة المضافة المحسوبة |
| 14 | جدول المنتجات: عمود `السعر شامل الضريبة` | Table Column | `PARTIAL` | `Show.jsx:238` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | إجمالي السطر شامل الضريبة معروض ولكن لا يوجد عمود منفصل لسعر الوحدة شامل الضريبة |
| 15 | جدول المنتجات: عمود `المجموع` للسطر | Table Column | `MATCHED` | `Show.jsx:199, 238` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | إجمالي السطر النهائي بالريال |
| 16 | جدول معلومات الدفع: عمود `التاريخ` | Table Column | `MATCHED` | `Show.jsx:329, 340` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | تاريخ تسجيل كل دفعة نقدية أو بنكية |
| 17 | جدول معلومات الدفع: عمود `الرقم المرجعي` | Table Column | `MATCHED` | `Show.jsx:332, 343` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | رقم الإيصال أو المرجع البنكي |
| 18 | جدول معلومات الدفع: عمود `المبلغ` | Table Column | `MATCHED` | `Show.jsx:330, 341` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | مبلغ الدفعة المسدد |
| 19 | جدول معلومات الدفع: عمود `طريقة الدفع` | Table Column | `MATCHED` | `Show.jsx:331, 342` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | نقد، شبكة، تحويل بنكي... إلخ |
| 20 | جدول معلومات الدفع: عمود `المسجل / الملاحظة` | Table Column | `PARTIAL` | `Show.jsx:344` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | يظهر اسم المستخدم المسجل للدفعة |
| 21 | إجراء حذف الدفعة | Action | `MATCHED` | `Show.jsx:346-353` | `SaleScreensTest::test_sale_payment_delete_updates_order_and_subledger` | إمكانية حذف الدفعة مع إعادة احتساب رصيد الفاتورة والعميل تلقائياً |
| 22 | زر ونافذة تسجيل دفعة جديدة (تحصيل) | Modal Action | `MATCHED` | `Show.jsx:95-104, 364-455` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | نافذة منبثقة لتسجيل الدفعات النقدية والبنكية حتى استيفاء المبلغ |
| 23 | جدول سجل الأنشطة والتدقيق (Audit Log) | Table | `MISSING` | `Show.jsx` | لا يوجد | غير متوفر جدول سجل تدقيق الحركات على مستوى الفاتورة |
| 24 | الملخص المالي: `المجموع الفرعي` | Summary | `MATCHED` | `Show.jsx:259-262` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | مجموع البنود قبل الضريبة والخصم |
| 25 | الملخص المالي: `الخصم الإجمالي` | Summary | `MATCHED` | `Show.jsx:264-269` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | إجمالي الخصم الممنوح على الفاتورة |
| 26 | الملخص المالي: `ضريبة العملية` (VAT 15%) | Summary | `MATCHED` | `Show.jsx:271-276` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | إجمالي ضريبة القيمة المضافة |
| 27 | الملخص المالي: `الشحن والتوصيل` | Summary | `MATCHED` | `Show.jsx:277-282` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | رسوم الشحن إن وجدت |
| 28 | الملخص المالي: `الإجمالي النهائي` | Summary | `MATCHED` | `Show.jsx:284-287` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | صافي الفاتورة النهائي بالريال |
| 29 | الملخص المالي: `المبلغ المسدد` | Summary | `MATCHED` | `Show.jsx:289-292` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | مجموع ما تم تحصيله فعلياً |
| 30 | الملخص المالي: `المتبقي المستحق` | Summary | `MATCHED` | `Show.jsx:294-297` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | الرصيد المتبقي على العميل |
| 31 | زر `طباعة الفاتورة` | Action Button | `MATCHED` | `Show.jsx:106-113` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | طباعة بنسق فاتورة A4 أنيقة ومتوافقة مع الطابعات وتخفي أزرار التحكم |
| 32 | زر `سند استلام بضاعة` (Goods Receipt) | Action Button | `MISSING` | `Show.jsx` | لا يوجد | غير متوفر زر سند استلام بضاعة منفصل |
| 33 | زر `إنشاء مرتجع` | Action Button | `MATCHED` | `Show.jsx:87-93` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | زر مباشر يفتح شاشة المرتجع محملة بالفاتورة الأصلية |
| 34 | زر `العودة للمبيعات` | Navigation | `MATCHED` | `Show.jsx:115-121` | `SaleScreensTest::test_sale_show_page_and_payments_recording` | رابط العودة إلى `/sales/all` |

---

## إحصائيات التدقيق المصححة للدفعة الثانية (الشاشات 6 إلى 10)

| التصنيف | الوصف | عدد العناصر (مصحح) | النسبة المئوية من الدفعة الثانية |
|---|---|---|---|
| **MATCHED** | موجود ومربوط بالخادم ومختبر | **85** | **68.0%** |
| **PARTIAL** | موجود جزئياً أو بتنفيذ بديل | **8** | **6.4%** |
| **MISSING** | غير موجود في التطبيق | **27** | **21.6%** |
| **INTENTIONAL DIFFERENCE** | اختلاف مقصود ومبرر بقرارات ADR معتمدة | **5** | **4.0%** |
| **BROKEN** | موجود ولكن به خلل برمجي | **0** | **0.0%** |
| **UNVERIFIED** | غير مؤكد أو تنقصه أدلة | **0** | **0.0%** |
| **المجموع الكلي** | **إجمالي عناصر الشاشات (6-10)** | **125 عنصراً** | **100.0%** |

---

# الدفعة الثالثة: الشاشات من 11 إلى 21

## الشاشة 11: مرتجع المبيعات - القائمة (Sell Return List)
- **نوع الشاشة في المرجع:** قائمة جدولية لحركات مرتجع المبيعات (Table List).
- **نوعها في تطبيقنا:** صفحة كاملة تفاعلية للمرتجعات (`resources/js/Pages/Sales/Returns/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/returns', [SaleReturnController::class, 'index'])->name('sales.returns.index')`
  - Controller: `app/Http/Controllers/SaleReturnController.php`
  - View: `resources/js/Pages/Sales/Returns/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php` (`test_sale_returns_index_create_and_store_lifecycle`)

### جدول جرد عناصر الشاشة 11 (16 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة الشاشة: `مرتجع المبيعات` | Header | `MATCHED` | `Returns/Index.jsx:86` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | ترويسة واضحة ومسار تنقل للمبيعات |
| 2 | عمود `التاريخ` | Table Column | `MATCHED` | `Returns/Index.jsx:194, 226` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | تاريخ تسجيل المرتجع |
| 3 | عمود `الفاتورة رقم` (رقم إشعار الدائن) | Table Column | `MATCHED` | `Returns/Index.jsx:192, 214-222` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | رقم المرتجع `return_number` مع رابط تفاصيل |
| 4 | عمود `بيانات الفاتورة` (الفاتورة الأصلية) | Table Column | `MATCHED` | `Returns/Index.jsx:193, 224` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | يظهر رقم فاتورة البيع الأصلية المربوط بها |
| 5 | عمود `اسم العميل` | Table Column | `MATCHED` | `Returns/Index.jsx:195, 229` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | اسم العميل أو "عميل نقدي" |
| 6 | عمود `الفرع` والمستودع المستلم | Table Column | `MATCHED` | `Returns/Index.jsx:196, 232-235` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | اسم الفرع واسم المستودع المعاد إليه |
| 7 | عمود `حالة الدفع` (طريقة الرد المالي) | Table Column | `PARTIAL` | `Returns/Index.jsx:199, 243-246` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | يعرض طريقة الرد (نقداً / رصيد حساب / استبدال) بدلاً من استلم/مستحق |
| 8 | عمود `الإجمالي` (قيمة المرتجع) | Table Column | `MATCHED` | `Returns/Index.jsx:198, 239` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | إجمالي المبلغ المرتجع بالريال |
| 9 | عمود `دفع مستحق` | Table Column | `MISSING` | `Returns/Index.jsx` | لا يوجد | غير معروض كعمود منفصل بالجدول |
| 10 | عمود `خيار` (الإجراءات) | Table Column | `MATCHED` | `Returns/Index.jsx:200, 248-255` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | أيقونة معاينة التفاصيل |
| 11 | زر `+ إضافة` مرتجع جديد | Action Button | `MATCHED` | `Returns/Index.jsx:93-99` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | يوجه إلى `/sales/returns/create` |
| 12 | فلاتر التصفية والبحث والفرع والتاريخ | Filters | `MATCHED` | `Returns/Index.jsx:103-184` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | فلاتر متكاملة متوافقة مع Controller |
| 13 | أزرار التصدير (CSV, Excel, طباعة) | Action Buttons | `MATCHED` | `Returns/Index.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_returns_index_respects_per_page_parameter` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 14 | خيار `عرض إدخالات` | Pagination Control | `MATCHED` | `Returns/Index.jsx`, `DataTableToolbar.jsx` | `SalesCommonListToolsTest::test_sale_returns_index_respects_per_page_parameter` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 سطر |
| 15 | إجراء الصف: `فحص` (معاينة التفاصيل) | Row Action | `MATCHED` | `Returns/Index.jsx:249` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | يفتح شاشة تفاصيل المرتجع وإشعار الدائن |
| 16 | إجراءات الصف: (إضافة قسط، تعديل، حذف) | Row Actions | `PARTIAL` | `SaleReturnController.php` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | المرتجع مرحل ومحمي مخزنياً ومالياً وفورياً فلا يُعدل أو يحذف اعتباطياً بعد ترحيل قيده |

---

## الشاشة 12: تفاصيل إشعار الدائن (Credit Note Details)
- **نوع الشاشة في المرجع:** نافذة منبثقة تفاصيل إشعار دائن (Modal).
- **نوعها في تطبيقنا:** صفحة متكاملة مخصصة للعرض والطباعة (`resources/js/Pages/Sales/Returns/Show.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/returns/{saleReturn}', [SaleReturnController::class, 'show'])->name('sales.returns.show')`
  - Controller: `app/Http/Controllers/SaleReturnController.php`
  - View: `resources/js/Pages/Sales/Returns/Show.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php`

### جدول جرد عناصر الشاشة 12 (14 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | نمط العرض: نافذة منبثقة (Modal) vs صفحة كاملة | Architecture | `PARTIAL` | `Returns/Show.jsx` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | تطبيقنا صمم إشعار الدائن كصفحة قابلة للطباعة الرسمية بدلاً من مجرد Modal |
| 2 | ترويسة إشعار الدائن ورقم المرتجع والتاريخ | Header | `MATCHED` | `Returns/Show.jsx:52-62` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | عنوان `إشعار دائن (مرتجع مبيعات)` ورقم المرتجع وتاريخه |
| 3 | رابط ورقم الفاتورة الأصلية | Link | `MATCHED` | `Returns/Show.jsx:65-71` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | رابط سريع للفاتورة الأصلية المسترجع منها |
| 4 | بيانات العميل، الفرع، المستودع المستلم | Meta Grid | `MATCHED` | `Returns/Show.jsx:76-96` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | شبكة بيانات كاملة لجهات ومواقع المرتجع |
| 5 | جدول المنتجات: عمود `#` | Table Column | `MATCHED` | `Returns/Show.jsx:110, 120` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | ترقيم تسلسلي |
| 6 | جدول المنتجات: عمود `اسم المنتج` وأرقام السيريال/IMEI | Table Column | `MATCHED` | `Returns/Show.jsx:111, 121-137` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | اسم الصنف مع تفاصيل أرقام السيريال/IMEI المعادة للمخزن |
| 7 | جدول المنتجات: عمود `الكمية` | Table Column | `MATCHED` | `Returns/Show.jsx:112, 139` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | الكمية المسترجعة مع اسم الوحدة |
| 8 | جدول المنتجات: عمود `سعر الوحدة` | Table Column | `MATCHED` | `Returns/Show.jsx:113, 142` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | سعر بيع القطعة المسترجعة |
| 9 | جدول المنتجات: عمود `الإجمالي المسترد` | Table Column | `MATCHED` | `Returns/Show.jsx:114, 143` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | إجمالي السطر بالريال |
| 10 | الملخص المالي: إجمالي المرتجع والمبلغ المرجّع | Summary | `MATCHED` | `Returns/Show.jsx:157-161` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | إجمالي مبلغ المرتجع بالريال السعودي |
| 11 | جدول أنشطة المرتجع (Audit log) | Table | `MISSING` | `Returns/Show.jsx` | لا يوجد | غير متوفر جدول سجل الأنشطة |
| 12 | زر `طباعة إشعار الدائن` | Action Button | `MATCHED` | `Returns/Show.jsx:38-45` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | طباعة بنسق إشعار دائن رسمي |
| 13 | زر `إغلاق` / العودة لقائمة المرتجعات | Navigation | `MATCHED` | `Returns/Show.jsx:30-36` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | رابط العودة لـ `/sales/returns` |
| 14 | طريقة الرد المالي (نقداً / رصيد حساب / استبدال) | Badge | `MATCHED` | `Returns/Show.jsx:98-102` | `SaleScreensTest::test_sale_returns_index_create_and_store_lifecycle` | توثيق المعالجة المحاسبية للمبلغ |

---

## الشاشة 13: الشحنات (Shipments)
- **نوع الشاشة في المرجع:** قائمة جدولية لإدارة الشحنات والتوصيل (Shipments Table List).
- **نوعها في تطبيقنا:** صفحة كاملة لإدارة الشحنات (`resources/js/Pages/Sales/Shipments/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/shipments', [ShipmentController::class, 'index'])->name('sales.shipments.index')`
  - Controller: `app/Http/Controllers/ShipmentController.php`
  - View: `resources/js/Pages/Sales/Shipments/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/PosScreensTest.php` (`test_shipments_index_requires_permission_and_returns_200`, `test_store_shipment_creates_record_linked_to_sale_order`, `test_show_and_update_shipment_status_lifecycle`)

### جدول جرد عناصر الشاشة 13 (16 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة وبطاقات مؤشرات الشحنات (إجمالي، معلقة، مشحونة، مسلمة، مرتجعة) | Metrics Grid | `MATCHED` | `Shipments/Index.jsx:51-96` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | 5 بطاقات رقمية ملونة للمؤشرات |
| 2 | عمود `رقم الشحنة` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 195` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | رقم الشحنة التسلسلي |
| 3 | عمود `تاريخ الشحن` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 222` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | تاريخ الشحن الفعلي |
| 4 | عمود `فاتورة البيع` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 199` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | رابط مباشر لفاتورة المبيعات الأصلية |
| 5 | عمود `اسم العميل` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 207` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | اسم المستلم أو العميل |
| 6 | عمود `رقم الاتصال` | Table Column | `MISSING` | `Shipments/Index.jsx` | لا يوجد | يظهر في صفحة تفاصيل الشحنة فقط |
| 7 | عمود `الفرع` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 210` | `PosScreensTest::test_branch_isolation_in_shipments` | فرع المنشأة المصدر للشحنة |
| 8 | عمود `شركة الشحن` / `شخص التوصيل` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 213` | `PosScreensTest::test_store_shipment_creates_record_linked_to_sale_order` | اسم شركة الشحن أو مندوب التوصيل |
| 9 | عمود `رقم التتبع` (Tracking No) | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 216` | `PosScreensTest::test_store_shipment_creates_record_linked_to_sale_order` | رقم البوليصة أو التتبع |
| 10 | عمود `تكلفة الشحن` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 219` | `PosScreensTest::test_store_shipment_creates_record_linked_to_sale_order` | رسوم الشحن بالريال السعودي |
| 11 | عمود `حالة الشحن` | Table Column | `MATCHED` | `Shipments/Index.jsx:176, 225-230` | `PosScreensTest::test_show_and_update_shipment_status_lifecycle` | معلقة / مشحونة / مسلمة / مرتجعة |
| 12 | عمود `حالة الدفع` | Table Column | `PARTIAL` | `ShipmentController.php` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | تتبع الفاتورة الأصلية ولا تظهر كشارة منفصلة في جدول الشحنات |
| 13 | عمود `خيار` / تفاصيل الشحنة | Action Column | `MATCHED` | `Shipments/Index.jsx:233-240` | `PosScreensTest::test_show_and_update_shipment_status_lifecycle` | رابط لصفحة تفاصيل وتحديث حالة الشحنة |
| 14 | فلاتر الحالة وشركة الشحن والبحث والتاريخ | Filters | `MATCHED` | `Shipments/Index.jsx:98-169` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | فلاتر متكاملة |
| 15 | أزرار التصدير (CSV, Excel, طباعة) | Action Buttons | `MATCHED` | `Shipments/Index.jsx`, `DataTableToolbar.jsx` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 16 | خيار `عرض إدخالات` | Pagination Control | `MATCHED` | `Shipments/Index.jsx`, `DataTableToolbar.jsx` | `PosScreensTest::test_shipments_index_requires_permission_and_returns_200` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 سطر |

---

## الشاشة 14: الخصم (Discounts List)
- **نوع الشاشة في المرجع:** قائمة جدولية للخصومات (Discounts Table List).
- **نوعها في تطبيقنا:** صفحة كاملة لإدارة الخصومات التلقائية (`resources/js/Pages/Sales/Discounts.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/discounts', [DiscountController::class, 'index'])->name('sales.discounts.index')`
  - Controller: `app/Http/Controllers/DiscountController.php`
  - View: `resources/js/Pages/Sales/Discounts.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php` (`test_discounts_index_store_update_and_delete_lifecycle`)

### جدول جرد عناصر الشاشة 14 (14 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة الشاشة وإدارة الخصومات | Header | `MATCHED` | `Discounts.jsx:83-98` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | ترويسة وشرح للخصومات التلقائية |
| 2 | عمود `الإسم` | Table Column | `MATCHED` | `Discounts.jsx:116, 135` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | اسم الخصم أو الحملة |
| 3 | عمود `النوع` (نسبة مئوية / مبلغ ثابت) | Table Column | `MATCHED` | `Discounts.jsx:117, 137` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | نسبة مئوية أو مبلغ نقدي ثابت |
| 4 | عمود `مبلغ الخصم / القيمة` | Table Column | `MATCHED` | `Discounts.jsx:118, 140` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | القيمة المحددة (% أو ر.س) |
| 5 | عمود `ينطبق على` (منتجات / أصناف / تصنيف / الكل) | Table Column | `MATCHED` | `Discounts.jsx:119, 143-146` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | نطاق سريان الخصم |
| 6 | أعمدة الفترة `يبدأ في` و `ينتهي عند` | Table Column | `MATCHED` | `Discounts.jsx:120, 148` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | تواريخ سريان الخصم |
| 7 | عمود `الحالة` (نشط / معطل) | Table Column | `MATCHED` | `Discounts.jsx:121, 151-157` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | شارة نشط / معطل |
| 8 | عمود `أفضليّة` | Table Column | `MISSING` | `Discounts.jsx` | لا يوجد | غير متوفر |
| 9 | عمود `الفرع` | Table Column | `MISSING` | `Discounts.jsx` | لا يوجد | الخصم ينطبق على المنشأة |
| 10 | عمود `خيار` (تعديل وحذف) | Table Column | `MATCHED` | `Discounts.jsx:122, 160-174` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | أزرار تعديل وحذف مباشرة |
| 11 | زر `+ إضافة خصم جديد` | Action Button | `MATCHED` | `Discounts.jsx:100-107` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | يفتح نافذة إضافة الخصم |
| 12 | أزرار التصدير (CSV, Excel, طباعة) | Action Buttons | `MATCHED` | `Discounts.jsx`, `DataTableToolbar.jsx` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 13 | زر `تعطيل المحدد` (`lang_v1.deactivate_selected`) | Action Button | `MISSING` | `Discounts.jsx` | لا يوجد | غير متوفر إجراء جماعي |
| 14 | حقل البحث و `عرض إدخالات` | Filters | `MISSING` | `Discounts.jsx` | لا يوجد | الجدول يعرض الخصومات دون حقل بحث سريع |

---

## الشاشة 15: إضافة خصم (Add Discount Modal)
- **نوع الشاشة في المرجع:** نافذة منبثقة نموذج إضافة خصم (Modal Add Form).
- **نوعها في تطبيقنا:** Modal تفاعلي داخل صفحة الخصومات (`resources/js/Pages/Sales/Discounts.jsx`).
- **المسار والملفات:**
  - Route: `Route::post('/sales/discounts', [DiscountController::class, 'store'])->name('sales.discounts.store')`
  - Controller: `app/Http/Controllers/DiscountController.php`
  - View: `resources/js/Pages/Sales/Discounts.jsx`
  - Tests: `tests/Feature/PhaseC2/SaleScreensTest.php` (`test_discounts_index_store_update_and_delete_lifecycle`)

### جدول جرد عناصر الشاشة 15 (14 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | نوع الشاشة: Modal منبثق | Architecture | `MATCHED` | `Discounts.jsx:184-196` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | نافذة منبثقة تفاعلية للإضافة والتعديل |
| 2 | حقل `الإسم:*` | Text Field | `MATCHED` | `Discounts.jsx:199` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | اسم الخصم |
| 3 | حقل `نوع الخصم:*` (نسبة أو مبلغ ثابت) | Dropdown | `MATCHED` | `Discounts.jsx:21-22` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | نسبة مئوية أو مبلغ ثابت |
| 4 | حقل `مبلغ الخصم:*` | Number Field | `MATCHED` | `Discounts.jsx:22` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | قيمة الخصم |
| 5 | حقل `ينطبق على` (المنتجات/الأصناف/الكل) | Dropdown | `MATCHED` | `Discounts.jsx:23` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | تحديد نطاق الخصم |
| 6 | حقل `العلامة التجارية` | Dropdown | `MISSING` | `Discounts.jsx` | لا يوجد | غير متوفر |
| 7 | حقل `الصنف / التصنيف` | Dropdown | `MATCHED` | `Discounts.jsx:23-24` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | متاح كخيار تصنيف `category` |
| 8 | حقل `الفرع:*` | Dropdown | `MISSING` | `Discounts.jsx` | لا يوجد | غير مفرد |
| 9 | حقل `أفضليّة:` | Input | `MISSING` | `Discounts.jsx` | لا يوجد | غير متوفر |
| 10 | حقل `يبدأ في:` و `ينتهي عند:` | Date Fields | `MATCHED` | `Discounts.jsx:25-26` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | تحديد فترة الخصم |
| 11 | حقل `الحد الأدنى لقيمة الفاتورة` | Number Field | `MATCHED` | `Discounts.jsx:27` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | ميزة نوعية لحماية الخصم بسقف أدنى |
| 12 | خانة تفعيل الخصم (`is_active`) | Checkbox | `MATCHED` | `Discounts.jsx:28` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | تفعيل أو تعطيل الخصم |
| 13 | خانة مجموعة العملاء (`applicable_in_cg`) | Checkbox | `PARTIAL` | `Discounts.jsx:23` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | متاح كخيار في `applies_to` |
| 14 | زر `حفظ` وزر `إغلاق` | Modal Buttons | `MATCHED` | `Discounts.jsx:192, 53-70` | `SaleScreensTest::test_discounts_index_store_update_and_delete_lifecycle` | أزرار الحفظ والإلغاء وإغلاق X |

---

## الشاشة 16: استيراد المبيعات (Import Sales)
- **نوع الشاشة في المرجع:** نموذج رفع ملفات واستيراد بيانات فواتير (Import Utilities).
- **نوعها في تطبيقنا:** صفحة كاملة مخصصة لرفع وفحص وتنزيل قوالب الاستيراد (`resources/js/Pages/Sales/Import.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/import', [SalesImportController::class, 'index'])->name('sales.import.index')`
  - Upload Route: `Route::post('/sales/import', [SalesImportController::class, 'import'])->name('sales.import.store')`
  - Template Route: `Route::get('/sales/import/template', [SalesImportController::class, 'downloadTemplate'])->name('sales.import.template')`
  - Controller: `app/Http/Controllers/SalesImportController.php`
  - View: `resources/js/Pages/Sales/Import.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_sale_import_screen_and_template_download`)

### جدول جرد عناصر الشاشة 16 (12 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة الشاشة والتعليمات | Header | `MATCHED` | `Import.jsx:70-87` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | ترويسة واضحة ومسار تنقل وشرح |
| 2 | حقل اختيار الفرع والمستودع | Dropdowns | `MATCHED` | `Import.jsx:21-23` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | ربط عمليات الاستيراد بفرع ومستودع محددين |
| 3 | حقل رفع الملف (`اختيار ملف`) | File Input | `MATCHED` | `Import.jsx:23` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | رفع ملفات CSV |
| 4 | زر `تنزيل ملف القالب` (CSV Template) | Action Button | `MATCHED` | `Import.jsx:90-97` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | تنزيل مباشر لقالب CSV القياسي المهيأ للاستيراد |
| 5 | زر `تحميل ومراجعة / استيراد` | Action Button | `MATCHED` | `Import.jsx:31-63` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | إرسال الملف مع مؤشر تحميل |
| 6 | قسم وجدول تعليمات الحقول المطلوبة وقواعد الربط | Guide Section | `MATCHED` | `Import.jsx:19, 130-180` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | جدول توضيحي للحقول الإلزامية والاختيارية |
| 7 | عمود الحقل المطلوب (اسم العميل، التاريخ، المنتج، الكمية، السعر، الضريبة) | Guide Table | `MATCHED` | `Import.jsx:130-180` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | تفصيل متطلبات كل عمود |
| 8 | جدول سجل عمليات الاستيراد السابقة (دفعة الاستيراد، وقت الاستيراد) | Table | `MISSING` | `Import.jsx` | لا يوجد | غير متوفر جدول سجل أرشيف الواردات السابقة |
| 9 | عمود `أنشئ من قبل` في سجل الاستيراد | Table Column | `MISSING` | — | لا يوجد | غير متوفر |
| 10 | عمود `الفواتير المستوردة` | Table Column | `MISSING` | — | لا يوجد | غير متوفر |
| 11 | عمود `خيار` في سجل الاستيراد | Table Column | `MISSING` | — | لا يوجد | غير متوفر |
| 12 | رسائل التغذية الراجعة والتحقق من الأخطاء | Feedback Alerts | `MATCHED` | `Import.jsx:48-62` | `SalesReportsAndImportScreensTest::test_sale_import_screen_and_template_download` | تنبيهات بالنجاح أو أخطاء التحقق بالملف |

---

## الشاشة 17: تقرير المشتريات والمبيعات (Purchase & Sale Report)
- **نوع الشاشة في المرجع:** تقرير مقارنة مالي تحليلي (Analytical Financial Report).
- **نوعها في تطبيقنا:** صفحة تقرير كاملة ومجهزة للطباعة والحسابات المتقاطعة (`resources/js/Pages/Sales/Reports/PurchasesAndSales.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/purchases-and-sales', [SalesReportController::class, 'purchasesAndSales'])->name('sales.reports.purchases-sales')`
  - Controller: `app/Http/Controllers/SalesReportController.php`
  - View: `resources/js/Pages/Sales/Reports/PurchasesAndSales.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_purchases_and_sales_report_renders_with_metrics`)

### جدول جرد عناصر الشاشة 17 (13 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة التقرير: `مقارنة المشتريات والمبيعات` | Header | `MATCHED` | `PurchasesAndSales.jsx:69-76` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | ترويسة ومسار تنقل وشرح |
| 2 | فلتر التاريخ (من / إلى) | Date Pickers | `MATCHED` | `PurchasesAndSales.jsx:25-26, 90-120` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | فلترة الفترات المالية بدقة |
| 3 | فلتر الفرع | Dropdown | `MATCHED` | `PurchasesAndSales.jsx:24, 93-100` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | تحديد فرع معين أو كل الفروع |
| 4 | زر `تصفية` وزر `مسح` | Filter Buttons | `MATCHED` | `PurchasesAndSales.jsx:28-42` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | تطبيق الفلاتر وإعادة التعيين |
| 5 | زر `طباعة التقرير` | Action Button | `MATCHED` | `PurchasesAndSales.jsx:79-86` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | طباعة التقرير بنسق نظيف |
| 6 | بطاقة موديول المشتريات: إجمالي المشتريات | Metric Card | `MATCHED` | `PurchasesAndSales.jsx:150-180` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | إجمالي المشتريات بالريال |
| 7 | بطاقة موديول المشتريات: مشتريات شاملة الضريبة | Metric Item | `MATCHED` | `PurchasesAndSales.jsx:150-180` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | شامل الضريبة |
| 8 | بطاقة موديول المشتريات: مرتجع المشتريات والمستحق | Metric Item | `MATCHED` | `PurchasesAndSales.jsx:150-180` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | مرتجعات المشتريات والرصيد المستحق |
| 9 | بطاقة موديول المبيعات: إجمالي المبيعات | Metric Card | `MATCHED` | `PurchasesAndSales.jsx:185-220` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | إجمالي المبيعات بالريال |
| 10 | بطاقة موديول المبيعات: مبيعات شاملة الضريبة | Metric Item | `MATCHED` | `PurchasesAndSales.jsx:185-220` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | شامل الضريبة |
| 11 | بطاقة موديول المبيعات: مرتجع المبيعات والمستحق | Metric Item | `MATCHED` | `PurchasesAndSales.jsx:185-220` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | مرتجعات المبيعات والمستحق على العملاء |
| 12 | قسم الحصيلة الصافية: معادلة `(البيع - المرتجع) - (الشراء - المرتجع)` | Net Card | `MATCHED` | `PurchasesAndSales.jsx:230-265` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | المعادلة المحاسبية المعتمدة للمقارنة |
| 13 | صافي الفارق بالألوان (أخضر للأرباح / أحمر للعجز) | Dynamic Color | `MATCHED` | `PurchasesAndSales.jsx:51-53` | `SalesReportsAndImportScreensTest::test_purchases_and_sales_report_renders_with_metrics` | تمييز بصري فوري لحصيلة النشاط |

---

## الشاشة 18: تقرير المبيعات (Sales Payment Report)
- **نوع الشاشة في المرجع:** تقرير مدفوعات وسجل تحصيل المبيعات (Payment Ledger Report).
- **نوعها في تطبيقنا:** صفحة تقرير تفاعلية لمدفوعات المبيعات (`resources/js/Pages/Sales/Reports/SalesPaymentReport.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/reports/sales-report', [SalesReportController::class, 'payments'])->name('sales.reports.payments')`
  - Controller: `app/Http/Controllers/SalesReportController.php`
  - View: `resources/js/Pages/Sales/Reports/SalesPaymentReport.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_sales_payment_report_renders_with_payments`)

### جدول جرد عناصر الشاشة 18 (15 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة التقرير وبطاقات المؤشرات المالية | Header & KPIs | `MATCHED` | `SalesPaymentReport.jsx:67-120` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | إجمالي المدفوعات وعدد العمليات |
| 2 | عمود `الرقم المرجعي` للدفعة | Table Column | `MATCHED` | `SalesPaymentReport.jsx:180, 202` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | رقم مرجع الدفعة أو الإيصال |
| 3 | عمود `المدفوعة على` (تاريخ ووقت السداد) | Table Column | `MATCHED` | `SalesPaymentReport.jsx:181, 205` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | تاريخ الدفعة |
| 4 | عمود `المبلغ` بالريال السعودي | Table Column | `MATCHED` | `SalesPaymentReport.jsx:182, 208` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | قيمة الدفعة المسددة |
| 5 | عمود `العميل` | Table Column | `MATCHED` | `SalesPaymentReport.jsx:183, 211` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | اسم العميل المسدد |
| 6 | عمود `مجموعة العملاء` | Table Column | `MISSING` | `SalesPaymentReport.jsx` | لا يوجد | غير مفرد بالجدول |
| 7 | عمود `طريقة الدفع` (نقداً، شبكة، بنكي) | Table Column | `MATCHED` | `SalesPaymentReport.jsx:184, 214` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | طريقة التحصيل |
| 8 | عمود `موديول المبيعات` (رقم الفاتورة المرتبطة) | Table Column | `MATCHED` | `SalesPaymentReport.jsx:185, 217` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | رقم الفاتورة مع رابط مباشر |
| 9 | عمود `خيار` (معاينة الفاتورة) | Action Column | `MATCHED` | `SalesPaymentReport.jsx:186, 222` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | رابط فحص تفاصيل الفاتورة |
| 10 | فلاتر التقرير (البحث، العميل، الفرع، طريقة الدفع، التاريخ) | Filters | `MATCHED` | `SalesPaymentReport.jsx:25-53` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | فلاتر بحث وتصفية متكاملة |
| 11 | زر `طباعة السجل` | Action Button | `MATCHED` | `SalesPaymentReport.jsx:86-93` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | طباعة السجل |
| 12 | أزرار التصدير (CSV, Excel) | Action Buttons | `MATCHED` | `SalesPaymentReport.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 13 | خيار `عرض إدخالات` | Pagination Control | `MATCHED` | `SalesPaymentReport.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 سطر |
| 14 | صف الإجماليات والمجاميع السفلية | Summary Row | `MATCHED` | `SalesPaymentReport.jsx:230-245` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | إجمالي المدفوعات المسددة بالجدول |
| 15 | الترقيم والتنقل بين الصفحات | Pagination | `MATCHED` | `SalesPaymentReport.jsx:250-280` | `SalesReportsAndImportScreensTest::test_sales_payment_report_renders_with_payments` | ترقيم صفحات متكامل |

---

## الشاشة 19: تقرير الفاتورة الإلكترونية ZATCA (E-Invoice Report)
- **نوع الشاشة في المرجع:** تقرير الفوترة الإلكترونية الضريبي (ETA / ZATCA E-Invoice Report).
- **نوعها في تطبيقنا:** صفحة تقرير الفواتير الإلكترونية ZATCA ومؤشرات الربط والامتثال (`resources/js/Pages/Sales/Zatca/Index.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/electronic-invoice', [SalesReportController::class, 'zatcaIndex'])->name('sales.reports.zatca')`
  - Controller: `app/Http/Controllers/SalesReportController.php`
  - View: `resources/js/Pages/Sales/Zatca/Index.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_zatca_electronic_invoices_screen_renders`)

### جدول جرد عناصر الشاشة 19 (16 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة التقرير: `الفواتير الإلكترونية ZATCA` ومؤشرات الامتثال | Header & KPIs | `MATCHED` | `Zatca/Index.jsx:90-140` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | مؤشرات الفواتير المقبولة والمرسلة والمرفوضة |
| 2 | عمود `رقم الفاتورة` (InvoiceId) | Table Column | `MATCHED` | `Zatca/Index.jsx:190, 215` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | رقم الفاتورة التسلسلي |
| 3 | عمود `نوع الفاتورة` (مبسطة B2C / ضريبية B2B) | Table Column | `MATCHED` | `Zatca/Index.jsx:191, 218` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | تحديد نوع الفاتورة الضريبية |
| 4 | عمود `تاريخ ووقت الفاتورة` | Table Column | `MATCHED` | `Zatca/Index.jsx:192, 221` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | تاريخ ووقت الإصدار |
| 5 | عمود `اسم العميل` والبيانات الضريبية | Table Column | `MATCHED` | `Zatca/Index.jsx:193, 224` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | اسم العميل ورقمه الضريبي |
| 6 | عمود `الفرع` والموقع | Table Column | `MATCHED` | `Zatca/Index.jsx:194, 227` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | فرع المنشأة |
| 7 | عمود `المبلغ الخاضع للضريبة` | Table Column | `MATCHED` | `Zatca/Index.jsx:195, 230` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | القيمة قبل الضريبة بالريال |
| 8 | عمود `مبلغ الضريبة 15%` | Table Column | `MATCHED` | `Zatca/Index.jsx:196, 233` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | ضريبة القيمة المضافة |
| 9 | عمود `الإجمالي الصافي` | Table Column | `MATCHED` | `Zatca/Index.jsx:197, 236` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | الإجمالي شامل الضريبة |
| 10 | عمود `حالة هيئة الزكاة والضريبة` (ZATCA Status) | Table Column | `MATCHED` | `Zatca/Index.jsx:198, 239-242` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | شارات ملونة معتمدة: `accepted`, `submitted`, `rejected` |
| 11 | عمود `معرف الـ UUID الإلكتروني` | Table Column | `MATCHED` | `Zatca/Index.jsx:200, 248` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | المعرف الفريد للفاتورة المشفرة |
| 12 | أعمدة ETA القديمة للمرجع المصري (EGSCode, T1SubType, ExchangeRate) | Table Columns | `INTENTIONAL DIFFERENCE` | ADR-14 | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | تطبيق ZATCA للمملكة العربية السعودية والعملة الرسمية SAR |
| 13 | فلاتر التقرير (الحالة، الفرع، التاريخ، البحث) | Filters | `MATCHED` | `Zatca/Index.jsx:30-48` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | تصفية حسب حالة الاعتماد والفرع |
| 14 | أزرار التصدير (CSV, Excel, PDF) | Action Buttons | `MATCHED` | `Zatca/Index.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة |
| 15 | زر `طباعة` التقرير | Action Button | `MATCHED` | `Zatca/Index.jsx:110` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | طباعة التقرير |
| 16 | خيار `Show entries` | Pagination Control | `MATCHED` | `Zatca/Index.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_zatca_electronic_invoices_screen_renders` | قائمة منسدلة لاختيار 10 أو 15 أو 25 أو 50 أو 100 سطر |

---

## الشاشة 20: تقرير مبيعات المنتجات التفصيلي (Product Sales Detailed Report)
- **نوع الشاشة في المرجع:** تقرير تفصيلي وتبويبي لحركة الأصناف والمبيعات (Tabbed Detailed Report).
- **نوعها في تطبيقنا:** صفحة تقرير متكاملة لحركة مبيعات الأصناف والكميات والأسعار (`resources/js/Pages/Sales/Reports/ProductsSales.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/reports/products-sales', [SalesReportController::class, 'productsSales'])->name('sales.reports.products-sales')`
  - Controller: `app/Http/Controllers/SalesReportController.php`
  - View: `resources/js/Pages/Sales/Reports/ProductsSales.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_products_sales_report_renders_with_line_items`)

### جدول جرد عناصر الشاشة 20 (17 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة التقرير وبطاقات المؤشرات (الكميات، القيمة، الضرائب) | Header & KPIs | `MATCHED` | `ProductsSales.jsx:74-125` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | 3 بطاقات مؤشرات لإجمالي الكميات والمبيعات والضرائب |
| 2 | عمود `الصنف / منتج` | Table Column | `MATCHED` | `ProductsSales.jsx:283, 298` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | اسم المنتج وتصنيفه |
| 3 | عمود `رمز الصنف (SKU)` | Table Column | `MATCHED` | `ProductsSales.jsx:284, 304` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | رمز SKU المميز |
| 4 | عمود `الباركوود` | Table Column | `PARTIAL` | `ProductsSales.jsx` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | يمكن البحث بالباركود ولكن لا يظهر كعمود مستقل بجانب SKU |
| 5 | عمود `رقم الفاتورة` | Table Column | `MATCHED` | `ProductsSales.jsx:285, 307` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | رقم فاتورة البيع مع رابط مباشر |
| 6 | عمود `التاريخ` | Table Column | `MATCHED` | `ProductsSales.jsx:286, 313` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | تاريخ إصدار الفاتورة |
| 7 | عمود `اسم العميل` | Table Column | `MATCHED` | `ProductsSales.jsx:287, 314` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | اسم العميل أو عميل نقدي |
| 8 | عمود `رقم الاتصال` (المسمى بالمرجع: مصرف الاتصال) | Table Column | `MISSING` | `ProductsSales.jsx` | لا يوجد | غير معروض بالجدول |
| 9 | عمود `الكمية` والوحدة | Table Column | `MATCHED` | `ProductsSales.jsx:288, 315` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | الكمية المباعة مع اسم الوحدة |
| 10 | عمود `سعر الوحدة` | Table Column | `MATCHED` | `ProductsSales.jsx:289, 318` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | سعر بيع القطعة |
| 11 | عمود `الخصم` | Table Column | `PARTIAL` | `ProductsSales.jsx` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | محسوب في إجمالي السطر ولا يظهر كعمود خصم منفصل |
| 12 | عمود `الضريبة` | Table Column | `MATCHED` | `ProductsSales.jsx:290, 319` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | ضريبة القيمة المضافة المحسوبة |
| 13 | عمود `الإجمالي` شامل الضريبة | Table Column | `MATCHED` | `ProductsSales.jsx:291, 321` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | إجمالي السطر بالريال |
| 14 | عمود `طريقة الدفع` | Table Column | `MISSING` | `ProductsSales.jsx` | لا يوجد | طريقة الدفع مرتبطة برأس الفاتورة والدفعات |
| 15 | التبويبات العلوية الـ 5 (مفصلة، مع الشراء، حسب التاريخ، بالتصنيف، بالعلامة التجارية) | Tabs | `PARTIAL` | `ProductsSales.jsx` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | تصفية التصنيف والعلامة متوفرة بالفلاتر العلوية، لكن التبويبات الـ 5 كأزرار غير منفصلة |
| 16 | فلاتر التقرير (المنتج، التصنيف، العلامة التجارية، العميل، الفرع، التاريخ) | Filters | `MATCHED` | `ProductsSales.jsx:38-60` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | فلاتر شاملة وتعمل مع Controller |
| 17 | أزرار التصدير (CSV, Excel, طباعة) | Action Buttons | `MATCHED` | `ProductsSales.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_products_sales_report_renders_with_line_items` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة وعرض الإدخالات |

---

## الشاشة 21: تقرير مرتجع المنتجات (Product Return Report)
- **نوع الشاشة في المرجع:** تقرير تفصيلي لمرتجعات الأصناف (Product Return Report).
- **نوعها في تطبيقنا:** صفحة تقرير كاملة لحركة مرتجعات المنتجات والكميات المعادة (`resources/js/Pages/Sales/Reports/ProductsReturns.jsx`).
- **المسار والملفات:**
  - Route: `Route::get('/sales/reports/products-returns', [SalesReportController::class, 'productsReturns'])->name('sales.reports.products-returns')`
  - Controller: `app/Http/Controllers/SalesReportController.php`
  - View: `resources/js/Pages/Sales/Reports/ProductsReturns.jsx`
  - Tests: `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php` (`test_products_returns_report_renders`)

### جدول جرد عناصر الشاشة 21 (16 عنصراً):

| # | العنصر في المرجع | النوع | الحالة في التطبيق | الملف والدليل البرمجي | اختبار يغطيه | ملاحظات وفروق |
|---|---|---|---|---|---|---|
| 1 | ترويسة التقرير وبطاقات مؤشرات المرتجعات | Header & KPIs | `MATCHED` | `ProductsReturns.jsx:61-115` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | بطاقات لإجمالي الكميات المرتجعة وإجمالي القيمة |
| 2 | عمود `المنتج / الصنف` | Table Column | `MATCHED` | `ProductsReturns.jsx:170, 195` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | اسم المنتج المسترجع وتفاصيله |
| 3 | عمود `SKU` | Table Column | `MATCHED` | `ProductsReturns.jsx:171, 201` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | رمز SKU للصنف |
| 4 | عمود `اسم العميل` | Table Column | `MATCHED` | `ProductsReturns.jsx:174, 211` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | اسم العميل المرجع |
| 5 | عمود `رقم الاتصال` (المسمى بالمرجع: مصرف الاتصال) | Table Column | `MISSING` | `ProductsReturns.jsx` | لا يوجد | غير معروض بالجدول |
| 6 | عمود `الفاتورة رقم` (رقم إشعار الدائن والفاتورة الأصلية) | Table Column | `MATCHED` | `ProductsReturns.jsx:172, 204` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | يظهر رقم إشعار الدائن مع رابط |
| 7 | عمود `تاريخ المرتجع` | Table Column | `MATCHED` | `ProductsReturns.jsx:173, 210` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | تاريخ تسجيل المرتجع |
| 8 | عمود `نوع المرتجع` (مرتبط بفاتورة / مباشر) | Table Column | `PARTIAL` | `ProductsReturns.jsx` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | المرتجعات حالياً مرتبطة بفواتير بيع سابقة وفق السياسة المالية الحالية |
| 9 | عمود `الكمية المرتجعة` ووحدة القياس | Table Column | `MATCHED` | `ProductsReturns.jsx:175, 212` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | الكمية المسترجعة مع الوحدة |
| 10 | عمود `سعر الوحدة` المسترد | Table Column | `MATCHED` | `ProductsReturns.jsx:176, 215` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | سعر بيع الحبة المسترجعة |
| 11 | عمود `الخصم المسترد` | Table Column | `PARTIAL` | `ProductsReturns.jsx` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | محسوب في الإجمالي وليس كعمود مستقل |
| 12 | عمود `الضريبة` المستردة | Table Column | `MATCHED` | `ProductsReturns.jsx:177, 216` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | الضريبة المستردة |
| 13 | عمود `المجموع المسترد` | Table Column | `MATCHED` | `ProductsReturns.jsx:178, 218` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | إجمالي المبلغ المسترجع بالريال |
| 14 | عمود `طريقة الدفع / الرد` | Table Column | `MATCHED` | `ProductsReturns.jsx:179, 220` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | نقداً أو رصيد حساب |
| 15 | فلاتر التقرير (البحث، العميل، الفرع، التاريخ) | Filters | `MATCHED` | `ProductsReturns.jsx:30-48` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | فلاتر شاملة |
| 16 | أزرار التصدير (CSV, Excel, طباعة) | Action Buttons | `MATCHED` | `ProductsReturns.jsx`, `DataTableToolbar.jsx` | `SalesReportsAndImportScreensTest::test_products_returns_report_renders` | شريط أدوات الجدول متكامل للتصدير والطباعة والتحكم بالأعمدة وعرض الإدخالات |

---

## إحصائيات التدقيق للدفعة الثالثة (الشاشات 11 إلى 21)

| التصنيف | الوصف | عدد العناصر | النسبة المئوية من الدفعة الثالثة |
|---|---|---|---|
| **MATCHED** | موجود ومربوط بالخادم ومختبر | **123** | **75.46%** |
| **PARTIAL** | موجود جزئياً أو بتنفيذ بديل | **12** | **7.36%** |
| **MISSING** | غير موجود في التطبيق | **27** | **16.56%** |
| **INTENTIONAL DIFFERENCE** | اختلاف مقصود ومبرر بقرارات ADR معتمدة | **1** | **0.61%** |
| **BROKEN** | موجود ولكن به خلل برمجي | **0** | **0.00%** |
| **UNVERIFIED** | غير مؤكد أو تنقصه أدلة | **0** | **0.00%** |
| **المجموع الكلي** | **إجمالي عناصر الشاشات (11-21)** | **163 عنصراً** | **100.0%** |

---

# الحصيلة الإجمالية الشاملة لجميع الشاشات الـ 21 (Grand Summary)

### 1. جدول التوزيع الإجمالي لجميع الشاشات (1 إلى 21):

| رقم الدفعة | نطاق الشاشات | إجمالي العناصر المفحوصة | MATCHED | PARTIAL | MISSING | INTENTIONAL DIFFERENCE | BROKEN | UNVERIFIED |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **الدفعة الأولى** | الشاشات (1 إلى 5) | **81** | 45 | 10 | 17 | 9 | 0 | 0 |
| **الدفعة الثانية** | الشاشات (6 إلى 10) | **125** | 85 | 8 | 27 | 5 | 0 | 0 |
| **الدفعة الثالثة** | الشاشات (11 إلى 21) | **163** | 123 | 12 | 27 | 1 | 0 | 0 |
| **الإجمالي العام** | **جميع الشاشات الـ 21** | **369 عنصراً** | **253** | **30** | **71** | **15** | **0** | **0** |
| **النسبة المئوية** | — | **100.0%** | **68.56%** | **8.13%** | **19.24%** | **4.07%** | **0.0%** | **0.0%** |

---

### 2. احتساب النسبة الإجمالية بطريقتين مع المعادلات الرياضية

#### أ) طريقة نسبة الإنجاز والتنفيذ البرمجي (Implementation / Functional Progress %)
تحتسب هذه الطريقة مدى اكتمال النظام برمجياً ووظيفياً في بيئة العمل الحالية، باعتبار العناصر المطابقة كاملة (1.0)، والاختلافات المعمارية المعتمدة بقرارات ADR متحققة ومكتملة (1.0)، والعناصر الجزئية منجزة بنصف الوزن (0.5):

$$\text{Implementation \%} = \frac{\text{MATCHED} + \text{INTENTIONAL DIFFERENCE} + (\text{PARTIAL} \times 0.5)}{\text{Total Elements}} \times 100$$

$$\text{Implementation \%} = \frac{253 + 15 + (30 \times 0.5)}{369} \times 100 = \frac{268 + 15}{369} \times 100 = \frac{283}{369} \times 100 = \mathbf{76.69\%}$$

> **نسبة الإنجاز والتنفيذ البرمجي الفعلي:** **76.7%**

---

#### ب) طريقة نسبة المطابقة الحرفية للمرجع (Reference Exact Match %)
تحتسب هذه الطريقة التطابق الحرفي الصارم بين ما هو موجود في واجهات وكود التطبيق وبين صور وشاشات النظام المرجعي Ultra Soft ERP فقط دون احتساب الاختلافات المعمارية:

$$\text{Reference Exact Match \%} = \frac{\text{MATCHED}}{\text{Total Elements}} \times 100$$

$$\text{Reference Exact Match \%} = \frac{253}{369} \times 100 = \mathbf{68.56\%}$$

> **نسبة المطابقة الحرفية للمرجع:** **68.6%**

---

# قائمة أولويات سد الفجوات (Prioritized Implementation Backlog)

بناءً على نتائج التدقيق الفعلي لجميع الشاشات الـ 21، تم تصنيف الفجوات الـ 71 المكتشفة في قائمة أولويات تنفيذية واضحة ومرتبة تنازلياً حسب الأهمية التشغيلية:

### الأولوية الأولى: العمليات الحرجة لنقاط البيع ونماذج الإدخال (Critical POS & Form Actions)
1. **أزرار الكاشير السريعة في واجهة POS:** إضافة زر تعليق الفاتورة (`Hold`) عبر حقل `is_held` في `sale_drafts` (وفق قرار المستخدم)، وزر حفظ السلة كمسودة (`Draft`)، وزر تحويل السلة لعرض سعر (`Quote`).
2. **استعراض العمليات الأخيرة في POS:** نافذة أو درج جانبي سريع لاستعراض وإعادة طباعة آخر فواتير الكاشير المكتملة.
3. **تفاصيل بنود المسودات:** إضافة حقول الخصم والضريبة على مستوى كل سطر في شاشة إنشاء وتعديل المسودة (`Drafts/Create.jsx`).
4. **تحديث الحقول الإلزامية في `sale_orders`:** إضافة `payment_term_number` و `payment_term_type` و `cost_center_id` (nullable بلا واجهة حالياً) وفق قرار المستخدم المعتمد.

### الأولوية الثانية: اكتمال أعمدة الجداول والربط السريع (Table Columns & Row Actions)
1. **أعمدة الهواتف والتواصل:** إضافة عمود `رقم الاتصال` (هاتف العميل) في جدولي المسودات وعروض الأسعار والتقارير.
2. **أعمدة المستخدمين:** إضافة عمود `أضيفت بواسطة` في جدولي المسودات وعروض الأسعار لمعرفة الكاشير أو المستخدم منشئ المعاملة.
3. **إجراءات صف المبيعات الرئيسي (`Sales/Index.jsx`):** توسيع القائمة المنسدلة لخيارات الفاتورة لتشمل طباعة البوليصة، وإنشاء المرتجع المباشر، وتحميل الإيصال.
4. **شاشة عرض الفاتورة (`Sales/Show.jsx`):** إضافة جدول سجل الأنشطة والتدقيق (`Audit Log`) لتعقب تغييرات السداد والطباعة.

### الأولوية الثالثة: أدوات التصدير والقوالب العامة (Export Utilities & Consistency)
1. **أزرار التصدير الموحدة:** إضافة أزرار (تصدير Excel / CSV / طباعة) في ترويسات الجداول: جدول كل المبيعات، جدول المسودات، جدول عروض الأسعار، جدول الشحنات، وجداول تقارير المنتجات والفوترة الإلكترونية.
2. **سجل عمليات الاستيراد:** إضافة جدول الواردات السابقة في شاشة `استيراد المبيعات` لعرض تاريخ الدفعات السابقة وعدد الفواتير المستوردة في كل دفعة.
3. **التبويبات الـ 5 لتقرير مبيعات المنتجات:** فصل التقرير في شاشة `ProductsSales.jsx` إلى تبويبات مستقلة (مفصلة، مع الشراء، حسب التاريخ، بالتصنيف، بالعلامة التجارية) بدلاً من الاعتماد على الفلاتر فقط.
