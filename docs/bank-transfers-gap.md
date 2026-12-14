# تقرير دراسة وتحليل الفجوات — التحويلات والإيداعات والسحوبات البنكية (`Bank Transfers, Deposits & Withdrawals`)

- **تاريخ التقرير:** 2026-12-06
- **نوع المهمة:** اكتشاف وفحص فقط (Read-Only Audit)
- **النطاق:** التحويلات البنكية، الإيداع البنكي، السحب البنكي ضمن قسم الحسابات العامة (دون تعديل كود أو إنشاء Migrations، ودون فتح موديولات الخزائن والبنوك أو السندات المغلقة).

---

## 1. الوضع الحالي (Current State)

### 1.1 النماذج والخدمات والمتحكمات وطلبات التحقق
| المكون | الحالة الفعلية في الكود | المرجع / الملاحظة |
|---|---|---|
| Model (`BankTransfer`) | **غير موجود** | لا يوجد ملف تحت `app/Models/` |
| Service (`BankTransferService`) | **غير موجود** | لا يوجد ملف تحت `app/Services/` |
| `AccountingService::postBankTransfer()` | **غير موجود** | آخر وظيفة مضافة في `AccountingService` هي `postVoucher()` (ADR-54) |
| Controller (`BankTransferController`) | **غير موجود** | لا يوجد ملف تحت `app/Http/Controllers/` |
| Form Requests / Policy | **غير موجود** | لا توجد طلبات تحقق أو سياسات صلاحيات للتحويلات |

### 1.2 قاعدة البيانات والهجرات
- **جدول `bank_transfers`:** **غير موجود في `database/migrations/`** (موثق فقط كتصميم مستقبلي/مرجعي في `docs/DB_SCHEMA.md` §10.4).
- **الجداول الداعمة الموجودة:**
  - `treasuries` و`bank_accounts`: موجودان ومغلقان مع ربطهما بـ `accounts` و`branches`.
  - `journal_entries` و`journal_lines`: موجودان ومحميّان بـ MySQL Triggers لمنع تعديل/حذف القيود المرحّلة، مع عمود `entry_subtype` والفهرس الفريد `uq_je_journalable_subtype` (`2026_11_30_174749_add_entry_subtype_to_journal_entries.php`).
  - `document_sequences`: موجود، ويدعم `DocumentSequenceService::getDefaultPrefix('bank_transfer')` البادئة `'TRF'` مسبقاً (`app/Services/DocumentSequenceService.php:68`).
  - `cost_centers`: موجود (`2026_10_20_000001_create_chart_of_accounts_and_cost_centers_tables.php`).
- **نقص في الحسابات النظامية والروابط:**
  - `app/Support/AccountCodes.php` و`database/seeders/ChartOfAccountsSeeder.php` **لا يتضمنان حساباً نظامياً لرسوم/مصروفات التحويلات البنكية** (الموجود فقط `5400` مصروف شيكات مرتجعة، `5500` فروق تقريب، `5320` عجز صندوق).
  - `Treasury::hasOperationalLinks()` و`BankAccount::hasOperationalLinks()` (`app/Models/Treasury.php`, `app/Models/BankAccount.php`) لا تفحصان `bank_transfers` بعد (نظراً لعدم وجود الجدول).

### 1.3 المسارات والواجهات الحالية
- **المسارات (`routes/web.php:537-539`):** توجد 3 مسارات Placeholder فقط تستدعي `$renderModule(...)` (تعرض صفحة `ModuleView` العامة):
  - `GET /general-ledger/bank-transfers` → `التحويلات البنكية`
  - `GET /general-ledger/bank-transfers/deposit/create` → `إنشاء إيداع بنكي`
  - `GET /general-ledger/bank-transfers/withdrawal/create` → `إنشاء سحب بنكي`
- **القائمة الجانبية (`resources/js/config/menu.config.js:339-341`):** تحتوي 3 عناصر مفعّلة (`enabled: true`):
  - `general_accounts_bank_transfers` (`/general-ledger/bank-transfers`)
  - `general_accounts_bank_deposit_create` (`/general-ledger/bank-transfers/deposit/create`)
  - `general_accounts_bank_withdrawal_create` (`/general-ledger/bank-transfers/withdrawal/create`)
- **بطاقة الحسابات العامة (`resources/js/Pages/GeneralLedger/Index.jsx:65-72`):** بطاقة «التحويلات البنكية» مرتبطة بـ `/general-ledger/bank-transfers` وتحمل وسم `قريباً`.
- **صفحات React:** لا يوجد أي مجلد أو صفحة تحت `resources/js/Pages/GeneralLedger/BankTransfers/`.

### 1.4 الصلاحيات الحالية
- الصلاحيات المزروعة عبر `PhaseASeeder` (مشتقة من `menu.config.js`) ومترجمة في `resources/js/config/permissionLabels.json`:
  - `general_accounts.bank_transfers.view` ("عرض التحويلات البنكية")
  - `general_accounts.bank_deposit_create.view` ("إنشاء إيداع بنكي")
  - `general_accounts.bank_withdrawal_create.view` ("إنشاء سحب بنكي")
- دور `محاسب` في `SeedDevRolesCommand` يملك `'general_accounts.*'`.
- **النقص:** لا توجد صلاحيات مستقلة لإنشاء التحويل بين حسابين/خزائن، ولا للتعديل أو الإلغاء/الحذف أو الطباعة (بخلاف ما تم اعتماده في السندات: `vouchers.edit`, `vouchers.delete`, `vouchers.print`).

---

## 2. المتطلبات المرجعية (Reference Requirements)

استناداً إلى `docs/screens/REFERENCE_GENERAL_LEDGER_AND_BANKING.md` (§3، §4.8، §4.10، §5) و`docs/DB_SCHEMA.md` (§10.4) و`docs/DECISIONS.md`:

1. **شاشة إنشاء إيداع بنكي (`create_bank_deposit` — §4.8):**
   - الحقول: رقم السند (قراءة فقط، تسلسلي)، تاريخ السند (إلزامي)، مركز التكلفة (اختياري، الافتراضي `لا أحد`)، المبلغ (إلزامي)، البنك (إلزامي — من قائمة الحسابات البنكية)، اسم الحساب (إلزامي — من دليل الحسابات، مثل الخزينة أو المصدر المودَع منه)، ملاحظات (اختياري)، زر `حفظ`.
2. **شاشة إنشاء سحب بنكي (`create_bank_withdrawal` — §4.8):**
   - الحقول: رقم السند (قراءة فقط)، تاريخ السند (إلزامي)، مركز التكلفة (اختياري)، المبلغ (إلزامي)، البنك (إلزامي)، اسم الحساب (إلزامي — مثل الخزينة أو الحساب المستلم)، ملاحظات (اختياري)، زر `حفظ`.
3. **إدارة التحويلات البنكية (`general_accounts_bank_transfers` — §4.10 و`DB_SCHEMA.md` §10.4):**
   - دعم العمليات الثلاث في `bank_transfers.type`:
     - `transfer`: تحويل بين حسابين بنكيين (أو بين خزينة وبنك / خزينتين حسب القرار المعتمد).
     - `deposit`: إيداع بنكي.
     - `withdrawal`: سحب بنكي.
   - الحقول التصميمية في `DB_SCHEMA.md` §10.4: `transfer_number`, `date`, `fiscal_year_id`, `from_account_id`, `to_account_id`, `amount`, `fees`, `reference`, `branch_id`, `notes`, `created_by`.
   - الفلترة والبحث والعرض والطباعة في شاشة القائمة (`/general-ledger/bank-transfers`).
4. **الضوابط المعمارية المعتمدة في المشروع (`DECISIONS.md`):**
   - عزل الفروع عبر `BranchScope` مع استثناء `branches.view_all`.
   - منع أي عملية في سنة مالية مغلقة (`ClosedFiscalYearException`).
   - الترقيم عبر `DocumentSequenceService` مع `lockForUpdate` (`bank_transfer` → `TRF`).
   - القيد عبر `JournalService` فقط، وبمبالغ متوازنة وبدون تعديل/حذف بعد الترحيل.
   - واجهة RTL بأرقام قياسية `0-9` وحجم خط لا يقل عن `14px`.

---

## 3. جدول الفجوات (Gap Analysis Table)

| الوظيفة المرجعية | ما هو موجود حالياً | الملفات المرتبطة | ما هو مكتمل | ما هو ناقص | Migration؟ | الاعتماديات المحاسبية |
|---|---|---|---|---|---|---|
| **جدول ونموذج `BankTransfer`** | تصميم نصي فقط في `DB_SCHEMA.md` §10.4 | `docs/DB_SCHEMA.md` | التصميم الأولي للأعمدة | إنشاء Migration فعلي، Model `BankTransfer` مع `BelongsToBranch`, `ValidatesFiscalYear`, `SoftDeletes` وحماية السجلات المرحّلة | **نعم** | `branches`, `fiscal_years`, `accounts`, `treasuries`, `bank_accounts`, `cost_centers`, `users` |
| **قائمة التحويلات البنكية (`/general-ledger/bank-transfers`)** | مسار Placeholder يعرض `ModuleView` + عنصر قائمة + بطاقة «قريباً» | `routes/web.php:537`, `menu.config.js:339`, `GeneralLedger/Index.jsx:65-72` | المسار، القائمة، صلاحية العرض الأساسية | `BankTransferController::index()`, الفلاتر (النوع/التاريخ/البنك/الحالة/البحث)، مجاميع ملخصة، صفحة `GeneralLedger/BankTransfers/Index.jsx` | لا (يعتمد على جدول `bank_transfers`) | استعلام معزول بالفرع + صلاحيات العرض |
| **إنشاء إيداع بنكي (`create_bank_deposit`)** | مسار Placeholder + عنصر قائمة + صلاحية `general_accounts.bank_deposit_create.view` | `routes/web.php:538`, `menu.config.js:340`, `permissionLabels.json:103` | المسار، القائمة، الصلاحية | `createDeposit()`, `store()`, التحقق من الحسابات والرصيد، صفحة React للنموذج، الترحيل المحاسبي | لا (يعتمد على الجدول) | مدين: حساب البنك (`bank_account.account_id`)، دائن: حساب المصدر (`from_account_id` / الخزينة) |
| **إنشاء سحب بنكي (`create_bank_withdrawal`)** | مسار Placeholder + عنصر قائمة + صلاحية `general_accounts.bank_withdrawal_create.view` | `routes/web.php:539`, `menu.config.js:341`, `permissionLabels.json:106` | المسار، القائمة، الصلاحية | `createWithdrawal()`, `store()`, التحقق من رصيد البنك وتوفره، صفحة React للنموذج، الترحيل المحاسبي | لا (يعتمد على الجدول) | مدين: حساب المستلم (`to_account_id` / الخزينة)، دائن: حساب البنك (`bank_account.account_id`) |
| **إنشاء تحويل بنكي (`transfer`)** | غير موجود مسار إنشاء مستقل أو شاشة | `DocumentSequenceService` (`TRF`) | البادئة `TRF` في `DocumentSequenceService` | مسار `createTransfer()` (أو تبويب/زر في القائمة)، منطق التحويل بين حسابين/بنكين، الرسوم البنكية `fees` إن وُجدت | لا (يعتمد على الجدول) | مدين: الحساب المحوَّل إليه (+ مصروف الرسوم إن وجد)، دائن: الحساب المحوَّل منه |
| **الترحيل المحاسبي ومنع التكرار** | محرك `JournalService` و`findOrCreateAndPost()` جاهزان | `app/Services/AccountingService.php`, `app/Services/JournalService.php` | البنية التحتية للقيود و`uq_je_journalable_subtype` | تنفيذ `AccountingService::postBankTransfer()` + اختيار `entry_subtype` + قفل `lockForUpdate()` على رصيد المصدر | لا | `JournalService::create()`, `post()`, `accountBalance()` + حساب رسوم بنكية (عند تفعيل `fees`) |
| **العرض والإلغاء والطباعة** | غير موجود | — | — | `show()`, `cancel()` (عكس القيد عبر `JournalService::reverse()`), `print()`, صفحات `Show.jsx` و`Print.jsx` | لا | `JournalService::reverse()`، فحص السنة المالية المفتوحة |
| **ربط حماية الخزائن والبنوك والحسابات** | `Treasury`, `BankAccount`, `Account` تفحص السندات والشيكات والمدفوعات | `app/Models/Treasury.php`, `app/Models/BankAccount.php`, `app/Models/Account.php` | الحماية للموديولات السابقة | تحديث `hasOperationalLinks()` و`ensureCanDelete()` لفحص `bank_transfers` بعد إنشاء الجدول | لا | منع حذف/تعطيل حساب بنكي أو خزينة مرتبطة بتحويلات قائمة |
| **الصلاحيات الإضافية والاختبارات** | 3 صلاحيات عرض/إنشاء إيداع/إنشاء سحب فقط | `PhaseASeeder.php`, `permissionLabels.json` | 3 صلاحيات أساسية | صلاحيات التعديل/الإلغاء/الطباعة وإنشاء التحويل، تحديث `PhaseASeeder` و`permissionLabels.json`، وبناء `BankTransfersTest` | لا | متوافق مع `AuditScreenshotFixesTest` (تغطية جميع الصلاحيات بترجمة عربية) |

---

## 4. الاعتماديات (Dependencies)

1. **مغلقة وجاهزة:**
   - **الخزائن والحسابات البنكية (`Treasuries & Bank Accounts`):** توفر `treasuries` و`bank_accounts` النشطة والمرتبطة بحسابات فرعية نشطة ومعزولة فرعياً.
   - **دليل الحسابات (`Chart of Accounts`):** يوفر شجرة الحسابات الفرعية النشطة (`ValidLeafActiveAccountRule`) وحسابات `1111` (الصندوق) و`1121` (البنك).
   - **محرك القيود (`JournalService` & `AccountingService`):** يوفر `create()`, `post()`, `reverse()`, `accountBalance()`, و`findOrCreateAndPost()`.
   - **ترقيم المستندات (`DocumentSequenceService`):** يوفر ترقيم `bank_transfer` ببادئة `TRF` مع قفل `lockForUpdate`.
   - **السنة المالية وعزل الفروع (`FiscalYear`, `BranchScope`, `ValidatesFiscalYear`).**
2. **اعتماديات متأثرة ستُحدَّث ضمن المهمة:**
   - `ChartOfAccountsSeeder` / `AccountCodes`: إذا اعتُمد وجود حساب نظامي لرسوم التحويل البنكي (`fees`).
   - `Treasury`, `BankAccount`, `Account`: إضافة فحص `bank_transfers` عند الحذف/التعطيل.
   - `GeneralLedger/Index.jsx`: تحديث وسم بطاقة التحويلات البنكية من `قريباً` إلى `مفعّل`.

---

## 5. المخاطر (Risks)

1. **تضارب تصميم `DB_SCHEMA.md` §10.4 مع متطلبات العزل والترحيل الحديثة (ADR-54):**
   - `DB_SCHEMA.md` §10.4 يضع `transfer_number VARCHAR(30) UNIQUE` عالمياً (وليس مركباً مع `fiscal_year_id` و`branch_id`)، ويخلو من `status` و`cost_center_id` و`treasury_id`/`bank_account_id` الصريحة. استخدام `UNIQUE(transfer_number)` عالمياً سيفشل عند تكرار الرقم في سنة مالية جديدة أو فرع آخر.
2. **خطر التحويل بين فرعين مختلفين (Cross-Branch Transfer):**
   - إذا حوّل مستخدم بين حسابين يتبعان فرعين مختلفين، فإن قيد اليومية الواحد في `journal_entries` يرتبط بـ `branch_id` واحد فقط؛ مما يسبب عدم تطابق أرصدة الفرع عند حساب `JournalService::accountBalance($account, null, $branchId)`.
3. **خطر تداخل النطاق مع سندات القبض والصرف (`Vouchers`):**
   - في السندات النقدية (ADR-54) يمكن اختيار `cash` أو `bank` مع `contra_account_id`. إذا سُمح في التحويلات باختيار أي حساب من الدليل (بما فيه العملاء/الموردين/المصروفات)، قد تتحول التحويلات إلى بديل مكرر للسندات وتُفقد مزامنة `ContactLedgerEntry`.
4. **خطر السحب/التحويل على المكشوف أو التسابق المتزامن (Race Condition):**
   - عدم قفل صف الحساب المصدر (`lockForUpdate()`) داخل `DB::transaction()` قد يسمح بطلبين متزامنين بصرف/تحويل يتجاوز الرصيد الفعلي.
5. **خطر رسوم التحويل (`fees`) بدون حساب نظامي معتمد:**
   - إذا أُدخلت `fees > 0` دون حساب مصروف رسوم بنكية محدد أو حساب نظامي في `AccountCodes`، سيفشل الترحيل أو يختل توازن القيد.

---

## 6. القرارات المعمارية التي تحتاج اعتماداً (Architecture Decisions Requiring Approval)

وفق قيود هذا الفحص، لا يتم اتخاذ قرارات جديدة دون اعتمادك على النقاط السبع التالية:

1. **التحويل بين خزينة وبنك (أو بين حسابين): مستند واحد أم مستندان مترابطان؟**
   - *الخيار (أ) — مستند واحد (الموصى به لمطابقة `DB_SCHEMA.md` §10.4):* سجل واحد في `bank_transfers` يجمع المصدر (`from`) والوجهة (`to`) ويولّد قيداً محاسبياً واحداً متوازناً.
   - *الخيار (ب) — مستندان مترابطان:* مستند خروج من المصدر + مستند دخول للوجهة (مطلوب فقط إذا كان هناك تحويل عبر وسيط بين فرعين أو زمنين مختلفين).

2. **معالجة الإيداع البنكي (`deposit`) والسحب البنكي (`withdrawal`) ونطاق الحسابات المسموحة:**
   - هل يُلزم الإيداع/السحب بأن يكون **الطرف البنكي** `BankAccount` نشطاً للفرع، و**الطرف المقابل** إما خزينة (`Treasury`) أو أي حساب فرعي نشط من دليل الحسابات (كالشريك/الجاري/التمويل) كما في المرجع (`اسم الحساب`)، أم يُحصر في الخزائن والبنوك فقط؟
   - وهل يتم ربط `from_treasury_id` / `from_bank_account_id` و`to_treasury_id` / `to_bank_account_id` صراحةً في الجدول بجانب `from_account_id` و`to_account_id` (لتسهيل تقارير الخزينة والبنك وحماية الحذف)؟

3. **إنشاء القيود المحاسبية ومعالجة رسوم التحويل (`fees`):**
   - القيد الأساسي:
     - الإيداع (`deposit`): مدين حساب البنك (`to_account_id`) / دائن حساب المصدر (`from_account_id`).
     - السحب (`withdrawal`): مدين حساب المستلم (`to_account_id`) / دائن حساب البنك (`from_account_id`).
     - التحويل (`transfer`): مدين حساب الوجهة (`to_account_id`) / دائن حساب المصدر (`from_account_id`).
   - **بشأن الرسوم (`fees`):** إذا كانت `fees > 0`، هل نعتمد حساباً نظامياً جديداً في `AccountCodes` و`ChartOfAccountsSeeder` (مثلاً `5410` مصروف رسوم وعمولات بنكية)، أم يُختار حساب مصروف من الشاشة، أم تُؤجَّل الرسوم (`fees = 0`) في هذه المرحلة؟ (وهل يتحمل المرسِل الرسوم بحيث يخرج من المصدر `amount + fees`؟).

4. **معالجة الإلغاء والتصحيح (دورة الحالات):**
   - هل نعتمد نفس نمط **ADR-54** (`status ENUM('draft','posted','cancelled') DEFAULT 'posted'` + منع التعديل والحذف المباشر بعد الترحيل + الإلغاء عبر `JournalService::reverse()` داخل `DB::transaction`)، أم ترحيل فوري فقط بلا مسودة؟

5. **منع تكرار القيود (Idempotency):**
   - اعتماد `AccountingService::findOrCreateAndPost()` مع `journalable_type = 'BankTransfer'` و`entry_subtype` مميز (`bank_transfer` / `bank_deposit` / `bank_withdrawal`) والاستفادة من الفهرس الفريد `uq_je_journalable_subtype`، مع قفل صف `BankTransfer` بـ `lockForUpdate()` قبل الترحيل أو الإلغاء.

6. **التعامل مع اختلاف الفروع (Cross-Branch):**
   - *الخيار (أ) — تقييد العملية بنفس الفرع حالياً:* اشتراط تطابق `branch_id` لكل من الخزينة والحساب البنكي والمستند (مثل ADR-54).
   - *الخيار (ب) — دعم التحويل بين فرعين:* يتطلب تحديد آلية حساب وسيط بين الفروع وتوليد قيدين (قيد في فرع المصدر وقيد في فرع الوجهة). يرجى تحديد المعتمد.

7. **حماية الأرصدة من العمليات المتزامنة:**
   - اعتماد فحص كفاية الرصيد المتاح (`JournalService::accountBalance($fromAccountId, null, $branchId)`) قبل تنفيذ أي تحويل أو سحب أو إيداع من خزينة/بنك، مسبوقاً بقفل صف الحساب المصدر `Account::whereKey($fromAccountId)->lockForUpdate()->first()` داخل `DB::transaction()`. (هل يُطبق فحص كفاية الرصيد على الإيداع من حسابات أخرى غير الخزينة/البنك مثل جاري الشريك أم يُكتفى بفحصه عندما يكون المصدر خزينة أو حساباً بنكياً؟).

---

## 7. خطة تنفيذ مقسمة إلى مهام صغيرة مرتبة (بعد اعتماد القرارات)

1. **المرحلة 1 — توثيق القرار المعماري والبيانات (ADR-55 + DB_SCHEMA):**
   - تسجيل **ADR-55** بالقرارات المعتمدة وتحديث `docs/DB_SCHEMA.md` §10.4 (بما في ذلك `UNIQUE(fiscal_year_id, branch_id, transfer_number)`، `status`، `cost_center_id`، وروابط الخزائن/البنوك).
2. **المرحلة 2 — قاعدة البيانات والحسابات النظامية والصلاحيات:**
   - إنشاء Migration لجدول `bank_transfers`.
   - إضافة حساب الرسوم البنكية في `AccountCodes` و`ChartOfAccountsSeeder` (إذا اعتُمِدت الرسوم).
   - إضافة صلاحيات التحويل/التعديل/الإلغاء/الطباعة في `PhaseASeeder` و`permissionLabels.json`.
3. **المرحلة 3 — طبقة النماذج والخدمات المحاسبية:**
   - إنشاء `App\Models\BankTransfer` (عزل الفروع، التحقق من السنة المالية، حماية السجل المرحّل).
   - تحديث `Treasury`, `BankAccount`, `Account` للتحقق من روابط `bank_transfers` عند الحذف/التعطيل.
   - إضافة `AccountingService::postBankTransfer()` وإنشاء `App\Services\BankTransferService` (إنشاء، ترحيل، إلغاء عكسي، حذف مسودة، قفل التزامن، فحص الرصيد).
4. **المرحلة 4 — الطلبات والمتحكم والمسارات:**
   - إنشاء `StoreBankTransferRequest`, `UpdateBankTransferRequest`, `BankTransferController`.
   - استبدال المسارات الوهمية في `routes/web.php` بمسارات حقيقية مع الحفاظ على الأسماء والمسارات المرتبطة بـ `menu.config.js`.
5. **المرحلة 5 — واجهات React (RTL + 0-9 + ≥14px):**
   - بناء `GeneralLedger/BankTransfers/Index.jsx`, `Form.jsx` (يدعم التحويل والإيداع والسحب)، `Show.jsx`، و`Print.jsx`.
   - تحديث `GeneralLedger/Index.jsx` لإزالة وسم `قريباً` عن بطاقة التحويلات البنكية.
6. **المرحلة 6 — الاختبارات والتحقق النهائي:**
   - كتابة `tests/Feature/PhaseD3/BankTransfersTest.php` (الصلاحيات، القيود المتوازنة، عدم التكرار، منع الصرف/التحويل على المكشوف، عزل الفروع، السنة المغلقة، دورة المسودة والترحيل والإلغاء العكسي، الطباعة والفلاتر).
   - تشغيل اختبارات المرحلة وحزمة الحسابات العامة كاملة + `npx vite build` وتحديث `docs/PROGRESS.md`.
