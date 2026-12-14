# سجل التقدم والحالة (Project Progress & Status)

- **2026-12-09 (المرحلة الأولى من Email Reports Backend — `CRUD & Isolation`):**
  - إنشاء Migration `2026_12_09_000001_create_email_reports_tables.php` (`email_reports` و`email_report_logs`)، ونموذجي `EmailReport` و`EmailReportLog`، وطلبَي التحقق `StoreEmailReportRequest` و`UpdateEmailReportRequest`.
  - ربط `EmailReportController` بقاعدة البيانات (CRUD، لوحة المتابعة، قائمة المجدولة، التفاصيل، وسجل الإرسال) مع عزل `business_id` و`branch_id` وفحص الصلاحيات الخمس، وإبقاء الإرسال الفوري وإعادة المحاولة للمرحلة الثانية.
  - التحقق: نجاح `npm run build`؛ بينما تعذّر تشغيل `EmailReportsPhase1Test` بسبب امتلاء مساحة القرص في MySQL (`Errcode: 28 "No space left on device"`).

- **2026-12-08 (واجهات موديول التقارير البريدية الآلية وإصلاحات التدقيق الهندسي — `Email Reports UI`):**
  - بناء الشاشات الخمس للموديول (`/email-reports`, `/email-reports/scheduled`, `/email-reports/create`, `/email-reports/{id}/edit`, `/email-reports/{id}`, `/email-reports/logs`) عبر `EmailReportController` و12 مساراً في `routes/web.php` ومدخل **التقارير البريدية** في `menu.config.js` مع إعادة استخدام `AppLayout` و`PageHeader` و`ModalShell` و`Pagination`.
  - إزالة الاعتماد على `BusinessSetting` غير الموجود واستبداله بـ `SettingsService::getGroup($businessId, 'email')` لقراءة حالة SMTP بأمان دون كشف كلمة المرور.
  - تطبيق عزل الشركات والفروع في `EmailReportController::accessibleBranches()` عبر `business_id` (من فرع المستخدم) وصلاحية `branches.view_all` و`branch_id`.
  - إضافة الصلاحيات الخمس (`email_reports.view/create/edit/delete/send`) إلى `PhaseASeeder.php` و`permissionLabels.json` و`menu.config.js` وفرضها على المسارات الـ 12 (رد `403` لغير المصرح لهم).
  - التحقق: نجاح `EmailReportsUiAuditFixesTest` (**4/4 اختبارات — 59 تأكيداً** في `48.34s`) ونجاح `npm run build`.

- **2026-12-07 (تطوير تجربة المستخدم والواجهات لمركز إدارة الإشعارات — `Notifications UI/UX Refinement`):**
  - اعتماد الهيكل المتكامل من 5 أقسام مترابطة عبر [NotificationsTabs.jsx](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Components/Notifications/NotificationsTabs.jsx): **نظرة عامة** (`/notifications/overview` عبر `Notifications/Overview.jsx`)، **نماذج الإشعارات** (`/notifications/templates`)، **مركز الإشعارات** (`/notifications?tab=unread`)، **سجل الإشعارات** (`/notifications`)، و**إعدادات الإشعارات** (`/notifications/settings` عبر `Notifications/Settings.jsx`).
  - ترقية محرر القوالب إلى شاشة مستقلة احترافية [Form.jsx](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Notifications/Templates/Form.jsx) (`/notifications/templates/create` و`/{template}/edit`) مع قسم معلومات مستقل، محرر واسع، إدراج متغيرات عند موضع المؤشر، عداد أحرف SMS، ومعاينة حية جانبية للمستلم، مع إضافة **Side Drawer** للمعاينة الكاملة وتبويبات التصفية السريعة وتاريخ التحديث في [Templates/Index.jsx](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Notifications/Templates/Index.jsx).
  - دعم الوضع الفاتح والداكن (`dark:`) وتوحيد ارتفاع الحقول والأزرار (`h-10`) وفق `ADR-45` في جميع صفحات ومكونات الموديول.
  - التحقق: نجاح حزمة اختبارات الموديول (**13/13 اختباراً — 77 تأكيداً** في `138.79s`) ونجاح `npx vite build` (**2775 modules** في `1m 11s`).

- **2026-12-07 (تنفيذ موديول نماذج الإشعارات ومركز الإشعارات والتنبيه الصوتي — `Notifications Module` | ADR-62):**
  - اعتماد **ADR-62** وتحديث [DB_SCHEMA.md](file:///d:/laravel%20projects/ERP_Accounting/docs/DB_SCHEMA.md) (§12) وإنشاء وتشغيل هجرة `2026_12_07_000003_create_notifications_module_tables.php` (`notification_templates`, `notifications` مع `dedup_key`، و`notification_preferences`)، وإضافة صلاحيات `notification_templates.create/edit/delete` و`notifications.view` في الهجرة و`PhaseASeeder.php` و`permissionLabels.json`.
  - **المرحلة 1 (القوالب والمحرر):** بناء `NotificationEventRegistry.php`، `NotificationTemplate.php`، `StoreNotificationTemplateRequest.php`، `UpdateNotificationTemplateRequest.php`، `NotificationTemplateController.php`، وواجهة `Notifications/Templates/Index.jsx` (CRUD، نسخ، تفعيل/تعطيل، حماية حذف النشط، إدراج المتغيرات المتاحة، معاينة فورية ببيانات افتراضية، والتحقق من المتغيرات غير المدعومة).
  - **المرحلة 2 و3 (مركز الإشعارات والصوت الهادئ):** بناء `NotificationPreference.php`، `ErpDatabaseChannel.php`، `ErpSystemNotification.php`، `NotificationCenterController.php`، وتحديث `HandleInertiaRequests.php` و`AppLayout.jsx`، وبناء `NotificationBell.jsx` و`Notifications/Index.jsx` و`notificationSound.js` (Web Audio API محلي بمستوى افتراضي 25%، كتم سريع، اختبار صوت، منع التكرار وتجميع التنبيهات المتقاربة).
  - **المرحلة 4 (الربط الفعلي بالأحداث):** بناء `ErpDomainEvent.php`، `NotificationDispatchService.php`، و`DispatchErpNotificationListener.php` (`ShouldHandleEventsAfterCommit`) وربط `DB::afterCommit()` في `SaleService`، `PurchaseService`، `StockService`، `VoucherService`، `BankTransferService`، `CheckService`، `Contact`، و`YearEndClosingService` مع عزل الفروع والصلاحيات ومنع التكرار.
  - التحقق: نجاح جميع اختبارات الموديول (`NotificationEventRegistryTest`, `NotificationTemplatesTest`, `NotificationCenterTest`, `NotificationEventsIntegrationTest` — **13/13 اختباراً — 72 تأكيداً** في `48.73s`) ونجاح `npx vite build` (`2771 modules` في `40.19s`).

- **2026-12-07 (إغلاق فجوات موديول التقارير — `Reports Module Closure` | ADR-63, ADR-64):**
  - ترقية واجهتي `/reports/stock` و`/reports/serial-tracking` لاستخدام البنية المشتركة (`ReportsLayout`, `ReportFilters`, `ReportDataTable`).
  - استكمال `/reports/price-list` لعرض وتعديل أسعار مجموعات البيع (`selling_price_groups`, `product_price_group_prices`) مع صلاحية `selling_price_groups.edit`.
  - اعتماد **ADR-63** وتنفيذ جدول `activity_logs` (وفق `DB_SCHEMA.md` §12) ونموذج `ActivityLog` المحمي ضد التعديل/الحذف و`ActivityLogService` (تنقيح الأسرار) وربط `/reports/activity-log` مع عزل المستخدمين.
  - اعتماد **ADR-64** لتوثيق إبقاء المرتجعات على مستوى البطاقات الإجمالية دون توزيع تقديري داخل التبويبات التحليلية الثمانية.
  - التحقق: نجاح `ReportsModuleTest` (**6/6 اختبارات — 95 تأكيداً** في `77.17s`) ونجاح `npx vite build` (`2767 modules` في `1m 8s`).
  - التوثيق: [REPORTS_CLOSURE_REPORT.md](file:///d:/laravel%20projects/ERP_Accounting/docs/reports/REPORTS_CLOSURE_REPORT.md).

- **2026-12-07 (التدقيق الهندسي النهائي واعتماد موديول التقارير — `Reports Module Audit`):**
  - إجراء تدقيق شامل على جميع شاشات الكتالوج (21 شاشة)، التبويبات الـ 15، والنوافذ الثلاث، وتوثيق النتائج في [REPORTS_FINAL_AUDIT.md](file:///d:/laravel%20projects/ERP_Accounting/docs/reports/REPORTS_FINAL_AUDIT.md).
  - إصلاح أعمدة `pos_sessions` في تقرير المناوبة، وإصلاح عمود `date` في مرتجعات المبيعات والمشتريات والمخزون التالف، وعمود `type` في `InventoryAnalyticsReportController::trendingProducts()`، وإزالة `float` من حساب هامش ربحية العملاء، وتفعيل تبويبات مندوب المبيعات الأربعة، وإضافة النوافذ المنبثقة الثلاث (`damagedStockDetails`, `shiftRegisterDetails`, `updateProductPrice`) مع عزل الفروع وفحص الصلاحيات.
  - التحقق: نجاح `ReportsModuleTest` (**4/4 اختبارات — 62 تأكيداً** في `45.58s`) ونجاح `npx vite build` (`2767 modules` في `1m 8s`).

- **2026-12-07 (تنفيذ موديول الزكاة والتكامل مع ZATCA — `Zakat Module` | ADR-61):**
  - اعتماد **ADR-61** وإنشاء وتشغيل هجرة `2026_12_07_000001_create_zatca_tables.php` (توسيع `sale_orders` و`sale_returns` بحقول ZATCA، وإنشاء `zatca_settings` و`zatca_branch_configs` و`zatca_sync_logs`، وصلاحيات `zakat.sync`/`zakat.onboarding`/`zakat.settings` في الهجرة و`PhaseASeeder.php` و`permissionLabels.json`).
  - بناء النماذج `ZatcaSetting.php` و`ZatcaBranchConfig.php` و`ZatcaSyncLog.php`، وتحديث `SaleOrder.php` و`SaleReturn.php` و`SaleReturnController.php` لمنع تعديل أو حذف أي مستند متزامن بنجاح (`accepted`).
  - بناء `ZatcaService.php` وربط `config/services.php` (فصل بيئات `developer`/`simulation`/`core`، توليد `ZatcaTlv` و`SHA-256`، منع التكرار، وتسجيل حالات الفشل والأخطاء بصدق عند غياب رابط البوابة الخارجي أو فشل الاتصال).
  - بناء `ZakatController.php` وطلبات التحقق الأربع ومسارات `/tax-zakat*`، وبناء واجهات React (`Zakat/Index`, `SalesTab`, `ReturnsTab`, `OnboardingTab`) بالبطاقات الخمس للـ KPI، وجدول المبيعات ذي الـ 19 عموداً، وجدول المرتجعات ذي الـ 10 أعمدة، وبطاقات التسجيل المبدئي الأربع والحقول الـ 21.
  - التحقق: نجاح `ZakatModuleTest` (**5/5 اختبارات — 39 تأكيداً**) ونجاح `npx vite build` (`2745 modules` في `40.30s`).

- **2026-12-07 (التدقيق النهائي واعتماد SCR-09 — الميزانية التقديرية `Budgeting` | ADR-60):**
  - إصلاح تصعيد الصلاحيات في `BudgetController` (فصل `accounting.view` عن إجراءات الإنشاء/التعديل/الاعتماد/الحذف وقصرها على `accounting.budgets.*`)، وإغلاق ثغرة نقل الفرع في `PUT /accounting/budgets/{budget}`، وحماية `BudgetLine` في `booted()` من الإضافة/التعديل/الحذف بعد اعتماد الميزانية.
  - إزالة `float` من حساب النسبة المئوية للانحراف في `BudgetService::compare()` باعتماد نقاط الأساس الصحيحة (`intdiv`) وإرجاع `null` عند الميزانية التقديرية الصفرية مع فعلي غير صفري، ومنع تكرار اسم الميزانية لنفس الفرع والسنة المالية، وتصحيح رسالة `ClosedFiscalYearException`، واستكمال `PhaseASeeder.php` و`permissionLabels.json` و`DB_SCHEMA.md`.
  - التحقق الشامل: نجاح `BudgetingTest` (**3/3 — 100 تأكيد**) وكامل حزمة اختبارات المحاسبة (**123/123 اختباراً — 1208 تأكيدات** في `156.42s`) ونجاح `npx vite build` (`2740 modules` في `49.14s`).

- **2026-12-07 (تنفيذ موديول المصاريف الكامل — `Expenses Module` | ADR-60):**
  - اعتماد **ADR-60** وإنشاء وتشغيل هجرة `2026_12_06_000007_create_expenses_tables.php` (`expense_categories` و`expenses` وفق `DB_SCHEMA.md` §9 + صلاحيات `expenses.edit/delete/print` و`expenses.categories.create/edit/delete` في الهجرة و`PhaseASeeder.php` و`permissionLabels.json`).
  - بناء `ExpenseCategory.php` و`Expense.php` (`BelongsToBranch`, `ValidatesFiscalYear`, `SoftDeletes`, `getMorphClass() => 'Expense'`, وحماية السجلات المرحّلة في `booted()`)، وتحديث الحماية المرجعية في `Account.php` و`Treasury.php` و`BankAccount.php`.
  - إضافة `expense => EXP` في `DocumentSequenceService`، وبناء `AccountingService::postExpense()` (توليد قيد متوازن بدقة 4 خانات عشرية دون `float` ومنع التكرار بـ `findOrCreateAndPost()`) و`ExpenseService.php` (إنشاء/تعديل غير المرحّل/ترحيل/حذف بعكس القيد عبر `JournalService::reverse()`، وفحص الرصيد مع `lockForUpdate()`, وفحص السنة المالية المفتوحة).
  - بناء `StoreExpenseRequest`, `UpdateExpenseRequest`, `StoreExpenseCategoryRequest`, `UpdateExpenseCategoryRequest`, `ExpenseController`, `ExpenseCategoryController`, وربط المسارات في `routes/web.php`، وبناء واجهات React (`Expenses/Index`, `Expenses/Form`, `Expenses/Show`, `Expenses/Print`, `Expenses/Categories/Index`) بالجدول ذي الـ 15 عموداً والتصدير الآمن CSV/Excel والطباعة وإظهار وإخفاء الأعمدة؛ مع توثيق تعارضات المرجع غير المعتمدة في المخطط ضمن ADR-60.
  - التحقق: نجاح `ExpensesModuleTest` (**6/6 اختبارات — 42 تأكيداً**) ونجاح `npx vite build` (`2737 modules` في `16.92s`).

- **2026-12-06 (التدقيق المحاسبي النهائي لـ SCR-10 — اعتماد المرحلة الثالثة):**
  - إصلاح `JournalService::reverse()` بتمرير `Auth::id() ?? $entry->created_by`، ومنع ربط الحسابات التجميعية في `FinancialReportController::saveBuilder()`، وتوسيع `AccountingPhase3ReportsTest` (**3/3**)، وإزالة تكرار `postExpense()` في `AccountingService.php`.
  - التحقق الشامل (تشغيل واحد بعد آخر تعديل): نجاح **120/120 اختباراً (1108 تأكيدات)** في `286.15s` دون أي فشل (`ChartOfAccountsScreenTest`, `ChartOfAccountsStabilizationTest`, `PhaseD1`, `PhaseD2`, وجميع ملفات `PhaseD3` المحاسبية).

- **2026-12-06 (تدقيق واجهات المحاسبة SCR-01, SCR-10, SCR-11):**
  - إنشاء تقرير الفجوات `docs/accounting/ACCOUNTING_UI_GAP.md`، وإضافة رسم دائري SVG مرتبط بالبيانات الحقيقية (`categoryBreakdown`) في `Accounting/Overview.jsx` (SCR-01)، مع توثيق العناصر المؤجلة (التصنيف الثلاثي للتدفقات النقدية، توجيه المخازن المستقل، وتعدد العملات).

- **2026-12-06 (المرحلة الثالثة من موديول المحاسبة — التقارير والقوائم المالية SCR-10 | ADR-59):**
  - اعتماد **ADR-59** وإنشاء وتشغيل هجرة `2026_12_06_000006_create_financial_statement_items_table.php` (`financial_statement_items` + صلاحيات `accounting.reports.view` و`accounting.reports.builder`).
  - بناء `FinancialReportService.php` بدقة أربع خانات عشرية (`decimalToScaledUnits`) للقيود المرحّلة فقط (`posted`/`reversed`)، وبناء `FinancialReportController.php` وواجهات React (`Accounting/Reports/Index`, `Ledger`, `TrialBalance`, `IncomeStatement`, `BalanceSheet`, `CashFlow`, `Builder`) وربطها في `routes/web.php` و`AccountingTabs.jsx`.
  - التحقق: نجاح `AccountingPhase3ReportsTest` (**2/2**) و`npx vite build`.

- **2026-12-06 (المرحلة الثانية من موديول المحاسبة — SCR-07, SCR-08, SCR-11 | ADR-58):**
  - اعتماد **ADR-58** وإنشاء وتشغيل هجرة `2026_12_06_000005_create_accounting_settings_table.php` (جدول `accounting_settings` + صلاحيات `accounting.settings.*` و`accounting.operations.*`)، وبناء `AccountingSetting.php` وتحديث `AccountingService::resolveAccount()` ليقرأ من الإعدادات أولاً مع الرجوع إلى `AccountCodes`.
  - بناء `AccountingSettingsController` + `Accounting/Settings/Index.jsx` (**SCR-11**)، و`OperationalAccountingController` + `Accounting/Operations/Index.jsx` (**SCR-08**)، وربط **SCR-07** (`/general-ledger/bank-transfers`) في `AccountingTabs.jsx` دون تكرار.
  - التحقق: نجاح `AccountingPhase2Test` (**3/3**) و`npx vite build` (`2725 modules` في `33.60s`).

- **2026-12-06 (المرحلة الأولى من النواة المحاسبية — دليل الحسابات والقيود اليومية والقيود الافتتاحية | ADR-57):**
  - اعتماد **ADR-57** وتحديث `docs/DB_SCHEMA.md` (§5.1 و§5.3) وإنشاء وتشغيل هجرة `2026_12_06_000004_enhance_accounting_core_for_phase1.php` لإضافة `cost_center_id` إلى `journal_lines`، و`sub_account_type`/`account_detail` الاختياريين إلى `accounts`، وصلاحيات `journal.view`/`journal.edit`/`journal.delete`/`journal.print`.
  - توسيع `JournalService` (`updateDraft`, `deleteDraft`, دعم `cost_center_id` و`opening_balance` doc_type)، و`DocumentSequenceService` (`OB` للقيود الافتتاحية)، و`AccountingService::postAccountOpeningBalance()` لترحيل الرصيد الافتتاحي للحساب الجديد مقابل حساب `3500` دون تخزين رصيد ثابت.
  - بناء `AccountingOverviewController` (SCR-01) و`JournalEntryController` + `StoreJournalEntryRequest` + `UpdateJournalEntryRequest` (SCR-04, SCR-05, SCR-06, والقيود الافتتاحية) وتحديث `AccountController` + `StoreAccountRequest` + `UpdateAccountRequest` (SCR-02, SCR-03)، وربط المسارات في `routes/web.php`.
  - بناء واجهات React: `AccountingTabs`, `Accounting/Overview` (SCR-01), `Accounting/Journals/Index` + `JournalEntriesList` (SCR-04), `Accounting/Journals/Form` (SCR-05), `Accounting/Journals/Show` + `Print` (SCR-06), `Accounting/OpeningBalances/Index`، وتحديث `Accounts/Index` بالتبديل بين عرض الشجرة وعرض الجدول وحقول SCR-03 والرصيد الافتتاحي.
  - التحقق: نجاح `AccountingCorePhase1Test` (**7/7**) مع حزمة دليل الحسابات والقيود (`ChartOfAccountsScreenTest`, `ChartOfAccountsStabilizationTest`, `JournalServiceTest`) بإجمالي **47/47 اختباراً (279 تأكيداً)**، ونجاح `npx vite build` (`2723 modules` في `27.32s`).

- **2026-12-06 (اكتمال موديول كشوف الحركة والتقارير المالية — `Financial Statements & Reports`):**
  - بناء `FinancialStatementService.php` لحساب كشف حركة الخزينة وكشف حركة الحساب البنكي (الرصيد الافتتاحي، الحركات المرحّلة بترتيب زمني، الرصيد الجاري والختامي بوحدات `decimalToScaledUnits` دون float، مع ربط أرقام المستندات ومنع N+1) وتقارير أرصدة الخزائن والبنوك (بحساب رصيد كل فرع دون تكرار) والمقبوضات والمدفوعات والتحويلات البنكية والشيكات وإجمالي حركات الفترة، مع استبعاد المسودات والملغاة.
  - بناء `FinancialStatementController.php` لدعم `/general-ledger/treasury/statement` و`/general-ledger/bank/statement` و`/general-ledger/reports` وتصدير `CSV` و`Excel` (`UTF-8 BOM` مع تعقيم صيغ Excel) وعزل الفروع والصلاحيات، وبناء واجهات React (`GeneralLedger/Statements/TreasuryStatement`, `BankStatement`, `Reports`) وتحديث `GeneralLedger/Index.jsx`.
  - التحقق: نجاح `FinancialStatementsTest` (**3/3**) مع كامل حزمة الحسابات العامة (`ChecksTest`, `BankTransfers*`, `TreasuriesAndBankAccountsTest`, `VouchersTest`, `AuditScreenshotFixesTest`) بإجمالي **44/44 اختباراً (779 تأكيداً)**، ونجاح `npx vite build` (`2715 modules`).

- **2026-12-06 (اكتمال موديول إدارة الشيكات الواردة والصادرة وحركاتها — `Checks` | ADR-56):**
  - اعتماد **ADR-56** وتحديث `docs/DB_SCHEMA.md` (§10.2 و§10.3) وإنشاء وتشغيل هجرة `2026_12_06_000003_create_checks_and_check_transactions_tables.php` (مع الترقيم المركب `uq_checks_fy_branch_doc` عبر `DocumentSequenceService` ببادئة `CHK`، وحالة `endorsed` وإجراء `endorse`، وحماية سجلات `Check` و`CheckTransaction` من التعديل/الحذف المباشر، وإضافة صلاحيات `checks.execute/edit_action/cancel/print` في الهجرة و`PhaseASeeder.php` و`permissionLabels.json`).
  - بناء `Check.php`, `CheckTransaction.php`, `AccountingService::postCheckCreation()` و`postCheckTransaction()`, و`CheckService.php` (إنشاء وارد/صادر على `1160`/`2120` مع مزامنة `ContactLedgerEntry` لحسابي `1130`/`2100`، حافظة بنك `deposit` بلا قيد، تحصيل/صرف `collect` مع قفل التزامن وفحص الرصيد للصادر، تظهير `endorse`، ارتداد `bounce`، إلغاء `cancel` بعكس القيد عبر `JournalService::reverse()`، وإعادة/تعديل الإجراء بعكس القيد الأصلي آلياً).
  - بناء `StoreCheckRequest`, `ExecuteCheckActionRequest`, `CheckController`, ربط المسارات الخمسة في `routes/web.php` وتحديث بطاقة الشيكات في `GeneralLedger/Index.jsx`، وإنشاء واجهات React (`GeneralLedger/Checks/Report`, `Form`, `Show`, `Transactions`, `TransactionsReport`, `Print`).
  - التحقق: نجاح `ChecksTest` (**5/5**) مع كامل حزمة الحسابات العامة (`BankTransfersControllerTest`, `BankTransfersServiceTest`, `BankTransfersFoundationTest`, `TreasuriesAndBankAccountsTest`, `VouchersTest`, `AuditScreenshotFixesTest`) بإجمالي **41/41 اختباراً (706 تأكيدات)**، ونجاح `npx vite build` (`2712 modules`).

- **2026-12-06 (اكتمال موديول التحويلات والإيداعات والسحوبات البنكية — HTTP Layer وReact والربط | ADR-55):**
  - إنشاء `StoreBankTransferRequest`, `UpdateBankTransferRequest`, و`BankTransferController` مربوطاً مباشرة بـ `BankTransferService` مع التوافق الدقيق للصلاحيات القديمة (`general_accounts.bank_transfers.view`, `general_accounts.bank_deposit_create.view`, `general_accounts.bank_withdrawal_create.view`) والجديدة (`bank_transfers.*`) دون توسيع غير مقصود، ودعم الفلاتر الكاملة وعزل الفروع (`403`).
  - بناء واجهات React (`GeneralLedger/BankTransfers/Index`, `Form`, `Show`, `Print`) بالعربية وRTL، وإزالة المسارات الوهمية في `routes/web.php` وتحديث بطاقة التحويلات في `GeneralLedger/Index.jsx` و`GeneralLedgerController`.
  - التحقق: نجاح `BankTransfersControllerTest` (**3/3**)، `BankTransfersServiceTest` (**10/10**)، `BankTransfersFoundationTest` (**5/5**)، `TreasuriesAndBankAccountsTest` (**6/6**)، `VouchersTest` (**7/7**)، و`AuditScreenshotFixesTest` (**5/5**) بإجمالي **36/36 اختباراً (651 تأكيداً)**، ونجاح `npx vite build` (`2706 modules`).

- **2026-12-06 (المرحلة الثانية للتحويلات البنكية — محرك الخدمات والترحيل المحاسبي Backend فقط | ADR-55):**
  - إنشاء نموذج `BankTransfer.php` (`BelongsToBranch`, `ValidatesFiscalYear`, `SoftDeletes`, `getMorphClass() => 'BankTransfer'`, وحماية السجلات المرحّلة والملغاة في `booted()`).
  - إضافة `AccountingService::postBankTransfer()` باستخدام `findOrCreateAndPost()` و`journalable_type = 'BankTransfer'` و`entry_subtype` مميز (`bank_transfer`, `bank_deposit`, `bank_withdrawal`) وحسابات مقاسة بأربع خانات عشريّة دون float.
  - إنشاء `BankTransferService.php` لدورة `create`/`updateDraft`/`post`/`cancel`/`deleteDraft` مع `DocumentSequenceService` (`TRF`)، والتحقق من السنة المفتوحة، فرع الأطراف، نشاط الأطراف والحسابات الفرعية، منع تساوي الطرف أو الحساب المحاسبي، كفاية الرصيد المتاح، وأقفال `lockForUpdate()` بترتيب ثابت داخل `DB::transaction()`.
  - التحقق: نجاح `BankTransfersServiceTest` (**10/10**) و`BankTransfersFoundationTest` (**5/5**) بإجمالي **15/15 اختباراً (130 تأكيداً)**؛ ولم يُبنَ Controller أو React بعد.

- **2026-12-06 (البنية الأساسية لموديول التحويلات والإيداعات والسحوبات البنكية — `Bank Transfers` | ADR-55):**
  - اعتماد **ADR-55** وتحديث `docs/DB_SCHEMA.md` (§10.4) لجدول `bank_transfers` (مستند واحد وقيد واحد، حصر الأطراف في خزائن وبنوك الفرع نفسه، تأجيل الرسوم `fees = 0`، دورة الحالات `draft`/`posted`/`cancelled`، الترقيم المركب `uq_bt_fy_branch_no`، وحماية الأرصدة بـ `lockForUpdate()`).
  - إنشاء هجرة `2026_12_06_000002_create_bank_transfers_table.php` مع قيود `CHECK` في MySQL لفرض وجود طرف واحد لكل جهة وصحة تركيبة الأطراف حسب النوع ومنع تطابق المصدر والوجهة، وإضافة الصلاحيات السبع المستقلة (`bank_transfers.view/create/edit/post/cancel/delete/print`) في الهجرة و`PhaseASeeder.php` و`permissionLabels.json` دون تعارض مع `general_accounts.bank_*`.
  - تحديث الحماية المرجعية في `Treasury.php` و`BankAccount.php` لمنع تعطيل أو حذف أي خزينة أو حساب بنكي مرتبط بتحويلات قائمة.
  - التحقق: نجاح `BankTransfersFoundationTest` (**5/5**)، `TreasuriesAndBankAccountsTest` (**6/6**)، و`AuditScreenshotFixesTest` (**5/5**) بإجمالي **16/16 اختباراً (361 تأكيداً)**؛ ولم يُبنَ Service أو Controller أو React بعد (مرحلة المراجعة قبل التنفيذ).

- **2026-12-06 (تنفيذ سندات القبض والصرف النقدية — `Vouchers` | ADR-54):**
  - اعتماد **ADR-54** وتحديث `DB_SCHEMA.md` وإنشاء هجرة `2026_12_06_000001_create_vouchers_table.php` (مع الترقيم المركب `uq_vouchers_fy_branch_no` وحقل `status` وإلزامية `contra_account_id` و`cost_center_id` الاختياري وصلاحيات `vouchers.edit`, `vouchers.delete`, `vouchers.print`).
  - بناء `Voucher.php`, `VoucherService.php`, `AccountingService::postVoucher()`, `StoreVoucherRequest`, `UpdateVoucherRequest`, `VoucherController.php`، وواجهات React (`GeneralLedger/Vouchers/Index`, `Form`, `Show`, `Print`) مع عزل الفروع، منع تعديل/حذف السند المرحّل، الإلغاء العكسي عبر `JournalService::reverse()`, وحصر طرق الدفع في `cash`/`bank`/`network` مع التحقق من الرصيد المتاح قبل الصرف ومزامنة `ContactLedgerEntry` لحسابي `1130`/`2100`.
  - التحقق: نجاح `VouchersTest` (**7/7 — 120 تأكيداً**)، ونجاح `TreasuriesAndBankAccountsTest` (**6/6**)، `ChartOfAccountsScreenTest` (**6/6**)، `PosSessionTest` (**2/2**)، `PaymentJournalTest` (**6/6**)، `AuditScreenshotFixesTest` (**5/5**)، ونجاح `npm run build`.
  - **مراجعة QA نهائية مستقلة (2026-12-06):** إصلاح رسالة `ClosedFiscalYearException` في `VoucherService::assertOpenFiscalYear()` و`VoucherService::cancel()`، وإضافة قفل صف الحساب `lockForUpdate()` في `VoucherService::assertSufficientBalance()` لمنع تسابق الصرف المتزامن، وإصلاح إرسال `save_as_draft` في `Form.jsx` عبر `useForm().transform()`. إعادة تشغيل حزمة الاختبارات الكاملة بعد آخر تعديل: نجاح **69/69 اختباراً (675 تأكيداً)** عبر `VouchersTest`, `TreasuriesAndBankAccountsTest`, `ChartOfAccountsScreenTest`, `ChartOfAccountsStabilizationTest`, `PosSessionTest`, `AuditScreenshotFixesTest`, `JournalServiceTest`, `PaymentJournalTest`, `AccountingInvariantTest`، ونجاح `npx vite build`.

- **2026-12-05 (إكمال إدارة الخزائن والحسابات البنكية — `Treasuries & Bank Accounts`):**
  - إضافة `BelongsToBranch` وعزل الفروع والحماية من التعطيل/الحذف عند الارتباط بعمليات قائمة (`PosSession`, `SalePayment`, `PurchasePayment`) وضمان خزينة افتراضية واحدة لكل فرع في `Treasury.php` و`BankAccount.php`، وتحديث `Account.php` لفحص الروابط عبر `withoutGlobalScope(BranchScope::class)`.
  - بناء `GeneralLedgerController`, `TreasuryController`, `BankAccountController`, وقاعدة `ValidLeafActiveAccountRule` وطلبات التحقق (`StoreTreasuryRequest`, `UpdateTreasuryRequest`, `StoreBankAccountRequest`, `UpdateBankAccountRequest`) لربط كل خزينة/حساب بنكي بحساب فرعي نشط غير تجميعي، مع واجهات React (`GeneralLedger/Index`, `GeneralLedger/Treasuries/Index`, `GeneralLedger/BankAccounts/Index`) وربطها بـ `/general-ledger` دون تعديل `menu.config.js`.
  - إصلاح تسرب بيانات الفروع والحسابات غير النشطة للخزائن والبنوك في `SaleController`, `PurchaseController`, و`PosSessionController`.
  - التحقق: نجاح `TreasuriesAndBankAccountsTest` (**6/6**)، و`ChartOfAccountsScreenTest` (**6/6**)، و`PosSessionTest` (**2/2**)، و`PaymentJournalTest` (**6/6**)، و`PurchaseScreensTest` + `PosScreensTest` + `SalesBranchIsolationTest` (**40/40 / 385 تأكيداً**)، ونجاح `npm run build`؛ بينما فشل مسار واحد في `MenuNavigationTest` (`/reports/trending-products` بسبب ملف `InventoryAnalyticsReportController` من خارج نطاق المهمة).

- **2026-12-04 (مراجعة وتصحيح الدفعة 1-UI — دليل الحسابات `Chart of Accounts`):**
  - **تشديد الحماية الهيكلية (`Account.php`, `UpdateAccountRequest.php`, `AccountController.php`, `Accounts/Index.jsx`):** منع نقل أي حساب أو حساب تجميعي له أو لأي من أبنائه سجلات في `journal_lines` عبر `Account::hasSubtreeJournalLines()` داخل كلٍ من `UpdateAccountRequest` و`Account::saving`؛ منع تحويل حساب ذي قيود مباشرة إلى تجميعي أو تجميعي ذي أبناء إلى فرعي؛ منع تغيير `type` أو `nature` لأي حساب/فرع مرتبط بقيود (بما في ذلك التحقق من `$this->type` المرسلة وعدم الاكتفاء بالنوع الموروث من الأب)؛ تقييد انتشار التغييرات للأبناء في `Account::saved`؛ تنفيذ عمليات الإنشاء والتحديث وتغيير النشاط والحذف داخل `DB::transaction()`؛ وقفل حقول `parent_id` و`nature` و`type` في نافذة التعديل عند وجود `has_subtree_journal_lines`.
  - **توحيد الحذف الوقائي (`Account.php`, `AccountController.php`):** فحص جميع العلاقات التشغيلية والقيود (بغض النظر عن حالة القيد: `draft`/`posted`/`reversed`) والأبناء والحسابات النظامية وربط الخزائن والبنوك وطرق الدفع والضرائب وحسابات المنتجات داخل معاملة `DB::transaction()` مع fallback للـ `QueryException` لإعادة رسائل واضحة باللغة العربية.
  - **التوافق الكامل مع `JournalService` ودقة 4 خانات عشرية (`JournalService.php`, `AccountController.php`):** إضافة `accountBalancesSummary()` و`decimalToScaledUnits()` و`scaledUnitsToDecimal()` إلى `JournalService` واعتماد حساب الأرصدة التراكمية بوحدات عشرية صحيحة (`10000`ths) دون استخدام `float` في التجميع أو الجذر، مع شمول الحركات المباشرة النادرة على الحساب التجميعي دون تكرار احتساب الأبناء، والتحقق من القيود `draft` و`posted` و`reversed` مع القيد العكسي.
  - **التحقق:** إضافة اختبارين جديدين في `ChartOfAccountsScreenTest.php` ليصبح مجموع اختبارات دليل الحسابات **16 اختباراً (162 تأكيداً)** (ناجحة بالكامل)، ونجاح كامل حزمة `php artisan test` (**596 اختباراً / 4202 تأكيداً** في `893.45s` دون أخطاء أو تخطي)، ونجاح `npx vite build` (**2690 وحدة** في `22.02s`).

- **2026-12-04 (الدفعة 1-UI — تطوير شاشة دليل الحسابات المحاسبي `Accounts/Index`):**
  - استكمال Backend دليل الحسابات بدون أي Migrations: إضافة التحقق من الحد الأقصى (5 مستويات) وحماية تعطيل/حذف الحسابات النظامية والفرعية والملزمة تشغيلياً (`Treasury`, `BankAccount`, `PaymentMethod`, `Tax`, `Product`) في `Account.php` و`StoreAccountRequest` و`UpdateAccountRequest` (مع ضبط `authorize()`).
  - تطوير `AccountController`: بناء الشجرة الخماسية كاملة في الذاكرة دون استعلامات N+1، وحساب الأرصدة بدقة 4 منازل عشرية من `journal_lines`/`journal_entries` (`['posted', 'reversed']`) مع عزل الفروع والتجميع التراكمي للأبناء والآباء، وإضافة `toggleActive()`، وتصدير CSV خادمي آمن (`UTF-8 BOM` + تعقيم Formula Injection)، والتحقق الفعلي من وجود مسار كشف حركة الحساب عبر `Route::has('accounting.ledger')`، وتسجيل مسارات `PUT /accounts/{account}` و`DELETE /accounts/{account}` و`POST /accounts/{account}/toggle-active`.
  - إعادة تصميم واجهة `Accounts/Index.jsx` بالكامل وفق **Light Theme (`ADR-45`)** وRTL وأرقام `0-9` وخط `>= 14px`: بطاقات الملخص، شجرة المستويات الخمسة بالأرصدة الحية، البحث والفلاتر، التوسيع/الطي الكامل، نوافذ الإنشاء والتعديل وتأكيد الحذف، التفعيل/التعطيل، رابط كشف الحساب المقيّد بوجود المسار، والطباعة وتصدير CSV.
  - التحقق: إضافة `ChartOfAccountsScreenTest.php` (`4` اختبارات جديدة؛ إجمالي `14` اختباراً / `131` تأكيداً مع `ChartOfAccountsStabilizationTest.php`)، ونجاح كامل الحزمة `php artisan test` (**594 اختباراً / 4171 تأكيداً**) ونجاح `npx vite build` (**2690 وحدة** في **58.12s**).
- **2026-12-03 (Batch 1 — استقرار النواة المحاسبية General Ledger Stabilization):**
  - توحيد `is_header` و`is_parent` في `Account` و`StoreAccountRequest` و`UpdateAccountRequest` و`AccountController`، ومنع تحويل حساب ذي قيود إلى تجميعي أو إضافة أبناء تحته أو فك تجميع الحساب الأب عند وجود أبناء.
  - تقوية `JournalService` و`AccountingService`: فرض أقفال `lockForUpdate()` على `JournalEntry` و`FiscalYear` بالترتيب الموحد، اعتماد دقة 4 خانات عشرية (`decimal(18,4)`) في توازن القيد، رفض الأسطر الصفرية، ومنع الترحيل على أي حساب تجميعي أو أب (`is_header || is_parent || children()`), مع تجاوز `BranchScope` في استعلامات محرك القيود الداخلية.
  - إصلاح `DashboardService` باحتساب القيود `['posted', 'reversed']` في `liquidQuery` و`glPeriodQuery` حتى تتعادل القيود المعكوسة مع قيود العكس.
  - إصلاح `SaleService` في احتساب الضريبة مع خصم الفاتورة (دعم `line['tax_id']` دون المساس بـ `tax_amount` اليدوي عند غياب `tax_id`) ومنع الدفع الزائد على `SaleOrder` دون التأثير على فكة POS، مما أصلح `ReturnJournalTest`.
  - ربط أقساط استرداد مرتجعات المبيعات (`SaleReturnPayment`) بدفتر الأستاذ العام (`AccountingService::postSaleReturnRefundPayment`) ودفتر الأستاذ المساعد (`ContactLedgerEntry`) عبر `SaleService` و`SaleReturnController` مع عكس القيد عند حذف القسط، وحماية المرتجعات المؤكدة والمرحّلة برمز `422` في `update`/`destroy` مع تحديث `Screens11To15Test`.
  - ربط الأرصدة الافتتاحية **الجديدة** لجهات التعامل (الإنشاء اليدوي في `ContactController` والاستيراد في `ContactImportController`) بدفتر الأستاذ العام وفق **ADR-18** (`1130`/`2100` مقابل `3500` وربط `journal_entry_id` في `ContactLedgerEntry`)؛ دون ترحيل جماعي للأرصدة التاريخية السابقة (يتطلب تسوية مستقلة لاحقاً).
  - التحقق: نجاح `php artisan test` بالكامل (**590 اختباراً / 4102 تأكيداً**) ونجاح `npx vite build` (**2690 وحدة** في **36.14s**).
- **2026-12-02 (تقرير الزيارات القادمة واستيراد جهات الاتصال — ADR-53):**
  - اعتماد **ADR-53** وتحديث `DB_SCHEMA.md` وإنشاء هجرة `2026_12_02_000001_add_visits_and_import_fields_to_contacts.php` لإضافة جدول `contact_visits` وحقول المتابعة (`next_visit_date`, `next_visit_notes`, `last_visit_date`, `last_visit_branch_id`) وحقول المرجع الـ 29 القابلة للإهمال في `contacts` مع تحديث نموذج `Contact` وإنشاء `ContactVisit`.
  - بناء شاشة **تقرير الزيارات القادمة** (`/contacts/reports/upcoming-visits` عبر `ContactVisitController`, `StoreContactVisitRequest`, و`Contacts/Reports/UpcomingVisits.jsx`): 4 بطاقات KPI قابلة للتصفية، فلاتر شاملة، جدول الأعمدة الـ 12 كاملاً، نافذة `تسجيل زيارة / تحديد موعد` مع حساب المدة (يوم/أسبوع/شهر)، نافذة `سجل الزيارات` JSON، وعزل الفروع وتصدير CSV الآمن.
  - بناء شاشة **استيراد جهات الاتصال** (`/contacts/import` عبر `ContactImportController` و`Contacts/Import.jsx`): تنزيل قالب الـ 29 عموداً المعتمد بالمرجع مع BOM وتعقيم CSV، المعاينة المسبقة (`Dry-Run`)، والاستيراد الذري داخل Transaction مع التسجيل التلقائي للمندوب الجديد بنسبة 0% والأرصدة الافتتاحية في Sub-ledger، وربط الشاشتين في `Customers/Index.jsx` و`Suppliers/Index.jsx`.
  - التحقق الاختباري والبناء: نجحت اختبارات `ContactVisitsAndImportTest` (`4 tests`) وكامل موديول جهات التعامل (`29 tests / 294 assertions`)، وفي الحزمة الكاملة (`php artisan test`): نجح **574 اختباراً (3993 تأكيداً)** وفشل اختبار **واحد** خارج نطاق الموديول (`ReturnJournalTest::cash_sale_217_then_full_cash_return_results_in_zero_ar_and_zero_cash` بسبب تعديلات سابقة في `SaleService.php`). نجاح `npx vite build` (**2680 وحدة** في **48.60s**). تنبيه: واجهات React مختبرة خادمياً عبر Feature/Inertia ولا توجد اختبارات E2E متصفح.
- **2026-12-01 (استكمال واجهات وتكامل وأمان موديول جهات التعامل Contacts):**
  - استكمال جميع شاشات جهات التعامل الـ 10 بالثيم الفاتح المعتمد (`AppLayout`, ADR-45، حد أدنى `14px`، أرقام `0-9`، العربية RTL): قوائم العملاء والموردين (`Customers/Index.jsx`, `Suppliers/Index.jsx`) مع `DataTableToolbar` (تصدير CSV خادمي، Excel، طباعة، إظهار/إخفاء الأعمدة، `per_page`) والمقاييس الكلية المفلترة وفلتر المندوب؛ شاشات التفاصيل (`Customers/Show.jsx`, `Suppliers/Show.jsx`) بعرض الفواتير والمدفوعات والمرتجعات ومعاينة كشف الحساب؛ شاشة كشف الحساب (`Ledger/Show.jsx`) بتعريب نوع الحركة وروابط المستندات الأصلية؛ شاشة المجموعات (`Groups/Index.jsx`) بالبحث و`per_page` والنافذة المنبثقة الموحدة؛ وشاشات الإنشاء والتعديل (`Create.jsx`/`Edit.jsx`).
  - إصلاح النواقص والثغرات الخادمية المثبتة دون تعديل Schema: حماية `toggleActive` بالصلاحيات؛ قصر الحذف (`ContactController::destroy`, `ContactGroupController::destroy`) على من لديه صلاحية حذف/دور مدير مع توسيع فحص العلاقات في `Contact` عبر `withoutGlobalScope(BranchScope::class)` ومنع حذف من لديه قيد رصيد افتتاحي؛ منع التلاعب بالرصيد الافتتاحي وتضييق `type` بعد وجود حركات في `UpdateContactRequest`؛ تقييد `ledger()` و`edit` بصلاحية النوع المطابق؛ إصلاح `credit_limit: null` في `StoreContactRequest` و`Pos/Screen.jsx`؛ إصلاح توليد الأكواد التلقائية (`withTrashed`) وفحص السنة المالية المفتوحة للرصيد الافتتاحي؛ وحظر استخدام الجهات المعطلة أو غير المتوافقة في `StoreSaleOrderRequest` و`StorePurchaseOrderRequest` و`PosCheckoutService`.
  - توثيق المسائل المحاسبية والمعمارية التي تتطلب قراراً أو تعديل Schema في `docs/contacts-deferred-decisions.md` وتحديث `docs/contacts-gap-analysis.md`.
  - التحقق الاختباري: نجحت اختبارات موديول جهات التعامل (`ContactTest` + `ContactScreensTest`: **25 اختباراً / 213 تأكيداً**). في الحزمة الكاملة (`php artisan test`): نجح **570 اختباراً** وفشل اختبار **واحد** فقط خارج نطاق الموديول (`ReturnJournalTest::cash_sale_217_then_full_cash_return_results_in_zero_ar_and_zero_cash` بسبب تعديلات سابقة غير مرحلة في `SaleService.php`). نجاح بناء الإنتاج `npx vite build` (**2678 وحدة** في **28.32s**). تنبيه: واجهات React مختبرة خادمياً عبر Feature/Inertia tests ولا توجد اختبارات E2E متصفح.
- **2026-11-29 (تدقيق التكامل والواجهة لموديول المخزون — القسم 2):** كتابة وتشغيل اختبارات التكامل (`InventoryIntegrationTest` — 3 اختبارات / 39 تأكيداً) لاستلام ومرتجع المشتريات، البيع/POS ومرتجع البيع (مع السيريال والتباينات وADR-17)، التحويل، والتراجع الذري عند فشل منتصف العملية مع تطابق `StockReconciliationService` بعد كل خطوة؛ وإصلاح 3 مشاكل واجهة (P2): تصحيح صلاحية زر ترحيل التالف في `Damaged/Show.jsx`، وحماية زر حذف المسودة بـ `canCreate` في `Damaged/Index.jsx` و`Transfers/Index.jsx`، وإضافة عرض أخطاء الخادم (`errors.stock`/`errors.serials`) في شاشات العرض الخمس (`Show.jsx`)، مع نجاح `npx vite build` (2678 وحدة).
- **2026-11-29 (تدقيق وإصلاح الباك إند لموديول المخزون — القسم 1):** فحص الذرية، التزامن، منع التكرار، الأرصدة، وعزل الفروع عبر جميع خدمات ومتحكمات المخزون؛ تم إصلاح 4 ثغرات عزل فروع (P1) في `OpeningStockController::store/post/show` و`DamagedStockController::store` و`InventoryTransferController::store`، وإصلاح سباق تزامن (P2) عند قراءة `avg_cost` في `InventoryTransferService::send()` باستخدام `lockForUpdate()`، مع إضافة 3 اختبارات Feature جديدة واجتياز كامل الحزمة (536 اختباراً / 3660 تأكيداً).
- **2026-11-29 (إغلاق موديول المنتجات):** إغلاق الملاحظات المعلقة بإضافة التحقق الخادمي `min_selling_price <= selling_price` في `StoreProductRequest` و`UpdateProductRequest`، وإزالة تجاوز `hasRole` من `SellingPriceGroupController`، وتصنيف صورة التباين الفردية كميزة اختيارية مؤجلة (P3) حسب المرجع، وإضافة 3 اختبارات Feature جديدة.
- **2026-11-29 (تدقيق وإصلاح موديول المنتجات):** فحص شامل لموديول المنتجات وإصلاح 7 مشاكل (3 P0: حفظ حسابات المحاسبة عند التعديل، منع حذف التباين المرتبط بعمليات، وتوسيع فحص الحذف في `destroy` ليشمل السيريالات وأسطر البيع والشراء والتسويات؛ 4 P1: تصحيح عمود `price` في `exportPrices`، فحص فرادة SKU التباينات عند التعديل، وعزل الفروع في `show` و`quickQuery`)، مع إضافة 7 اختبارات Feature جديدة (تحديث `products-gap.md` و`products-audit.md`).
- **2026-11-12 (التشغيل 1 / التسريع):** إنجاز واجهتي إضافة بيع (Create.jsx) وتفاصيل الفاتورة (Show.jsx) ورفع الاختبارات إلى 424 اختباراً بنسبة 100%.
- **2026-11-13 (التشغيل 2 / التسريع):** إنجاز شاشات المسودات وعروض الأسعار (6-9: Create + Index) مع إصلاحات التواريخ والأرقام اللاتينية وزر العميل السريع وعنوان الشحن ورفع الاختبارات إلى 430 اختباراً بنسبة 100%.
- **2026-11-14 (التشغيل 3 / التسريع):** إنجاز نقطة البيع POS بالكامل (الشاشات 1، 4، 5): شريط الأزرار التسعة، تفاصيل الوردية، فواتير POS الـ 18 عموداً، تعليق المسودات، استرجاع العمليات الأخيرة، وحماية السعر الأدنى، ورفع الاختبارات إلى 435 اختباراً بنسبة 100%.
- **2026-11-15 (التشغيل 4 / التسريع):** إنجاز المرتجعات والشحنات والخصومات (الشاشات 11-15) وقفل فجوات ZATCA TLV ودفع الكاش والضريبة الخادمية مع 454 اختباراً ناجحاً.
- **2026-11-16 (التشغيل 5 / التسريع):** استكمال الاستيراد الذري للبيانات (شاشة 16) وجدول import_batches والتقارير الخمسة (شاشات 17-21) مع عزل الفروع والأعمدة المرجعية الكاملة.
> **آخر تحديث:** 2026-11-06  
> **الحالة الإجمالية:** 393 اختباراً ناجحاً (2443 تأكيداً) — بناء الأصول ناجح بالكامل (2655 وحدة / 21.93s) وتطابق مخزني نظيف واستكمال شاشات وأدوات موديول المبيعات (110 اختبارات لـ PhaseC2).  
> **تنبيه الأمانة الهندسية:** واجهات React ومساراتها مختبرة وموثقة خادمياً (Server-Side / Feature Tests) وبلا اختبارات متصفح آلية (E2E Client-side Tests)، وحركات المشتريات والمبيعات والمخزون مسجلة بدفاتر الأستاذ المساعد والحركات المخزنية فقط دون قيود محاسبية عامة (القيود العامة مؤجلة للمرحلة د).

---

## 1. ملخص الحالة الراهنة الموحد

| المرحلة | الجداول | الاختبارات المنفذة | الحالة الفعلية |
|---|---|---|---|
| **أ — الأساس (Foundation)** | 15 جدولاً + 5 Spatie = 20 | 24 اختباراً (في 9 ملفات) | منفذة ومختبرة ومستقرة |
| **ب1 — المنتجات والسيريال ومجموعات الأسعار وقوالب التباين وشاشات المنتجات وطباعة الملصقات** | 9 جداول + جدولا variation_templates و variation_template_values | **98 اختباراً** (21 للموديلات والآلة + 40 لشاشات المنتجات وتكرارها وطباعة الملصقات + 12 لمجموعات أسعار البيع + 19 لقوالب التباين + 6 للحقول الإضافية) | منفذة ومختبرة خادمياً |
| **ب2 — حركات وأرصدة المخزون** | 10 جداول + Triggers | 17 اختباراً (في 5 ملفات مع معالج الاستثناءات) | منفذة ومختبرة ومستقرة |
| **ب2-شاشات — واجهات المخزون (الدفعة 1)** | — | **6 اختبارات** (InventoryScreensTest) | منفذة ومختبرة خادمياً (واجهة بلا E2E) |
| **عامة وأساسية (Core & Menu)** | — | 10 اختبارات (Unit + Navigation) | منفذة ومختبرة |
| **ج1 — جهات التعامل والمشتريات** | 10 جداول | 24 اختباراً (في ملفين) | منفذة ومختبرة خادمياً (القيود العامة مؤجلة للمرحلة د) |
| **ج1-شاشات — الموردون والعملاء وكشف الحساب (الدفعة 2)** | — | **10 اختبارات** (ContactScreensTest) | منفذة ومختبرة خادمياً (واجهة بلا E2E) |
| **ج1-شاشات — فواتير المشتريات والمرتجعات والتقارير (الدفعة 1)** | — | **13 اختباراً** (PurchaseScreensTest) | منفذة ومختبرة خادمياً: قائمة «خيار» منسدلة، نافذة إضافة قسط، نافذة عرض المدفوعات، مرتجع، تصدير CSV وإخفاء أعمدة |
| **ج1-شاشات — نموذج إنشاء الشراء (الدفعة 2) ADR-28** | 2 جدول (أعمدة جديدة) | **15 اختباراً** (PurchaseAdr28Test) | منفذة ومختبرة: خصم سطر/فاتورة، شحن، دفعة فورية، حقول جديدة |
| **ج1 — تكلفة الأصناف المحملة بالشحن والخصم ADR-30** | عمود landed_unit_cost | **7 اختبارات** (PurchaseLandedCostTest) | منفذة ومختبرة: شحن، خصم عام، ترحيل كسر ADR-26، سيريال، متوسط مرجح، مرتجع |
| **ج1-شاشات — طلبيات الشراء (الدفعة 3) ADR-33** | جدولا purchase_requests و purchase_request_lines | **9 اختبارات** (PurchaseRequestTest) | منفذة ومختبرة: دورة طلبية شراء تعاقدية مستقلة، لا قيود ولا مخزون، تحويل كامل وجزئي، عزل فروع، صلاحيات |
| **ج1-شاشات — استكمال شاشات وتقارير المشتريات ADR-34** | عمودا document و refund_status في purchase_returns | **5 اختبارات** (PurchaseAllRemainingScreensTest) | منفذة ومختبرة: نافذة المرفقات، استرداد المرتجع ووثيقته، تقرير سجل مدفوعات المشتريات والشاشات العشر 100% |
| **ج2 — المبيعات وعروض الأسعار والمسودات ونقاط البيع والشحنات وأدوات القوائم** | 14 جدولاً | **110 اختبارات** (12 ملفاً بما فيها SalesBranchIsolationTest و SalesBranchIsolationDetailedTest) | منفذة ومختبرة خادمياً 100% وبناء أصول نظيف |
| **د — القيود والشيكات والبنوك** | 12 جدولاً | **20 اختباراً** (JournalServiceTest) | قيد التطوير واجتياز الاختبارات 100% |

**إجمالي الاختبارات الحالي:** **393 passed (2443 assertions)** — خلو تام من أي فشل عبر 39 ملف اختبار.

---

## 2. تفصيل عدد الاختبارات الفعلي بالملفات

تم حصر وتأكيد الاختبارات من الملفات البرمجية في مجلد `tests/`:

### 2.1 اختبارات عامة وملاحة (10 اختبارات):
- `tests/Unit/ExampleTest.php`: **1**
- `tests/Feature/ExampleTest.php`: **1**
- `tests/Feature/MenuNavigationTest.php`: **8** (مطابقة الـ 23 موديول، القوائم الفرعية، الروابط، وتعطيل الوحدات السبع 404)

### 2.2 المرحلة أ — الأساس (24 اختباراً):
- `tests/Feature/PhaseA/AdminRolePermissionsTest.php`: **1**
- `tests/Feature/PhaseA/BranchIsolationTest.php`: **3**
- `tests/Feature/PhaseA/CashierPermissionTest.php`: **1**
- `tests/Feature/PhaseA/ChartOfAccountsStabilizationTest.php`: **8**
- `tests/Feature/PhaseA/DocumentSequenceTest.php`: **3**
- `tests/Feature/PhaseA/FiscalYearDocumentProtectionTest.php`: **3**
- `tests/Feature/PhaseA/MigrationFreshRollbackTest.php`: **1**
- `tests/Feature/PhaseA/PosSessionTest.php`: **2**
- `tests/Feature/PhaseA/WarehouseDefaultTest.php`: **2**

### 2.3 المرحلة ب1 — المنتجات والسيريال ومجموعات الأسعار وقوالب التباين والدفعة 2 وشاشات الباركود (98 اختباراً):
- `tests/Feature/PhaseB1/ProductCatalogTest.php`: **7**
- `tests/Feature/PhaseB1/ProductSerialTest.php`: **4**
- `tests/Feature/PhaseB1/SerialStateMachineTest.php`: **10** (الانتقالات، الحماية، Triggers، والتزامن)
- `tests/Feature/PhaseB1/ProductScreensTest.php`: **40** (فحص مسارات وصلاحيات وقواعد شاشات المنتجات، وتكرار المنتج، وفرز الأعمدة، وتقارير المخزون، وشاشة طباعة الملصقات والباركود)
- `tests/Feature/PhaseB1/SellingPriceGroupTest.php`: **12** (إدارة مجموعات أسعار البيع، الصلاحيات 200/403، البحث، الترقيم، والتحقق من منع حذف المجموعات المرتبطة)
- `tests/Feature/PhaseB1/VariationTemplateTest.php`: **19** (قوالب التباين CRUD، الصلاحيات 200/403، البحث، ترقيم الخادم، منع حذف القوالب المستخدمة في منتجات، استجابات JSON)
- `tests/Feature/PhaseB1/ProductExtraFieldsTest.php`: **6** (حقول الدفعة 2: egscode، نوع الباركود، الصنف الفرعي، مواقع الرفوف لكل مستودع، رفع واستبدال ملف البروشور، الوزن ووقت التحضير، الضريبة شاملة/غير شاملة)

### 2.4 المرحلة ب2 — حركات وأرصدة المخزون (17 اختباراً):
- `tests/Feature/PhaseB2/InventoryTransferTest.php`: **3**
- `tests/Feature/PhaseB2/StockAdjustmentAndDamagedTest.php`: **3**
- `tests/Feature/PhaseB2/StockReconciliationTest.php`: **3**
- `tests/Feature/PhaseB2/StockServiceTest.php`: **6**
- `tests/Feature/PhaseB2/InventoryExceptionHandlerTest.php`: **2** (معالجة نقص المخزون وحالات السيريال)

### 2.4.1 واجهات المخزون — الدفعة 1 (6 اختبارات):
- `tests/Feature/PhaseB2/InventoryScreensTest.php`: **6**
  - `opening_stock_routes_authorization_and_lifecycle`: صلاحيات 200/403 + إنشاء وترحيل بضاعة أول المدة
  - `stock_vouchers_receiving_and_delivery_lifecycle`: أذن إضافة + أذن صرف مع تحديث الرصيد
  - `inventory_transfer_send_and_receive_flow`: إنشاء + إرسال + استلام تحويل مخزوني
  - `damaged_stock_creation_and_posting_with_serial`: تسجيل تالف بسيريال + ترحيل + تغيير الحالة
  - `stocktaking_reports_render_200_and_respect_permissions`: 4 تقارير × (200 للمدير / 403 بلا صلاحية)
  - `branch_isolation_in_stocktaking_reports`: عزل الفروع في تقارير الجرد

### 2.5 المرحلة ج1 — جهات التعامل ومشتريات الموردين (24 اختباراً):
- `tests/Feature/PhaseC1/ContactTest.php`: **7** (الرمز الفريد، البريد الإلكتروني، دوال المورد/العميل، حد الائتمان، المجموعات، رصيد Sub-ledger، والحذف الناعم SoftDeletes)
- `tests/Feature/PhaseC1/PurchaseOrderTest.php`: **17** (إنشاء واستلام أوامر الشراء، السيريالات، الدفعات، المرتجعات، منع تجاوز الكمية المشتراة، منع تكرار السيريال، رفض أمر شراء بلا أسطر، وحساب subtotal/total تلقائياً من الأسطر)

### 2.5.1 واجهات جهات التعامل — الدفعة 2 (10 اختبارات):
- `tests/Feature/PhaseC1/ContactScreensTest.php`: **10**
  - `suppliers_index_requires_permission_and_returns_200_for_admin`: صلاحيات 200/403 للموردين
  - `suppliers_create_page_and_store_lifecycle`: إنشاء مورد مع كود مخصص وقيد رصيد افتتاحي
  - `suppliers_show_and_edit_and_update`: عرض بيانات المورد وإحصائياته وتعديلها
  - `customers_index_requires_permission_and_returns_200_for_admin`: صلاحيات 200/403 للعملاء
  - `customers_create_and_store_lifecycle`: إنشاء عميل مع توليد الكود التلقائي CUS- وقيد رصيد افتتاحي
  - `customers_show_and_edit_and_update`: عرض بيانات العميل وملفه المالي وتعديلها
  - `contact_statement_of_account_ledger_calculation_and_filtering`: كشف الحساب التفصيلي مع فلترة التاريخ وحساب الرصيد السابق والتراكمي
  - `contact_toggle_active_status`: تفعيل وتعطيل جهة التعامل
  - `contact_delete_with_purchase_orders_is_prevented_and_unused_is_soft_deleted`: حماية الحذف عند وجود فواتير وحذف ناعم لمن لا حركات له
  - `contact_groups_index_store_update_and_delete_lifecycle`: إدارة مجموعات جهات التعامل ونسب الخصم

### 2.5.2 واجهات المشتريات — فواتير المشتريات والمرتجعات والتقارير (13 اختباراً — الدفعة 1):- `tests/Feature/PhaseC1/PurchaseScreensTest.php`: **13**
  - `purchases_index_requires_permission_and_returns_200_for_admin`: شاشة قائمة الفواتير والأوامر
  - `purchases_create_page_requires_permission_and_returns_200_for_admin`: شاشة إنشاء أمر/فاتورة شراء
  - `purchase_store_lifecycle_and_validation`: إنشاء أمر شراء مع التحقق وصلاحيات الفروع
  - `purchase_immediate_auto_receive`: الاستلام الفوري مع خيار الترحيل المباشر
  - `purchase_show_page_and_receive_action`: عرض الفاتورة وإجراء الاستلام المخزني
  - `purchase_payments_lifecycle`: تسجيل الدفعات وحذفها وتحديث الحالة المالية
  - `purchase_returns_index_create_and_store_lifecycle`: دورة حياة مرتجعات المشتريات
  - `purchase_order_requests_screen`: شاشة طلبات الشراء وقيد الاستلام
  - `purchase_reports_screens_render_200`: تقارير المشتريات الأربعة
  - `branch_isolation_in_purchases`: عزل الفروع في فواتير الشراء
  - `purchases_index_provides_dropdown_and_modal_dependencies`: توفير بيانات وسائط الدفع والخزائن والحسابات لقائمة المشتريات
  - `purchases_index_record_payment_action_and_permissions`: تسجيل دفعة قسط من النافذة المنبثقة للقائمة وحذفها وصلاحيات 403
  - `purchases_index_delete_order_rules`: التحقق من حذف أمر الشراء غير المستلم وحظر حذف المستلم أو المسدد

### 2.5.3 واجهات المشتريات — نموذج إنشاء الشراء ADR-28 (15 اختباراً — الدفعة 2):
- `tests/Feature/PhaseC1/PurchaseAdr28Test.php`: **15**
  - `line_discount_fixed_amount_reduces_total`: خصم السطر بالمبلغ يخصم من الإجمالي صحيحاً
  - `line_discount_percent_calculates_amount`: خصم السطر بالنسبة % يحسب المبلغ ويخصمه
  - `invoice_discount_fixed_reduces_total`: خصم الفاتورة (نوع fixed) يخصم من إجمالي الأسطر
  - `invoice_discount_percentage_reduces_total`: خصم الفاتورة (نسبة %) يحسب المبلغ ويخصمه
  - `shipping_charges_added_to_total`: مصاريف الشحن تُضاف للإجمالي + حفظ التفاصيل والعنوان
  - `invoice_discount_and_shipping_combined`: خصم فاتورة + شحن معاً في إجمالي واحد صحيح
  - `payment_term_fields_are_saved`: حقلا payment_term_number و payment_term_type يُحفظان
  - `document_path_is_saved`: مسار الوثيقة يُحفظ في عمود `document`
  - `line_new_fields_are_saved`: حقول السطر الجديدة (discount_percent, profit_margin, selling_price_inc_tax) تُحفظ
  - `initial_payment_creates_payment_and_updates_paid_amount`: دفعة فورية تُنشئ سجل دفع وتحدّث paid_amount=partial
  - `initial_payment_full_marks_order_as_paid`: دفعة فورية بالكامل تضع payment_status=paid
  - `no_initial_payment_creates_no_payment`: بدون initial_payment لا تُنشأ دفعة والحالة unpaid
  - `combined_line_percent_invoice_percent_and_shipping`: سيناريو مركّب: خصم % سطر + خصم % فاتورة + شحن
  - `line_discount_amount_takes_precedence_over_percent`: discount_amount له الأولوية على discount_percent
  - `http_store_accepts_adr28_fields`: POST /purchases يقبل كل حقول ADR-28 ويحفظها في DB



### 2.5.4 تكلفة الأصناف المحملة بالشحن والخصم ADR-30 (7 اختبارات):
- 	ests/Feature/PhaseC1/PurchaseLandedCostTest.php: **7**
  - shipping_only_allocated_to_lines: توزيع الشحن بنسبة قيمة السطر ورفعه لـ landed_unit_cost وتحديث avg_cost.
  - invoice_discount_only_allocated_to_lines: توزيع خصم الفاتورة العام وتخفيضه لتكلفة الأصناف المخزنية.
  - combined_shipping_and_discount_with_rounding_carry: شحن + خصم مع ترحيل كسر التقريب للسطر الأخير (ADR-26).
  - serial_product_cost_price_uses_landed_unit_cost: تسجيل cost_price لسيريال الجهاز بالتكلفة المحملة.
  - weighted_average_cost_after_two_purchases_with_landed_cost: احتساب المتوسط المرجح بدقة بعد عمليتي شراء متتاليتين.
  - purchase_return_uses_landed_unit_cost: خروج مرتجع المشتريات بالتكلفة المحملة landed_unit_cost.
  - purchase_without_shipping_or_discount_keeps_unit_cost: بقاء التكلفة دون تغيير في غياب الشحن والخصم.



### 2.5.5 واجهات طلبيات الشراء — الدفعة 3 ADR-33 (9 اختبارات):
- 	ests/Feature/PhaseC1/PurchaseRequestTest.php: **9**
  - create_purchase_request_with_full_fields: إنشاء طلبية شراء بحقول الشحن والمورد والتسليم وترقيم PR.
  - purchase_request_creates_no_stock_movements_and_no_ledger_entries: القاعدة: لا حركات مخزنية ولا قيود ولا ذمة.
  - convert_full_request_to_purchase_order_marks_completed: تحويل كامل للكميات يضع حالة completed والمتبقي 0.
  - partial_conversion_then_second_conversion: تحويل جزئي بحالة partial ثم تحويل ثانٍ للمتبقي.
  - prevent_invoicing_more_than_remaining_quantity: التحقق من منع فوترة أكثر من الكمية المتبقية.
  - prevent_editing_or_deleting_converted_request: منع تعديل طلبية بعد تحويلها.
  - prevent_deleting_converted_request: منع حذف طلبية بعد تحويلها.
  - ranch_isolation_in_purchase_requests: عزل الفروع في استعراض الطلبيات.
  - purchase_requests_permissions: حماية المسارات بالصلاحيات (200/403).

### 2.6 المرحلة ج2 — المبيعات وعروض الأسعار والمسودات (28 اختباراً — **منفذة ومختبرة خادمياً**):
- `tests/Feature/PhaseC2/SaleOrderTest.php`: **18**
  - إنشاء فاتورة مبيعات لمنتج عادي مع خصم المخزون وتسجيل تكلفة البضاعة المباعة COGS
  - إنشاء فاتورة مبيعات لمنتج بسيريال ونقل حالة السيريال من `in_stock` إلى `sold`
  - منع إنشاء فاتورة مبيعات بلا أسطر
  - منع بيع سيريال غير متوفر في المخزون
  - التحقق من مطابقة عدد السيريالات المحددة للكمية المطلوبة
  - دورة حياة مدفوعات المبيعات ومزامنة المدفوع والمتبقي وحالة السداد
  - كتابة قيد دفتر الأستاذ المساعد للعميل (Sub-ledger) عند البيع الآجل وخفضه بالدفعات والمرتجعات
  - مرتجع المبيعات يستعيد المخزون بتكلفة السطر الأصلية للبيع وليس بمتوسط التكلفة الحالي (ADR-17)
  - مرتجع السيريال ينقل الحالة من `sold` إلى `returned` ثم `in_stock` مع الاحتفاظ بالتكلفة الفعلية
  - منع إرجاع كمية تتجاوز الكمية المباعة
  - حساب خصومات الفاتورة والأسطر (نسبة ومبلغ ثابت) بدقة متناهية
  - إنشاء عروض الأسعار مع أسطرها وتوثيقها
  - إنشاء مسودات المبيعات مع أسطرها وتوثيقها
  - **سد ثغرة:** رفض فاتورة مبيعات في سنة مالية مغلقة (`ClosedFiscalYearException`)
  - **سد ثغرة:** عزل الفروع في سجلات المبيعات وعدم ظهور فواتير فرع لمستخدم فرع آخر
  - **سد ثغرة:** بيع كمية أكبر من الرصيد يرجع خطأ عربي عبر جلسة Inertia ورسالة 422 للـ JSON
  - **سد ثغرة:** مطابقة `paid_amount` و `payment_status` بعد تسجيل دفعتين وحذف واحدة
  - **سد ثغرة:** اختبار ADR-20 لأسعار مجموعات البيع `product_price_group_prices` مع `variation_id = NULL` ومنع التكرار
- `tests/Feature/PhaseC2/SaleScreensTest.php`: **10**
  - `sales_index_requires_permission_and_returns_200_for_admin`: شاشة قائمة الفواتير والأوامر والمقاييس المالية
  - `sales_create_page_requires_permission_and_returns_200_for_admin`: شاشة إنشاء فاتورة بيع جديدة مع تحميل العملاء والمنتجات والسيريالات المتاحة
  - `sale_store_lifecycle_and_validation`: إنشاء فاتورة مبيعات عبر HTTP والتحقق من الحقول الإجبارية
  - `sale_show_page_and_payments_recording`: شاشة عرض الفاتورة (مجهزة للطباعة) وتسجيل الدفعات النقدية والبنكية
  - `sale_payment_delete_updates_order_and_subledger`: حذف الدفعة وتحديث رصيد الفاتورة ودفتر الأستاذ المساعد للعميل
  - `sale_returns_index_create_and_store_lifecycle`: دورة حياة شاشات مرتجعات المبيعات
  - `quotations_index_create_and_store_lifecycle`: شاشات عروض الأسعار (عرض، إنشاء، حفظ)
  - `sale_drafts_index_create_and_store_lifecycle`: شاشات مسودات المبيعات (عرض، إنشاء، حفظ)
  - `discounts_index_store_update_and_delete_lifecycle`: إدارة الخصومات والبروموكود
  - `branch_isolation_in_sales`: عزل الفروع في فواتير المبيعات وحماية النطاق
- `tests/Feature/PhaseC2/PosScreensTest.php`: **14**
  - `pos_screen_requires_permission_and_returns_200_for_admin`: حماية شاشة نقطة البيع بالصلاحية وعرض واجهة الكاشير
  - `pos_screen_renders_with_open_session_and_catalog`: عرض شاشة الكاشير والكتالوج والمنتجات والعملاء عند وجود جلسة مفتوحة
  - `open_pos_session_creates_new_session_for_cashier`: فتح جلسة كاشير جديدة برصيد افتتاحي
  - `cannot_open_second_pos_session_while_first_is_open`: منع فتح جلسة ثانية لنفس المستخدم أثناء وجود جلسة مفتوحة
  - `close_pos_session_updates_status_and_calculates_difference`: إغلاق الجلسة واحتساب الفرق (عجز/فائض) بدقة
  - `pos_sessions_list_requires_permission_and_returns_200`: قائمة جلسات نقاط البيع مع الفلاتر والمقاييس المالية
  - `pos_session_show_renders_200_with_session_data`: تفاصيل الجلسة وإحصائيات المبيعات والمدفوعات
  - `cannot_open_pos_session_in_closed_fiscal_year`: حماية السنة المالية المغلقة من فتح جلسات بيع
  - `shipments_index_requires_permission_and_returns_200`: قائمة الشحنات وتصفياتها والمقاييس التشغيلية
  - `store_shipment_creates_record_linked_to_sale_order`: إنشاء شحنة وربطها بأمر البيع وشركة الشحن
  - `show_and_update_shipment_status_lifecycle`: دورة حياة حالات الشحنة (pending, shipped, delivered, returned — وتعديل ADR-42 لإضافة packed معتمد — لم يُنفَّذ بعد في enum)
  - `branch_isolation_in_shipments`: عزل الفروع وحماية خصوصية شحنات كل فرع
  - `pos_session_shows_sales_linked_to_it`: ربط المبيعات المنفذة بالجلسة وعرضها في السجل المالي
  - `pos_checkout_endpoint_creates_order_and_returns_json`: إتمام عملية البيع السريع ونقطة البيع عبر API/Inertia
- `tests/Feature/PhaseC2/PosCheckoutTest.php`: **7**
  - `checkout_requires_open_cashier_session_and_binds_session_to_order_and_payments`: اشتراط جلسة مفتوحة وربطها بالفاتورة والدفعات
  - `checkout_serial_product_requires_serial_per_unit_in_stock_in_session_warehouse`: فحص سيريالات الأجهزة وتوفرها بمستودع الجلسة
  - `checkout_multi_payment_cash_network_and_credit_limit_check`: الدفع المتعدد وفحص سقف ائتمان العميل عند البيع الآجل
  - `checkout_idempotency_key_prevents_duplicate_orders`: منع تكرار الفواتير والضغط المزدوج عبر Idempotency Key
  - `checkout_min_selling_price_requires_override_permission`: حماية الحد الأدنى لسعر البيع واشتراط صلاحية التجاوز
  - `checkout_discount_requires_pos_discount_permission`: اشتراط صلاحية الخصم `pos.discount`
  - `stock_reconcile_runs_clean_after_pos_checkout_scenario`: تطابق كامل 100% بين الحركات المخزنية والأرصدة بعد عمليات نقطة البيع

- `tests/Feature/PhaseC2/PosQuickActionsTest.php`: **9**
  - تعليق السلة كمسودة `is_held`، واستعادتها مع التحقق من توفر المخزون، وحذفها، وحفظ كمسودة عادية أو عرض سعر، وسجل العمليات الأخيرة، وحقول شروط الدفع ومركز التكلفة
- `tests/Feature/PhaseC2/PosSessionSummaryTest.php`: **2**
  - تفاصيل الوردية وتوزيع المدفوعات حسب وسيلة الدفع، ومؤشرات الجلسة الحية للكاشير
- `tests/Feature/PhaseC2/QuotationLifecycleTest.php`: **8**
  - دورة حياة عروض الأسعار: تحديث الأسطر، حماية العرض المقبول من التعديل أو الحذف، التحويل إلى فاتورة بيع ومنع التكرار، شاشات العرض والتعديل
- `tests/Feature/PhaseC2/SaleDraftLifecycleTest.php`: **9**
  - دورة حياة مسودات البيع: العرض والتعديل وتحديث الأسطر وإعادة الحساب وحذف المسودة والفلاتر
- `tests/Feature/PhaseC2/SalesReportsAndImportScreensTest.php`: **6**
  - شاشات تقارير المبيعات: المشتريات والمبيعات، سجل مدفوعات المبيعات، مبيعات المنتجات، مرتجع المنتجات، فواتير ZATCA الإلكترونية، واستيراد المبيعات
- `tests/Feature/PhaseC2/SalesCommonListToolsTest.php`: **5**
  - أدوات القوائم المشتركة: خيار عدد الإدخالات `per_page` (المبيعات، المسودات، عروض الأسعار، المرتجعات)، والتصدير إلى CSV خادمياً مع UTF-8 BOM الداعم للعربية
- `tests/Feature/PhaseC2/SalesBranchIsolationTest.php`: **11**
  - اختبارات عزل الفروع في المبيعات، عروض الأسعار، المسودات، المرتجعات، وتصدير CSV
- `tests/Feature/PhaseC2/SalesBranchIsolationDetailedTest.php`: **14**
  - تفاصيل عزل الفروع الشامل: حجب الشحنات، حجب حذف الفواتير، حجب التقارير (مدفوعات ومبيعات ومرتجعات المنتجات)، حجب سداد وحذف الدفعات، وفحص سلوك BranchScope
- `tests/Feature/PhaseD1/JournalServiceTest.php`: **20**
  - خدمة القيود المحاسبية وتوازن اليومية، القيود العكسية وميزان المراجعة وتأكيد القيود وصلاحيات المحاسبة وعزل الفروع

**المجموع الكلي لموديول المبيعات (PhaseC2):** **119 اختباراً ناجحاً (871 تأكيداً)**.
**المجموع الكلي العام للنظام:** **403 اختبارات ناجحة (2602 تأكيداً)**.

---

## 3. تفاصيل البنية التحتية المنفذة

### 3.1 المرحلة أ (20 جدولاً):
- **الجداول (15):** `businesses`, `fiscal_years`, `branches`, `warehouses`, `users`, `representatives`, `document_sequences`, `pos_sessions`, `taxes`, `payment_methods`, `treasuries`, `bank_accounts`, `shipping_companies`, `selling_price_groups`, `currencies`.
- **جداول Spatie RBAC (5):** `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
- **التثبيت:** عزل الفروع عبر `branches.view_all`، إزالة `current_balance` المخزن من الحسابات، ضبط 10 حسابات نظامية.

### 3.2 المرحلة ب1 (9 جداول):
- **الجداول (9):** `product_categories`, `brands`, `units`, `warranties`, `products`, `product_variations`, `product_price_group_prices` (مع عمود `variation_key` المولد لمنع تكرار NULL), `product_serials`, `serial_events`.
- **الخدمات والآلة:** `SerialStateMachine` (قفل تشاؤمي، منع البيع المباشر للمرتجع، اشتراط `serials.accept_return`، اشتراط إذن تسوية لإعادة تأهيل التالف، وحماية `serial_events` بترجرز MySQL).

### 3.3 المرحلة ب2 (10 جداول مخزنية + Triggers):
- **الجداول (10):** `stock_balances` (مع `variation_key` المولد), `stock_movements` (مع MySQL Triggers لمنع UPDATE و DELETE نهائياً), `opening_stocks`, `opening_stock_lines`, `stock_adjustments`, `stock_adjustment_lines`, `inventory_transfers`, `inventory_transfer_lines`, `damaged_stock`, `damaged_stock_lines`.
- **الخدمات البرمجية:**
  - `StockService`: حساب المتوسط المرجح التلقائي، منع المخزون السالب الصارم، حركة مخزنية واحدة لكل جهاز سيريال، مع نقطة ربط مؤجلة للقيود `dispatchDeferredJournalEntry`.
  - `InventoryTransferService`: تحويل ذري بين المستودعات مع توريث تكلفة المصدر (ADR-25).
  - `StockAdjustmentService`: ترحيل سندات الإدخال والإخراج والجرد وتسوية التالف.
  - `DamagedStockService`: إثبات التالف وخصم الرصيد ونقل حالة السيريال.
  - `OpeningStockService`: ترحيل بضاعة أول المدة.
  - `StockReconciliationService` وأمر Artisan `stock:reconcile`: فحص التطابق بالمعامل الآمن `<=>`.

### 3.4 المرحلة ج1 — جهات التعامل والمشتريات (10 جداول):
- **الجداول (10):** `contact_groups`, `contacts`, `contact_ledger_entries` (Sub-ledger), `purchase_orders`, `purchase_order_lines`, `purchase_line_serials`, `purchase_payments`, `purchase_returns`, `purchase_return_lines`, `purchase_return_line_serials`.
- **الخدمات البرمجية:**
  - `PurchaseService`: إنشاء أوامر الشراء، استلام البضائع `receive` وتحديث المخزون عبر `StockService` وتسجيل سيريالات الأجهزة `in_stock`، تسجيل الدفعات وسندات السداد للموردين وتحديث `paid_amount` و `payment_status`، إنشاء مرتجع المشتريات `createReturn` وخفض المخزون وإرجاع السيريال للمورد بحالة `returned_to_supplier` وتوثيق تكلفة الاسترداد الفعلية للجهاز (ADR-14/ADR-16).
- **إقرار وتصريح محاسبي صريح:**
  > [!IMPORTANT]
  > **تنبيه محاسبي وفق خطة وهيكلة المشروع:** المرحلة ج1 منفذة حالياً **بلا قيود محاسبية عامة** (قيود اليومية `journal_entries` وسندات الأستاذ العام مؤجلة للمرحلة د). تُسجل حركات الموردين فقط في دفتر الأستاذ المساعد (`contact_ledger_entries` - Sub-ledger) لمتابعة المستحقات وأرصدة الموردين، و**دفتر الأستاذ المساعد `contact_ledger` غير مطابق للأستاذ العام (General Ledger) بعد**، والتطابق الكامل سيتم عند ربط قيود اليومية الآلية في المرحلة د.

### 3.5 المرحلة ج2 — المبيعات وعروض الأسعار والمسودات (13 جدولاً):
- **الجداول (13):** `discounts`, `quotations`, `quotation_lines`, `sale_drafts`, `sale_draft_lines`, `sale_orders`, `sale_order_lines`, `sale_line_serials`, `sale_payments`, `sale_returns`, `sale_return_lines`, `sale_return_line_serials`, `shipments`.
- **الخدمات البرمجية:**
  - `SaleService`:
    - إنشاء فواتير المبيعات الذري داخل DB Transaction.
    - فحص المخزون وخصمه عبر `StockService::recordOut` وتوثيق تكلفة البضاعة المباعة COGS.
    - إدارة دورة السيريال: التحقق من `in_stock`، وتحديثه بحالة `sold` عبر `SerialStateMachine` مع الاحتفاظ بـ `warehouse_id` (ADR-21) وحفظ تكلفة الشراء الفعلية في سطر السيريال.
    - قيد دفتر الأستاذ المساعد للعميل `contact_ledger_entries` (مدين بقيمة الفاتورة، دائن بالدفعات والمرتجعات).
    - تسجيل دفعات المبيعات وحذفها مع مزامنة `paid_amount` و `payment_status`.
    - إنشاء مرتجعات المبيعات وإعادة المخزون بتكلفة البيع الأصلية (ADR-17) لتجنب تشويه تكلفة COGS، ونقل حالة سيريالات الأجهزة إلى `returned` ثم إلى `in_stock` مع الاحتفاظ بتكلفتها الفعلية (ADR-14/ADR-16/ADR-24).
    - إنشاء وإدارة عروض الأسعار والمسودات وقوائم الخصومات.
- **الشاشات والواجهات (12 شاشة برمجية تفاعلية بـ Inertia + React):**
  - مبيعات: `Sales/Index`, `Sales/Create`, `Sales/Show` (مع دعم طباعة حرارية A4/80mm عبر `@media print`).
  - مرتجعات: `Sales/Returns/Index`, `Sales/Returns/Create`, `Sales/Returns/Show`.
  - عروض الأسعار: `Sales/Quotations/Index`, `Sales/Quotations/Create`, `Sales/Quotations/Show`.
  - المسودات: `Sales/Drafts/Index`, `Sales/Drafts/Create`.
  - الخصومات: `Sales/Discounts`.
- **إقرار وتصريح محاسبي صريح:**
  > [!IMPORTANT]
  > **تنبيه محاسبي:** تماماً كالمرحلة ج1، المرحلة ج2 مسجلة بدفتر الأستاذ المساعد للعملاء `contact_ledger_entries`، ولم ترتبط بعد بدفتر الأستاذ العام وقيود اليومية `journal_entries` وحساب الإيرادات وتكلفة البضاعة المباعة (التي تبدأ في المرحلة د).

---

## 4. تصنيف الشاشات والواجهات (بحسب قاعدة الصدق والأمانة الهندسية)

### 4.1 شاشات المنتجات (React 19 + Inertia):
- **الحالة:** **مختبرة من جهة الخادم (Server-Side Tested) — الواجهة بلا اختبارات آلية (No Client-Side / E2E Tests).**
- **الشاشات المنفذة (8 شاشات):**
  1. `resources/js/Pages/Products/Index.jsx` (قائمة المنتجات مع الفلاتر ونافذة الاستعلام السريع وتفعيل/تعطيل وحذف المنتج).
  2. `resources/js/Pages/Products/Create.jsx` (إضافة منتج عادي / متغير / خدمة مع الأسعار والسمات).
  3. `resources/js/Pages/Products/Edit.jsx` (تعديل المنتج مع حماية قفل نوع التتبع عند وجود حركات).
  4. `resources/js/Pages/Products/Show.jsx` (عرض تفاصيل المنتج ومخزونه وتاريخ سيريالاته).
  5. `resources/js/Pages/Products/Serials.jsx` (شاشة تتبع الأرقام التسلسلية وسجل أحداثها وإجراء الانتقالات).
  6. `resources/js/Pages/Products/Categories.jsx` (إدارة التصنيفات وشجرتها الهرمية).
  7. `resources/js/Pages/Products/Brands.jsx` (إدارة العلامات التجارية).
  8. `resources/js/Pages/Products/Units.jsx` (إدارة الوحدات ومعاملات التحويل).
  9. `resources/js/Pages/Products/Warranties.jsx` (إدارة فترات وشروط الضمان).
- **التغطية:** مغطاة بالكامل بـ 33 اختبار Feature (`ProductScreensTest`) تفحص مسارات الـ HTTP، الاستجابات، صلاحيات RBAC، وقواعد FormRequests. واجهة المستخدم لم تُختبر باختبارات متصفح آلية (Playwright/Cypress غير مبنية).

### 4.2 لوحة التحكم وشاشات الموديول:
- `Dashboard.jsx`: الأرقام الوهمية محذوفة وتعيد 0، مختبرة من جهة الخادم (200 OK للمدير). الواجهة بلا اختبارات آلية.
- `ModuleView.jsx`: واجهة عرض موحدة لباقي البنود، مختبرة من جهة المسارات (200 للمفعل و404 للمعطل).

### 4.3 واجهات المخزون — الدفعة 1 (React + Inertia — **مكتملة في هذه الجلسة**):

> [!IMPORTANT]  
> **قاعدة الصدق:** الشاشات التالية مختبرة من جهة الخادم فقط عبر Feature Tests (HTTP 200/403 + RBAC + منطق العمل). لا تتوفر اختبارات متصفح آلية (Playwright/Cypress/E2E) — واجهة React بلا اختبارات عميل آلية.

**الشاشات المنفذة (16 شاشة React في 6 مجموعات):**

1. **بضاعة أول المدة** (`/inventory/opening-stock*`):
   - `Index.jsx`, `Create.jsx`, `Show.jsx` + `OpeningStockController` + `StoreOpeningStockRequest`
2. **أذن إضافة** (`/inventory/vouchers/receiving*`):
   - `ReceivingIndex.jsx`, `ReceivingCreate.jsx`, `ReceivingShow.jsx` + `StockVoucherController::receivingStore` + `StoreStockVoucherRequest`
3. **أذن صرف** (`/inventory/vouchers/delivery*`):
   - `DeliveryIndex.jsx`, `DeliveryCreate.jsx`, `DeliveryShow.jsx` + `StockVoucherController::deliveryStore`
4. **تحويل مخزون** (`/inventory/transfers*`):
   - `Transfers/Index.jsx`, `Create.jsx`, `Show.jsx` + `InventoryTransferController` + `StoreInventoryTransferRequest`
5. **المخزون التالف** (`/inventory/damaged*`):
   - `Damaged/Index.jsx`, `Create.jsx`, `Show.jsx` + `DamagedStockController` + `StoreDamagedStockRequest`
6. **تقارير الجرد** (`/inventory/reports/*`):
   - `StocktakingCost.jsx`, `StocktakingSale.jsx`, `StocktakingNoPrice.jsx`, `SummaryReport.jsx` + `StocktakingReportController`

**تعديلات على كود الإنتاج:**
- إضافة `unit_id` لـ `InventoryTransferLine::create()` في `InventoryTransferController` (كان يفشل بـ DB error).
- تغيير `auto_post` الافتراضي من `true` إلى `false` في `DamagedStockController::store()` للسماح بالترحيل المنفصل.

### 4.4 واجهات جهات التعامل — الدفعة 2 (React + Inertia — **مكتملة في هذه الجلسة**):

> [!IMPORTANT]  
> **قاعدة الصدق:** الشاشات التالية مختبرة من جهة الخادم عبر 10 اختبارات Feature (`ContactScreensTest`) بنسبة نجاح 100% (HTTP 200/403 + RBAC + التحقق + دورة الحياة المالية للـ Sub-ledger).

**الشاشات المنفذة (10 شاشات React في 4 مجموعات):**

1. **الموردين** (`/contacts/suppliers*`):
   - `Suppliers/Index.jsx`: قائمة الموردين مع البحث، فلترة المجموعات والحالة، عرض الأرصدة المستحقة وإحصائيات سريعة.
   - `Suppliers/Create.jsx`: نموذج إضافة مورد مع التوليد التلقائي للكود `SUP-`، وتسجيل الرصيد الافتتاحي فوراً في الـ Sub-ledger.
   - `Suppliers/Edit.jsx`: نموذج تعديل بيانات المورد والاتصال وسقف الائتمان.
   - `Suppliers/Show.jsx`: الملف المالي الشامل للمورد (الرصيد المستحق، إجمالي المشتريات، إجمالي المدفوعات، آخر فواتير الشراء، ومعاينة كشف الحساب).
2. **العملاء** (`/contacts/customers*`):
   - `Customers/Index.jsx`: قائمة العملاء مع البحث، الفلترة بالمجموعات وأسعار البيع، وعرض المديونيات المستحقة.
   - `Customers/Create.jsx`: نموذج إضافة عميل مع كود `CUS-` وسقف الائتمان والرصيد الافتتاحي.
   - `Customers/Edit.jsx`: تعديل بيانات العميل والإعدادات المالية.
   - `Customers/Show.jsx`: الملف المالي للعميل وسقف الائتمان والمتاح منه.
3. **مجموعات جهات التعامل** (`/contacts/customer-groups*`):
   - `Groups/Index.jsx`: إدارة المجموعات، نسب الخصم التلقائية، وفئات أسعار البيع، مع نافذة مشروطة (Modal) للإضافة والتعديل.
4. **كشف الحساب التفصيلي** (`/contacts/{contact}/ledger`):
   - `Ledger/Show.jsx`: كشف حساب شامل (Statement of Account) مع فلترة الفترة الزمنية (من / إلى)، حساب رصيد ما قبل الفترة التلقائي، رصيد تراكمي لكل حركة، وإمكانية الطباعة المباشرة (`@media print`).

### 4.5 واجهة نقطة البيع السريعة (POS Terminal — React + Inertia — **مكتملة ومختبرة**):

> [!IMPORTANT]  
> **قاعدة الصدق والأمانة الهندسية:** شاشة نقطة البيع تم تحويلها من مجرد شاشة فتح جلسة إلى **محطة بيع كاشير كاملة وسريعة (POS Terminal)**، ومغطاة بـ 20 اختبار Feature خادمي بنسبة نجاح 100% (`PosScreensTest` و `PosCheckoutTest`) تؤكد دقة العمليات وحسابات المخزون والسيريالات والدفع المتعدد.

**الميزات والوظائف المنفذة بالكامل:**
1. **محرك المسح والإدخال السريع:** دعم مسح الباركود، أو السيريال/IMEI المباشر، أو البحث بالاسم والـ SKU مع الإضافة التلقائية للسلة.
2. **شريط التصنيفات التفاعلي:** تصفية المنتجات حسب الأقسام والتصنيفات وعرض عدد المنتجات.
3. **شبكة بطاقات المنتجات:** عرض الأسعار والوحدات، وحالة توفر المخزون في مستودع الجلسة حصراً، وتمييز أجهزة السيريال بعدد الأجهزة المتوفرة.
4. **سلة الكاشير المباشرة:** تعديل الكميات والأسعار (مع حماية الحد الأدنى لسعر البيع)، الخصومات على مستوى السطر والفاتورة (مع التحقق من صلاحية `pos.discount`).
5. **نافذة تحديد السيريال/IMEI للأجهزة:** فلترة السيريالات المتوفرة (`in_stock`) داخل مستودع الجلسة واشتراط تطابق عدد السيريالات المحددة مع كمية السطر.
6. **محدد العميل الذكي:** خيار العميل الافتراضي (عميل نقدي عام Walk-in)، أو اختيار عميل مسجل مع عرض رصيده وسقف ائتمانه.
7. **نافذة الدفع المتعدد والتجزئة (Multi-Payment Modal):** دعم الدفع المجزأ (نقدي، مدى/شبكة، تحويل، آجل)، واشتراط تحديد عميل والتحقق من `credit_limit` عند البيع الآجل.
8. **الفئات النقدية السريعة واحتساب الباقي:** أزرار (المطابق، 50، 100، 200، 500 ر.س) مع احتساب فوري للباقي للعميل (Change Due).
9. **حماية عدم التكرار:** توليد مفتاح فريد `idempotency_key` لكل عملية بيع لمنع تكرار الفواتير عند النقر المزدوج.
10. **إيصال حراري متوافق (80mm Thermal Receipt):** نافذة معاينة وطباعة الإيصال فور اعتماد الفاتورة بتنسيق حراري مخصص يشمل بيانات المنشأة، الضريبة، الباركود، تفاصيل الأجهزة وأرقام السيريال.
11. **اختصارات لوحة المفاتيح:**
    - `F1`: بدء فاتورة جديدة ومسح السلة.
    - `F2`: فتح نافذة الدفع والتسوية.
    - `F3`: التركيز المباشر على حقل مسح الباركود.
    - `Esc`: إغلاق النوافذ النشطة.

---

## 5. القائمة والمسارات

| البند | الحالة |
|---|---|
| 23 وحدة رئيسية في `menu.config.js` | مكتملة ومطابقة للمرجع الأصلي حرفياً |
| القوائم الفرعية لجميع الوحدات | مكتملة ومطابقة 100% بالأعداد والترتيب |
| 7 وحدات معطلة (`enabled: false`) | تصنيع, صيانة, مقاولات, CRM, شؤون العاملين, مراكز التكلفة, صرف بضاعة على مراكز التكلفة (تعيد 404) |
| المسارات في `routes/web.php` | بلا تكرار وبلا أخطاء |

---

## 6. النتائج الحرفية للاختبارات والبناء

### 6.1 مخرجات `php artisan test` الحرفية:

```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                            0.02s  

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response                                                                9.23s  

   PASS  Tests\Feature\MenuNavigationTest
  ✓ menu config has exact 23 top level modules in original order                                                 0.23s  
  ✓ submenus exact item counts                                                                                   0.06s  
  ✓ submenus exact labels and order match literal requirements                                                   0.06s  
  ✓ no duplicate keys and no duplicate hrefs                                                                     0.09s  
  ✓ disabled modules and items have enabled false                                                                0.06s  
  ✓ all enabled hrefs return http 200 for admin                                                                  1.06s  
  ✓ disabled modules and items return 404                                                                        0.11s  
  ✓ menu permission filtering logic                                                                              0.18s  

   PASS  Tests\Feature\PhaseA\AdminRolePermissionsTest
  ✓ admin role has all permissions and admin user is configured                                                  0.91s  

   PASS  Tests\Feature\PhaseA\BranchIsolationTest
  ✓ branch1 user can only see branch1 records                                                                    0.15s  
  ✓ branch2 user can only see branch2 records                                                                    0.11s  
  ✓ admin user can see records from all branches                                                                 0.10s  

   PASS  Tests\Feature\PhaseA\CashierPermissionTest
  ✓ cashier has limited permissions and cannot access user management                                            1.00s  

   PASS  Tests\Feature\PhaseA\ChartOfAccountsStabilizationTest
  ✓ system accounts exist after seeding with correct flags                                                       0.16s  
  ✓ current balance column does not exist in accounts table                                                      0.06s  
  ✓ prevent duplicate account code                                                                               0.07s  
  ✓ prevent self parenting and circular loops                                                                    0.06s  
  ✓ prevent circular descendant loop                                                                             0.05s  
  ✓ prevent deleting account with children                                                                       0.07s  
  ✓ prevent deleting system account                                                                              0.05s  
  ✓ prevent modifying code of system account                                                                     0.05s  

   PASS  Tests\Feature\PhaseA\DocumentSequenceTest
  ✓ generates sequential padded numbers                                                                          0.07s  
  ✓ sequence does not duplicate under simulated concurrent requests                                              0.14s  
  ✓ sequences are isolated by branch fiscal year and doc type                                                    0.07s  

   PASS  Tests\Feature\PhaseA\FiscalYearDocumentProtectionTest
  ✓ can toggle fiscal year status                                                                                0.06s  
  ✓ can create document in open fiscal year                                                                      0.07s  
  ✓ cannot create document in closed fiscal year                                                                 0.06s  

   PASS  Tests\Feature\PhaseA\MigrationFreshRollbackTest
  ✓ migrations can run fresh and rollback without errors                                                        16.58s  

   PASS  Tests\Feature\PhaseA\PosSessionTest
  ✓ cashier cannot open new session before closing previous                                                      8.17s  
  ✓ cashier can open new session after closing previous                                                          0.08s  

   PASS  Tests\Feature\PhaseA\WarehouseDefaultTest
  ✓ only one default warehouse per branch                                                                        0.07s  
  ✓ default warehouses in different branches do not interfere                                                    0.22s  

   PASS  Tests\Feature\PhaseB1\ProductCatalogTest
  ✓ prevent duplicate product sku                                                                                0.10s  
  ✓ prevent duplicate product variation sku                                                                      0.11s  
  ✓ prevent self parenting in product categories                                                                 0.06s  
  ✓ prevent circular loop in product categories                                                                  0.05s  
  ✓ category hierarchy validation rule                                                                           0.05s  
  ✓ variable product requires variation exception                                                                0.05s  
  ✓ prevent duplicate product price group price with null variation                                              0.06s  

   PASS  Tests\Feature\PhaseB1\ProductScreensTest
  ✓ products index returns 200 for admin                                                                         0.10s  
  ✓ products index returns 403 without permission                                                                0.06s  
  ✓ products create page returns 200 for admin                                                                   0.08s  
  ✓ products create page returns 403 without permission                                                          0.06s  
  ✓ store product creates record                                                                                 0.08s  
  ✓ store product rejects duplicate sku                                                                          0.08s  
  ✓ edit product page returns 200                                                                                0.09s  
  ✓ edit product returns 403 without permission                                                                  0.08s  
  ✓ show product page returns 200                                                                                0.09s  
  ✓ update tracking type blocked after serials exist                                                             0.10s  
  ✓ toggle active flips product status                                                                           0.08s  
  ✓ toggle active returns 403 without permission                                                                 0.07s  
  ✓ serials index returns 200                                                                                    0.09s  
  ✓ serials index returns 403 without permission                                                                 0.07s  
  ✓ categories index returns 200                                                                                 0.08s  
  ✓ categories index returns 403 without permission                                                              0.06s  
  ✓ store category creates record                                                                                0.06s  
  ✓ store category fails without name                                                                            0.06s  
  ✓ update category                                                                                              0.06s  
  ✓ delete category without products                                                                             0.30s  
  ✓ delete category with products fails                                                                          2.61s  
  ✓ brands index returns 200                                                                                     0.19s  
  ✓ store brand creates record                                                                                   0.10s  
  ✓ delete brand with products fails                                                                             1.46s  
  ✓ units index returns 200                                                                                      0.07s  
  ✓ store unit creates record                                                                                    0.07s  
  ✓ store unit with conversion                                                                                   0.07s  
  ✓ delete unit with products fails                                                                              0.97s  
  ✓ warranties index returns 200                                                                                 0.08s  
  ✓ store warranty creates record                                                                                0.07s  
  ✓ delete warranty with products fails                                                                          1.32s  
  ✓ quick query returns json                                                                                     0.10s  
  ✓ quick query returns 403 without permission                                                                   0.06s  

   PASS  Tests\Feature\PhaseB1\ProductSerialTest
  ✓ prevent duplicate serial number                                                                              0.11s  
  ✓ prevent duplicate imei1 but accept multiple nulls                                                            0.07s  
  ✓ prevent duplicate imei2 but accept multiple nulls                                                            0.08s  
  ✓ sold serial preserves last warehouse id                                                                      0.09s  

   PASS  Tests\Feature\PhaseB1\SerialStateMachineTest
  ✓ all allowed transitions succeed and write events                                                             0.14s  
  ✓ disallowed direct transition returned to sold is forbidden                                                   0.08s  
  ✓ disallowed transition in stock to returned is forbidden                                                      0.07s  
  ✓ disallowed transition sold to in stock directly is forbidden                                                 0.09s  
  ✓ returned to supplier is terminal and cannot transition                                                       0.08s  
  ✓ damaged to in stock without adjustment is forbidden                                                          0.07s  
  ✓ returned to in stock without permission is forbidden                                                         0.10s  
  ✓ serial events are immutable                                                                                  0.09s  
  ✓ serial events database triggers block direct db update and delete                                            0.12s  
  ✓ simulated concurrent transitions only one succeeds                                                           0.10s  

   PASS  Tests\Feature\PhaseB2\InventoryTransferTest
  ✓ transfer lifecycle and adr25 cost inheritance without changing source avg cost                               0.24s  
  ✓ serial transfer transitions and single movement                                                              0.23s  
  ✓ transfer atomic rollback on midway failure                                                                   0.62s  

   PASS  Tests\Feature\PhaseB2\StockAdjustmentAndDamagedTest
  ✓ opening stock posting                                                                                        0.13s  
  ✓ damaged stock deduction and serial status                                                                    0.11s  
  ✓ rehabilitating damaged serial to in stock via approved stock adjustment                                      0.10s  

   PASS  Tests\Feature\PhaseB2\StockReconciliationTest
  ✓ reconciliation is clean after normal stock operations                                                        0.14s  
  ✓ detection of artificial stock movement discrepancy                                                           0.12s  
  ✓ detection of serial stock discrepancy                                                                        0.10s  

   PASS  Tests\Feature\PhaseB2\StockServiceTest
  ✓ weighted average cost calculation                                                                            0.11s  
  ✓ negative stock is strictly prevented                                                                         0.10s  
  ✓ single movement per serial device                                                                            0.13s  
  ✓ stock movement cannot be updated or deleted via eloquent                                                     0.13s  
  ✓ stock movement cannot be updated or deleted via direct db triggers                                           0.17s  
  ✓ null variation id does not duplicate stock balance                                                           0.15s  

   PASS  Tests\Feature\PhaseC1\ContactTest
  ✓ prevent duplicate contact code                                                                               0.71s  
  ✓ null email accepted multiple times                                                                           0.64s  
  ✓ is supplier and is customer helpers                                                                          0.61s  
  ✓ contact credit limit stored correctly                                                                        0.61s  
  ✓ contact belongs to group                                                                                     0.62s  
  ✓ contact balance computed from ledger entries                                                                 0.62s  
  ✓ contact soft delete                                                                                          0.64s  

   PASS  Tests\Feature\PhaseC1\PurchaseOrderTest
  ✓ create purchase order for regular product                                                                    0.13s  
  ✓ receive purchase order updates stock for regular product                                                     0.11s  
  ✓ receive serial product transitions serial to in stock                                                        0.15s  
  ✓ receiving already received order throws exception                                                            0.10s  
  ✓ record payment updates paid amount and status                                                                0.10s  
  ✓ purchase return reduces stock for regular product                                                            0.13s  
  ✓ purchase return serial transitions to returned to supplier                                                   0.13s  
  ✓ serial count mismatch throws exception                                                                       0.10s  
  ✓ weighted average cost after two purchases via service                                                        0.13s  
  ✓ credit purchase writes contact ledger and payment and return reduce it                                       0.24s  
  ✓ paid amount equals sum payments after two payments and one deletion                                          0.19s  
  ✓ prevent returning more than purchased and previously returned                                                0.18s  
  ✓ prevent duplicate serial or imei across two purchase invoices                                                0.15s  
  ✓ purchase return serial uses actual cost price in return serials and movement                                 0.14s  
  ✓ branch isolation and closed fiscal year protection for purchases                                             0.10s  

  Tests:    183 passed (1257 assertions)
  Duration: 108.32s
```

### 6.2 مخرجات `npm run build` الحرفية:

```text
✓ 129 modules transformed.
rendering chunks...
computing gzip size...
✓ built in 14.12s
bootstrap/ssr/ssr.js  462.66 kB
✓ built in 15.65s
```

---

## 7. الخطة القادمة: المرحلة د (وفق DB_SCHEMA.md v3 حصراً)

المخطط الهيكلي المعتمد نصاً وحصراً في وثيقة `docs/DB_SCHEMA.md v3` دون أي جداول خارجة عنها:

### المرحلة د — القيود والشيكات والبنوك (12 جدولاً):
1. `accounts` (دليل الحسابات الشجري - مُثبَّت في المرحلة أ ويرتبط بالقيود).
2. `journal_entries` (سجل قيود اليومية العامة Polymorphic).
3. `journal_lines` (أسطر القيود اليومية مدين/دائن مع فحص التوازن).
4. `vouchers` (السندات المالية: صرف وقبض).
5. `checks` (الشيكات الصادرة والواردة).
6. `check_transactions` (حركات ومراحل تتبع الشيكات: مقاصة، صرف، ارتداد).
7. `bank_transfers` (التحويلات بين الحسابات البنكية).
8. `expense_categories` (تصنيفات المصاريف).
9. `expenses` (سندات ومصروفات المنشأة).
10. `notification_templates` (نماذج الإشعارات).
11. `settings` (إعدادات النظام العامة).
12. `activity_logs` (سجل تتبع نشاطات النظام والعمليات الحساسة).

*(ملاحظة: الجداول المستقبلية غير المنفذة: 7 جداول + الجداول المؤجلة صراحة ADR-10/13: 3 جداول).*

---

## 8. سجل التغييرات (Changelog)

| التاريخ | ما تم إنجازه | الملفات الرئيسية | نتيجة الاختبارات والبناء |
|---|---|---|---|
| 2026-10-20 | تجهيز مشروع Laravel 12، ضبط MySQL ERP_Accounting_db، توليد المفتاح. | `.env`, `composer.json`, `migrations` | تم التحقق يدوياً |
| 2026-10-21 | تثبيت Inertia.js وReact 19 وLucide Icons، قالب Blade بـ RTL وخط Cairo. | `package.json`, `vite.config.js`, `app.blade.php`, `app.jsx` | `npm run build` ناجح |
| 2026-10-21 | إنشاء ملفات التوثيق (`CLAUDE.md`, `PROGRESS.md`, `DECISIONS.md`). | `CLAUDE.md`, `docs/*` | وثائق فقط |
| 2026-10-21 | `menu.config.js` + `AppLayout.jsx` + `ModuleView.jsx` + مسارات routes + 8 اختبارات. | `menu.config.js`, `AppLayout.jsx`, `ModuleView.jsx`, `web.php` | 10 passed (297 assertions) |
| 2026-10-21 | المرحلة أ كاملة: 14 جدولاً + Spatie RBAC، النماذج، والمصانع، وعزل الفروع. | `migrations/*`, `app/Models/*`, `database/factories/*`, `PhaseASeeder.php` | 25 passed (352 assertions) |
| 2026-10-21 | مرحلة التثبيت: حذف `current_balance`، تحديث دليل الحسابات، FormRequests، الخطوط >= 14px. | `Account.php`, `*Request.php`, `AccountController.php`, `DashboardController.php`, `Dashboard.jsx` | 33 passed (411 assertions) |
| 2026-10-22 | المرحلة ب1 كاملة: 9 جداول (المنتجات، المتغيرات، الأسعار مع `variation_key`، السيريال، سجل الأحداث غير القابل للتعديل)، `SerialStateMachine`، حماية التصنيفات، حماية المنتجات المتغيرة، صلاحيات `serials.accept_return`. | `migrations 010001-010009`, `app/Models/*`, `SerialStateMachine.php`, `app/Rules/*` | 53 passed (454 assertions) |
| 2026-10-22 | استكمال ب1: حماية `serial_events` بترجرز MySQL واختبار انتقالين متزامنين بنجاح واحد فقط. | `migration_010010`, `SerialStateMachineTest.php` | 55 passed (459 assertions) |
| 2026-10-22 | المرحلة ب2 كاملة: 10 جداول مخزنية + Triggers لمنع تعديل/حذف `stock_movements`، نماذج ومصانع، `StockService` (متوسط مرجح، منع السالب، حركة لكل سيريال، `lockForUpdate`)، خدمات التحويل والتسوية والتالف وأول المدة، أمر التطابق بـ (`<=>`) `stock:reconcile`. | `migrations 020001-020011`, `app/Models/*`, `app/Services/*`, `app/Console/Commands/*` | 70 passed (529 assertions) |
| 2026-10-22 | شاشات المنتجات (React 19 + Inertia): 8 شاشات تفاعلية، وحدات التحكم، طلبات التحقق FormRequests، نافذة الاستعلام السريع، حماية `tracking_type` بعد حركات المخزون والسيريالات، و 33 اختبار جديد لشاشات المنتجات. | `resources/js/Pages/Products/*`, `app/Http/Controllers/*Product*`, `app/Http/Requests/*Product*`, `ProductScreensTest.php` | 103 passed (616 assertions) |
| 2026-10-22 | إصلاح انهيار جلسات المتصفح المحلية (`Call to a member function can() on null`) عبر وسيط `AutoLoginInDev` وتعميم المعامل الآمن `?->can(...)`، وتحديث وثيقة `PROGRESS.md` وفق قاعدة الصدق وتفصيل الاختبارات بالعد الفعلي وتثبيت جداول المرحلتين ج ود. | `AutoLoginInDev.php`, `bootstrap/app.php`, `*Controller.php`, `docs/PROGRESS.md` | 103 passed (616 assertions) + Vite build ناجح |
| 2026-10-22 | إنجاز المرحلة ج1 بالكامل: 10 جداول (جهات التعامل، دفتر الأستاذ المساعد Sub-ledger، أوامر وفواتير الشراء، أسطر الشراء، سيريالات المشتريات، دفعات المشتريات، مرتجع المشتريات، أسطر وسيريالات المرتجع مع تكلفة الجهاز المستردة ADR-14/16)، ونماذج Eloquent، والمصانع، وخدمة PurchaseService، وتصحيح حالات السيريال، و15 اختبار Feature شامل. | `migrations 030001-030010`, `app/Models/*`, `PurchaseService.php`, `ContactTest.php`, `PurchaseOrderTest.php` | 118 passed (663 assertions) + Vite build ناجح |
| 2026-10-23 | سد ثغرات اختبارات ج1 السبع: المتوسط المرجح التلقائي بعد شراءين عبر PurchaseService، كتابة وخفض contact_ledger_entry عند الشراء الآجل والدفعة والمرتجع، دقة مجموع المدفوعات paid_amount بعد إضافة وحذف دفعات، منع تجاوز كمية المرتجع، منع تكرار السيريال أو IMEI عبر الفواتير، مرتجع السيريال بتكلفة الجهاز الفعلية المسجلة، عزل الفروع وحماية السنة المالية المغلقة، وإصلاح تهيئة subtotal تلقائياً في PurchaseOrder دون المساس بالاختبارات. | `PurchaseOrderTest.php`, `app/Models/PurchaseOrder.php`, `docs/PROGRESS.md` | 125 passed (696 assertions) + خلو تام من الأخطاء |
| 2026-10-23 | واجهات المخزون (الدفعة 1): 16 شاشة React تفاعلية (بضاعة أول المدة، أذونات الإضافة والصرف، التحويلات، التالف، وتقارير الجرد الأربعة)، و 6 اختبارات Feature شاملة لصلاحيات RBAC وتدفقات العمليات وعزل الفروع. | `resources/js/Pages/Inventory/*`, `InventoryScreensTest.php` | 131 passed (732 assertions) + Vite build ناجح |
| 2026-10-24 | واجهات جهات التعامل والمشتريات (الدفعة 2): 10 شاشات للموردين والعملاء وكشف الحساب ومجموعات جهات التعامل، مع 10 اختبارات شاملة للـ Sub-ledger. وفواتير المشتريات والمرتجعات والتقارير مع 10 اختبارات إضافية. | `resources/js/Pages/Contacts/*`, `resources/js/Pages/Purchases/*`, `ContactScreensTest.php`, `PurchaseScreensTest.php` | 155 passed (1045 assertions) + Vite build ناجح |
| 2026-10-24 | المرحلة ج2 (المبيعات والمسودات وعروض الأسعار والخصومات): 13 جدولاً، نماذج ومصانع، خدمة SaleService، 12 شاشة React تفاعلية، وسد الثغرات المعلقة (عزل الفروع، إغلاق السنة المالية، استجابات نقص المخزون Inertia/JSON، ومزامنة الدفعات بعد الحذف، واختبار ADR-20)، مع 28 اختبار Feature شامل. | `migrations 040001-040013`, `SaleService.php`, `resources/js/Pages/Sales/*`, `SaleOrderTest.php`, `SaleScreensTest.php` | 183 passed (1257 assertions) + Vite build ناجح |
| 2026-10-26 | الدفعات 1 إلى 6 من موديول المنتجات: مجموعات أسعار البيع كاملة، توسعة أعمدة جدول المنتجات ومواقع الرفوف، شاشة المنتجات الرئيسية بفلاترها والطباعة والتصدير، شاشة قوالب التباينات مع القيم المرتبطة، وشاشة طباعة الملصقات والباركود SVG بـ 7 مقاسات قياسية، وتعزيز بضاعة أول المدة بالبحث السريع والباركود. | `SellingPriceGroupController.php`, `VariationTemplateController.php`, `PrintLabels.jsx`, `SellingPriceGroups.jsx`, `Variations.jsx`, `migrations/*` | جميع اختبارات PhaseB1 و PhaseB2 ناجحة 100% |
| 2026-10-27 | الدفعة 7 وإتمام موديول المنتجات 100%: بناء `ProductImportController` بـ 13 مساراً معتمداً، شاشة استيراد المنتجات والسيريالات `Import.jsx` بجدول إرشادات متكامل لـ 43 حقلاً وبانرات الباركود والسيريال، شاشة تحديث الأسعار `UpdatePrice.jsx` مع تصدير الأسعار وتطبيق التحديث والإرشادات الأربعة، شاشة استيراد المخزون الافتتاحي `ImportOpeningStock.jsx` بالأعمدة الستة وتثبيت السندات، وتغطية شاملة بـ 16 اختبار Feature بـ 81 تأكيداً ناجحاً بنسبة 100% (إجمالي 137 اختبار PhaseB ناجح بـ 625 تأكيداً). | `ProductImportController.php`, `Products/Import.jsx`, `Products/UpdatePrice.jsx`, `Products/ImportOpeningStock.jsx`, `ProductImportTest.php`, `docs/screens/products-gap.md` | 16/16 passed (81 assertions) في اختبار الاستيراد، و 137/137 passed (625 assertions) في PhaseB |

| 2026-11-30 | المرحلة D2 (ربط العمليات التشغيلية بالمحاسبة): إنشاء `AccountingService` و`MissingAccountException`، إضافة `entry_subtype` مع فهرس فريد لمنع تكرار القيود (`uq_je_journalable_subtype`)، ربط فواتير البيع (إيراد + COGS مع توزيع الخصم العام والشحن)، فواتير الشراء عند الاستلام، مرتجع البيع والشراء، تسوية المخزون، الرصيد الافتتاحي، التالف، دفعات العملاء والموردين، وعكس القيود تلقائياً عند حذف الدفعة عبر `JournalService::reverse()`، بالإضافة إلى 15 اختبار Feature شاملاً لاختبار التطابق (Invariant) مع `stock_balances`. | `AccountingService.php`, `MissingAccountException.php`, `SaleService.php`, `PurchaseService.php`, `StockAdjustmentService.php`, `OpeningStockService.php`, `DamagedStockService.php`, `JournalService.php`, `tests/Feature/PhaseD2/*` | 555 passed (3791 assertions) — 0 failed |


- **Settings Module — Phase 1A & 1B:** بدء تنفيذ البنية الأساسية لموديول الإعدادات (`settings` table، `Setting` model، `SettingsService` مع عزل `business_id` والـ Caching).

- **Settings Module — Phase 1C:** تنفيذ تبويب «النشاط» (الشاشة 12) في `Settings/Business.jsx` و `SettingsController` مع رفع الشعار وربط `SettingsService` (`5 passed`).

- **Settings Module — Phase 1D:** استكمال إدارة الفروع (الشاشتان 1 و 2) في `Settings/Branches.jsx` و `SettingsController` (بحث، تعديل، تفعيل/تعطيل، عزل `business_id`) (`4 passed`).

- **Settings Module — Phase 1E:** تنفيذ إعدادات الفاتورة الخاصة بالفرع (الشاشة 3) بجدول `branch_invoice_settings` (ADR-63) وواجهة `BranchInvoiceSettings.jsx` (`5 passed`).

- **Settings Module — Phase 1F:** تنفيذ إعدادات ترقيم الفواتير (الشاشة 4) على `document_sequences` و `DocumentSequenceService` في `Settings/Invoices.jsx` و `SettingsController` (`3 passed`).

- **Settings Module — Batches 1, 2, 3:** إغلاق الشاشات المتبقية (5، 6، 8، 9، 10، 13–25، 27) مع تشفير الأسرار واختبارات `SettingsBatchesTest` (`2 passed`)، وبناء `npm run build` بنجاح.

- **Demo Environment:** إنشاء `DemoEnvironmentSeeder` (الشركة، 7 مستخدمين بأدوار مختلفة، 20 عميلاً، 10 موردين، 40 صنفاً، وأرصدة افتتاحية مرحّلة عبر `OpeningStockService`) وتوثيقها في `docs/DEMO_ENVIRONMENT.md`.

- **ZATCA Phase 2 — المرحلة 1 (Database & Models V3):** تنفيذ جداول `zatca_egs_units`, `zatca_egs_certificates`, `zatca_documents` وتوسيع `taxes` (`ADR-65`) مع `ZatcaPhase2SchemaTest` (`6 passed`) و `ZakatModuleTest` (`5 passed`).

- **ZATCA Phase 2 — المرحلة 2 (Cryptography & Onboarding | ADR-66):** تنفيذ `config/zatca.php`، و`ZatcaCsrData`، و`ZatcaCryptoService` (`ECDSA secp256k1` + `SHA-256` + `OID 1.3.6.1.4.1.311.20.2` + `subjectAltName dirName` بترميز `UTF8String` حقيقي)، و`ZatcaApiClient`، و`ZatcaOnboardingService` (مراحل `Compliance CSID`، و`Compliance Checks`، و`Production CSID`، وتجديد الشهادة مع حفظ السجل السابق، وتشفير `private_key` و`csid` و`secret`، وحماية حالات `uncertain`)، مع نجاح `ZatcaPhase2CryptoOnboardingTest` + `ZatcaPhase2SchemaTest` + `ZakatModuleTest` (**22/22 اختباراً — 186 تأكيداً**).

- **ZATCA Phase 2 — المرحلة 3 (Invoice Generation, Hashing & Digital Signature | ADR-67):** تنفيذ الخدمات الثماني المستقلة (`ZatcaInvoiceDataMapper`, `ZatcaUblXmlBuilder`, `ZatcaXmlValidator`, `ZatcaCanonicalizationService`, `ZatcaInvoiceHashService`, `ZatcaChainService`, `ZatcaDigitalSignatureService`, `ZatcaQrCodeService` و`ZatcaCertificate` و`ZatcaInvoiceData`) لدعم الفواتير القياسية والمبسطة (`388`) وإشعارات الدائن (`381`) والمدين (`383`) وتصنيفات الضريبة (`S/Z/E/O`) وحساب `C14N11 + SHA-256` وسلسلة `ICV/PIH` الذرية وتوقيع `XAdES-EPES` والختم التشفيري و`QR Tags 1–9`، مع نجاح حزمة اختبارات المرحلة الثالثة كاملة (**17/17 اختباراً — 89 تأكيداً**).

- **ZATCA Phase 2 — المرحلة 4 (الأجزاء A–D: Clearance, Reporting & Router):** توسيع `config/zatca.php` و`ZatcaApiClient` و`ZatcaApiException`، وتنفيذ `ZatcaSubmissionSupport`، و`ZatcaClearanceService` (`/invoices/clearance/single`)، و`ZatcaReportingService` (`/invoices/reporting/single`)، و`ZatcaDocumentRouter` (التوجيه حسب التصنيف وإدارة حالات `uncertain`/`rejected`/`technical_failed` والمصالحة الآمنة)، مع نجاح `ZatcaStage4ClearanceReportingRouterTest` (**8/8 اختبارات — 57 تأكيداً**). (متوقف للمراجعة قبل تنفيذ E–H).
