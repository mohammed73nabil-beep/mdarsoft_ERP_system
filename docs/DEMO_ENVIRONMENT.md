# بيئة البيانات التجريبية (Demo Environment)

> **تاريخ الإنشاء:** 2026-12-08
> **تنبيه أمني:** هذه البيانات مخصصة لبيئات التطوير والاختبار (`local` / `testing`) فقط، ويُحظر تشغيلها في بيئة الإنتاج.

---

## 1. أمر التشغيل وإعادة التهيئة الآمنة

لتشغيل البيانات التجريبية بأمان دون حذف أو تعديل البيانات الحالية (يعتمد على `firstOrCreate`):

```bash
php artisan db:seed --class="Database\Seeders\Demo\DemoEnvironmentSeeder"
```

---

## 2. الشركة التجريبية

- **الاسم:** شركة النخبة للاتصالات والتقنية
- **الفروع:** الفرع الرئيسي - الرياض (`ELITE-MAIN`)، فرع جدة (`ELITE-JED`)
- **المخازن:** المخزن الرئيسي - الرياض (`WH-ELITE-MAIN`)، مخزن فرع جدة (`WH-ELITE-JED`)
- **العملة:** الريال السعودي (`SAR`) فقط وفق `ADR-13`
- **السنة المالية:** السنة المالية 2026 (مفتوحة)
- **الخزينة والبنك:** خزينة النخبة الرئيسية + حساب مصرف الراجحي التجريبي

---

## 3. حسابات الدخول التجريبية

كلمة المرور الموحدة لجميع الحسابات التجريبية (للتطوير فقط — يجب تغييرها قبل أي نشر): **`Demo@123456`**

| البريد الإلكتروني | الدور (Spatie Role) |
|---|---|
| `demo.admin@elite-tech.local` | مدير النظام |
| `demo.manager@elite-tech.local` | مدير الشركة |
| `demo.accountant@elite-tech.local` | محاسب |
| `demo.sales@elite-tech.local` | موظف مبيعات |
| `demo.cashier@elite-tech.local` | كاشير |
| `demo.storekeeper@elite-tech.local` | أمين مخزن |
| `demo.purchaser@elite-tech.local` | مسؤول مشتريات |

---

## 4. ملخص السجلات المنشأة

- **العملاء:** 20 عميلاً تجريبياً (`DEMO-CUS-001` إلى `DEMO-CUS-020`) — مزيج بين نقدي وآجل بحدود ائتمانية متنوعة.
- **الموردون:** 10 موردين تجريبيين (`DEMO-SUP-001` إلى `DEMO-SUP-010`) — بشروط سداد مختلفة.
- **المنتجات:** 40 صنفاً (`DEMO-SKU-001` إلى `DEMO-SKU-040`) موزعة على 9 فئات و5 علامات تجارية (12 صنفاً بتتبع السيريال/IMEI و28 صنفاً بالكمية).
- **المخزون والأرصدة الافتتاحية:** تم ترحيلها عبر `OpeningStockService::post()` لضمان تحديث `stock_balances` و `stock_movements` والقيود المحاسبية تلقائياً، مع 24 رقم IMEI/سيريال وهمي فريد (`359000000000001`..`24`).


---

## 5. نتائج المراجعة النهائية والاعتماد

- **اختبار إعادة التشغيل (Idempotency):** تم تشغيل `DemoEnvironmentSeeder` مرة ثانية بنجاح (`exit code 0`) دون تكرار أي سجل:
  - Demo Users: **7**
  - Demo Customers: **20**
  - Demo Suppliers: **10**
  - Demo Products: **40**
  - Demo Serials (IMEI): **24**
  - Demo OpeningStocks: **1** (مرحّل عبر `OpeningStockService::post()`)
- **الأخطاء السابقة وأسبابها:**
  1. `Unknown column 'short_name'` في `units` و `Unknown column 'duration'` في `warranties` — تم تصحيحها باستخدام السجلات الموجودة (`Unit::first()`, `Warranty::first()`).
  2. `Unknown column 'reference_no'` و `opening_date` و `Field 'date' / 'created_by' doesn't have a default value` في `opening_stocks` — تم تصحيحها بمطابقة أعمدة الجدول الفعلية (`date`, `created_by`, `notes`).
- **خارج نطاق البيانات التجريبية الحالية:** فواتير المبيعات والمشتريات والقيود التلقائية الناتجة عنها (يمكن إنشاؤها الآن مباشرة من واجهات النظام باستخدام الحسابات والمنتجات والأرصدة التجريبية).
