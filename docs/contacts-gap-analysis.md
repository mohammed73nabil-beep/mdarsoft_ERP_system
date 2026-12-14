# تقرير تحليل وتدقيق موديول جهات التعامل (Contacts Module Gap & Audit Analysis)

> **تاريخ التدقيق:** 2026-12-01  
> **النطاق:** فحص موديول جهات التعامل (`Contacts`) بالكامل مقارنةً بالمرجع (`docs/screens/REFERENCE_CONTACTS.md`) والمعمارية (`docs/DB_SCHEMA.md`، `docs/DECISIONS.md`) وقواعد العمل (`CLAUDE.md`) والكود الفعلي في المسارات، المتحكمات، طلبات التحقق، النماذج، الخدمات، الواجهات، والاختبارات.  
> **القاعدة المتبعة:** تحليل وتدقيق فقط دون تعديل أي كود أو قاعدة بيانات.

---

## ملخص تنفيذي سريع

موديول جهات التعامل **مبني جزئياً ويعمل في عملياته الأساسية (CRUD للموردين والعملاء والمجموعات وكشف الحساب البسيط والـ Sub-ledger)**، لكنه **غير مكتمل محاسبياً وأمنياً ووظيفياً** مقارنةً بالمرجع والقرارات المعمارية المعتمدة. توجد **فجوات حرجة (P0)** في التكامل المحاسبي للرصيد الافتتاحي (مخالفة ADR-18)، وإمكانية التلاعب بالرصيد الافتتاحي عند التعديل، وغياب فحص الصلاحيات في `toggleActive`، وضعف صلاحيات الحذف والتعديل، وخلل حقيقي في الإضافة السريعة للعميل من POS (`credit_limit: null` مقابل عمود `NOT NULL`)، وتضارب حساب الرصيد لجهات النوع `both`، وعدم فحص سقف الائتمان في فواتير المبيعات العادية (`SaleService`).

---

## 1. جدول المطابقة (Screen-by-Screen Comparison)

> ملاحظة: المرجع يوثّق **9 شاشات** (منها نوافذ منبثقة داخل الشاشات). التنفيذ الفعلي حوّل إضافة/تعديل جهة التعامل من نوافذ منبثقة إلى صفحات مستقلة، وفصل كشف الحساب عن شاشة الملف الشخصي، بينما بقيت شاشتا «تقرير الزيارات القادمة» و«استيراد جهات الاتصال» كواجهات تمهيدية (`Placeholder`).

| # | اسم الشاشة (المرجع) | المسار في التطبيق | التنفيذ الموجود فعلياً | عناصر المرجع الرئيسية | حالة المطابقة | النواقص الرئيسية | الأولوية |
|---|---|---|---|---|---|---|---|
| 1 | **إدارة الموردين** (`Suppliers Management`) | `/contacts/suppliers` | `ContactController::suppliersIndex` + `Contacts/Suppliers/Index.jsx` (صفحة كاملة) | 17 عموداً، شريط أدوات (تصدير CSV/Excel، طباعة، رؤية الأعمدة، عدد الصفوف)، فلاتر قابلة للطي، قائمة `خيارات` (10 إجراءات)، مجاميع مالية سفلية، زر `+ إضافة` | **موجود جزئياً** (`PARTIAL`) | غياب 11 عموداً مرجعياً (مثل: اسم النشاط، اللقب، الرقم الضريبي، فترة الدفع، الحد الائتماني، الرصيد الافتتاحي، الرصيد المسبق، تاريخ الإضافة، العنوان، مجموع المشتريات غير المدفوعة، مستحق المرتجع)، غياب أدوات `DataTableToolbar` (تصدير CSV/Excel، طباعة، رؤية العمود، `per_page`)، غياب إجراءات الصف السريعة (الدفع، فواتير المشتريات، تقرير المخزون، المستندات)، عرض إجمالي الصفحة فقط في بطاقة الملخص، عدم تطابق خط `14px` | **P1 / P2** |
| 2 | **إدارة العملاء** (`Customers Management`) | `/contacts/customers` | `ContactController::customersIndex` + `Contacts/Customers/Index.jsx` (صفحة كاملة) | 19 عموداً، شريط أدوات التصدير والطباعة ورؤية الأعمدة وعدد الصفوف، فلاتر (المجموعة، المندوب، الفرع، فئة السعر، الحالة)، قائمة `خيارات` (8 إجراءات)، مجاميع سفلية، زر `+ إضافة` | **موجود جزئياً** (`PARTIAL`) | نفس نواقص شاشة الموردين + غياب فلتر `representative_id` من الواجهة رغم دعمه في `ContactController::customersIndex`، غياب أعمدة الحد الائتماني والرصيد الافتتاحي والمبيعات غير المدفوعة ومرتجع المبيعات المستحق والرقم الضريبي والعنوان، استخدام الثيم الداكن القديم (`bg-slate-900`) المخالف لـ ADR-45 | **P1 / P2** |
| 3 | **عرض جهة الاتصال — الملف الشخصي وكشف الحساب** (`Contact Profile View`) | `/contacts/suppliers/{contact}`<br>`/contacts/customers/{contact}`<br>`/contacts/{contact}/ledger` | `Suppliers/Show.jsx` + `Customers/Show.jsx` + `Ledger/Show.jsx` | هيدر مع منسدلة تبديل جهة الاتصال، زر `إضافة خصم`، 7 تبويبات (`حساب` مع ملخص 7 بنود وتنسيقات 1/2/3 وفلتر الفرع، `المشتريات/المبيعات`، `تقرير المخزون`، `المستندات والملاحظات`، `المدفوعات`، `أنشطة`، `أشخاص الاتصال الفرعيين`) | **موجود جزئياً** (`PARTIAL`) | ملف العميل `Customers/Show.jsx` لا يعرض فواتير المبيعات ولا المرتجعات ولا المدفوعات (بعكس `Suppliers/Show.jsx` الذي يعرض أحدث أوامر الشراء فقط)؛ غياب تبويبات المدفوعات وتقرير المخزون والمستندات وأشخاص الاتصال والأنشطة؛ غياب منسدلة التبديل السريع؛ كشف الحساب يفتقد فلتر الفرع وتنسيقات الكشف 1/2/3 وتصدير CSV وبنود ملخص الحساب التفصيلية (إجمالي المشتريات/المبيعات، المرتجعات، رصيد الفترة السابقة) | **P1 / P2** |
| 4 | **إضافة / تعديل جهة اتصال** (`Add/Edit Contact Modal`) | `/contacts/suppliers/create`<br>`/contacts/suppliers/{id}/edit`<br>`/contacts/customers/create`<br>`/contacts/customers/{id}/edit`<br>+ نوافذ سريعة في `Sales/Create`, `Pos/Screen`, `Purchases/Create`, `DeliveryCreate`, `ReceivingCreate` | صفحات مستقلة (`Suppliers/Create.jsx`, `Edit.jsx`, `Customers/Create.jsx`, `Edit.jsx`) + نوافذ سريعة محدودة الحقول | Modal من 3 أقسام و53 حقلاً (الأساسية 1-18، مزيد من المعلومات 19-42، أشخاص الاتصال 43-53)، إلزامية الموبايل، دعم المودال السريع | **موجود جزئياً** (`PARTIAL`) | تم بناؤها كصفحات كاملة لا Modals (يخالف قاعدة `CLAUDE.md` في تمييز الصفحة الكاملة عن النافذة المنبثقة)، غياب حقول: الاسم التجاري/اللقب/الوسطي/العائلة، فترة الدفع، ملاحظة كشف الحساب، عنوان الشحن التفصيلي، الحقول المخصصة 1-10، وأشخاص الاتصال الفرعيين؛ عدم عزل/إزالة `opening_balance` من `UpdateContactRequest`؛ خلل إرسال `credit_limit: null` من نافذة POS السريعة | **P0 / P1 / P2** |
| 5 | **مجموعات العملاء** (`Customer Groups Management`) | `/contacts/customer-groups` | `ContactGroupController::index` + `Contacts/Groups/Index.jsx` | جدول 4 أعمدة (`اسم المجموعة`، `النسبة المئوية للحساب (%)`، `مجموعة أسعار البيع`، `خيار: تعديل/حذف`)، بحث، `عرض [25]`، Pagination، زر `+ إضافة` | **موجود جزئياً** (`PARTIAL`) | موجودة مع ميزة إضافية مفيدة (`type`: عملاء/موردين/كلاهما + `contacts_count`)، لكنها تفتقد البحث، واختيار عدد الصفوف `per_page`، والأهم أن `discount_percent` غير مربوط فعلياً بحساب الأسعار/الخصومات في المبيعات أو POS | **P1 / P2** |
| 6 | **إضافة / تعديل مجموعة العملاء** (`Add/Edit Customer Group Modal`) | `POST /contacts/customer-groups`<br>`PUT /contacts/customer-groups/{group}` | Modal داخل `Contacts/Groups/Index.jsx` | نافذة منبثقة بحقول: الاسم، نوع حساب السعر، النسبة المئوية، فئة السعر، حفظ/إغلاق | **مطابق جزئياً** (`PARTIAL`) | يعمل بشكل جيد كـ Modal؛ ينقصه تحديد `نوع حساب السعر` (`النسبة المئوية` مقابل `مجموعة أسعار البيع`) وربط تطبيقه العملي في التسعير، إضافة إلى توحيد الثيم الفاتح | **P2** |
| 7 | **تقرير الزيارات القادمة** (`Upcoming Visits Report`) | `/contacts/reports/upcoming-visits` | `Placeholder` (`ModuleView.jsx` عبر `$renderModule` في `routes/web.php:284`) | 4 بطاقات KPI (متأخرة، اليوم، خلال 7 أيام، بدون موعد)، فلاتر، جدول 12 عموداً، أزرار تسجيل زيارة وسجل الزيارات | **غير مبني** (`Placeholder`) | غير منفذ (ملاحظة معمارية: بند `contacts_upcoming_visits_report` مفعّل `enabled: true` في `menu.config.js:116` بينما موديول `Crm` معطل `enabled: false` في `menu.config.js:348` و ADR-52 — يتطلب حسم قرار معماري من المستخدم) | **P2 / قرار معماري** |
| 8 | **تسجيل زيارة / تحديد موعد** (`Log Visit Modal`) | لا يوجد مسار | غير موجود | Modal لتوثيق الزيارة وتحديد الموعد القادم (`يوم / أسبوع / شهر`) | **غير مبني** (`MISSING`) | مرتبط وظيفياً بشاشة تقرير الزيارات القادمة (يتبع نفس القرار المعماري لـ CRM/الزيارات) | **P2 / قرار معماري** |
| 9 | **استيراد جهات الاتصال** (`Import Contacts Utility`) | `/contacts/import` | `Placeholder` (`ModuleView.jsx` عبر `$renderModule` في `routes/web.php:285`) | رفع ملف CSV (29 عموداً)، تنزيل القالب، التحقق، دليل الأعمدة، الاستيراد الذري | **غير مبني** (`Placeholder`) | غير منفذ نهائياً رغم تفعيل الرابط في `menu.config.js:117` ووجود آلية استيراد مشابهة في `ProductImportController` و`SaleImportController` | **P1** |
| — | **الصفحة الرئيسية للموديول** | `/contacts` | `ModuleView.jsx` (`routes/web.php:254`) | مسار جذري للموديول | **Placeholder** | صفحة تعريفية تمهيدية؛ يمكن توجيهها إلى العملاء أو لوحة مختصرة للموديول | **P3** |

---

## 2. مراجعة الجداول والأعمدة

### 2.1 الجداول والأعمدة الموجودة حالياً
تم فحص ملفات الهجرة الفعلية (`2026_10_22_030001..030003` و`2026_11_29_221259`):

1. **جدول `contact_groups`** (`2026_10_22_030001_create_contact_groups_table.php`):
   - `id`, `name` (`varchar(191)`), `type` (`enum('customer','supplier','both')`), `discount_percent` (`decimal(5,2)`), `selling_price_group_id` (`FK -> selling_price_groups.id`, `nullOnDelete`), `created_at`, `updated_at`.
2. **جدول `contacts`** (`2026_10_22_030002_create_contacts_table.php` + `2026_11_29_221259`):
   - `id`, `type` (`enum('customer','supplier','both')`), `name` (`varchar(191)`), `code` (`varchar(50) UNIQUE NULL`), `phone` (`varchar(30) NULL`), `phone_alt` (`varchar(30) NULL`), `email` (`varchar(191) NULL`), `address` (`text NULL`), `tax_number` (`varchar(50) NULL`), `contact_group_id` (`FK -> contact_groups.id`, `nullOnDelete`), `representative_id` (`FK -> representatives.id`, `nullOnDelete`), `selling_price_group_id` (`FK -> selling_price_groups.id`, `nullOnDelete`), `credit_limit` (`decimal(18,4) NOT NULL DEFAULT 0`), `opening_balance` (`decimal(18,4) NOT NULL DEFAULT 0`), `opening_balance_type` (`enum('debit','credit') NULL`), `is_active` (`boolean DEFAULT true`), `notes` (`text NULL`), `created_at`, `updated_at`, `deleted_at` (`SoftDeletes`).
   - الفهارس: `contacts_type_contact_group_id_index` وفهرس الأداء `contacts_type_is_active_deleted_at_index`.
3. **جدول `contact_ledger_entries`** (`2026_10_22_030003_create_contact_ledger_entries_table.php`):
   - `id`, `contact_id` (`FK -> contacts.id`, `cascadeOnDelete`), `journal_entry_id` (`unsignedBigInteger NULL` — بدون FK constraint), `fiscal_year_id` (`FK -> fiscal_years.id`), `date` (`date`), `debit` (`decimal(18,4) DEFAULT 0`), `credit` (`decimal(18,4) DEFAULT 0`), `reference_type` (`varchar(50) NULL`), `reference_id` (`unsignedBigInteger NULL`), `description` (`text NULL`), `created_at` (`timestamp`).
   - الفهرس: `index(['contact_id', 'date', 'fiscal_year_id'])`.

### 2.2 الأعمدة الموجودة وغير المستخدمة (أو المستخدمة بشكل ناقص)

| الجدول | العمود | الواقع الفعلي في الكود |
|---|---|---|
| `contact_ledger_entries` | `journal_entry_id` | موجود كعمود `nullable` دون FK، و**غير مستخدم إطلاقاً** (قيمته `NULL` دائماً في `ContactController`, `PurchaseService`, `SaleService`) رغم وجود `AccountingService` في المرحلة د2. |
| `contact_groups` | `discount_percent` | يُحفظ ويُعرض في `Groups/Index.jsx` فقط، و**غير مستخدم** في أي حساب تسعير أو خصم في `SaleService` أو `SaleController` أو `PosCheckoutService` أو `Pos/Screen.jsx`. |
| `contacts` | `selling_price_group_id` | يُحفظ في `Customers/Create/Edit` وفلتر `Customers/Index`، لكنه **لا يُقرأ ولا يُرسل** عند اختيار العميل في `SaleController::create` (`select('id', 'name', 'phone', 'tax_number', 'credit_limit')`) أو `PosSessionController::posScreen` (`select('id', 'name', 'phone', 'credit_limit')`) لتطبيق شريحة سعر العميل تلقائياً. |
| `contacts` | `opening_balance` و `opening_balance_type` | تُقرأ عند الإنشاء فقط لتوليد `ContactLedgerEntry`، لكنهما **مهملان في واجهة التعديل** (`Edit.jsx`) وفي نفس الوقت **مسموح بتعديلهماً عبر `UpdateContactRequest`** فيحدث تضارب بيانات، ولا يُستخدمان في إنشاء قيد محاسبي عام (GL). |
| `contacts` | `notes` | يُستخدم كملاحظات عامة فقط؛ لا يظهر في كشف الحساب المطبوع كملاحظة كشف حساب. |

### 2.3 الأعمدة والجداول المطلوبة حسب المرجع وغير الموجودة

1. **في جدول `contacts`:**
   - **حقول الاسم والكيان:** `supplier_business_name` (اسم النشاط التجاري — مطلوب للمورد في المرجع)، `prefix` (اللقب)، `first_name` / `middle_name` / `last_name` (حالياً يوجد `name` فقط)، `landline` (الهاتف الأرضي — يوجد `phone` و `phone_alt` فقط).
   - **حقول الدفع والكشف:** `pay_term_number`، `pay_term_type` (`days` / `months`)، `statement_note` (ملاحظة كشف الحساب). (ملاحظة: في جدول المرجع تظهر أعمدة `الرصيد المسبق` و`مكافآت/النقاط` — الأول هو صافي السالب لصالح الجهة أو دفعات مقدمة دون ربط فاتورة، والثاني مؤجل بقرار ADR-41).
   - **حقول العنوان التفصيلي والشحن:** `address_line_2`, `city`, `state`, `country`, `zip_code`, `landmark`, `street_name`, `building_number`, `additional_number`, `shipping_address`, `dob` (تاريخ الميلاد في الاستيراد). (حالياً يوجد حقل نصي واحد `address`).
   - **الحقول المخصصة:** `custom_field1` إلى `custom_field10` (تظهر 1-2 في جدول العملاء، 1-4 في قالب الاستيراد، 1-10 في نافذة المزيد).
   - **متابعة الزيارات:** `next_follow_up_date`, `next_visit_note` (مرتبطة بشاشة الزيارات المعلقة بقرار CRM).
2. **جداول فرعية غير موجودة في قاعدة البيانات:**
   - **أشخاص الاتصال الفرعيين (`contact_persons`):** لمتابعة الأشخاص المرتبطين بالعميل/المورد وصلاحية دخول البوابة.
   - **مرفقات ومستندات جهات التعامل (`contact_documents` أو جدول متعدد الأشكال):** لدعم تبويب «المستندات والملاحظات».
   - **سجل الزيارات والأنشطة (`contact_visits` / `contact_activities`):** لشاشة «تقرير الزيارات القادمة» وتبويب «أنشطة».

### 2.4 هل تحتاج Migration أم يمكن تنفيذ المطلوب دون تعديل قاعدة البيانات؟

- **ما يمكن ويجب تنفيذه فوراً دون أي Migration (باستخدام البنية الحالية):**
  1. إصلاح ربط الرصيد الافتتاحي بالأستاذ العام (ADR-18) عبر `AccountingService` + ملء `contact_ledger_entries.journal_entry_id` في الحركات القائمة (`ContactController`, `PurchaseService`, `SaleService`) — كل الأعمدة موجودة بالفعل!
  2. إغلاق الثغرات الأمنية (`toggleActive`, صلاحيات CRUD، قفل `opening_balance` في `UpdateContactRequest`، حماية الحذف الكاملة، التحقق من `is_active` و `type`).
  3. إغلاق فجوة سقف الائتمان في `SaleService::create()` وإصلاح خطأ `credit_limit: null` في `Pos/Screen.jsx`.
  4. تفعيل `Contact.selling_price_group_id` و `ContactGroup.discount_percent` تلقائياً في `SaleController` / `PosSessionController` / `SaleService`.
  5. استكمال الأعمدة المتوفرة بياناتها في الواجهة (الحد الائتماني، الرصيد الافتتاحي، الرقم الضريبي، العنوان، إجمالي المبيعات/المشتريات غير المدفوعة ومستحق المرتجعات المحسوبة بالاستعلام)، وإضافة `DataTableToolbar` (CSV، Excel، طباعة، رؤية الأعمدة، `per_page`) وتوحيد الثيم (ADR-45) وخط `14px`.
  6. بناء أداة **استيراد جهات الاتصال (`/contacts/import`)** للحقول الأساسية المتوفرة في `contacts` دون الحاجة لتعديل الجدول (مع توثيق الأعمدة الاختيارية غير المدعومة إن لم تُضف).
- **ما يتطلب Migration (ويُرجى حسم نطاقه بقرار قبل التنفيذ وفق قاعدة `CLAUDE.md`):**
  - إضافة أعمدة المرجع الإضافية إلى `contacts` (`business_name`, `pay_term_number`, `pay_term_type`, `shipping_address`, تفاصيل العنوان الوطني ZATCA، `custom_field1..10`) — خصوصاً `business_name` و`pay_term` و`shipping_address` وبيانات العنوان الوطني إذا رُغب في تطابق أعلى مع شاشات المرجع وZATCA.
  - جداول `contact_persons`، `contact_documents`، `contact_visits` (في حال اعتماد تفعيلها وعدم استبعادها بقرار على غرار ADR-50/52).
  - إصلاح قيد `contacts.code` مع `SoftDeletes` أو إتاحة إعادة استخدام الكود / توليد تسلسل آمن.

---

## 3. مراجعة الأزرار والوظائف

### 3.1 أزرار مكتملة (تعمل فعلياً من الواجهة إلى الخادم)
- `+ إضافة مورد جديد` / `+ إضافة عميل جديد` (توجيه لصفحة إنشاء مستقلة في `Suppliers/Index.jsx`, `Customers/Index.jsx` وحفظ عبر `POST`).
- `حفظ` و`تعديل` البيانات الأساسية للمورد والعميل (`Suppliers/Create, Edit`, `Customers/Create, Edit`).
- `عرض التفاصيل` (`Eye`) لفتح ملف المورد أو العميل (`Suppliers/Show`, `Customers/Show`).
- `كشف الحساب` (`FileText` + زر `كشف الحساب التفصيلي`) وفتح `/contacts/{id}/ledger`.
- `طباعة كشف الحساب` (`window.print()` في `Ledger/Show.jsx` مع تنسيق `print:*`).
- `فلترة التاريخ` (`من تاريخ` / `إلى تاريخ`) و`إعادة تعيين` في كشف الحساب (`Ledger/Show.jsx`).
- `تفعيل / تعطيل` الحالة (`toggleActive` في الصف وفي صفحة العرض — مع ملاحظة الثغرة الأمنية في قسم الأمان).
- `حذف` جهة التعامل (`router.delete('/contacts/{id}')` — مع ملاحظة نقص فحص العلاقات في قسم المحاسبة).
- `تطبيق` و`إعادة تعيين` الفلاتر في قائمتي الموردين والعملاء (ما عدا غياب فلتر `representative_id` من واجهة العملاء).
- أزرار `إضافة مجموعة جديدة`، `تعديل`، `حذف`، `حفظ`، `إغلاق` في شاشة مجموعات جهات التعامل (`Groups/Index.jsx`).
- أزرار الإضافة السريعة `+ إضافة عميل سريع` / `+ إضافة مورد سريع` في `Sales/Create.jsx`, `Sales/Quotations/Create.jsx`, `Sales/Drafts/Create.jsx`, `Purchases/Create.jsx`, `DeliveryCreate.jsx`, `ReceivingCreate.jsx` (أما في `Pos/Screen.jsx` ففيه خلل مع `credit_limit: null`).

### 3.2 أزرار ووظائف موجودة ولكن ناقصة
- **نموذج إنشاء/تعديل جهة التعامل (`Create.jsx`, `Edit.jsx`):** موجود كصفحة كاملة وليس كـ Modal كما في المرجع، وينقصه زر `مزيد من المعلومات` والحقول الموسعة (اسم النشاط التجاري، فترة الدفع، العنوان الوطني المفصل، عنوان الشحن، الحقول المخصصة، وأشخاص الاتصال).
- **زر `تعديل` في `Suppliers/Edit` و`Customers/Edit`:** لا يعرض حالة الرصيد الافتتاحي كحقل مقفول للمرجعية، ولا يتيح تعديل شروط الدفع أو عنوان الشحن.
- **رابط `كل المشتريات` في `Suppliers/Show.jsx:238`:** يوجه إلى `/purchases/list` بشكل عام دون تمرير `?contact_id=${contact.id}` لفلترة فواتير ذلك المورد!
- **فلتر العملاء (`Customers/Index.jsx`):** يدعم `ContactController` التصفية بـ `representative_id` لكن الواجهة لا تعرض قائمة منسدلة للمندوب!
- **ملف العميل (`Customers/Show.jsx`):** يعرض بطاقات الائتمان ومعاينة كشف الحساب فقط، ويفتقد جدول فواتير المبيعات (موجود نظيره في `Suppliers/Show.jsx` لكنه غائب في `Customers/Show.jsx`).

### 3.3 أزرار ووظائف غير موجودة (من المرجع)
- أزرار أدوات الجدول في الموردين والعملاء والمجموعات: `تصدير إلى CSV`، `تصدير إلى Excel`، `طباعة`، `رؤية العمود`، `عرض [25] إدخالات`، وزر `التصفية` القابل للطي.
- قائمة `خيارات ▾` المجمعة في كل صف من الموردين والعملاء، وما بداخلها من إجراءات غير منفذة:
  - `الدفع` (نافذة تحصيل/سند صرف مجمّعة لجهة التعامل مباشرة من قائمتها أو ملفها).
  - `المبيعات` / `موديل المشتروات` (عرض فواتير الجهة مفلترة).
  - `تقرير المخزون` (أصناف المورد/العميل).
  - `المستندات والملاحظات` (تبويب ورفع مرفقات لجهة التعامل).
- في شاشة الملف الشخصي (`Show`):
  - منسدلة تبديل جهة الاتصال في الهيدر.
  - زر `إضافة خصم` في الهيدر.
  - فلاتر `الفرع` و`تنسيق كشف الحساب (1، 2، 3)` في تبويب كشف الحساب.
  - تبويبات `المدفوعات`، `تقرير المخزون`، `المستندات والملاحظات`، `أنشطة`، `أشخاص الاتصال الفرعيين` (`+ إضافة` شخص اتصال).
- في شاشة المجموعات (`Groups/Index.jsx`): حقل `بحث...`، `عرض [25]`، وحقل `نوع حساب السعر`.
- في شاشة `استيراد جهات الاتصال` (`/contacts/import`): زر `اختيار ملف`، `تنزيل ملف القالب`، `إرسال`، وجدول تعليمات الأعمدة الـ 29 (الشاشة حالياً `ModuleView` Placeholder).

### 3.4 أزرار ووظائف غير مطلوبة حسب القرارات المعمارية
- **عمود `مكافآت / النقاط`:** غير مطلوب حالياً استناداً إلى **ADR-41** (تأجيل نقاط المكافآت والولاء للعملاء دون إسنادها لأي وحدة).
- **خيار `السماح بتسجيل الدخول` (لبوابة العملاء/أشخاص الاتصال) والتبويبات المرتبطة بـ `Crm` (`crm::lang.contact_persons`, `أنشطة`, `تقرير الزيارات القادمة`, `تسجيل زيارة / تحديد موعد`):**
  - موديول `Crm` معطل صراحة بقرار (`enabled: false` في `menu.config.js:348`، `Route::get('/crm', fn () => abort(404))`، و**ADR-52** الذي يصنف صلاحيات `Crm` كوحدة غير موجودة).
  - **تضارب يحتاج تأكيداً:** رغم تعطيل `Crm`، بقي بند `contacts_upcoming_visits_report` مفعلاً (`enabled: true`) في `menu.config.js:116` وله مسار Placeholder في `routes/web.php:284`، كما يختبر `MenuNavigationTest` وجوده في القائمة المفعّلة (5 عناصر تحت جهات الاتصال). لذا يجب حسم هذا التعارض مع المستخدم: إما تنفيذ شاشة الزيارات داخل Contacts كما في المرجع، أو تسجيل ADR رسمي باستبعادها/تأجيلها.

---

## 4. مراجعة العمليات المحاسبية

### 4.1 الرصيد الافتتاحي (Opening Balance) — **[خلل مالي حرج P0]**
1. **كسر ADR-18 وغياب القيد المحاسبي العام (GL):**
   - ينص `docs/DB_SCHEMA.md` (ADR-18) صراحة على أن الرصيد الافتتاحي للعميل/المورد يُحوَّل **تلقائياً** لقيد محاسبي (`journal_entry` يربط `AR 1130` أو `AP 2100` مع `3500 أرصدة افتتاحية`).
   - بالرجوع إلى `ContactController::suppliersStore` (الأسطر 113-130) و`customersStore` (الأسطر 320-337) و`AccountingService.php`، تبيّن أن `ContactController` **ينشئ سجل `ContactLedgerEntry` فقط دون استدعاء `AccountingService` ودون إنشاء أي `JournalEntry`**، كما أن `AccountingService` لا يحتوي أصلاً على دالة `postContactOpeningBalance()`.
   - **الأثر:** أي جهة تعامل تُنشأ برصيد افتتاحي > 0 تُحدث فوراً **عدم تطابق (Mismatch)** بين دفتر الأستاذ المساعد (`contact_ledger_entries`) وميزان المراجعة / حسابات `1130` و `2100` في الأستاذ العام!
2. **تجاهل حماية السنة المالية المغلقة:**
   - في `ContactController.php:115` و `322`:
     ```php
     $fiscalYear = FiscalYear::where('status', 'open')->first() ?? FiscalYear::first();
     ```
     إذا لم توجد سنة مالية مفتوحة، يسقط الكود إلى `FiscalYear::first()` (التي قد تكون **مغلقة**) أو `?? 1` ويسجل حركة مالية بتاريخ اليوم دون رمي `ClosedFiscalYearException`.
3. **خلل التحديث بعد الإنشاء:**
   - عند التعديل (`suppliersUpdate` / `customersUpdate`)، لا يُحدَّث `ContactLedgerEntry` بينما يسمح `UpdateContactRequest` بتعديل `opening_balance` و`opening_balance_type` في جدول `contacts`، فيصبح `contacts.opening_balance` رقمياً مختلفاً عن الرصيد المسجل في `contact_ledger_entries`.
4. **أداة `Edit.jsx` و`StoreContactRequest`:**
   - عند إنشاء عميل أو مورد بقيمة `opening_balance = 0` لا يُكتب قيد (صحيح)، لكن عند إرسال `opening_balance: null` في طلب JSON، تحوّل `(float)` إلى `0` بينما `Contact::create($data)` قد يحاول إدراج `null` في عمود `NOT NULL` (`opening_balance`) إذا لم تُطهَّر القيمة!

### 4.2 كشف الحساب (Statement of Account / Ledger)
- المسار `/contacts/{contact}/ledger` (`ContactController::ledger`) يحسب:
  - `opening_balance` قبل `date_from` (إن وُجد `date_from`).
  - `running_balance` لكل سطر بترتيب `(date ASC, id ASC)`.
  - `period_debit`, `period_credit`, `closing_balance`.
- **الملاحظات المحاسبية المكتشفة:**
  1. **تضارب معاملة نوع `both` (عميل ومورد معاً):**
     - `ledger()` (السطر 484 و509) يفحص `$contact->type === 'supplier'` فقط؛ فإذا كان النوع `both` يعامله كعميل (`debit - credit`).
     - `suppliersIndex()` (السطر 67) يحسب `current_balance = credit - debit` لكل صفوفه بما فيها `both`.
     - `suppliersShow()` (السطر 171) يقرأ `$contact->balance` (`Contact::getBalanceAttribute()` السطر 99) الذي يرجع `debit - credit` للنوع `both`!
     - **النتيجة:** نفس جهة التعامل (`type = 'both'`) تظهر برصيد **موجب** في جدول الموردين وبنفس القيمة **سالبة** عند فتح صفحة عرض المورد أو كشف الحساب!
  2. يعتمد كشف الحساب حصراً على `contact_ledger_entries` (ولا يطابق أو يربط بـ `journal_entries` لأن `journal_entry_id` في `contact_ledger_entries` يبقى `NULL`).
  3. عند عدم تمرير `date_from`، يكون `summary.opening_balance` دائماً `0` لأن قيد `opening_balance` يُدرج ضمن `entries` في الفترة، وهذا سليم رياضياً لكنه يختلف عن صندوق «ملخص الحساب» في المرجع الذي يفصل بند «الرصيد الافتتاحي» عن فواتير الفترة ومدفوعاتها.

### 4.3 Sub-ledger ومطابقته للأستاذ العام
- **ما يعمل:**
  - `PurchaseService::receive()` يسجل `credit` بقيمة الفاتورة (`reference_type = 'PurchaseOrder'`).
  - `PurchaseService::recordPayment()` يسجل `debit` بقيمة السداد (`reference_type = 'PurchasePayment'`).
  - `PurchaseService::createReturn()` يسجل `debit` بقيمة المرتجع (`reference_type = 'PurchaseReturn'`).
  - `SaleService::create()` يسجل `debit` بقيمة الفاتورة (`reference_type = 'SaleOrder'`).
  - `SaleService::recordPayment()` يسجل `credit` بقيمة السداد (`reference_type = 'SalePayment'`).
  - `SaleService::createReturn()` يسجل `credit` بقيمة المرتجع (`SaleReturn`)، وإذا كان `refund_method === 'cash'` يسجل قيد `debit` (`SaleReturnRefund`) — مما يتطابق مع قيد الاسترداد النقدي في `AccountingService::postSaleReturn`.
- **الثغرات والفجوات الحرجة المكتشفة:**
  1. **انقطاع الربط المرجعي (`journal_entry_id = NULL`):** جميع أسطر `ContactLedgerEntry` في `SaleService` و`PurchaseService` و`ContactController` لا تعبئ `journal_entry_id`.
  2. **استبعاد نوع `both` من اختبار المطابقة (`AccountingInvariantTest.php:436-439`):** الاختبار يفحص `where('type', 'customer')` و`where('type', 'supplier')` فقط؛ وجود أي جهة بنوع `both` لها مبيعات ومشتريات سيكسر تطابق Sub-ledger مع AR (1130) و AP (2100) لأن نظامنا يستخدم جدولاً موحداً لا يفصل حركات البيع عن الشراء في حال `both` داخل AR مقابل AP!
  3. **فارق آلية حذف الدفعات (`SalePayment::deleted` / `PurchasePayment::deleted`):** عند حذف دفعة (`SaleService::deletePayment` / `PurchaseService::deletePayment`)، يقوم `AccountingService::reverseForDocument` بإنشاء **قيد عكسي** في الأستاذ العام (يحافظ على أثر التدقيق)، بينما يقوم الـ Model Event في `SalePayment.php:60` و`PurchasePayment.php:46` بعمل **`DELETE` فيزيائي** لسطر `ContactLedgerEntry` بدلاً من قيد عكسي في الـ Sub-ledger، وهذا يخفي أثر الدفعة المحذوفة من كشف الحساب المطبوع سابقاً.
  4. **ترك سجلات يتيمة عند `SoftDeletes`:** إذا حُذفت جهة تعامل لها رصيد افتتاحي (`opening_balance` فقط) عبر `ContactController::destroy()`, يبقى سجل `ContactLedgerEntry` نشطاً في الجدول (لأن `cascadeOnDelete` لا يعمل مع الحذف الناعم)، فيظل محسوباً في إجماليات الذمم!

### 4.4 سقف الائتمان (Credit Limit)
- **في POS (`PosCheckoutService.php:306-325`):** يفحص سقف الائتمان عند البيع الآجل (`$unpaidDifference > 0.0001 || is_credit`): إذا كان `credit_limit > 0` وكان `($currentBalance + $creditAttempt) > credit_limit` يرمي `InvalidArgumentException`.
- **الثغرات المكتشفة:**
  1. **غياب فحص سقف الائتمان تماماً في فواتير المبيعات العادية (`SaleService::create()` و `SaleController::store()`):** يمكن إنشاء فاتورة مبيعات آجلة بمليون ريال لعميل سقفه `1000` عبر `/sales/create` دون أي اعتراض خادمي!
  2. **خلل تقني في إضافة عميل سريع من POS (`Pos/Screen.jsx:1023`):** الكود يرسل `credit_limit: quickCustomerForm.credit_limit ? Number(...) : null`، و`StoreContactRequest` يقبل `nullable`، بينما عمود `contacts.credit_limit` في قاعدة البيانات هو **`NOT NULL DEFAULT 0`**! إرسال `null` يسبب خطأ SQL 500 عند حفظ عميل سريع من POS دون إدخال سقف ائتمان!
  3. **مفهوم `0` مقابل `NULL` (بلا حدود):** `Customers/Create.jsx:294` يكتب للمستخدم «`0 = بلا سقف`»، و`PosCheckoutService` يطبق ذلك فعلاً (`credit_limit > 0`)، لكن `Customers/Show.jsx:153` يحسب `credit_balance = max(0, credit_limit - currentBalance)` فيظهر «الائتمان المتاح: 0.00 ر.س» حتى للعميل الذي بلا سقف!

### 4.5 أرصدة العملاء والموردين
- تُحسب في `suppliersIndex` و`customersIndex` عبر `withSum('ledgerEntries ...')` (جيد لأداء القوائم ويمنع N+1).
- في `Suppliers/Index.jsx:64` و`Customers/Index.jsx:70`: البطاقة العلوية تحسب مجموع **الصفحة الحالية فقط** (`15` صفاً) وليس الإجمالي الكلي لجميع العملاء/الموردين المفلترين.
- في `Suppliers/Show.jsx:169-170`: `total_purchases` و`total_paid` تحسبان من `purchaseOrders` بينما `current_balance` يُحسب من `ledgerEntries` — في حال وجود مرتجعات مشتريات أو رصيد افتتاحي سيظهر فرق طبيعي غير مشروح في البطاقات لأن بطاقة إجمالي المرتجعات غير ظاهرة.

### 4.6 العلاقة مع المبيعات والمشتريات والمرتجعات
- **الربط المالي (Sub-ledger + GL):** الفواتير والمدفوعات والمرتجعات تكتب في `contact_ledger_entries` (والأستاذ العام عبر `AccountingService`).
- **فجوات التكامل الوظيفي:**
  1. **شريحة سعر العميل (`contacts.selling_price_group_id`):** غير محمّلة في `SaleController::create()` ولا `PosSessionController::posScreen()`، وبالتالي لا يتم تطبيق فئة السعر المربوطة بالعميل تلقائياً عند اختياره في الفاتورة أو الكاشير.
  2. **نسبة خصم المجموعة (`contact_groups.discount_percent`):** غير مفعّلة في أي شاشة بيع أو خدمة.
  3. **عدم ربط `SaleImportController` بكود جهة التعامل:** دالة `resolveOrCreateContact()` تنشئ عميلاً جديداً دون توليد `code` تلقائي ودون فحص `is_active`.
  4. **الجهات المعطلة (`is_active = false`) والمحذوفة (`deleted_at`):**
     - `StoreSaleOrderRequest` و`StorePurchaseOrderRequest` يستخدمان `exists:contacts,id` فقط، ما يسمح (خادمياً) بالبيع والشراء على عميل/مورد **معطّل** أو **محذوف ناعماً** أو من النوع الخطأ (مثلاً وضع `contact_id` لمورد في فاتورة مبيعات أو العكس)!
  5. **مرتجعات المشتريات (`PurchaseReturn`) مع استرداد نقدي:** `PurchaseService::createReturn()` يسجل دائماً `debit` في `contact_ledger_entries` دون مراعاة ما إذا تم استرداد المبلغ نقداً أم بقي كرصيد دائن، بينما `PurchaseReturn` يمتلك حقل `refund_status`.

### 4.7 صحة حساب الرصيد ومنع التكرار
- **منع التكرار:**
  - عمود `contacts.code` محمي بـ `UNIQUE` في MySQL و`Rule::unique` في `StoreContactRequest`/`UpdateContactRequest`.
  - **ثغرة في توليد الكود التلقائي (`ContactController.php:105, 312`):**
    ```php
    $lastId = Contact::max('id') ?? 0;
    $data['code'] = 'SUP-' . str_pad((string)($lastId + 1), 4, '0', STR_PAD_LEFT);
    ```
    أولاً: `Contact::max('id')` يتجاهل السجلات المحذوفة ناعماً (`SoftDeletes`)؛ فإذا حُذف آخر سجل، يتكرر `lastId + 1` مع الكود المحجوز في السجل المحذوف! ثانياً: إذا أُنشئ كود يدوي مثل `SUP-0005` ثم أُنشئ سجل خامس تلقائياً، ينهار بـ `UniqueConstraintViolationException`. ثالثاً: لا يوجد قفل تزامن أو حلقة تحقق من عدم تكرار الكود.
  - لا يوجد منع تكرار لاسم المجموعة في `contact_groups`، ولا تحذير/منع لتكرار الرقم الضريبي أو الجوال عند الحاجة.

### 4.8 التعامل مع حذف وتعطيل جهة التعامل
- **حماية الحذف (`ContactController::destroy()` الأسطر 430-446):**
  - يفحص فقط: `purchaseOrders()->exists()` و`ledgerEntries()->where('reference_type', '!=', 'opening_balance')->exists()`.
  - **ثغرات الحماية:**
    1. لا يفحص وجود `quotations`، `sale_drafts`، `purchase_requests` (`supplier_id`)، `stock_adjustments` (أذونات الصرف والإضافة)، `journal_lines` (القيود اليدوية/العامة)، `sale_orders`، `sale_returns`، `purchase_returns`.
    2. يسمح بحذف جهة تعامل عليها **رصيد افتتاحي** (`opening_balance > 0`) دون تصفيره أو منعه، فتبقى حركة `opening_balance` في `contact_ledger_entries` يتيمة وتخرّب ميزان الـ Sub-ledger!
    3. `Contact.php` لا يعرف أصلاً علاقات `saleOrders()`, `saleReturns()`, `quotations()`, `saleDrafts()`, `purchaseRequests()`, `stockAdjustments()`, `journalLines()`.
- **التعطيل (`toggleActive`):**
  - يقلب `is_active` فقط دون منع استخدام الجهة المعطلة خادمياً في `SaleService` / `PurchaseService` / `PosCheckoutService` / `QuotationController` / `PurchaseRequestController`.

### 4.9 الفروع
- وفق **ADR-48**: جهات التعامل مشتركة على مستوى المنشأة وغير معزولة بـ `BranchScope` — وهذا سليم ومنفذ في `Contact.php`.
- **الملاحظة:** عند فتح ملف المورد (`suppliersShow`) أو كشف الحساب (`ledger`) بواسطة مستخدم مقيد بفرع واحد (لا يملك `branches.view_all`)، يتم استعراض **فواتير المشتريات وحركات كشف الحساب التابعة لجميع الفروع الأخرى**، لأن `PurchaseOrder` يطبق `BranchScope` في الاستعلام المباشر لكن `ContactLedgerEntry` لا يحمل `branch_id` ولا يُصفّى بالفرع، كما أن `Suppliers/Show` لا يوضح الفرع أو يفلتره.

---

## 5. مراجعة الأمان (Security Audit)

| البند | التقييم | التفاصيل والدليل في الكود |
|---|---|---|
| **1. ثغرة غياب الصلاحية في `toggleActive` (P0)** | **حرج جداً** | في `ContactController.php:455-461`: الدالة `toggleActive()` لا تحتوي على **أي** تحقق من الصلاحيات (`abort_unless` أو middleware)! أي مستخدم مسجل دخول (حتى بلا أي صلاحيات) يمكنه إرسال `POST /contacts/{id}/toggle-active` لتعطيل أو تفعيل أي عميل أو مورد! |
| **2. استخدام صلاحيات العرض للحذف والتعديل والإنشاء (P0/P1)** | **عالي الخطورة** | • `ContactController::destroy()` (السطر 421-428) و`ContactGroupController::destroy()` (السطر 56-62) تقبلان حذف السجلات لمن يملك صلاحية العرض فقط (`contacts.suppliers.view`, `contacts.customers.view`, `contacts.customer_groups.view`)!<br>• `suppliersCreate/Edit/Update` و`customersCreate/Edit/Update` و`UpdateContactRequest` تفحص صلاحيات `.view` فقط، وبالتالي أي كاشير أو مراجع يملك `contacts.customers.view` (كما في `SeedDevRolesCommand.php:54` لدور «كاشير») يستطيع تعديل وحذف العملاء وتغيير حدود ائتمانهم!! |
| **3. إمكانية التلاعب بالرصيد الافتتاحي (P0)** | **حرج مالياً** | في `UpdateContactRequest.php:56-57`: الحقلان `opening_balance` و`opening_balance_type` مقبولان في التعديل رغم إخفائهما من شاشات `Edit.jsx`. أي مستخدم يرسل هذين الحقلين في `PUT /contacts/customers/{id}` أو `PUT /contacts/suppliers/{id}` يعدّل القيمة في جدول `contacts` دون تعديل `contact_ledger_entries` ودون إنشاء/عكس قيد يومية! |
| **4. التحقق الخادمي (`FormRequests`)** | **ناقص** | • `StoreContactRequest`: يسمح بـ `credit_limit = null` (يكسر `NOT NULL` في DB)، يسمح بـ `opening_balance = null` (يكسر `NOT NULL` في DB إذا أُرسل صراحةً كـ `null` لأن `Contact::create($data)` يمرره)، لا يشترط الجوال/الهاتف، ولا يتحقق من تطابق نوع `contact_group_id` مع نوع الجهة.<br>• `UpdateContactRequest`: يفتقد `prepareForValidation()` الموجود في `StoreContactRequest`، ولا يمنع تغيير `type` عند وجود حركات سابقة، ولا يحمي ضد قيم `null` للحقول `NOT NULL`.<br>• `StoreContactGroupRequest`: لا يمنع تكرار `name`، ولا يمنع تغيير `type` عند وجود جهات مرتبطة. |
| **5. الوصول إلى تفاصيل جهة التعامل وكشف الحساب** | **متوسط الخطورة** | • `suppliersShow` يتحقق من `$contact->isSupplier()` و`customersShow` يتحقق من `$contact->isCustomer()` (جيد).<br>• لكن `ContactController::ledger()` (السطر 465-471) يتحقق بـ `OR` بين `contacts.suppliers.view` و`contacts.customers.view` و`contacts.view` دون فحص نوع الجهة؛ أي أن من يملك صلاحية عرض العملاء فقط يستطيع قراءة كشف حساب أي مورد والعكس! |
| **6. عزل البيانات (Data Isolation)** | **جزئي** | • عزل الفروع على كيان `Contact` نفسه مستثنى بقرار **ADR-48** (مشترك للمنشأة).<br>• لكن كشف الحساب (`ledger`) وملف المورد (`suppliersShow`) لا يقيّدان الحركات المعروضة حسب فرع المستخدم، ما قد يكشف مبالغ ومعاملات الفروع الأخرى لموظف فرع واحد. |
| **7. حماية الجهات التي لها معاملات** | **ناقص** | • `destroy()` يفحص `purchaseOrders` و`ledgerEntries` غير الافتتاحية فقط (تفصيل الثغرات في 4.8).<br>• في `StoreSaleOrderRequest` و`StorePurchaseOrderRequest` لا يوجد تحقق من `is_active = true` أو `deleted_at IS NULL` أو مطابقة `type`. |
| **8. ثغرات واجهة الصلاحيات** | **متوسط** | • `Suppliers/Index.jsx:26` و`Customers/Index.jsx:27` تخفيان زر الإضافة فقط بناءً على صلاحية `.view`، بينما أزرار `تعديل` و`حذف` و`تفعيل/تعطيل` ظاهرة للجميع، كما أن `Groups/Index.jsx` لا تفحص أي صلاحيات في الواجهة. |

---

## 6. مراجعة الاختبارات (Test Coverage Audit)

تم تشغيل الاختبارات الحالية لموديول جهات التعامل (`ContactTest.php` + `ContactScreensTest.php`) وتأكيد نتائجها الفعلية: **`17 passed (131 assertions)`**. كما تم فحص اختبارات الموديولات الأخرى المرتبطة.

### 6.1 ما هو مختبر فعلياً
1. `tests/Feature/PhaseC1/ContactTest.php` (**7 اختبارات**):
   - منع تكرار `code` على مستوى DB (`QueryException`).
   - قبول `email = null` أكثر من مرة.
   - دوال `isSupplier()` و`isCustomer()` لأنواع `supplier`, `customer`, `both`.
   - تخزين `credit_limit`.
   - علاقة `contact` مع `contact_group`.
   - حساب `$contact->balance` للمورد من `ledgerEntries`.
   - عمل `SoftDeletes` على مستوى الموديل.
2. `tests/Feature/PhaseC1/ContactScreensTest.php` (**10 اختبارات**):
   - صلاحية عرض الموردين والعملاء (403 بلا صلاحية / 200 للمدير).
   - إنشاء وتخزين المورد (`SUP-` وكود مخصص) والعميل (`CUS-` التلقائي) مع تسجيل قيد `opening_balance` في `contact_ledger_entries`.
   - عرض وتعديل وتحديث بيانات المورد والعميل.
   - حساب كشف الحساب (`ledger`) مع فلتر `date_from` / `date_to` والرصيد السابق والرصيد التراكمي لمورد.
   - قلب الحالة `toggleActive` للمدير.
   - منع الحذف عند وجود `PurchaseOrder`، والحذف الناعم لعميل بلا حركات.
   - دورة حياة مجموعات العملاء (`index`, `store`, `update`, `delete`).
3. اختبارات تكامل في موديولات أخرى:
   - `InventoryAuditAndFeaturesTest.php`: اختبارا الإضافة السريعة للعميل والمورد عبر JSON (`201`, `403`, `422`).
   - `PosCheckoutTest.php`: فحص `credit_limit` ومنع البيع الآجل بلا عميل في `PosCheckoutService`.
   - `AccountingInvariantTest.php`: فحص تطابق `contact_ledger_entries` مع `AR 1130` و`AP 2100` (بدون `opening_balance` وبدون نوع `both`).

### 6.2 ما لا توجد له اختبارات إطلاقاً (ثغرات التغطية)
- **التكامل المحاسبي للرصيد الافتتاحي (ADR-18):** لا يوجد اختبار يتحقق من إنشاء قيد يومية `JournalEntry` متوازن عند إنشاء جهة تعامل برصيد افتتاحي أو مطابقته في `AccountingInvariantTest` (ولو وُجد لفشل حالياً!).
- **حماية `toggleActive` بالصلاحيات:** لا يوجد اختبار لمستخدم غير مصرح له (`403`) على `/contacts/{id}/toggle-active` (لأن الحماية غير موجودة أصلاً!).
- **صلاحيات الكتابة والحذف لمستخدم لديه صلاحية عرض فقط:** لا يوجد اختبار يمنع مستخدماً يملك `contacts.customers.view` فقط (مثل الكاشير) من الحذف أو التعديل أو التلاعب بـ `credit_limit`.
- **منع التلاعب بـ `opening_balance` عند التحديث:** لا يوجد اختبار يتحقق من رفض أو تجاهل تغيير `opening_balance` عند `PUT`.
- **حذف جهة تعامل مرتبطة بمعاملات أخرى:** لا توجد اختبارات لحماية الحذف مع `SaleOrder` (مباشرة)، `Quotation`، `SaleDraft`، `PurchaseRequest`، `StockAdjustment`، `JournalLine`، أو مع جهة لها `opening_balance > 0`.
- **سقف الائتمان في المبيعات العادية (`SaleService`):** لا يوجد اختبار لسقف الائتمان في `SaleOrderTest` أو `SaleScreensTest` (لأن الفحص غير منفذ في `SaleService`).
- **جهات النوع `both` (عميل ومورد):** لا يوجد اختبار لحساب رصيدها في القوائم vs العرض vs كشف الحساب vs التطابق مع `AR/AP`.
- **حماية الجهات المعطلة (`is_active = false`) والمحذوفة ناعماً:** لا يوجد اختبار لمنع البيع/الشراء/POS لجهة معطلة أو محذوفة.
- **عزل الفروع والصلاحيات المتقاطعة في كشف الحساب:** لا يوجد اختبار يمنع صاحب `contacts.customers.view` فقط من فتح كشف حساب مورد، أو يفحص تقييد الفرع في المعاملات المعروضة.
- **الإضافة السريعة من POS مع حقول فارغة:** لا يوجد اختبار لمسار `Pos/Screen.jsx` عند إرسال `credit_limit: null`.
- **تطبيق خصم المجموعة وفئة السعر:** لا توجد اختبارات لتطبيق `ContactGroup.discount_percent` أو `Contact.selling_price_group_id` في المبيعات/POS.
- **اختبارات واجهة React آلية (E2E / Playwright):** غير موجودة نهائياً (اختبارات `ContactScreensTest` تفحص استجابات HTTP وInertia props فقط).

---

## 7. خطة التنفيذ (Implementation Roadmap)

### 7.1 تصنيف النواقص حسب الأولوية

#### **P0 — أخطاء ومخاطر مالية وأمنية حرجة**
1. **إصلاح ثغرة `toggleActive`:** إضافة فحص الصلاحية في `ContactController::toggleActive`.
2. **فصل صلاحيات العرض عن الإنشاء/التعديل/الحذف:** منع حاملي `.view` (مثل الكاشير) من تعديل أو حذف جهات التعامل والمجموعات، وتفعيل صلاحيات مستقلة (`contacts.create`, `contacts.edit`, `contacts.delete`, `contacts.groups.*`) وتصحيح فحص `ledger()` حسب نوع الجهة.
3. **إغلاق التلاعب بالرصيد الافتتاحي عند التعديل:** إزالة/منع قبول `opening_balance` و`opening_balance_type` في `UpdateContactRequest`، ومنع تغيير `type` عند وجود معاملات أو قيود.
4. **ربط الرصيد الافتتاحي بالأستاذ العام (ADR-18) والسنة المالية:** إضافة `AccountingService::postContactOpeningBalance()` واستدعاؤها عند الإنشاء مع التحقق من وجود سنة مالية **مفتوحة** (ورمي `ClosedFiscalYearException` عند إغلاقها) وتعبئة `journal_entry_id` في `contact_ledger_entries` عبر النظام.
5. **إصلاح خطأ `credit_limit: null` في الإضافة السريعة بـ POS + تطهير القيم في `StoreContactRequest`:** تحويل `null` إلى `0` في `StoreContactRequest` و`Pos/Screen.jsx` لمنع انهيار `SQL NOT NULL`.
6. **توسيع حماية الحذف ومنع السجلات اليتيمة:** فحص كافة العلاقات (`saleOrders`, `saleReturns`, `purchaseReturns`, `quotations`, `saleDrafts`, `purchaseRequests`, `stockAdjustments`, `journalLines`, ووجود `opening_balance` في `ledgerEntries`) قبل السماح بـ `SoftDelete`.
7. **فرض سقف الائتمان في `SaleService::create()` + منع التعامل مع الجهات المعطلة/المحذوفة:** التحقق من `credit_limit` للمبيعات الآجلة العادية تماماً كـ `PosCheckoutService`، والتحقق من `is_active` و`deleted_at` و`type` عند إنشاء الفواتير والأوامر.
8. **توحيد منطق حساب الرصيد لجهات `both`:** حسم وتوحيد إشارة الرصيد بين `Contact::getBalanceAttribute()`, `suppliersIndex`, `customersIndex`, `suppliersShow`, و`ledger()`، ومراعاتها في `AccountingInvariantTest`.

#### **P1 — وظائف رئيسية ناقصة**
1. **تعبئة `journal_entry_id` وحل تزامن توليد الأكواد:** ربط قيود `SaleService` و`PurchaseService` بـ `contact_ledger_entries.journal_entry_id`، وإصلاح توليد الكود التلقائي `SUP-`/`CUS-` ليشمل `withTrashed()` وحلقة فرادة آمنة.
2. **تفعيل شريحة سعر العميل (`selling_price_group_id`) ونسبة خصم المجموعة (`discount_percent`)** تلقائياً عند اختيار العميل في `Sales/Create` و`Pos/Screen` والتحقق منها خادمياً.
3. **شاشة استيراد جهات الاتصال (`/contacts/import`):** بناء `ContactImportController` + `Contacts/Import.jsx` (تحليل CSV، قالب، معاينة/استيراد ذري، منع التكرار، حماية Formula Injection).
4. **استكمال ملف العميل (`Customers/Show.jsx`) وتقارير المعاملات:** عرض فواتير المبيعات والمرتجعات والمدفوعات في ملف العميل، وإضافة فلتر `contact_id` في الروابط من الملفات، وتصحيح بطاقة الإجمالي العام في القوائم.
5. **استكمال أعمدة المرجع المالية في القوائم وكشف الحساب:** إظهار الرقم الضريبي، الحد الائتماني، الرصيد الافتتاحي، إجمالي غير المدفوع، مستحق المرتجع، وفلاتر الكشف والفرع.

#### **P2 — تحسينات ومطابقة واجهة**
1. **أدوات القوائم المشتركة (`DataTableToolbar`):** تفعيل التصدير الخادمي CSV (مع تعقيم Formula Injection)، والطباعة، وإظهار/إخفاء الأعمدة، و`per_page` (10/25/50/100) في الموردين والعملاء والمجموعات، وتفعيل فلتر `representative_id` في `Customers/Index.jsx`.
2. **توحيد التصميم (ADR-45 + `CLAUDE.md`):** ترقية شاشات العملاء، إنشاء/تعديل/عرض الموردين، المجموعات، وكشف الحساب من الثيم الداكن القديم إلى الثيم الفاتح الموحد، والالتزام بخط `14px` كحد أدنى، وتوحيد عرض قائمة `خيارات` في الجداول.
3. **قرار وتنفيذ حقول المرجع الموسعة (إن أُقرت عبر ADR + Migration):** حقول `business_name`, `pay_term`, `shipping_address`, العنوان التفصيلي، الحقول المخصصة، `contact_persons`، `documents`، وشاشة الزيارات القادمة (بعد حسم تعارض `Crm` vs `contacts_upcoming_visits_report`).
4. **بدء نافذة الدفع السريع من صف العميل/المورد** أو الربط المباشر مع سندات القبض/الصرف عند اكتمال شاشات السندات.

#### **P3 — تحسينات اختيارية**
1. توجيه `/contacts` إلى لوحة ملخصة لموديول جهات التعامل بدلاً من `ModuleView` Placeholder، وإضافة منسدلة التبديل السريع بين جهات التعامل في صفحة `Show`.
2. تنسيقات الطباعة المتعددة لكشف الحساب (التنسيق 1، 2، 3) وزر `إضافة خصم` السريع من ملف العميل.
3. اختبارات E2E بـ Playwright لواجهات جهات التعامل.

---

### 7.2 خطة التنفيذ بالدفعات الصغيرة

> قبل أي دفعة تتطلب تعديل جداول (الدفعة 5)، يجب تحديث `docs/DB_SCHEMA.md` وتسجيل ADR في `docs/DECISIONS.md` وأخذ موافقة المستخدم الصريحة. الدفعات 1 إلى 4 لا تحتاج أي Migration.

| الدفعة | الهدف والنطاق | الملفات المتوقع تعديلها / إنشاؤها | الاختبارات المطلوبة للتحقق |
|---|---|---|---|
| **الدفعة 1: سد الثغرات الأمنية ومنع التلاعب (P0)** | • حماية `toggleActive` بالصلاحيات.<br>• فصل صلاحيات `.view` عن `.create` / `.edit` / `.delete`، وحماية `ledger()` حسب نوع الجهة.<br>• منع تعديل `opening_balance` و`opening_balance_type` وتغيير `type` بعد الحركات في `UpdateContactRequest`.<br>• إصلاح `credit_limit: null` في `StoreContactRequest` و`Pos/Screen.jsx`.<br>• توسيع علاقات `Contact.php` وفحصها في `destroy()` ومنع حذف جهة لها `opening_balance`.<br>• التحقق من `is_active` و`deleted_at` و`type` في `StoreSaleOrderRequest` و`StorePurchaseOrderRequest` و`PosCheckoutService`. | • `app/Http/Controllers/ContactController.php`<br>• `app/Http/Controllers/ContactGroupController.php`<br>• `app/Http/Requests/StoreContactRequest.php`<br>• `app/Http/Requests/UpdateContactRequest.php`<br>• `app/Http/Requests/StoreContactGroupRequest.php`<br>• `app/Http/Requests/StoreSaleOrderRequest.php`<br>• `app/Http/Requests/StorePurchaseOrderRequest.php`<br>• `app/Models/Contact.php`<br>• `app/Services/PosCheckoutService.php`<br>• `database/seeders/PhaseASeeder.php` (وصلاحيات عبر Seeder/Migration صلاحيات إن لزم)<br>• `resources/js/Pages/Pos/Screen.jsx` | • توسيع `ContactScreensTest` لاختبار 403 على `toggleActive` وحذف/تعديل بمستخدم عرض فقط (كاشير).<br>• اختبار رفض/تجاهل تعديل `opening_balance` عبر `PUT`.<br>• اختبار منع حذف جهة مرتبطة بـ `SaleOrder`, `Quotation`, `SaleDraft`, `PurchaseRequest`, `StockAdjustment`, `JournalLine`, `opening_balance`.<br>• اختبار إنشاء عميل سريع من POS بقيمة فارغة لـ `credit_limit`.<br>• اختبار منع البيع والشراء لجهة معطلة أو محذوفة أو بنوع خاطئ. |
| **الدفعة 2: التصحيح المحاسبي للرصيد الافتتاحي وسقف الائتمان وتوحيد `both` (P0)** | • تنفيذ `AccountingService::postContactOpeningBalance()` (ADR-18) وربطها في `ContactController` مع التحقق من السنة المالية المفتوحة (`ClosedFiscalYearException`).<br>• تعبئة `journal_entry_id` في `contact_ledger_entries`.<br>• فرض `credit_limit` في `SaleService::create()`.<br>• توحيد حساب الرصيد للنوع `both` عبر `Contact`, `ContactController`, و`AccountingInvariantTest`.<br>• إصلاح توليد الكود التلقائي `SUP-`/`CUS-` مع `withTrashed()` وحلقة فرادة. | • `app/Services/AccountingService.php`<br>• `app/Services/SaleService.php`<br>• `app/Services/PurchaseService.php`<br>• `app/Http/Controllers/ContactController.php`<br>• `app/Models/Contact.php` | • اختبار قيد اليومية المتوازن (`1130`/`2100` مقابل `3500`) عند إنشاء عميل/مورد برصيد افتتاحي.<br>• اختبار رمي `ClosedFiscalYearException` عند عدم وجود سنة مفتوحة.<br>• اختبار `AccountingInvariantTest` شاملاً جهات برصيد افتتاحي وجهات بنوع `both`.<br>• اختبار رفض فاتورة بيع آجلة تتجاوز `credit_limit` في `SaleService`.<br>• اختبار عدم تعارض التوليد التلقائي للأكواد بعد `SoftDelete`. |
| **الدفعة 3: استكمال التكامل الوظيفي مع المبيعات والملف الشخصي (P1)** | • تفعيل `selling_price_group_id` للعميل و`discount_percent` لمجموعة العملاء تلقائياً في `SaleController` و`PosSessionController` و`SaleService`.<br>• استكمال `Customers/Show.jsx` بعرض فواتير المبيعات والمرتجعات.<br>• إضافة الأعمدة المرجعية المحسوبة (الحد الائتماني، الرصيد الافتتاحي، غير المدفوع، مستحق المرتجع، الرقم الضريبي) في القوائم، والإجمالي العام، وفلتر `representative_id`، ومراعاة عزل الفروع في عرض المعاملات.<br>• إصلاح رابط فواتير المورد في `Suppliers/Show.jsx`. | • `app/Http/Controllers/ContactController.php`<br>• `app/Http/Controllers/SaleController.php`<br>• `app/Http/Controllers/PosSessionController.php`<br>• `app/Services/SaleService.php`<br>• `resources/js/Pages/Contacts/Customers/Index.jsx`<br>• `resources/js/Pages/Contacts/Customers/Show.jsx`<br>• `resources/js/Pages/Contacts/Suppliers/Index.jsx`<br>• `resources/js/Pages/Contacts/Suppliers/Show.jsx`<br>• `resources/js/Pages/Sales/Create.jsx`<br>• `resources/js/Pages/Pos/Screen.jsx` | • اختبار تطبيق فئة سعر العميل تلقائياً وخصم مجموعته.<br>• اختبار تحميل فواتير المبيعات والمرتجعات في `Customers/Show` وعزل فروعها.<br>• اختبار فلتر `representative_id` وبيانات الأعمدة المالية في القوائم. |
| **الدفعة 4: شاشة استيراد جهات الاتصال وأدوات الجداول وتوحيد الواجهات (P1 / P2)** | • بناء شاشة وخدمة استيراد جهات الاتصال (`/contacts/import`) عبر CSV ذري مع قالب ودليل أعمدة وتعقيم CSV.<br>• إضافة `DataTableToolbar` (CSV، Excel، طباعة، رؤية الأعمدة، `per_page`) لقوائم الموردين والعملاء والمجموعات.<br>• توحيد كافة شاشات `Contacts/*` للثيم الفاتح (ADR-45) وخط `14px`، وإخفاء أزرار التعديل/الحذف حسب الصلاحيات. | • `app/Http/Controllers/ContactImportController.php` (جديد)<br>• `routes/web.php`<br>• `resources/js/Pages/Contacts/Import.jsx` (جديد)<br>• `resources/js/Pages/Contacts/Suppliers/*`<br>• `resources/js/Pages/Contacts/Customers/*`<br>• `resources/js/Pages/Contacts/Groups/Index.jsx`<br>• `resources/js/Pages/Contacts/Ledger/Show.jsx` | • `ContactImportTest`: قالب CSV (200/403)، استيراد ذري مع رصيد افتتاحي وقيد GL، رفض المكرر، تعقيم Formula Injection، صلاحيات.<br>• اختبارات تصدير CSV الخادمي الآمن و`per_page` لقوائم الموردين والعملاء.<br>• `npm run build` نظيف دون أخطاء. |
| **الدفعة 5: بنية موسعة اختيارية/مرجعية (P2 — مشروطة بموافقة ADR + Migration)** | *(بعد حسم القرار المعماري مع المستخدم حول حقول المرجع الإضافية وشاشة الزيارات القادمة)*:<br>• إضافة حقول المرجع الإضافية (`business_name`, `pay_term`, عنوان الشحن، العنوان الوطني المفصل).<br>• جداول وبناء `contact_persons`، `contact_documents`، و/أو شاشة `UpcomingVisits` (أو تسجيل ADR باستبعادها وإطفاء رابطها في القائمة). | • تحديث `docs/DB_SCHEMA.md` و`docs/DECISIONS.md` أولاً<br>• Migrations جديدة<br>• `ContactController`, نماذج جديدة، وواجهات Modals/Tabs | • اختبارات هجرة `MigrationFreshRollbackTest` + اختبارات Feature كاملة لكل ميزة معتمدة. |

---

## 8. تحديث الحالة التنفيذية (2026-12-01)

تم تنفيذ المرحلة الاستكمالية والربط والإصلاحات غير المعتمدة على تعديل قاعدة البيانات، وتوثيق البنود المؤجلة في [`docs/contacts-deferred-decisions.md`](contacts-deferred-decisions.md):

### ما تم إنجازه فعلياً
- **الأمان والتحقق والحذف والـ Validation (دون تغيير Schema):**
  - إضافة الصلاحيات الصارمة في `ContactController::toggleActive()`, `ledger()`, `suppliersEdit()`, `customersEdit()`, `destroy()` و`ContactGroupController::destroy()` بحيث لا تُقبل صلاحيات العرض (`.view`) للحذف أو التعطيل، مع مطابقة نوع الجهة في العرض والتعديل والكشف.
  - منع التلاعب بالرصيد الافتتاحي (`opening_balance`, `opening_balance_type`) ومنع تضييق/تحويل `type` بعد وجود حركات أو قيود في `UpdateContactRequest`.
  - تطهير `credit_limit: null` -> `0` و`opening_balance: null` -> `0` والتحقق من توافق `contact_group_id` مع النوع في `StoreContactRequest`, `UpdateContactRequest`, و`Pos/Screen.jsx:1023`.
  - منع تكرار اسم المجموعة ومنع تغيير نوعها عند تعارض الأعضاء في `StoreContactGroupRequest`.
  - إصلاح توليد الكود التلقائي `SUP-`/`CUS-` ليشمل `withTrashed()` وحلقة فرادة آمنة، واشتراط سنة مالية مفتوحة (`ValidationException`) عند تسجيل رصيد افتتاحي > 0.
  - توسيع علاقات `Contact.php` و`ContactController::destroy()` لفحص 10 علاقات + `opening_balance` في `contact_ledger_entries` مع `withoutGlobalScope(BranchScope::class)` لمنع حذف جهات مرتبطة عبر أي فرع.
  - منع استخدام جهة تعامل غير نشطة أو محذوفة أو من نوع غير متوافق في `StoreSaleOrderRequest`, `StorePurchaseOrderRequest`, و`PosCheckoutService`.
- **استكمال الواجهات والربط بالباك إند (10 صفحات بالثيم الفاتح الموحد):**
  - `Customers/Index.jsx` و`Suppliers/Index.jsx`: شاشات كاملة مع بطاقات الإجمالي العام المفلتر (`metrics`)، والبحث والفلاتر (بما فيها المندوب `representative_id`)، و`DataTableToolbar` (تصدير CSV خادمي مع تعقيم Formula Injection، تصدير Excel، طباعة، التحكم بالأعمدة، `per_page`)، وأعمدة الاتصال والرصيد وحد الائتمان والضرائب والإجراءات المشروطة بالصلاحيات.
  - `Customers/Show.jsx` و`Suppliers/Show.jsx`: عرض بطاقة المعلومات، الإحصائيات والحد الائتماني (`is_unlimited_credit`)، وتبويبات الفواتير والمدفوعات والمرتجعات وكشف الحساب المدمج والفلاتر.
  - `Ledger/Show.jsx`: الفلترة الزمنية، تعريب `reference_type`، روابط المستندات الأصلية (`/sales/{id}`, `/purchases/{id}` إلخ)، التصدير CSV والطباعة.
  - `Groups/Index.jsx` و`Create.jsx` / `Edit.jsx`: توحيد الثيم الفاتح وخط `>= 14px`، البحث و`per_page`، وحماية حقل الرصيد الافتتاحي عند التعديل.
- **الاختبارات والبناء:**
  - `ContactTest.php` + `ContactScreensTest.php`: **25 اختباراً ناجحاً / 213 تأكيداً** (0 فشل).
  - الحزمة الكاملة `php artisan test`: **570 اختباراً ناجحاً / 1 فشل** (الفشل في `ReturnJournalTest::cash_sale_217_then_full_cash_return_results_in_zero_ar_and_zero_cash` بسبب تعديل سابق في `SaleService.php` غير مرتبط بجهات التعامل).
  - `npx vite build`: نجاح تام (**2678 وحدة** في **28.32s**).

### ما بقي مؤجلاً بقرار معماري/محاسبي (مفصل في `contacts-deferred-decisions.md`)
1. القيد المحاسبي العام (GL) للرصيد الافتتاحي لجهات التعامل (ADR-18).
2. تعبئة `contact_ledger_entries.journal_entry_id` واستبدال الحذف الفيزيائي لسطر الدفعة في Sub-ledger بقيد عكسي.
3. الفصل المحاسبي والعرضي لجهات `type = 'both'` بين `AR (1130)` و`AP (2100)`.
4. سياسة فرض `credit_limit` في `SaleService::create()`.
5. تفعيل `selling_price_group_id` و`contact_groups.discount_percent` تلقائياً في المبيعات وPOS.
6. تبويبات الأشخاص والمرفقات المتعددة (`contact_persons`, `contact_documents`) إن طُلبت لاحقاً (تم حسم شاشة الزيارات القادمة واستيراد جهات الاتصال الـ 29 عموداً وبناؤهما بالكامل وفق **ADR-53** بتاريخ `2026-12-02` مع اجتياز `29 tests / 294 assertions` و`npx vite build` بـ `2680` وحدة).
7. إضافة صلاحيات منفصلة (`contacts.edit`, `contacts.delete`, `contacts.customer_groups.manage`) عبر هجرة صلاحيات معتمدة.
