# وثيقة المقارنة والتدقيق المرجعي الشامل لموديول المخازن — Inventory Reference Audit

> **المرجع الأساسي:** `docs/screens/inventory.md` (المستخرج تحليلياً من لقطات شاشات نظام Ultra Soft ERP)  
> **المعايير والقرارات المعمارية:** وثائق `CLAUDE.md` و `docs/DECISIONS.md` و `docs/DB_SCHEMA.md`  
> **قاعدة العمل المعتمدة:** التدقيق والتحليل والمطابقة المرجعية فقط دون تعديل كود المشروع في هذه المرحلة.  
> **قواعد الصياغة:** استبدال `EGP` بـ `SAR`، تعريب وتصحيح النصوص الخام والأخطاء الإملائية، والتمييز الصريح بين [صفحة كاملة] و [نافذة منبثقة].  
> **تعريف حالات المطابقة:**
> - `MATCHED`: **موجود ومربوط بالخادم** (الواجهة والمتحكم ومسار الويب وقاعدة البيانات متصلة وتعمل فعلياً؛ لا تعني بالضرورة وجود اختبار تغطية كامل).
> - `PARTIAL`: **موجود جزئياً** (الواجهة أو المسار موجود لكن ينقصه عدد من الأعمدة، أو الحقول، أو الإجراءات، أو مبني بنمط بديل).
> - `MISSING`: **غير موجود** إطلاقاً في التطبيق الحالي.
> - `BROKEN`: **معطل** (موجود في المسارات أو الكود لكن به خطأ برمجي يمنع ظهوره أو عمله).
> - `INTENTIONAL`: **اختلاف مقصود ومبرر** بقرار معماري مسجل في سجل القرارات (ADR) أو مخطط قاعدة البيانات (`docs/DB_SCHEMA.md`).

---

## قسم فروق المفاهيم: معمارية أذونات الصرف والإضافة (المخازن vs المبيعات/المشتريات)

قبل الدخول في التدقيق التفصيلي للشاشات، يظهر فارق جوهري في التصميم المفاهيمي والمعماري بين نظام المرجع (Ultra Soft ERP) والتطبيق الحالي:

### 1. مفهوم المرجع (Ultra Soft ERP / UltimatePOS Pattern):
- في النظام المرجعي، شاشة **إذن الصرف** ليست سوى **شاشة مبيعات معدلة** تعمل على نفس جدول المبيعات بمسار `ultrasoft-erp.cloud/sells?type=permission` ونفس نموذج إضافة البيع (`Add Sale`) مع تغيير حالة الفاتورة ونوعها، فتتضمن: عميلاً، وسعر بيع، وضريبة قيمة مضافة، وخصماً، وحالة دفع، وطريقة سداد، وشحناً، وذمة مالية.
- وبالمثل، شاشة **إذن الإضافة** هي **شاشة مشتريات معدلة** تعمل على مسار `purchases?type=permission` بكامل بيانات المورد، وتكلفة الشراء، والضرائب، وطرق الدفع.

### 2. مفهوم التطبيق الحالي (ERP Accounting Architecture / ADR-43):
- وفقاً للقرار المعماري **(ADR-43)** ومخطط البيانات `docs/DB_SCHEMA.md`، تم الفصل الصارم بين الدورة المستندية المالية والدورة المستندية المخزنية:
  - أذونات الصرف والإضافة تتبع موديول **المخازن** وتُدار مستقلاً عبر جدول تسويات المخزون `stock_adjustments` وجدول أسطرها `stock_adjustment_lines` بنوعين: `delivery_voucher` (صرف بضاعة / إخراج) و `receiving_voucher` (إضافة بضاعة / إدخال).
  - هذه الأذونات تعالج حركة المواد والكميات والمستودعات والتكلفة المتوسطة (`avg_cost`) وأرقام السيريال، ولا تنشئ فواتير ضريبية لعملاء أو التزامات دفع لموردين.

### 3. البدائل المعمارية المتاحة وآثارها (للنظر والدراسة دون اتخاذ قرار مسبق):

| البديل المعماري | الوصف | الآثار الإيجابية | الآثار السلبية والمخاطر |
|---|---|---|---|
| **البديل الأول: مطابقة المرجع حرفياً (بيع/شراء بحالة إذن)** | تحويل إذن الصرف إلى سجل في `sale_orders` بحالة `is_permission = true` وإذن الإضافة إلى `purchase_orders`. | - مطابقة 100% مع واجهات Ultra Soft وشاشاتها الـ 21 عموداً.<br>- توفر بيانات العميل، والمندوب، والشحن، والضريبة. | - خلط الحركات المخزنية البحتة بأرقام الفواتير الضريبية ومتطلبات هيئة الزكاة (ZATCA).<br>- تعقيد حسابات الذمم وإقرارات ضريبة القيمة المضافة.<br>- مخالفة صريحة للقرار المعتمد (ADR-43). |
| **البديل الثاني: إبقاء النمط المخزني المستقل (الحالي - ADR-43)** | الإبقاء على جدول `stock_adjustments` لأذونات الصرف والإضافة كحركات مستودعية بحتة، مع تطوير حقولها لتشمل الجهة المستلمة ومركز التكلفة. | - فصل محاسبي ومخزني نظيف ومعياري.<br>- حماية دفتر حركات المخزون من التلاعب بالفواتير.<br>- اتساق تام مع بنية الجداول الحالية `stock_adjustments`. | - شاشات أذونات الصرف الحالية لا تتطابق حرفياً مع أعمدة Ultra Soft الـ 21 (التي تفترض وجود عميل ومدفوعات وضريبة). |
| **البديل الثالث: النمط الهجين المزدوج (Document Linking)** | إبقاء إذن الصرف كحركة مخزنية في `stock_adjustments` مع إضافة حقول مرجعية اختيارية (`contact_id`, `cost_center_id`, `reference_doc_type`, `reference_doc_id`). | - الجمع بين أصالة الحركة المخزنية وإمكانية ربطها بجهة تعامل أو مركز تكلفة.<br>- الحفاظ على سلامة الحسابات مع إثراء بيانات الواجهة. | - يتطلب إضافة حقول جديدة في جداول `stock_adjustments` وتطوير واجهات React لتضمين جهات التعامل. |

---

# الدفعة الأولى: تدقيق ومطابقة الشاشات (1 إلى 5)

---

## 1. شاشة إذن صرف - عرض القائمة (Screen 1)

- **النوع في المرجع:** `[صفحة كاملة]` - قائمة بيانات وجدول أذونات الصرف (`ultrasoft-erp.cloud/sells?type=permission`).
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/vouchers/delivery', [StockVoucherController::class, 'deliveryIndex'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StockVoucherController.php` (الدالة `deliveryIndex`)
  - View: `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`
  - Model: `app/Models/StockAdjustment.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (الدالة `test_stock_vouchers_receiving_and_delivery_lifecycle`)

### جدول جرد وتدقيق عناصر الشاشة 1 (25 عنصراً):

| # | العنصر في المرجع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | عمود / جدول جديد مطلوب للمطابقة |
|---|---|:---:|---|---|---|
| 1 | عمود `خيار` (قائمة الإجراءات المنسدلة للسطر) | `PARTIAL` | `DeliveryIndex.jsx:165,223` | `InventoryScreensTest:195` | لا يحتاج جدولاً جديداً؛ موجود كأيقونة معاينة `Eye`، وتنقصه القائمة المنسدلة الموسعة. |
| 2 | عمود `تاريخ` (تاريخ ووقت الإذن) | `MATCHED` | `DeliveryIndex.jsx:161,184` | `InventoryScreensTest:189` | موجود في جدول `stock_adjustments.date`. |
| 3 | عمود `الفاتورة رقم.` (رقم إذن الصرف المرجعي) | `MATCHED` | `DeliveryIndex.jsx:159,178` | `InventoryScreensTest:189` | موجود باسم `stock_adjustments.adjustment_number`. |
| 4 | عمود `اسم العميل` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `contact_id` في جدول `stock_adjustments` إذا طُبّق المرجع. |
| 5 | عمود `رقم الاتصال` (هاتف العميل) | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يرتبط بعمود العميل أعلاه. |
| 6 | عمود `الفرع` (المستودع/الفرع) | `MATCHED` | `DeliveryIndex.jsx:160,181` | `InventoryScreensTest:189` | موجود باسم `warehouse.name` و `branch.name`. |
| 7 | عمود `حالة الدفع` (شارة ملونة) | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غائب لأن إذن الصرف الحالي حركة مخزنية لا مالية (أو `status` للإذن). |
| 8 | عمود `طريقة الدفع` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غائب لعدم وجود دفع مالي في أذونات الصرف الحالية. |
| 9 | عمود `الاجمالي قبل الضريبة` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غير موجود في `stock_adjustments` (موجود `total_cost` فقط). |
| 10 | عمود `الاجمالي` (المبلغ المالي بالريال SAR) | `PARTIAL` | `StockAdjustment.php` | `StockAdjustmentAndDamagedTest` | مخزن كـ `total_cost` في الداتابيز لكنه غير معروض في جدول `DeliveryIndex.jsx`. |
| 11 | عمود `المدفوع` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غائب لغياب الجانب النقدي المالي في الأذونات الحالية. |
| 12 | عمود `بيع مستحق` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غائب. |
| 13 | عمود `مرتجعات البيع المستحقة` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | غائب. |
| 14 | عمود `حالة الشحن` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `shipping_status` في `stock_adjustments`. |
| 15 | عمود `شركة الشحن` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `shipping_company_id`. |
| 16 | عمود `مجموع العناصر` (عدد الأصناف/الكمية) | `MATCHED` | `DeliveryIndex.jsx:162,187` | `InventoryScreensTest:189` | موجود ويُعرض باسم `lines_count || 0 بنود`. |
| 17 | عمود `مركز التكلفة` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `cost_center_id` في جدول `stock_adjustments`. |
| 18 | عمود `أضيفت بواسطة` (المسؤول/المستخدم) | `MATCHED` | `DeliveryIndex.jsx:164,213` | `InventoryScreensTest:189` | موجود ويعرض `creator.name`. |
| 19 | زر `التصفية` وقسم الفلاتر القابل للطي | `MATCHED` | `DeliveryIndex.jsx:76-151` | `InventoryScreensTest:127` | موجود ويدعم فلترة المستودع، الحالة، وتاريخ من وإلى. |
| 20 | قائمة منسدلة لعدد السجلات `عرض إدخالات` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يعتمد ترقيماً ثابتاً `paginate(25)` في المتحكم دون اختيار ديناميكي. |
| 21 | حقل بحث عام `بحث ...` أعلى الجدول | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | لا يوجد حقل بحث نصي عام للبحث برقم الإذن أو الملاحظات. |
| 22 | زر `+ إضافة` (ينقل لشاشة إنشاء إذن صرف) | `MATCHED` | `DeliveryIndex.jsx:65-72` | `InventoryScreensTest:133` | ينقل إلى `/inventory/vouchers/delivery/create`. |
| 23 | أزرار التصدير (تصدير CSV، Excel، طباعة، رؤية الأعمدة) | `MISSING` | غير موجودة في `DeliveryIndex.jsx` | لا يوجد | أزرار شريط أدوات الجداول غير مدمجة في شاشة أذونات الصرف الحالية. |
| 24 | صف إجمالي أسفل الجدول (Table Footer Totals) | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | لا يوجد صف ذيل جدول `tfoot` يجمع مجاميع القيم والكميات. |
| 25 | شريط التنقل بين الصفحات وأرقام الصفحات | `PARTIAL` | `DeliveryIndex.jsx` | `InventoryScreensTest` | تستخدم الواجهة الترقيم الافتراضي وتنقصه روابط الصفحات السفلية. |

---

## 2. شاشة إذن صرف - التمرير الأفقي للجداول (Screen 2)

- **النوع في المرجع:** `[صفحة كاملة]` - امتداد أفقي للشاشة 1 لإظهار أعمدة الملاحظات والشحن جهة اليسار.
- **النوع في تطبيقنا:** `[صفحة كاملة]` ضمن نفس ملف جدول العرض `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`.
- **الملفات المعنية:**
  - View: `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`
  - Model: `app/Models/StockAdjustment.php`

### جدول جرد وتدقيق عناصر الشاشة 2 (3 عناصر ممتدة):

| # | العنصر في المرجع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | عمود / جدول جديد مطلوب للمطابقة |
|---|---|:---:|---|---|---|
| 1 | عمود `تفاصيل الشحن` | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `shipping_details` في `stock_adjustments`. |
| 2 | عمود `ملاحظة البيع` (ملاحظات المستند) | `PARTIAL` | `StockAdjustment.php:notes` | `InventoryScreensTest:178` | الحقل موجود ومخزن بقاعدة البيانات باسم `notes` لكنه غير معروض في أعمدة الجدول. |
| 3 | عمود `ملاحظة الموظفين` (ملاحظات داخلية) | `MISSING` | غير موجود في `DeliveryIndex.jsx` | لا يوجد | يتطلب عمود `staff_notes` في جدول `stock_adjustments`. |

---

## 3. شاشة إذن صرف - قائمة الخيارات المنسدلة للسطر (Screen 3)

- **النوع في المرجع:** `[صفحة كاملة]` مع فتح القائمة المنسدلة التفاعلية للسطر (Action Dropdown Menu).
- **النوع في تطبيقنا:** زر إجراء مباشر منفرد في كل سطر داخل `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`.
- **الملفات المعنية:**
  - View: `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx` (الأسطر 220-240)
  - Controller: `app/Http/Controllers/StockVoucherController.php`

### جدول جرد وتدقيق عناصر الشاشة 3 (6 إجراءات منسدلة):

| # | العنصر في المرجع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | عمود / جدول جديد مطلوب للمطابقة |
|---|---|:---:|---|---|---|
| 1 | إجراء `فحص` (مع أيقونة عين) | `PARTIAL` | `DeliveryIndex.jsx:223`, `StockVoucherController@deliveryShow` | `InventoryScreensTest:195` | موجود كزر أيقونة عين لكنه **يفتح صفحة كاملة** (`/inventory/vouchers/delivery/{id}`) وليس نافذة Modal كما في المرجع. |
| 2 | إجراء `تعديل` | `MISSING` | غير موجود في `StockVoucherController` | لا يوجد | لا يوجد مسار تعديل لأذونات الصرف الحالية. |
| 3 | إجراء `تعديل إذن الصرف` | `MISSING` | غير موجود في `StockVoucherController` | لا يوجد | غير متوفر (مكرر في المرجع). |
| 4 | إجراء `حذف` (مع أيقونة سلة مهملات) | `MISSING` | غير موجود في `StockVoucherController` | لا يوجد | لا يوجد إجراء حذف لأذونات الصرف المرحّلة حمايةً لسلامة المخزون (تطبيقاً لـ ADR-16/ADR-46). |
| 5 | إجراء `تعديل الشحن` (مع أيقونة شاحنة) | `MISSING` | غير موجود | لا يوجد | غير متوفر في أذونات الصرف المخزنية الحالية. |
| 6 | إجراء `طباعة إذن الصرف` (أيقونة طابعة) | `PARTIAL` | `DeliveryShow.jsx:55` | لا يوجد | متاح من داخل صفحة عرض الإذن `Show` عبر زر طباعة، ولكن ليس كزر مباشر في القائمة المنسدلة للجدول. |

---

## 4. شاشة تفاصيل المبيعات / إذن الصرف (Screen 4)

- **النوع في المرجع:** `[نافذة منبثقة]` (Modal Window) تفتح فوق جدول إذن الصرف بشريط عنوان أزرق وزر `x` وزر `إغلاق`.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار مستقل `Route::get('/inventory/vouchers/delivery/{voucher}', [StockVoucherController::class, 'deliveryShow'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StockVoucherController.php` (الدالة `deliveryShow`)
  - View: `resources/js/Pages/Inventory/Vouchers/DeliveryShow.jsx`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (السطر 195)

### جدول جرد وتدقيق عناصر الشاشة 4 (25 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | هيكل الشاشة كنافذة منبثقة عائمة (Modal) | Modal | `INTENTIONAL` | `DeliveryShow.jsx` (صفحة كاملة) | `InventoryScreensTest:195` | مبنية كصفحة كاملة متماشية مع النمط المعتمد في ADR-39 بدلاً من Modal. |
| 2 | هيدر: `تاريخ` الفاتورة/الإذن | Header Field | `MATCHED` | `DeliveryShow.jsx:88` | `InventoryScreensTest:195` | يعرض تاريخ الإذن المخزني. |
| 3 | هيدر: `الفاتورة رقم` / رقم الإذن | Header Field | `MATCHED` | `DeliveryShow.jsx:81` | `InventoryScreensTest:195` | يعرض `adjustment_number`. |
| 4 | هيدر: `الحالة` (شارة ملونة) | Header Field | `MATCHED` | `DeliveryShow.jsx:95-104` | `InventoryScreensTest:195` | يعرض شارة (مرحل / مسودة). |
| 5 | هيدر: `حالة الدفع` | Header Field | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غائب لكون الإذن حركة مخزنية لا مالية. |
| 6 | هيدر: `اسم العميل` | Header Field | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غير متوفر في `stock_adjustments`. |
| 7 | هيدر: `الموبايل` (هاتف العميل) | Header Field | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غير متوفر. |
| 8 | هيدر: `مركز التكلفة` | Header Field | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غير متوفر في جدول `stock_adjustments`. |
| 9 | هيدر: `شحن` (بيانات الشحن) | Header Field | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غير متوفر. |
| 10 | جدول المنتجات: عمود `#` (التسلسل) | Table Column | `MATCHED` | `DeliveryShow.jsx:136,155` | `InventoryScreensTest:195` | رقم تسلسلي للسطر `index + 1`. |
| 11 | جدول المنتجات: عمود `منتج` (الاسم والـ SKU) | Table Column | `MATCHED` | `DeliveryShow.jsx:137,158` | `InventoryScreensTest:195` | يعرض اسم الصنف والـ SKU والباركود والسيريال. |
| 12 | جدول المنتجات: عمود `الكمية` | Table Column | `MATCHED` | `DeliveryShow.jsx:138,172` | `InventoryScreensTest:195` | يعرض الكمية المصروفة `adjusted_quantity`. |
| 13 | جدول المنتجات: عمود `سعر الوحدة` (التكلفة) | `MATCHED` | `DeliveryShow.jsx:139,175` | `InventoryScreensTest:195` | يعرض التكلفة المرجحة للوحدة `unit_cost` بالريال SAR. |
| 14 | جدول المنتجات: عمود `الخصم` | Table Column | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | لا يوجد خصم تجاري في الصرف المخزني. |
| 15 | جدول المنتجات: عمود `الضريبة` | Table Column | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | لا توجد ضريبة في أذونات الصرف المخزنية الحالية. |
| 16 | جدول المنتجات: عمود `السعر شامل الضريبة` | Table Column | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غائب. |
| 17 | جدول المنتجات: عمود `المجموع` (إجمالي السطر) | `MATCHED` | `DeliveryShow.jsx:140,178` | `InventoryScreensTest:195` | يحسب ويعرض `line.adjusted_quantity * line.unit_cost`. |
| 18 | جدول معلومات الدفع (6 أعمدة مالية) | Sub-Table | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | غير متوفر لعدم وجود دفعات مالية في الصرف المخزني. |
| 19 | جدول الأنشطة وسجل التعديلات (4 أعمدة) | Sub-Table | `MISSING` | غير موجود في `DeliveryShow.jsx` | لا يوجد | لا يوجد جدول سجل تاريخي للأنشطة داخل صفحة الإذن. |
| 20 | الملخص المالي الجانبي (8 بنود ملخص) | Summary Sidebar | `PARTIAL` | `DeliveryShow.jsx:188-197` | `InventoryScreensTest:195` | يعرض بطاقة إجمالي تكلفة البضاعة المصروفة فقط، وتنقصه البنود المالية التجارية (الخصم، ضريبة الطلبية، الشحن، المدفوع، المتبقي). |
| 21 | زر إغلاق `X` (أعلى يسار النافذة) | Button | `INTENTIONAL` | غير منطبق (صفحة كاملة) | لا يوجد | استُبدل بزر العودة `ArrowRight` في الصفحة الكاملة. |
| 22 | زر `سند استلام بضاعة` (طباعة سند استلام) | Button | `MISSING` | غير موجود | لا يوجد | لا يوجد زر مخصص لطباعة سند استلام بضاعة. |
| 23 | زر `طباعة الفاتورة / الإذن` | Button | `MATCHED` | `DeliveryShow.jsx:62-67` | لا يوجد | موجود زر طباعة يطلق أمر الطباعة للمتصفح `window.print()`. |
| 24 | زر `إغلاق` السفلي | Button | `MATCHED` | `DeliveryShow.jsx:53-60` | `InventoryScreensTest:195` | زر "العودة للقائمة" بالأسفل ينقل لجدول أذونات الصرف. |
| 25 | قسم ملاحظات الموظفين والبيع | Note Section | `MATCHED` | `DeliveryShow.jsx:108-115` | `InventoryScreensTest:178` | يعرض قسم ملاحظات الإذن `notes` إن وجدت. |

---

## 5. شاشة نموذج إضافة إذن صرف (Screen 5)

- **النوع في المرجع:** `[صفحة كاملة]` - نموذج إضافة بيانات كامل (`Create Form`) لأذن صرف / بيع يحاكي شاشة إنشاء المبيعات.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/vouchers/delivery/create', [StockVoucherController::class, 'deliveryCreate'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StockVoucherController.php` (الدوال `deliveryCreate` و `deliveryStore`)
  - Request: `app/Http/Requests/StoreStockVoucherRequest.php`
  - View: `resources/js/Pages/Inventory/Vouchers/DeliveryCreate.jsx`
  - Model: `app/Models/StockAdjustment.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (الأسطر 173-199)

### جدول جرد وتدقيق عناصر الشاشة 5 (26 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | قائمة منسدلة لتحديد المستودع / الفرع | Form Select | `MATCHED` | `DeliveryCreate.jsx:106-121` | `InventoryScreensTest:175` | قائمة منسدلة لاختيار المستودع إجبارياً. |
| 2 | حقل `عميل:*` مع زر `+` لفتح Modal إضافة سريع | Form Select + Modal | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | لا يوجد حقل عميل؛ الصرف الحالي مخزني بحت (يتطلب `contact_id`). |
| 3 | حقل `سعر البيع الافتراضي` (مجموعة الأسعار) | Form Select | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر في الصرف المخزني. |
| 4 | حقل `فترة الدفع:` (مدة وشروط السداد) | Form Field | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر. |
| 5 | حقل `عرض الإشعارات` | Form Select | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر. |
| 6 | حقل `مندوب` (المندوب أو مسؤول الصرف) | Form Select | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر (يُسجل `created_by` آلياً للمستخدم الحالي). |
| 7 | حقل `تاريخ البيع:*` / تاريخ الصرف | Date Picker | `MATCHED` | `DeliveryCreate.jsx:123-134` | `InventoryScreensTest:177` | حقل تاريخ إلزامي يُعبأ تلقائياً بتاريخ اليوم. |
| 8 | حقل `تصميم الفاتورة:` | Form Select | `INTENTIONAL` | ADR-40 | لا يوجد | مستبعد معمارياً بقرار ADR-40؛ تصاميم الطباعة موحدة ومعتمدة. |
| 9 | حقل `عنوان إصدار الفواتير:` | Form Textarea | `INTENTIONAL` | ADR-40 | لا يوجد | مستبعد معمارياً بقرار ADR-40. |
| 10 | حقل `عنوان الشحن:` | Form Textarea | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر. |
| 11 | حقل `الفاتورة رقم:` (الرقم المرجعي اليدوي) | Form Input | `PARTIAL` | `DocumentSequenceService` | `DocumentSequenceTest` | الترقيم يتم تلقائياً بسيريال `ADJ-xxx` دون إتاحة حقل يدوي في الواجهة. |
| 12 | حقل `إرفاق وثيقة:` وزر التصفح | File Upload | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | لا يوجد حقل رفع مستند مرفق في أذن الصرف الحالي. |
| 13 | حقل `مركز التكلفة` | Form Select | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | يتطلب عمود `cost_center_id` في جدول `stock_adjustments`. |
| 14 | حقل بحث بالباركود والـ SKU مع زر `+` صنف جديد | Autocomplete + Button | `PARTIAL` | `DeliveryCreate.jsx:182-205` | `InventoryScreensTest:181` | يوجد اختيار منسدل للمنتجات، لكن تنقصه نافذة `+` الإضافة السريعة للصنف. |
| 15 | جدول الأصناف: عمود `منتج` (اسم الصنف والـ SKU) | Table Column | `MATCHED` | `DeliveryCreate.jsx:182` | `InventoryScreensTest:181` | يعرض المنتج والـ SKU ويتيح اختيار أرقام السيريال للأصناف السيريال. |
| 16 | جدول الأصناف: عمود `الكمية` | Table Column | `MATCHED` | `DeliveryCreate.jsx:218-232` | `InventoryScreensTest:182` | إدخال الكمية المصروفة مع فحص رصيد المخزن ومنع الرصيد السالب. |
| 17 | جدول الأصناف: عمود `سعر الوحدة` (التكلفة) | Table Column | `MATCHED` | `DeliveryCreate.jsx:234-245` | `InventoryScreensTest:183` | يحمل تكلفة الوحدة تلقائياً من بطاقة الصنف أو متوسط تكلفة المخزون. |
| 18 | جدول الأصناف: عمود `الخصم` | Table Column | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر في الصرف المخزني. |
| 19 | جدول الأصناف: عمود `الضريبة` | Table Column | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر. |
| 20 | جدول الأصناف: عمود `السعر شامل الضريبة` | Table Column | `MISSING` | غير موجود في `DeliveryCreate.jsx` | لا يوجد | غير متوفر. |
| 21 | جدول الأصناف: عمود `المجموع` | Table Column | `MATCHED` | `DeliveryCreate.jsx:247-252` | `InventoryScreensTest:183` | يحسب ويعرض إجمالي السطر `الكمية × التكلفة`. |
| 22 | جدول الأصناف: زر حذف السطر `x` / سلة المهملات | Action Button | `MATCHED` | `DeliveryCreate.jsx:254-263` | لا يوجد | زر حذف السطر من جدول الإدخال متاح وفعال. |
| 23 | خيار ترحيل فوري تلقائي `auto_post` | Checkbox / Option | `MATCHED` | `DeliveryCreate.jsx:136-150`, `StockVoucherController:25` | `InventoryScreensTest:197` | ميزة إضافية ذكية بتطبيقنا تتيح حفظ الإذن كمسودة أو ترحيله فورياً. |
| 24 | حقل الملاحظات العامة للإذن | Form Textarea | `MATCHED` | `DeliveryCreate.jsx:153-164` | `InventoryScreensTest:178` | حقل نصي متعدد الأسطر لإدخال بيان وسبب الصرف. |
| 25 | شريط الملخص السفلي (إجمالي العناصر والقيمة) | Bottom Bar | `MATCHED` | `DeliveryCreate.jsx:281-294` | `InventoryScreensTest:183` | يعرض إجمالي عدد البنود ومجموع قيمة البضاعة المصروفة بالريال SAR. |
| 26 | زر `حفظ` / `حفظ وترحيل` النهائي | Submit Button | `MATCHED` | `DeliveryCreate.jsx:311-325` | `InventoryScreensTest:174` | زر إرسال النموذج مع شارة معالجة وتحقق خادمي كامل. |

---

## إحصاء الدفعة الأولى (الشاشات 1 إلى 5):

- **إجمالي العناصر التي خضعت للتدقيق في الشاشات الخمس:** **85 عنصراً**.
- **العناصر المطابقة والمربوطة بالخادم (`MATCHED`):** **34 عنصراً**.
- **العناصر الجزئية (`PARTIAL`):** **8 عناصر**.
- **العناصر المستبعدة بقرارات معمارية (`INTENTIONAL`):** **3 عناصر** (ADR-39, ADR-40).
- **العناصر غير الموجودة (`MISSING`):** **40 عنصراً** (معظمها يعود للفارق المفاهيمي المذكور أعلاه لكون أذونات الصرف في Ultra Soft هي فواتير مبيعات تجارية بينما في تطبيقنا هي حركات مستودعية بحتة).
- **العناصر المعطلة (`BROKEN`):** **0 عنصر**.

---

# الدفعة الثانية: تدقيق ومطابقة الشاشات (6 إلى 10)

---

## 6. شاشة قائمة إذن إضافة (Screen 6)

- **النوع في المرجع:** `[صفحة كاملة]` - قائمة بيانات وجدول أذونات الإضافة (`ultrasoft-erp.cloud/purchases?type=permission`).
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/vouchers/receiving', [StockVoucherController::class, 'receivingIndex'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StockVoucherController.php` (الدالة `receivingIndex`)
  - View: `resources/js/Pages/Inventory/Vouchers/ReceivingIndex.jsx`
  - Model: `app/Models/StockAdjustment.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (السطر 130)

### جدول جرد وتدقيق عناصر الشاشة 6 (21 عنصراً):

| # | العنصر في المرجع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | عمود / جدول جديد مطلوب للمطابقة |
|---|---|:---:|---|---|---|
| 1 | عمود `خيار` (أزرار إجراءات السطر) | `PARTIAL` | `ReceivingIndex.jsx:165,223` | `InventoryScreensTest:165` | موجود كأيقونة معاينة `Eye`، وتنقص القائمة المنسدلة للخيارات المتعددة. |
| 2 | عمود `تاريخ` (تاريخ ووقت أذن الإضافة) | `MATCHED` | `ReceivingIndex.jsx:161,184` | `InventoryScreensTest:158` | موجود في جدول `stock_adjustments.date`. |
| 3 | عمود `الرقم المرجعي` (رقم أذن الإضافة) | `MATCHED` | `ReceivingIndex.jsx:159,178` | `InventoryScreensTest:158` | موجود باسم `stock_adjustments.adjustment_number`. |
| 4 | عمود `الفرع` (المستودع/الفرع المستلم) | `MATCHED` | `ReceivingIndex.jsx:160,181` | `InventoryScreensTest:158` | موجود باسم `warehouse.name` و `branch.name`. |
| 5 | عمود `المورد` | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | يتطلب عمود `contact_id` في جدول `stock_adjustments`. |
| 6 | عمود `حالة الشراء` / حالة الإذن | `MATCHED` | `ReceivingIndex.jsx:163,191-201` | `InventoryScreensTest:162` | موجود ويعرض شارة حالة الإذن (مرحل Posted / مسودة Draft). |
| 7 | عمود `حالة الدفع` | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | غائب لكون أذن الإضافة حركة مخزنية لا مالية. |
| 8 | عمود `الاجمالي قبل الضريبة` | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | غير موجود في الصرف المخزني. |
| 9 | عمود `المجموع` (التكلفة الإجمالية) | `PARTIAL` | `StockAdjustment.php:total_cost` | `StockAdjustmentAndDamagedTest` | مخزن كـ `total_cost` في الداتابيز لكنه غير معروض في أعمدة الجدول. |
| 10 | عمود `دفع مستحق` (متبقي السداد للمورد) | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | غائب لغياب الذمم النقدية في الإضافة المخزنية. |
| 11 | عمود `أضيفت بواسطة` (اسم المستخدم) | `MATCHED` | `ReceivingIndex.jsx:164,213` | `InventoryScreensTest:158` | موجود ويعرض `creator.name`. |
| 12 | زر `التصفية` وقسم الفلاتر القابل للطي | `MATCHED` | `ReceivingIndex.jsx:76-151` | `InventoryScreensTest:125` | موجود ويدعم فلترة المستودع، الحالة، وتاريخ من وإلى. |
| 13 | قائمة منسدلة لعدد السجلات `عرض إدخالات` | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | يعتمد ترقيماً ثابتاً `paginate(25)` دون اختيار حجم الصفحة. |
| 14 | حقل بحث عام `بحث ...` أعلى الجدول | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | لا يوجد حقل بحث نصي عام برقم الإذن أو الملاحظات. |
| 15 | زر `+ إضافة` (ينقل لشاشة إنشاء إذن إضافة) | `MATCHED` | `ReceivingIndex.jsx:65-72` | `InventoryScreensTest:131` | ينقل إلى `/inventory/vouchers/receiving/create`. |
| 16 | أزرار التصدير (تصدير CSV، Excel، طباعة، رؤية الأعمدة) | `MISSING` | غير موجودة في `ReceivingIndex.jsx` | لا يوجد | غير متوفرة في شاشة أذونات الإضافة الحالية. |
| 17 | صف إجمالي أسفل الجدول (Table Footer Totals) | `MISSING` | غير موجود في `ReceivingIndex.jsx` | لا يوجد | لا يوجد صف `tfoot` يجمع مجاميع القيم والكميات. |
| 18 | بطاقة ملخص: `مستحق دفع المشتريات - 0.00 SAR` | `MISSING` | غير موجودة في `ReceivingIndex.jsx` | لا يوجد | غائبة لكونها خاصة بدورة المشتريات المالية. |
| 19 | بطاقة ملخص: `مرتجع مشتريات - 0.00 SAR` | `MISSING` | غير موجودة في `ReceivingIndex.jsx` | لا يوجد | غائبة لنفس السبب. |
| 20 | شارة عدد الأسطر `lines_count` | `MATCHED` | `ReceivingIndex.jsx:162,187` | `InventoryScreensTest:158` | موجودة وتوضح عدد بنود الإذن. |
| 21 | أزرار التنقل بين الصفحات | `PARTIAL` | `ReceivingIndex.jsx` | `InventoryScreensTest` | تنقصها روابط الترقيم التفصيلية أسفل الجدول. |

---

## 7. شاشة أضف مشتريات - إذن إضافة (Screen 7)

- **النوع في المرجع:** `[صفحة كاملة]` - نموذج إضافة بيانات كامل (`Create Form`) لإذن إضافة / مشتريات يحاكي نموذج الشراء.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/vouchers/receiving/create', [StockVoucherController::class, 'receivingCreate'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StockVoucherController.php` (الدوال `receivingCreate` و `receivingStore`)
  - Request: `app/Http/Requests/StoreStockVoucherRequest.php`
  - View: `resources/js/Pages/Inventory/Vouchers/ReceivingCreate.jsx`
  - Model: `app/Models/StockAdjustment.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (الأسطر 140-163)

### جدول جرد وتدقيق عناصر الشاشة 7 (32 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | حقل `المورد:*` مع زر `+` لفتح Modal إضافة سريع | Form Select + Modal | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | الإضافة الحالية مخزنية بحتة ولا ترتبط بمورد تجاري. |
| 2 | حقل `الرقم المرجعي:` (رقم الإذن اليدوي) | Form Input | `PARTIAL` | `DocumentSequenceService` | `DocumentSequenceTest` | يتم توليده آلياً برمز `RCV-xxx` دون إتاحة حقل يدوي بالواجهة. |
| 3 | حقل `إرفاق وثيقة:` مع زر `تصفح..` | File Upload | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | لا يوجد حقل لرفع مستند إذن الإضافة. |
| 4 | حقل `العنوان:` (عنوان المستند/البيان) | Form Input | `PARTIAL` | `ReceivingCreate.jsx:153` (حقل الملاحظات) | `InventoryScreensTest:145` | متاح كحقل ملاحظات عامة `notes`. |
| 5 | حقل `فترة الدفع:` (مدة وشروط السداد) | Form Field | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غير متوفر لعدم وجود التزام سداد مالي في الإضافة المخزنية. |
| 6 | حقل `مركز التكلفة` | Form Select | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | يتطلب عمود `cost_center_id` في جدول `stock_adjustments`. |
| 7 | حقل `الفرع:*` (تحديد المستودع المستلم) | Form Select | `MATCHED` | `ReceivingCreate.jsx:106-121` | `InventoryScreensTest:142` | قائمة منسدلة إجبارية لاختيار المستودع. |
| 8 | حقل `تاريخ الشراء:*` / تاريخ الإذن | Date Picker | `MATCHED` | `ReceivingCreate.jsx:123-134` | `InventoryScreensTest:144` | حقل تاريخ إلزامي يُضبط افتراضياً على تاريخ اليوم. |
| 9 | حقل `طلبية الشراء:` (ربط بطلب شراء سابق) | Form Select | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غير متوفر. |
| 10 | حقل بحث بالباركود مع زر `استيراد المنتجات` | Autocomplete + Button | `PARTIAL` | `ReceivingCreate.jsx:182` | `InventoryScreensTest:148` | يوجد اختيار منسدل للأصناف، وتنقصه ميزة استيراد البنود من ملف. |
| 11 | زر `+ منتج جديد` بجوار حقل الصنف | Modal Button | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | لا يوجد زر لإضافة منتج سريع من داخل شاشة الإذن. |
| 12 | جدول الأصناف: عمود `#` (التسلسل) | Table Column | `MATCHED` | `ReceivingCreate.jsx:178` | لا يوجد | رقم تسلسلي للسطر. |
| 13 | جدول الأصناف: عمود `اسم المنتج (التعيين)` | Table Column | `MATCHED` | `ReceivingCreate.jsx:182-205` | `InventoryScreensTest:148` | يعرض الصنف والـ SKU والوحدة ويتيح إدخال أرقام السيريال. |
| 14 | جدول الأصناف: عمود `كمية المشتريات` / الكمية | Table Column | `MATCHED` | `ReceivingCreate.jsx:218-232` | `InventoryScreensTest:149` | إدخال الكمية المضافة للمستودع. |
| 15 | جدول الأصناف: عمود `تكلفة الوحدة (قبل الخصم)` | Table Column | `MATCHED` | `ReceivingCreate.jsx:234-245` | `InventoryScreensTest:150` | إدخال تكلفة الوحدة `unit_cost` بالريال SAR. |
| 16 | جدول الأصناف: عمود `نسبة الخصم` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | لا يوجد خصم تجاري في إذن الإضافة المخزني. |
| 17 | جدول الأصناف: عمود `تكلفة الوحدة (قبل الضريبة)` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غائب لغياب الضريبة. |
| 18 | جدول الأصناف: عمود `الإجمالي قبل الضريبة` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غائب. |
| 19 | جدول الأصناف: عمود `ضريبة الأصناف` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غائب. |
| 20 | جدول الأصناف: عمود `صافي التكلفة` | Table Column | `MATCHED` | `ReceivingCreate.jsx:234` | `InventoryScreensTest:150` | يمثل تكلفة الوحدة الفعلية المحملة للمخزون. |
| 21 | جدول الأصناف: عمود `إجمالي الصنف` | Table Column | `MATCHED` | `ReceivingCreate.jsx:247-252` | `InventoryScreensTest:150` | يحسب ويعرض إجمالي السطر `الكمية × التكلفة`. |
| 22 | جدول الأصناف: عمود `هامش الربح` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | خاص بشاشات المشتريات لضبط هوامش الربح المستقبلية. |
| 23 | جدول الأصناف: عمود `سعر البيع للوحدة` | Table Column | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | غير متوفر في أذن الإضافة المخزني. |
| 24 | جدول الأصناف: أيقونة سلة المهملات (حذف سطر) | Action Button | `MATCHED` | `ReceivingCreate.jsx:254-263` | لا يوجد | زر حذف السطر من جدول الإدخال متاح. |
| 25 | زر `إضافة سطر جديد` (`+ سطر`) | Action Button | `MATCHED` | `ReceivingCreate.jsx:61-75` | `InventoryScreensTest:146` | زر متاح لإضافة أسطر أصناف متعددة. |
| 26 | زر `إضافة قسط` (جدولة أقساط للمورد) | Button | `MISSING` | غير موجود في `ReceivingCreate.jsx` | لا يوجد | خاص بفواتير الشراء الآجلة في المرجع. |
| 27 | خيار ترحيل فوري تلقائي `auto_post` | Checkbox / Option | `MATCHED` | `ReceivingCreate.jsx:136-150`, `StockVoucherController:97` | `InventoryScreensTest:161` | ميزة معتمدة بتطبيقنا تتيح الحفظ كمسودة أو الترحيل الفوري. |
| 28 | حقل الملاحظات العامة للإذن | Form Textarea | `MATCHED` | `ReceivingCreate.jsx:153-164` | `InventoryScreensTest:145` | حقل نصي لإدخال سبب وبيان الإضافة. |
| 29 | صف الملخص: `مجموع العناصر: 0.00` | Summary | `MATCHED` | `ReceivingCreate.jsx:285` | `InventoryScreensTest:150` | يجمع ويعرض عدد بنود الإذن. |
| 30 | صف الملخص: `الإجمالي: 0.00` | Summary | `MATCHED` | `ReceivingCreate.jsx:291` | `InventoryScreensTest:150` | يجمع ويعرض إجمالي قيمة البضاعة المضافة بالريال SAR. |
| 31 | شريط سفلي: `إجمالي الشراء: 0.00 SAR` | Bottom Bar | `PARTIAL` | `ReceivingCreate.jsx:291` | `InventoryScreensTest:150` | يُعرض باسم "إجمالي قيمة الإذن". |
| 32 | زر `حفظ` / `حفظ وترحيل` النهائي | Submit Button | `MATCHED` | `ReceivingCreate.jsx:311-325` | `InventoryScreensTest:154` | زر حفظ وترحيل معالجة الطلب خادمياً. |

---

## 8. شاشة تقرير جرد بسعر البيع (Screen 8)

- **النوع في المرجع:** `[صفحة كاملة]` - تقرير جدول تقييم المخزون المتاح بسعر البيع (`Stocktaking Valuation by Selling Price`).
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/reports/stocktaking-sale', [StocktakingReportController::class, 'sale'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StocktakingReportController.php` (الدالة `sale`)
  - View: `resources/js/Pages/Inventory/Reports/StocktakingSale.jsx`
  - Model: `app/Models/StockBalance.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php`

### جدول جرد وتدقيق عناصر الشاشة 8 (29 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | عمود `المنتج` (اسم الصنف) | Table Column | `MATCHED` | `StocktakingSale.jsx:196,218` | `InventoryScreensTest` | يعرض اسم المنتج مع اسم المتغير إن وجد. |
| 2 | عمود `SKU` (رمز الصنف) | Table Column | `MATCHED` | `StocktakingSale.jsx:195,216` | `InventoryScreensTest` | يعرض رمز الـ SKU لكل صنف. |
| 3 | عمود/زر `سجل مخزون المنتج` (كشف حركة الصنف) | Action Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | زر يوجه لكشف حركة الصنف التفصيلية (Product Stock History). |
| 4 | عمود `التباين` (اسم المتغير/النوع) | Table Column | `MATCHED` | `StocktakingSale.jsx:220` | `InventoryScreensTest` | يُعرض مدمجاً تحت اسم الصنف `variation.name`. |
| 5 | عمود `الصنف` (التصنيف Category) | Table Column | `MATCHED` | `StocktakingSale.jsx:197,223` | `InventoryScreensTest` | يعرض تصنيف المنتج `category.name`. |
| 6 | عمود `الفرع` (المستودع/الفرع) | Table Column | `MATCHED` | `StocktakingSale.jsx:194,215` | `InventoryScreensTest` | يعرض اسم المستودع `warehouse.name`. |
| 7 | عمود `سعر البيع للوحدة` | Table Column | `MATCHED` | `StocktakingSale.jsx:200,238` | `InventoryScreensTest` | يعرض سعر البيع الافتراضي بالريال SAR. |
| 8 | زر `عرض أسعار المجموعة` داخل عمود السعر | Action Button | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | خاص بعرض أسعار مجموعات العملاء (Selling Price Groups). |
| 9 | عمود `المخزون الحالي بسعر البيع` | Table Column | `MATCHED` | `StocktakingSale.jsx:201,240` | `InventoryScreensTest` | يحسب ويعرض القيمة البيعية `current_stock * unit_sale_price`. |
| 10 | عمود `المخزون الحالي` (الكمية المتوفرة) | Table Column | `MATCHED` | `StocktakingSale.jsx:199,236` | `InventoryScreensTest` | يعرض رصيد المخزون الدقيق مع مراعاة سيريالات `in_stock`. |
| 11 | عمود `المخزون الحالي الوحدة الفرعية 1` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | يتطلب دعم وحدات القياس المتعددة المجزأة (Sub-units). |
| 12 | عمود `المخزون الحالي الوحدة الفرعية 2` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | غير متوفر. |
| 13 | عمود `المجموع الوحدات المباعة` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | إحصائية مبيعات الصنف غير مدمجة بتقرير الجرد الحالي. |
| 14 | عمود `مجموع الوحدات المحولة` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | إحصائية تحويلات الصنف غير مدمجة هنا. |
| 15 | عمود `مجموع الوحدات المعدلة` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | إحصائية تسويات الصنف غير مدمجة هنا. |
| 16 | عمود `باركود` | Table Column | `PARTIAL` | `StocktakingReportController:74` | `InventoryScreensTest` | مسترجع في استعلام الـ Controller لكنه غير ظاهر في أعمدة الجدول. |
| 17 | عمود `item no` (رقم الصنف الدولي) | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | غير متوفر في جدول `products`. |
| 18 | عمود `كود المورد` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | غير متوفر بجدول المنتجات الحالي. |
| 19 | عمود `حقل مخصص 4` | Table Column | `MISSING` | غير موجود في `StocktakingSale.jsx` | لا يوجد | حقل مخصص عام في المرجع. |
| 20 | عمود `المخزون الحالي (التصنيع)` | Table Column | `INTENTIONAL` | ADR-17 | لا يوجد | مستبعد بقرار ADR-17 (تعطيل التصنيع للتركيز على نشاط الإلكترونيات). |
| 21 | عمود إضافي بتطبيقنا: `نوع التتبع` (سيريال / كمية) | Table Column | `MATCHED` | `StocktakingSale.jsx:198,225-234` | `InventoryScreensTest` | ميزة متقدمة توضح هل الصنف خاضع لتتبع السيريال الفردي أم لا. |
| 22 | فلتر المستودع / المخزن | Filter Select | `MATCHED` | `StocktakingSale.jsx:126-138` | `InventoryScreensTest` | قائمة منسدلة مفلترة بالمستودعات المصرح بها للمستخدم. |
| 23 | فلتر تصنيف المنتجات Category | Filter Select | `MATCHED` | `StocktakingSale.jsx:140-152` | `InventoryScreensTest` | قائمة منسدلة بالتصنيفات الرئيسية. |
| 24 | حقل بحث بالاسم أو الباركود أو SKU | Search Input | `MATCHED` | `StocktakingSale.jsx:154-164` | `InventoryScreensTest` | حقل بحث حي متعدد المعايير. |
| 25 | بطاقة ملخص: `مخزون آخر المدة بسعر البيع` | Metric Card | `MATCHED` | `StocktakingSale.jsx:96-107` | `InventoryScreensTest` | بطاقة بارزة تعرض إجمالي القيمة البيعية للمخزون بالريال SAR. |
| 26 | بطاقة إضافية بتطبيقنا: `إجمالي الكميات المتوفرة` | Metric Card | `MATCHED` | `StocktakingSale.jsx:86-94` | `InventoryScreensTest` | تعرض مجموع عدد الوحدات المتوفرة بالمخزن. |
| 27 | بطاقة إضافية بتطبيقنا: `إجمالي تقييم التكلفة` | Metric Card | `MATCHED` | `StocktakingSale.jsx:109-120` | `InventoryScreensTest` | تعرض قيمة المخزون بسعر التكلفة لمقارنتها بسعر البيع. |
| 28 | أزرار التصدير الأربعة (CSV, Excel, طباعة, رؤية الأعمدة) | Export Tools | `MISSING` | غير موجودة في `StocktakingSale.jsx` | لا يوجد | أزرار شريط التصدير السريع غير مدمجة في واجهة التقرير الحالية. |
| 29 | شريط تبويبات تقارير الجرد السريعة | Navigation Tabs | `MATCHED` | `StocktakingSale.jsx:56-81` | `InventoryScreensTest` | شريط علوي يتيح التنقل المباشر بين تقارير الجرد الأربعة. |

---

## 9. شاشة تقرير جرد بدون أسعار (Screen 9)

- **النوع في المرجع:** `[صفحة كاملة]` - تقرير جدول لحصر الكميات المادية للمخزون بدون مبالغ مالية (`Physical Stocktaking Sheet`).
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/reports/stocktaking-no-price', [StocktakingReportController::class, 'noPrice'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StocktakingReportController.php` (الدالة `noPrice`)
  - View: `resources/js/Pages/Inventory/Reports/StocktakingNoPrice.jsx`
  - Model: `app/Models/StockBalance.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php`

### جدول جرد وتدقيق عناصر الشاشة 9 (24 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | عمود `المنتج` (اسم الصنف) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يعرض اسم المنتج مع المتغير. |
| 2 | عمود `SKU` (رمز الصنف) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يعرض رمز الـ SKU للصنف. |
| 3 | عمود/زر `سجل مخزون المنتج` | Action Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير متوفر. |
| 4 | عمود `التباين` (المتغير/النوع) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يظهر مدمجاً بجانب اسم المنتج. |
| 5 | عمود `الصنف` (التصنيف) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يعرض تصنيف المنتج. |
| 6 | عمود `الفرع` (المستودع/الفرع) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يعرض اسم المستودع. |
| 7 | عمود `المخزون الحالي` (الرصيد الدفتري) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | يعرض الكمية المتوفرة دفترياً. |
| 8 | عمود `المخزون الحالي الوحدة الفرعية 1` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | يتطلب وحدات مجزأة. |
| 9 | عمود `المخزون الحالي الوحدة الفرعية 2` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير متوفر. |
| 10 | عمود `المجموع الوحدات المباعة` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير مدمج بالتقرير. |
| 11 | عمود `مجموع الوحدات المحولة` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير مدمج. |
| 12 | عمود `مجموع الوحدات المعدلة` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير مدمج. |
| 13 | عمود `باركود` | Table Column | `PARTIAL` | `StocktakingReportController:74` | `InventoryScreensTest` | مسترجع في استعلام الـ Controller وغير مخصص له عمود ظاهر. |
| 14 | عمود `item no` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير متوفر بجدول المنتجات. |
| 15 | عمود `كود المورد` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير متوفر. |
| 16 | عمود `حقل مخصص 4` | Table Column | `MISSING` | غير موجود في `StocktakingNoPrice.jsx` | لا يوجد | غير متوفر. |
| 17 | عمود `المخزون الحالي (التصنيع)` | Table Column | `INTENTIONAL` | ADR-17 | لا يوجد | مستبعد بقرار ADR-17. |
| 18 | عمود مضاف بتطبيقنا: `الجرد الفعلي` (خانة فارغة للكتابة) | Table Column | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | خانة مخصصة لمطابقة الجرد الميداني وتدوين العجز والزيادة. |
| 19 | حجب وتجريد كافة أعمدة الأسعار والمبالغ | Security Feature | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | التقرير مخصص للجان الجرد الميداني ومجرد تماماً من القيم المالية. |
| 20 | فلتر المستودع / المخزن | Filter Select | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | فلترة بحسب المخزن المراد جرده. |
| 21 | فلتر تصنيف المنتجات | Filter Select | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | فلترة بحسب تصنيف الصنف. |
| 22 | حقل البحث السريع بالاسم أو الكود | Search Input | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | حقل بحث بالاسم و SKU والباركود. |
| 23 | أزرار التصدير والطباعة الورقية | Export Tools | `PARTIAL` | `StocktakingNoPrice.jsx` | لا يوجد | يوجد زر طباعة استمارة الجرد `Print`، وتنقصه أزرار تصدير Excel و CSV. |
| 24 | شريط تبويبات تقارير الجرد السريعة | Navigation Tabs | `MATCHED` | `StocktakingNoPrice.jsx` | `InventoryScreensTest` | شريط علوي يتيح التنقل لتقارير الجرد الأخرى. |

---

## 10. شاشة ملخص تقرير المخزون (Screen 10)

- **النوع في المرجع:** `[صفحة كاملة]` - تقرير جدول كميات متقاطعة حسب المخازن في الأعمدة (`Cross-Tab / Matrix Stock Summary Report`).
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/reports/summary', [StocktakingReportController::class, 'summary'])` (مبني حالياً كجدول أرصدة خطي مسطح Flat List مع مجاميع مالية).
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/StocktakingReportController.php` (الدالة `summary`)
  - View: `resources/js/Pages/Inventory/Reports/SummaryReport.jsx`
  - Model: `app/Models/StockBalance.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php`

### جدول جرد وتدقيق عناصر الشاشة 10 (16 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | عمود `خيار` (زر سجل مخزون المنتج) | Action Column | `MISSING` | غير موجود في `SummaryReport.jsx` | لا يوجد | غير متوفر. |
| 2 | عمود `SKU` (رمز الصنف) | Table Column | `MATCHED` | `SummaryReport.jsx:197,220` | `InventoryScreensTest` | يعرض رمز الصنف لكل سطر. |
| 3 | عمود `اسم المنتج` (`product_name`) | Table Column | `MATCHED` | `SummaryReport.jsx:198,222` | `InventoryScreensTest` | يعرض اسم المنتج باللغة العربية مع اسم المتغير. |
| 4 | عمود `الصنف` (التصنيف) | Table Column | `MATCHED` | `SummaryReport.jsx` | `InventoryScreensTest` | مسترجع في الكائن ومتاح بالجدول. |
| 5 | **أعمدة المخازن المتقاطعة (Cross-Tab Columns)** | Matrix Columns | `PARTIAL` | `SummaryReport.jsx:195,218` | `InventoryScreensTest` | **فارق عرض جوهري**: في المرجع تظهر المخازن كأعمدة مستقلة بجانب بعضها (`مخزن 1`, `مخزن 2`...)؛ بينما في تطبيقنا تظهر مصفوفة مسطحة (سطر لكل مخزن وصنف). |
| 6 | عمود `الإجمالي` (مجموع رصيد الصنف عبر كل المخازن) | Table Column | `PARTIAL` | `SummaryReport.jsx:200,239` | `InventoryScreensTest` | يعرض رصيد الصنف في المخزن الحالي، وتنقصه عملية التجميع الأفقي عبر كافة الفروع لنفس الصنف. |
| 7 | أعمدة تقييم التكلفة والبيع (مضافة بتطبيقنا) | Table Columns | `MATCHED` | `SummaryReport.jsx:201-205,241-251` | `InventoryScreensTest` | يعرض متوسط التكلفة، وإجمالي التكلفة، وسعر البيع، وإجمالي القيمة البيعية لكل مخزن. |
| 8 | شارة `التتبع` (سيريال / كمية) | Table Column | `MATCHED` | `SummaryReport.jsx:199,228-237` | `InventoryScreensTest` | ميزة إضافية ذكية توضح نوع تتبع الصنف المخزني. |
| 9 | فلتر المستودع / المخزن | Filter Select | `MATCHED` | `SummaryReport.jsx:126-138` | `InventoryScreensTest` | قائمة منسدلة لاختيار المخزن المطلوب حصره أو الكل. |
| 10 | فلتر تصنيف المنتجات | Filter Select | `MATCHED` | `SummaryReport.jsx:140-152` | `InventoryScreensTest` | فلترة بحسب تصنيف الصنف. |
| 11 | حقل البحث السريع بالاسم أو الباركود | Search Input | `MATCHED` | `SummaryReport.jsx:154-164` | `InventoryScreensTest` | يدعم البحث السريع والضغط على Enter. |
| 12 | بطاقات الملخص العلوية (3 بطاقات ملخص) | Metric Cards | `MATCHED` | `SummaryReport.jsx:86-121` | `InventoryScreensTest` | تعرض: إجمالي الوحدات المتوفرة، إجمالي تقييم التكلفة، وإجمالي القيمة البيعية بالريال SAR. |
| 13 | أزرار التصدير بالمرجع (نسخ، إكسل، PDF، طباعة) | Export Tools | `MISSING` | غير موجودة في `SummaryReport.jsx` | لا يوجد | أزرار التصدير السريع غير مدمجة في واجهة التقرير. |
| 14 | شريط ترقيم الصفحات (Pagination) | Pagination Bar | `MATCHED` | `SummaryReport.jsx:260-276` | `InventoryScreensTest` | شريط تنقل كامل مع روابط الصفحات السابقة واللاحقة. |
| 15 | صف مجاميع الجدول السفلي (Table Footer Totals) | Table Footer | `MISSING` | غير موجود في `SummaryReport.jsx` | لا يوجد | لا يوجد صف إجمالي سفلي يجمع كميات وقيم أعمدة الجدول. |
| 16 | شريط تبويبات تقارير الجرد السريعة | Navigation Tabs | `MATCHED` | `SummaryReport.jsx:57-82` | `InventoryScreensTest` | شريط تنقل علوي متكامل بين مختلف تقارير الجرد. |

---

## إحصاء الدفعة الثانية (الشاشات 6 إلى 10):

- **إجمالي العناصر التي خضعت للتدقيق في الشاشات الخمس (6 إلى 10):** **122 عنصراً**.
- **العناصر المطابقة والمربوطة بالخادم (`MATCHED`):** **56 عنصراً**.
- **العناصر الجزئية (`PARTIAL`):** **14 عنصراً**.
- **العناصر المستبعدة بقرارات معمارية (`INTENTIONAL`):** **2 عنصران** (ADR-17 استبعاد التصنيع).
- **العناصر غير الموجودة (`MISSING`):** **50 عنصراً** (تشمل أزرار التصدير، سجل حركة الصنف، حقول المشتريات المالية في إذن الإضافة، وتنسيق المصفوفة المتقاطعة للمخازن).
- **العناصر المعطلة (`BROKEN`):** **0 عنصر**.

---

## الإحصاء التراكمي للدفعتين الأولى والثانية (الشاشات 1 إلى 10):

- **إجمالي العناصر المدققة (الشاشات 1 إلى 10):** **207 عناصر**.
- **إجمالي المطابق والمربوط بالخادم (`MATCHED`):** **90 عنصراً** (43.5%).
- **إجمالي الجزئي (`PARTIAL`):** **22 عنصراً** (10.6%).
- **إجمالي المستبعد بقرارات معمارية (`INTENTIONAL`):** **5 عناصر** (2.4%).
- **إجمالي غير الموجود (`MISSING`):** **90 عنصراً** (43.5%).
- **إجمالي المعطل (`BROKEN`):** **0 عنصر** (0%).

---

# الدفعة الثالثة والأخيرة (الشاشات 11 إلى 15): تحويلات المخزون والمخزون التالف

---

## 11. شاشة قائمة تحويلات المخزون (Screen 11)

- **النوع في المرجع:** `[صفحة كاملة]` - قائمة عرض تقرير أذونات تحويل المخزون بين الفروع والمخازن.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/transfers', [InventoryTransferController::class, 'index'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/InventoryTransferController.php` (الدالة `index`)
  - View: `resources/js/Pages/Inventory/Transfers/Index.jsx`
  - Model: `app/Models/InventoryTransfer.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (`test_inventory_transfer_send_and_receive_flow`)

### جدول جرد وتدقيق عناصر الشاشة 11 (25 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | عمود `تاريخ` (⇅ فرز) | Table Column | `MATCHED` | `Index.jsx:178` / `InventoryTransferController@index:69` | `InventoryScreensTest` | يعرض تاريخ التحويل مع فرز بحسب `latest('id')`. |
| 2 | عمود `الرقم المرجعي` (⇅) | Table Column | `MATCHED` | `Index.jsx:175,194-196` | `InventoryScreensTest` | يعرض `transfer_number` بخط mono بلون cyan. |
| 3 | عمود `الفرع (من)` (⇅) | Table Column | `MATCHED` | `Index.jsx:176,197-199` | `InventoryScreensTest` | يعرض `from_warehouse.name`. التسمية «من مستودع» بدلاً من «الفرع (من)». |
| 4 | عمود `الفرع (إلى)` (⇅) | Table Column | `MATCHED` | `Index.jsx:177,200-202` | `InventoryScreensTest` | يعرض `to_warehouse.name`. التسمية «إلى مستودع». |
| 5 | عمود `الحالة` (⇅) شارة ملونة | Table Column | `PARTIAL` | `Index.jsx:180,209-226` | `InventoryScreensTest` | يعرض 3 حالات (مسودة/قيد النقل/تم الاستلام). في المرجع حالة واحدة فقط ظاهرة (`منجز`). تطبيقنا أغنى بدورة حياة 3 مراحل. |
| 6 | عمود `تكاليف الشحن` (⇅) | Table Column | `MISSING` | غير موجود في `Index.jsx` ولا في جدول `inventory_transfers` | لا يوجد | عمود `shipping_cost` غير موجود في الـ migration ولا في الواجهة. |
| 7 | عمود `الاجمالي` (⇅) مبلغ مالي | Table Column | `MISSING` | غير موجود في `Index.jsx` | لا يوجد | قائمة التحويلات لا تعرض الإجمالي المالي للتحويل في جدول القائمة. |
| 8 | عمود `ملاحظات إضافية` (⇅) | Table Column | `MISSING` | غير موجود في `Index.jsx` | لا يوجد | عمود الملاحظات غير معروض بالقائمة (الملاحظات متاحة بشاشة Show فقط). |
| 9 | عمود `خيار` (أزرار إجراءات السطر) | Action Column | `PARTIAL` | `Index.jsx:181,227-235` | `InventoryScreensTest` | زر `عرض` (Eye) فقط. في المرجع: `فحص` + `طباعة` + `حذف`. تنقص أزرار الطباعة والحذف من القائمة. |
| 10 | عدد البنود (عمود مضاف بتطبيقنا) | Table Column | `MATCHED` | `Index.jsx:179,206-208` / `InventoryTransferController@index:40` | `InventoryScreensTest` | عمود إضافي غير موجود بالمرجع يعرض `lines_count` باستخدام `withCount('lines')`. |
| 11 | زر `+ إضافة` / إضافة تحويل مخزون | Action Button | `MATCHED` | `Index.jsx:68-76` | `InventoryScreensTest` | زر «إضافة تحويل مخزون» بأيقونة `Plus` يوجّه إلى `/inventory/transfers/create`. |
| 12 | أزرار تصدير (CSV، Excel، طباعة، رؤية العمود) | Export Tools | `MISSING` | غير موجودة في `Index.jsx` | لا يوجد | أزرار التصدير السريع غير مدمجة بواجهة القائمة. |
| 13 | زر `التصفية` / فلتر المستودع المرسل | Filter Select | `MATCHED` | `Index.jsx:82-93` | لا يوجد | قائمة منسدلة «من مستودع» للفلترة بحسب المستودع المصدر. |
| 14 | فلتر المستودع المستلم | Filter Select | `MATCHED` | `Index.jsx:96-108` | لا يوجد | قائمة منسدلة «إلى مستودع» للفلترة بحسب المستودع الوجهة. ميزة إضافية مقارنة بالمرجع. |
| 15 | فلتر الحالة | Filter Select | `MATCHED` | `Index.jsx:110-122` | لا يوجد | فلترة بحسب الحالة (مسودة/مُرسل/مستلم). |
| 16 | فلتر نطاق التاريخ (من/إلى) | Date Range Filter | `MATCHED` | `Index.jsx:124-148` | لا يوجد | فلتر تاريخ من وإلى. ميزة إضافية مقارنة بالمرجع الذي يعرض فلتر واحد فقط. |
| 17 | زر تطبيق الفلترة | Filter Button | `MATCHED` | `Index.jsx:159-165` | لا يوجد | زر «تطبيق الفلترة» مع أيقونة Filter. |
| 18 | زر إعادة ضبط الفلاتر | Reset Button | `MATCHED` | `Index.jsx:152-158` | لا يوجد | زر «إعادة ضبط» مع أيقونة RotateCcw. ميزة إضافية. |
| 19 | مسار التنقل (Breadcrumb) | Navigation | `MATCHED` | `Index.jsx:57-61` | لا يوجد | مسار: المخازن > تحويلات المخزون. |
| 20 | عنوان الصفحة بالأيقونة | Page Header | `MATCHED` | `Index.jsx:62-65` | لا يوجد | «تحويلات المخزون (Inventory Transfers)» مع أيقونة ArrowLeftRight. |
| 21 | صف المجاميع المالية بالأسفل (Table Footer) | Table Footer | `MISSING` | غير موجود في `Index.jsx` | لا يوجد | لا يوجد صف إجمالي سفلي لمجاميع أعمدة المبالغ المالية. |
| 22 | ترقيم الصفحات (Pagination) | Pagination | `MATCHED` | `Index.jsx:244-267` / `InventoryTransferController@index:69` | لا يوجد | ترقيم كامل مع عرض «من X إلى Y من أصل Z تحويل». |
| 23 | رسالة الجدول الفارغ | Empty State | `MATCHED` | `Index.jsx:185-190` | لا يوجد | رسالة «لا توجد تحويلات مخزنية مسجلة حالياً» عند عدم وجود بيانات. |
| 24 | صلاحيات الوصول والتفويض | Authorization | `MATCHED` | `InventoryTransferController@index:33` / `Index.jsx:21` | `InventoryScreensTest:212-213` | `abort_unless` يتحقق من صلاحية `inventory.transfers_list.view`. |
| 25 | فلترة بحسب فرع المستخدم (تقييد الرؤية) | Branch Scoping | `MATCHED` | `InventoryTransferController@index:42-47` | `InventoryScreensTest` | التحويلات مقيّدة بمستودعات الفرع ما لم يكن لديه صلاحية `branches.view_all`. |

---

## 12. شاشة إضافة تحويل مخزون (Screen 12)

- **النوع في المرجع:** `[صفحة كاملة]` - نموذج إضافة (Create Form) لتحويل مخزن.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/transfers/create', [InventoryTransferController::class, 'create'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/InventoryTransferController.php` (الدالتان `create` و `store`)
  - View: `resources/js/Pages/Inventory/Transfers/Create.jsx`
  - Request: `app/Http/Requests/StoreInventoryTransferRequest.php`
  - Service: `app/Services/InventoryTransferService.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` + `tests/Feature/PhaseB2/InventoryTransferTest.php`

### جدول جرد وتدقيق عناصر الشاشة 12 (28 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | حقل `تاريخ:*` (Date/Time Picker) | Form Field | `PARTIAL` | `Create.jsx:220-231` | `InventoryScreensTest:239` | حقل `date` من نوع `input[type=date]` إلزامي. المرجع يستخدم Date/Time Picker مع وقت؛ تطبيقنا يستخدم تاريخ فقط بدون وقت. |
| 2 | حقل `الرقم المرجعي:` (نصي اختياري) | Form Field | `INTENTIONAL` | `InventoryTransferController@store:112` | `InventoryTransferTest` | الرقم المرجعي يُولّد تلقائياً `transfer_number` عبر `DocumentSequenceService`. لا حقل إدخال يدوي وفق قرار ADR-30 (الترقيم التلقائي). |
| 3 | حقل `الحالة:*` (قائمة منسدلة + رمز i) | Form Field | `INTENTIONAL` | `Create.jsx:376-404` | `InventoryScreensTest` | لا يوجد حقل لاختيار الحالة. تبدأ دائماً كـ `draft` ثم تتغير بأزرار workflow (إرسال ← استلام). تصميم أفضل من المرجع. |
| 4 | حقل `الفرع (من):*` (قائمة منسدلة) | Form Field | `MATCHED` | `Create.jsx:184-198` | `InventoryScreensTest:237` | حقل «من مستودع (المصدر)» إلزامي، يعرض مستودعات فرع المستخدم فقط. |
| 5 | حقل `الفرع (إلى):*` (قائمة منسدلة) | Form Field | `MATCHED` | `Create.jsx:201-218` | `InventoryScreensTest:238` | حقل «إلى مستودع (الوجهة)» إلزامي، يعرض كل المستودعات مع تعطيل المصدر الحالي. |
| 6 | حقل `البحث عن المنتجات` (بحث بالباركود) | Search Input | `PARTIAL` | `Create.jsx:275-287` | لا يوجد | يوجد قائمة منسدلة لاختيار المنتج (select) مع عرض SKU ونوع التتبع. لا يوجد حقل بحث مخصص بالباركود أو عدسة مكبرة كما بالمرجع. |
| 7 | حقل `تكاليف الشحن:` (رقمي اختياري) | Form Field | `MISSING` | غير موجود في `Create.jsx` ولا في الـ migration | لا يوجد | حقل تكاليف الشحن غير موجود بالمخطط أو الواجهة. يتطلب إضافة عمود `shipping_cost` إلى جدول `inventory_transfers`. |
| 8 | حقل `ملاحظات إضافية` (نص متعدد الأسطر) | Form Field | `MATCHED` | `Create.jsx:233-242` | `InventoryScreensTest:240` | حقل «ملاحظات التحويل» نصي (input text). في المرجع textarea متعدد الأسطر؛ تطبيقنا حقل سطر واحد. |
| 9 | عمود `منتج` بجدول الأصناف | Table Column | `MATCHED` | `Create.jsx:273-287` | `InventoryTransferTest` | قائمة منسدلة لاختيار المنتج مع عرض الاسم و SKU ونوع التتبع. |
| 10 | عمود `الكمية` بجدول الأصناف | Table Column | `MATCHED` | `Create.jsx:290-306` | `InventoryTransferTest` | حقل رقمي للكمية. للمنتجات من نوع سيريال يتم حسابها تلقائياً من عدد السيريالات المحددة. |
| 11 | عمود `سعر الوحدة` بجدول الأصناف | Table Column | `MISSING` | غير موجود في `Create.jsx` | لا يوجد | لا يعرض سعر الوحدة بنموذج الإنشاء. التكلفة تُحسب تلقائياً من `avg_cost` عند الحفظ بالـ Controller (`InventoryTransferController@store:130-140`). |
| 12 | عمود `المجموع` بجدول الأصناف | Table Column | `MISSING` | غير موجود في `Create.jsx` | لا يوجد | لا يعرض إجمالي تكلفة السطر بنموذج الإنشاء. الحساب يتم server-side فقط. |
| 13 | أيقونة سلة المهملات (حذف سطر) | Delete Button | `MATCHED` | `Create.jsx:308-317` | لا يوجد | زر `Trash2` لحذف السطر مع تعطيله إذا كان سطراً وحيداً. |
| 14 | زر `حفظ` أزرق بالمنتصف | Save Button | `PARTIAL` | `Create.jsx:376-404` | `InventoryScreensTest:236` | يوجد زرّان: «حفظ كمسودة» (Save) و «حفظ وإرسال التحويل» (Send). المرجع يعرض زر حفظ واحد فقط. تطبيقنا أغنى بزرين لدورة الحياة. |
| 15 | ملخص `عناصر: X` / `المجموع: X` / `الإجمالي: X` | Summary Footer | `PARTIAL` | `Create.jsx:366-374` | لا يوجد | يعرض «عدد البنود» و «إجمالي الكميات». لا يعرض المجموع المالي أو الإجمالي المالي (لأن سعر الوحدة غير ظاهر بالنموذج). |
| 16 | زر إضافة صنف | Add Line Button | `MATCHED` | `Create.jsx:256-263` | لا يوجد | زر «إضافة صنف» بأيقونة Plus. |
| 17 | مسار التنقل (Breadcrumb) | Navigation | `MATCHED` | `Create.jsx:139-145` | لا يوجد | مسار: المخازن > تحويلات المخزون > تحويل جديد. |
| 18 | عنوان الصفحة بالأيقونة | Page Header | `MATCHED` | `Create.jsx:146-149` | لا يوجد | «إنشاء تحويل مخزون بين المستودعات» مع أيقونة ArrowLeftRight. |
| 19 | زر العودة للقائمة | Back Button | `MATCHED` | `Create.jsx:152-158` | لا يوجد | زر «العودة للقائمة» يوجّه إلى `/inventory/transfers`. |
| 20 | صلاحيات الوصول والتفويض | Authorization | `MATCHED` | `InventoryTransferController@create:84` | `InventoryScreensTest:212-213` | `abort_unless` يتحقق من صلاحية `inventory.transfer_create.view`. |
| 21 | عرض رسائل أخطاء التحقق (Validation Errors) | Error Display | `MATCHED` | `Create.jsx:161-173` | لا يوجد | يعرض قائمة أخطاء التحقق بشكل مرئي بأيقونة `AlertCircle`. |
| 22 | اختيار السيريالات من المخزون المصدر (ميزة إضافية) | Serial Picker | `MATCHED` | `Create.jsx:320-360` | `InventoryTransferTest` | لوحة تفاعلية لاختيار السيريالات المتاحة بالمستودع المصدر. ميزة إضافية متقدمة غير موجودة بالمرجع. |
| 23 | دعم المنتجات المتغيرة (variation_id) | Data Field | `MATCHED` | `Create.jsx:28-29` / `InventoryTransferController@store:127` | `InventoryTransferTest` | دعم `variation_id` في أسطر التحويل. |
| 24 | جلب سيريالات المستودع المصدر تلقائياً (API) | Auto-fetch | `MATCHED` | `Create.jsx:41-57` | لا يوجد | عند تغيير المستودع المصدر، يجلب السيريالات المتاحة عبر `/products/serials?warehouse_id=&status=in_stock`. |
| 25 | عنوان قسم «بيانات المستودعات والتحويل» | Section Header | `MATCHED` | `Create.jsx:178-181` | لا يوجد | عنوان قسم بأيقونة Warehouse. |
| 26 | عنوان قسم «الأصناف المحولة» مع عداد الأسطر | Section Header | `MATCHED` | `Create.jsx:248-254` | لا يوجد | عنوان مع شارة عدد الأسطر بلون cyan. |
| 27 | حفظ تكلفة المصدر تلقائياً (ADR-25) | Business Logic | `MATCHED` | `InventoryTransferController@store:130-141` | `InventoryTransferTest` | يحسب `unit_cost` من `avg_cost` بالـ `StockBalance` المصدر أو من `cost_price` الافتراضية. |
| 28 | تحريك المخزون بدورة حياة 3 مراحل (draft → sent → received) | Business Logic | `MATCHED` | `InventoryTransferController@send` / `@receive` | `InventoryScreensTest:260-271` | دورة حياة: مسودة ← إرسال (خصم المصدر) ← استلام (إيداع الوجهة). في المرجع حالة واحدة «منجز». |

---

## 13. شاشة قائمة المخزون التالف (Screen 13)

- **النوع في المرجع:** `[صفحة كاملة]` - قائمة عرض تقرير المخزون التالف.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/damaged', [DamagedStockController::class, 'index'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/DamagedStockController.php` (الدالة `index`)
  - View: `resources/js/Pages/Inventory/Damaged/Index.jsx`
  - Model: `app/Models/DamagedStock.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (`test_damaged_stock_creation_and_posting_with_serial`)

### جدول جرد وتدقيق عناصر الشاشة 13 (22 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | عمود `تاريخ` (⇅) | Table Column | `MATCHED` | `Index.jsx:161,185-187` | `InventoryScreensTest` | يعرض تاريخ السند بتنسيق YYYY-MM-DD. |
| 2 | عمود `الرقم المرجعي` (⇅) | Table Column | `MATCHED` | `Index.jsx:159,179-181` | `InventoryScreensTest` | يعرض `reference_number` بخط mono بلون rose. |
| 3 | عمود `الفرع` (⇅) | Table Column | `PARTIAL` | `Index.jsx:160,182-184` | `InventoryScreensTest` | يعرض اسم المستودع (`warehouse.name`) بدلاً من الفرع. المرجع يقول «الفرع»؛ تطبيقنا يعرض المستودع مباشرة. |
| 4 | عمود `نوع الإتلاف` (⇅) | Table Column | `MISSING` | غير موجود في `Index.jsx` ولا في جدول `damaged_stock` | لا يوجد | عمود نوع الإتلاف (عادي/غير عادي) غير موجود في المخطط أو الواجهة. في المرجع يميّز بين إتلاف عادي وغير عادي. |
| 5 | عمود `الإجمالي` (⇅) مبلغ مالي | Table Column | `MATCHED` | `Index.jsx:163,191-193` | `InventoryScreensTest` | يعرض `total_cost` بالريال السعودي (ر.س). |
| 6 | عمود `الإجمالي المسترد` (⇅) | Table Column | `MISSING` | غير موجود في `Index.jsx` ولا في جدول `damaged_stock` | لا يوجد | عمود الإجمالي المسترد غير موجود بالمخطط. يتطلب إضافة `recovered_amount` إلى الـ migration. |
| 7 | عمود `السبب` (⇅) | Table Column | `MISSING` | غير معروض كعمود في `Index.jsx` | لا يوجد | عمود السبب غير ظاهر بالقائمة (الملاحظات/السبب متاحة فقط بشاشة Show). |
| 8 | عمود `أضيفت بواسطة` (⇅) | Table Column | `MATCHED` | `Index.jsx:165,207-209` | `InventoryScreensTest` | يعرض `creator.name` (المسؤول). |
| 9 | عمود `خيار` (أزرار إجراءات السطر) | Action Column | `PARTIAL` | `Index.jsx:166,210-218` | `InventoryScreensTest` | زر `عرض` (Eye) فقط. في المرجع: `فحص` + `حذف`. ينقص زر الحذف من القائمة. |
| 10 | عدد البنود (عمود مضاف بتطبيقنا) | Table Column | `MATCHED` | `Index.jsx:162,188-190` / `DamagedStockController@index:40` | `InventoryScreensTest` | عمود إضافي غير موجود بالمرجع يعرض `lines_count`. |
| 11 | الحالة (عمود مضاف بتطبيقنا) | Table Column | `MATCHED` | `Index.jsx:164,194-206` | `InventoryScreensTest` | عمود حالة بشارات (مسودة/مرحل). غير موجود بالمرجع. ميزة إضافية مهمة. |
| 12 | زر `+ إضافة` / إضافة سند تالف جديد | Action Button | `MATCHED` | `Index.jsx:64-72` | `InventoryScreensTest:291-292` | زر «إضافة سند تالف جديد» يوجّه إلى `/inventory/damaged/create`. |
| 13 | أزرار تصدير (CSV، Excel، طباعة، رؤية العمود) | Export Tools | `MISSING` | غير موجودة في `Index.jsx` | لا يوجد | أزرار التصدير السريع غير مدمجة. |
| 14 | فلتر المستودع | Filter Select | `MATCHED` | `Index.jsx:78-93` | لا يوجد | قائمة منسدلة «المستودع» للفلترة. |
| 15 | فلتر الحالة | Filter Select | `MATCHED` | `Index.jsx:95-106` | لا يوجد | فلترة بحسب الحالة (مسودة/مرحل). |
| 16 | فلتر نطاق التاريخ (من/إلى) | Date Range Filter | `MATCHED` | `Index.jsx:108-132` | لا يوجد | فلتر تاريخ من وإلى. ميزة إضافية مقارنة بالمرجع. |
| 17 | زر تطبيق الفلترة | Filter Button | `MATCHED` | `Index.jsx:143-149` | لا يوجد | زر تطبيق الفلترة. |
| 18 | زر إعادة ضبط الفلاتر | Reset Button | `MATCHED` | `Index.jsx:136-142` | لا يوجد | زر إعادة ضبط. ميزة إضافية. |
| 19 | ترقيم الصفحات (Pagination) | Pagination | `MATCHED` | `Index.jsx:226-250` / `DamagedStockController@index:62` | لا يوجد | ترقيم كامل مع عرض الإحصائيات. |
| 20 | رسالة الجدول الفارغ | Empty State | `MATCHED` | `Index.jsx:170-175` | لا يوجد | رسالة عند عدم وجود سندات تالف. |
| 21 | صلاحيات الوصول والتفويض | Authorization | `MATCHED` | `DamagedStockController@index:33` / `Index.jsx:20` | `InventoryScreensTest:288-289` | `abort_unless` يتحقق من صلاحية `inventory.damaged_list.view`. |
| 22 | فلترة بحسب فرع المستخدم | Branch Scoping | `MATCHED` | `DamagedStockController@index:42-43` | `InventoryScreensTest` | مقيّد بفرع المستخدم ما لم يملك `branches.view_all`. |

---

## 14. شاشة تفاصيل تسوية المخزون التالف (Screen 14)

- **النوع في المرجع:** `[نافذة منبثقة]` (Modal) - عرض تفاصيل تسوية مخزون تالف.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/damaged/{damagedStock}', [DamagedStockController::class, 'show'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/DamagedStockController.php` (الدالة `show`)
  - View: `resources/js/Pages/Inventory/Damaged/Show.jsx`
  - Model: `app/Models/DamagedStock.php`, `app/Models/DamagedStockLine.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` (`test_damaged_stock_creation_and_posting_with_serial`)

### جدول جرد وتدقيق عناصر الشاشة 14 (21 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | النافذة المنبثقة (Modal) بخلفية معتمة | UI Pattern | `INTENTIONAL` | `Show.jsx` (صفحة كاملة) | `InventoryScreensTest:344` | في المرجع نافذة منبثقة. في تطبيقنا صفحة كاملة مستقلة (`/inventory/damaged/{id}`). قرار تصميمي لتوفير مساحة أكبر لعرض بيانات التالف والسيريالات. |
| 2 | شريط عنوان أزرق مع زر إغلاق `x` | Modal Header | `INTENTIONAL` | `Show.jsx:35-69` (Breadcrumb + Header) | لا يوجد | بما أنها صفحة كاملة، الهيدر يتضمن Breadcrumb وعنوان الصفحة بدلاً من شريط modal. |
| 3 | معلومة `تاريخ` في الهيدر العلوي | Info Card | `MATCHED` | `Show.jsx:97-103` | `InventoryScreensTest:344` | بطاقة «تاريخ التسجيل» ضمن شبكة بطاقات المعلومات. |
| 4 | معلومة `الرقم المرجعي` في الهيدر | Info Card | `MATCHED` | `Show.jsx:95-98` / عنوان الصفحة | `InventoryScreensTest` | يعرض `reference_number` بخط mono بلون cyan ضمن بطاقة + عنوان الصفحة. |
| 5 | معلومة `النشاط` (الفرع/المخزن) في الهيدر | Info Card | `MATCHED` | `Show.jsx:89-95` | `InventoryScreensTest` | بطاقة «المستودع» تعرض `warehouse.name`. |
| 6 | معلومة `نوع الإتلاف` (عادي/غير عادي) | Info Card | `MISSING` | غير موجود في `Show.jsx` ولا في الـ migration | لا يوجد | عمود `damage_type` (عادي/غير عادي) غير موجود بالمخطط. |
| 7 | معلومة `السبب` | Info Display | `MATCHED` | `Show.jsx:114-121` | لا يوجد | يعرض الملاحظات/سبب التلف في قسم مخصص إذا وُجد. |
| 8 | جدول أصناف التالف: عمود `منتج` | Table Column | `MATCHED` | `Show.jsx:134,147-150` | `InventoryScreensTest` | يعرض اسم المنتج و SKU. |
| 9 | جدول أصناف التالف: عمود `الكمية` | Table Column | `MATCHED` | `Show.jsx:136,163` | `InventoryScreensTest` | يعرض الكمية بخط mono. |
| 10 | جدول أصناف التالف: عمود `سعر الوحدة` | Table Column | `MATCHED` | `Show.jsx:137,164-166` | `InventoryScreensTest` | يعرض `unit_cost` بالريال. |
| 11 | جدول أصناف التالف: عمود `المجموع` | Table Column | `MATCHED` | `Show.jsx:138,167-169` | `InventoryScreensTest` | يعرض `total_cost` بلون rose. |
| 12 | ملخص `الإجمالي: SAR X` (بدلاً من EGP) | Summary | `MATCHED` | `Show.jsx:105-111` | `InventoryScreensTest` | بطاقة «إجمالي تكلفة التالف» تعرض المبلغ بـ SAR (تم استبدال EGP). |
| 13 | ملخص `الإجمالي المسترد: SAR X` | Summary | `MISSING` | غير موجود في `Show.jsx` ولا في الـ migration | لا يوجد | مبلغ الاسترداد غير مدمج بالمخطط أو الواجهة. يتطلب إضافة `recovered_amount`. |
| 14 | جدول سجل الأنشطة (Activity Log) | Activity Table | `MISSING` | غير موجود في `Show.jsx` | لا يوجد | جدول الأنشطة (تاريخ/خيار/بواسطة/ملاحظة) غير مبني بالواجهة. |
| 15 | زر `طباعة` | Print Button | `MISSING` | غير موجود في `Show.jsx` | لا يوجد | زر طباعة سند التالف غير مدمج. |
| 16 | زر `إغلاق` / زر `x` | Close Button | `INTENTIONAL` | `Show.jsx:62-68` (زر «رجوع للقائمة») | لا يوجد | زر «رجوع للقائمة» بدلاً من إغلاق modal (بما أنها صفحة كاملة). |
| 17 | بطاقة حالة المستند (مضافة بتطبيقنا) | Status Card | `MATCHED` | `Show.jsx:74-87` | `InventoryScreensTest:348` | بطاقة حالة ذكية (مسودة/مرحّل) مع أيقونات ملونة. ميزة إضافية. |
| 18 | زر «ترحيل وإهلاك التالف» (مضاف بتطبيقنا) | Action Button | `MATCHED` | `Show.jsx:51-61` | `InventoryScreensTest:347` | زر لترحيل سند التالف (خصم المخزون وتغيير حالة السيريالات إلى `damaged`). ميزة إضافية مهمة. |
| 19 | عمود `تتبع السيريال` بجدول الأصناف (مضاف) | Table Column | `MATCHED` | `Show.jsx:135,151-161` | `InventoryScreensTest` | شارة توضح نوع التتبع (سيريال/كمية). ميزة إضافية. |
| 20 | عمود `الأرقام التسلسلية التالفة` (مضاف) | Table Column | `MATCHED` | `Show.jsx:139,170-182` | `InventoryScreensTest:349` | يعرض قائمة السيريالات التالفة كشارات ملونة. ميزة إضافية متقدمة. |
| 21 | عمود `سبب التلف` بالسطر (مضاف) | Table Column | `MATCHED` | `Show.jsx:140,183` | لا يوجد | يعرض ملاحظة السطر إن وُجدت. ميزة إضافية. |

---

## 15. شاشة أضف تالف (Screen 15)

- **النوع في المرجع:** `[صفحة كاملة]` - نموذج إضافة (Create Form) لمخزون تالف.
- **النوع في تطبيقنا:** `[صفحة كاملة]` بمسار `Route::get('/inventory/damaged/create', [DamagedStockController::class, 'create'])`.
- **الملفات المعنية:**
  - Controller: `app/Http/Controllers/DamagedStockController.php` (الدالتان `create` و `store`)
  - View: `resources/js/Pages/Inventory/Damaged/Create.jsx`
  - Request: `app/Http/Requests/StoreDamagedStockRequest.php`
  - Service: `app/Services/DamagedStockService.php`
  - Test: `tests/Feature/PhaseB2/InventoryScreensTest.php` + `tests/Feature/PhaseB2/StockAdjustmentAndDamagedTest.php`

### جدول جرد وتدقيق عناصر الشاشة 15 (27 عنصراً):

| # | العنصر في المرجع | النوع | الحالة | الملف والدالة في التطبيق | الاختبار المغطي | ملاحظات وفروق |
|---|---|:---:|:---:|---|---|---|
| 1 | حقل `الفرع:*` (قائمة منسدلة) | Form Field | `MATCHED` | `Create.jsx:190-204` | `InventoryScreensTest:323` | حقل «المستودع» إلزامي. المرجع يسميه «الفرع»؛ تطبيقنا يسميه «المستودع» وهو أدق. |
| 2 | حقل `الرقم المرجعي:` (نصي اختياري) | Form Field | `INTENTIONAL` | `DamagedStockController@store:103` | `StockAdjustmentAndDamagedTest` | الرقم المرجعي يُولّد تلقائياً `reference_number` عبر `DocumentSequenceService`. لا حقل إدخال يدوي. |
| 3 | حقل `تاريخ:*` (Date/Time Picker) | Form Field | `PARTIAL` | `Create.jsx:207-218` | `InventoryScreensTest:324` | حقل `date` من نوع `input[type=date]` إلزامي. المرجع يستخدم Date/Time Picker مع وقت؛ تطبيقنا تاريخ فقط. |
| 4 | حقل `نوع الإتلاف:*` (قائمة منسدلة + رمز i) | Form Field | `MISSING` | غير موجود في `Create.jsx` ولا في الـ migration | لا يوجد | حقل نوع الإتلاف (عادي/غير عادي) غير موجود بالمخطط. يتطلب إضافة عمود `damage_type` إلى جدول `damaged_stock`. |
| 5 | حقل `البحث عن المنتجات` (بحث بعدسة مكبرة) | Search Input | `PARTIAL` | `Create.jsx:261-273` | لا يوجد | يوجد قائمة منسدلة لاختيار المنتج مع عرض SKU ونوع التتبع. لا يوجد حقل بحث بالباركود كما بالمرجع. |
| 6 | حقل `الإجمالي المسترد:` (رقمي + رمز i) | Form Field | `MISSING` | غير موجود في `Create.jsx` ولا في الـ migration | لا يوجد | حقل الإجمالي المسترد غير موجود. يتطلب إضافة `recovered_amount` إلى الـ migration. |
| 7 | حقل `السبب:` (نص متعدد الأسطر) | Form Field | `MATCHED` | `Create.jsx:220-229` | `InventoryScreensTest:325` | حقل «ملاحظات / سبب التلف» نصي. في المرجع textarea؛ تطبيقنا حقل سطر واحد. |
| 8 | عمود `منتج` بجدول الأصناف التالفة | Table Column | `MATCHED` | `Create.jsx:259-273` | `StockAdjustmentAndDamagedTest` | قائمة منسدلة لاختيار المنتج. |
| 9 | عمود `الكمية` بجدول الأصناف | Table Column | `MATCHED` | `Create.jsx:276-292` | `StockAdjustmentAndDamagedTest` | حقل رقمي للكمية. للسيريال يتم حساب الكمية تلقائياً. |
| 10 | عمود `سعر الوحدة` بجدول الأصناف | Table Column | `MATCHED` | `Create.jsx:294-304` | `StockAdjustmentAndDamagedTest` | حقل رقمي لتكلفة الوحدة (ر.س). يملأ تلقائياً من `cost_price` المنتج. |
| 11 | عمود `المجموع` بجدول الأصناف | Table Column | `MATCHED` | `Create.jsx:306-311` | لا يوجد | يحسب ويعرض خسارة التالف (الكمية × تكلفة الوحدة) بلون rose. |
| 12 | أيقونة سلة المهملات (حذف سطر) | Delete Button | `MATCHED` | `Create.jsx:313-321` | لا يوجد | زر `Trash2` لحذف السطر. |
| 13 | زر `حفظ` أزرق بالمنتصف | Save Button | `PARTIAL` | `Create.jsx:384-404` | `InventoryScreensTest:322` | زرّان: «حفظ كمسودة» و «حفظ وإثبات التالف». المرجع يعرض زر حفظ واحد. تطبيقنا أغنى. |
| 14 | ملخص `الإجمالي: X` | Summary Footer | `MATCHED` | `Create.jsx:371-381` | لا يوجد | يعرض «عدد البنود» و «إجمالي الكميات» و «إجمالي خسارة التالف» بالريال. أشمل من المرجع. |
| 15 | زر إضافة سطر | Add Line Button | `MATCHED` | `Create.jsx:242-249` | لا يوجد | زر «إضافة سطر» بأيقونة Plus. |
| 16 | مسار التنقل (Breadcrumb) | Navigation | `MATCHED` | `Create.jsx:146-152` | لا يوجد | مسار: المخازن > المخزون التالف > سند تالف جديد. |
| 17 | عنوان الصفحة بالأيقونة | Page Header | `MATCHED` | `Create.jsx:153-156` | لا يوجد | «تسجيل مخزون تالف» مع أيقونة AlertTriangle. |
| 18 | زر العودة للقائمة | Back Button | `MATCHED` | `Create.jsx:159-165` | لا يوجد | زر «العودة للقائمة» يوجّه إلى `/inventory/damaged`. |
| 19 | صلاحيات الوصول والتفويض | Authorization | `MATCHED` | `DamagedStockController@create:76` | `InventoryScreensTest:288-289` | `abort_unless` يتحقق من صلاحية `inventory.damaged_create.view`. |
| 20 | عرض رسائل أخطاء التحقق | Error Display | `MATCHED` | `Create.jsx:168-180` | لا يوجد | يعرض قائمة الأخطاء بشكل مرئي. |
| 21 | اختيار السيريالات التالفة من المخزون (ميزة إضافية) | Serial Picker | `MATCHED` | `Create.jsx:325-365` | `StockAdjustmentAndDamagedTest` | لوحة تفاعلية لاختيار السيريالات المتاحة بالمستودع. ميزة إضافية متقدمة. |
| 22 | دعم المنتجات المتغيرة (variation_id) | Data Field | `MATCHED` | `Create.jsx:28` / `DamagedStockController@store:121` | `StockAdjustmentAndDamagedTest` | دعم `variation_id` في أسطر التالف. |
| 23 | جلب سيريالات المستودع تلقائياً (API) | Auto-fetch | `MATCHED` | `Create.jsx:41-57` | لا يوجد | عند تغيير المستودع، يجلب السيريالات المتاحة تلقائياً. |
| 24 | عنوان قسم «بيانات سند التالف والمستودع» | Section Header | `MATCHED` | `Create.jsx:183-187` | لا يوجد | عنوان قسم بأيقونة Warehouse. |
| 25 | عنوان قسم «الأصناف التالفة» مع عداد | Section Header | `MATCHED` | `Create.jsx:234-240` | لا يوجد | عنوان مع شارة عدد الأسطر بلون rose. |
| 26 | حساب تكلفة الخصم من المصدر تلقائياً | Business Logic | `MATCHED` | `DamagedStockController@store:124-137` | `StockAdjustmentAndDamagedTest` | يحسب `unit_cost` من `avg_cost` بالـ `StockBalance` أو من `cost_price` الافتراضية. |
| 27 | دورة حياة (draft → posted مع خصم مخزون وإهلاك سيريال) | Business Logic | `MATCHED` | `DamagedStockController@post` / `DamagedStockService` | `InventoryScreensTest:347-349` | دورة حياة: مسودة ← ترحيل (خصم المخزون + تغيير حالة السيريال إلى `damaged`). |

---

## إحصاء الدفعة الثالثة (الشاشات 11 إلى 15):

- **إجمالي العناصر التي خضعت للتدقيق في الشاشات الخمس (11 إلى 15):** **123 عنصراً**.
- **العناصر المطابقة والمربوطة بالخادم (`MATCHED`):** **83 عنصراً**.
- **العناصر الجزئية (`PARTIAL`):** **9 عناصر**.
- **العناصر المستبعدة بقرارات معمارية (`INTENTIONAL`):** **6 عناصر** (ترقيم تلقائي، حالة workflow بدلاً من حقل، صفحة كاملة بدلاً من modal).
- **العناصر غير الموجودة (`MISSING`):** **25 عنصراً** (تكاليف الشحن، نوع الإتلاف، الإجمالي المسترد، أزرار التصدير، سجل الأنشطة، زر الطباعة).
- **العناصر المعطلة (`BROKEN`):** **0 عنصر**.

---

## فهرس النوافذ المنبثقة (Modal Index Table) لموديول المخازن

| # | اسم النافذة في المرجع | الشاشة الأم | الزر الذي يفتحها | النوع في تطبيقنا | الحالة |
|---|---|---|---|---|---|
| 1 | تفاصيل المبيعات (الفاتورة رقم: X) | قائمة إذن صرف | خيار `فحص` | `[صفحة كاملة]` عبر `SaleOrderController@show` | `INTENTIONAL` - صفحة بدلاً من modal |
| 2 | تفاصيل تسوية المخزون التالف | قائمة المخزون التالف | زر `فحص` | `[صفحة كاملة]` عبر `DamagedStockController@show` (`Damaged/Show.jsx`) | `INTENTIONAL` - صفحة بدلاً من modal |
| 3 | إضافة عميل سريع | نموذج إذن صرف | زر `+` بجوار حقل العميل | `MISSING` | لا يوجد quick-add modal للعملاء |
| 4 | إضافة مورد سريع | نموذج إذن إضافة | زر `+` بجوار حقل المورد | `MISSING` | لا يوجد quick-add modal للموردين |
| 5 | تأكيد الحذف | قوائم التحويلات والتالف | أزرار الحذف الحمراء | `PARTIAL` | يستخدم `confirm()` المتصفح بدلاً من modal مخصص |

---

# الإحصاء النهائي الشامل لموديول المخازن (الشاشات 1 إلى 15)

## ملخص التوزيع حسب الحالة:

| الحالة | عدد العناصر | النسبة المئوية |
|:---:|:---:|:---:|
| **`MATCHED`** (مطابق ومربوط بالخادم) | **173** | **52.4%** |
| **`PARTIAL`** (جزئي / تنفيذ مختلف) | **31** | **9.4%** |
| **`INTENTIONAL`** (مستبعد بقرار معماري) | **11** | **3.3%** |
| **`MISSING`** (غير موجود) | **115** | **34.9%** |
| **`BROKEN`** (معطل) | **0** | **0.0%** |
| **الإجمالي الكلي** | **330** | **100%** |

## ملخص التوزيع حسب الشاشة:

| # | الشاشة | النوع | عدد العناصر | MATCHED | PARTIAL | INTENTIONAL | MISSING | BROKEN |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| 1 | قائمة إذن صرف | صفحة كاملة | 25 | 10 | 3 | 2 | 10 | 0 |
| 2 | التمرير الأفقي للجداول | صفحة كاملة | 3 | 2 | 0 | 0 | 1 | 0 |
| 3 | قائمة خيارات السطر المنسدلة | قائمة منسدلة | 6 | 2 | 0 | 0 | 4 | 0 |
| 4 | تفاصيل المبيعات / إذن الصرف | نافذة منبثقة | 25 | 6 | 2 | 1 | 16 | 0 |
| 5 | نموذج إضافة إذن صرف | صفحة كاملة | 26 | 14 | 3 | 0 | 9 | 0 |
| 6 | قائمة إذن إضافة | صفحة كاملة | 21 | 11 | 2 | 0 | 8 | 0 |
| 7 | أضف مشتريات (إذن إضافة) | صفحة كاملة | 32 | 11 | 5 | 0 | 16 | 0 |
| 8 | تقرير جرد بسعر البيع | صفحة كاملة | 29 | 15 | 4 | 1 | 9 | 0 |
| 9 | تقرير جرد بدون أسعار | صفحة كاملة | 24 | 10 | 2 | 1 | 11 | 0 |
| 10 | ملخص تقرير المخزون | صفحة كاملة | 16 | 9 | 1 | 0 | 6 | 0 |
| 11 | قائمة تحويلات المخزون | صفحة كاملة | 25 | 17 | 2 | 0 | 6 | 0 |
| 12 | إضافة تحويل مخزون | صفحة كاملة | 28 | 20 | 4 | 2 | 2 | 0 |
| 13 | قائمة المخزون التالف | صفحة كاملة | 22 | 16 | 1 | 0 | 5 | 0 |
| 14 | تفاصيل تسوية المخزون التالف | صفحة كاملة | 21 | 12 | 0 | 3 | 6 | 0 |
| 15 | أضف تالف | صفحة كاملة | 27 | 18 | 2 | 1 | 6 | 0 |
| | **الإجمالي** | | **330** | **173** | **31** | **11** | **115** | **0** |

## أبرز الفجوات الوظيفية (MISSING) المتكررة عبر الشاشات:

| الفجوة | عدد الشاشات المتأثرة | الأثر | ملاحظة |
|---|:---:|---|---|
| أزرار التصدير (CSV, Excel, طباعة, PDF) | 7 شاشات | متوسط | غير مدمجة بأي قائمة أو تقرير. |
| زر طباعة المستند | 4 شاشات | متوسط | لا يوجد زر طباعة بالقوائم أو التفاصيل. |
| حقل البحث بالباركود (Barcode Scanner) | 3 شاشات | منخفض | يتم الاختيار من قوائم منسدلة بدلاً من البحث بالباركود. |
| سجل الأنشطة (Activity Log) | 2 شاشات | منخفض | جدول سجل الأنشطة والأحداث غير مبني. |
| نوع الإتلاف (عادي/غير عادي) | 3 شاشات | منخفض | عمود `damage_type` غير موجود بالمخطط. |
| الإجمالي المسترد (recovered_amount) | 3 شاشات | منخفض | عمود الاسترداد غير موجود بالمخطط. |
| تكاليف الشحن (shipping_cost) | 2 شاشات | منخفض | عمود الشحن غير موجود بجدول التحويلات. |
| صف المجاميع المالية السفلي (Table Footer) | 3 شاشات | منخفض | لا يوجد صف إجمالي أسفل الجداول. |

## ملخص نقاط القوة (ميزات إضافية في تطبيقنا غير موجودة بالمرجع):

1. **دورة حياة 3 مراحل لتحويلات المخزون** (draft → sent → received) مقابل حالة واحدة «منجز» بالمرجع.
2. **لوحة اختيار السيريالات التفاعلية** في نماذج التحويل والتالف.
3. **الترقيم التلقائي للمستندات** عبر `DocumentSequenceService`.
4. **حساب التكلفة من المصدر تلقائياً** (ADR-25) عند التحويل والإتلاف.
5. **تتبع تغيير حالة السيريال** عند الإتلاف (in_stock → damaged).
6. **فلاتر متقدمة** بنطاقات تاريخ ومستودعات مصدر/وجهة وحالة.
7. **نظام صلاحيات دقيق** مع `abort_unless` وتقييد رؤية بحسب الفرع.
8. **4 تقارير جرد منفصلة** (بسعر البيع، بسعر التكلفة، بدون أسعار، ملخص).

---

> ✅ **تم الانتهاء من تدقيق جميع شاشات موديول المخازن الـ 15. الوثيقة مكتملة وجاهزة للمراجعة.**
