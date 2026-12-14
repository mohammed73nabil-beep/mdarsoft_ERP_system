# Phase 1E — إعدادات الفاتورة الخاصة بالفرع (الشاشة 3)

> **تاريخ الإنجاز:** 2026-12-08
> **النطاق:** تنفيذ الشاشة رقم 3 (إعدادات موقع الشركة — إعدادات الفاتورة الخاصة بالفرع) عبر جدول مستقل `branch_invoice_settings` (ADR-63).

---

## 1. الملفات المنشأة والمعدلة

- `docs/DB_SCHEMA.md` (تحديث: إضافة جدول `branch_invoice_settings`)
- `docs/DECISIONS.md` (تحديث: إضافة `ADR-63`)
- `database/migrations/2026_12_08_000001_create_branch_invoice_settings_table.php` (جديد)
- `app/Models/BranchInvoiceSetting.php` (جديد)
- `routes/web.php` (إضافة `GET` و `PUT` لـ `/settings/branches/{branch}/invoice-settings`)
- `app/Http/Controllers/SettingsController.php` (إضافة `branchInvoiceSettings` و `updateBranchInvoiceSettings`)
- `resources/js/Pages/Settings/BranchInvoiceSettings.jsx` (جديد)
- `resources/js/Pages/Settings/Branches.jsx` (تفعيل زر «إعدادات» للانتقال إلى صفحة إعدادات الفرع)
- `tests/Feature/BranchInvoiceSettingsTest.php` (جديد — 5 اختبارات، 29 تأكيداً)

---

## 2. مخطط قاعدة البيانات الجديد (`branch_invoice_settings`)

- `id` (`BIGINT UNSIGNED PK`)
- `branch_id` (`BIGINT UNSIGNED UNIQUE FK -> branches.id ON DELETE CASCADE`)
- `printer_type` (`VARCHAR(50) DEFAULT 'browser'`)
- `auto_print` (`BOOLEAN DEFAULT false`)
- `sale_invoice_layout` (`VARCHAR(100) DEFAULT 'default'`)
- `pos_invoice_layout` (`VARCHAR(100) DEFAULT 'default'`)
- `created_at`, `updated_at`

---

## 3. المسارات والصلاحيات

- `GET /settings/branches/{branch}/invoice-settings` (`settings.branches.invoice_settings`) — صلاحية `branches.view` أو `settings.branches.view`
- `PUT /settings/branches/{branch}/invoice-settings` (`settings.branches.invoice_settings.update`) — صلاحية `branches.edit`

---

## 4. نتائج الاختبارات والبناء

- `php artisan migrate` → `2026_12_08_000001_create_branch_invoice_settings_table ... 208.46ms DONE`
- `php artisan test tests/Feature/BranchInvoiceSettingsTest.php` → **`5 passed (29 assertions)`**
- `npm run build` → **Command exited with code 0**

---

## 5. الاعتماديات المؤجلة

- خيارات قوالب الفواتير الإضافية والطابعات الشبكية معطلة حالياً حتى تنفيذ مرحلتي قوالب الفواتير (الشاشة 5) وطابعات الإيصالات (الشاشة 9).
