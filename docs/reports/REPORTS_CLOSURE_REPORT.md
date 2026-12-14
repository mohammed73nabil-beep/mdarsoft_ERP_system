# تقرير إغلاق فجوات موديول التقارير (`REPORTS_CLOSURE_REPORT.md`)

**التاريخ:** 2026-12-07

## 1. الفجوات التي أُغلقت
1. **ترقية تقارير المخزون القائمة (`/reports/stock` و `/reports/serial-tracking`):**
   - ترقية `StockReport.jsx` و`SerialTrackingReport.jsx` لاستخدام البنية المشتركة (`ReportsLayout`, `ReportFilters`, `ReportDataTable`) مع الفرز والبحث السريع واختيار الصفوف وإظهار/إخفاء الأعمدة وتصدير CSV والطباعة RTL، مع الإبقاء على `InventoryAnalyticsReportController` دون تكرار.
2. **استكمال قائمة الأسعار (`/reports/price-list`):**
   - ربط `OperationsReportService::getPriceListReport()` بجداول `selling_price_groups` و`product_price_group_prices` الفعلية لعرض أعمدة مجموعات البيع النشطة لكل منتج.
   - تحديث `ReportsController::updateProductPrice()` و`PriceListReport.jsx` لدعم تعديل سعر المجموعة مع فحص صلاحية `selling_price_groups.edit` / `branches.view_all` والتحقق من نشاط المجموعة، وتسجيل التعديل في `activity_logs`.
3. **تفعيل سجل النشاطات (`/reports/activity-log`) — ADR-63:**
   - إنشاء جدول `activity_logs` المطابق لمخطط `DB_SCHEMA.md` (§12)، ونموذج `ActivityLog` المحمي ضد التعديل والحذف، وخدمة `ActivityLogService` التي تنقح الحقول الحساسة (`password`, `token`, `secret`, `api_key`).
   - تقييد عرض السجلات لغير حاملي `branches.view_all` أو `reports.view_activity_log` على سجلات المستخدم نفسه.
4. **توثيق معالجة المرتجعات في التحليلات — ADR-64:**
   - توثيق عدم تطبيق توزيع تقديري لخصومات وشحن المرتجعات على التبويبات التحليلية الثمانية في الربح والخسارة قبل اعتماد قرار محاسبي صريح.

## 2. الفجوات التي بقيت (مؤجلة بقرار)
- **معالجة المرتجعات داخل تبويبات الربح والخسارة الثمانية وتبويبات الضرائب:** مؤجلة بقرار **ADR-64** لحين اعتماد آلية توزيع خصومات الفاتورة العامة ورسوم الشحن وتكلفة المرتجع.
- **مراجعة شاملة لأسعار المتغيرات (`variation_id != NULL`) في قائمة الأسعار:** القائمة الحالية تعرض السعر على مستوى المنتج الرئيسي (`variation_id IS NULL`).

## 3. الملفات والجداول التي تغيرت
- **قاعدة البيانات:** `database/migrations/2026_12_07_000002_create_activity_logs_table.php` (`activity_logs`).
- **النماذج والخدمات:** `app/Models/ActivityLog.php`, `app/Services/ActivityLogService.php`, `app/Services/Reports/OperationsReportService.php`, `app/Http/Controllers/ReportsController.php`.
- **الواجهات:** `resources/js/Pages/Reports/StockReport.jsx`, `SerialTrackingReport.jsx`, `PriceListReport.jsx`, `ActivityLogReport.jsx`.
- **الاختبارات:** `tests/Feature/ReportsModuleTest.php`.
- **التوثيق:** `docs/DECISIONS.md` (`ADR-63`, `ADR-64`), `docs/reports/REPORTS_FINAL_AUDIT.md`, `docs/reports/REPORTS_MODULE_IMPLEMENTATION.md`, `docs/PROGRESS.md`.

## 4. الاختبارات ونتائجها (بوابة الانحدار النهائية — Final Regression Gate)
- **اختبارات موديول التقارير (`php artisan test tests/Feature/ReportsModuleTest.php`):** **6 passed (95 assertions)** في `77.17s`.
- **اختبار حزمة النظام الكاملة (`php artisan test`):** **58 failed, 628 passed (4732 assertions)** في `1319.08s`.
  - جميع الإخفاقات الـ 58 تقع في اختبارات `PhaseD3` (`BankTransfers*`, `FinancialStatementsTest`, إلخ) بسبب تكرار إدخال صلاحيات `permissions_name_guard_name_unique` (`accounting.reports.view-web`, `expenses.edit-web`, `accounting.budgets.view-web`) ولا علاقة لها بتغييرات موديول التقارير.
- **بناء الواجهة (`npx vite build`):** نجاح تحويل **2771 modules** في `1m 5s`.
- **فحص هجرة `activity_logs` (`migrate:rollback` ثم `migrate`):** نجاح التراجع (`47.78ms`) وإعادة التشغيل (`153.95ms`) دون أخطاء، وتطابق جدولي `selling_price_groups` و`product_price_group_prices` مع `DB_SCHEMA.md`.

## 5. الحكم النهائي (Final Regression Verdict)
**CONDITIONAL** — موديول التقارير نفسه مكتمل ومختبر (`6/6` اختبارات ناجحة + بناء Vite ناجح + عزل فروع وصلاحيات + هجرة `activity_logs` سليمة)، لكن الاعتماد الكامل للنظام مشروط بـ:
1. معالجة تكرار الصلاحيات في اختبارات `PhaseD3` (خارج نطاق موديول التقارير) لتمرير كامل حزمة `php artisan test`.
2. اعتماد قرار محاسبي لتوزيع خصومات المرتجعات داخل التبويبات التحليلية الثمانية في الربح والخسارة (`ADR-64`).
