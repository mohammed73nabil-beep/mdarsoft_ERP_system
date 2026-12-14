# تدقيق المرحلة 1 والقرارات المحاسبية والمعمارية المؤجلة — موديول جهات التعامل (Contacts)

> **تاريخ الفحص الواقعي:** 2026-12-01  
> **النطاق:** فحص الكود الفعلي (`Routes`, `Controllers`, `Requests`, `Models`, `Services`, `React Pages`, `Permissions`, `Tests`) ومقارنته مع `REFERENCE_CONTACTS.md` و`contacts-gap-analysis.md` و`DECISIONS.md` و`DB_SCHEMA.md`.

---

## القسم الأول: ملخص التدقيق الواقعي (Stage 1 Audit)

### 1. الموجود بالفعل
- **المسارات والمتحكمات:** `ContactController` (الموردين، العملاء، التفعيل/التعطيل، الحذف، كشف الحساب) و`ContactGroupController` (إدارة المجموعات CRUD) مربوطة في `routes/web.php` (الأسطر 254–285).
- **النماذج وطلبات التحقق:** `Contact` (`SoftDeletes`), `ContactGroup`, `ContactLedgerEntry`, `StoreContactRequest`, `UpdateContactRequest`, `StoreContactGroupRequest`.
- **الواجهات المنفذة (10 صفحات):** `Suppliers/{Index,Create,Edit,Show}.jsx`، `Customers/{Index,Create,Edit,Show}.jsx`، `Groups/Index.jsx`، `Ledger/Show.jsx`، بالإضافة إلى نوافذ الإضافة السريعة في المبيعات والمشتريات ونقطة البيع وأذونات المخزون.
- **الربط مع الخدمات:** `SaleService` و`PurchaseService` تسجلان حركات `ContactLedgerEntry` للفواتير والدفعات والمرتجعات، و`PosCheckoutService` يفحص `credit_limit` عند البيع الآجل.
- **الاختبارات القائمة:** `ContactTest.php` (7 اختبارات) و`ContactScreensTest.php` (10 اختبارات) تنجح جميعها (`17 passed / 131 assertions`).

### 2. الناقص فعلياً (ضمن البنية الحالية دون تغيير Schema)
- **شاشة العملاء (`Customers/Index.jsx`) والموردين (`Suppliers/Index.jsx`):** غياب `DataTableToolbar` (تصدير CSV/Excel، طباعة، رؤية الأعمدة، اختيار `per_page`)، غياب فلتر `representative_id` من واجهة العملاء، غياب أعمدة موجودة بياناتها (`tax_number`, `address`, `credit_limit`, `opening_balance`, `representative`, إجمالي غير المدفوع، مستحق المرتجع)، واحتساب ملخص الرصيد للصفحة فقط بدلاً من الإجمالي الكلي المفلتر، بالإضافة لاستخدام الثيم الداكن القديم في 9 من أصل 10 شاشات.
- **شاشات التفاصيل (`Customers/Show.jsx` و`Suppliers/Show.jsx`):** `Customers/Show.jsx` لا تعرض فواتير المبيعات ولا المدفوعات ولا المرتجعات؛ و`Suppliers/Show.jsx` لا تعرض المدفوعات التفصيلية ولا المرتجعات وتوجه إلى `/purchases/list` بدون فلتر `contact_id`.
- **كشف الحساب (`Ledger/Show.jsx`):** يعرض `reference_type` كنص خام بدون تعريب نوع الحركة وبدون روابط للمستندات الأصلية (`/sales/{id}`, `/purchases/{id}`, ...).
- **مجموعات جهات التعامل (`Groups/Index.jsx`):** تفتقد البحث (`search`) واختيار `per_page` وتوحيد الثيم الفاتح وعرض أخطاء الحذف بوضوح.
- **شاشات غير مبنية (Placeholder):** `/contacts/import` و`/contacts/reports/upcoming-visits` (كلاهما يفتح `ModuleView.jsx`).

### 3. المشاكل المثبتة في الكود الفعلي
1. `ContactController::toggleActive()` بلا أي تحقق من الصلاحيات (أي مستخدم مسجل يعطّل أي عميل/مورد).
2. `ContactController::destroy()` و`ContactGroupController::destroy()` تقبلان الحذف بصلاحيات العرض فقط (`.view`)، ولا تتحققان من علاقات `saleOrders`, `saleReturns`, `purchaseReturns`, `quotations`, `saleDrafts`, `purchaseRequests`, `stockAdjustments`, `journalLines` أو وجود `opening_balance` في `contact_ledger_entries`، كما تتأثران بـ `BranchScope` في الفروع الأخرى ما لم يُستبعد النطاق عند فحص الحذف.
3. `UpdateContactRequest` يقبل تعديل `opening_balance` و`opening_balance_type` وتغيير `type` حتى بعد وجود حركات مالية.
4. `ContactController::ledger()` يقبل `contacts.customers.view` لعرض كشف حساب مورد والعكس.
5. `Pos/Screen.jsx:1023` يرسل `credit_limit: null` عند ترك الحقل فارغاً في الإضافة السريعة للعميل بينما عمود `contacts.credit_limit` في MySQL هو `NOT NULL DEFAULT 0`.
6. توليد الكود التلقائي `SUP-`/`CUS-` يستخدم `Contact::max('id')` دون `withTrashed()` ودون التحقق من عدم التكرار.
7. `StoreSaleOrderRequest` و`StorePurchaseOrderRequest` و`PosCheckoutService` تسمح باختيار جهة تعامل معطلة (`is_active = false`) أو محذوفة ناعماً أو من نوع غير متوافق.
8. `StoreContactGroupRequest` لا يمنع تكرار اسم المجموعة، ولا يمنع تغيير `type` عند وجود أعضاء غير متوافقين.

### 4. المشاكل غير المثبتة / ما تم تدقيقه وتصحيحه من الافتراضات
- **صلاحيات منفصلة (`contacts.edit`, `contacts.delete`, `contacts.customer_groups.delete`):** بالرجوع إلى `PhaseASeeder.php` و`permissionLabels.json` ومجمل الهجرات، هذه الصلاحيات **غير موجودة في قاعدة البيانات** حالياً (الموجود فقط: `contacts.view`, `contacts.suppliers.view`, `contacts.customers.view`, `contacts.customer_groups.view`, `contacts.upcoming_visits_report.view`, `contacts.import.view`, `contacts.create`). لذا يجب ضبط التحقق بالاعتماد على الأدوار والصلاحيات الموجودة فعلياً دون كسر `SeedDevRolesCommand` أو اختبارات `SaleScreensTest`/`InventoryAuditAndFeaturesTest`، مع إمكانية إضافة صلاحيات مستقلة في هجرة مستقبلية عند الطلب.
- **ملاحظة المرجع عن «المسار `/contacts/import`»:** شاشة الاستيراد غير مبنية (`Placeholder`) ولا توجد خدمة استيراد جهات اتصال بعد؛ لذا لا يجوز ربط زر «استيراد» فعلي من صفحة العملاء على شاشة Placeholder كأنها عاملة.

### 5. الشاشات التي تحتاج استكمالاً في هذه المرحلة
1. `Contacts/Customers/Index.jsx` (ثيم فاتح، `DataTableToolbar`، فلتر المندوب، `per_page`، أعمدة DB والرصيد والائتمان، تصدير CSV).
2. `Contacts/Suppliers/Index.jsx` (`DataTableToolbar`، `per_page`، أعمدة DB والرصيد المستحق والائتمان، تصدير CSV).
3. `Contacts/Customers/Show.jsx` و`Contacts/Suppliers/Show.jsx` (فواتير، مدفوعات، مرتجعات، معاينة كشف الحساب، الفلاتر الزمنية/روابط المستندات).
4. `Contacts/Ledger/Show.jsx` (ثيم فاتح، تعريب أنواع الحركات، روابط المستندات الأصلية، الطباعة).
5. `Contacts/Groups/Index.jsx` (ثيم فاتح، البحث، `per_page`، `ModalShell`، عرض رسائل الخطأ).
6. `Contacts/Customers/{Create,Edit}.jsx` و`Contacts/Suppliers/{Create,Edit}.jsx` (توحيد الثيم الفاتح و`14px+` وحماية حقل الرصيد الافتتاحي عند التعديل).

---

## القسم الثاني: Deferred Decisions & Accounting Issues

المسائل التالية **ثابتة في الكود** لكنها تتطلب **تعديل Schema (Migration)** أو **قراراً محاسبياً/معمارياً معتمداً**؛ لذلك لم يتم تنفيذها باجتهاد شخصي في هذه المرحلة وتُعرض لحسم القرار:

### 1. غياب القيد المحاسبي العام (GL) للرصيد الافتتاحي لجهات التعامل (ADR-18)
- **المشكلة:** `ContactController::suppliersStore` و`customersStore` يسجلان الرصيد الافتتاحي في `contact_ledger_entries` فقط دون إنشاء قيد يومية (`JournalEntry`) يربط `AR (1130)` أو `AP (2100)` مقابل `3500 أرصدة افتتاحية`، كما أن `AccountingService.php` لا تحتوي على دالة `postContactOpeningBalance()`.
- **دليل وجودها:** `app/Http/Controllers/ContactController.php` (الأسطر 113–130، 320–337) و`app/Services/AccountingService.php`، مقارنةً بـ ADR-18 في `docs/DB_SCHEMA.md`.
- **تأثيرها:** أي جهة تعامل تُنشأ برصيد افتتاحي > 0 تسبب فوراً عدم تطابق بين الـ Sub-ledger (`contact_ledger_entries`) وميزان المراجعة (`1130` / `2100`).
- **الحل المقترح:** إضافة `AccountingService::postContactOpeningBalance(Contact $contact, int $branchId, int $fiscalYearId)` تُنشئ قيداً مرحلاً متوازناً وتخزّن `journal_entry_id` في `contact_ledger_entries`، مع تحديد آلية معالجة الجهات القديمة ذات الرصيد الافتتاحي وتحديد `branch_id` للقيد (كون `contacts` مشتركة حسب ADR-48 بينما `JournalService` يشترط `branch_id`).
- **القرار المطلوب:** اعتماد الفرع الافتراضي/المرجعي لقيد الرصيد الافتتاحي (فرع المنشئ أم فرع رئيسي) وآلية تسوية الأرصدة الافتتاحية المسجلة سابقاً قبل الترحيل للـ GL.

### 2. عدم تعبئة `contact_ledger_entries.journal_entry_id` وحذف سطر Sub-ledger عند حذف الدفعة
- **المشكلة:** `SaleService` و`PurchaseService` تتركان `journal_entry_id = NULL` في `contact_ledger_entries`، وعند حذف دفعة (`SalePayment::deleted` / `PurchasePayment::deleted`) يُحذف سجل `ContactLedgerEntry` فيزيائياً (`DELETE`) بينما يُنشأ قيد عكسي في الأستاذ العام (`AccountingService::reverseForDocument`).
- **دليل وجودها:** `app/Services/SaleService.php`، `app/Services/PurchaseService.php`، `app/Models/SalePayment.php:60-62`، `app/Models/PurchasePayment.php:46-48`.
- **تأثيرها:** فقدان أثر التدقيق في كشف حساب العميل/المورد عند حذف دفعة مقارنةً بدفتر الأستاذ العام.
- **الحل المقترح:** ربط `journal_entry_id` في كل عملية، واستبدال الحذف الفيزيائي في الـ Sub-ledger بقيد عكسي موازٍ للقيد العكسي في GL.
- **القرار المطلوب:** الموافقة على تعديل `SaleService` و`PurchaseService` و`SalePayment`/`PurchasePayment` لاعتماد القيود العكسية في `contact_ledger_entries` بدلاً من الحذف الفيزيائي.

### 3. معاملة جهات التعامل المزدوجة (`type = 'both'`) بين حسابي AR (`1130`) و AP (`2100`)
- **المشكلة:** `Contact::getBalanceAttribute()` (السطر 99) و`ContactController::ledger()` تعاملان `both` كعميل (`debit - credit`)، بينما `suppliersIndex()` تعامل `both` كمورد (`credit - debit`)؛ كما أن `AccountingInvariantTest.php:436-439` يستبعد `both` من فحص تطابق `1130` و`2100`.
- **دليل وجودها:** `app/Models/Contact.php:85-100`، `app/Http/Controllers/ContactController.php:67, 171, 484`، `tests/Feature/PhaseD2/AccountingInvariantTest.php:436-439`.
- **تأثيرها:** ظهور رصيد مقلوب الإشارة لجهة `both` بين قائمة الموردين وصفحة عرض المورد/كشف الحساب، وتداخل ذمتي AR وAP في كشف واحد دون فصل محاسبي.
- **الحل المقترح:** توحيد عرض رصيد `both` (مثلاً عرض رصيد الذمم المدينة والذمم الدائنة منفصلين أو صافي موحد بوضوح) وتفصيل حساب `1130` مقابل `2100` في `contact_ledger_entries` (مثل فلترة حسب `reference_type` أو إضافة عمود/حساب في المستقبل).
- **القرار المطلوب:** اعتماد القاعدة المحاسبية لعرض وفصل رصيد جهات `both` بين AR وAP.

### 4. فرض سقف الائتمان (`credit_limit`) في فواتير المبيعات العادية (`SaleService`)
- **المشكلة:** `PosCheckoutService` يفحص `credit_limit` عند البيع الآجل، بينما `SaleService::create()` لا يفحص `credit_limit` نهائياً. كما أن واجهة `Customers/Create.jsx` تنص على أن `0 = بلا سقف`.
- **دليل وجودها:** `app/Services/PosCheckoutService.php:312-324` مقابل خلو `app/Services/SaleService.php` من أي فحص لـ `credit_limit`.
- **تأثيرها:** إمكانية تجاوز سقف الائتمان بالكامل عبر شاشة المبيعات (`/sales/create`).
- **الحل المقترح:** تطبيق فحص `credit_limit` داخل `SaleService::create()` عند وجود متبقٍ غير مدفوع، مع تحديد هل توجد صلاحية تجاوز سقف الائتمان للمدير أم حظر صارم.
- **القرار المطلوب:** تأكيد فرض المنع الصارم في `SaleService::create()` أم اشتراط صلاحية تجاوز (مثل `sales.override_credit_limit`).

### 5. تفعيل شريحة سعر العميل (`selling_price_group_id`) ونسبة خصم المجموعة (`contact_groups.discount_percent`) في المبيعات وPOS
- **المشكلة:** الأعمدة مخزنة في `contacts` و`contact_groups` لكنها غير مفعّلة تلقائياً في `SaleController::create()`, `PosSessionController::posScreen()`, و`SaleService::create()`.
- **دليل وجودها:** `app/Http/Controllers/SaleController.php:442`, `app/Http/Controllers/PosSessionController.php:277`.
- **تأثيرها:** نسبة الخصم وشريحة السعر المربوطة بالعميل أو مجموعته لا تُطبّق تلقائياً عند الفوترة.
- **الحل المقترح:** إرسال الحقلين مع بيانات العملاء في المبيعات وPOS وتحديد أولوية الترجيح (خصم المجموعة vs خصم الصنف vs خصم العرض الترويجي، وشريحة سعر العميل vs شريحة سعر مجموعته).
- **القرار المطلوب:** اعتماد مصفوفة أولويات التسعير والخصم داخل المبيعات وPOS.

### 6. ~~تعارض شاشة «تقرير الزيارات القادمة» وحقول المرجع وشاشة الاستيراد~~ ✅ حُسم وبُني وفق ADR-53
- **الحالة المحدّثة (2026-12-02):** بتوجيه مباشر من المستخدم وتسجيل **ADR-53** وتحديث `DB_SCHEMA.md`:
  1. تم إنشاء جدول `contact_visits` وإضافة حقول المتابعة (`next_visit_date`, `next_visit_notes`, `last_visit_date`, `last_visit_branch_id`) وحقول المرجع الـ 29 القابلة للإهمال في `contacts` دون تفعيل وحدة `Crm` المستقلة (`ADR-52`).
  2. تم بناء شاشة **تقرير الزيارات القادمة** (`/contacts/reports/upcoming-visits` — `ContactVisitController` + `UpcomingVisits.jsx`) بالكامل مع 4 مؤشرات KPI ونافذة تسجيل زيارة/جدولة موعد وسجل الزيارات وتصدير CSV.
  3. تم بناء شاشة **استيراد جهات الاتصال** (`/contacts/import` — `ContactImportController` + `Import.jsx`) بقالب الـ 29 عموداً والمعاينة الذرية Dry-Run والاستيراد ذرّياً داخل Transaction مع تسجيل مندوبي المبيعات الجدد بنسبة 0% والأرصدة الافتتاحية في Sub-ledger.
- **ما بقي خارج النطاق:** شاشة نموذج الإضافة/التعديل التفصيلية لا تزال تركز على الحقول الأساسية، وتبويبات المرفقات والأشخاص المتعددين (`contact_persons`, `contact_documents`) لم تُطلب وتبقى غير مبنية.

### 7. صلاحيات كتابة/تعديل/حذف منفصلة لجهات التعامل في جدول `permissions`
- **المشكلة:** الموجود في جدول الصلاحيات هو `contacts.view`, `contacts.suppliers.view`, `contacts.customers.view`, `contacts.customer_groups.view`, `contacts.create` فقط، ولا توجد صلاحيات `contacts.edit` أو `contacts.delete` أو `contacts.customer_groups.delete`.
- **دليل وجودها:** `database/seeders/PhaseASeeder.php`، `database/migrations/2026_11_14_000001_grant_contacts_create_permission.php`، `resources/js/config/permissionLabels.json`.
- **الحل المقترح:** إضافة صلاحيات `contacts.edit`, `contacts.delete`, `contacts.customer_groups.manage` في هجرة صلاحيات مخصصة بعد الموافقة (تم في هذه المرحلة تقييد الحذف والتعديل والتعطيل بأقصى ما تسمح به الأدوار والصلاحيات الحالية دون هجرة).
- **القرار المطلوب:** اعتماد أسماء الصلاحيات الجديدة وإسنادها للأدوار القياسية (`مدير فرع`, `محاسب`, `كاشير`).
