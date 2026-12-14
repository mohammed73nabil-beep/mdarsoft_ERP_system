# خطة تنفيذ استكمال موديول المبيعات — Sales Module Roadmap

> **للمنفذين:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task.

**الهدف:** استكمال موديول المبيعات في `ERP_Accounting` ليصل لمستوى احترافي مطابق لـ Ultra Soft ERP مع الحفاظ على جميع التحسينات المعمارية الموجودة.

**المعمارية:** Laravel 12 + Inertia.js v3 + React 19 + Tailwind CSS v4 + MySQL

**المرجع:** `docs/screens/sales.md` + `docs/screens/sales-gap.md`

**القيود الإلزامية:**
- لا تعديل على بنية قاعدة البيانات الحالية إلا عند الضرورة المثبتة
- لا استبدال معمارية قائمة
- الحفاظ على اختبارات PHP الموجودة
- دعم RTL والعربية
- دعم ZATCA وSAR

---

## Global Constraints

- Laravel 12, PHP 8.3+, Inertia.js v3, React 19, Tailwind CSS v4
- MySQL مع transactions وlockForUpdate في كل عملية مالية
- جميع routes داخل middleware `auth` + permission check
- رسائل الخطأ بالعربية
- Tests: `php artisan test --filter=<TestClass>` للتحقق
- لا تنشئ migration إلا بعد إثبات الحاجة من الكود الفعلي

---

## Review Focus

الحالات الأكثر احتمالاً للمشاكل عند التنفيذ:

1. **تحويل عرض السعر لفاتورة**: منع إعادة التحويل مرتين، تسجيل `source_quotation_id`، تحديث حالة الاقتباس لـ `accepted`
2. **المرتجع المباشر**: جعل `original_sale_id` nullable يتطلب migration + تعديل `SaleService::createReturn`
3. **Hold في POS**: الباسكت المعلق لا يجب أن يكون transaction — يُخزَّن في localStorage أو جدول مؤقت
4. **تفصيل المدفوعات في Shift Summary**: الاستعلام يحتاج JOIN على `sale_payments` + `payment_methods` مجمّعاً لكل وردية
5. **تغيير حالة عرض السعر**: الانتقال `rejected → accepted` يجب أن يكون محمياً، مع منع تحويل المرفوض لفاتورة

---

## الدفعات (Batches)

---

### الدفعة 1: استكمال دورة عروض الأسعار (Quotation Lifecycle)

**الأولوية:** عالية — ثغرة وظيفية أساسية
**الوقت المقدر:** 1-2 يوم
**الاعتماديات:** لا اعتماديات خارجية

**الفجوات التي تُعالج:**
- تحويل عرض السعر لفاتورة بيع
- تغيير حالة عرض السعر (قبول/رفض/إرسال)
- حذف عرض السعر
- تعديل عرض سعر موجود
- عرض `expiry_date` في الواجهة

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/QuotationController.php` | إضافة `update()`, `destroy()`, `convertToSale()`, `updateStatus()` |
| `routes/web.php` | إضافة routes جديدة |
| `resources/js/Pages/Sales/Quotations/Index.jsx` | إضافة أزرار تحويل، قبول، رفض، حذف |
| `resources/js/Pages/Sales/Quotations/Show.jsx` | إضافة أزرار + عرض expiry_date والحالة |
| `resources/js/Pages/Sales/Quotations/Edit.jsx` | **إنشاء جديد** |
| `tests/Feature/PhaseC2/SaleScreensTest.php` | إضافة tests جديدة |

**Migrations المطلوبة:** لا شيء — `quotations.expiry_date` و`quotations.status` موجودان

**Routes الجديدة:**
```php
Route::put('/sales/quotations/{quotation}', [QuotationController::class, 'update'])->name('sales.quotations.update');
Route::delete('/sales/quotations/{quotation}', [QuotationController::class, 'destroy'])->name('sales.quotations.destroy');
Route::post('/sales/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('sales.quotations.convert');
Route::post('/sales/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('sales.quotations.update-status');
```

**Interfaces:**
- `convertToSale(Quotation $quotation)`: يستدعي `SaleService::create()` مع `source_quotation_id` ويحدّث حالة الاقتباس لـ `accepted`
- `updateStatus(Request $request, Quotation $quotation)`: يقبل `status` من `[sent, accepted, rejected, expired]`

**الاختبارات المطلوبة:**
- [ ] `test_quotation_convert_to_sale_sets_source_and_updates_status_to_accepted`
- [ ] `test_quotation_cannot_be_converted_twice`
- [ ] `test_quotation_status_update_accepted_rejected_sent`
- [ ] `test_expired_quotation_cannot_be_converted`
- [ ] `test_quotation_can_be_deleted_if_not_converted`
- [ ] `test_quotation_update_changes_lines_and_totals`

**معايير القبول:**
- [ ] عرض السعر يتحول لفاتورة مرة واحدة فقط — فاتورة ثانية محجوبة
- [ ] حالة الاقتباس تتغير عند التحويل لـ `accepted`
- [ ] `source_quotation_id` مُسجَّل في الفاتورة الناتجة
- [ ] حالة `expired` تمنع التحويل

**المخاطر:**
- منطق تحديث الحالة يجب أن يكون ضمن transaction مع `SaleService::create()`

---

### الدفعة 2: استكمال دورة المسودات (Draft Edit + Show)

**الأولوية:** متوسطة-عالية
**الوقت المقدر:** 0.5-1 يوم
**الاعتماديات:** لا شيء

**الفجوات التي تُعالج:**
- تعديل مسودة موجودة
- عرض تفاصيل المسودة (Show)
- فلتر التاريخ في قائمة المسودات

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/SaleDraftController.php` | إضافة `show()`, `edit()`, `update()` |
| `routes/web.php` | إضافة routes |
| `resources/js/Pages/Sales/Drafts/Index.jsx` | إضافة زر Edit + Show + date filters |
| `resources/js/Pages/Sales/Drafts/Show.jsx` | **إنشاء جديد** |
| `resources/js/Pages/Sales/Drafts/Edit.jsx` | **إنشاء جديد** (أو استخدام Create.jsx بتعديل) |

**Routes الجديدة:**
```php
Route::get('/sales/drafts/{draft}', [SaleDraftController::class, 'show'])->name('sales.drafts.show');
Route::get('/sales/drafts/{draft}/edit', [SaleDraftController::class, 'edit'])->name('sales.drafts.edit');
Route::put('/sales/drafts/{draft}', [SaleDraftController::class, 'update'])->name('sales.drafts.update');
```

**Migrations المطلوبة:** لا شيء

**الاختبارات المطلوبة:**
- [ ] `test_draft_can_be_viewed_and_edited`
- [ ] `test_draft_update_recalculates_totals`

**معايير القبول:**
- [ ] تعديل المسودة يحدث الأسطر والمجاميع
- [ ] صفحة Show تعرض جميع بيانات المسودة
- [ ] فلتر التاريخ يعمل في قائمة المسودات

---

### الدفعة 3: استكمال المرتجعات (Return Enhancements)

**الأولوية:** متوسطة
**الوقت المقدر:** 1 يوم
**الاعتماديات:** Migration مطلوب لـ `return_type`

**الفجوات التي تُعالج:**
- المرتجع المباشر (بلا فاتورة أصلية) — `return_type = 'direct'`
- تغيير حالة الاسترداد (`refund_method`)
- حذف المرتجع (بعكس المخزون)

**Migration المطلوب:**
```php
// يجعل original_sale_id nullable ويضيف return_type
$table->foreignId('original_sale_id')->nullable()->change(); // جعله nullable
$table->enum('return_type', ['linked', 'direct'])->default('linked')->after('status');
```

> ⚠️ **قرار معماري مفتوح:** جعل `original_sale_id` nullable يتعارض مع constraint الحالية التي تربط المرتجع دائماً بفاتورة. راجع مع صاحب القرار قبل التنفيذ.

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `database/migrations/[new]` | إضافة `return_type` + جعل `original_sale_id` nullable |
| `app/Services/SaleService.php::createReturn` | دعم `return_type='direct'` بدون `original_sale_id` |
| `app/Http/Controllers/SaleReturnController.php` | إضافة `destroy()` + `updateRefundMethod()` |
| `app/Http/Requests/StoreSaleReturnRequest.php` | دعم الحالتين |
| `routes/web.php` | routes جديدة |
| `resources/js/Pages/Sales/Returns/Create.jsx` | دعم المرتجع المباشر |
| `resources/js/Pages/Sales/Returns/Show.jsx` | إضافة زر تغيير حالة الاسترداد |

**الاختبارات المطلوبة:**
- [ ] `test_direct_return_without_original_sale_restores_stock`
- [ ] `test_sale_return_can_be_deleted_and_stock_restored`
- [ ] `test_refund_method_can_be_updated_on_confirmed_return`

**معايير القبول:**
- [ ] مرتجع مباشر يُنشأ بدون `sale_id`
- [ ] حذف المرتجع يُعيد المخزون إلى وضعه
- [ ] تغيير `refund_method` لا يؤثر على المخزون

---

### الدفعة 4: استكمال POS — Shift Summary + طرق الدفع

**الأولوية:** متوسطة
**الوقت المقدر:** 1 يوم
**الاعتماديات:** لا migration مطلوب

**الفجوات التي تُعالج:**
- تفصيل طرق الدفع في `SessionShow`
- Modal ملخص الوردية داخل POS

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/PosSessionController.php::show` | إضافة query لتجميع المدفوعات بطريقة الدفع |
| `resources/js/Pages/Pos/SessionShow.jsx` | إضافة section تفصيل طرق الدفع |
| `resources/js/Pages/Pos/Screen.jsx` | إضافة زر + Modal «ملخص الوردية» |

**Backend Query الجديد في `show()`:**
```php
$paymentBreakdown = SalePayment::whereIn('sale_order_id', $sales->pluck('id'))
    ->join('payment_methods', 'sale_payments.payment_method_id', '=', 'payment_methods.id')
    ->groupBy('payment_methods.id', 'payment_methods.name')
    ->selectRaw('payment_methods.name, SUM(sale_payments.amount) as total')
    ->get();
```

**الاختبارات المطلوبة:**
- [ ] `test_session_show_includes_payment_breakdown_by_method`

**معايير القبول:**
- [ ] `SessionShow` يعرض تفصيل: نقد X ريال، شبكة Y ريال، آجل Z ريال
- [ ] Modal الوردية في POS يفتح ويعرض ملخصاً مالياً

---

### الدفعة 5: استكمال POS — Hold/Suspend + إجراءات إضافية

**الأولوية:** متوسطة
**الوقت المقدر:** 1-2 يوم

**قرار معماري مفتوح:**
> هل يُخزَّن Hold في `localStorage` (جلسة المتصفح فقط) أم في جدول `pos_held_orders` في DB؟
> - `localStorage`: بسيط — لكن يُفقد عند إغلاق المتصفح
> - جدول DB: أشمل — لكن يستلزم migration جديد
> **يُنصح بـ `localStorage` في المرحلة الأولى** مع إمكانية الترقية لاحقاً.

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `resources/js/Pages/Pos/Screen.jsx` | إضافة منطق Hold + عرض الطلبات المعلقة |

**الاختبارات المطلوبة:** اختبارات Frontend (لا backend للـ localStorage)

**معايير القبول:**
- [ ] زر Hold يحفظ السلة الحالية ويفتح سلة جديدة
- [ ] زر «استعادة» يعرض الطلبات المعلقة
- [ ] السلة المعلقة محفوظة في جلسة المتصفح

---

### الدفعة 6: استكمال الشحنات (Shipments Enhancements)

**الأولوية:** متوسطة-منخفضة
**الوقت المقدر:** 0.5 يوم

**الفجوات التي تُعالج:**
- إضافة حالة `packed` (معبأة)
- إضافة حقل `delivered_to` (اسم المستلم)
- عرض الشحنات في صفحة Show الفاتورة

**Migrations المطلوبة:**
```php
// migration جديد
$table->string('delivered_to')->nullable()->after('delivered_at');
// تعديل ENUM status لإضافة packed
DB::statement("ALTER TABLE shipments MODIFY COLUMN status ENUM('pending','packed','shipped','delivered','returned') DEFAULT 'pending'");
```

> ⚠️ **مخاطرة:** تعديل ENUM في MySQL يستلزم MODIFY COLUMN — تحقق من التوافق مع البيانات الموجودة.

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `database/migrations/[new]` | إضافة `delivered_to` + تعديل ENUM |
| `app/Http/Controllers/ShipmentController.php::update` | تحديث قائمة الحالات |
| `app/Http/Controllers/SaleController.php::show` | إضافة `'shipments'` لقائمة load |
| `resources/js/Pages/Sales/Show.jsx` | إضافة section الشحنات |
| `resources/js/Pages/Sales/Shipments/Show.jsx` | إضافة حقل المستلم |

**الاختبارات المطلوبة:**
- [ ] `test_shipment_packed_status_transition`
- [ ] `test_shipment_delivered_to_recorded`

**معايير القبول:**
- [ ] حالة `packed` متاحة وقابلة للاختيار
- [ ] `delivered_to` يُحفظ عند التوصيل
- [ ] صفحة Show الفاتورة تعرض الشحنات المرتبطة

---

### الدفعة 7: إجراءات الفاتورة الإضافية (Print + Duplicate + Email)

**الأولوية:** متوسطة-منخفضة
**الوقت المقدر:** 1 يوم

**الفجوات التي تُعالج:**
- طباعة الفاتورة من قائمة كل المبيعات
- نسخ/تكرار الفاتورة
- (اختياري) إرسال بريد إلكتروني

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/SaleController.php` | إضافة `print()`, `duplicate()` |
| `routes/web.php` | routes جديدة |
| `resources/js/Pages/Sales/Index.jsx` | dropdown actions للصف |
| `resources/js/Pages/Sales/Show.jsx` | زر طباعة بالمسار الصحيح |

> انظر `PurchaseController` للنمط المستخدم في المشتريات قبل التنفيذ.

**الاختبارات المطلوبة:**
- [ ] `test_sale_invoice_print_returns_pdf_or_html`
- [ ] `test_duplicate_sale_creates_new_confirmed_order`

---

### الدفعة 8: التقارير الأساسية (Reports Phase 1)

**الأولوية:** منخفضة-متوسطة
**الوقت المقدر:** 3-5 أيام
**الاعتماديات:** لا migrations

**التقارير المستهدفة (بالأولوية):**
1. **تقرير سجل المدفوعات** (`/sales/reports/sales-report`) — جدول تفصيلي بالمدفوعات
2. **تقرير المشتريات والمبيعات** (`/sales/purchases-and-sales`) — مقارنة مالية
3. **تقرير مبيعات المنتجات** (`/sales/reports/products-sales`) — 5 تبويبات
4. **تقرير مرتجع المنتجات** (`/sales/reports/products-returns`)

**للكل:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/SalesReportController.php` | **إنشاء جديد** |
| `routes/web.php` | تعديل من `renderModule` لـ Controller حقيقي |
| `resources/js/Pages/Sales/Reports/[name].jsx` | **إنشاء جديد** |

**الاختبارات المطلوبة:**
- [ ] `test_sales_report_returns_correct_totals`
- [ ] `test_product_sales_report_top_products`

---

### الدفعة 9: استيراد المبيعات (CSV Import)

**الأولوية:** منخفضة
**الوقت المقدر:** 2-3 أيام

**الملفات المتوقع تعديلها:**

| الملف | العملية |
|-------|---------|
| `app/Http/Controllers/SaleImportController.php` | **إنشاء جديد** |
| `app/Jobs/ImportSalesJob.php` | **إنشاء جديد** (Queue) |
| `routes/web.php` | تعديل `/sales/import` |
| `resources/js/Pages/Sales/Import.jsx` | **إنشاء جديد** |

> ⚠️ الاستيراد يجب أن يمر عبر `SaleService::create()` الحالية لضمان تنفيذ كل منطق المخزون والمحاسبة.

**الاختبارات المطلوبة:**
- [ ] `test_import_csv_creates_sale_orders_correctly`
- [ ] `test_import_rejects_invalid_products`

---

### الدفعة 10: تكامل ZATCA (Electronic Invoice)

**الأولوية:** منخفضة (مؤجل بـ ADR-32)
**الوقت المقدر:** 5+ أيام

> **قرار معماري مفتوح:** انتظار اكتمال ADR-32 ومحرك الفوترة قبل البدء.
> الحقول موجودة (`zatca_uuid`, `invoice_hash`, `qr_code`, `zatca_status`, `zatca_submitted_at`).
> المطلوب: محرك ZATCA UBL 2.1 + API للهيئة + QR Code Generator.

---

## ترتيب التنفيذ الموصى به

```
D1 (عروض أسعار) → D2 (مسودات) → D3 (مرتجعات) → D4 (POS Shift) → D6 (شحنات) → D7 (إجراءات) → D5 (POS Hold) → D8 (تقارير) → D9 (استيراد) → D10 (ZATCA)
```

**السبب:** الدفعات 1-3 وظيفية أساسية تحل ثغرات في دورة البيع. 4 و6 تكميلية سريعة. 5 قرار معماري يستلزم موافقة. 7 تحسين UX. 8-10 ميزات إضافية.

