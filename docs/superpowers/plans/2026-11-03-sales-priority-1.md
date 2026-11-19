# موديول المبيعات — خطة تنفيذ فجوات الأولوية الأولى (Priority 1)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** استكمال وتنفيذ جميع متطلبات الأولوية الأولى لموديول المبيعات في نظام `ERP_Accounting`: أزرار الكاشير السريعة في واجهة POS (تعليق الفواتير Hold، حفظ مسودة Draft، تحويل لعرض سعر Quote، قائمة المعلقات، استعراض العمليات الأخيرة Recent Transactions)، تحديث بنية الجداول وحقول المسودات والبيع، وتغطية ذلك باختبارات آلية 100%.

**Architecture:** 
- التعليق عبر جدول `sale_drafts` بحقل `is_held` (بدون حجز مخزون وبدون حجز سيريالات، مع التحقق من الرصيد والسيريال عند الاستعادة؛ دون استخدام localStorage ودون جدول جديد وفق قرار المستخدم).
- إضافة حقول `payment_term_number` و `payment_term_type` و `cost_center_id` (nullable بلا واجهة) إلى `sale_orders`.
- توحيد بنود المسودات في `sale_draft_lines` لتشمل `discount_amount` و `tax_amount` تماشياً مع عروض الأسعار وفواتير البيع.
- إضافة أزرار الكاشير المباشرة في شريط POS السفلي (`Screen.jsx`) مع نوافذ منبثقة تفاعلية للمعلقات والعمليات الأخيرة.

**Tech Stack:** Laravel 12, MySQL, Inertia.js v3, React 19, Tailwind CSS v4, Pest/PHPUnit.

**Spec:** 
- المرجع الأساسي للشاشات: `docs/screens/sales.md` (الشاشات 1، 3، 5، 6، 7)
- وثيقة تدقيق المرجع: `docs/screens/sales-reference-comparison.md`
- قرارات المستخدم وقرارات التصميم: `docs/DECISIONS.md` و `docs/DB_SCHEMA.md`

## Global Constraints

- الحفاظ الصارم على مكدس Laravel 12 + Inertia.js + React 19 + Tailwind CSS v4.
- دعم اللغة العربية والاتجاه RTL والهوية البصرية الحالية.
- الحفاظ على سلامة حركات المخزون وقيود المحاسبة وقاعدة الصدق (Evidence before assertions).
- تحديث `DECISIONS.md` و `DB_SCHEMA.md` قبل تنفيذ أي Migration.
- عدم المساس بأي وظيفة تعمل حالياً بنجاح؛ والتأكد من اجتياز جميع اختبارات المشروع (Full Test Suite Pass) ومطابقة المخزون (`php artisan stock:reconcile`).

## Review Focus

- [ ] استعادة الفاتورة المعلقة (Restore Held Draft) بعد بيع أحد أصنافها أو نفاذ مخزونه يجب أن تفحص التوفر وتمنع الإدخال العشوائي.
- [ ] تعليق الفاتورة (Hold) لا ينشئ أي قيد محاسبي ولا حركة مخزنية ولا يحجز السيريال.
- [ ] زر المسودة وزر عرض السعر من واجهة POS يفرغان سلة الكاشير بعد الحفظ الناجح ويصدران إشعاراً للمستخدم.
- [ ] العمليات الأخيرة داخل POS تعرض آخر فواتير الجلسة فقط وتتيح إعادة فتح معاينة الإيصال الحراري وطباعته.
- [ ] نموذج إضافة وتعديل المسودة (`Drafts/Create.jsx` و `Drafts/Edit.jsx`) يحسب الخصم والضريبة لكل سطر بدقة.

---

## Tasks Overview

### Task 1: توثيق القرارات المعمارية وتحديث مخطط قاعدة البيانات (DECISIONS.md & DB_SCHEMA.md)
**Files:**
- Modify: `docs/DECISIONS.md`
- Modify: `docs/DB_SCHEMA.md`

### Task 2: إنشاء وتشغيل ترحيل قاعدة البيانات (Database Migrations)
**Files:**
- Create: `database/migrations/2026_11_03_000001_add_priority1_fields_to_sales_tables.php`
- Modify: `app/Models/SaleDraft.php`
- Modify: `app/Models/SaleDraftLine.php`
- Modify: `app/Models/SaleOrder.php`

### Task 3: تحديث مسارات ونماذج الـ Backend لنقاط البيع والمسودات
**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/PosSessionController.php`
- Modify: `app/Http/Controllers/SaleDraftController.php`
- Modify: `app/Http/Requests/StoreSaleDraftRequest.php`
- Modify: `app/Http/Requests/UpdateSaleDraftRequest.php`

### Task 4: كتابة الاختبارات المؤتمتة لحركات الكاشير والمسودات (Feature Tests)
**Files:**
- Modify: `tests/Feature/PhaseC2/PosCheckoutTest.php`
- Modify: `tests/Feature/PhaseC2/SaleDraftLifecycleTest.php`
- Create: `tests/Feature/PhaseC2/PosQuickActionsTest.php`

### Task 5: تحديث واجهة الكاشير POS بالأزرار السريعة والنوافذ المنبثقة
**Files:**
- Modify: `resources/js/Pages/Pos/Screen.jsx`

### Task 6: تحديث واجهات إدخال وتعديل المسودات (Drafts Create & Edit UI)
**Files:**
- Modify: `resources/js/Pages/Sales/Drafts/Create.jsx`
- Modify: `resources/js/Pages/Sales/Drafts/Edit.jsx`
- Modify: `resources/js/Pages/Sales/Drafts/Show.jsx`

### Task 7: التحقق الشامل وبناء الأصول ومطابقة المخزون وتحديث سجل التقدم
**Commands & Checks:**
- `php artisan test`
- `npm run build`
- `php artisan stock:reconcile`
- Modify: `docs/screens/sales-gap.md`
- Modify: `docs/screens/sales-reference-comparison.md`
- Modify: `docs/PROGRESS.md`

---

## Detailed Steps

### Task 1: توثيق القرارات وتحديث مخطط قاعدة البيانات
- [ ] إضافة ADR-37 في `docs/DECISIONS.md`:
  - تعليق فواتير الكاشير عبر `sale_drafts.is_held` المنطقي (بدون حجز مخزون وبدون حجز سيريالات، والتحقق عند الاستعادة).
  - إضافة `payment_term_number` و `payment_term_type` و `cost_center_id` (nullable) إلى `sale_orders`.
  - إضافة `discount_amount` و `tax_amount` إلى `sale_draft_lines`.
- [ ] تحديث `docs/DB_SCHEMA.md` في الأقسام 6.2 و 6.3 ليعكس الحقول الجديدة.

### Task 2: إنشاء وتشغيل الـ Migration وتحديث Models
- [ ] إنشاء ملف Migration `2026_11_03_000001_add_priority1_fields_to_sales_tables.php`:
  - جدول `sale_drafts`: إضافة `is_held` (boolean default false).
  - جدول `sale_draft_lines`: إضافة `discount_amount` (decimal 18,4 default 0) و `tax_amount` (decimal 18,4 default 0).
  - جدول `sale_orders`: إضافة `payment_term_number` (unsignedInteger nullable)، `payment_term_type` (string nullable)، `cost_center_id` (foreignId nullable).
- [ ] تحديث `$fillable` و `$casts` في `SaleDraft`, `SaleDraftLine`, `SaleOrder`.
- [ ] تشغيل `php artisan migrate`.

### Task 3: تحديث الـ Backend لميزات الكاشير السريعة
- [ ] إضافة مسارات في `routes/web.php` تحت بادئة المبيعات / POS:
  - `POST /sales/pos/hold` -> `PosSessionController@hold`
  - `POST /sales/pos/draft` -> `PosSessionController@saveDraft`
  - `POST /sales/pos/quotation` -> `PosSessionController@saveQuotation`
  - `GET /sales/pos/held-drafts` -> `PosSessionController@getHeldDrafts`
  - `POST /sales/pos/restore-held/{draft}` -> `PosSessionController@restoreHeldDraft`
  - `DELETE /sales/pos/held-drafts/{draft}` -> `PosSessionController@deleteHeldDraft`
  - `GET /sales/pos/recent-sales` -> `PosSessionController@getRecentSales`
- [ ] تنفيذ الدوال في `PosSessionController` مع حماية الصلاحيات وعزل الفروع:
  - التحقق من المخزون والسيريالات المتاحة عند `restoreHeldDraft`.
- [ ] تحديث `SaleDraftController` و Requests لتقبل وحفظ `discount_amount` و `tax_amount` للأسطر.

### Task 4: كتابة الاختبارات المؤتمتة
- [ ] إنشاء `tests/Feature/PhaseC2/PosQuickActionsTest.php`:
  - اختبار `test_cashier_can_hold_cart_as_draft_with_is_held_flag`
  - اختبار `test_cashier_can_list_held_drafts_for_current_branch`
  - اختبار `test_cashier_can_restore_held_draft_verifying_stock`
  - اختبار `test_cashier_cannot_restore_held_draft_if_serial_is_sold`
  - اختبار `test_cashier_can_save_cart_as_regular_draft`
  - اختبار `test_cashier_can_save_cart_as_quotation`
  - اختبار `test_cashier_can_view_recent_completed_sales_in_session`
- [ ] تشغيل الاختبارات والتأكد من اجتيازها.

### Task 5: تحديث واجهة POS بالأزرار السريعة والنوافذ
- [ ] في `resources/js/Pages/Pos/Screen.jsx`:
  - إضافة أزرار في شريط الكاشير السفلي:
    - زر `تعليق (F6)` وزر `المعلقات (عدّاد المعلقات)`.
    - زر `مسودة (F7)`.
    - زر `عرض سعر (F8)`.
    - زر `العمليات الأخيرة (F9)`.
  - إضافة Modal الفواتير المعلقة: استعراض الفواتير المعلقة واستعادتها للسلة أو حذفها.
  - إضافة Modal العمليات الأخيرة: استعراض آخر الفواتير المكتملة في الجلسة مع خيار إعادة طباعة الإيصال الحراري.

### Task 6: تحديث شاشات إدخال وتعديل المسودات
- [ ] في `resources/js/Pages/Sales/Drafts/Create.jsx`:
  - إضافة حقول الخصم والضريبة والسعر شامل الضريبة لكل سطر.
  - تحديث حسابات الإجمالي.
- [ ] في `resources/js/Pages/Sales/Drafts/Edit.jsx`:
  - تطبيق نفس الحقول في التعديل.
- [ ] في `resources/js/Pages/Sales/Drafts/Show.jsx`:
  - إظهار أعمدة الخصم والضريبة إن وجدت.

### Task 7: التحقق الشامل وتحديث التوثيق
- [ ] تشغيل `php artisan test`.
- [ ] تشغيل `npm run build`.
- [ ] تشغيل `php artisan stock:reconcile`.
- [ ] تحديث `docs/screens/sales-gap.md` و `docs/screens/sales-reference-comparison.md` و `docs/PROGRESS.md`.

