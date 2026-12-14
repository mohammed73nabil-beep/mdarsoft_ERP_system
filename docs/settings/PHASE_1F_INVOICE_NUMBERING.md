# Phase 1F — Invoice Numbering Settings (الشاشة 4)

> **تاريخ الإنجاز:** 2026-12-08
> **النطاق:** تنفيذ شاشة إعدادات ترقيم الفواتير والمستندات (الشاشة 4) مباشرة على جدول `document_sequences` و `DocumentSequenceService` دون إنشاء جدول `invoice_schemes` موازٍ.

---

## 1. نتيجة التحليل المعماري والقرار المتخذ

- تعتمد البنية الحالية على `document_sequences` بمفتاح فريد `UNIQUE(branch_id, fiscal_year_id, doc_type)` و `DocumentSequenceService::getNextNumber()` مع `lockForUpdate()`.
- **القرار:** إعادة استخدام `document_sequences` مباشرة لإدارة `prefix`, `last_number`, `padding` لكل `(branch_id, fiscal_year_id, doc_type)` مع منع تقليل `last_number` أو حذف تسلسل مستخدم (`last_number > 0`).
- **المؤجل:** تبويب «تصميمات الفواتير» (الشاشة 5) مؤجل للمرحلة التالية، وميزة تعدد النماذج لنفس نوع المستند في نفس الفرع مؤجلة لأنها تخالف `ADR-08` والمفتاح الفريد الحالي.

---

## 2. الملفات المنشأة والمعدلة

- `routes/web.php` (استبدال Placeholder `/settings/invoices` بمسارات `GET`, `POST`, `PUT`, `DELETE`)
- `app/Http/Controllers/SettingsController.php` (إضافة `invoices`, `storeInvoiceSequence`, `updateInvoiceSequence`, `destroyInvoiceSequence`)
- `resources/js/Pages/Settings/Invoices.jsx` (جديد)
- `tests/Feature/InvoiceNumberingSettingsTest.php` (جديد — 3 اختبارات، 11 تأكيداً)

---

## 3. نتائج الاختبارات والبناء

- `php artisan test tests/Feature/InvoiceNumberingSettingsTest.php` → **`3 passed (11 assertions)`**
- `npm run build` → **Command exited with code 0**
