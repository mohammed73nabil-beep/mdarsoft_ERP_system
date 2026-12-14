# تحليل الفجوات لموديول التقارير (`REPORTS_MODULE_GAP.md`)

## 1. الحالة الراهنة للموديول
- **البنية المشتركة:** يوجد `DataTableToolbar.jsx` في `resources/js/Components/`، لكن لا توجد بنية موحدة كاملة للتقارير (`ReportsLayout`, `ReportHeader`, `ReportFilters`, `ReportMetricCards`, `ReportDataTable`, `ReportTabs`, `ReportChart`, `ReportExportMenu`, `ReportPrintView`, `ReportPagination`).
- **التقارير المنفذة جزئياً:** `InventoryAnalyticsReportController` يخدم 4 مسارات (`/reports/stock`, `/reports/serial-tracking`, `/reports/damaged-stock`, `/reports/trending-products`) بواجهات React أساسية دون تصدير موحد أو صلاحيات دقيقة لعرض التكلفة/الربح.
- **التقارير غير المنفذة (Placeholders):** 13 مساراً في `routes/web.php` (الأسطر 498-516) تشير إلى `$renderModule(...)` فقط دون Controllers أو Services أو واجهات React حقيقية.
- **التقارير المحاسبية القائمة:** `/accounting/reports/*` (`FinancialReportController` + `FinancialReportService`) منفذة ومختبرة وتعتمد على `journal_lines` — يجب عدم تكرارها.

## 2. تصنيف العناصر حسب الموثوقية
1. **مثبت في الصورة أو الكود:** جميع المسارات في `routes/web.php`، وخدمات `FinancialReportService`, `StockService`, `ExpenseService`, `SaleService`, `PurchaseService`، وجداول قاعدة البيانات في `DB_SCHEMA.md`.
2. **منصوص عليه في المواصفة:** تفاصيل الأعمدة والفلاتر والبطاقات والتبويبات الـ 21 شاشة في `erp-functional-spec (2).md`.
3. **استنتاج يحتاج تحققاً:**
   - وجود جدول `pos_shifts` أو `cash_registers` لتقرير المناوبة (#13 و #14).
   - وجود جدول `activity_log` لسجل النشاطات (#21).
   - توحيد `/reports/delegates` و `/reports/sales-representative`.
4. **غير محسوم ويجب عدم اختراع سلوكه:**
   - نقاط مكافأة العميل (`مكافآت`): مؤجلة بقرار **ADR-41**، فتُعرض بقيمة `0.00` في تقرير الربح والخسارة.
   - العملة: المشروع يعتمد `SAR` وليس `EGP` (ADR-13).

## 3. خطة التنفيذ المرحلية المعتمدة
- **المجموعة 1:** البنية المشتركة للتقارير + تقرير الربح والخسارة (#1) + الربحية بالعملاء (#2).
- **المجموعة 2:** تقرير الضرائب (#3) + العملاء والموردين (#4) + مجموعات العملاء (#5).
- **المجموعة 3:** استكمال تقارير المخزون (#6, #7, #9, #10) + تقرير أرباح السريالات (#8).
- **المجموعة 4:** المنتجات الشائعة (#11) + تقرير المصاريف (#12) + تقرير المناوبة (#13, #14).
- **المجموعة 5:** تقرير مندوب المبيعات (#15) + تقارير المبيعات (#16, #17, #18).
- **المجموعة 6:** الوظائف المجاورة: قوائم الأسعار (#19, #20) + سجل النشاطات (#21).
