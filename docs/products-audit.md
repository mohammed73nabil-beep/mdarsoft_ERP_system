# تدقيق كود موديول المنتجات (Products Module Code Audit)

> **تاريخ التدقيق:** 2026-10-26  
> **الهدف:** توثيق ما هو مبني وموجود فعلياً الآن في الكود المصدري لموديول المنتجات (دون الاعتماد على أي تقارير نظرية أو افتراضات).  
> **ملاحظة:** تم هذا الفحص دون تعديل أي ملف كود تنفيذي.

---

## 1. مسارات routes/web.php تحت `/products`

يتضمن ملف [`routes/web.php`](file:///d:/laravel%20projects/ERP_Accounting/routes/web.php) المسارات التالية المعرفة تحت بادئة `/products`:

| # | الطريقة | الرابط (URI) | الـ Controller والـ Action | صفحة React (Inertia Component) | هل هو ModuleView؟ |
| :-: | :---: | :--- | :--- | :--- | :---: |
| 1 | `GET` | `/products` | [`ProductController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L33) | `Products/Index` | **لا** (صفحة فعلية) |
| 2 | `GET` | `/products/list` | [`ProductController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L33) | `Products/Index` | **لا** (صفحة فعلية) |
| 3 | `GET` | `/products/create` | [`ProductController::class, 'create'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L162) | `Products/Create` | **لا** (صفحة فعلية) |
| 4 | `POST` | `/products` | [`ProductController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L185) | *إعادة توجيه / استجابة JSON* | **لا** |
| 5 | `GET` | `/products/quick-query` | [`ProductController::class, 'quickQuery'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L478) | *استجابة JSON فقط* | **لا** |
| 6 | `GET` | `/products/serials` | [`ProductSerialController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductSerialController.php#L30) | `Products/Serials` | **لا** (صفحة فعلية) |
| 7 | `POST` | `/products/serials/batch` | [`ProductSerialController::class, 'storeBatch'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductSerialController.php#L90) | *استجابة JSON / Redirect* | **لا** |
| 8 | `POST` | `/products/serials/{serial}/transition` | [`ProductSerialController::class, 'transition'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductSerialController.php#L140) | *استجابة JSON / Redirect* | **لا** |
| 9 | `GET` | `/products/categories` | [`ProductCategoryController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductCategoryController.php#L15) | `Products/Categories` | **لا** (صفحة فعلية) |
| 10 | `POST` | `/products/categories` | [`ProductCategoryController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductCategoryController.php#L33) | *استجابة Redirect / JSON* | **لا** |
| 11 | `PUT` | `/products/categories/{category}` | [`ProductCategoryController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductCategoryController.php#L56) | *استجابة Redirect / JSON* | **لا** |
| 12 | `DELETE` | `/products/categories/{category}` | [`ProductCategoryController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductCategoryController.php#L80) | *استجابة Redirect / JSON* | **لا** |
| 13 | `GET` | `/products/brands` | [`BrandController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/BrandController.php#L15) | `Products/Brands` | **لا** (صفحة فعلية) |
| 14 | `POST` | `/products/brands` | [`BrandController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/BrandController.php#L31) | *استجابة Redirect / JSON* | **لا** |
| 15 | `PUT` | `/products/brands/{brand}` | [`BrandController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/BrandController.php#L48) | *استجابة Redirect / JSON* | **لا** |
| 16 | `DELETE` | `/products/brands/{brand}` | [`BrandController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/BrandController.php#L70) | *استجابة Redirect / JSON* | **لا** |
| 17 | `GET` | `/products/units` | [`UnitController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/UnitController.php#L15) | `Products/Units` | **لا** (صفحة فعلية) |
| 18 | `POST` | `/products/units` | [`UnitController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/UnitController.php#L32) | *استجابة Redirect / JSON* | **لا** |
| 19 | `PUT` | `/products/units/{unit}` | [`UnitController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/UnitController.php#L55) | *استجابة Redirect / JSON* | **لا** |
| 20 | `DELETE` | `/products/units/{unit}` | [`UnitController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/UnitController.php#L79) | *استجابة Redirect / JSON* | **لا** |
| 21 | `GET` | `/products/warranties` | [`WarrantyController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/WarrantyController.php#L15) | `Products/Warranties` | **لا** (صفحة فعلية) |
| 22 | `POST` | `/products/warranties` | [`WarrantyController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/WarrantyController.php#L31) | *استجابة Redirect / JSON* | **لا** |
| 23 | `PUT` | `/products/warranties/{warranty}` | [`WarrantyController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/WarrantyController.php#L49) | *استجابة Redirect / JSON* | **لا** |
| 24 | `DELETE` | `/products/warranties/{warranty}` | [`WarrantyController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/WarrantyController.php#L70) | *استجابة Redirect / JSON* | **لا** |
| 25 | `GET` | `/products/{product}` | [`ProductController::class, 'show'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L276) | `Products/Show` | **لا** (صفحة فعلية) |
| 26 | `GET` | `/products/{product}/edit` | [`ProductController::class, 'edit'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L309) | `Products/Edit` | **لا** (صفحة فعلية) |
| 27 | `PUT` | `/products/{product}` | [`ProductController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L336) | *استجابة Redirect / JSON* | **لا** |
| 28 | `DELETE` | `/products/{product}` | [`ProductController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L438) | *استجابة Redirect / JSON* | **لا** |
| 29 | `POST` | `/products/{product}/toggle-active` | [`ProductController::class, 'toggleActive'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/ProductController.php#L461) | *استجابة Redirect / JSON* | **لا** |
| 30 | `GET` | `/products/update-price` | `Closure ($renderModule)` | `ModuleView` (منتجات / تحديث سعر المنتج) | **نعم (ModuleView)** |
| 31 | `GET` | `/products/print-labels` | `Closure ($renderModule)` | `ModuleView` (منتجات / طباعة الملصقات) | **نعم (ModuleView)** |
| 32 | `GET` | `/products/variations` | [`VariationTemplateController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/VariationTemplateController.php#L14) | `Products/Variations` | **لا** (صفحة فعلية) |
| 33 | `POST` | `/products/variations` | [`VariationTemplateController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/VariationTemplateController.php#L63) | *استجابة Redirect / JSON* | **لا** |
| 34 | `PUT` | `/products/variations/{variationTemplate}` | [`VariationTemplateController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/VariationTemplateController.php#L97) | *استجابة Redirect / JSON* | **لا** |
| 35 | `DELETE` | `/products/variations/{variationTemplate}` | [`VariationTemplateController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/VariationTemplateController.php#L131) | *استجابة Redirect / JSON* | **لا** |
| 36 | `GET` | `/products/import` | `Closure ($renderModule)` | `ModuleView` (منتجات / استيراد المنتجات) | **نعم (ModuleView)** |
| 37 | `GET` | `/products/import-opening-stock` | `Closure ($renderModule)` | `ModuleView` (منتجات / استيراد المخزون الافتتاحي) | **نعم (ModuleView)** |
| 38 | `GET` | `/products/add-opening-stock` | [`OpeningStockController::class, 'create'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/OpeningStockController.php#L74) | `Inventory/OpeningStock/Create` | **لا** (صفحة فعلية بموديول المخازن) |
| 39 | `GET` | `/products/selling-price-groups` | [`SellingPriceGroupController::class, 'index'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SellingPriceGroupController.php#L17) | `Products/SellingPriceGroups` | **لا** (صفحة فعلية) |
| 40 | `POST` | `/products/selling-price-groups` | [`SellingPriceGroupController::class, 'store'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SellingPriceGroupController.php#L75) | *استجابة Redirect / JSON* | **لا** |
| 41 | `PUT` | `/products/selling-price-groups/{sellingPriceGroup}` | [`SellingPriceGroupController::class, 'update'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SellingPriceGroupController.php#L110) | *استجابة Redirect / JSON* | **لا** |
| 42 | `DELETE` | `/products/selling-price-groups/{sellingPriceGroup}` | [`SellingPriceGroupController::class, 'destroy'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SellingPriceGroupController.php#L155) | *استجابة Redirect / JSON* | **لا** |
| 43 | `POST` | `/products/selling-price-groups/{sellingPriceGroup}/toggle-active` | [`SellingPriceGroupController::class, 'toggleActive'`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/SellingPriceGroupController.php#L189) | *استجابة Redirect / JSON* | **لا** |

---

## 2. أعمدة الجداول من الـ Migrations الفعلية

### جدول `products`
*مصدر الـ Migration:* [`database/migrations/2026_10_21_010005_create_products_table.php`](file:///d:/laravel%20projects/ERP_Accounting/database/migrations/2026_10_21_010005_create_products_table.php)

| # | اسم العمود | النوع في الـ Migration | القيمة الافتراضية / الخصائص | القيود والمفاتيح الأجنبية |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `id` | `id()` (bigint unsigned) | Auto Increment | Primary Key |
| 2 | `type` | `enum('single', 'variable', 'service')` | `'single'` | - |
| 3 | `name` | `string(191)` | لا يوجد (إلزامي) | - |
| 4 | `sku` | `string(100)` | لا يوجد (إلزامي) | Unique + Index |
| 5 | `barcode` | `string(100)` | `nullable()` | Index |
| 6 | `category_id` | `foreignId` | `nullable()` | constrained(`product_categories`) -> restrictOnDelete |
| 7 | `brand_id` | `foreignId` | `nullable()` | constrained(`brands`) -> restrictOnDelete |
| 8 | `unit_id` | `foreignId` | إلزامي | constrained(`units`) -> restrictOnDelete |
| 9 | `purchase_unit_id` | `foreignId` | `nullable()` | constrained(`units`) -> restrictOnDelete |
| 10 | `warranty_id` | `foreignId` | `nullable()` | constrained(`warranties`) -> restrictOnDelete |
| 11 | `tracking_type` | `enum('none', 'serial')` | `'none'` | جزء من مركب Index |
| 12 | `has_expiry` | `boolean` | `false` | - |
| 13 | `cost_price` | `decimal(18, 4)` | `0` | - |
| 14 | `selling_price` | `decimal(18, 4)` | `0` | - |
| 15 | `min_selling_price` | `decimal(18, 4)` | `0` | - |
| 16 | `reorder_level` | `decimal(18, 4)` | `0` | - |
| 17 | `tax_id` | `foreignId` | `nullable()` | constrained(`taxes`) -> nullOnDelete |
| 18 | `income_account_id` | `foreignId` | `nullable()` | constrained(`accounts`) -> restrictOnDelete |
| 19 | `cogs_account_id` | `foreignId` | `nullable()` | constrained(`accounts`) -> restrictOnDelete |
| 20 | `inventory_account_id` | `foreignId` | `nullable()` | constrained(`accounts`) -> restrictOnDelete |
| 21 | `description` | `text` | `nullable()` | - |
| 22 | `image` | `string(500)` | `nullable()` | - |
| 23 | `is_active` | `boolean` | `true` | - |
| 24 | `created_at` | `timestamp` | `nullable()` | timestamps() |
| 25 | `updated_at` | `timestamp` | `nullable()` | timestamps() |
| 26 | `deleted_at` | `timestamp` | `nullable()` | softDeletes() |

*الفهارس الإضافية على جدول `products`:*
- `index('sku')`
- `index('barcode')`
- `index(['category_id', 'brand_id', 'tracking_type'])`

---

### جدول `product_variations`
*مصدر الـ Migration:* [`database/migrations/2026_10_21_010006_create_product_variations_table.php`](file:///d:/laravel%20projects/ERP_Accounting/database/migrations/2026_10_21_010006_create_product_variations_table.php)

| # | اسم العمود | النوع في الـ Migration | القيمة الافتراضية / الخصائص | القيود والمفاتيح الأجنبية |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `id` | `id()` (bigint unsigned) | Auto Increment | Primary Key |
| 2 | `product_id` | `foreignId` | إلزامي | constrained(`products`) -> cascadeOnDelete |
| 3 | `name` | `string(191)` | لا يوجد (إلزامي) | - |
| 4 | `sku` | `string(100)` | لا يوجد (إلزامي) | Unique |
| 5 | `barcode` | `string(100)` | `nullable()` | - |
| 6 | `cost_price` | `decimal(18, 4)` | `0` | - |
| 7 | `selling_price` | `decimal(18, 4)` | `0` | - |
| 8 | `image` | `string(500)` | `nullable()` | - |
| 9 | `is_active` | `boolean` | `true` | - |
| 10 | `created_at` | `timestamp` | `nullable()` | timestamps() |
| 11 | `updated_at` | `timestamp` | `nullable()` | timestamps() |

---

## 3. الحقول الظاهرة فعلياً في Create.jsx و Edit.jsx وأعمدة Index.jsx

### أ) شاشة إضافة منتج [`Create.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Create.jsx)

1. **القسم 1: البيانات الأساسية للمنتج**
   - **اسم المنتج** (`data.name`): حقل نصي إلزامي (`required`).
   - **رمز SKU** (`data.sku`): حقل نصي إلزامي مع زر "توليد تلقائي" (`generateRandomSku`).
   - **الباركود الدولي** (`data.barcode`): حقل نصي اختياري لمسح الباركود.
   - **الصنف (التصنيف)** (`data.category_id`): قائمة اختيار منسدلة من جدول الأصناف.
   - **العلامة التجارية (الماركة)** (`data.brand_id`): قائمة اختيار منسدلة.
   - **الوحدة الأساسية** (`data.unit_id`): قائمة اختيار منسدلة إلزامية.
   - **الضمان** (`data.warranty_id`): قائمة اختيار منسدلة (بدون ضمان أو اختيار مدة الضمان).
   - **صورة المنتج** (`data.image`): مدخل رفع ملف (`type="file" accept="image/*"`).
   - **وصف المنتج** (`data.description`): حقل نص متعدد الأسطر `textarea`.

2. **القسم 2: نوع المنتج ونظام تتبع المخزون**
   - **نوع المنتج** (`data.type`): 3 بطاقات اختيار تفاعلية:
     - منتج فردي (Single)
     - متغير (Variable)
     - خدمة (Service)
   - **طريقة تتبع المخزون والأجهزة** (`data.tracking_type`): بطاقتان اختيار تفاعليتان:
     - بدون تتبع (كمية فقط) (`none`)
     - تتبع بالسيريال / IMEI (`serial`) - معطلة تلقائياً في حالة الخدمات.

3. **القسم 3: التسعير، الهامش، والضريبة**
   - **سعر الشراء (التكلفة)** (`data.cost_price`): حقل رقمي إلزامي.
   - **هامش الربح %** (`marginPercent`): حقل رقمي ديناميكي يحسب سعر البيع تلقائياً عند تغييره.
   - **سعر البيع الافتراضي** (`data.selling_price`): حقل رقمي إلزامي.
   - **أقل سعر بيع مسموح** (`data.min_selling_price`): حقل رقمي.
   - **الضريبة المطبقة** (`data.tax_id`): قائمة منسدلة بمعدلات الضرائب.
   - **أسعار مجموعات البيع المخصصة** (`data.price_group_prices`): حقول رقمية ديناميكية تظهر لكل مجموعة أسعار مسجلة في النظام.

4. **القسم 4: تباينات ومواصفات المنتج (Variations)** *(مشروط بـ `data.type === 'variable'`)*
   - زر "إضافة تباين" (`addVariationRow`).
   - جدول التباينات بالحقول التالية لكل صف:
     - **اسم التباين** (`v.name`): حقل نصي.
     - **رمز SKU للتباين** (`v.sku`): حقل نصي.
     - **الباركود للتباين** (`v.barcode`): حقل نصي.
     - **سعر الشراء للتباين** (`v.cost_price`): حقل رقمي.
     - **سعر البيع للتباين** (`v.selling_price`): حقل رقمي.
     - زر حذف الصف (`Trash2`).

5. **القسم 5: إدارة تنبيهات المخزون**
   - **حد تنبيه انخفاض الكمية (Reorder Level)** (`data.reorder_level`): حقل رقمي.

6. **القسم 6: حسابات التوجيه المحاسبي (متقدم)** *(مجموعة قابلة للطي والفتح)*
   - **حساب الإيراد (Sales Revenue)**: حقل معطل للقراءة فقط (افتراضي 4100).
   - **حساب التكلفة (COGS)**: حقل معطل للقراءة فقط (افتراضي 5100).
   - **حساب أصل المخزون (Inventory)**: حقل معطل للقراءة فقط (افتراضي 1140).

7. **أزرار الحفظ والإجراءات**
   - زر **إلغاء**: رابط للعودة للقائمة.
   - زر **حفظ وإضافة آخر** (`save_and_add_another`).
   - زر **حفظ وأضف مخزون الافتتاح** (`save_and_opening_stock`).
   - زر **حفظ المنتج** (`save`).

---

### ب) شاشة تعديل منتج [`Edit.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Edit.jsx)

1. **القسم 1: البيانات الأساسية**
   - **اسم المنتج** (`data.name`): حقل نصي إلزامي.
   - **رمز SKU** (`data.sku`): حقل نصي إلزامي (بدون زر توليد عشوائي).
   - **الباركود** (`data.barcode`): حقل نصي.
   - **الصنف** (`data.category_id`): قائمة منسدلة.
   - **العلامة التجارية** (`data.brand_id`): قائمة منسدلة.
   - **الوحدة الأساسية** (`data.unit_id`): قائمة منسدلة إلزامية.
   - **الضمان** (`data.warranty_id`): قائمة منسدلة.
   - **وصف المنتج** (`data.description`): حقل `textarea`.
   *(ملاحظة: حقل رفع الصورة غير موجود في نموذج Edit.jsx).*

2. **القسم 2: نوع المنتج ونظام التتبع**
   - **نوع التتبع الحالي**: بطاقة عرض للقراءة فقط تشير إلى هل هو متتبع بالسيريال أو بالكمية، وتُقفل تماماً مع تنبيه تحذيري عند وجود حركات مخزنية مسجلة (`hasMovements`).
   - **نوع المنتج**: بطاقة عرض نصية ثابتة لنوع المنتج (فردي / متعدد التباينات / خدمة).

3. **القسم 3: التسعير والضريبة**
   - **سعر الشراء (التكلفة)** (`data.cost_price`): حقل رقمي إلزامي.
   - **هامش الربح %** (`marginPercent`): حقل رقمي تفاعلي.
   - **سعر البيع الافتراضي** (`data.selling_price`): حقل رقمي إلزامي.
   - **أقل سعر بيع مسموح** (`data.min_selling_price`): حقل رقمي.
   - **الضريبة** (`data.tax_id`): قائمة منسدلة للضريبة.
   *(ملاحظة: مجموعات أسعار البيع غير معروضة كحقول في واجهة Edit.jsx رغم وجودها في state).*

4. **القسم 4: تباينات المنتج** *(مشروط بـ `data.type === 'variable'`)*
   - زر "إضافة تباين".
   - جدول التباينات بحقول:
     - **اسم التباين** (`v.name`).
     - **رمز SKU** (`v.sku`).
     - **الباركود** (`v.barcode`).
     - **سعر الشراء** (`v.cost_price`).
     - **سعر البيع** (`v.selling_price`).
     - زر حذف التباين.

5. **القسم 5: حد تنبيه الكمية**
   - **حد تنبيه انخفاض المخزون** (`data.reorder_level`): حقل رقمي.

6. **أزرار الإجراءات**
   - زر **إلغاء**: رابط للعودة للقائمة.
   - زر **حفظ التعديلات** (Submit).

---

### ج) أعمدة جدول شاشة القائمة الرئيسية [`Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Index.jsx)

يحتوي الجدول الرئيسي في [`Index.jsx:L373-L426`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Index.jsx#L373-L426) على **12 عموداً** كما يلي:

| # | عنوان العمود في الواجهة | الحقل البرمجي المعروض | إمكانية الفرز بالضغط على العنوان | المحتوى والشكل المعروض |
| :-: | :--- | :--- | :---: | :--- |
| 1 | **صورة** | `item.image` | لا | صورة مصغرة للمنتج، أو أيقونة صندوق افتراضية رمادية. |
| 2 | **اسم المنتج** | `item.name` | **نعم** (`sort_by=name`) | اسم المنتج + نص وصفي فرعي تحته يبين إن كان متغيراً وعدد تبايناته أو خدمة. |
| 3 | **رمز SKU** | `item.sku` | **نعم** (`sort_by=sku`) | الرمز بخط Mono ولون أزرق بارز. |
| 4 | **الباركود** | `item.barcode` | لا | قيمة الباركود أو `—` في حال فراغه. |
| 5 | **الصنف** | `item.category?.name` | لا | اسم الصنف المرتبط أو `—`. |
| 6 | **العلامة** | `item.brand?.name` | لا | اسم العلامة التجارية أو `—`. |
| 7 | **نوع التتبع** | `item.tracking_type` | لا | شارة سماوية للأجهزة الذكية (سيريال / IMEI) أو شارة رمادية داكنة (كمية). |
| 8 | **سعر الشراء** | `item.cost_price` | **نعم** (`sort_by=cost_price`) | السعر بتنسيق منزلتين عشريتين + عملة "ر.س". |
| 9 | **سعر البيع** | `item.selling_price` | **نعم** (`sort_by=selling_price`) | السعر بلون أخضر بارز + عملة "ر.س". |
| 10 | **المخزون الحالي** | `item.current_stock` | **نعم** (`sort_by=current_stock`) | الكمية الإجمالية محسوبة من المستودعات المتاحة + رمز الوحدة + أيقونة تحذيرية صفراء إن كان المخزون منخفضاً (أقل من حد الطلب). |
| 11 | **الحالة** | `item.is_active` | لا | زر تفاعلي لتفعيل/تعطيل المنتج (أخضر "نشط" / وردي "معطل") مشروط بصلاحية `products.edit`. |
| 12 | **خيارات** | أزرار الإجراءات | لا | مجموعة أزرار العمليات للصف. |

---

## 4. قائمة خيارات الصف الموجودة فعلياً

في الكود الفعلي لشاشة [`Index.jsx:L542-L571`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Index.jsx#L542-L571)، خيارات الصف ليست قائمة منسدلة بل **أزرار إجراءات أيقونية مدمجة** داخل العمود الأخير:

1. **زر عرض التفاصيل (Eye Icon):**  
   - الرابط: `GET /products/{id}`  
   - ينقل لشاشة بطاقة المنتج الكاملة [`Products/Show.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Show.jsx) لعرض بيانات التكلفة والبيع وحركات المخزون والسيريالات.
2. **زر تعديل المنتج (Edit Icon):**  
   - الرابط: `GET /products/{id}/edit`  
   - ينقل لنموذج تحرير المنتج [`Products/Edit.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Edit.jsx) (مشروط بصلاحية `products.edit` أو الإدارة).
3. **زر حذف المنتج (Trash2 Icon):**  
   - يفتح نافذة منبثقة (Delete Confirmation Modal) لتأكيد الحذف عبر `DELETE /products/{id}` (مشروط بصلاحية `products.delete`).  
   *(يمنع الكنترولر حذف المنتج إذا كانت له حركات مخزنية سابقة مسجلة).*
4. **زر تبديل الحالة نشط/معطل (Toggle Active):**  
   - معروض في العمود المجاور لعمود الخيارات (عمود الحالة)، ويرسل طلب `POST /products/{id}/toggle-active` لتغيير حالة التفعيل فورياً دون فتح نموذج.

> **ملاحظة فجوة:** في المرجع [`docs/screens/products.md#1`](file:///d:/laravel%20projects/ERP_Accounting/docs/screens/products.md#L19)، كان زر "خيار" عبارة عن قائمة منسدلة تحتوي 9 خيارات (الملصقات، فحص، تعديل، حذف، إضافة أو تحرير المخزون الافتتاحي، سجل مخزون المنتج، أسعار الوحدات، إضافة أو تعديل مجموعة الأسعار، منتج مكرر). الموجود منها بالكود الفعلي هو (فحص = عرض، تعديل، حذف)، بينما بقية الخيارات الـ 6 غير موجودة في الصف.

---

## 5. جدول المقارنة مع المرجع: docs/screens/products.md

يسرد هذا الجدول كل عنصر ورد في المرجع [`docs/screens/products.md`](file:///d:/laravel%20projects/ERP_Accounting/docs/screens/products.md) وحالته الحالية في الكود الفعلي (موجود / غير موجود):

| عنصر المرجع | الحالة في الكود الفعلي | تفصيل وملاحظات الكود الفعلي |
| :--- | :---: | :--- |
| **1. شاشة جميع المنتجات** | | |
| مربع اختيار Checkbox للاختيار المتعدد بالجدول | **غير موجود** | الجدول لا يحوي خانة Checkbox لتحديد عدة منتجات دفعة واحدة. |
| صورة المنتج بالجدول | **موجود** | معروضة كأول عمود في [`Index.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Index.jsx#L438). |
| زر منسدل "خيار" يضم 9 خيارات | **غير موجود** | استُبدل بثلاثة أزرار منفردة سريعة في الصف (عرض، تعديل، حذف). |
| خيار "الملصقات" بصف المنتج | **غير موجود** | غير موجود في صف الجدول. |
| خيار "فحص" بصف المنتج | **موجود** | متوفر كزر "عرض التفاصيل" (Eye icon). |
| خيار "تعديل" بصف المنتج | **موجود** | متوفر كزر "تعديل المنتج" (Edit icon). |
| خيار "حذف" بصف المنتج | **موجود** | متوفر كزر "حذف" مع نافذة تأكيد. |
| خيار "إضافة أو تحرير المخزون الافتتاحي" بصف المنتج | **غير موجود** | غير متاح كإجراء مباشر من صف المنتج. |
| خيار "سجل مخزون المنتج" بصف المنتج | **غير موجود** | غير متاح في الصف (يظهر فقط داخل شاشة Show). |
| خيار "أسعار الوحدات" بصف المنتج | **غير موجود** | غير موجود بصف المنتج. |
| خيار "إضافة أو تعديل مجموعة الأسعار" بصف المنتج | **غير موجود** | غير متاح في الصف. |
| خيار "منتج مكرر (Duplicate)" بصف المنتج | **غير موجود** | خاصية نسخ وتكرار المنتج غير مبنية. |
| عمود المنتج (الاسم) | **موجود** | موجود وقابل للفرز. |
| عمود الفرع بالجدول | **غير موجود** | غير معروض كعمود (الفلترة تعتمد مستودعات الفرع الحالي). |
| عمود سعر شراء الوحدة | **موجود** | معروض وقابل للفرز بالريال السعودي. |
| عمود سعر البيع | **موجود** | معروض وقابل للفرز بالريال السعودي. |
| عمود المخزون الحالي | **موجود** | معروض مع تمييز حالة النقص وشارات حد الطلب. |
| عمود نوع المنتج كعمود مستقل | **غير موجود** | معروض كنص وصفي فرعي تحت اسم المنتج وليس كعمود مستقل. |
| عمود الصنف | **موجود** | معروض (`category.name`). |
| عمود العلامة التجارية | **موجود** | معروض (`brand.name`). |
| عمود الضريبة بالجدول | **غير موجود** | غير معروض في الجدول الرئيسي. |
| عمود SKU | **موجود** | معروض وقابل للفرز. |
| عمود باركوود | **موجود** | معروض بالجدول. |
| عمود item no | **غير موجود** | غير موجود بالجدول ولا بالموديل. |
| عمود كود المورد | **غير موجود** | غير موجود بالجدول ولا بالموديل. |
| قسم التصفية والفلترة القابل للطي | **موجود** | متوفر بأزرار تصفية متقدمة. |
| حقل بحث عن منتج (اسم / SKU / باركود) | **موجود** | متوفر في شريط البحث وشاشة الاستعلام السريع. |
| حقل بحث ... أعلى اليسار | **موجود** | مدمج في شريط البحث الموحد. |
| قائمة منسدلة عرض إدخالات (Per Page) | **موجود** | تدعم 25، 50، 100. |
| زر تصدير Excel تنفيذي | **غير موجود** | الأيقونة موجودة كعنصر واجهة معطل (`disabled opacity-50`). |
| زر + إضافة منتج | **موجود** | ينقل إلى `/products/create`. |
| زر شاشة استعلامات سريعة | **موجود** | نافذة منبثقة تفاعلية فورية للباركود والسيريال. |
| أزرار تصدير CSV / طباعة / رؤية الأعمدة | **غير موجود** | عناصر شكلية معطلة تقنياً (`disabled`). |
| تبويبات: جميع المنتجات / تقرير المخزون | **غير موجود** | شاشات الجرد تتبع موديول المخازن وليست تبويبات هنا. |
| **2. منتج جديد - الجزء العلوي** | | |
| اسم المنتج (التعيين)* | **موجود** | حقل إلزامي في [`Create.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Create.jsx#L170). |
| رمز SKU | **موجود** | حقل إلزامي مع زر توليد تلقائي. |
| كود السلعة الضريبي (egscode) | **غير موجود** | غير موجود بجدول products ولا بالواجهة. |
| نوع الباركوود (Code 128 وغيره) | **غير موجود** | لا يوجد حقل لتحديد الترميز (System uses standard text). |
| الوحدة الأساسية* | **موجود** | قائمة منسدلة إلزامية. |
| زر + للإضافة السريعة للوحدة | **غير موجود** | لا يوجد نافذة منبثقة سريعة بجانب حقل الوحدة. |
| الوحدات الفرعية ذات الصلة | **غير موجود** | غير معروضة بالواجهة للمنتج. |
| العلامة التجارية | **موجود** | قائمة منسدلة اختيارية. |
| الصنف الفرعي كقائمة مستقلة | **غير موجود** | تتوفر قائمة واحدة مدمجة للأصناف. |
| التصنيفات المتعددة | **غير موجود** | المنتج يرتبط بصنف واحد فقط (`category_id`). |
| الصنف | **موجود** | قائمة منسدلة لاختيار الصنف. |
| إدارة المخزون؟ (Checkbox) | **غير موجود** | يُفهم من نوع المنتج (خدمة/سلعة) ولا يوجد Checkbox صريح. |
| تنبيه الكمية (حد الطلب) | **موجود** | حقل رقمي (`reorder_level`). |
| فروع النشاط (تحديد فروع المنتج) | **غير موجود** | لا يوجد ربط متعدد للفروع للمنتج. |
| سنة الصنع | **غير موجود** | غير موجود بقاعدة البيانات ولا بالواجهة. |
| وصف المنتج كمحرر نصوص متقدم (TinyMCE) | **غير موجود** | متوفر كـ `textarea` عادي غير منسق. |
| صورة المنتج | **موجود** | رفع ملف وحفظه في التخزين العام. |
| كتيب المنتج (ملف PDF/doc) | **غير موجود** | لا يوجد حقل لرفع دليل الاستخدام / البروشور. |
| **3. منتج جديد - الجزء السفلي والأسعار** | | |
| تفاصيل الرف (مواقع الرف للمخازن) | **غير موجود** | غير موجود بجدول مستقل ولا بواجهة المنتج. |
| وزن المنتج | **غير موجود** | غير موجود بجدول المنتجات ولا بالواجهة. |
| حقل وان: | **غير موجود** | تم استبعاده لأنه خطأ بالمرجع الأصلي. |
| باركود المنتج | **موجود** | متوفر كحقل مستقل. |
| item no | **غير موجود** | غير موجود بالجدول ولا بالواجهة. |
| كود المورد | **غير موجود** | غير موجود بالجدول ولا بالواجهة. |
| وقت التحضير بالدقائق | **غير موجود** | غير موجود بالجدول ولا بالواجهة. |
| الضريبة المطبقة | **موجود** | قائمة منسدلة لاختيار الضريبة. |
| نوع ضريبة المبيعات (باستثناء / شامل) | **غير موجود** | غير معرف لتحديد احتساب الضريبة بالسعر. |
| نوع المنتج (فردي / متغير / خدمة) | **موجود** | بطاقات تفاعلية واضحة. |
| سعر الشراء غير شامل الضريبة | **موجود** | متوفر كـ `cost_price` دون تفريع ثنائي. |
| سعر الشراء شامل الضريبة | **غير موجود** | لا يوجد حقل موازٍ يحسب التكلفة شاملة الضريبة. |
| x الهامش (%) | **موجود** | يحسب سعر البيع تلقائياً من التكلفة. |
| سعر البيع استبعاد الضريبة | **موجود** | متوفر كـ `selling_price`. |
| رفع صورة لكل تباين في جدول الأسعار | **غير موجود** | نموذج الواجهة لا يحوي حقل رفع صورة للتباين الفردي. |
| زر حفظ | **موجود** | متوفر بالواجهة. |
| زر حفظ وإضافة آخر | **موجود** | متوفر ويعيد فتح النموذج. |
| زر احفظ وأضف مخزون الإفتاح | **موجود** | متوفر وينقل لإنشاء رصيد افتتاحي. |
| زر حفظ وإضافة أسعار البيع للمجموعة | **غير موجود** | أسعار المجموعات معروضة بنفس النموذج كحقول مباشرة. |
| **4. تحديث سعر المنتج** | | |
| شاشة ونموذج استيراد تحديث الأسعار | **غير موجود** | المسار مجرد `ModuleView` شكلي معطل. |
| زر تصدير أسعار المنتجات | **غير موجود** | غير مبني. |
| رفع ملف التحديث وقسم التعليمات | **غير موجود** | غير مبني. |
| **5. طباعة الملصقات** | | |
| شاشة ونموذج طباعة الملصقات والباركود | **غير موجود** | المسار مجرد `ModuleView` شكلي معطل. |
| تحديد حقول ومعلومات الملصق وأحجام الخطوط | **غير موجود** | غير مبني. |
| جدول اختيار المنتجات والكميات للملصقات | **غير موجود** | غير مبني. |
| **6. التباينات (قوالب التباين)** | | |
| جدول قوالب التباينات (الاسم والقيم) | **موجود** | مبني في [`Variations.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Variations.jsx). |
| زر + إضافة قالب تباين | **موجود** | نافذة منبثقة تفاعلية لإضافة القالب وقيمه. |
| زر تعديل قالب التباين | **موجود** | نافذة منبثقة لتعديل الاسم وقيم التباين. |
| زر حذف قالب التباين | **موجود** | متوفر مع حماية ضد القوالب المرتبطة بمنتجات. |
| **7-9. استيراد المنتجات (الجزء 1 و2 و3)** | | |
| نموذج رفع ملف استيراد المنتجات | **غير موجود** | المسار مجرد `ModuleView` شكلي. |
| نموذج استيراد بالسيريال نمبر | **غير موجود** | غير مبني في صفحة الاستيراد. |
| جدول تعليمات وقوالب الأعمدة (43 عموداً) | **غير موجود** | غير مبني. |
| زر تنزيل القالب CSV | **غير موجود** | غير مبني. |
| **10. استيراد المخزون الافتتاحي** | | |
| نموذج رفع ملف استيراد بضاعة أول المدة | **غير موجود** | المسار مجرد `ModuleView` شكلي. |
| جدول تعليمات استيراد المخزون وتنزيل القالب | **غير موجود** | غير مبني. |
| **11. أضف بضاعة أول المدة** | | |
| شاشة إدخال بضاعة أول المدة | **موجود** | مبنية بالكامل في [`Inventory/OpeningStock/Create.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Inventory/OpeningStock/Create.jsx). |
| جدول أصناف البضاعة والتكلفة والسيريال | **موجود** | يدعم الأصناف العادية والتباينات والسيريالات. |
| الرقم المرجعي والتاريخ والفرع | **موجود** | التاريخ والمستودع والفرع مدعومة. |
| زر استيراد المنتجات إلى السند | **غير موجود** | السند يعتمد البحث والإضافة اليدوية للأصناف. |
| **12-13. مجموعة أسعار البيع** | | |
| جدول مجموعات أسعار البيع (اسم، وصف) | **موجود** | مبني في [`SellingPriceGroups.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/SellingPriceGroups.jsx). |
| زر + إضافة مجموعة (نافذة منبثقة) | **موجود** | نافذة منبثقة (Modal) لإدخال الاسم والوصف. |
| تعديل وحذف مجموعة الأسعار | **موجود** | متوفر مع حماية من حذف المجموعات المستخدمة. |
| زر تفعيل / تعطيل المجموعة | **موجود** | متوفر بتبديل الحالة فورياً. |

---

## 6. ملفات المنتجات التي تغيّرت منذ آخر Commit

بفحص شجرة Git عبر `git status` و `git diff` بالنسبة لآخر Commit (`HEAD`)، الملفات المتعلقة بموديول المنتجات هي:

### أ) ملفات معدّلة (Modified):
1. [`routes/web.php`](file:///d:/laravel%20projects/ERP_Accounting/routes/web.php): إضافة مسارات قوالب التباين (`/products/variations`) ومجموعات أسعار البيع (`/products/selling-price-groups`) وتوجيه المخزون الافتتاحي.
2. [`docs/DB_SCHEMA.md`](file:///d:/laravel%20projects/ERP_Accounting/docs/DB_SCHEMA.md): توثيق جداول `variation_templates` و `variation_template_values`.
3. [`docs/PROGRESS.md`](file:///d:/laravel%20projects/ERP_Accounting/docs/PROGRESS.md): تحديث حالة حزمة الدفعة الثانية من موديول المنتجات.
4. [`docs/screens/products-gap.md`](file:///d:/laravel%20projects/ERP_Accounting/docs/screens/products-gap.md): تحديث حالة الفجوات لشاشتي التباينات ومجموعات الأسعار.

### ب) ملفات جديدة غير متتبعة (Untracked New Files) تابعة للمنتجات:
5. [`app/Http/Controllers/VariationTemplateController.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Http/Controllers/VariationTemplateController.php): الكنترولر الكامل لإدارة قوالب التباين.
6. [`app/Models/VariationTemplate.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/VariationTemplate.php): موديل قوالب التباين.
7. [`app/Models/VariationTemplateValue.php`](file:///d:/laravel%20projects/ERP_Accounting/app/Models/VariationTemplateValue.php): موديل قيم قوالب التباين.
8. [`database/migrations/2026_10_26_010001_create_variation_templates_tables.php`](file:///d:/laravel%20projects/ERP_Accounting/database/migrations/2026_10_26_010001_create_variation_templates_tables.php): هجرة إنشاء جدولي قوالب التباين وقيمها.
9. [`database/factories/VariationTemplateFactory.php`](file:///d:/laravel%20projects/ERP_Accounting/database/factories/VariationTemplateFactory.php): مصنع بيانات قوالب التباين.
10. [`database/factories/VariationTemplateValueFactory.php`](file:///d:/laravel%20projects/ERP_Accounting/database/factories/VariationTemplateValueFactory.php): مصنع بيانات قيم التباين.
11. [`resources/js/Pages/Products/SellingPriceGroups.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/SellingPriceGroups.jsx): واجهة React الكاملة لإدارة مجموعات أسعار البيع.
12. [`resources/js/Pages/Products/Variations.jsx`](file:///d:/laravel%20projects/ERP_Accounting/resources/js/Pages/Products/Variations.jsx): واجهة React الكاملة لإدارة قوالب التباينات وقيمها.
13. [`tests/Feature/PhaseB1/SellingPriceGroupTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseB1/SellingPriceGroupTest.php): اختبارات ميزة مجموعات أسعار البيع (18 اختباراً).
14. [`tests/Feature/PhaseB1/VariationTemplateTest.php`](file:///d:/laravel%20projects/ERP_Accounting/tests/Feature/PhaseB1/VariationTemplateTest.php): اختبارات ميزة قوالب التباينات وقيمها (19 اختباراً).

---

## 7. ملحق تدقيق وإصلاحات المنتجات (2026-11-29)

تمت مراجعة الموديول وإصلاح 7 مشاكل مؤكدة (3 بمستوى P0 و4 بمستوى P1) وإضافة 7 اختبارات Feature جديدة للتحقق منها:

| الأولوية | المشكلة | الملف | الحل |
| :-: | :--- | :--- | :--- |
| P0 | تصفير حسابات المحاسبة عند التعديل إذا غابت من الطلب | `app/Http/Controllers/ProductController.php` | الإبقاء على القيمة الحالية للمنتج (`?? $product->...`) |
| P0 | حذف تباينات مرتبطة بحركات مخزون أو فواتير أو سيريالات عند التعديل | `app/Http/Controllers/ProductController.php` | فحص الارتباطات قبل الحذف وإرجاع 422 |
| P0 | فحص الحذف في `destroy` لم يشمل `serials` وخطوط البيع والشراء والتسويات | `app/Http/Controllers/ProductController.php` | توسيع فحص الارتباطات ليشمل جميع الجداول المرتبطة |
| P1 | عمود سعر المجموعة في `exportPrices` يقرأ `$pgp->selling_price` غير الموجود | `app/Http/Controllers/ProductImportController.php` | تصحيحه إلى `$pgp->price` |
| P1 | غياب فحص فرادة `variations.*.sku` عند تعديل المنتج | `app/Http/Requests/UpdateProductRequest.php` | إضافة `distinct` وفحص DB في `withValidator` |
| P1 | `show()` يعرض أرصدة ومواقع رفوف كل الفروع بلا عزل | `app/Http/Controllers/ProductController.php` | تقييد `stockBalances` و `rackLocations` و `serials` بفرع المستخدم |
| P1 | `quickQuery()` يبحث في سيريالات كل الفروع بلا عزل | `app/Http/Controllers/ProductController.php` | تقييد استعلام `ProductSerial` بمستودعات فرع المستخدم |
| P1 | غياب التحقق الخادمي من `min_selling_price <= selling_price` | `app/Http/Requests/StoreProductRequest.php`, `UpdateProductRequest.php` | إضافة فحص في `withValidator` يمنع تجاوز الحد الأدنى لسعر البيع |
| P1 | تجاوز فحص الصلاحيات عبر `hasRole('admin')` و`مدير النظام` | `app/Http/Controllers/SellingPriceGroupController.php` | إزالة فحص الأدوار والاقتصار على الصلاحيات الصرفة (`can()`) |
