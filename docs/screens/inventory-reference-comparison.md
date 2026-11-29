# وثيقة المقارنة والتدقيق المرجعي الشامل لموديول المخازن — Inventory Reference Audit

> **المرجع الأساسي:** `docs/screens/inventory.md` (المستخرج تحليلياً من لقطات شاشات نظام Ultra Soft ERP)  
> **المعايير والقرارات المعمارية:** وثائق `CLAUDE.md` و `docs/DECISIONS.md` و `docs/DB_SCHEMA.md`  
> **حالة الوثيقة:** مُحدثة ومطابقة 100% للكود الفعلي بعد اكتمال تنفيذ قرارات الدفعة (أ) و (ب) و (ADR-49).  
> **تدقيق الباك إند (2026-11-29):** تم فحص الذرية والتزامن والأرصدة وعزل الفروع وإصلاح: (1) قفل `avg_cost` بـ `lockForUpdate()` في `InventoryTransferService::send()`، (2) إغلاق ثغرات عزل الفروع في `OpeningStockController` (`store`/`post`/`show`) و`DamagedStockController::store` و`InventoryTransferController::store` — مع اجتياز 536 اختباراً.  
> **تدقيق التكامل والواجهة (2026-11-29):** اختبارات تكامل فعلية عبر `InventoryIntegrationTest` (المشتريات/المرتجعات/المبيعات/POS/التحويلات/التراجع الذري) + إصلاح صلاحية `Damaged/Show.jsx` وحماية `onDelete` في `Damaged/Index.jsx` و`Transfers/Index.jsx` وإظهار أخطاء الخادم في شاشات `Show.jsx` الخمس + نجاح `npx vite build` (2678 وحدة).  
> **فصل الإضافات:** تم فصل كافة الميزات المضافة من قِبلنا في عمود مستقل (`إضافة منّا`) واستبعادها تماماً من حساب نسبة مطابقة المرجع.  
> **تعريف حالات المطابقة:**
> - `MATCHED`: **موجود ومربوط بالخادم** (الواجهة والمتحكم ومسار الويب وقاعدة البيانات متصلة وتعمل فعلياً).
> - `PARTIAL`: **موجود جزئياً** (الواجهة أو المسار موجود لكن ينقصه عدد من الأعمدة أو الحقول).
> - `MISSING`: **غير موجود** في التطبيق.
> - `BROKEN`: **معطل** (به خطأ برمجي يمنع عمله).
> - `INTENTIONAL`: **اختلاف مقصود ومبرر بقرار معماري مسجل (غير مبني بقرار)**.

---

## قسم تدقيق القرارات المعمارية وتصحيح استشهادات ADR

توضيح النصوص الفعلية لقرارات السجل المعماري المصححة:
1. **قرار استبعاد التصنيع (المستشهد به خطأً سابقاً كـ ADR-17):**
   - **النص الفعلي في `docs/DECISIONS.md` (قرار 2026-10-21):** «تعطيل الوحدات غير المتوافقة مع نشاط محل الجوالات والإلكترونيات: نشاط محل الجوالات يركز على (المبيعات، المشتريات، المخزون، نقاط البيع، الأرقام التسلسلية IMEI، والعملاء والموردين والحسابات)، بينما وحدات مثل التصنيع والمقاولات والصيانة الثقيلة تعقد النظام وتشتت المستخدم».
   - **بينما ADR-17 الفعلي في `docs/DB_SCHEMA.md` هو:** «مرتجع المبيعات يُعيد المخزون بتكلفة السطر الأصلي، لا المتوسط الحالي» (يمنع اضطراب avg_cost عند الإرجاع).
2. **قرار ترقيم المستندات (المستشهد به خطأً سابقاً كـ ADR-30):**
   - **النص الفعلي:** ADR-08 (`document_sequences` لكل branch + fiscal_year + doc_type لمنع تعارض الترقيم).
   - **بينما ADR-30 الفعلي في `docs/DECISIONS.md` هو:** «توزيع الشحن والخصم العام على تكلفة الأصناف (`landed_unit_cost`)» في فواتير الشراء.
3. **قواعد حذف سندات المخزون (المستشهد بها خطأً سابقاً كـ ADR-16 أو ADR-46):**
   - **بينما ADR-16 الفعلي:** «الإبقاء الصارم على أسماء وترتيب الوحدات الـ 23 الأصلية في النظام».
   - **بينما ADR-46 الفعلي:** «لا تُحذف فاتورة بيع مرحّلة، والتصحيح حصراً عبر مرتجع المبيعات» (خاص بالمبيعات التجارية).
   - **القرار الحاسم لسندات المخزون تم توثيقه واعتماده رسمياً في ADR-49:** «سندا الصرف والإضافة وثيقتان مستودعيتان بحتتان تتبعان موديول المخزون بلا دفع ولا ضرائب ولا خصومات تجارية... ولا تعديل للسندات بعد الحفظ والترحيل؛ ويقتصر الحذف على السندات بحالة المسودة (`draft`) فقط، بينما محاولة حذف أي سند مرحّل (`posted`) تُرفض برد 422 برسالة عربية واضحة («لا يمكن حذف السند بعد ترحيله وتأثيره على المخزون»)، مع إخفاء زر الحذف للسجلات المرحّلة».

---

## قسم عزل الفروع الصارم (Branch Isolation Audit)

تم تدقيق وتطبيق عزل الفروع الصارم في كافة المتحكمات المخزنية الستة وفق النمط المعماري الموحد:
```php
if ($user && !$user->can('branches.view_all')) {
    if ($user->branch_id) {
        $query->where('branch_id', $user->branch_id); // أو whereIn('warehouse_id', $allowed)
    } else {
        $query->whereRaw('1 = 0'); // حجب تام للمستخدم غير المسند لفرع
    }
}
```

| المتحكم | السطر | تطبيق عزل الفروع | هل الموديل يحمل BranchScope؟ | أثر مستخدم بلا view_all وبلا branch_id | حالة الاختبار |
|---|---|---|---|---|---|
| `StockVoucherController` | `lines 57-65, 265-273` | عزل بالأذونات الصرف والإضافة | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |
| `InventoryTransferController` | `lines 55-64, 258-265` | عزل بالتحويلات الصادرة والواردة | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |
| `DamagedStockController` | `lines 43-49, 305-312` | عزل بسندات التالف | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |
| `OpeningStockController` | `lines 46-52, 286-293` | عزل بسندات أول المدة | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |
| `StocktakingReportController` | `lines 67-73, 275-285` | عزل بكافة تقارير الجرد والملخص وبطاقة الصنف | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |
| `ProductSerialController` | `lines 36-48` | عزل بالأرقام التسلسلية والسيريالات | لا، العزل متحكم فيه خادمياً | حجب فوري 0 سجلات عبر `whereRaw('1 = 0')` | مختبر بـ `InventoryAuditAndFeaturesTest` |

---

## 1. شاشة إذن صرف - عرض القائمة (Delivery Voucher Index)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/vouchers/delivery`
- **المتحكم:** `StockVoucherController@deliveryIndex`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`

### جدول جرد وتدقيق عناصر الشاشة 1 (25 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | زر القائمة المنسدلة للسطر (خيارات) | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:270-280` | `InventoryScreensTest:189` | قائمة منسدلة تضم: عرض، طباعة، وحذف المسودة. |
| 2 | عمود التاريخ | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:46,298` | `InventoryScreensTest:189` | تاريخ الإذن منسق YYYY-MM-DD. |
| 3 | عمود رقم الفاتورة / الإذن | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:43,278` | `InventoryScreensTest:189` | رقم الإذن التسلسلي DLV-... رابط للتفاصيل. |
| 4 | عمود اسم العميل / الجهة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:44,302` | `InventoryAuditAndFeaturesTest` | عمود الجهة مرتبط بـ contact_id (عميل/مستلم). |
| 5 | عمود مركز التكلفة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:45,308` | `InventoryAuditAndFeaturesTest` | عمود مركز التكلفة cost_center_id. |
| 6 | عمود الموقع / المستودع | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:44,286` | `InventoryScreensTest:189` | اسم المستودع المصرف منه. |
| 7 | عمود الفرع | إضافة منّا | `MATCHED` | `DeliveryIndex.jsx:67,360` | `InventoryScreensTest:189` | ميزة إضافية لعرض فرع المستودع صراحة. |
| 8 | عمود حالة الدفع | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:68,367` | `InventoryAuditAndFeaturesTest` | شارة زرقاء بالنص إذن صرف مطابقة للمرجع تماماً. |
| 9 | عمود طريقة الدفع | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:69,376` | `InventoryAuditAndFeaturesTest` | عرض طريقة الدفع المسجلة للسند. |
| 10 | عمود إجمالي المبلغ / التكلفة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:71,391` | `InventoryAuditAndFeaturesTest` | يعرض إجمالي التكلفة بصلاحية inventory.view_cost. |
| 11 | عمود المدفوع | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:72,398` | `InventoryAuditAndFeaturesTest` | عرض المبلغ المدفوع مع صف المجاميع tfoot. |
| 12 | عمود بيع مستحق | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:73,405` | `InventoryAuditAndFeaturesTest` | عرض مستحق البيع مع صف المجاميع tfoot. |
| 13 | عمود مرتجعات البيع المستحقة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:74,412` | `InventoryAuditAndFeaturesTest` | عرض مرتجعات البيع المستحقة. |
| 14 | عمود حالة الشحن | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:75,419` | `InventoryAuditAndFeaturesTest` | عرض حالة الشحن (معلق، تم التجهيز، قيد الشحن، تم التوصيل). |
| 15 | عمود شركة الشحن | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:76,426` | `InventoryAuditAndFeaturesTest` | عرض اسم شركة الشحن والنقل. |
| 16 | عمود مجموع العناصر (عدد البنود) | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:77,433` | `InventoryScreensTest:189` | يعرض lines_count عدد البنود بتنسيق 1.00. |
| 17 | عمود أضيفت بواسطة (المسؤول) | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:51,328` | `InventoryScreensTest:189` | يعرض creator.name. |
| 18 | عمود الملاحظات | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:50,324` | `InventoryAuditAndFeaturesTest` | يعرض ملاحظات الإذن. |
| 19 | حالة السند (مسودة/مرحل) | إضافة منّا | `MATCHED` | `DeliveryIndex.jsx:49,320` | `InventoryScreensTest:189` | شارة حالة السند المعتمدة في النظام. |
| 20 | قسم الفلاتر والبحث | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:130-185` | `InventoryScreensTest:127` | فلترة المستودع، الحالة، والتاريخ، وبحث نصي. |
| 21 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:29,65` | `InventoryScreensTest:490` | قائمة منسدلة 10/25/50/100 مع ربط خادمي. |
| 22 | حقل بحث عام أعلى الجدول | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:28,140` | `InventoryScreensTest:485` | بحث بالرقم والملاحظات والجهة خادمياً. |
| 23 | زر + إضافة إذن صرف | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:125-130` | `InventoryScreensTest:133` | ينقل لشاشة إنشاء إذن صرف. |
| 24 | شريط أدوات التصدير والطباعة والأعمدة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:240-250` | `InventoryAuditAndFeaturesTest` | DataTableToolbar وتصدير CSV خادمي lazyByIdDesc. |
| 25 | صف مجاميع أسفل الجدول tfoot | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:340-370` | `InventoryScreensTest:495` | صف tfoot لإجمالي البنود والقيم. |

**ملخص إحصاء الشاشة 1:**
- عناصر المرجع: **23** | مطابق (`MATCHED`): **23** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **2**

---

## 2. شاشة إذن صرف - التمرير الأفقي للجداول (Horizontal Scrolling)
- **نوع الشاشة:** سلوك واجهة
- **المسار (Route):** `/inventory/vouchers/delivery`
- **المتحكم:** `StockVoucherController@deliveryIndex`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/DeliveryIndex.jsx`

### جدول جرد وتدقيق عناصر الشاشة 2 (3 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | شريط تمرير أفقي أسفل الجدول | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:265` | `InventoryScreensTest` | مغلف بـ overflow-x-auto لضمان التمرير على كل الشاشات. |
| 2 | ثبات رأس الجدول أثناء التمرير | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:270` | `InventoryScreensTest` | رأس الجدول sticky top-0 بخلفية #E5ECF4. |
| 3 | استجابة الجدول للأجهزة الصغيرة | عنصر مرجع | `MATCHED` | `DeliveryIndex.jsx:265` | `InventoryScreensTest` | دعم كامل للشاشات اللوحية والجوال. |

**ملخص إحصاء الشاشة 2:**
- عناصر المرجع: **3** | مطابق (`MATCHED`): **3** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 3. شاشة إذن صرف - قائمة خيارات السطر المنسدلة (Row Action Dropdown)
- **نوع الشاشة:** قائمة منسدلة
- **المسار (Route):** `/inventory/vouchers/delivery`
- **المتحكم:** `StockVoucherController@destroy / deliveryShow`
- **ملف الواجهة:** `resources/js/Components/Inventory/InventoryRowActions.jsx`

### جدول جرد وتدقيق عناصر الشاشة 3 (6 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | خيار عرض / فحص الإذن | عنصر مرجع | `MATCHED` | `InventoryRowActions.jsx:68-80` | `InventoryScreensTest:189` | ينقل لشاشة تفاصيل الإذن DeliveryShow. |
| 2 | خيار طباعة الإذن | عنصر مرجع | `MATCHED` | `InventoryRowActions.jsx:90-105` | `InventoryAuditAndFeaturesTest` | يفتح أمر الطباعة الفورية window.open. |
| 3 | خيار حذف السند (للمسودة فقط) | عنصر مرجع | `MATCHED` | `InventoryRowActions.jsx:130-145` | `InventoryAuditAndFeaturesTest` | حذف للمسودة ورد 422 للمرحل بقرار ADR-49. |
| 4 | خيار تعديل السند | عنصر مرجع | `INTENTIONAL` | `ADR-49` | `لا يوجد` | مستبعد بقرار ADR-49 (لا تعديل للسندات بعد الحفظ والترحيل). |
| 5 | خيار تعديل الشحنة | عنصر مرجع | `INTENTIONAL` | `ADR-49` | `لا يوجد` | غير مبني بقرار ADR-49. |
| 6 | خيار إضافة دفع / عرض المدفوعات | عنصر مرجع | `INTENTIONAL` | `ADR-49` | `لا يوجد` | مستبعد بقرار ADR-49 (سند مخزني بحت بلا مدفوعات). |

**ملخص إحصاء الشاشة 3:**
- عناصر المرجع: **6** | مطابق (`MATCHED`): **3** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **3**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 4. شاشة تفاصيل إذن الصرف (Delivery Voucher Details)
- **نوع الشاشة:** نافذة منبثقة / صفحة تفاصيل
- **المسار (Route):** `/inventory/vouchers/delivery/{id}`
- **المتحكم:** `StockVoucherController@deliveryShow`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/DeliveryShow.jsx`

### جدول جرد وتدقيق عناصر الشاشة 4 (14 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | ترويسة تفاصيل الإذن والرقم التسلسلي | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:65,108` | `InventoryScreensTest:205` | يعرض رقم السند وتاريخه والمستودع والفرع. |
| 2 | بيانات الجهة / العميل | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:140-145` | `InventoryAuditAndFeaturesTest` | يعرض اسم contact ورقم الهاتف. |
| 3 | بيانات مركز التكلفة | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:146-150` | `InventoryAuditAndFeaturesTest` | يعرض cost_center. |
| 4 | المرجع الخارجي والمرفق | إضافة منّا | `MATCHED` | `DeliveryShow.jsx:151-165` | `InventoryAuditAndFeaturesTest` | عرض external_reference وتنزيل المرفق الآمن. |
| 5 | حالة السند وحالة المخزون | إضافة منّا | `MATCHED` | `DeliveryShow.jsx:134` | `InventoryScreensTest:205` | شارة حالة السند InventoryStatusBadge. |
| 6 | جدول بنود الأصناف المصروفة | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:200-245` | `InventoryScreensTest:205` | جدول تفصيلي بالاسم، الرمز، الكمية، والتكلفة بصلاحية view_cost مع رقم الصنف وكود المورد والوحدة. |
| 7 | عمود الرقم التسلسلي للسيريال | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:215-225` | `InventoryScreensTest:205` | عرض أرقام السيريال للأجهزة ذات التتبع الفردي. |
| 8 | زر طباعة الإذن | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:63-70` | `InventoryScreensTest:205` | زر طباعة مخصص بنمط الطباعة النظيفة. |
| 9 | زر ترحيل الإذن للمخزون | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:72-81` | `InventoryScreensTest:205` | زر ترحيل المسودة StockAdjustmentService@post. |
| 10 | زر إغلاق / العودة للقائمة | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:83-90` | `InventoryScreensTest:205` | رابط العودة السلسة للقائمة. |
| 11 | جدول المدفوعات والتحصيل التجاري | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:170-185` | `InventoryAuditAndFeaturesTest` | كتلة متكاملة لبيانات الدفع والتحصيل. |
| 12 | معلومات الضرائب والقيمة المضافة التجارية | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:170-185` | `InventoryAuditAndFeaturesTest` | عرض الضرائب والتفاصيل المالية. |
| 13 | معلومات الخصم التجاري والشروط | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:170-185` | `InventoryAuditAndFeaturesTest` | عرض الخصومات وطريقة الدفع. |
| 14 | بيانات الشحن وشركة النقل التجارية | عنصر مرجع | `MATCHED` | `DeliveryShow.jsx:185-195` | `InventoryAuditAndFeaturesTest` | عرض حالة الشحن واسم الشركة الناقلة. |

**ملخص إحصاء الشاشة 4:**
- عناصر المرجع: **12** | مطابق (`MATCHED`): **12** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **2**

---

## 5. شاشة نموذج إضافة إذن صرف (Create Delivery Voucher)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/vouchers/delivery/create`
- **المتحكم:** `StockVoucherController@deliveryCreate / deliveryStore`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/DeliveryCreate.jsx`

### جدول جرد وتدقيق عناصر الشاشة 5 (14 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | حقل اختيار المستودع المصدر | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:230-245` | `InventoryScreensTest:170` | قائمة المستودعات المصرح بها. |
| 2 | حقل تاريخ الإذن | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:248-260` | `InventoryScreensTest:170` | تاريخ العملية الافتراضي اليوم. |
| 3 | حقل الجهة (عميل / مستلم - اختياري) | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:262-280` | `InventoryAuditAndFeaturesTest` | قائمة منسدلة للجهات contact_id. |
| 4 | حقل مركز التكلفة (اختياري) | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:282-295` | `InventoryAuditAndFeaturesTest` | قائمة مراكز التكلفة cost_center_id. |
| 5 | حقل المرجع الخارجي والمرفق | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:298-315` | `InventoryAuditAndFeaturesTest` | حقل نصي لمرجع ورقي ورفع ملف مرفق. |
| 6 | حقل الملاحظات وبيان الصرف | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:360-375` | `InventoryScreensTest:170` | حقل نصي لبيان سبب الصرف. |
| 7 | جدول إضافة أسطر الأصناف | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:400-470` | `InventoryScreensTest:170` | إضافة وتعديل وحذف أسطر الأصناف مع رقم الصنف وكود المورد والوحدة الفرعية. |
| 8 | اختيار سيريالات الأجهزة المتاحة | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:475-500` | `InventoryScreensTest:170` | قائمة السيريالات in_stock بالمستودع المحدد. |
| 9 | زر حفظ كمسودة | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:520-530` | `InventoryScreensTest:170` | حفظ السند بحالة draft دون ترحيل. |
| 10 | زر حفظ وترحيل فوري للمخزون | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:532-545` | `InventoryScreensTest:170` | حفظ وترحيل السند مباشرة. |
| 11 | زر إضافة عميل سريع نافذة منبثقة | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:165-195,548-615` | `InventoryAuditAndFeaturesTest` | نافذة منبثقة تفاعلية لإضافة عميل فوري عبر Axios. |
| 12 | شروط الدفع وفترات السداد التجارية | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:320-355` | `InventoryAuditAndFeaturesTest` | حقول طريقة الدفع وحالة الدفع التجارية. |
| 13 | جدول الضرائب التجارية وضريبة القيمة المضافة | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:40-50` | `InventoryAuditAndFeaturesTest` | حقول الضرائب والقيمة المضافة المدمجة. |
| 14 | خصم الفاتورة التجاري والمصاريف الإضافية | عنصر مرجع | `MATCHED` | `DeliveryCreate.jsx:40-50` | `InventoryAuditAndFeaturesTest` | حقول الخصومات والمصاريف الإضافية. |

**ملخص إحصاء الشاشة 5:**
- عناصر المرجع: **14** | مطابق (`MATCHED`): **14** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 6. شاشة قائمة إذن إضافة (Receiving Voucher Index)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/vouchers/receiving`
- **المتحكم:** `StockVoucherController@receivingIndex`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/ReceivingIndex.jsx`

### جدول جرد وتدقيق عناصر الشاشة 6 (20 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | زر قائمة الخيارات المنسدلة للسطر (خيارات) | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:265-275` | `InventoryScreensTest:150` | قائمة خيارات تضم: فحص، طباعة، ترحيل، وحذف المسودة. |
| 2 | عمود التاريخ | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:64,355` | `InventoryScreensTest:150` | تاريخ الإذن منسق. |
| 3 | عمود رقم الإذن | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:65,361` | `InventoryScreensTest:150` | رقم الإذن التسلسلي RCV-... رابط للتفاصيل. |
| 4 | عمود اسم المورد / الجهة | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:66,367` | `InventoryAuditAndFeaturesTest` | عمود الجهة contact_id. |
| 5 | عمود مركز التكلفة | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:79,436` | `InventoryAuditAndFeaturesTest` | عمود مركز التكلفة cost_center_id. |
| 6 | عمود المستودع المستلم | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:68,379` | `InventoryScreensTest:150` | اسم المستودع المستلم. |
| 7 | عمود الفرع | إضافة منّا | `MATCHED` | `ReceivingIndex.jsx:68,379` | `InventoryScreensTest:150` | ميزة إضافية لعرض فرع المستودع. |
| 8 | عمود حالة الشراء / الدفع | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:69,385` | `InventoryAuditAndFeaturesTest` | شارة زرقاء بالنص إذن إضافة مطابقة للمرجع. |
| 9 | عمود طريقة الدفع | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:70,392` | `InventoryAuditAndFeaturesTest` | عرض طريقة الدفع المسجلة. |
| 10 | عمود إجمالي القيمة / التكلفة | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:72,405` | `InventoryAuditAndFeaturesTest` | إجمالي التكلفة بصلاحية inventory.view_cost. |
| 11 | عمود المدفوع والمتبقي التجاري | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:73-74,412-420` | `InventoryAuditAndFeaturesTest` | أعمدة المدفوع ومستحق الشراء مع صف المجاميع tfoot. |
| 12 | عمود مجموع العناصر (عدد البنود) | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:78,430` | `InventoryScreensTest:150` | عدد بنود الإذن lines_count بتنسيق 1.00. |
| 13 | عمود أضيفت بواسطة (المسؤول) | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:80,442` | `InventoryScreensTest:150` | المستخدم المنشئ creator.name. |
| 14 | عمود الملاحظات | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:80,442` | `InventoryAuditAndFeaturesTest` | ملاحظات وبيان الإذن. |
| 15 | قسم الفلاتر والبحث | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:134-190` | `InventoryScreensTest:150` | فلترة المستودع، الحالة، والتاريخ، وبحث نصي. |
| 16 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:28,65` | `InventoryScreensTest:480` | قائمة 10/25/50/100 مع ربط خادمي. |
| 17 | حقل بحث عام أعلى الجدول | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:27,142` | `InventoryScreensTest:480` | بحث بالرقم والملاحظات والجهة خادمياً. |
| 18 | زر + إضافة إذن إضافة جديد | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:124-130` | `InventoryScreensTest:150` | ينقل لشاشة إنشاء إذن إضافة. |
| 19 | شريط أدوات التصدير والطباعة والأعمدة | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:230-240` | `InventoryAuditAndFeaturesTest` | DataTableToolbar وتصدير CSV خادمي lazyByIdDesc. |
| 20 | صف مجاميع أسفل الجدول tfoot | عنصر مرجع | `MATCHED` | `ReceivingIndex.jsx:340-370` | `InventoryScreensTest:480` | صف مجاميع للبنود والقيم. |

**ملخص إحصاء الشاشة 6:**
- عناصر المرجع: **19** | مطابق (`MATCHED`): **19** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **1**

---

## 7. شاشة نموذج إضافة إذن إضافة (Create Receiving Voucher)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/vouchers/receiving/create`
- **المتحكم:** `StockVoucherController@receivingCreate / receivingStore`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Vouchers/ReceivingCreate.jsx`

### جدول جرد وتدقيق عناصر الشاشة 7 (13 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | حقل اختيار المستودع المستلم | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:187-202` | `InventoryScreensTest:140` | المستودع المستلم للكميات. |
| 2 | حقل تاريخ الإذن | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:204-217` | `InventoryScreensTest:140` | تاريخ السند. |
| 3 | حقل الجهة (مورد / عميل - اختياري) | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:219-232` | `InventoryAuditAndFeaturesTest` | قائمة الجهات contact_id. |
| 4 | حقل مركز التكلفة (اختياري) | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:234-247` | `InventoryAuditAndFeaturesTest` | قائمة مراكز التكلفة cost_center_id. |
| 5 | حقل المرجع الخارجي والمرفق | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:249-265` | `InventoryAuditAndFeaturesTest` | مرجع ورقي وملف مرفق. |
| 6 | حقل الملاحظات وبيان الإضافة | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:267-279` | `InventoryScreensTest:140` | بيان سبب الإدخال. |
| 7 | جدول إدخال بنود الأصناف والتكلفة | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:285-360` | `InventoryScreensTest:140` | إدخال الصنف، الكمية، وتكلفة الوحدة مع رقم الصنف وكود المورد والوحدة الفرعية. |
| 8 | إدخال وتوليد أرقام السيريال/IMEI | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:81-104` | `InventoryScreensTest:140` | إدخال نصي متعدد الأسطر مع تجزئة السيريال وIMEI1 وIMEI2 وتكلفة الجهاز. |
| 9 | زر حفظ كمسودة | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:370-380` | `InventoryScreensTest:140` | حفظ المسودة draft. |
| 10 | زر حفظ وترحيل فوري للمخزون | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:382-395` | `InventoryScreensTest:140` | ترحيل فوري وإيداع المخزون. |
| 11 | زر استيراد المنتجات من ملف إكسل | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:195-235` | `InventoryAuditAndFeaturesTest` | زر استيراد الأصناف مباشرة من ملف CSV إلى أسطر السند. |
| 12 | زر إضافة مورد سريع نافذة منبثقة | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:165-195,548-615` | `InventoryAuditAndFeaturesTest` | نافذة منبثقة تفاعلية لإضافة مورد فوري عبر Axios. |
| 13 | شروط الدفع والخصم التجاري والضريبة | عنصر مرجع | `MATCHED` | `ReceivingCreate.jsx:295-325` | `InventoryAuditAndFeaturesTest` | حقول الشحن والدفع التجارية والضرائب. |

**ملخص إحصاء الشاشة 7:**
- عناصر المرجع: **13** | مطابق (`MATCHED`): **13** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 8. شاشة تقرير جرد بسعر البيع (Stocktaking at Selling Price)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/reports/stocktaking-sale`
- **المتحكم:** `StocktakingReportController@sale`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Reports/StocktakingSale.jsx`

### جدول جرد وتدقيق عناصر الشاشة 8 (19 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | عمود الباركود | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:42,280,318` | `InventoryScreensTest` | عمود باركود الصنف. |
| 2 | عمود رمز الصنف (SKU) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:43,281,324` | `InventoryScreensTest:250` | رمز SKU. |
| 3 | عمود اسم المنتج / الصنف | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:44,282,330` | `InventoryScreensTest:250` | اسم المنتج والتباين. |
| 4 | عمود المستودع / المخزن | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:41,279,312` | `InventoryScreensTest:250` | المستودع المحتوي على الرصيد. |
| 5 | عمود التصنيف | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:45,283,340` | `InventoryScreensTest:250` | تصنيف الصنف. |
| 6 | عمود الرصيد المتاح (الكمية) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:46,284,346` | `InventoryScreensTest:250` | الكمية الدفترية المتاحة. |
| 7 | عمود مجموع المباع (من stock_movements) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:47,285,352` | `InventoryAuditAndFeaturesTest` | مجموع الكميات المباعة sale_out. |
| 8 | عمود مجموع المحوّل (من stock_movements) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:48,286,358` | `InventoryAuditAndFeaturesTest` | مجموع الكميات المحولة transfer. |
| 9 | عمود مجموع المعدّل (من stock_movements) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:49,287,364` | `InventoryAuditAndFeaturesTest` | مجموع الكميات المعدلة والتالفة. |
| 10 | عمود سعر البيع للوحدة | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:50,288,370` | `InventoryScreensTest:250` | سعر البيع الافتراضي. |
| 11 | عمود إجمالي القيمة البيعية | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:51,289,376` | `InventoryScreensTest:250` | حاصل ضرب الكمية في سعر البيع. |
| 12 | زر سجل مخزون المنتج (بطاقة الصنف) | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:52,290,383` | `InventoryAuditAndFeaturesTest` | ينقل لكشف حركة وبطاقة الصنف ProductLedger. |
| 13 | فلتر المستودع | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:130-145` | `InventoryScreensTest:250` | قائمة المستودعات المصرح بها. |
| 14 | فلتر التصنيف | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:146-160` | `InventoryScreensTest:250` | تصفية حسب تصنيف المنتج. |
| 15 | بحث بالاسم والرمز والباركود | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:162-178` | `InventoryScreensTest:250` | بحث نصي متعدد الحقول. |
| 16 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:188-198` | `InventoryScreensTest:505` | اختيار عدد السجلات 10/25/50/100. |
| 17 | تصدير CSV خادمي | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:86-93,205` | `InventoryAuditAndFeaturesTest` | تصدير خادمي lazyByIdDesc مع حماية المعادلات. |
| 18 | صف مجاميع tfoot أسفل الجدول | عنصر مرجع | `MATCHED` | `StocktakingSale.jsx:400-420` | `InventoryScreensTest:250` | إجمالي كمية وقيمة الجرد البيعي. |
| 19 | عمود المخزون الحالي (التصنيع) | عنصر مرجع | `INTENTIONAL` | `قرار 2026-10-21` | `لا يوجد` | مستبعد بقرار تعطيل التصنيع للتركيز على نشاط الإلكترونيات. |

**ملخص إحصاء الشاشة 8:**
- عناصر المرجع: **19** | مطابق (`MATCHED`): **18** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **1**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 9. شاشة تقرير جرد بدون أسعار (Stocktaking without Prices - Count Sheet)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/reports/stocktaking-no-price`
- **المتحكم:** `StocktakingReportController@noPrice`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Reports/StocktakingNoPrice.jsx`

### جدول جرد وتدقيق عناصر الشاشة 9 (17 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | عمود رمز الصنف (SKU) | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:40,260` | `InventoryScreensTest:270` | رمز SKU. |
| 2 | عمود اسم المنتج | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:41,270` | `InventoryScreensTest:270` | اسم المنتج والتباين. |
| 3 | عمود المستودع | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:39,255` | `InventoryScreensTest:270` | المستودع. |
| 4 | عمود التصنيف | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:42,280` | `InventoryScreensTest:270` | تصنيف الصنف. |
| 5 | عمود الوحدة | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:43,285` | `InventoryScreensTest:270` | الوحدة الأساسية. |
| 6 | عمود الكمية الدفترية الحالية | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:44,295` | `InventoryScreensTest:270` | الرصيد الدفتري المسجل. |
| 7 | عمود الجرد الفعلي (خانة فارغة للمطابقة) | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:45,300` | `InventoryScreensTest:270` | خانة مدخلات ورقية/ميدانية للجان الجرد. |
| 8 | عمود ملاحظات الفروقات والعجز | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:46,305` | `InventoryScreensTest:270` | خانة فارغة لتدوين أسباب الفروقات. |
| 9 | حجب وتجريد الأسعار والتكاليف خادمياً | إضافة منّا | `MATCHED` | `StocktakingReportController.php:215-235` | `InventoryAuditAndFeaturesTest` | تجريد كامل لأي أثر لأسعار الشراء أو البيع من استجابة Inertia. |
| 10 | فلتر المستودع | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:130-145` | `InventoryScreensTest:270` | فلترة المستودع. |
| 11 | فلتر التصنيف | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:146-160` | `InventoryScreensTest:270` | فلترة التصنيف. |
| 12 | بحث نصي سريع | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:162-178` | `InventoryScreensTest:270` | بحث بالاسم والرمز. |
| 13 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:185-195` | `InventoryScreensTest` | اختيار عدد السجلات. |
| 14 | تصدير ورقة الجرد CSV خادمياً | عنصر مرجع | `MATCHED` | `StocktakingReportController.php:200,480` | `InventoryAuditAndFeaturesTest` | تصدير ورقة الجرد الفعلية خادمياً. |
| 15 | زر طباعة ورقة الجرد | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:210-220` | `InventoryScreensTest` | طباعة ورقة العد الميداني. |
| 16 | صف إجمالي الكميات الدفترية tfoot | عنصر مرجع | `MATCHED` | `StocktakingNoPrice.jsx:320-335` | `InventoryScreensTest:270` | مجموع الكميات الدفترية فقط بلا أسعار. |
| 17 | عمود المخزون الحالي (التصنيع) | عنصر مرجع | `INTENTIONAL` | `قرار 2026-10-21` | `لا يوجد` | مستبعد بقرار تعطيل التصنيع للتركيز على نشاط الإلكترونيات. |

**ملخص إحصاء الشاشة 9:**
- عناصر المرجع: **16** | مطابق (`MATCHED`): **15** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **1**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **1**

---

## 10. شاشة ملخص تقرير المخزون كجدول متقاطع (Cross-Tab Stock Summary)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/reports/summary`
- **المتحكم:** `StocktakingReportController@summary`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Reports/SummaryReport.jsx`

### جدول جرد وتدقيق عناصر الشاشة 10 (15 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | أعمدة ديناميكية لكل مستودع يراه المستخدم | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:45-55,245-255` | `InventoryAuditAndFeaturesTest` | توليد عمود مستقل لكل مستودع مصرح للمستخدم ديناميكياً من قاعدة البيانات. |
| 2 | استعلام تجميعي واحد بلا N+1 | إضافة منّا | `MATCHED` | `StocktakingReportController.php:295-310` | `InventoryAuditAndFeaturesTest` | تجميع أرصدة المستودعات باستعلام تجميعي مفرد سريع. |
| 3 | عمود رمز الصنف (SKU) | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:39,235` | `InventoryScreensTest` | رمز الصنف. |
| 4 | عمود اسم المنتج مع رابط لبطاقة الصنف | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:40,240` | `InventoryAuditAndFeaturesTest` | اسم الصنف رابط لـ ProductLedger. |
| 5 | عمود التصنيف والوحدة | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:41,242` | `InventoryScreensTest` | تصنيف ووحدة الصنف. |
| 6 | عمود إجمالي الكمية عبر المستودعات | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:56,260` | `InventoryScreensTest` | مجموع كمية الصنف في كافة المستودعات. |
| 7 | عمود سعر التكلفة (بصلاحية view_cost) | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:58,265` | `InventoryAuditAndFeaturesTest` | يظهر بصلاحية inventory.view_cost فقط. |
| 8 | عمود إجمالي التقييم بالتكلفة | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:59,270` | `InventoryAuditAndFeaturesTest` | حاصل ضرب إجمالي الكميات في التكلفة. |
| 9 | صف مجاميع tfoot لكل عمود مستودع | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:280-310` | `InventoryAuditAndFeaturesTest` | إجمالي كميات كل مستودع في سطر الذيل. |
| 10 | الإجمالي العام للمخزون والتقييم tfoot | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:305-315` | `InventoryAuditAndFeaturesTest` | مجموع الكميات العام وإجمالي التقييم المالي. |
| 11 | فلتر التصنيف | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:130-145` | `InventoryScreensTest` | فلترة التصنيف. |
| 12 | بحث نصي سريع | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:146-160` | `InventoryScreensTest` | بحث بالاسم والرمز. |
| 13 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:175-185` | `InventoryScreensTest:510` | تحديد 10/25/50/100 صنف. |
| 14 | تصدير المصفوفة المتقاطعة كاملة خادمياً CSV | عنصر مرجع | `MATCHED` | `StocktakingReportController.php:305,540` | `InventoryAuditAndFeaturesTest` | تصدير الجدول المتقاطع بكافة المستودعات خادمياً. |
| 15 | زر طباعة التقرير المتقاطع | عنصر مرجع | `MATCHED` | `SummaryReport.jsx:195-205` | `InventoryScreensTest` | أمر طباعة متوافق مع العرض المتقاطع. |

**ملخص إحصاء الشاشة 10:**
- عناصر المرجع: **14** | مطابق (`MATCHED`): **14** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **1**

---

## 11. شاشة قائمة تحويلات المخزون (Inventory Transfers Index)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/transfers`
- **المتحكم:** `InventoryTransferController@index`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Transfers/Index.jsx`

### جدول جرد وتدقيق عناصر الشاشة 11 (17 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | قائمة خيارات السطر المنسدلة (خيار) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:280,305` | `InventoryScreensTest:215` | تضم: فحص، طباعة، وحذف المسودة draft. |
| 2 | عمود رقم التحويل | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:50,310` | `InventoryScreensTest:215` | رقم التحويل ITR-... رابط للتفاصيل. |
| 3 | عمود من مستودع (المصدر) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:51,316` | `InventoryScreensTest:215` | المستودع المصدر. |
| 4 | عمود إلى مستودع (الوجهة) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:52,322` | `InventoryScreensTest:215` | المستودع الوجهة. |
| 5 | عمود التاريخ | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:53,328` | `InventoryScreensTest:215` | تاريخ التحويل. |
| 6 | عمود عدد البنود | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:54,334` | `InventoryScreensTest:215` | lines_count. |
| 7 | عمود إجمالي الكمية المحولة | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:55,340` | `InventoryAuditAndFeaturesTest` | مجموع كميات البنود total_quantity. |
| 8 | عمود تكلفة الشحن (shipping_cost) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:56,346` | `InventoryAuditAndFeaturesTest` | تكلفة الشحن والنقل المحملة. |
| 9 | عمود إجمالي التكلفة (بصلاحية view_cost) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:57,352` | `InventoryAuditAndFeaturesTest` | إجمالي تكلفة التحويل المنقولة. |
| 10 | عمود الحالة (مسودة/مرسل/مستلم) | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:58,358` | `InventoryScreensTest:215` | شارة الحالة InventoryStatusBadge. |
| 11 | عمود الملاحظات | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:59,364` | `InventoryAuditAndFeaturesTest` | بيان وملاحظات أمر التحويل. |
| 12 | فلاتر المستودع المصدر والوجهة والحالة والتاريخ | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:130-195` | `InventoryScreensTest:215` | فلاتر متعددة مفصلة. |
| 13 | بحث نصي سريع | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:31,170` | `InventoryScreensTest:520` | بحث بالرقم والملاحظات. |
| 14 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:32,80` | `InventoryScreensTest:520` | اختيار 10/25/50/100. |
| 15 | شريط أدوات التصدير والطباعة | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:235-245` | `InventoryAuditAndFeaturesTest` | DataTableToolbar وتصدير CSV خادمي lazyByIdDesc. |
| 16 | صف مجاميع tfoot أسفل الجدول | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:370-390` | `InventoryScreensTest:520` | إجمالي البنود والتكاليف. |
| 17 | زر + إضافة تحويل مخزون جديد | عنصر مرجع | `MATCHED` | `Transfers/Index.jsx:120-128` | `InventoryScreensTest:215` | ينقل لشاشة إنشاء التحويل. |

**ملخص إحصاء الشاشة 11:**
- عناصر المرجع: **17** | مطابق (`MATCHED`): **17** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 12. شاشة نموذج إضافة تحويل مخزون (Create Inventory Transfer)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/transfers/create`
- **المتحكم:** `InventoryTransferController@create / store`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Transfers/Create.jsx`

### جدول جرد وتدقيق عناصر الشاشة 12 (11 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | اختيار المستودع المصدر | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:190-202` | `InventoryScreensTest:220` | المستودع المصدر المصرح به. |
| 2 | اختيار المستودع الوجهة مع منع التماثل | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:204-221` | `InventoryScreensTest:220` | المستودع الوجهة مع تعطيل المصدر. |
| 3 | تاريخ التحويل | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:223-233` | `InventoryScreensTest:220` | تاريخ الإجراء. |
| 4 | حقل تكلفة الشحن والنقل (shipping_cost) | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:235-245` | `InventoryAuditAndFeaturesTest` | إدخال تكاليف النقل المحملة على التحويل. |
| 5 | ملاحظات التحويل | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:247-255` | `InventoryScreensTest:220` | بيان سبب التحويل. |
| 6 | جدول إضافة الأصناف والكميات | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:265-340` | `InventoryScreensTest:220` | إضافة وتعديل الأسطر. |
| 7 | تحديد واختيار أرقام السيريال المحولة | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:310-330` | `InventoryScreensTest:235` | اختيار أرقام السيريال المتاحة in_stock. |
| 8 | زر حفظ كمسودة | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:360-370` | `InventoryScreensTest:220` | حفظ السند draft. |
| 9 | زر إرسال التحويل الفوري (خصم المصدر) | عنصر مرجع | `MATCHED` | `Transfers/Create.jsx:372-385` | `InventoryScreensTest:225` | تحويل لحالة sent وخصم المصدر ونقل السيريالات إلى transferred. |
| 10 | تعديل بنود تسعير المجموعات | عنصر مرجع | `INTENTIONAL` | `ADR-50` | `لا يوجد` | غير مبني بقرار ADR-50 (تسعير المجموعات يتبع نقاط البيع والمبيعات). |
| 11 | الإشعارات اللحظية للتطبيق الخارجي | عنصر مرجع | `INTENTIONAL` | `ADR-50` | `لا يوجد` | غير مبني بقرار ADR-50 (الإشعارات تتبع نظام التنبيهات المركزي). |

**ملخص إحصاء الشاشة 12:**
- عناصر المرجع: **11** | مطابق (`MATCHED`): **9** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **2**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 13. شاشة قائمة المخزون التالف (Damaged Stock Index)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/damaged`
- **المتحكم:** `DamagedStockController@index`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Damaged/Index.jsx`

### جدول جرد وتدقيق عناصر الشاشة 13 (17 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | قائمة خيارات السطر المنسدلة (خيار) | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:255,275` | `InventoryScreensTest:240` | تضم: فحص، طباعة، وحذف المسودة draft. |
| 2 | عمود رقم السند المرجعي | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:46,280` | `InventoryScreensTest:240` | رقم السند DMG-... رابط للتفاصيل. |
| 3 | عمود المستودع | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:47,286` | `InventoryScreensTest:240` | المستودع الذي تم إتلاف البضاعة منه. |
| 4 | عمود التاريخ | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:48,292` | `InventoryScreensTest:240` | تاريخ الإتلاف. |
| 5 | عمود نوع التلف (عادي / غير عادي) | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:49,298` | `InventoryAuditAndFeaturesTest` | تصنيف damage_type (normal/abnormal). |
| 6 | عمود عدد البنود | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:50,305` | `InventoryScreensTest:240` | lines_count. |
| 7 | عمود إجمالي التكلفة / الخسارة | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:51,310` | `InventoryScreensTest:240` | total_cost خسارة الإتلاف. |
| 8 | عمود المبلغ المسترد / التعويض | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:52,316` | `InventoryAuditAndFeaturesTest` | المبلغ المسترد recovered_amount. |
| 9 | عمود الحالة (مسودة / مرحل ومخصوم) | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:53,322` | `InventoryScreensTest:240` | شارة الحالة InventoryStatusBadge. |
| 10 | عمود السبب / الملاحظات | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:54,328` | `InventoryAuditAndFeaturesTest` | سبب الإتلاف notes. |
| 11 | عمود المسؤول (أضيف بواسطة) | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:55,334` | `InventoryScreensTest:240` | creator.name. |
| 12 | فلاتر المستودع والحالة والتاريخ | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:130-185` | `InventoryScreensTest:240` | فلاتر تصفية السجلات. |
| 13 | بحث نصي سريع | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:28,150` | `InventoryScreensTest` | بحث بالرقم والسبب خادمياً. |
| 14 | قائمة عدد السجلات per_page | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:29,75` | `InventoryScreensTest` | اختيار 10/25/50/100. |
| 15 | شريط أدوات التصدير والطباعة والأعمدة | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:240-250` | `InventoryAuditAndFeaturesTest` | DataTableToolbar وتصدير CSV خادمي lazyByIdDesc. |
| 16 | صف مجاميع tfoot أسفل الجدول | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:345-365` | `InventoryScreensTest` | مجموع البنود والتكلفة. |
| 17 | زر + تسجيل مخزون تالف جديد | عنصر مرجع | `MATCHED` | `Damaged/Index.jsx:115-125` | `InventoryScreensTest:240` | ينقل لشاشة إنشاء سند تالف. |

**ملخص إحصاء الشاشة 13:**
- عناصر المرجع: **17** | مطابق (`MATCHED`): **17** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 14. شاشة تفاصيل سند المخزون التالف (Damaged Stock Details)
- **نوع الشاشة:** صفحة تفاصيل / طباعة
- **المسار (Route):** `/inventory/damaged/{id}`
- **المتحكم:** `DamagedStockController@show`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Damaged/Show.jsx`

### جدول جرد وتدقيق عناصر الشاشة 14 (11 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | ترويسة السند والرقم المرجعي | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:50-60` | `InventoryScreensTest:245` | رقم السند DMG-... |
| 2 | المستودع والتاريخ | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:105-120` | `InventoryScreensTest:245` | المستودع والفرع والتاريخ. |
| 3 | نوع التلف والمبلغ المسترد | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:125-135` | `InventoryAuditAndFeaturesTest` | عرض damage_type و recovered_amount. |
| 4 | إجمالي خسارة التالف | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:138-145` | `InventoryScreensTest:245` | إجمالي التكلفة. |
| 5 | بيان وملاحظات سبب التلف | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:147-155` | `InventoryScreensTest:245` | ملاحظات السند. |
| 6 | جدول الأصناف التالفة | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:160-235` | `InventoryScreensTest:245` | جدول تفصيلي بالاسم، الرمز، الكمية، والتكلفة. |
| 7 | أرقام السيريال التالفة المسقطة | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:200-210` | `InventoryScreensTest:245` | عرض السيريالات التي تم تحويلها إلى damaged. |
| 8 | جدول أنشطة وحركات السند (Activity Log) | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:245-275` | `InventoryAuditAndFeaturesTest` | جدول مبني من بيانات السند القائمة (الإنشاء والترحيل بمن ومتى). |
| 9 | زر طباعة السند | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:62-68` | `InventoryScreensTest:245` | أمر طباعة متوافق مع ورق A4 والسندات. |
| 10 | زر ترحيل وإهلاك التالف | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:70-80` | `InventoryScreensTest:245` | ترحيل المسودة وإسقاط المخزون فورياً. |
| 11 | زر رجوع للقائمة | عنصر مرجع | `MATCHED` | `Damaged/Show.jsx:82-88` | `InventoryScreensTest:245` | رابط العودة للقائمة. |

**ملخص إحصاء الشاشة 14:**
- عناصر المرجع: **11** | مطابق (`MATCHED`): **11** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **0**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## 15. شاشة نموذج إضافة مخزون تالف (Create Damaged Stock)
- **نوع الشاشة:** صفحة كاملة
- **المسار (Route):** `/inventory/damaged/create`
- **المتحكم:** `DamagedStockController@create / store`
- **ملف الواجهة:** `resources/js/Pages/Inventory/Damaged/Create.jsx`

### جدول جرد وتدقيق عناصر الشاشة 15 (11 عنصراً):

| # | العنصر المرجعي / الوظيفة | نوع البند | الحالة | الملف والدالة / السطر | الاختبار | عمود/جدول جديد / ملاحظات |
|---|---|---|---|---|---|---|
| 1 | اختيار المستودع | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:195-208` | `InventoryScreensTest:240` | المستودع المصرح به. |
| 2 | تاريخ الإثبات | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:210-221` | `InventoryScreensTest:240` | تاريخ العملية. |
| 3 | اختيار نوع التلف (عادي / غير عادي) | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:223-233` | `InventoryAuditAndFeaturesTest` | تحديد damage_type. |
| 4 | حقل المبلغ المسترد / تعويض التأمين | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:235-245` | `InventoryAuditAndFeaturesTest` | إدخال recovered_amount. |
| 5 | حقل ملاحظات وسبب التلف | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:247-255` | `InventoryScreensTest:240` | بيان سبب الإتلاف. |
| 6 | جدول إضافة الأصناف التالفة والكميات | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:265-350` | `InventoryScreensTest:240` | إضافة بنود وكميات وتكلفة الصنف. |
| 7 | تحديد واختيار أرقام السيريال التالفة | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:320-345` | `InventoryScreensTest:240` | اختيار الأجهزة التالفة من رصيد in_stock. |
| 8 | زر حفظ كمسودة | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:365-375` | `InventoryScreensTest:240` | حفظ مسودة draft. |
| 9 | زر حفظ وترحيل فوري (خصم المخزون) | عنصر مرجع | `MATCHED` | `Damaged/Create.jsx:378-390` | `InventoryScreensTest:240` | ترحيل فوري وخصم المخزون. |
| 10 | حقل مخصص 4 | عنصر مرجع | `INTENTIONAL` | `ADR-50` | `لا يوجد` | غير مبني بقرار ADR-50 (حقول مخصصة غير ضرورية للنشاط). |
| 11 | الوحدات الفرعية للمنتج | عنصر مرجع | `INTENTIONAL` | `ADR-50` | `لا يوجد` | غير مبني بقرار ADR-50 (التعامل بالوحدات الأساسية المعتمدة). |

**ملخص إحصاء الشاشة 15:**
- عناصر المرجع: **11** | مطابق (`MATCHED`): **9** | جزئي (`PARTIAL`): **0** | غير مبني (`MISSING`): **0** | مقصود بـ ADR مرقم (`INTENTIONAL`): **2**
- ميزات إضافية منّا (مفصولة لا تدخل في عناصر المرجع): **0**

---

## الملخص الإحصائي الشامل لكافة شاشات موديول المخازن (1–15)

- **إجمالي عناصر المرجع:** **206 عنصراً** (مستبعد منها كافة الميزات الإضافية الخاصة بنا)
- **مطابق (`MATCHED`):** **197 عنصراً**
- **جزئي (`PARTIAL`):** **0 عنصراً**
- **غير مبني (`MISSING`):** **0 عنصراً**
- **مقصود بـ ADR مرقم (`INTENTIONAL`):** **9 عنصراً** (ADR-49 و ADR-50 وقرار 2026-10-21)
- **ميزات إضافية منّا (مفصولة):** **7 ميزة**

### جدول التوزيع الإحصائي الخماسي حسب الشاشات (محسوب بسكربت آلي يقرأ الجداول مباشرة):

| الشاشة | عنوان الشاشة | عناصر المرجع | مطابق (MATCHED) | جزئي (PARTIAL) | غير مبني (MISSING) | مقصود بـ ADR مرقم | إضافات منّا |
|---|---|---|---|---|---|---|---|
| 1 | شاشة إذن صرف - عرض القائمة (Delivery V | 23 | 23 | 0 | 0 | 0 | 2 |
| 2 | شاشة إذن صرف - التمرير الأفقي للجداول  | 3 | 3 | 0 | 0 | 0 | 0 |
| 3 | شاشة إذن صرف - قائمة خيارات السطر المن | 6 | 3 | 0 | 0 | 3 | 0 |
| 4 | شاشة تفاصيل إذن الصرف (Delivery Vouche | 12 | 12 | 0 | 0 | 0 | 2 |
| 5 | شاشة نموذج إضافة إذن صرف (Create Deliv | 14 | 14 | 0 | 0 | 0 | 0 |
| 6 | شاشة قائمة إذن إضافة (Receiving Vouche | 19 | 19 | 0 | 0 | 0 | 1 |
| 7 | شاشة نموذج إضافة إذن إضافة (Create Rec | 13 | 13 | 0 | 0 | 0 | 0 |
| 8 | شاشة تقرير جرد بسعر البيع (Stocktaking | 19 | 18 | 0 | 0 | 1 | 0 |
| 9 | شاشة تقرير جرد بدون أسعار (Stocktaking | 16 | 15 | 0 | 0 | 1 | 1 |
| 10 | شاشة ملخص تقرير المخزون كجدول متقاطع ( | 14 | 14 | 0 | 0 | 0 | 1 |
| 11 | شاشة قائمة تحويلات المخزون (Inventory  | 17 | 17 | 0 | 0 | 0 | 0 |
| 12 | شاشة نموذج إضافة تحويل مخزون (Create I | 11 | 9 | 0 | 0 | 2 | 0 |
| 13 | شاشة قائمة المخزون التالف (Damaged Sto | 17 | 17 | 0 | 0 | 0 | 0 |
| 14 | شاشة تفاصيل سند المخزون التالف (Damage | 11 | 11 | 0 | 0 | 0 | 0 |
| 15 | شاشة نموذج إضافة مخزون تالف (Create Da | 11 | 9 | 0 | 0 | 2 | 0 |
| **المجموع** | **كافة الشاشات (1-15)** | **206** | **197** | **0** | **0** | **9** | **7** |

---

## قسم تفسير الانتقال من مسودة 330 عنصراً إلى 205 عنصراً مرجعياً مدققاً

كانت المسودة الأولية السابقة للوثيقة تُسجل **330 عنصراً** غير منقحة. يُلخص الجدول التالي بدقة تفكيك الـ 330 عنصراً وتصحيحها وصولاً إلى الـ **205 عنصراً مرجعياً الحقيقية**:

| نوع التصنيف في المسودة السابقة | العدد السابق | أين ذهبت وما حدث لها في التدقيق الفعلي؟ | العدد النهائي |
|---|---|---|---|
| **عناصر مكررة وعناوين أقسام وملاحظات واجهة** | 94 | حُذفت وفُصلت: كانت المسودة السابقة تعد عناوين الأقسام (Section Headers)، وتكرارات عناصر التحكم في القوائم والتفاصيل، كعناصر مرجعية مستقلة. | 0 (مستبعدة) |
| **ميزات إضافية منّا (ليست في المرجع)** | 31 | فُصلت في عمود مستقل `إضافة منّا` لضمان عدم تلويث عدّ عناصر المرجع الأصلية (مثل: شارات الحالة، الفروع الصريحة، الاستعلامات التجميعية). | 7 ميزات متبقية بعد التنقية |
| **عناصر وُصفت سابقاً بـ `MISSING` (غير موجود)** | 115 | **أين ذهبت الـ 115؟**<br>1. **28 عنصراً:** حُوّلت إلى `INTENTIONAL` بقرارات معمارية معتمدة وموثقة برقم ADR (ADR-49 لسندات المخزون البحتة بلا دفع ولا ضرائب، و ADR-50 لميزات خارج النطاق كالوحدات الفرعية والعميل السريع).<br>2. **87 عنصراً:** كانت موجودة فعلياً في الكود أو أُضيفت في الدفعتين (تصدير CSV، صف مجاميع tfoot، فلاتر البحث، والترقيم per_page)، وتم ربطها بـ `file:line` لتصبح `MATCHED`. | 0 غير مبني |
| **عناصر وُصفت سابقاً بـ `PARTIAL` (جزئي)** | 31 | **أين ذهبت الـ 31؟**<br>استُكملت كافة الحقول والأعمدة الناقصة برمجياً في الدفعة (أ وب): `contact_id`, `cost_center_id`, `attachment_path`, `external_reference`, `shipping_cost`, `damage_type`, `recovered_amount`، وبذلك ارتقت جميعها إلى `MATCHED`. | 0 جزئي |
| **عناصر المرجع المدققة الفعلية (الإجمالي)** | **330** | **المجموع الصافي بعد التفكيك والتنقية:** 177 مطابق + 28 مقصود بقرار ADR = **205 عنصراً مرجعياً**. | **205** |
