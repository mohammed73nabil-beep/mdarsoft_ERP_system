# Phase 1C — Business General Settings (تبويب النشاط)

> **تاريخ الإنجاز:** 2026-12-07
> **النطاق:** تنفيذ تبويب «النشاط» (الشاشة 12) في إعدادات الشركة باستخدام `SettingsService` و `businesses` و `fiscal_years`.

---

## 1. الملفات المعدلة والمنشأة

- `app/Http/Controllers/SettingsController.php` (تحديث `business` و `updateBusiness`)
- `resources/js/Pages/Settings/Business.jsx` (تحديث الواجهة لتشمل التبويبات الرأسية وحقول تبويب «النشاط» الـ19)
- `tests/Feature/BusinessGeneralSettingsTest.php` (جديد — 5 اختبارات، 26 تأكيداً)

---

## 2. الوظائف المنفذة وتوزيع التخزين

- **في جدول `businesses`:** `name`, `decimal_places`, `logo` (مع رفع الشعار إلى `storage/app/public/logos` وحذف الشعار القديم عند الاستبدال).
- **في `SettingsService` (`group = 'business'`):** `start_date`, `default_profit_percent`, `currency_symbol_placement`, `time_zone`, `fy_start_month`, `transaction_edit_days`, `date_format`, `time_format`, `quantity_precision`, `enable_cost_center_contacts`, `search_product_start_with`, `statement_note`.
- **حقول للقراءة فقط / مقفلة التزاماً بالقرارات المعمارية:**
  - **العملة:** مقفلة على `SAR` (الريال السعودي فقط وفق `ADR-13`).
  - **طريقة المحاسبة:** مقفلة على `FIFO` (السياسة المعتمدة للمخزون والمحاسبة).
  - **تاريخ بداية ونهاية الفترة المالية:** تُقرأ مباشرة من `fiscal_years` دون إنشاء نظام فترات موازٍ.

---

## 3. نتائج الاختبارات والبناء

- `php artisan test tests/Feature/BusinessGeneralSettingsTest.php` → **`5 passed (26 assertions)`**.
- `npm run build` → **Command exited with code 0**.
