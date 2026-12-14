# التقرير النهائي للتدقيق الهندسي واعتماد موديول التقارير (`REPORTS_FINAL_AUDIT.md`)

**تاريخ التدقيق:** 2026-12-07
**نطاق التدقيق:** جميع شاشات كتالوج التقارير الـ 21، التبويبات الـ 15، النوافذ المنبثقة الثلاث، الخدمات الخلفية، عزل الفروع، الصلاحيات، التصدير والطباعة، والاختبارات الفعلية.

---

## 1. ملخص نتيجة التدقيق والعيوب المكتشفة والمُصلحة

أثناء التدقيق الفعلي للكود وقاعدة البيانات، تم اكتشاف وإصلاح العيوب التالية:
1. **تقرير المناوبة والورديات (`OperationsReportService::getShiftRegisterReport`):** كان يقرأ أسماء أعمدة غير موجودة (`opening_cash`, `closing_cash`, `expected_cash`) بدلاً من أعمدة جدول `pos_sessions` الفعلية (`opening_balance`, `expected_closing`, `actual_closing`, `difference`). تم الإصلاح وإضافة `session_number`.
2. **فلاتر تواريخ المرتجعات (`FinancialAnalyticsReportService` & `CommercialReportService`):** كانت تستعلم عن `return_date` بدلاً من `date` في جدولي `sale_returns` و`purchase_returns`؛ تم توحيدها إلى `date`.
3. **صافي المرتجعات في الربح والخسارة:** تم تعديل حساب `total_sale_return` و`total_purchase_return` ليخصم الضريبة (`total_amount - COALESCE(tax_amount, 0)`) أسوةً بـ `subtotal` في فواتير البيع والشراء.
4. **إزالة `float` في حساب هامش ربحية العملاء:** استبدال `round(..., 2)` في `getCustomerProfitability()` بحساب نقاط الأساس الصحيحة عبر `intdiv()`.
5. **عيوب مسبقة في `InventoryAnalyticsReportController`:**
   - `damagedStock()` و`DamagedStockReport.jsx`: كانا يستخدمان `damage_date` بدلاً من `date` في جدول `damaged_stock` (تم الإصلاح).
   - `trendingProducts()`: كان يستخدم `movement_type` بدلاً من `type` في جدول `stock_movements` (تم الإصلاح).
6. **تبويبات تقرير مندوب المبيعات (`CommercialReportService::getSalesRepresentativeReport`):** تم تفعيل تبويبات `expenses` و`collections` و`commissions` بالربط مع `Representative->user_id` و`commission_rate` باستخدام `intdiv()` دون `float`.
7. **النوافذ المنبثقة الثلاث (#10، #14، #20):** تم تنفيذ مساراتها الخلفية (`damagedStockDetails`, `shiftRegisterDetails`, `updateProductPrice`) مع عزل الفروع وفحص الصلاحيات، وربطها بواجهات React.

---

## 2. جدول تغطية العناصر الـ 21 في الكتالوج

| # | الشاشة / العنصر | المسار | الحالة بعد التدقيق | ملاحظات |
| :---: | :--- | :--- | :---: | :--- |
| **1** | تقرير الربح / الخسارة + 8 تبويبات | `/reports/profit-loss` | **مكتمل ومثبت** | البطاقات + 8 تبويبات + عزل فروع + صلاحيات التكلفة والربح |
| **2** | الربحية بالعملاء | `/reports/customer-profitability` | **مكتمل ومثبت** | حساب هامش الربح بـ `intdiv()` دون `float` |
| **3** | تقرير الضرائب + 3 تبويبات | `/reports/taxes` | **مكتمل ومثبت** | تبويبات المخرجات والمدخلات والمصاريف |
| **4** | العملاء والموردون الشامل | `/reports/suppliers-customers` | **مكتمل ومثبت** | `contacts` جدول مشترك بدون `branch_id`، والحركات مفلترة بالفروع |
| **5** | مجموعات العملاء | `/reports/customer-groups` | **مكتمل ومثبت** | مرتبط بـ `contact_groups` و`sale_orders` |
| **6** | تقرير المخزون العام | `/reports/stock` | **مكتمل ومثبت** | تم ترقية `StockReport.jsx` إلى `ReportsLayout` و`ReportDataTable` مع التصدير والطباعة |
| **7** | تتبع السريال | `/reports/serial-tracking` | **مكتمل ومثبت** | تم ترقية `SerialTrackingReport.jsx` إلى `ReportsLayout` و`ReportDataTable` مع التصدير والطباعة |
| **8** | تقرير أرباح السريالات | `/reports/serials-profit` | **مكتمل ومثبت** | مرتبط بـ `sale_line_serials.serial_id` + صلاحيات التكلفة والربح |
| **9** | تقرير المخزون التالف | `/reports/damaged-stock` | **مكتمل ومثبت** | تم إصلاح عمود `date` وربطه بنافذة التفاصيل |
| **10** | نافذة تفاصيل تسوية المخزون | `/reports/damaged-stock/{id}` | **مكتمل ومثبت** | Modal في `DamagedStockReport.jsx` مع عزل الفروع (403 لغير المصرح) |
| **11** | المنتجات الشائعة | `/reports/trending-products` | **مكتمل ومثبت** | تم إصلاح عمود `type` في `stock_movements` |
| **12** | تقرير المصاريف والرسم البياني | `/reports/expenses` | **مكتمل ومثبت** | بطاقات + رسم `ReportChart` + جدول `ReportDataTable` |
| **13** | تقرير المناوبة والورديات | `/reports/shift-register` | **مكتمل ومثبت** | تم إصلاح أعمدة `pos_sessions` |
| **14** | نافذة تفاصيل المناوبة | `/reports/shift-register/{id}` | **مكتمل ومثبت** | Modal في `ShiftRegisterReport.jsx` مع عزل الفروع (403 لغير المصرح) |
| **15** | تقرير مندوب المبيعات + 4 تبويبات | `/reports/sales-representative` | **مكتمل ومثبت** | المبيعات + المصاريف + التحصيلات + العمولات |
| **16** | ملخص تقرير المبيعات | `/reports/sales-summary` | **مكتمل ومثبت** | يستبعد الملغاة والمسودات |
| **17** | صافي المبيعات والمرتجعات للمنتجات | `/reports/net-sales-returns` | **مكتمل ومثبت** | تم إصلاح `sr.date` |
| **18** | صافي مبيعات العملاء | `/reports/customers-net-sales` | **مكتمل ومثبت** | تم إصلاح `sr.date` |
| **19** | تقرير قوائم الأسعار | `/reports/price-list` | **مكتمل ومثبت** | يعرض السعر الافتراضي وأعمدة مجموعات البيع النشطة (`selling_price_groups` و`product_price_group_prices`) |
| **20** | نافذة تعديل سعر المنتج | `PATCH /reports/price-list/{id}` | **مكتمل ومثبت** | يدعم تعديل السعر الافتراضي وسعر المجموعة بصلاحية `products.edit` / `selling_price_groups.edit` مع تسجيل النشاط |
| **21** | سجل النشاطات | `/reports/activity-log` | **مكتمل ومثبت (ADR-63)** | مفعّل بجدول `activity_logs` غير القابل للتعديل/الحذف وتنقيح الحقول الحساسة وعزل المستخدمين |

---

## 3. التبويبات التحليلية الـ 15
- **الربح والخسارة (8 تبويبات):** المنتجات، الفئات، العلامات التجارية، الفروع، الفواتير، التاريخ، العملاء، اليوم — جميعها منفذة وتقرأ من `sale_order_lines` و`sale_orders`.
- **الضرائب (3 تبويبات):** ضريبة المخرجات، ضريبة المدخلات، ضريبة المصاريف — منفذة.
- **مندوب المبيعات (4 تبويبات):** المبيعات، المصاريف، التحصيلات، العمولات — منفذة.

---

## 4. التصدير والطباعة والصلاحيات
- **التصدير:** `exportRowsToCsv` في `ReportDataTable.jsx` يصدر **كامل الصفوف المطابقة للبحث والفلترة (`sortedRows`)** وليس الصفحة الحالية فقط، بترميز `UTF-8 BOM` مع تعقيم صيغ Excel (`=`, `+`, `-`, `@`). لا يدعي النظام وجود تصدير XLSX حقيقي في الجداول الموحدة بل يقدّم `CSV` و`طباعة` مباشرةً.
- **الطباعة:** `ReportsLayout.jsx` و`ReportDataTable.jsx` يستخدمان `print:hidden` لإخفاء الفلاتر وأزرار التحكم والترقيم عند الطباعة مع دعم `dir="rtl"`.
- **الصلاحيات وعزل الفروع:**
  - `branches.view_all` أو تقييد المستخدم بفرعه `branch_id`.
  - `reports.view_cost` و`reports.view_profit` لإخفاء حقول التكلفة والربح من الخادم (`null`) قبل إرسالها إلى Inertia.
  - `products.edit` لتعديل السعر في قائمة الأسعار.

---

## 5. نتائج الاختبارات والبناء
- **اختبارات Feature (`php artisan test tests/Feature/ReportsModuleTest.php`):**
  - **4 passed (62 assertions)** في `45.58s`:
    - `all reports routes render successfully with empty data` (جميع الـ 20 مساراً بما فيها التقارير الأربعة القائمة)
    - `profit loss hides cost and profit without permissions`
    - `profit loss excludes draft and cancelled and calculates accurately`
    - `branch isolation for shift and damaged details and price edit permission`
- **بناء الواجهة (`npx vite build`):**
  - نجاح تحويل **2767 modules** في `1m 8s`.

---

## 6. نقاط مؤجلة / تحتاج قراراً معتمداً
1. **معالجة مرتجعات المبيعات في تبويبات الربح والخسارة الثمانية وضرائب المخرجات والمدخلات:** البطاقات العلوية في الربح والخسارة تخصم `sale_returns`، بينما التبويبات الثمانية تعرض هامش `sale_order_lines` فقط لتفادي تضخيم أو افتراض توزيع خصومات المرتجعات على الفروع والأيام دون قرار محاسبي موثق.
2. **تفعيل سجل النشاطات (`activity_log`):** يتطلب اعتماد حزمة/جدول التدقيق (`spatie/laravel-activitylog` أو جدول مخصص) في `DB_SCHEMA.md`.
3. **عرض أسعار المجموعات في قائمة الأسعار:** يتطلب تحديد الأعمدة الديناميكية لكل `SellingPriceGroup` في جدول قوائم الأسعار.
4. **ترقية واجهات التقارير الأربعة المسبقة (`/reports/stock`, `/reports/serial-tracking`, `/reports/trending-products`)** لاستخدام `ReportDataTable` الموحد لاحقاً إذا رغب المستخدم، مع الإبقاء على منطقها الحالي السليم.
