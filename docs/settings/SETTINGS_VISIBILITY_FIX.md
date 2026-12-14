# Settings Visibility Fix Report

> **تاريخ الإصلاح:** 2026-12-08

---

## 1. السبب الحقيقي لعدم ظهور الشاشات في الواجهة

على الرغم من وجود المسارات الخلفية وجداول قاعدة البيانات، لم تظهر الشاشات الجديدة في الواجهة بسبب 3 ثغرات في مكونات React:
1. في `resources/js/Pages/Settings/Business.jsx`: كانت التبويبات الـ14 الجديدة (`tax`, `product`, `contact`, `sale`, `pos`, `purchases`, `payment`, `dashboard`, `system`, `prefixes`, `email`, `sms`, `reward_points`, `custom_labels`) معطلة (`active: false`) وبشارة `قريباً` دون نماذج فعلية.
2. في `resources/js/Pages/Settings/Invoices.jsx`: كان تبويب «تصميمات الفواتير (قوالب الطباعة)» معطلاً بشارة `(قريباً)` ولم يرتبط ببيانات `layouts`.
3. في `resources/js/Pages/Settings/TaxRates.jsx`: لم يكن قسم «مجموعات الضرائب» (`taxGroups`) مضافاً في الواجهة.

*(أما صلاحيات القائمة الجانبية `settings.*` في `menu.config.js` فهي موجودة فعلياً في قاعدة البيانات).*

---

## 2. الملفات التي تم تعديلها

- `resources/js/Pages/Settings/Business.jsx` — تفعيل التبويبات الـ14 وبناء `GroupTabForm` وربطها بـ `PUT /settings/business/group/{group}` و `POST /settings/business/test-email`.
- `resources/js/Pages/Settings/Invoices.jsx` — تفعيل تبويب «تصميمات الفواتير (قوالب الطباعة)» مع جدول ونافذة إضافة/تعديل/حذف `invoice_layouts`.
- `resources/js/Pages/Settings/TaxRates.jsx` — إضافة جدول «مجموعات الضرائب» ونافذة إضافتها وحذفها.

---

## 3. الشاشات الظاهرة ومسارات الوصول إليها

1. **إعدادات الشركة (15 تبويباً مفعّلاً: الشاشات 12–25، 27):** القائمة الجانبية > إعدادات > إعدادات الشركة (`/settings/business`)
2. **فروع النشاط (الشاشتان 1 و 2):** القائمة الجانبية > إعدادات > فروع النشاط (`/settings/branches`)
3. **إعدادات الفاتورة للفرع (الشاشة 3):** فروع النشاط > زر «إعدادات» (`/settings/branches/{id}/invoice-settings`)
4. **إعدادات الفواتير — الترقيم وقوالب الطباعة (الشاشتان 4 و 5):** القائمة الجانبية > إعدادات > إعدادات الفواتير (`/settings/invoices`)
5. **شركات الشحن (الشاشة 6):** القائمة الجانبية > إعدادات > شركات الشحن (`/settings/shipping-companies`)
6. **إعدادات الباركود (الشاشة 8):** القائمة الجانبية > إعدادات > إعدادات الباركوود (`/settings/barcodes`)
7. **طابعات الإيصالات (الشاشة 9):** القائمة الجانبية > إعدادات > طابعات الإيصالات (`/settings/receipt-printers`)
8. **معدلات ومجموعات الضرائب (الشاشة 10):** القائمة الجانبية > إعدادات > معدلات الضرائب (`/settings/tax-rates`)

---

## 4. نتائج التحقق والاختبارات

- `npm run build` → **Command exited with code 0**
- جميع اختبارات موديول الإعدادات (`SettingsBatchesTest`, `InvoiceNumberingSettingsTest`, `BranchInvoiceSettingsTest`, `BranchManagementTest`, `BusinessGeneralSettingsTest`): **`19 passed (100 assertions)`**.

---

## 5. الشاشات المستثناة / المؤجلة

- الشاشة 7 (العملات وأسعار الصرف — ADR-13)، الشاشة 11 (الاشتراكات)، الشاشة 26 (وحدات النظام)، الشاشة 28 (تصفير البيانات).
