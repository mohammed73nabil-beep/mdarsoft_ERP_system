# السجل الشامل لحصر تقارير نظام Ultra Soft ERP V6.2 (`COMPLETE_REPORTS_CATALOG.md`)

> تم إعداد هذا السجل بناءً على الفحص الشامل لوثيقة المواصفات `docs/screens/erp-functional-spec (2).md`، والصور المرجعية الـ 36 في `docs/reference/REPORTS/`، ومسارات النظام الحالية في `routes/web.php`.

## ملخص الحصر الشامل (شرط اعتماد الحصر)

| البند | العدد |
| :--- | :---: |
| إجمالي التقارير المستقلة المكتشفة | **16** |
| إجمالي التبويبات التحليلية الداخلية | **15** (8 في الربح والخسارة + 3 في الضرائب + 4 في مندوب المبيعات) |
| إجمالي نوافذ التفاصيل المنبثقة (Modals) | **3** (تفاصيل تسوية المخزون، تفاصيل المناوبة، تعديل سعر المنتج) |
| إجمالي الوظائف المجاورة (تتبع موديولات أخرى أو قيد التقييم) | **2** (تقرير قوائم الأسعار، سجل النشاطات) |
| العناصر التي لم يمكن تحديدها بدقة في الصور | **3** (أعمدة التمرير الأفقي في المخزون والعملاء والمناوبة، نصوص `:home.total_purchase`، رقم `0` في أرباح السريالات) |
| العناصر الموجودة بالفعل في مشروعنا | **4** (`/reports/stock`, `/reports/serial-tracking`, `/reports/damaged-stock`, `/reports/trending-products`) + تقارير المحاسبة في `/accounting/reports/*` |
| العناصر الناقصة المطلوب تنفيذها | **12** تقرير مستقل + **3** نوافذ تفاصيل + **2** وظيفة مجاورة + استكمال البنية المشتركة |

---

## جدول الحصر التفصيلي لجميع الشاشات (21 شاشة مرجعية)

| # | اسم التقرير (عربي / إنجليزي) | المجموعة | المسار الحالي / المقترح | التبويبات الداخلية | النوافذ المنبثقة | مصدر البيانات الفعلي | الحالة في مشروعنا | التصنيف (مستقل / تابع) |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1** | تقرير الربح / الخسارة (`Profit & Loss Report`) | المالية والربحية | `/reports/profit-loss` | 8 تبويبات: المنتجات، الفئات، العلامات التجارية، الفروع، الفواتير، التاريخ، العملاء، اليوم | — | `journal_lines`, `sale_orders`, `sale_returns`, `purchase_orders`, `expenses`, `damaged_stocks` | Placeholder | تقرير مستقل |
| **2** | الربحية بالعملاء (`Customer Profitability`) | المالية والربحية | `/reports/customer-profitability` | — | — | `contacts` (customers), `sale_orders`, `sale_order_lines`, `sale_returns` | Placeholder | تقرير مستقل |
| **3** | تقرير الضرائب (`Tax Summary & Detail`) | الضرائب والقوانين | `/reports/taxes` | 3 تبويبات: ضريبة المدخلات، ضريبة المخرجات، ضريبة المصاريف | — | `purchase_orders`, `sale_orders`, `sale_returns`, `expenses` | Placeholder | تقرير مستقل |
| **4** | تقرير العملاء والموردين الشامل (`Suppliers & Customers`) | العملاء والموردين | `/reports/suppliers-customers` | — | — | `contacts`, `purchase_orders`, `sale_orders`, `vouchers` | Placeholder | تقرير مستقل |
| **5** | تقرير مجموعات العملاء (`Customer Groups`) | العملاء والموردين | `/reports/customer-groups` | — | — | `customer_groups`, `contacts`, `sale_orders` | Placeholder | تقرير مستقل |
| **6** | تقرير المخزون العام (`Consolidated Inventory`) | المخزون | `/reports/stock` | — | — | `stock_balances`, `products`, `warehouses` | **منفذ جزئياً** (`InventoryAnalyticsReportController::stock`) | تقرير مستقل |
| **7** | تتبع السريال (`Serial Tracking`) | المخزون | `/reports/serial-tracking` | — | — | `product_serials`, `serial_events`, `warehouses` | **منفذ جزئياً** (`InventoryAnalyticsReportController::serialTracking`) | تقرير مستقل |
| **8** | تقرير أرباح السريالات (`Serials Profit`) | المخزون | `/reports/serials-profit` | — | — | `product_serials`, `sale_line_serials`, `sale_order_lines`, `sale_orders` | Placeholder | تقرير مستقل |
| **9** | تقرير المخزون التالف (`Damaged Stock`) | المخزون | `/reports/damaged-stock` | — | تفاصيل تسوية المخزون (#10) | `damaged_stocks`, `damaged_stock_lines` | **منفذ جزئياً** (`InventoryAnalyticsReportController::damagedStock`) | تقرير مستقل |
| **10** | نافذة تفاصيل تسوية المخزون (`Inventory Adjustment Detail Modal`) | المخزون | Modal داخل `/reports/damaged-stock` و `/inventory/adjustments` | — | — | `stock_adjustments`, `stock_adjustment_lines` | ناقص | نافذة تفاصيل |
| **11** | المنتجات الشائعة (`Trending / Popular Products`) | التحليلات والمصاريف | `/reports/trending-products` | — | — | `sale_order_lines`, `products` | **منفذ جزئياً** (`InventoryAnalyticsReportController::trendingProducts`) | تقرير مستقل |
| **12** | تقرير المصاريف (`Expenses Report & Chart`) | التحليلات والمصاريف | `/reports/expenses` | — | — | `expenses`, `expense_categories` | Placeholder | تقرير مستقل |
| **13** | تقرير المناوبة والورديات (`Shift Register Report`) | الصناديق والمناوبات | `/reports/shift-register` | — | تفاصيل المناوبة (#14) | `pos_shifts` / `cash_registers` (يُتحقق من وجود الجدول) | ناقص | تقرير مستقل |
| **14** | نافذة تفاصيل المناوبة (`Shift Register Details Modal`) | الصناديق والمناوبات | Modal داخل `/reports/shift-register` | — | — | `pos_shifts`, `sale_orders`, `payments` | ناقص | نافذة تفاصيل |
| **15** | تقرير مندوب المبيعات الشامل (`Sales Representative Report`) | المندوبون والعمولات | `/reports/sales-representative` (و `/reports/delegates`) | 4 تبويبات: المبيعات، المصاريف، التحصيلات، العمولات | — | `users` (sales_rep), `sale_orders`, `expenses`, `vouchers` | Placeholder | تقرير مستقل |
| **16** | ملخص تقرير المبيعات (`Sales Report Summary`) | المبيعات | `/reports/sales-summary` | — | — | `sale_orders`, `sale_returns`, `payments` | Placeholder | تقرير مستقل |
| **17** | صافي المبيعات والمرتجعات حسب المنتج (`Net Sales & Returns by Product`) | المبيعات | `/reports/net-sales-returns` | — | — | `sale_order_lines`, `sale_return_lines`, `products` | Placeholder | تقرير مستقل |
| **18** | صافي مبيعات العملاء (`Net Sales by Customer`) | المبيعات | `/reports/customers-net-sales` | — | — | `contacts`, `sale_orders`, `sale_returns` | Placeholder | تقرير مستقل |
| **19** | تقرير قوائم الأسعار (`Price Lists Report`) | الوظائف المجاورة | `/reports/price-list` | — | تعديل سعر المنتج (#20) | `products`, `selling_price_groups`, `variation_group_prices` | Placeholder | وظيفة مجاورة |
| **20** | نافذة تعديل سعر المنتج (`Product Price Edit Modal`) | الوظائف المجاورة | Modal داخل `/reports/price-list` | — | — | `products`, `variation_group_prices` | ناقص | نافذة تفاصيل |
| **21** | سجل النشاطات (`Activity Log`) | الوظائف المجاورة | `/reports/activity-log` | — | — | `activity_log` (Spatie أو جدول مخصص) | Placeholder | وظيفة مجاورة |
