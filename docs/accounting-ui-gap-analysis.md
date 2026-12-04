# تحليل الفجوات ومصفوفة تنفيذ واجهات الحسابات والمحاسبة والحسابات العامة

> **تاريخ الإعداد:** 2026-12-03  
> **النطاق:** تدقيق قراءة فقط (Read-Only Pre-Implementation Audit) لوحدات:
> 1. **الحسابات** (`accounts` — دليل الحسابات والتقارير المالية)
> 2. **المحاسبة** (`accounting` / `journal` — قيود اليومية ودفتر الأستاذ)
> 3. **الحسابات العامة والبنوك والخزينة** (`general-ledger` — السندات النقدية، الخزائن، البنوك والتحويلات، الشيكات وتقاريرها)
> **المرجع الوظيفي المعتمد لشاشات السندات والخزينة والبنوك والشيكات:** [`REFERENCE_GENERAL_LEDGER_AND_BANKING.md`](file:///d:/laravel%20projects/ERP_Accounting/docs/screens/REFERENCE_GENERAL_LEDGER_AND_BANKING.md)  
> **الحالة الأساسية قبل التنفيذ:** اكتمال **Batch 1: Accounting Core Stabilization** (`590` اختباراً ناجحاً / `4102` تأكيداً، وبناء `npx vite build` ناجح بـ `2690` وحدة).

---

## 1. ملخص تنفيذي لنتائج الفحص الفعلي

1. **شاشات الواجهة الحالية:**
   - الشاشة الوحيدة المبنية فعلياً هي [`Accounts/Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Accounts/Index.jsx)، لكنها ما زالت بتصميم **الوضع الداكن القديم** (`bg-slate-900`) بدلاً من الثيم الفاتح المعتمد (`Light Theme` / `ADR-45`)، وتقتصر على العرض الشجري والبحث والفلترة بالنوع وإضافة حساب فقط (`POST /accounts`)؛ ولا تعرض أرصدة الحسابات، ولا تحتوي أزرار تعديل أو حذف أو تفعيل/تعطيل.
   - بقية المسارات المفعّلة في الوحدات الثلاث (**4** مسارات فرعية تحت `/accounts/*`، و**3** مسارات تحت `/accounting*` و`/journal`، و**14** مساراً تحت `/general-ledger*`) تعرض جميعها الشاشة المؤقتة [`ModuleView.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/ModuleView.jsx).
2. **الجاهزية الخلفية (Backend) مقارنة بالجداول الفعلية:**
   - **جاهز أو شبه جاهز بدون أي Migrations:**
     - **دليل الحسابات:** جدول `accounts`، نموذج [`Account.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/Account.php)، طلبات [`StoreAccountRequest.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Requests/StoreAccountRequest.php) و[`UpdateAccountRequest.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Requests/UpdateAccountRequest.php)، ومتحكم [`AccountController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/AccountController.php) (توجد به دوال `update()` و`destroy()` بالفعل ولكن مساراتها غير مسجلة في `routes/web.php`).
     - **محرك القيود:** جداول `journal_entries` و`journal_lines` (مع القيود البرمجية و`Triggers` في MySQL لمنع تعديل/حذف القيود المرحّلة)، ونماذج [`JournalEntry.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/JournalEntry.php) و[`JournalLine.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/JournalLine.php)، وخدمة [`JournalService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/JournalService.php) (`create`, `post`, `reverse`, `accountBalance`, `trialBalance`)، و[`DocumentSequenceService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/DocumentSequenceService.php) (تدعم مسبقاً أنواع `journal_entry`, `voucher_payment`, `voucher_receipt`, `check`, `bank_transfer`).
     - **الخزائن والبنوك كبيانات أساسية:** جدولا `treasuries` و`bank_accounts` ونموذجا [`Treasury.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/Treasury.php) و[`BankAccount.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/BankAccount.php) موجودة ومزروعة في [`PhaseASeeder.php`](file:///d:/laravel%20projects/ERP_Accounting/database/seeders/PhaseASeeder.php)، لكن لا توجد لها أي شاشات CRUD أو مسارات مستقلة حالياً (إلا إنشاء خزينة افتراضية عند إضافة فرع في `SettingsController::storeBranch`).
   - **غير منفذ لا في Migrations ولا في Controllers/Services (موجود تصميماً في `DB_SCHEMA.md` فقط):**
     - `vouchers` (سندات القبض والصرف)
     - `bank_transfers` (التحويلات والإيداعات والسحوبات البنكية)
     - `checks` و`check_transactions` (الشيكات الواردة والصادرة وحركاتها)
     - *(وبالمثل `expenses` و`expense_categories` خارج نطاق هذه الدفعات لكنها مترابطة محاسبياً عند صرف المصروفات).*

---

## 2. الجرد الفعلي للملفات والمسارات والصلاحيات والاختبارات

### 2.1 المسارات الحالية في [`routes/web.php`](file:///d:/laravel%20projects/ERP_Accounting/routes/web.php)

| القسم | المسار | الاسم (`Route Name`) | المنفّذ حالياً | الصلاحية المفروضة بالمسار |
|---|---|---|---|---|
| الحسابات | `GET /accounts` | `accounts.index` | `AccountController@index` → `Accounts/Index` | `accounts.view` |
| الحسابات | `POST /accounts` | `accounts.store` | `AccountController@store` | `accounts.view` أو `accounting.view` |
| الحسابات | `GET /accounts/list` | `accounts.list` | `AccountController@index` → `Accounts/Index` | `accounts.view` |
| الحسابات | `GET /accounts/budget` | — | `ModuleView` (`accounts_budget`) | `accounts.budget.view` أو `accounts.view` |
| الحسابات | `GET /accounts/trial-balance` | — | `ModuleView` (`accounts_trial_balance`) | `accounts.trial_balance.view` أو `accounts.view` |
| الحسابات | `GET /accounts/cash-flow` | — | `ModuleView` (`accounts_cash_flow`) | `accounts.cash_flow.view` أو `accounts.view` |
| الحسابات | `GET /accounts/collected-invoices` | — | `ModuleView` (`accounts_collected_invoices`) | `accounts.collected_invoices.view` أو `accounts.view` |
| المحاسبة | `GET /accounting` | `accounting` | `ModuleView` (`accounting`) | `accounting.view` |
| المحاسبة | `GET /accounting/journals` | `accounting.journals` | `ModuleView` (`accounting_journals`) | `accounting.view` أو `journal.create` |
| المحاسبة | `GET /journal` | `journal` | `ModuleView` (`journal`) | `accounting.view` أو `journal.create` |
| الحسابات العامة | `GET /general-ledger` | `general_accounts` | `ModuleView` (`general_accounts`) | auth فقط (لا يفحص صلاحية بالمسار!) |
| الحسابات العامة | `GET /general-ledger/checks/report` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/checks/issued/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/checks/received/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/checks/transactions` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/checks/transactions-report` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/vouchers` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/vouchers/payment/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/vouchers/receipt/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/treasury/statement` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/bank-transfers` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/bank-transfers/deposit/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/bank-transfers/withdrawal/create` | — | `ModuleView` | auth فقط (فجوة حماية!) |
| الحسابات العامة | `GET /general-ledger/bank/statement` | — | `ModuleView` | auth فقط (فجوة حماية!) |

> **ملاحظة:** المسارات تحت `/cost-centers*` معطلة حالياً (`abort(404)`، والوحدتان 11 و12 `enabled: false` في `menu.config.js`) رغم وجود [`CostCenterController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/CostCenterController.php) و[`CostCenters/Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/CostCenters/Index.jsx). كما أن مساري `PUT /accounts/{account}` و`DELETE /accounts/{account}` غير مسجلين رغم جاهزية `AccountController::update()` و`destroy()`.

### 2.2 المكونات الخلفية الحالية (`Controllers`, `Services`, `Models`, `Requests`, `Support`)

| الطبقة | الملفات الموجودة فعلياً | الجاهزية والاستخدام |
|---|---|---|
| Controllers | [`AccountController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/AccountController.php) | `index`, `store`, `update`, `destroy` جاهزة؛ ينقصها تمرير الأرصدة وتفعيل/تعطيل الحساب ومسارات `PUT`/`DELETE` |
| Controllers (مساعد/مرجعي) | [`SettingsController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SettingsController.php)، [`SalesReportController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SalesReportController.php)، [`DashboardController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/DashboardController.php) | `SettingsController::storeBranch` ينشئ خزينة افتراضية؛ `SalesReportController::salesPaymentReport` يقرأ `sale_payments` |
| Services | [`JournalService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/JournalService.php)، [`AccountingService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/AccountingService.php)، [`DocumentSequenceService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/DocumentSequenceService.php)، [`DashboardService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/DashboardService.php) | محرك القيود والترقيم والحسابات النظامية جاهز ومحصّن (Batch 1). لا توجد خدمات للسندات أو الشيكات أو التحويلات البنكية بعد |
| Models | [`Account.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/Account.php)، [`JournalEntry.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/JournalEntry.php)، [`JournalLine.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/JournalLine.php)، [`Treasury.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/Treasury.php)، [`BankAccount.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/BankAccount.php)، [`PaymentMethod.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/PaymentMethod.php)، [`FiscalYear.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/FiscalYear.php)، [`CostCenter.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/CostCenter.php) | `JournalEntry` يطبق `BelongsToBranch`؛ بينما `Treasury` و`BankAccount` لا تطبقان `BelongsToBranch` ويجب فلترتهما فرعياً في المتحكمات |
| Support & Seeders | [`AccountCodes.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Support/AccountCodes.php)، [`ChartOfAccountsSeeder.php`](file:///d:/laravel%20projects/ERP_Accounting/database/seeders/ChartOfAccountsSeeder.php)، [`PhaseASeeder.php`](file:///d:/laravel%20projects/ERP_Accounting/database/seeders/PhaseASeeder.php) | كافة الحسابات النظامية (`1111, 1121, 1131, 1130, 1140, 1150, 1160, 2100, 2120, 2200, 2300, 3500, 4100, 4200, 4210, 4220, 5100, 5120, 5300, 5310, 5320, 5400, 5500`) مزروعة وجاهزة |

### 2.3 الصلاحيات الموجودة حالياً ([`menu.config.js`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/config/menu.config.js)، [`PhaseASeeder.php`](file:///d:/laravel%20projects/ERP_Accounting/database/seeders/PhaseASeeder.php)، [`permissionLabels.json`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/config/permissionLabels.json))

- **الحسابات:** `accounts.view`, `accounts.list.view`, `accounts.budget.view`, `accounts.trial_balance.view`, `accounts.cash_flow.view`, `accounts.collected_invoices.view`.
- **المحاسبة:** `accounting.view`, `journal.create`, `journal.post`, `journal.reverse`.
- **الخزائن والبنوك:** `treasuries.view`, `treasuries.create`, `treasuries.edit`, `bank_accounts.view`, `bank_accounts.create`, `bank_accounts.edit`.
- **الحسابات العامة:** `general_accounts.view`, `general_accounts.checks_report.view`, `general_accounts.issued_check_create.view`, `general_accounts.received_check_create.view`, `general_accounts.checks_transactions.view`, `general_accounts.checks_transactions_report.view`, `general_accounts.vouchers.view`, `general_accounts.payment_voucher_create.view`, `general_accounts.receipt_voucher_create.view`, `general_accounts.treasury_statement.view`, `general_accounts.bank_transfers.view`, `general_accounts.bank_deposit_create.view`, `general_accounts.bank_withdrawal_create.view`, `general_accounts.bank_statement.view`.
- **دور `محاسب` في [`SeedDevRolesCommand.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Console/Commands/SeedDevRolesCommand.php):** يحصل تلقائياً على `accounting.*`, `journal.*`, `general_accounts.*`, `accounts.*`, `reports.*`, `expenses.*`, `branches.view_all` — **ملاحظة:** لا يشمل `treasuries.*` و`bank_accounts.*` حالياً!
- **قاعدة ملزمة:** اختبار [`AuditScreenshotFixesTest::test_all_permissions_in_database_have_arabic_labels_in_central_file`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseA/AuditScreenshotFixesTest.php#L104) يشترط وجود تسمية عربية في `permissionLabels.json` لأي صلاحية تُضاف إلى قاعدة البيانات.

### 2.4 الاختبارات الحالية المرتبطة

- [`ChartOfAccountsStabilizationTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseA/ChartOfAccountsStabilizationTest.php): `10` اختبارات تغطي شجرة الحسابات ومنع الحذف والحلقة الدائرية وتوحيد `is_header`/`is_parent` ومنع تفريع حساب عليه قيود.
- [`AuditScreenshotFixesTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseA/AuditScreenshotFixesTest.php): يتحقق من عزل الكاشير وأمين المخزن (`403` على `/accounts`, `/accounting`, `/accounting/journals`, `/journal`) ووصول المحاسب والمدير، وتسميات الصلاحيات.
- [`MenuNavigationTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/MenuNavigationTest.php): يفرض بقاء الوحدات الـ 23 ومسمياتها وترتيبها وأعداد القوائم الفرعية (`5` للحسابات، `0` للمحاسبة، `13` للحسابات العامة) دون أي تغيير.
- [`JournalServiceTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseD1/JournalServiceTest.php): `24` اختباراً تغطي الإنشاء والترحيل والعكس والتزامن ودقة 4 خانات والـ Triggers وميزان المراجعة.
- [`tests/Feature/PhaseD2/*`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseD2): `AccountingInvariantTest`, `SaleInvoiceJournalTest`, `PurchaseInvoiceJournalTest`, `ReturnJournalTest`, `PaymentJournalTest`, `StockJournalTest` — تغطي الترحيل الآلي من المبيعات والمشتريات والمرتجعات والمدفوعات والمخزون، ولا تغطي بعد السندات أو التحويلات أو الشيكات أو واجهات القيود والتقارير.

---

## 3. مصفوفة التنفيذ الشاملة للشاشات (Execution Matrix)

### الدفعة 1 (Batch 1-UI): دليل الحسابات

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | دليل الحسابات (قائمة الحسابات / الشجرة المحاسبية) |
| **المسارات الحالية والمطلوبة** | الحالي: `GET /accounts`, `GET /accounts/list`, `POST /accounts`<br>المطلوب إضافته: `PUT /accounts/{account}`, `DELETE /accounts/{account}`, `POST /accounts/{account}/toggle-active` |
| **الملف المسؤول** | Backend: [`AccountController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/AccountController.php), [`StoreAccountRequest.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Requests/StoreAccountRequest.php), [`UpdateAccountRequest.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Requests/UpdateAccountRequest.php)<br>Frontend: [`Accounts/Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Accounts/Index.jsx) |
| **حالة الواجهة الحالية** | موجودة لكنها **داكنة (`slate-900`)** خارج نظام الثيم الفاتح، تفتقر للتعديل والحذف والتفعيل وعرض الأرصدة والتصدير |
| **حالة Backend** | **جاهز 85%**: `index`, `store`, `update`, `destroy` مكتوبة. ينقصه حساب الأرصدة من `journal_lines` (`status IN ('posted','reversed')`) وتجميعها للأبناء/الآباء، وإضافة `toggleActive` وتسجيل مسارات `PUT`/`DELETE` |
| **الجداول المرتبطة** | `accounts`, `journal_lines`, `journal_entries` |
| **الأزرار والإجراءات** | `إضافة حساب جديد`، `توسيع الكل / طي الكل`، `تعديل` (Modal)، `حذف` (يُمنع للنظامي/ذي الأبناء/ذي القيود)، `تفعيل/تعطيل`، `عرض دفتر الأستاذ` (رابط مباشر لكشف حركة الحساب)، `تصدير CSV` |
| **الأعمدة والحقول والفلاتر** | **الفلاتر:** بحث (كود/اسم عربي/إنجليزي)، تبويبات النوع (الكل، الأصول، الخصوم، حقوق الملكية، الإيرادات، المصروفات)، حالة النشاط<br>**الأعمدة:** الكود، اسم الحساب (شجري)، المستوى (`1..5`)، الطبيعة (مدين/دائن)، التصنيف (رئيسي تجميعي / فرعي نظامي / فرعي)، الرصيد الحالي (محسوب)، الحالة، إجراءات<br>**النموذج:** الحساب الأب (يستبعد الحسابات التي عليها قيود)، الكود (مقترح تلقائياً أو يدوي، مقفل للنظامي عند التعديل)، الاسم عربي/إنجليزي، النوع، الطبيعة، `is_header`، `is_active`، الوصف |
| **الصلاحيات** | `accounts.view`, `accounts.list.view`, `accounting.view` |
| **الاختبارات المطلوبة** | اختبارات HTTP/Inertia للعرض والأرصدة التجميعية + `POST`/`PUT`/`DELETE`/`toggle-active` + منع كسر الحساب النظامي/التجميعي/المقيد + حماية `403` لغير المصرح لهم |
| **النواقص والمخاطر** | عدم تسجيل مساري `PUT`/`DELETE` حالياً؛ استخدام ثيم داكن مخالف للنظام؛ خطر حساب رصيد الأب بالجمع المكرر أو استعلام N+1 (يجب حسابه باستعلام تجميعي واحد ثم تجميعه شجرياً في الذاكرة) |

---

### الدفعة 2 (Batch 2-UI): قيود اليومية (القيود اليدوية واستعراض القيود)

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | 1) قيود اليومية (السجل والبحث)<br>2) إنشاء / تعديل قيد يومي يدوي (مسودة)<br>3) عرض تفاصيل القيد اليومي والطباعة والعكس |
| **المسارات الحالية والمطلوبة** | الحالي: `GET /accounting`, `GET /accounting/journals`, `GET /journal` (جميعها `ModuleView`)<br>المقترح: توجيه `/accounting` و`/accounting/journals` و`/journal` لقائمة القيود (أو `/accounting` كلوحة/قائمة)، وإضافة: `GET /accounting/journals/create`, `POST /accounting/journals`, `GET /accounting/journals/{journalEntry}`, `GET /accounting/journals/{journalEntry}/edit`, `PUT /accounting/journals/{journalEntry}`, `DELETE /accounting/journals/{journalEntry}`, `POST /accounting/journals/{journalEntry}/post`, `POST /accounting/journals/{journalEntry}/reverse` |
| **الملف المسؤول** | Backend مقترح: `JournalEntryController`, `StoreJournalEntryRequest`, `UpdateJournalEntryRequest` + [`JournalService.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Services/JournalService.php)<br>Frontend مقترح: `Accounting/Journals/Index.jsx`, `Create.jsx`, `Edit.jsx`, `Show.jsx` |
| **حالة الواجهة الحالية** | **غير مبنية (`ModuleView`)** |
| **حالة Backend** | **محرك القيد جاهز 100%** في `JournalService` (`create`, `post`, `reverse`) مع `DocumentSequenceService` وMySQL Triggers؛ ينقصه فقط طبقة المتحكم وطلبات التحقق (وإتاحة تعديل/حذف `draft` فقط عبر `JournalService` قبل الترحيل) |
| **الجداول المرتبطة** | `journal_entries`, `journal_lines`, `accounts`, `fiscal_years`, `branches`, `contacts`, `document_sequences` |
| **الأزرار والإجراءات** | `إضافة قيد جديد`، `حفظ كمسودة`، `حفظ وترحيل مباشرة`، `تعديل` (للمسودة فقط)، `حذف` (للمسودة فقط)، `ترحيل` (للمسودة)، `عكس القيد` (للمرحّل غير المعكوس)، `عرض المستند المصدر` (رابط للفاتورة/المرتجع عند ارتباط `journalable_type`)، `طباعة` / `تصدير CSV` |
| **الأعمدة والحقول والفلاتر** | **الفلاتر:** بحث (رقم القيد/البيان)، الفرع، السنة المالية، الحالة (`draft`/`posted`/`reversed`)، نوع المصدر (`manual`/`SaleOrder`/...)، من تاريخ / إلى تاريخ<br>**الأعمدة:** رقم القيد (`JE-...`)، التاريخ، الفرع، البيان، المصدر، إجمالي مدين، إجمالي دائن، الحالة، القيد العكسي المرتبط، أنشئ بواسطة، إجراءات<br>**حقول النموذج:** التاريخ، الفرع، البيان، جدول أسطر ديناميكي (الحساب الفرعي النشط غير التجميعي فقط، مدين، دائن، جهة التعامل اختيارية لـ `1130`/`2100`، بيان السطر) مع عدّاد حي للتوازن (`الفرق = 0.00`) |
| **الصلاحيات** | `accounting.view`, `journal.create`, `journal.post`, `journal.reverse`, `branches.view_all` |
| **الاختبارات المطلوبة** | CRUD المسودات، الترحيل والعكس عبر HTTP، منع تعديل/حذف المرحّل، منع الترحيل لحساب تجميعي/غير متوازن/سنة مغلقة، عزل الفروع، صلاحيات `journal.create`/`post`/`reverse` |
| **النواقص والمخاطر** | منع ظهور الحسابات التجميعية (`is_header`/`is_parent`) في قائمة الحسابات؛ الانتباه إلى أن عكس قيد مرتبط بمستند تشغيلي (كفاتورة بيع) قد يخل بتطابق الأستاذ المساعد إذا لم يُحذر المستخدم أو يُقيَّد؛ التأكد من عزل الفروع عبر `BelongsToBranch` |

---

### الدفعة 3 (Batch 3-UI): دفتر الأستاذ العام وميزان المراجعة والتقارير المالية

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | 1) دفتر الأستاذ العام / كشف حركة حساب (`/accounting/ledger` أو كشف من دليل الحسابات)<br>2) ميزان المراجعة (`/accounts/trial-balance`)<br>3) الميزانية العمومية (`/accounts/budget` — **انظر التنبيه المعماري بالأسفل**)<br>4) قائمة التدفق النقدي (`/accounts/cash-flow`)<br>5) الفواتير المحصلة (`/accounts/collected-invoices`)<br>*(+ مرشح ربط لاحقاً: `/reports/profit-loss` و`/reports/taxes`)* |
| **المسارات الحالية والمطلوبة** | الحالية: `GET /accounts/trial-balance`, `GET /accounts/budget`, `GET /accounts/cash-flow`, `GET /accounts/collected-invoices` (كلها `ModuleView`)<br>مقترح إضافي: `GET /accounting/ledger` (أو `/accounts/{account}/ledger`) لتفصيل حركة كل حساب |
| **الملف المسؤول** | Backend مقترح: `AccountingReportController` + توسيع دوال القراءة في `JournalService` (مثل `trialBalanceDetailed`, `accountStatement`, `balanceSheet`, `cashFlow`)<br>Frontend مقترح: `Accounts/TrialBalance.jsx`, `Accounts/BalanceSheet.jsx`, `Accounts/CashFlow.jsx`, `Accounts/CollectedInvoices.jsx`, `Accounting/Ledger.jsx` |
| **حالة الواجهة الحالية** | **جميعها `ModuleView` مؤقتة** |
| **حالة Backend** | **مصدر البيانات موجود بالكامل (`journal_lines`, `journal_entries`, `accounts`, `sale_orders`, `sale_payments`, `sale_returns`) بدون Migrations**. يوجد `JournalService::trialBalance()` الأساسي فقط (يعيد مجاميع مدين/دائن دون رصيد افتتاحي للفترة ودون فلتر فرع/نوع) |
| **الجداول المرتبطة** | `accounts`, `journal_entries`, `journal_lines`, `fiscal_years`, `branches`, `sale_orders`, `sale_payments`, `payment_methods` |
| **الأزرار والإجراءات** | `عرض / تصفية`، `تصدير CSV` (بترميز UTF-8 BOM وتعقيم معادلات CSV)، `طباعة`، النقر على أي حساب للانتقال لكشف حركته، النقر على رقم القيد للانتقال لشاشة القيد |
| **الأعمدة والحقول والفلاتر** | **الفلاتر:** من تاريخ / إلى تاريخ، السنة المالية، الفرع (`branches.view_all`)، مستوى/نوع الحساب، إظهار الأرصدة الصفرية أم لا<br>**ميزان المراجعة:** كود الحساب، اسم الحساب، رصيد افتتاحي (مدين/دائن)، حركة الفترة (مدين/دائن)، رصيد ختامي (مدين/دائن) مع صف إجماليات متطابق<br>**الميزانية العمومية:** شجرة الأصول (`1`) = الخصوم (`2`) + حقوق الملكية (`3`) + صافي ربح/خسارة الفترة (`4 - 5`)<br>**التدفق النقدي:** حركات النقد وما في حكمه (`1111`, `1121`, `1131`) رصيد أول المدة + التدفقات الداخلة − التدفقات الخارجة = رصيد آخر المدة<br>**الفواتير المحصلة:** فواتير `sale_orders` المحصلة كلياً أو جزئياً (`paid_amount > 0`) مع بيانات العميل، الإجمالي، المدفوع، المتبقي، طرق الدفع (مرتبطة بـ `sale_payments` بدون تكرار `SalesReportController::salesPaymentReport`) |
| **الصلاحيات** | `accounts.trial_balance.view`, `accounts.budget.view`, `accounts.cash_flow.view`, `accounts.collected_invoices.view`, `accounts.view`, `accounting.view`, `branches.view_all` |
| **الاختبارات المطلوبة** | تطابق مجاميع ميزان المراجعة (`ΣDebit === ΣCredit`)، توازن معادلة الميزانية (`Assets = Liabilities + Equity + NetIncome`)، تطابق رصيد التدفق النقدي مع أرصدة `1111+1121+1131`، احتساب القيود المعكوسة وعكسها بصافي صفر، عزل الفروع، فحص `403` لكل صلاحية |
| **النواقص والمخاطر** | **قرار مطلوب حول `/accounts/budget`:** القائمة المرجعية تسميها «الميزانية» (`accounts_budget`) — في الأنظمة المحاسبية قد تعني *الميزانية العمومية (Balance Sheet)* (بلا جدول إضافي) أو *الموازنة التقديرية (Budgets)* (تتطلب جدول `budgets` جديد غير موجود في `DB_SCHEMA.md`). يُوصى باعتمادها **قائمة المركز المالي / الميزانية العمومية** في الدفعة 3 وتأجيل الموازنة التقديرية |

---

### الدفعة 4 (Batch 4-UI): سندات القبض والصرف (`Vouchers` — مرجع §4.6 و§4.7)

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | 1) عرض السندات (`vouchers_display`)<br>2) إنشاء سند صرف نقدي (`create_cash_disbursement_voucher`)<br>3) إنشاء سند استلام نقدي (`create_cash_receipt_voucher`)<br>4) تعديل سند نقدي (`edit_cash_receipt_voucher` / صرف) |
| **المسارات الحالية والمطلوبة** | الحالية: `GET /general-ledger/vouchers`, `GET /general-ledger/vouchers/payment/create`, `GET /general-ledger/vouchers/receipt/create` (`ModuleView`)<br>المطلوب إضافته: `POST /general-ledger/vouchers`, `GET /general-ledger/vouchers/{voucher}/edit`, `PUT /general-ledger/vouchers/{voucher}`, `DELETE /general-ledger/vouchers/{voucher}`, `POST /general-ledger/vouchers/{voucher}/post`, `GET /general-ledger/vouchers/{voucher}/print` |
| **الملف المسؤول** | **يجب إنشاؤها بالكامل:** Migration لجدول `vouchers`، نموذج `Voucher` (مع `SoftDeletes` و`BelongsToBranch` و`ValidatesFiscalYear`)، خدمة `VoucherService`، متحكم `VoucherController`، طلبات التحقق، دالة `AccountingService::postVoucher()`، وصفحات React `GeneralLedger/Vouchers/{Index,Create,Edit,Print}.jsx` |
| **حالة الواجهة الحالية** | **غير مبنية (`ModuleView`)** |
| **حالة Backend** | **غير موجود** (`vouchers` غير مهاجر ولا يوجد Model/Service/Controller؛ يوجد فقط نوعا الترقيم `voucher_payment` (`PAY`) و`voucher_receipt` (`REC`) في `DocumentSequenceService` والتصميم في `DB_SCHEMA.md` §10.1) |
| **الجداول المرتبطة** | `vouchers` (جديد)، `treasuries`, `bank_accounts`, `payment_methods`, `accounts`, `contacts`, `contact_ledger_entries`, `journal_entries`, `journal_lines`, `fiscal_years`, `branches`, `document_sequences` |
| **الأزرار والإجراءات** | في القائمة: `عرض` (تطبيق الفلاتر)، `إنشاء سند استلام`، `إنشاء سند صرف`، `تعديل`، `حذف` (أو عكس)، `طباعة الإيصال`<br>في النموذج: `حفظ` (مع خيار `حفظ وترحيل` أو ترحيل مباشر) |
| **الأعمدة والحقول والفلاتر** | **الفلاتر:** نوع السند (`الكل`/`استلام`/`صرف`)، الخزنة، من تاريخ، إلى تاريخ<br>**الأعمدة:** `#`، رقم السند، نوع السند، تاريخ السند، الخزنة، اسم الحساب المقابل، استلام، صرف، ملاحظات، إجراءات + صف ملخص (`إجمالي المقبوضات`، `إجمالي المدفوعات`، `الرصيد`)<br>**حقول النموذج (وفق المرجع + Schema):** رقم السند (آلي)، تاريخ السند، الخزنة (أو البنك/طريقة الدفع)، المبلغ، الحساب المقابل (`contra_account_id`)، جهة التعامل اختيارية (`contact_id` عند اختيار `1130`/`2100`)، مركز التكلفة (مؤجل/معطل — انظر المخاطر)، العملة (`SAR` فقط — ADR-13)، ملاحظات |
| **الصلاحيات** | `general_accounts.view`, `general_accounts.vouchers.view`, `general_accounts.payment_voucher_create.view`, `general_accounts.receipt_voucher_create.view` (+ صلاحيات إنشاء/تعديل/حذف/ترحيل حسب سياسة الصلاحيات و`permissionLabels.json`) |
| **الاختبارات المطلوبة** | إنشاء سند قبض وصرف وتوليد قيد `JournalEntry` متوازن، تحديث `contact_ledger_entries` عند ربط عميل/مورد على `1130`/`2100`، منع السند في سنة مغلقة، عزل الفروع، معالجة تعديل/حذف السند بأمان دون كسر `Triggers` القيود، حماية `403` |
| **النواقص والمخاطر** | **تعارض حرج مع الـ Triggers:** المرجع يحتوي زر `تعديل` و`حذف` على السندات، بينما `journal_entries` المرحّلة ممنوعة من `UPDATE`/`DELETE` في MySQL (`ADR-35`). الحل الهندسي الآمن: إما وجود حالة `draft/posted` (يُعدَّل/يُحذف في المسودة فقط) أو عند تعديل/حذف سند مرحّل يتم **عكس قيده السابق بـ `JournalService::reverse()`** ثم إعادة الترحيل أو حذف السند ناعماً (`SoftDelete`) مع الإبقاء على أثر العكس المحاسبي. كما يجب ربط `ContactLedgerEntry` بالجهة إن كان `contra_account` هو `1130` أو `2100` حتى لا يختل تطابق الأستاذ المساعد مع الأستاذ العام |

---

### الدفعة 5 (Batch 5-UI): الخزائن والبنوك والتحويلات وكشوف الحركة (مرجع §4.8 و§4.9)

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | 1) التحويلات البنكية (القائمة والإدارة + إنشاء تحويل بين حسابات)<br>2) إنشاء إيداع بنكي (`create_bank_deposit`)<br>3) إنشاء سحب بنكي (`create_bank_withdrawal`)<br>4) كشف حركة الخزينة (`treasury_movement_statement`)<br>5) كشف حركة حساب بنكي (`bank_account_statement`)<br>*(+ إدارة الخزائن والحسابات البنكية نفسها كبيانات رئيسية لربطها بحسابات فرعية في الدليل)* |
| **المسارات الحالية والمطلوبة** | الحالية: `GET /general-ledger/bank-transfers`, `GET /general-ledger/bank-transfers/deposit/create`, `GET /general-ledger/bank-transfers/withdrawal/create`, `GET /general-ledger/treasury/statement`, `GET /general-ledger/bank/statement` (`ModuleView`)<br>المطلوب إضافته: `POST /general-ledger/bank-transfers` (يدعم `transfer`/`deposit`/`withdrawal`)، مسارات CRUD للخزائن والبنوك (`treasuries`, `bank-accounts` تحت `/general-ledger` أو `/settings`)، وتصدير CSV للكشوف |
| **الملف المسؤول** | **مطلوب إنشاؤه:** Migration لجدول `bank_transfers` (`DB_SCHEMA.md` §10.4)، نموذج `BankTransfer`، خدمة `BankingService` / `BankTransferService`، متحكم `BankTransferController` و`TreasuryStatementController` (وإدارة `TreasuryController` / `BankAccountController`)، ودالة `AccountingService::postBankTransfer()`<br>Frontend: `GeneralLedger/BankTransfers/{Index,DepositCreate,WithdrawalCreate}.jsx`, `GeneralLedger/Treasury/Statement.jsx`, `GeneralLedger/Bank/Statement.jsx` |
| **حالة الواجهة الحالية** | **غير مبنية (`ModuleView`)** |
| **حالة Backend** | - جدولا ونموذجا `treasuries` و`bank_accounts` **موجودان** وصلاحياتهما مزروعة (`treasuries.*`, `bank_accounts.*`) بلا Controller أو شاشة<br>- كشوف الحركة (للقراءة فقط) يمكن بناؤها مباشرة على `journal_lines` + `journal_entries` المرتبطة بـ `treasury.account_id` و`bank_account.account_id` (مصدر الحقيقة المحاسبي الواحد، متضمنة مقبوضات المبيعات ومدفوعات المشتريات)<br>- جدول `bank_transfers` (`transfer`/`deposit`/`withdrawal`) **غير مهاجر**؛ نوع الترقيم `bank_transfer` (`TRF`) جاهز في `DocumentSequenceService` |
| **الجداول المرتبطة** | `bank_transfers` (جديد)، `treasuries`, `bank_accounts`, `accounts`, `journal_entries`, `journal_lines`, `fiscal_years`, `branches`, `document_sequences` |
| **الأزرار والإجراءات** | `عرض` (تصفية الكشوف)، `حفظ` (إيداع/سحب/تحويل بنكي)، `عكس/إلغاء` تحويل، `طباعة كشف`، `تصدير CSV`، `إضافة/تعديل خزينة أو حساب بنكي` |
| **الأعمدة والحقول والفلاتر** | **الإيداع/السحب البنكي:** رقم السند (آلي `TRF-...`)، التاريخ، المبلغ، رسوم التحويل (إن وجدت)، البنك (`bank_account_id`)، الحساب المقابل / الخزينة (`contra_account_id` / `1111`)، ملاحظات<br>**كشف حركة الخزينة:** الخزنة، الحساب، نوع المعاملة (بيع/شراء/سند/إيداع/سحب/الكل)، من تاريخ، إلى تاريخ → جدول بالرصيد الافتتاحي والحركة الواردة والمنصرفة والرصيد التراكمي<br>**كشف حركة البنك:** الحساب البنكي، نوع المعاملة، من تاريخ، إلى تاريخ → جدول بالرصيد التراكمي |
| **الصلاحيات** | `general_accounts.bank_transfers.view`, `general_accounts.bank_deposit_create.view`, `general_accounts.bank_withdrawal_create.view`, `general_accounts.treasury_statement.view`, `general_accounts.bank_statement.view`, `treasuries.view/create/edit`, `bank_accounts.view/create/edit` (+ إضافتها لصلاحيات دور `محاسب` في `SeedDevRolesCommand`) |
| **الاختبارات المطلوبة** | قيود الإيداع النقدي (مدين بنك / دائن خزينة)، السحب النقدي (مدين خزينة / دائن بنك)، التحويل بين بنكين مع الرسوم البنكية، تطابق رصيد كشف الخزينة/البنك مع `JournalService::accountBalance()`، عزل الفروع (بما في ذلك فلترة `Treasury` و`BankAccount` حسب الفرع)، حماية السنة المغلقة |
| **النواقص والمخاطر** | إذا ارتبطت أكثر من خزينة أو أكثر من حساب بنكي بنفس الحساب المحاسبي الواحد (`1111` أو `1121`) فسيختلط كشف كل خزينة/بنك على مستوى `journal_lines`؛ لذا يلزم عند إضافة خزينة/بنك ربط كل واحدة بحساب فرعي مستقل في شجرة الحسابات (تحت `111` النقد وما في حكمه) أو توثيق ذلك قيداً واضحاً في النموذج |

---

### الدفعة 6 (Batch 6-UI): الشيكات وتقاريرها وحركاتها (مرجع §4.1 – §4.5)

| العنصر | التفاصيل |
|---|---|
| **اسم الشاشة** | 1) تقارير الشيكات (`checks_report`)<br>2) إنشاء شيك صادر (`create_outgoing_check`)<br>3) إنشاء شيك وارد (`create_incoming_check`)<br>4) حركة الشيكات + مودال تنفيذ إجراء (`checks_movement` + `modal_execute_check_action`)<br>5) تقرير حركات الشيكات + مودال تعديل/إعادة إجراء (`check_movements_report` + `modal_edit_check_action`) |
| **المسارات الحالية والمطلوبة** | الحالية: `GET /general-ledger/checks/report`, `/checks/issued/create`, `/checks/received/create`, `/checks/transactions`, `/checks/transactions-report` (`ModuleView`)<br>المطلوب إضافته: `POST /general-ledger/checks`، `POST /general-ledger/checks/{check}/action`، `PUT /general-ledger/checks/transactions/{checkTransaction}` (بآلية عكس وإعادة قيد آمنة)، `POST /general-ledger/checks/transactions/{checkTransaction}/revert`، `GET /general-ledger/checks/{check}/print` |
| **الملف المسؤول** | **مطلوب إنشاؤه:** Migrations لجدولي `checks` و`check_transactions` (`DB_SCHEMA.md` §10.2–10.3)، نماذج `Check` و`CheckTransaction`، خدمة `CheckService` (آلة حالات `pending -> deposited/collected/endorsed/bounced/cancelled`)، متحكم `CheckController`، دوال القيود في `AccountingService`، وصفحات React تحت `GeneralLedger/Checks/*` |
| **حالة الواجهة الحالية** | **غير مبنية (`ModuleView`)** |
| **حالة Backend** | **غير موجود** (لا جداول ولا Models ولا Services؛ توجد فقط حسابات النظام `1160` أوراق قبض، `2120`/`2300` أوراق دفع، `5400` مصروف شيكات مرتجعة في `AccountCodes` ونوع الترقيم `check` (`CHK`) في `DocumentSequenceService`) |
| **الجداول المرتبطة** | `checks` (جديد)، `check_transactions` (جديد)، `bank_accounts`, `accounts`, `contacts`, `contact_ledger_entries`, `journal_entries`, `journal_lines`, `fiscal_years`, `branches` |
| **الأزرار والإجراءات** | `إنشاء شيك وارد`، `إنشاء شيك صادر`، `حفظ`، `عرض` / `X` (مسح الفلاتر)، `طباعة التقرير` / `طباعة الشيك`، `إجراء` (يفتح مودال اختيار الإجراء وتاريخ الحركة والحساب المستهدف)، `تعديل` (في تقرير الحركات)، `إعادة` (التراجع عن الحركة بعكس قيدها) |
| **الأعمدة والحقول والفلاتر** | **مؤشرات تقرير الشيكات (5 بطاقات):** إجمالي الشيكات، صادر، وارد، تحت التحصيل، إجمالي القيمة (`SAR`)<br>**فلاتر تقرير الشيكات:** نوع الشيك، تاريخ التحرير من/إلى، تاريخ الاستحقاق من/إلى<br>**أعمدة تقارير وحركات الشيكات:** `#`، نوع الشيك، رقم الشيك، اسم البنك، العميل/المورد، تاريخ التحرير، تاريخ الاستحقاق (مع تنبيه الاستحقاق)، قيمة الشيك، نوع الحركة (`استلام/صرف نقدي`، `حافظة بنك`، `تظهير`، `صرف بنكي`، `ارتجاع/إلغاء`)، الحساب المستخدم، تاريخ الحركة، ملاحظات، إجراءات |
| **الصلاحيات** | `general_accounts.checks_report.view`, `general_accounts.issued_check_create.view`, `general_accounts.received_check_create.view`, `general_accounts.checks_transactions.view`, `general_accounts.checks_transactions_report.view` (+ صلاحيات الإجراءات وتسمياتها في `permissionLabels.json`) |
| **الاختبارات المطلوبة** | دورة حياة الشيك الوارد كاملة: استلام (`1160` / `1130`) ← حافظة/إيداع (`1121` / `1160`) أو تظهير أو ارتجاع (`1130 + 5400` / `1160`)؛ دورة الشيك الصادر (`2100` / `2120` ثم `2120` / `1121`)؛ تحديث `contact_ledger_entries` عند الاستلام والارتجاع؛ منع حركات متناقضة على شيك محصّل/ملغي؛ عكس القيد عند `إعادة`؛ عزل الفروع و`403` |
| **النواقص والمخاطر** | **فجوات بين المرجع و`DB_SCHEMA.md`:**<br>1) جدول `check_transactions` في `DB_SCHEMA.md` §10.3 لا يحتوي حالياً enum `endorse` (تظهير) المذكور في المرجع (§4.5) ولا `journal_entry_id`؛ يلزم شمولهما عند تصميم Migration الدفعة 6.<br>2) تعديل إجراء شيك (`modal_edit_check_action`) أو `إعادة` حركة منفذة يجب أن ينفّذ **عكس القيد المحاسبي السابق (`JournalService::reverse`)** وتوليد قيد جديد عند التعديل، وليس تعديل القيد المرحّل.<br>3) شاشة «تقارير المعاملات النقدية» (`cash_transactions_report`) مذكورة في المرجع (§4.9) ولا يوجد لها مسار مستقل في `menu.config.js`؛ يمكن عرضها كـ تبويب/فلتر ضمن تقارير الخزينة أو `/general-ledger/vouchers` دون كسر هيكل القائمة الجانبية الـ 13 |

---

## 4. النواقص والمخاطر المعمارية المشتركة (قرارات مطلوبة قبل البدء)

1. **التصميم البصري الموحد (Light Theme — ADR-45):**
   - [`Accounts/Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Accounts/Index.jsx) و[`ModuleView.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/ModuleView.jsx) يستخدمان خلفيات داكنة (`bg-slate-900`)، بينما جميع الوحدات المكتملة (المبيعات، المشتريات، المخازن، جهات الاتصال) تعتمد ثيم النظام الفاتح (`#FFFFFF`, `#F1F5F9`, `#1E6CB6`, خط `>= 14px`، أرقام `0-9`، RTL) ومكونات [`DataTableToolbar.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Components/DataTableToolbar.jsx) ومكونات [`Components/Sales/*`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Components/Sales).
   - يجب إعادة بناء `Accounts/Index.jsx` وبناء كافة الشاشات الجديدة على الثيم الفاتح المعتمد.
2. **ثغرة صلاحيات مسارات `/general-ledger/*`:**
   - حالياً لا تتحقق هذه المسارات من صلاحيات `general_accounts.*` (بخلاف مسارات `/accounts/*` و`/accounting*`). يجب فرض فحص الصلاحية في كل Controller/Route جديد وفق `menu.config.js` لحماية النظام (`403`).
3. **تعارضات بين المرجع المطبوع (`REFERENCE_GENERAL_LEDGER_AND_BANKING.md`) وقرارات المشروع المعتمدة (`DECISIONS.md` / `DB_SCHEMA.md`):**
   - **العملة (`EGP` في المرجع مقابل `SAR` في ADR-13):** النظام مقصور على **الريال السعودي (`SAR`) فقط** في المرحلة 1؛ تُعرض `SAR` (بدون تعدد عملات أو `exchange_rates`).
   - **مراكز التكلفة (`cost_center_id`):** يظهر الحقل في نماذج السندات والشيكات بالمرجع، لكن وحدة مراكز التكلفة معطلة (`enabled: false`, `abort(404)`) بقرار سابق؛ التوصية هي حفظ العمود `nullable` في جداول الدفعات 4–6 دون إظهار حقل واجهة حتى يقرر المستخدم تفعيل مراكز التكلفة.
   - **عدم وجود موديول المصاريف (`expenses`) بعد:** السندات الصرفية (`vouchers`) تغطي صرف المصاريف على حساب `52XX` مباشرة عبر `contra_account_id` دون الحاجة لفتح موديول المصاريف أولاً.
4. **ملاحظة التزامن مع النواة المحاسبية:**
   - يظل مبدأ **ADR-35** حاكماً: أي مستند يولّد قيداً مرحّلاً لا يُعدَّل قيده ولا يُحذف؛ بل يمر بمسودة أو يُعكس بقيد عكسي (`JournalService::reverse`).
   - أي شاشة تمس العملاء/الموردين (`1130` أو `2100`) مثل السندات والشيكات يجب أن تكتب في `contact_ledger_entries` مع `journal_entry_id` في نفس المعاملة الذرية للمحافظة على تطابق **الأستاذ العام = الأستاذ المساعد**.

---

## 5. ترتيب التنفيذ المقترح وتوصية أول دفعة

يُوصى بالتنفيذ المتدرج على **6 دفعات** بحيث تبدأ الدفعات 1–3 التي **لا تحتاج أي Migrations** وتفتح شاشات «الحسابات» و«المحاسبة» فوراً على النواة المحاسبية المستقرة، ثم تليها الدفعات 4–6 التي تتطلب إضافة جداول المرحلة (د) المتبقية من `DB_SCHEMA.md`:

| الترتيب | الدفعة | يحتاج Migrations؟ | النتيجة للمستخدم بعد الاكتمال |
|---|---|---|---|
| **1 (الموصى البدء بها الآن)** | **دليل الحسابات (`Accounts/Index`)** | **لا** | تحديث الواجهة للثيم الفاتح + عرض أرصدة الحسابات الحية من `journal_lines` + تفعيل التعديل والحذف والتفعيل/التعطيل + رابط كشف الحساب + اختبارات Feature |
| **2** | **قيود اليومية (`/accounting`, `/accounting/journals`, `/journal`)** | **لا** | استعراض كل القيود (الآلية واليدوية) + إنشاء/تعديل/حذف مسودة قيد يدوي + ترحيل + عكس قيد مرحّل + تتبع المستند المصدر + اختبارات Feature |
| **3** | **الأستاذ العام وميزان المراجعة والميزانية العمومية والتدفق النقدي والفواتير المحصلة** | **لا** | تفعيل الشاشات الأربع تحت «الحسابات» + كشف حركة الحساب مع تصدير CSV وطباعة + اختبارات تطابق وتوازن |
| **4** | **سندات القبض والصرف (`/general-ledger/vouchers*`)** | **نعم (`vouchers`)** | إنشاء واستعراض وتعديل/عكس وطباعة سندات القبض والصرف مع الربط الآلي بالأستاذ العام والأستاذ المساعد للعملاء والموردين |
| **5** | **الخزائن والبنوك والتحويلات وكشوف الحركة** | **نعم (`bank_transfers`)** | إدارة الخزائن والحسابات البنكية + الإيداع والسحب والتحويل البنكي + كشف حركة الخزينة وكشف حركة البنك |
| **6** | **الشيكات وتقاريرها وحركاتها (`/general-ledger/checks*`)** | **نعم (`checks`, `check_transactions`)** | استلام وإصدار الشيكات + تنفيذ الحركات (تحصيل/إيداع/تظهير/ارتجاع/إلغاء) + تقارير الشيكات وحركاتها مع القيود والأستاذ المساعد |

---

### أسئلة/اعتمادات مطلوبة قبل بدء البرمجة

1. هل توافق على البدء بـ **الدفعة 1 (دليل الحسابات)** أولاً، تليها **الدفعة 2 (قيود اليومية)** ثم **الدفعة 3 (التقارير المالية)** ثم الدفعات 4–6 (السندات، الخزائن والبنوك، الشيكات)؟
2. لشاشة `/accounts/budget` («الميزانية» في القائمة الجانبية): هل يُعتمد بناؤها كـ **الميزانية العمومية / قائمة المركز المالي (Balance Sheet)** المستخرجة مباشرة من القيود دون جداول إضافية؟
3. لتمكين إدارة الخزائن والحسابات البنكية، هل تفضل إتاحتها كشاشات فرعية ضمن الإعدادات / الحسابات العامة مع صلاحيات `treasuries.*` و`bank_accounts.*` (دون تغيير بنية القائمة الجانبية الـ 23)؟
4. بشأن حقل `مركز التكلفة` الظاهر في نماذج السندات والشيكات بالمرجع: هل نبقيه مؤجلاً (`nullable` بدون إظهاره) تماشياً مع تعطيل موديول مراكز التكلفة حالياً؟
