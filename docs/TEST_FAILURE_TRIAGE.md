# تحليل وتصنيف الاختبارات الفاشلة (Test Failure Triage)

> **تاريخ التحليل:** 2026-12-10
> **المصدر:** مخرجات التشغيل الفعلي `php artisan test` (`699 Passed`, `30 Failed`, `0 Skipped`, `5464 Assertions`).
> **الحالة:** تحليل فقط — لم يتم تعديل أي ملف.

---

## ملخص المشكلات الفريدة (7 مشكلات فريدة تغطي 30 اختباراً فاشلاً)

| # | المشكلة الفريدة | عدد الاختبارات المتأثرة | التصنيف | الأولوية |
|---|---|---|---|---|
| **1** | عدم تطابق اسم العلاقة في `PurchaseReturn` (`originalPurchase` مقابل `purchaseOrder`) و `SaleReturn` (`originalSale` مقابل `saleOrder`) | **22 اختباراً** | Production Bug | **P0** |
| **2** | تغير عدد/ترتيب/تكرار عناصر `menu.config.js` عن الـ23 وحدة الأصلية | **3 اختبارات** (`MenuNavigationTest`) | Design Mismatch / Test Bug | **P2** |
| **3** | صلاحيات في قاعدة البيانات بدون تسميات عربية في `permissionLabels.json` | **1 اختبار** (`AuditScreenshotFixesTest`) | Production Bug | **P2** |
| **4** | فشل `EmailReportsUiAuditFixesTest::module pages open without 500 and smtp status hides password` | **1 اختبار** | Unverified / Production Bug | **P1** |
| **5** | فشل `ChartOfAccountsScreenTest::index loads full five level tree with four decimal rollup` | **1 اختبار** | Unverified / Production Bug | **P1** |
| **6** | فشل `UsersAndSettingsScreensTest::settings business screen and update` | **1 اختبار** | Design Mismatch (تحديث `Business.jsx` في Phase 1C) | **P2** |
| **7** | فشل `SaleOrderTest::sale order insufficient stock exception inertia and json responses` | **1 اختبار** | Design Mismatch (التقاط `InvalidArgumentException` في `SaleController@store`) | **P2** |

---

## تفاصيل المشكلات والحلول المقترحة

### المشكلة #1: `RelationNotFoundException` في `PurchaseReturn` و `SaleReturn` (P0 — Production Bug)
- **الاختبارات المتأثرة (22):** `InventoryIntegrationTest` (2)، `PurchaseAllRemainingScreensTest` (1)، `PurchaseLandedCostTest` (1)، `PurchaseOrderTest` (5)، `PurchaseScreensTest` (1)، `SaleOrderTest` (3)، `SaleScreensTest` (1)، `AccountingInvariantTest` (2)، `ReturnJournalTest` (6).
- **السبب الجذري:** `PurchaseReturn` يعرّف العلاقة `originalPurchase(): BelongsTo` ولا يعرّف `purchaseOrder()`، و `SaleReturn` يعرّف `originalSale(): BelongsTo` ولا يعرّف `saleOrder()`.
- **الأثر:** تعطل دورة مرتجعات المبيعات والمشتريات وقيودها المحاسبية.
- **الحل المقترح:** إضافة alias للعلاقتين `purchaseOrder()` في `PurchaseReturn` (تشير إلى `originalPurchase()`) و `saleOrder()` في `SaleReturn` (تشير إلى `originalSale()`).

### المشكلة #2: `MenuNavigationTest` (P2)
- **الاختبارات المتأثرة (3):** `menu config has exact 23 top level modules in original order`, `no duplicate keys and no duplicate hrefs`, `menu permission filtering logic`.
- **الحل المقترح:** مراجعة `menu.config.js` والتأكد من تطابق العناصر الـ23 الأصلية وعدم تكرار `href`.

### المشكلة #3: `AuditScreenshotFixesTest` (P2)
- **الاختبار المتأثر:** `all permissions in database have arabic labels in central file`.
- **الحل المقترح:** إضافة التسميات العربية لجميع الصلاحيات الجديدة في `resources/js/config/permissionLabels.json`.

### المشكلة #4 و #5: `EmailReportsUiAuditFixesTest` و `ChartOfAccountsScreenTest` (P1)
- **الحل المقترح:** فحص سبب الفشل في كل منهما ومعالجته بشكل مستقل.

### المشكلة #6: `UsersAndSettingsScreensTest` (P2)
- **السبب:** تحديث `SettingsController::updateBusiness` ليتطلب حقولاً إضافية (`currency_symbol_placement`, `time_zone`, إلخ) في Phase 1C.
- **الحل المقترح:** جعل الحقول الإضافية اختيارية بقيم افتراضية في `updateBusiness` للحفاظ على التوافق الخلفي.

### المشكلة #7: `SaleOrderTest::sale order insufficient stock exception inertia and json responses` (P2)
- **السبب:** التعديل في `SaleController::store()` الذي يلتقط `InvalidArgumentException` ويرجع `back()->withErrors(...)` بينما الاختبار يتوقع استجابة JSON عند `expectsJson()`.
- **الحل المقترح:** التحقق من `$request->expectsJson()` داخل `catch` لإرجاع `response()->json(['message' => $e->getMessage()], 422)` لطلبات JSON، و `back()->withErrors(...)` لطلبات Inertia.

---

## ترتيب الإصلاح الموصى به
1. **أولاً (P0):** إصلاح `PurchaseReturn::purchaseOrder()` و `SaleReturn::saleOrder()` (يحل 22 اختباراً فوراً).
2. **ثانياً (P1):** فحص وإصلاح `EmailReportsUiAuditFixesTest` و `ChartOfAccountsScreenTest`.
3. **ثالثاً (P2):** إصلاح `SaleController@store` لطلبات JSON، وتوافق `SettingsController@updateBusiness`، وتحديث `permissionLabels.json` و `menu.config.js`.
