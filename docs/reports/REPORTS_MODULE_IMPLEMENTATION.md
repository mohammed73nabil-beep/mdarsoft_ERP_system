# توثيق تنفيذ موديول التقارير (`REPORTS_MODULE_IMPLEMENTATION.md`)

## 1. البنية المشتركة للتقارير (`resources/js/Components/Reports/`)
- `ReportsLayout.jsx`: التغليف الموحد للتقارير مع عنوان الشاشة وزر الطباعة.
- `ReportFilters.jsx`: فلاتر التاريخ (`date_from`, `date_to`) والفرع (`branch_id`) مع أزرار التطبيق وإعادة الضبط.
- `ReportMetricCards.jsx`: بطاقات المؤشرات الرئيسية بتصميم Navy `#0B1F3A` وOrange `#FF6A00`.
- `ReportTabs.jsx`: التبويبات التحليلية الأفقية.
- `ReportDataTable.jsx`: جدول RTL متكامل يدعم الفرز، البحث السريع، اختيار 10/25/50/100 صف، إظهار وإخفاء الأعمدة، ترقيم الصفحات، صف الإجمالي، التصدير الآمن إلى CSV (`UTF-8 BOM` مع تعقيم صيغ Excel) لجميع الصفوف المطابقة، وتمييز القيم الموجبة والسالبة.
- `ReportChart.jsx`: رسم بياني شريطي لعرض توزيع المصاريف.
- `formatters.js`: دوال تنسيق العملة (`SAR`) والأرقام وتصدير CSV.

## 2. الخدمات والمتحكمات (`app/Services/Reports/` & `app/Http/Controllers/`)
- `FinancialAnalyticsReportService.php`: تقرير الربح والخسارة (مع التبويبات الثمانية)، الربحية بالعملاء (حساب الهامش بـ `intdiv()` دون `float`)، وتقرير الضرائب (المدخلات، المخرجات، المصاريف) باستخدام وحدات القياس الصحيحة (`decimalToScaledUnits` / `scaledUnitsToDecimal`).
- `CommercialReportService.php`: العملاء والموردون، مجموعات العملاء، مندوب المبيعات (4 تبويبات: المبيعات، المصاريف، التحصيلات، العمولات)، ملخص المبيعات، صافي المبيعات والمرتجعات للمنتجات، وصافي مبيعات العملاء.
- `OperationsReportService.php`: أرباح السريالات، تقرير المصاريف، تقرير المناوبة والورديات وتفاصيلها، تفاصيل المخزون التالف، قوائم الأسعار وتحديث السعر، وسجل النشاطات.
- `ReportsController.php`: تطبيق عزل الفروع (`branches.view_all` أو `branch_id`) وفحص صلاحيات التكلفة والربح (`reports.view_cost`, `reports.view_profit`) وتعديل الأسعار (`products.edit`).
- `InventoryAnalyticsReportController.php`: الإبقاء على التقارير الأربعة القائمة (`/reports/stock`, `/reports/serial-tracking`, `/reports/damaged-stock`, `/reports/trending-products`) مع إصلاح عمودي `date` و`type`.

## 3. المسارات والواجهات
تم ربط جميع مسارات `/reports/*` في `routes/web.php` بواجهات React في `resources/js/Pages/Reports/`، بما في ذلك النوافذ المنبثقة الثلاث (تفاصيل المخزون التالف، تفاصيل المناوبة، تعديل سعر المنتج). راجع نتائج التدقيق الكاملة في [REPORTS_FINAL_AUDIT.md](file:///d:/laravel%20projects/ERP_Accounting/docs/reports/REPORTS_FINAL_AUDIT.md).
