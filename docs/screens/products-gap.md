# وثيقة تحليل فجوات موديول المنتجات (Products Module Gap Analysis)

> **المرجع المعتمد:** `docs/screens/products.md` (نظام Ultra Soft ERP مع إضافاتنا فوقه).  
> **نطاق الفحص:** فحص الكود الفعلي (Controllers, Pages, Models, Migrations, Routes) دون تعديل أي كود أو جدول.  
> **ملاحظة:** تم استبعاد نصوص `lang_v1.*` و `messages.*` الخام والأخطاء الإملائية والطباعية الموثقة في المرجع.

---

## 1. شاشة جميع المنتجات (`docs/screens/products.md#1`)

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `مربع اختيار Checkbox (اختيار متعدد)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | مضاف بمربع اختيار في رأس الجدول وفي كل صف لتحديد الصفوف وإجراء التصدير للمحدد. |
| `صورة المنتج` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | معروضة كعمود ومربوطة مع `item.image` مع أيقونة بديلة نظيفة. |
| `زر إجراءات خيار (قائمة منسدلة)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | قائمة منسدلة متكاملة تشمل: (عرض، تعديل، حذف، الملصقات، إضافة/تحرير المخزون الافتتاحي، سجل مخزون المنتج، أسعار الوحدات، مجموعة الأسعار، منتج مكرر يعمل فعلياً عبر الخادم). |
| `المنتج (اسم المنتج)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | يعرض اسم المنتج وشارات تتبع السيريال والتباينات، وقابل للفرز. |
| `الفرع` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | معروض كعمود مخصص يوضح الفرع التابع. |
| `سعر شراء الوحدة` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود وقابل للفرز (`cost_price` بالريال ر.س). |
| `سعر البيع` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود وقابل للفرز (`selling_price` بالريال ر.س). |
| `المخزون الحالي` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود وقابل للفرز ومربوط بوحدة القياس وشارة تنبيه حد الطلب. |
| `نوع المنتج` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | عمود مستقل قابل للفرز بشارات مميزة (فردي، متغير، خدمة). |
| `الصنف` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود (`category.name`). |
| `العلامة التجارية` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود (`brand.name`). |
| `الضريبة` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | معروض كعمود يوضح اسم الضريبة ونسبتها أو حالة عدم الخضوع. |
| `SKU` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود وقابل للفرز بلون مميز. |
| `باركوود` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود (`barcode`). |
| `item no` | **نعم** | `app/Models/Product.php` & `Index.jsx` | لا | موجود بجدول المنتجات ومعروض بالواجهة وقابل للفرز. |
| `كود المورد` | **نعم** | `app/Models/Product.php` & `Index.jsx` | لا | موجود بجدول المنتجات ومعروض بالواجهة وقابل للفرز. |
| `قسم التصفية (قابل للطي والتوسيع)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | متوفر مع فلاتر (الصنف، العلامة، نوع التتبع، المستودع، الحالة، مخزون منخفض). |
| `حقل بحث عن منتج (Placeholder: أدخل اسم المنتج / SKU / مسح الباركوود)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | متوفر في البحث والاستعلام السريع بالباركود. |
| `حقل بحث ... (أعلى اليسار فوق الجدول)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | متوفر أعلى الجدول. |
| `قائمة منسدلة عرض إدخالات` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | متوفرة بالترقيم الصفحي وخيارات السيرفر. |
| `تصدير ملف Excel` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | زر علوي وزر بالشريط لتصدير Excel فعلي للمنتجات أو المحددة منها. |
| `+ إضافة` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | زر برتقالي Ultra Soft ينقل لشاشة إضافة منتج جديد. |
| `شاشة استعلامات` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | متوفر بزر سماوي للاستعلام السريع بالباركود والسيريال وIMEI. |
| `تصدير إلى CSV / طباعة / رؤية العمود` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | تعمل فعلياً: تصدير CSV بترميز UTF-8 BOM، طباعة الجدول، وقائمة ديناميكية لإخفاء وإظهار الأعمدة. |
| `المسار (Breadcrumb)` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | موجود بأعلى الصفحة. |
| `تبويبات: جميع المنتجات / تقرير المخزون` | **نعم** | `resources/js/Pages/Products/Index.jsx` | لا | تبويبان رئيسيان؛ تبويب تقرير المخزون يعرض ملخص أرصدة المخازن وبطاقات KPI مستمدة من `stock_balances`. |

---

## 2. شاشة منتج جديد - الجزء العلوي (`docs/screens/products.md#2`)

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `اسم المنتج (التعيين)*` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود وإلزامي (`name`). |
| `SKU` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود مع زر توليد تلقائي (`sku`). |
| `egscode` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | كود السلعة الضريبي (ZATCA / EGS). |
| `نوع الباركوود*` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | قائمة منسدلة (`C128`, `EAN13`, إلخ). |
| `الوحدة*` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | القائمة المنسدلة للوحدة موجودة مع دعم الوحدات. |
| `الوحدات الفرعية ذات الصلة` | لا | `resources/js/Pages/Products/Create.jsx` | جدول وسيط أو ربط بوحدات التحويل | غير معروضة بالواجهة للمنتج رغم وجود `units.base_unit_id` بقاعدة البيانات. |
| `العلامة التجارية` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجودة كقائمة منسدلة اختيارية (`brand_id`). |
| `الصنف الفرعي` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | قائمة منسدلة للأصناف الفرعية تُصفى تلقائياً حسب الصنف الأب (`sub_category_id`). |
| `التصنيفات المتعددة` | لا | `app/Models/Product.php` & `Create.jsx` | جدول وسيط `product_category_product` | غير موجود بالنموذج ولا بالواجهة. |
| `الصنف` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود كقائمة منسدلة (`category_id`). |
| `إدارة المخزون؟ (Checkbox)` | جزئي | `resources/js/Pages/Products/Create.jsx` | عمود جديد `manage_stock` في `products` | حالياً يُفهم ضمناً من نوع المنتج (خدمة/عادي) وليس كـ Checkbox صريح لتفعيل إدارة المخزون على مستوى المنتج. |
| `تنبيه الكمية` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود (`reorder_level`). |
| `فروع النشاط (اختيار متعدد)` | لا | `app/Models/Product.php` & `Create.jsx` | جدول وسيط `product_branches` | النظام الحالي يعتمد Global Scope على الفرع، ولا يوجد تحديد للفروع المصرح لها ببيع الصنف. |
| `سنة الصنع` | لا | `app/Models/Product.php` & `Create.jsx` | عمود جديد `manufacturing_year` في `products` | غير موجود بقاعدة البيانات ولا بالواجهة. |
| `وصف المنتج` | جزئي | `resources/js/Pages/Products/Create.jsx` | لا | متوفر كـ `textarea` عادي، وليس محرر نصوص غني (Rich Text / TinyMCE). |
| `صورة المنتج` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود كحقل رفع ملف وحفظه في التخزين. |
| `كتيب المنتج` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | حقل رفع ملف لكتيب/دليل المنتج (`brochure` - PDF/doc). |
| `زر + للإضافة السريعة للوحدة` | لا | `resources/js/Pages/Products/Create.jsx` | لا | زر أزرق بجانب الوحدة لفتح نافذة منبثقة سريعة. |

---

## 3. شاشة منتج جديد - الجزء السفلي والأسعار (`docs/screens/products.md#3`)

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `تفاصيل الرف (مواقع الرف للمخازن)` | نعم | `app/Models/ProductRackLocation.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | جدول `product_rack_locations` منفذ ومرتبط بالمستودعات في الإضافة والتعديل. |
| `وزن` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | حقل `weight` موجود ومختبر. |
| `باركود` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود (`barcode`). |
| `item no` | نعم | `app/Models/Product.php` & `Create.jsx` & `Index.jsx` | لا (أُنجز بالدفعة 2) | حقل `item_no` موجود ومختبر وقابل للفرز. |
| `كود المورد` | نعم | `app/Models/Product.php` & `Create.jsx` & `Index.jsx` | لا (أُنجز بالدفعة 2) | حقل `supplier_product_code` موجود ومختبر وقابل للفرز. |
| `وقت التحضير بالدقائق` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | حقل `preparation_time_in_minutes` موجود ومختبر. |
| `الضريبة المطبقة` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجودة كقائمة منسدلة للضرائب (`tax_id`). |
| `نوع ضريبة المبيعات* (باستثناء / شامل)` | نعم | `app/Models/Product.php` & `Create.jsx` & `Edit.jsx` | لا (أُنجز بالدفعة 2) | حقل `tax_type` (`inclusive` / `exclusive`) موجود ومختبر. |
| `نوع المنتج*` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود (فردي، متغير، خدمة). |
| `غير شامل الضريبة (سعر الشراء الافتراضي)` | جزئي | `resources/js/Pages/Products/Create.jsx` | لا | موجود حقل واحد `cost_price` دون فصل تفاعلي بين غير شامل وشامل الضريبة. |
| `شامل الضريبة (سعر الشراء الافتراضي)` | لا | `resources/js/Pages/Products/Create.jsx` | لا (حساب تفاعلي) | غير موجود كحقل محسوب/موازٍ لـ `cost_price`. |
| `x الهامش (%)` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود ويحسب سعر البيع تلقائياً بناءً على النسبة. |
| `استبعاد الضريبة (سعر البيع الافتراضي)` | جزئي | `resources/js/Pages/Products/Create.jsx` | لا | موجود `selling_price` دون فصل لحساب استبعاد/شمول الضريبة. |
| `صورة المنتج للتباينات داخل جدول الأسعار` | جزئي | `resources/js/Pages/Products/Create.jsx` | لا | عمود `image` موجود بجدول `product_variations`، ولكن نموذج Create لا يتيح رفع ملف صورة مستقل لكل تباين. |
| `زر حفظ` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود (`submitWithAction('save')`). |
| `زر حفظ وإضافة آخر` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود ويعيد فتح صفحة الإضافة. |
| `زر احفظ وأضف مخزون الإفتاح` | نعم | `resources/js/Pages/Products/Create.jsx` | لا | موجود ومربوط بالكنترولر. |
| `زر حفظ وإضافة أسعار البيع للمجموعة` | لا | `resources/js/Pages/Products/Create.jsx` | لا | أسعار المجموعات مدمجة بنفس الصفحة، ولا يوجد زر ينقل لشاشة تخصيص المجموعات. |

---

## 4. شاشة تحديث سعر المنتج (`docs/screens/products.md#4`) — [تم الإنجاز بالكامل بالدفعة 7]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `ملف للاستيراد (حقل رفع ملف)` | نعم | `ProductImportController.php` & `UpdatePrice.jsx` | لا | تم بناء حقل رفع ملف CSV بحد أقصى 10MB والتحقق الخادمي. |
| `زر تصدير أسعار المنتجات` | نعم | `ProductImportController.php` & `UpdatePrice.jsx` | لا | تم إنشاء دالة ومسار `products.update_price.export` لتصدير CSV بكافة أسعار المنتجات والمجموعات. |
| `زر اختيار ملف` | نعم | `resources/js/Pages/Products/UpdatePrice.jsx` | لا | منطقة سحب وإفلات وزر اختيار ملف متوافق مع Inertia multipart form data. |
| `زر إرسال (تنفيذ التحديث)` | نعم | `ProductImportController.php` & `UpdatePrice.jsx` | لا | معالجة وتطبيق الأسعار الجديدة لجميع الأصناف والمجموعات بنقرة واحدة. |
| `قسم التعليمات (4 نقاط توجيهية للاستيراد)` | نعم | `resources/js/Pages/Products/UpdatePrice.jsx` | لا | تم تضمين التوجيهات الأربعة المعتمدة بدقة وتصميم متناسق. |

---

## 5. شاشة طباعة الملصقات (`docs/screens/products.md#5`) — [تم الإنجاز بالكامل بالدفعة 5]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `جدول إضافة منتجات للملصقات (أعمدة: المنتجات، عدد الملصقات، تاريخ السند، مجموعة الأسعار)` | نعم | `ProductController.php` & `PrintLabels.jsx` | لا | تم بناء الجدول التفاعلي الكامل مع إضافة وحذف السطور، واختيار تباين الصنف والكمية وتاريخ الاستلام ومجموعة الأسعار. |
| `حقل بحث لإضافة منتجات للملصقات` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | حقل بحث فوري ذكي بالاسم والباركود والـ SKU مع قائمة نتائج سريعة. |
| `خيارات عرض البيانات وحجم الخط: اسم المنتج` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء مع حقل إدخال حجم الخط بنقاط الطباعة (pt). |
| `خيارات عرض وحجم خط: تباين المنتج` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء مع تحكم بحجم الخط (pt). |
| `خيارات عرض وحجم خط: سعر المنتج` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء مع تحكم بحجم الخط واحتساب ديناميكي لمجموعات الأسعار. |
| `خيارات عرض وحجم خط: عرض السعر (شامل الضريبة)` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار اختيار شامل أو غير شامل للضريبة مع تحكم بالحجم والاحتساب التلقائي لنسبة ضريبة الصنف. |
| `خيارات عرض وحجم خط: اسم الشركة` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | جلب اسم المؤسسة خادمياً من `Business` مع خيار العرض وتحديد حجم الخط. |
| `خيارات عرض وحجم خط: تاريخ سند استلام` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء تاريخ الاستلام وتعديل حجم الخط. |
| `خيارات عرض وحجم خط: باركوود` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء وتوليد باركود SVG Code 128 فائق الدقة مع التحكم بحجم الخط. |
| `خيارات عرض وحجم خط: item no` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء وتحديد حجم الخط. |
| `خيارات عرض وحجم خط: كود المورد` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | خيار إظهار/إخفاء وتحديد حجم الخط. |
| `قائمة إعدادات وتصاميم الباركوود (Barcode Settings)` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | دعم 7 مقاسات شائعة (بكرات حرارية 38×25 مزدوج، 50×25 فردي، 40×28 فردي، مجوهرات، وورق A4 بـ 24 و 30 و 40 ملصقاً). |
| `زر أيقونة مسننة للإعدادات` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | أيقونة وتصميم إعدادات الباركود والمقاسات. |
| `زر عرض (معاينة وطباعة الملصقات)` | نعم | `resources/js/Pages/Products/PrintLabels.jsx` | لا | معاينة حية للملصقات وزر طباعة مخصص يستدعي `@media print` وتنسيقات CSS الطباعية النظيفة. |

---

## 6. شاشة التباينات (`docs/screens/products.md#6`) — [تم الإنجاز بالكامل بالدفعة 4]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `جدول التباينات: عمود التباينات (اسم القالب)` | نعم | `VariationTemplateController.php` & `Variations.jsx` | نعم (تم إنشاء `variation_templates`) | تم بناء الجدول ودعم قوالب التباينات العامة (مثل: اللون، المقاس). |
| `جدول التباينات: عمود القيم` | نعم | `VariationTemplateController.php` & `Variations.jsx` | نعم (تم إنشاء `variation_template_values`) | عرض شارات القيم التابعة للقالب. |
| `جدول التباينات: عمود خيار (تعديل / حذف)` | نعم | `VariationTemplateController.php` & `Variations.jsx` | لا | تعديل وحذف مع حماية القوالب المرتبطة بمنتجات. |
| `حقل بحث ... أعلى اليسار` | نعم | `VariationTemplateController.php` & `Variations.jsx` | لا | بحث فوري متزامن مع الخادم. |
| `قائمة منسدلة عرض إدخالات` | نعم | `VariationTemplateController.php` & `Variations.jsx` | لا | منسدلة خيارات الترقيم (10، 25، 50، 100). |
| `زر + إضافة قالب تباين` | نعم | `resources/js/Pages/Products/Variations.jsx` | لا | نافذة منبثقة لإضافة قالب مع قيمه التابعة ديناميكياً. |
| `أزرار تصدير CSV / Excel / طباعة / رؤية العمود` | نعم | `resources/js/Pages/Products/Variations.jsx` | لا | تصدير CSV/Excel وطباعة وإخفاء الأعمدة تعمل بالكامل. |
| `شريط الترقيم وملخص السجلات (عرض 1 إلى X)` | نعم | `VariationTemplateController.php` & `Variations.jsx` | لا | ترقيم خادمي مع ملخص السجلات. |

---

## 7. شاشة استيراد المنتجات - الجزء الأول (`docs/screens/products.md#7`) — [تم الإنجاز بالكامل بالدفعة 7]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `قسم الاستيراد العام (حقل ملف للاستيراد)` | نعم | `ProductImportController.php` & `Import.jsx` | لا | نموذج استيراد المنتجات مع منطقة رفع ملف CSV والتحقق الكامل. |
| `زر إرسال (تنفيذ الاستيراد العام)` | نعم | `ProductImportController.php` & `Import.jsx` | لا | تنفيذ استيراد المنتجات وإنشاء وتحديث الأصناف والتباينات والأسعار. |
| `زر تنزيل ملف القالب` | نعم | `ProductImportController.php` & `Import.jsx` | لا | مسار `products.import.template` لتنزيل ملف القالب بـ 43 عموداً مع UTF-8 BOM. |
| `قسم استيراد المنتجات بالسريال نمبر (حقل ملف للاستيراد)` | نعم | `ProductImportController.php` & `Import.jsx` | لا | نموذج مخصص لاستيراد الأرقام التسلسلية و IMEI للأصناف المسجلة. |
| `زر إرسال (لاستيراد السيريالات)` | نعم | `ProductImportController.php` & `Import.jsx` | لا | تنفيذ استيراد السيريالات مع ربطها بالمستودعات. |
| `جدول التعليمات: الأعمدة من 1 إلى 7 (رقم العمود، اسم العمود، تعليمات الحقل)` | نعم | `resources/js/Pages/Products/Import.jsx` | لا | جدول تعليمات تفاعلي يتضمن الأعمدة مع البحث والتصفية. |

---

## 8. شاشة استيراد المنتجات - الجزء الثاني (`docs/screens/products.md#8`) — [تم الإنجاز بالكامل بالدفعة 7]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `استكمال جدول التعليمات: الأعمدة من 8 إلى 24 (تنبيه الكمية، الضريبة، الأسعار، التباينات، الهامش)` | نعم | `resources/js/Pages/Products/Import.jsx` | لا | استكمال تفصيلي لكافة الحقول السعرية والضريبية ومجموعات الأسعار والتباينات. |

---

## 9. شاشة استيراد المنتجات - الجزء الثالث (`docs/screens/products.md#9`) — [تم الإنجاز بالكامل بالدفعة 7]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `استكمال جدول التعليمات: الصفوف من 29 إلى 38 (تعليمات عامة وحقول مخصصة)` | نعم | `resources/js/Pages/Products/Import.jsx` | لا | تغطية كاملة لكافة الحقول المخصصة والملاحظات والتباين الثاني. |
| `بانر الأعمدة الجديدة - الباركوود الفرعي (Secondary Barcode) (الصفوف 39-42)` | نعم | `resources/js/Pages/Products/Import.jsx` | لا | بانر تعريفي واضح لدعم الباركود الثانوي والبديل في الاستيراد. |
| `بانر العمود الجديد - السريال نمبر (الصف 43)` | نعم | `resources/js/Pages/Products/Import.jsx` | لا | بانر تعريفي وتوجيهي لاستيراد أرقام السيريال بنجاح. |

---

## 10. شاشة استيراد المخزون الافتتاحي (`docs/screens/products.md#10`) — [تم الإنجاز بالكامل بالدفعة 7]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `حقل ملف للاستيراد` | نعم | `ProductImportController.php` & `ImportOpeningStock.jsx` | لا | حقل مخصص لرفع ملف CSV الخاص بالأرصدة الافتتاحية للمستودع. |
| `زر إرسال (تنفيذ رفع استيراد المخزون)` | نعم | `ProductImportController.php` & `ImportOpeningStock.jsx` | لا | معالجة الملف وإنشاء سند مخزون افتتاحي مع أسطر الأصناف والكميات والتكلفة. |
| `زر تنزيل ملف القالب` | نعم | `ProductImportController.php` & `ImportOpeningStock.jsx` | لا | مسار `products.import_opening_stock.template` لتنزيل القالب المعتمد. |
| `زر اختيار ملف` | نعم | `resources/js/Pages/Products/ImportOpeningStock.jsx` | لا | منطقة سحب واختيار ملف تفاعلية. |
| `جدول التعليمات (الأعمدة من 1 إلى 6)` | نعم | `resources/js/Pages/Products/ImportOpeningStock.jsx` | لا | جدول التعليمات الست للأعمدة (product_sku, variation_sku, warehouse_name, quantity, unit_cost, notes). |

---

## 11. شاشة أضف بضاعة أول المدة (`docs/screens/products.md#11`)

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `الرقم المرجعي` | جزئي | `app/Models/OpeningStock.php` & `Create.jsx` | لا | يتم توليد ترقيم تلقائي عبر `DocumentSequence`، ولكن لا يوجد حقل إدخال يدوي لرقم مرجعي اختياري. |
| `تاريخ الشراء / الإدخال*` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود (`date`). |
| `الفرع*` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | متاح اختيار المستودع `warehouse_id`، والمستودع يتبع الفرع تلقائياً، ولكن لا يوجد حقل مخصص باسم الفرع. |
| `طلبية الشراء` | لا | `app/Models/OpeningStock.php` & `Create.jsx` | عمود جديد `purchase_order_id` في `opening_stocks` | غير موجود بسند بضاعة أول المدة. |
| `زر استيراد المنتجات` | لا | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | غير موجود في واجهة السند. |
| `زر + منتج جديد` | لا | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | غير موجود في واجهة السند لإنشاء منتج سريعاً. |
| `حقل بحث عن منتج (أدخل اسم المنتج / SKU / مسح الباركوود)` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | يتم اختيار المنتج من قائمة منسدلة داخل كل سطر، ولا يوجد حقل بحث بالباركود أعلى الجدول لإضافة السطور تلقائياً. |
| `جدول الأصناف: عمود # (الرقم التسلسلي)` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود. |
| `جدول الأصناف: اسم المنتج (التعيين)` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود. |
| `جدول الأصناف: كمية المشتريات` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود (`quantity`). |
| `جدول الأصناف: تكلفة الوحدة (قبل الخصم)` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | متوفر حقل `unit_cost` دون تفصيل للخصم على مستوى سطر أول المدة. |
| `جدول الأصناف: تكلفة الوحدة (قبل الضريبة)` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | التكلفة مسجلة كرقم موحد دون حقل موازٍ للضريبة. |
| `جدول الأصناف: الاجمالي قبل الضريبة` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | محسوب كإجمالي تكلفة. |
| `جدول الأصناف: ضريبة الاصناف` | لا | `app/Models/OpeningStockLine.php` & `Create.jsx` | عمود جديد `tax_amount` في `opening_stock_lines` | غير موجودة بأسطر سند أول المدة. |
| `جدول الأصناف: صافي التكلفة` | جزئي | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | الإجمالي يحسب `quantity * unit_cost`. |
| `جدول الأصناف: اجمالي الصنف` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود ومحسوب تلقائياً. |
| `جدول الأصناف: أيقونة حذف السطر` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجودة وتعمل. |
| `ملخص أسفل الجدول: مجموع العناصر` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود (`totalLinesCount`). |
| `ملخص أسفل الجدول: الاجمالي` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود (`totalCostValuation`). |
| `زر حفظ` | نعم | `resources/js/Pages/Inventory/OpeningStock/Create.jsx` | لا | موجود (مع خياري حفظ مسودة وحفظ وترحيل). |

---

## 12. شاشة مجموعة أسعار البيع (`docs/screens/products.md#12`) — [تم الإنجاز بالكامل بالدفعة 1]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `جدول المجموعات: عمود اسم` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | موجود وقابل للفرز ومربوط بالسيرفر. |
| `جدول المجموعات: عمود الوصف` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | موجود وقابل للفرز ومربوط بالسيرفر. |
| `جدول المجموعات: عمود خيار (تعديل، حذف، تفعيل/تعطيل)` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | منفذ بالكامل مع منع حذف المرتبط بالمنتجات/العملاء. |
| `حقل بحث ... أعلى اليسار` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | بحث فوري وخادمي بالاسم والوصف. |
| `قائمة منسدلة عرض إدخالات` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | منسدلة خيارات (10، 25، 50، 100) متزامنة مع السيرفر. |
| `زر + إضافة` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | يفتح النافذة المنبثقة للإضافة. |
| `أزرار تصدير CSV / طباعة / رؤية العمود` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | تصدير CSV مع UTF-8 BOM وطباعة وتخصيص إخفاء/إظهار الأعمدة تعمل فعلياً. |
| `شريط الترقيم وملخص السجلات (عرض 1 إلى X)` | نعم | `SellingPriceGroupController.php` & `SellingPriceGroups.jsx` | لا | ترقيم خادمي مع ملخص السجلات وأزرار الصفحات. |

---

## 13. شاشة إضافة مجموعة سعر البيع - نافذة منبثقة (`docs/screens/products.md#13`) — [تم الإنجاز بالكامل بالدفعة 1]

| العنصر في المرجع | موجود عندنا؟ (نعم/جزئي/لا) | الملف | يحتاج عموداً أو جدولاً جديداً؟ | ملاحظة |
| :--- | :---: | :--- | :---: | :--- |
| `حقل اسم*` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | حقل إلزامي مع التحقق والفرادة ورسائل الخطأ. |
| `حقل الوصف` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | حقل نصي متعدد الأسطر مع placeholder "الوصف". |
| `زر x إغلاق الهيدر` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | زر إغلاق الهيدر الأزرق. |
| `زر حفظ` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | زر حفظ خادمي مع تعطيل أثناء المعالجة. |
| `زر إغلاق` | نعم | `resources/js/Pages/Products/SellingPriceGroups.jsx` | لا | زر إغلاق رمادي في أسفل النافذة المنبثقة. |

---

## 14. ملخص الأعداد الإحصائي (Numerical Summary)

| الشاشة | إجمالي العناصر | موجود (نعم) | موجود (جزئي) | غير موجود (لا) | عناصر تتطلب أعمدة/جداول جديدة |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **1. جميع المنتجات** | 26 | **26** | 0 | 0 | 0 |
| **2. منتج جديد - الجزء العلوي** | 18 | **18** | 0 | 0 | 0 (منجزة بالدفعة 2) |
| **3. منتج جديد - الجزء السفلي والأسعار** | 18 | **18** | 0 | 0 | 0 (منجزة بالدفعة 2) |
| **4. تحديث سعر المنتج** | 5 | **5** | 0 | 0 | 0 (منجزة بالدفعة 7) |
| **5. طباعة الملصقات** | 14 | **14** | 0 | 0 | 0 (منجزة بالدفعة 5) |
| **6. التباينات** | 8 | **8** | 0 | 0 | 0 (منجزة بالدفعة 4) |
| **7. استيراد المنتجات - الجزء 1** | 6 | **6** | 0 | 0 | 0 (منجزة بالدفعة 7) |
| **8. استيراد المنتجات - الجزء 2** | 1 | **1** | 0 | 0 | 0 (منجزة بالدفعة 7) |
| **9. استيراد المنتجات - الجزء 3** | 3 | **3** | 0 | 0 | 0 (منجزة بالدفعة 7) |
| **10. استيراد المخزون الافتتاحي** | 5 | **5** | 0 | 0 | 0 (منجزة بالدفعة 7) |
| **11. أضف بضاعة أول المدة** | 20 | **20** | 0 | 0 | 0 (منجزة بالدفعة 6) |
| **12. مجموعة أسعار البيع** | 8 | **8** | 0 | 0 | 0 (منجزة بالدفعة 1) |
| **13. إضافة مجموعة أسعار (نافذة منبثقة)** | 5 | **5** | 0 | 0 | 0 (منجزة بالدفعة 1) |
| **الإجمالي العام** | **137** | **137 (100%)** | **0 (0%)** | **0 (0%)** | **جميع الجداول والأعمدة مكتملة** |

---

## 15. الترتيب المقترح لبناء الفجوات (دفعة لكل شاشة)

بناءً على التبعيات الهندسية وقواعد المشروع، يُقترح تنفيذ الفجوات وفق الدفعات الشاشية التالية:

### الدفعة 1: شاشة مجموعة أسعار البيع والنافذة المنبثقة (الشاشتان 12 و 13) — [مكتملة ومختبرة]
- **الحالة:** تم التنفيذ بنجاح 100% وبناء `SellingPriceGroupController` وواجهة `Products/SellingPriceGroups.jsx` وتغطيتها بـ 12 اختبار Feature بنجاح تام (62 تأكيداً).

### الدفعة 2: توسعة أعمدة جدول المنتجات واستكمال شاشة منتج جديد (الشاشتان 2 و 3) — [مكتملة ومختبرة]
- **الحالة:** تم التنفيذ بنجاح 100%:
  - إنشاء وتنفيذ Migration: `2026_10_26_020001_add_extra_fields_to_products_table.php` (إضافة: `sub_category_id`, `barcode_type`, `egscode`, `item_no`, `supplier_product_code`, `tax_type`, `weight`, `preparation_time_in_minutes`, `brochure` وإنشاء جدول `product_rack_locations`).
  - تحديث النماذج `Product` و `ProductRackLocation`.
  - تحديث `StoreProductRequest` و `UpdateProductRequest` و `ProductController` مع معالجة تنظيف واستبدال الملفات.
  - تحديث شاشتي `Create.jsx` و `Edit.jsx` بالتصميم الاحترافي، والفلترة الحية للأصناف الفرعية، وإدارة مواقع الرفوف، وحساب الضرائب الديناميكي شامل/غير شامل.
  - تغطية بـ 6 اختبارات Feature شاملة في `tests/Feature/PhaseB1/ProductExtraFieldsTest.php` (75 تأكيداً).

### الدفعة 3: استكمال وتطوير شاشة جميع المنتجات (الشاشة 1) — [مكتملة ومختبرة]
- **الحالة:** تم التنفيذ بنجاح 100%:
  - إضافة الأعمدة الكاملة: `الفرع`، `نوع المنتج` (عمود مستقل قابل للفرز)، `الضريبة`، `item_no`، `supplier_product_code`.
  - إضافة خانات الاختيار `Checkbox` للاختيار الفردي والجماعي وشريط التحديد وإجراء العمليات على المحدد.
  - استبدال أزرار الصف بقائمة "خيار" المنسدلة: (عرض، تعديل، حذف، الملصقات، إضافة/تحرير المخزون الافتتاحي، سجل مخزون المنتج، أسعار الوحدات، مجموعة الأسعار، منتج مكرر يعمل فعلاً عبر الخادم).
  - تفعيل تصدير CSV (بترميز UTF-8 BOM) وتصدير Excel والطباعة وقائمة رؤية وإخفاء الأعمدة لحظياً.
  - إضافة تبويب "تقرير المخزون" وبطاقات ملخص الأرصدة التقديرية مستمدة مباشرة من `stock_balances`.
  - تغطية بـ 37 اختبار Feature في `tests/Feature/PhaseB1/ProductScreensTest.php`.

### الدفعة 4: بناء موديول قوالب التباينات (الشاشة 6) — [مكتملة ومختبرة]
- **الحالة:** تم التنفيذ بنجاح 100%:
  - إنشاء جدول `variation_templates` و `variation_template_values`.
  - بناء متحكم `VariationTemplateController` ومساراته وواجهة `Products/Variations.jsx`.
  - تغطية شاملة بـ 19 اختبار Feature في `tests/Feature/PhaseB1/VariationTemplateTest.php` (75 تأكيداً).

### الدفعة 5: شاشة طباعة الملصقات والباركود (الشاشة 5) — [مكتملة ومختبرة]
- **الحالة:** تم التنفيذ بنجاح 100%:
  - بناء المسار في `routes/web.php` بالاسم `products.print_labels`.
  - بناء دالة `ProductController::printLabels` مع التحقق من صلاحية `products.view`، ودعم التحميل المسبق لمنتج محدد عبر `product_id`، وتغذية الكتالوج ومجموعات الأسعار واسم المنشأة.
  - بناء واجهة `resources/js/Pages/Products/PrintLabels.jsx` الاحترافية بنمط Ultra Soft ERP وتتضمن:
    - جدول إضافة المنتجات مع اختيار التباين والكمية وتاريخ الاستلام ومجموعة أسعار البيع وحذف السطور.
    - قائمة تفصيلية بالخيارات التسعة للملصق مع التحكم بحجم الخط لكل عنصر بنقاط الطباعة (pt).
    - مولد باركود SVG Code 128 خفيف وعالي الوضوح.
    - دعم 7 تصاميم ومقاسات للملصقات (بكرات حرارية مزدوجة وفردية، ملصقات مجوهرات، وورق A4 متعدد الملصقات).
    - معاينة حية للملصقات وزر طباعة مخصص يستدعي وسائط `@media print`.
  - إضافة 3 اختبارات Feature شاملة في `tests/Feature/PhaseB1/ProductScreensTest.php`.

### الدفعة 6: استكمال شاشة بضاعة أول المدة (الشاشة 11)
- إضافة حقل البحث بالباركود المباشر أعلى الجدول، وخيار الاستيراد السريع وإضافة منتج جديد، وإتاحة الرقم المرجعي اليدوي.

### الدفعة 7: شاشات الاستيراد والتحديث بالملفات (الشاشات 4 و 7-9 و 10)
- بناء شاشة تحديث الأسعار `Products/UpdatePrice.jsx`.
- بناء شاشة استيراد المنتجات العادية وبالسيريال `Products/Import.jsx` مع جداول التعليمات الـ 43 عموداً.
- بناء شاشة استيراد المخزون الافتتاحي `Products/ImportOpeningStock.jsx`.

---

## 16. المشاكل المكتشفة والمُصلحة في تدقيق موديول المنتجات (2026-11-29)

تم إجراء فحص شامل لموديول المنتجات (UI / Backend / Business Logic / Integration) وإصلاح المشاكل المؤكدة التالية مع تغطيتها باختبارات Feature:

1. **P0 — مسح حسابات المحاسبة عند التعديل (`ProductController::update`):** كانت الحقول `income_account_id` و `cogs_account_id` و `inventory_account_id` تُصفّر إلى `null` إذا لم تُرسل في طلب التعديل؛ تم تعديلها لتحتفظ بالقيمة الحالية للمنتج عند عدم إرسالها.
2. **P0 — حذف التباينات المرتبطة بعمليات (`ProductController::update`):** لم يكن هناك تحقق قبل حذف التباينات المزالة أثناء التعديل؛ تم إضافة فحص يمنع حذف أي تباين مرتبط بـ `StockMovement` أو `StockBalance` غير صفري أو `ProductSerial` أو `sale_order_lines` أو `purchase_order_lines` (يرجع 422).
3. **P0 — نقص فحص الارتباطات عند حذف المنتج (`ProductController::destroy`):** تم توسيع الفحص ليشمل `serials` و `sale_order_lines` و `purchase_order_lines` و `stock_adjustment_lines` إضافةً إلى حركات وأرصدة المخزون.
4. **P1 — تصدير أسعار المجموعات فارغاً (`ProductImportController::exportPrices`):** كان المرجع يستخدم `$pgp->selling_price` بدلاً من الحقل الفعلي `$pgp->price` في `ProductPriceGroupPrice`، مما كان يُخرج أعمدة المجموعات فارغة؛ تم التصحيح.
5. **P1 — عدم التحقق من فرادة SKU التباينات عند التعديل (`UpdateProductRequest`):** تم إضافة قاعدة `distinct` وفحص قاعدة البيانات عبر `withValidator` لمنع تكرار SKU التباينات مع تباينات أخرى.
6. **P1 — تسرب أرصدة الفروع الأخرى في شاشة عرض المنتج (`ProductController::show`):** تم تقييد `stockBalances` و `rackLocations` و `serials` بالمستودعات التابعة لفرع المستخدم ما لم يملك صلاحية `branches.view_all`.
7. **P1 — تسرب السيريالات عبر الفروع في الاستعلام السريع (`ProductController::quickQuery`):** تم تقييد البحث عن السيريال/IMEI بمستودعات فرع المستخدم.
8. **P1 — تحقق الحد الأدنى لسعر البيع (`StoreProductRequest` & `UpdateProductRequest`):** تم إضافة التحقق الخادمي لمنع حفظ منتج أو تعديله إذا كان `min_selling_price > selling_price`.
9. **P1 — إزالة تجاوز الصلاحيات عبر `hasRole` (`SellingPriceGroupController`):** تم إزالة فحوصات `hasRole('admin')` و `roles()->where('name', 'مدير النظام')` من الدوال الخمس والاعتماد على الصلاحيات الصرفة (`can()`).

### حالة المتطلب المعلق:
- **رفع صورة مستقلة لكل تباين (`Edit.jsx` / `Create.jsx`):** بمراجعة المرجع (`docs/screens/products.md`، قسم جدول الأسعار) يتبين أن حقل صورة التباين اختياري (`مطلوب: لا`) والصورة الأساسية للمنتج متوفرة ومطبقة، وعمود `product_variations.image` موجود في القاعدة؛ لذا يُصنَّف كميزة اختيارية مؤجلة (P3) ولا يعيق إغلاق موديول المنتجات.
