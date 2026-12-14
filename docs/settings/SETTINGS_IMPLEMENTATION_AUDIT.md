# التقرير المعماري الشامل: فحص موديول الإعدادات (SETTINGS MODULE — PHASE 0: ARCHITECTURAL AUDIT)

> **تاريخ الفحص:** 2026-12-07
> **النطاق:** فحص معماري شامل للبنية الحالية لقاعدة البيانات، النماذج، المسارات، المتحكمات، الخدمات، الصلاحيات، وواجهات React، ومطابقتها مع الشاشات الـ28 في `docs/screens/SETTINGS_MODULE_FULL_DOCUMENTATION.md` والقرارات المعمارية في `docs/DB_SCHEMA.md` (ADRs).
> **الحالة:** مرحلة فحص فقط (لم يتم تعديل أي كود أو قاعدة بيانات).

---

## 1. ملخص البنية الحالية

يعتمد النظام على **Laravel 12 + Inertia.js + React 19 + Tailwind CSS v4 + MySQL 8 + Spatie Laravel Permission + Lucide React** بواجهة عربية كاملة (RTL).
فيما يخص موديول الإعدادات:
- يوجد متحكم واحد مخصص للإعدادات العامة هو `App\Http\Controllers\SettingsController`، يخدم 4 صفحات React فعلية تحت `resources/js/Pages/Settings/`:
  1. `Business.jsx` (إعدادات الشركة الأساسية)
  2. `Branches.jsx` (فروع النشاط)
  3. `ShippingCompanies.jsx` (شركات الشحن)
  4. `TaxRates.jsx` (معدلات الضرائب)
- بقية بنود قائمة الإعدادات في `resources/js/config/menu.config.js` (`/settings/invoices`, `/settings/currencies`, `/settings/barcodes`, `/settings/receipt-printers`) مربوطة في `routes/web.php` بدالة `$renderModule(...)` التي تعرض شاشات Placeholder فقط، بينما `/settings/subscription` معطل (`abort(404)` و`enabled: false`).
- **لا يوجد جدول `settings` عام** (Key-Value أو JSON) لتخزين إعدادات الشركة التفصيلية (التبويبات 13 إلى 28)، بينما توجد جداول إعدادات متخصصة في موديولات أخرى مثل `accounting_settings` و`zatca_settings` و`notification_preferences`.

---

## 2. جرد الجداول والموديلات الموجودة

### أ. الجداول الموجودة المرتبطة بالإعدادات
1. **`businesses`**:
   - الحقول: `id`, `name`, `name_en`, `logo`, `address`, `phone`, `email`, `tax_number`, `commercial_register`, `decimal_places`, `timestamps`.
   - النموذج: `App\Models\Business`.
   - الـ Seeder: `PhaseASeeder` ينشئ سجل المنشأة الافتراضي.
2. **`branches`**:
   - الحقول: `id`, `business_id` (FK), `name`, `code` (unique), `address`, `phone`, `is_active`, `timestamps`.
   - النموذج: `App\Models\Branch` (علاقات مع `business`, `warehouses`).
   - الـ Seeder: `PhaseASeeder` ينشئ الفرع الرئيسي.
3. **`warehouses`**:
   - الحقول: `id`, `branch_id` (FK), `name`, `code` (unique), `is_default`, `is_active`, `timestamps`.
   - النموذج: `App\Models\Warehouse`.
4. **`fiscal_years`** (و `fiscal_periods`):
   - الحقول: `id`, `business_id` (FK), `name`, `start_date`, `end_date`, `status` (`open`/`closed`), `closed_at`, `closed_by`, `timestamps`.
   - النموذج: `App\Models\FiscalYear` (و `FiscalPeriod`).
   - ملاحظة: تُدار حالياً من موديول المحاسبة (`FiscalClosingController`).
5. **`taxes`**:
   - الحقول: `id`, `name`, `rate` (decimal 5,2), `type` (`percentage`/`fixed`), `tax_type` (`vat_output`/`vat_input`/`other`), `account_id` (FK nullable), `is_active`, `timestamps`.
   - النموذج: `App\Models\Tax`.
   - الـ Seeder: `PhaseASeeder` ينشئ ضريبة القيمة المضافة 15% (`vat_output`).
6. **`payment_methods`**:
   - الحقول: `id`, `name`, `type` (`cash`/`bank`/`network`/`check`/`credit`/`other`), `account_id` (FK), `is_active`, `timestamps`.
   - النموذج: `App\Models\PaymentMethod`.
   - الـ Seeder: `PhaseASeeder` ينشئ طرق الدفع الأساسية (نقداً، شبكة/مدى، تحويل بنكي، شيك).
7. **`shipping_companies`**:
   - الحقول: `id`, `name`, `phone`, `is_active`, `timestamps`.
   - النموذج: `App\Models\ShippingCompany`.
8. **`currencies`**:
   - النموذج: `App\Models\Currency`.
   - الـ Seeder: `PhaseASeeder` ينشئ الريال السعودي (`SAR`) فقط التزاماً بالقرار **ADR-13**.
9. **`selling_price_groups`**:
   - النموذج: `App\Models\SellingPriceGroup` (يُستخدم في المنتجات والمبيعات).
10. **`document_sequences`**:
    - الحقول: `id`, `branch_id` (FK), `fiscal_year_id` (FK), `doc_type`, `prefix`, `last_number`, `padding`, `timestamps`.
    - الفهرس الفريد: `UNIQUE(branch_id, fiscal_year_id, doc_type)`.
    - النموذج: `App\Models\DocumentSequence`.
    - الخدمة: `App\Services\DocumentSequenceService` (تستخدم `lockForUpdate()` لتوليد الأرقام التسلسلية بأمان).
11. **`accounts`** و **`users`**:
    - موجودة ومكتملة مع Spatie Permissions (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).

### ب. الجداول الناقصة فعلياً
- لا يوجد جدول `settings` عام (لتخزين إعدادات التبويبات 13-28).
- لا يوجد جدول `invoice_schemes` أو `invoice_layouts` (لتصميم الفواتير وقوالب الطباعة).
- لا يوجد جدول `barcode_settings` (لإعدادات ملصقات الباركود).
- لا يوجد جدول `receipt_printers` (لطابعات الإيصالات الشبكية).
- لا يوجد جدول `tax_groups` أو `tax_group_items` (لمجموعات الضرائب المركبة).

---

## 3. جرد المسارات والواجهات الحالية

| المسار (`routes/web.php`) | المتحكم / الدالة | صفحة React | الحالة |
|---|---|---|---|
| `GET /settings` | `SettingsController@business` | `Settings/Business.jsx` | Partially Implemented |
| `GET /settings/business` | `SettingsController@business` | `Settings/Business.jsx` | Partially Implemented |
| `POST /settings/business` | `SettingsController@updateBusiness` | - | Partially Implemented |
| `GET /settings/branches` | `SettingsController@branches` | `Settings/Branches.jsx` | Partially Implemented |
| `POST /settings/branches` | `SettingsController@storeBranch` | - | Partially Implemented |
| `GET /settings/invoices` | `$renderModule(...)` | Placeholder | Not Implemented |
| `GET /settings/shipping-companies` | `SettingsController@shippingCompanies` | `Settings/ShippingCompanies.jsx` | Partially Implemented |
| `POST /settings/shipping-companies` | `SettingsController@storeShippingCompany` | - | Partially Implemented |
| `GET /settings/currencies` | `$renderModule(...)` | Placeholder | Deferred (ADR-13) |
| `GET /settings/barcodes` | `$renderModule(...)` | Placeholder | Not Implemented |
| `GET /settings/receipt-printers` | `$renderModule(...)` | Placeholder | Not Implemented |
| `GET /settings/tax-rates` | `SettingsController@taxRates` | `Settings/TaxRates.jsx` | Partially Implemented |
| `POST /settings/tax-rates` | `SettingsController@storeTaxRate` | - | Partially Implemented |
| `GET /settings/subscription` | `abort(404)` | - | Deferred (`enabled: false`) |

---

## 4. مصفوفة مطابقة الشاشات الـ28

| رقم الشاشة | الاسم | الموجود حالياً | النواقص | الاعتماديات | قرار التنفيذ |
|---|---|---|---|---|---|
| 1 | فروع النشاط (قائمة الفروع) | `Settings/Branches.jsx` + `SettingsController@branches` | أعمدة الموقع الإضافية (المدينة، الرمز البريدي، مجموعة السعر، تصميم الفاتورة)، أزرار التعديل والتعطيل والإعدادات | `branches`, `warehouses` | **Partially Implemented** |
| 2 | نافذة إضافة / تعديل فرع النشاط | إنشاء فرع جديد مع مستودع وخزينة في `storeBranch` | نافذة التعديل، الحقول الجغرافية والمخصصة، ربط طرق الدفع وحساباتها لكل فرع | `branches`, `payment_methods`, `accounts` | **Partially Implemented** |
| 3 | إعدادات الفاتورة للفرع | لا يوجد | شاشة كاملة لربط الفرع بقوالب الفواتير والترقيم | الشاشات 1، 4، 5 | **Not Implemented** |
| 4 | إعدادات الفواتير - نماذج الترقيم | `DocumentSequenceService` + جدول `document_sequences` | واجهة إدارة نماذج الترقيم وربطها بالـ `DocumentSequenceService` | `document_sequences`, `branches`, `fiscal_years` | **Not Implemented** |
| 5 | إعدادات الفواتير - قوالب الطباعة | لا يوجد | جدول `invoice_layouts` + واجهة تصميم/اختيار قوالب الطباعة | `branches` | **Not Implemented** |
| 6 | شركات الشحن | `Settings/ShippingCompanies.jsx` + `SettingsController` | تعديل/حذف/تعطيل متكامل وبحث متقدم | `shipping_companies` | **Partially Implemented** |
| 7 | العملات وأسعار الصرف | جدول `currencies` (SAR فقط) + Route Placeholder | منطق تعدد العملات وأسعار الصرف | `currencies` | **Deferred (ADR-13)** |
| 8 | إعدادات الباركود | Route Placeholder فقط | جدول `barcode_settings` + شاشة القائمة والإضافة | `products` | **Not Implemented** |
| 9 | طابعات الإيصالات | Route Placeholder فقط | جدول `receipt_printers` + شاشة القائمة والإضافة | `branches` (POS) | **Not Implemented** |
| 10 | معدلات الضرائب | `Settings/TaxRates.jsx` + جدول `taxes` (ضرائب فردية) | جدول وواجهة **مجموعات الضرائب** (Tax Groups) | `taxes`, `accounts` | **Partially Implemented** |
| 11 | إدارة الاشتراكات والحزم | Route معطل `abort(404)` + `enabled: false` في القائمة | نظام SaaS وبوابة دفع | قرار معماري مستقل | **Deferred** |
| 12 | إعدادات الشركة - تبويب "النشاط" | `Settings/Business.jsx` (البيانات الأساسية) | الشعار، السنة المالية الافتراضية، المنطقة الزمنية، تنسيق التاريخ، العملة | `businesses`, `fiscal_years` | **Partially Implemented** |
| 13 | إعدادات الشركة - تبويب "الضريبة" | حقول `tax_number` في `businesses` + `zatca_settings` | واجهة موحدة لإعدادات الضريبة العامة والربط مع `settings` | `businesses`, `taxes`, `zatca_settings` | **Not Implemented** |
| 14 | إعدادات الشركة - تبويب "المنتج" | لا يوجد | تخزين وقراءة إعدادات المنتجات الافتراضية (الضمان، التواريخ، الوحدات) | جدول `settings` | **Not Implemented** |
| 15 | إعدادات الشركة - تبويب "جهة اتصال" | لا يوجد | حد الائتمان الافتراضي وإعدادات العملاء/الموردين | جدول `settings` | **Not Implemented** |
| 16 | إعدادات الشركة - تبويب "البيع" | لا يوجد | إعدادات البيع الافتراضية (الخصم، الضريبة، البيع بأقل من التكلفة) | جدول `settings`, `taxes` | **Not Implemented** |
| 17 | إعدادات الشركة - تبويب "نقطة بيع" | لا يوجد | اختصارات POS وإعدادات شاشة الكاشير | جدول `settings`, `pos_sessions` | **Not Implemented** |
| 18 | إعدادات الشركة - تبويب "موديول المشتريات" | لا يوجد | إعدادات تفعيل تعديل سعر الشراء، حالة الشراء الافتراضية، إلخ | جدول `settings` | **Not Implemented** |
| 19 | إعدادات الشركة - تبويب "دفع" | `payment_methods` موجودة | إعدادات طرق الدفع الافتراضية والربط المحاسبي | جدول `settings`, `payment_methods` | **Not Implemented** |
| 20 | إعدادات الشركة - تبويب "الرئيسية" | لا يوجد | إعدادات تنبيهات انتهاء المخزون/الصلاحية في الرئيسية | جدول `settings` | **Not Implemented** |
| 21 | إعدادات الشركة - تبويب "النظام" | لا يوجد | لون الثيم، عدد العناصر في الصفحة، لغة النظام | جدول `settings` | **Not Implemented** |
| 22 | إعدادات الشركة - تبويب "الاختصارات" | `DocumentSequenceService::getDefaultPrefix` | ربط البادئات المخصصة في `settings` مع `DocumentSequenceService` | `document_sequences`, `settings` | **Not Implemented** |
| 23 | إعدادات الشركة - تبويب "البريد الإلكتروني" | لا يوجد (توجد إعدادات إشعارات مستقلة) | إعدادات SMTP الخاصة بالشركة | جدول `settings` | **Not Implemented** |
| 24 | إعدادات الشركة - تبويب "الرسائل القصيرة" | لا يوجد | إعدادات بوابة SMS | جدول `settings` | **Not Implemented** |
| 25 | إعدادات الشركة - تبويب "نقاط المكافآت" | لا يوجد | إعدادات نظام الولاء ونقاط المكافآت | جدول `settings` | **Not Implemented** |
| 26 | إعدادات الشركة - تبويب "وحدات" | `menu.config.js` يتحكم بالوحدات برمجياً | واجهة تفعيل/تعطيل الوحدات | `menu.config.js`, جدول `settings` | **Requires Architectural Decision** |
| 27 | إعدادات الشركة - تبويب "التسميات المخصصة" | لا يوجد | حقول التسميات المخصصة للفواتير والمنتجات والعملاء | جدول `settings` | **Not Implemented** |
| 28 | إعدادات الشركة - تبويب "تصفير البيانات" | لا يوجد | أداة تصفير البيانات التجريبية | قرار معماري وأمني صارم | **Deferred / Requires Architectural Decision** |

---

## 5. التعارضات المعمارية

1. **تعدد العملات (الشاشة 7):** يتعارض مع **ADR-13** الذي يقصر المرحلة الأولى على الريال السعودي (`SAR`) فقط.
2. **الفروع والمواقع (`BusinessLocations`):** التوثيق المرجعي يستخدم مصطلح `business-location`، بينما البنية المعتمدة هي `branches` + `warehouses` (ADR-07, ADR-12). يجب الاستمرار باستخدام `branches` دون إنشاء جدول موازٍ.
3. **ترقيم المستندات (الشاشتان 4 و 22):** يجب ربطهما بـ `DocumentSequenceService` وجدول `document_sequences` وعدم إنشاء محرك ترقيم منفصل.
4. **الاشتراكات (الشاشة 11):** معطلة حالياً (`enabled: false`, `abort(404)`) ولا يجوز بناؤها قبل قرار SaaS مستقل.
5. **تصفير البيانات (الشاشة 28):** ممنوع تنفيذها في هذه المرحلة لما تمثله من خطورة على البيانات.

---

## 6. الاعتماديات بين الإعدادات والموديولات

- **الفروع والمخازن (`branches`, `warehouses`):** يعتمد عليها كل من المبيعات، المشتريات، المخزون، نقاط البيع، والقيود المحاسبية (ADR-12 Global Scope).
- **معدلات الضرائب (`taxes`):** يعتمد عليها موديول المبيعات، المشتريات، POS، وZATCA.
- **طرق الدفع (`payment_methods`):** يعتمد عليها موديول المبيعات، المشتريات، الخزينة، والبنوك.
- **الترقيم التسلسلي (`document_sequences`):** يعتمد عليه كل مستند في النظام عبر `DocumentSequenceService`.

---

## 7. الجداول والحقول التي تحتاج إلى إضافة مع المبررات

1. **جدول `settings`** (Key-Value أو JSON لكل `business_id` و `group`): لتخزين إعدادات تبويبات الشركة (الشاشات 13-27) دون تضخيم جدول `businesses`.
2. **حقول إضافية في `branches`**: (اختياري حسب الحاجة: `city`, `state`, `zip_code`, `country`, `selling_price_group_id`) لدعم الشاشة 2.
3. **جداول `invoice_layouts`، `barcode_settings`، `receipt_printers`**: مطلوبة للشاشات 5، 8، 9 لأنها غير موجودة حالياً.
4. **جدول `tax_groups` و `tax_group_items`**: مطلوب للشاشة 10 لدعم مجموعات الضرائب.

*(ملاحظة: يُمنع إنشاء أي من هذه الجداول قبل تحديث `docs/DB_SCHEMA.md` واعتمادها).*

---

## 8. خطة تنفيذ مرتبة حسب الاعتماديات

- **المرحلة 1 (الأساس):** إنشاء جدول `settings` + `SettingsService` مع Caching، واستكمال تبويب "النشاط" (الشاشة 12) واستكمال CRUD الفروع (الشاشات 1، 2) وشركات الشحن (الشاشة 6) ومجموعات الضرائب (الشاشة 10).
- **المرحلة 2 (إعدادات الشركة التفصيلية):** بناء التبويبات التشغيلية (الضريبة، المنتج، جهة اتصال، البيع، المشتريات، الدفع، الرئيسية، النظام، الاختصارات - الشاشات 13-22).
- **المرحلة 3 (الفواتير والطباعة والباركود):** بناء إعدادات الفواتير وقوالب الطباعة (الشاشات 3، 4، 5) والباركود (الشاشة 8) وطابعات الإيصالات (الشاشة 9).
- **المرحلة 4 (الإعدادات المتقدمة):** البريد، SMS، نقاط المكافآت، التسميات المخصصة (الشاشات 23-25، 27).

---

## 9. خطة الاختبارات لكل مرحلة

- **اختبارات الصلاحيات (RBAC):** التأكد من رفض الوصول (403) لغير المصرح لهم عبر Spatie Permissions لكل مسار.
- **اختبارات التحقق (Validation):** اختبار الحقول الإجبارية والفريدة (مثل `branches.code`, `taxes.rate`).
- **اختبارات التكامل:** التأكد من أن تعديل `document_sequences` ينعكس فوراً في `DocumentSequenceService`، وأن إنشاء فرع ينشئ مستودعاً وخزينة افتراضية.
- **اختبارات الواجهة والبناء:** تشغيل `php artisan test` و `npm run build` بعد كل مرحلة.

---

## 10. قائمة القرارات التي تحتاج موافقة قبل التنفيذ

1. **اعتماد هيكل جدول `settings`:** هل يُفضل جدول `settings` بنمط `(business_id, group, key, value)` أم أعمدة JSON؟
2. **تبويب الوحدات (الشاشة 26):** هل يُسمح بتعطيل/تفعيل الوحدات ديناميكياً من قاعدة البيانات أم يظل التحكم عبر `menu.config.js`؟
3. **حقول الفروع الإضافية (الشاشة 2):** هل نضيف حقول العنوان التفصيلي (`city`, `zip_code`, `country`) لجدول `branches` أم نكتفي بحقل `address` الحالي؟

---

## التوصية بأول مجموعة شاشات يجب تنفيذها

نوصي بالبدء بـ **استكمال الشاشات الموجودة جزئياً + جدول `settings` الأساسي**:
1. **الشاشة 12 (تبويب النشاط)** + **الشاشات 1 و 2 (الفروع)** + **الشاشة 6 (شركات الشحن)** + **الشاشة 10 (معدلات ومجموعات الضرائب)**.
**السبب:** هذه الشاشات لها مسارات ومتحكمات وواجهات قائمة بالفعل، واستكمالها يغلق فجوة العمليات الأساسية التي تعتمد عليها المبيعات والمشتريات والمخزون بأقل مخاطرة معمارية.


---

## Settings Table Verification — Final Findings

تمت إعادة التحقق من وجود جدول `settings` في التوثيق (`docs/DB_SCHEMA.md`)، والكود الفعلي، وقاعدة البيانات الفعلية:

### 1. جدول المقارنة

| العنصر | DB_SCHEMA.md | الكود الفعلي | قاعدة البيانات | النتيجة |
|---|---|---|---|---|
| `settings` table | موثق نظرياً (`id`, `business_id`, `key`, `value`, `UNIQUE(business_id, key)`) | غير موجود (لا توجد Migration في `database/migrations/`) | غير موجود (`Schema::hasTable('settings') === false`) | **موثق فقط وغير موجود** |
| `Setting` model | مرتبط بجدول `settings` | غير موجود (`app/Models/Setting.php` غير موجود) | — | **غير موجود** |
| `SettingsService` | غير محدد | غير موجود (`app/Services/SettingsService.php` غير موجود) | — | **غير موجود** |
| `business_id` isolation | موثق عبر `UNIQUE(business_id, key)` | غير مطبق | غير مطبق | **غير موجود** |
| Caching | غير محدد | غير موجود | — | **غير موجود** |

*(ملاحظة: الموجود فعلياً في قاعدة البيانات هو `accounting_settings` و `zatca_settings` فقط، ولا يوجد جدول `settings` عام).*

### 2. القرار المعماري
- **التصنيف:** **الجدول موثق فقط وغير موجود في قاعدة البيانات.**
- **التوصية المعمارية:** إنشاء Migration لجدول `settings` مطابقاً للتعريف المعتمد في `docs/DB_SCHEMA.md` (`id`, `business_id`, `key`, `value`, `created_at`, `updated_at`, `UNIQUE(business_id, key)`)، مع إضافة `Setting` Model و `SettingsService` يدعم العزل حسب `business_id` والـ Caching كخطوة أولى في **Phase 1**.
- **جاهزية Phase 1:** المشروع **جاهز للبدء في Phase 1** فور اعتماد إنشاء جدول `settings` وتحديث `PROGRESS.md`.
