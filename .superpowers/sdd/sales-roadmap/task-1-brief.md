# Task 1 Brief — استكمال دورة عروض الأسعار (Quotation Lifecycle)

## Context
Project: `d:\laravel projects\ERP_Accounting`  
Stack: Laravel 12 + Inertia.js v3 + React 19 + Tailwind CSS v4 + MySQL  
Language: Arabic UI, RTL layout, SAR currency  
BASE commit: `4363e8bce9c842c53f67f5f57488577cf0756846`

## الهدف
استكمال دورة حياة عروض الأسعار بالكامل. حالياً يوجد فقط: `index`, `create`, `store`, `show`. المطلوب إضافة: `update`, `destroy`, `convertToSale`, `updateStatus`.

## الملفات الموجودة (اقرأها قبل التنفيذ)
- `app/Http/Controllers/QuotationController.php` — 122 سطر
- `app/Services/SaleService.php` — الدالة `createQuotation` في السطر 534، والدالة `create` في السطر 37
- `app/Models/Quotation.php` — 71 سطر
- `app/Http/Requests/StoreQuotationRequest.php` — اقرأه
- `resources/js/Pages/Sales/Quotations/` — `Index.jsx`, `Create.jsx`, `Show.jsx`
- `tests/Feature/PhaseC2/SaleScreensTest.php` — اقرأ الاختبارات الموجودة (لا تكسرها)
- `routes/web.php` — السطور 42-46 (routes الحالية)

## الفجوات المطلوب معالجتها

### 1. تعديل عرض السعر (`update`)
- Route: `PUT /sales/quotations/{quotation}` → `sales.quotations.update`
- Controller: `QuotationController::update(UpdateQuotationRequest $request, Quotation $quotation)`
- Service: `SaleService::updateQuotation(Quotation $quotation, array $data): Quotation`
- يحذف الأسطر القديمة ويُنشئ جديدة (replace strategy) + يعيد حساب المجاميع
- يجب أن يمنع التعديل إذا كانت الحالة `accepted`
- Permission: `sales.quotation_create.view` (إعادة استخدام نفس الصلاحية)
- Request validation: نفس `StoreQuotationRequest` أو مشتقة منه
- صفحة React: `resources/js/Pages/Sales/Quotations/Edit.jsx` (أنشئ بناءً على `Create.jsx`)

### 2. حذف عرض السعر (`destroy`)
- Route: `DELETE /sales/quotations/{quotation}` → `sales.quotations.destroy`
- Controller: `QuotationController::destroy(Request $request, Quotation $quotation)`
- يحذف الأسطر ثم يحذف الاقتباس داخل transaction
- يمنع الحذف إذا كانت الحالة `accepted` (مرتبط بفاتورة)
- يعيد redirect لـ `sales.quotations.index` مع رسالة نجاح

### 3. تحويل لفاتورة (`convertToSale`)
- Route: `POST /sales/quotations/{quotation}/convert` → `sales.quotations.convert`
- Controller: `QuotationController::convertToSale(Request $request, Quotation $quotation)`
- Service: `SaleService::convertQuotationToSale(Quotation $quotation): SaleOrder`
- المنطق:
  1. تحقق أن الحالة ليست `accepted` (منع التحويل المزدوج)
  2. تحقق أن الحالة ليست `rejected` أو `expired`
  3. استدعِ `SaleService::create()` مع بيانات الاقتباس + `source_quotation_id = $quotation->id`
  4. حدّث `$quotation->status = 'accepted'` داخل نفس الـ transaction
  5. أعد redirect لـ `sales.orders.show` للفاتورة الجديدة مع رسالة نجاح
- **مهم:** `SaleOrder` يحتوي على `source_quotation_id` (عمود موجود فعلاً في الـ migration)

### 4. تغيير حالة عرض السعر (`updateStatus`)
- Route: `POST /sales/quotations/{quotation}/status` → `sales.quotations.update-status`
- Controller: `QuotationController::updateStatus(Request $request, Quotation $quotation)`
- يقبل `status` من: `['draft', 'sent', 'accepted', 'rejected', 'expired']`
- يمنع تغيير حالة المقبول (`accepted`) إلى أي حالة أخرى بعد التحويل
- يعيد redirect لـ `sales.quotations.show` مع رسالة

### 5. تحديث `Show.jsx`
- أضف أزرار: تعديل، حذف، تحويل لفاتورة، تغيير الحالة (قبول/رفض/إرسال)
- اعرض `expiry_date` والحالة الحالية بوضوح
- الأزرار مشروطة بالحالة (مثلاً: لا زر تحويل إذا `accepted`)

### 6. تحديث `Index.jsx`
- أضف زر "تحويل لفاتورة" في كل صف (مشروط بالحالة)
- أضف زر حذف في كل صف

## Routes المطلوبة (أضفها في `routes/web.php` بعد السطر 46)
```php
Route::put('/sales/quotations/{quotation}', [QuotationController::class, 'update'])->name('sales.quotations.update');
Route::delete('/sales/quotations/{quotation}', [QuotationController::class, 'destroy'])->name('sales.quotations.destroy');
Route::post('/sales/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('sales.quotations.convert');
Route::post('/sales/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('sales.quotations.update-status');
```

## الاختبارات المطلوبة (اكتبها أولاً - TDD)
في `tests/Feature/PhaseC2/` أنشئ `QuotationLifecycleTest.php`:

```php
// test_quotation_can_be_updated_with_new_lines_and_recalculates_totals
// test_accepted_quotation_cannot_be_updated
// test_quotation_can_be_deleted_if_not_accepted
// test_accepted_quotation_cannot_be_deleted
// test_quotation_convert_to_sale_sets_source_and_updates_status_to_accepted
// test_quotation_cannot_be_converted_twice
// test_rejected_quotation_cannot_be_converted
// test_expired_quotation_cannot_be_converted
// test_quotation_status_update_sent_rejected_expired
// test_accepted_status_cannot_be_changed_after_conversion
```

## قواعد عمل حرجة
1. **منع التحويل المزدوج:** `convertToSale` يتحقق من `$quotation->status === 'accepted'` قبل التنفيذ، ويرمي `InvalidArgumentException` إذا كانت accepted.
2. **الـ transaction:** تحديث حالة الاقتباس و إنشاء الفاتورة في نفس الـ `DB::transaction`.
3. **`source_quotation_id`:** يُمرَّر في مصفوفة `$data` إلى `SaleService::create()` — تأكد أن العمود موجود في `SaleOrder::$fillable`.
4. **لا مخزون:** تحويل الاقتباس لفاتورة يستدعي `SaleService::create()` الذي يخصم المخزون — هذا صحيح وليس bug.
5. **لا migration:** لا حاجة لأي migration في هذه المهمة.

## التحقق من `source_quotation_id`
قبل التنفيذ، تحقق أن:
```php
// في SaleOrder::$fillable
'source_quotation_id'
// في الـ migration: موجود فعلاً
```
إذا لم يكن في `$fillable`، أضفه.

## معايير القبول
- [ ] `php artisan test --filter=QuotationLifecycleTest` ينجح بـ 10 اختبارات
- [ ] عرض السعر يتحول لفاتورة مرة واحدة فقط
- [ ] `source_quotation_id` مسجل في الفاتورة الناتجة
- [ ] الحالة `accepted` تُحدَّث عند التحويل
- [ ] الاقتباس المقبول لا يمكن حذفه
- [ ] الاقتباس المقبول لا يمكن تعديله
- [ ] الاختبارات القديمة في `SaleScreensTest` لا تزال تمر

## ملفات للقراءة الإلزامية
1. اقرأ `app/Services/SaleService.php` كاملاً لفهم دالة `create()` وكيفية استدعائها
2. اقرأ `app/Http/Requests/StoreQuotationRequest.php` لفهم validation الحالي
3. تحقق من `database/migrations/*_create_sale_orders_table.php` للتأكد من وجود `source_quotation_id`
4. اقرأ `resources/js/Pages/Sales/Quotations/Create.jsx` لبناء `Edit.jsx` بناءً عليه

## Report File
اكتب تقريرك الكامل في: `d:\laravel projects\ERP_Accounting\.superpowers\sdd\sales-roadmap\task-1-report.md`
أرسل لي فقط: Status (DONE/DONE_WITH_CONCERNS/BLOCKED), الـ commits، نتيجة الاختبارات، أي مخاوف.

## تنبيهات
- لا تنشئ subagents
- لا تعدل اختبارات موجودة
- لا تغيّر أي migration موجود
- التزم بـ RTL والعربية في رسائل الخطأ والنجاح
- استخدم `abort_unless` للصلاحيات كما في `QuotationController` الحالي

