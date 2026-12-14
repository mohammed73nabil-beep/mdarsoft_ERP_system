# التدقيق الهندسي لواجهات موديول التقارير البريدية (Email Reports UI Audit)

**تاريخ التدقيق:** 2026-12-08  
**نطاق التدقيق:** الواجهات الأمامية (`resources/js/Pages/EmailReports/*`)، المتحكم (`EmailReportController.php`)، المسارات (`routes/web.php`)، القائمة (`menu.config.js`)، الصلاحيات، عزل الفروع والشركات، وإعدادات SMTP.

---

## 1. ملخص الحالة

تم بناء جميع الشاشات الخمس المطلوبة للموديول مع ربطها بـ 12 مساراً في `routes/web.php` وإضافتها إلى `menu.config.js` مع إعادة استخدام مكونات النظام المشتركة (`AppLayout`، `PageHeader`، `ModalShell`، `Pagination`).  
**النتيجة العامة:** الواجهات مكتملة هيكلياً وبصرياً ومتوافقة مع RTL، لكنها **غير جاهزة للانتقال مباشرة إلى بناء Backend** قبل معالجة **3 فجوات حرجة/عالية** في `EmailReportController.php` (استيراد نموذج غير موجود `BusinessSetting`، غياب عزل `business_id` و`branch_id` في `accessibleBranches()`، وغياب فحص الصلاحيات على مستوى المسارات/المتحكم).

---

## 2. جدول المسارات الاثني عشر ونتيجة فحص كل مسار

| # | المسار | HTTP | الدالة في `EmailReportController` | فحص الصلاحية | التحقق من المدخلات | الحالة الفعلية |
|---|---|---|---|---|---|---|
| 1 | `/email-reports` | `GET` | `index` | مفقود (يعتمد على `auth` فقط) | — | يعرض لوحة المتابعة ببيانات صفرية صادقة |
| 2 | `/email-reports/scheduled` | `GET` | `scheduled` | مفقود | `request->only(...)` | يعرض الجدول فارغاً مع الفلاتر |
| 3 | `/email-reports/create` | `GET` | `create` | مفقود | — | يعرض نموذج الإنشاء |
| 4 | `/email-reports` | `POST` | `store` | مفقود | مفقود (`Request` عام) | Stub يرجع رسالة خطأ واضحة |
| 5 | `/email-reports/logs` | `GET` | `logs` | مفقود | `request->only(...)` | يعرض سجل الإرسال فارغاً |
| 6 | `/email-reports/logs/{logId}/retry` | `POST` | `retryLog` | مفقود | — | Stub يرجع رسالة خطأ واضحة |
| 7 | `/email-reports/{id}/edit` | `GET` | `edit` | مفقود | `whereNumber('id')` | يعرض نموذج التعديل (بدون بيانات) |
| 8 | `/email-reports/{id}` | `PUT` | `update` | مفقود | مفقود (`Request` عام) | Stub يرجع رسالة خطأ واضحة |
| 9 | `/email-reports/{id}/toggle` | `PATCH` | `toggle` | مفقود | `whereNumber('id')` | Stub يرجع رسالة خطأ واضحة |
| 10 | `/email-reports/{id}/send-now` | `POST` | `sendNow` | مفقود | `whereNumber('id')` | Stub يرجع رسالة خطأ واضحة |
| 11 | `/email-reports/{id}` | `DELETE` | `destroy` | مفقود | `whereNumber('id')` | Stub يرجع رسالة خطأ واضحة |
| 12 | `/email-reports/{id}` | `GET` | `show` | مفقود | `whereNumber('id')` | يعرض صفحة التفاصيل (بدون بيانات) |

---

## 3. جدول الأزرار والإجراءات وحالة ربطها

| الشاشة | الزر / الإجراء | المسار المستهدف | حالة الربط |
|---|---|---|---|
| `Index.jsx` | إنشاء تقرير مجدول | `GET /email-reports/create` | متصل (تنقل Inertia) |
| `Index.jsx` | إعدادات البريد الحالية | `GET /settings/business` | متصل (تنقل Inertia) |
| `Index.jsx` | عرض السجل الكامل | `GET /email-reports/logs` | متصل (تنقل Inertia) |
| `Scheduled.jsx` | تطبيق الفلترة / إعادة تعيين | `GET /email-reports/scheduled` | متصل (Inertia `router.get`) |
| `Scheduled.jsx` | عرض / تعديل | `GET /email-reports/{id}` و`edit` | متصل (تنقل Inertia) |
| `Scheduled.jsx` | إرسال الآن / إيقاف-تفعيل / حذف | `POST/PATCH/DELETE` مع `ModalShell` | واجهة التأكيد متصلة، الـ Backend Stub |
| `Form.jsx` | إضافة/حذف مستلم | حالة محلية + تحقق Regex | متصل محلياً (يحتاج تحقق خادمي) |
| `Form.jsx` | حفظ التقرير | `POST /email-reports` أو `PUT /{id}` | متصل بـ Inertia `useForm`، الـ Backend Stub |
| `Show.jsx` | تعديل / إرسال الآن / إيقاف-تفعيل / رجوع | `GET/POST/PATCH` | واجهة التأكيد متصلة، الـ Backend Stub |
| `Logs.jsx` | الفلاتر + عرض التفاصيل (`ModalShell`) | `GET /email-reports/logs` + حالة محلية | متصل |
| `Logs.jsx` | إعادة المحاولة / تنزيل الملف | `POST /logs/{id}/retry` | مخفي عندما `backendReady === false` |

---

## 4. جدول أنواع التقارير السبعة ومصدر بيانات كل نوع

| # | المفتاح (`key`) | الاسم | مصدر البيانات الفعلي في النظام | الجاهزية لإعادة الاستخدام |
|---|---|---|---|---|
| 1 | `sales` | تقرير المبيعات | `SalesReportController` | يحتاج استخراج منطق الاستعلام إلى Service |
| 2 | `purchases` | تقرير المشتريات | `PurchaseReportController` | يحتاج استخراج منطق الاستعلام إلى Service |
| 3 | `expenses` | تقرير المصروفات | `ReportsController::expenses` | يحتاج استخراج منطق الاستعلام إلى Service |
| 4 | `profit_loss` | تقرير الأرباح والخسائر | `ReportsController::profitLoss` / `FinancialReportService` | `FinancialReportService` جاهز جزئياً |
| 5 | `stock_balances` | تقرير أرصدة المخزون | `InventoryAnalyticsReportController::stock` | يحتاج استخراج منطق الاستعلام إلى Service |
| 6 | `treasury_bank_movements` | تقرير حركة الخزائن والبنوك | `FinancialStatementService` | **جاهز** (Service مستقل) |
| 7 | `daily_financial_summary` | التقرير المالي اليومي المختصر | `AccountingOverviewController` / `FinancialReportService` | يحتاج تجميع مؤشرات اليوم في Service |

---

## 5. نتائج فحص الصلاحيات والعزل

1. **عزل الفروع والشركات (`Branch`):**
   - دالة `EmailReportController::accessibleBranches()` تستدعي `Branch::query()->select(['id', 'name', 'code'])->get()`.
   - نموذج `Branch` لا يطبّق `BranchScope`، وبالتالي تُرجع الدالة **جميع الفروع لجميع الشركات** دون تصفية بـ `business_id` أو `branch_id` للمستخدم الذي لا يملك `branches.view_all`.
2. **الصلاحيات:**
   - حالياً لا يوجد middleware صلاحيات على مجموعة `/email-reports` في `routes/web.php` ولا فحص `$user->can(...)` داخل دوال `EmailReportController`.
   - تم استخدام `reports.view` مؤقتاً في `menu.config.js` و`permissions()`؛ ويجب في مرحلة الـ Backend اعتماد صلاحيات مستقلة (`email_reports.view`, `email_reports.create`, `email_reports.edit`, `email_reports.delete`, `email_reports.send`) وإضافتها إلى `PhaseASeeder.php` و`permissionLabels.json`.

---

## 6. نتائج فحص SMTP والأمان

1. **خطأ حرج (`Class Not Found`):**
   - `EmailReportController.php` يستورد `App\Models\BusinessSetting`، لكن الملف `app/Models/BusinessSetting.php` غير موجود في المشروع، مما سيؤدي إلى خطأ `500` عند فتح `/email-reports` أو `/email-reports/create`! يجب التحقق من الآلية التي يستخدمها `SettingsController` لقراءة إعدادات `email`.
2. **سرية البيانات:**
   - الدالة تقرأ `mail_host` و`mail_from_address` فقط ولا تُرجع `mail_password_encrypted` إلى الواجهة، وهو سلوك آمن.
3. **المستلمون:**
   - التحقق الحالي يتم في الواجهة فقط (`EMAIL_REGEX`)؛ يجب إضافة `FormRequest` خادمي يتحقق من صحة البريد، الحد الأقصى للمستلمين، وسياسة السماح/المنع للنطاقات الخارجية عند الحاجة.

---

## 7. المشكلات المكتشفة مرتبة حسب الخطورة

1. **[حرج] استيراد نموذج غير موجود (`App\Models\BusinessSetting`)** في `EmailReportController.php` — يسبب تعطل صفحات `index` و`create` و`edit`.
2. **[عالي] غياب عزل الشركات والفروع في `accessibleBranches()`** — يعرض فروع شركات/فروع أخرى للمستخدم غير المخوّل.
3. **[عالي] غياب فحص الصلاحيات (`403`)** في `routes/web.php` و`EmailReportController.php`.
4. **[متوسط] استخدام صلاحية `reports.view` العامة** بدلاً من صلاحيات مخصصة للموديول.
5. **[منخفض] تكرار منطق نافذة التأكيد (`confirmModal`)** بين `Scheduled.jsx` و`Show.jsx`.

---

## 8. الملفات التي تحتاج تعديلاً لاحقاً

- `app/Http/Controllers/EmailReportController.php` (إصلاح قراءة إعدادات SMTP، تصفية الفروع حسب الشركة والصلاحية، إضافة فحص الصلاحيات، وربط `FormRequest` والخدمات).
- `routes/web.php` (إضافة middleware الصلاحيات على مسارات `email-reports`).
- `database/seeders/PhaseASeeder.php` و`resources/js/config/permissionLabels.json` (إضافة صلاحيات `email_reports.*`).
- `resources/js/config/menu.config.js` (تحديث الصلاحية إلى `email_reports.view`).

---

## 9. التوصية المعمارية للمرحلة التالية

1. إنشاء جداول `email_reports` و`email_report_logs` (مع `business_id` و`branch_id` وتطبيق `BranchScope`).
2. بناء `EmailReportService` و`EmailReportGeneratorService` لإعادة استخدام خدمات التقارير الحالية (`FinancialStatementService`, `FinancialReportService`) وتوليد ملفات PDF/Excel.
3. ربط Laravel Scheduler + Queue Jobs للإرسال الآلي وإعادة المحاولة مع تسجيل الأخطاء في `email_report_logs`.

---

## 10. قائمة اختبارات القبول المطلوبة قبل اعتبار الموديول جاهزاً

- [ ] منع الوصول غير المصرح به (`403`) لجميع المسارات الـ 12.
- [ ] التحقق من عزل الفروع والشركات في قائمة التقارير المجدولة والسجلات والتفاصيل.
- [ ] اختبار إنشاء/تعديل/تفعيل/إيقاف/حذف تقرير مجدول والتحقق من المدخلات (`422`).
- [ ] اختبار توليد ملفات PDF وExcel لجميع أنواع التقارير السبعة.
- [ ] اختبار الإرسال الفوري وإعادة المحاولة وتسجيل حالات `sent` و`failed` في `email_report_logs`.

---

## القرار النهائي

**توجد تعديلات يجب اعتمادها وإصلاحها أولاً قبل الانتقال إلى بناء Backend:**
يجب أولاً إصلاح استيراد `BusinessSetting` غير الموجود، وتطبيق عزل الفروع والشركات في `accessibleBranches()`، وإضافة فحص الصلاحيات في `EmailReportController` و`routes/web.php`. بعدها يكون الموديول جاهزاً تماماً للانتقال إلى مرحلة بناء الـ Backend.
