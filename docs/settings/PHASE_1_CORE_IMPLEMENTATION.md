# ERP Settings Module — Phase 1A & 1B: Core Settings Infrastructure

> **تاريخ الإنجاز:** 2026-12-07
> **النطاق:** البنية الأساسية لموديول الإعدادات (`settings` table، `Setting` model، `SettingsService`، والاختبارات) دون واجهات React.

---

## 1. الملفات التي أُنشئت أو عُدلت

### أ. التوثيق
- `docs/DB_SCHEMA.md` (تحديث: إضافة جدول `settings` و ADR-29)
- `docs/DECISIONS.md` (تحديث: إضافة ADR-29)
- `docs/PROGRESS.md` (تحديث: تسجيل بدء Phase 1A & 1B)

### ب. قاعدة البيانات والكود
- `database/migrations/2026_12_07_000010_create_settings_table.php` (جديد)
- `app/Models/Setting.php` (جديد)
- `app/Services/SettingsService.php` (جديد)
- `tests/Feature/SettingsServiceTest.php` (جديد)

---

## 2. بنية جدول `settings` النهائية

- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id ON DELETE CASCADE`)
- `group` (`VARCHAR(100) NOT NULL`)
- `key` (`VARCHAR(150) NOT NULL`)
- `value` (`TEXT NULL` — تخزين JSON للنصوص، الأرقام، القيم المنطقية، والمصفوفات، مع الحفاظ على `null`)
- `created_at`, `updated_at` (`TIMESTAMPS`)
- **الفهرس الفريد:** `UNIQUE(business_id, group, key)` (`settings_business_group_key_unique`)

---

## 3. واجهات `SettingsService` وتوقيعاتها

- `get(int $businessId, string $group, string $key, mixed $default = null): mixed`
- `set(int $businessId, string $group, string $key, mixed $value): void`
- `getGroup(int $businessId, string $group): array`
- `setGroup(int $businessId, string $group, array $values): void`
- `forget(int $businessId, string $group, string $key): void`
- `clearCache(int $businessId, ?string $group = null): void`

---

## 4. عزل المنشآت والكاش

- **عزل المنشآت:** كل عملية تتحقق أولاً من وجود `businessId` في جدول `businesses` (وترمي `ModelNotFoundException` عند عدم وجوده)، وتُقيَّد جميع الاستعلامات بـ `business_id`.
- **الكاش:** يتم التخزين المؤقت لكل مجموعة باستخدام مفتاح معزول: `settings:business:{businessId}:group:{group}` لمدة 3600 ثانية، ويتم إبطال الكاش تلقائياً بعد أي عملية `set` أو `setGroup` أو `forget`.
- **المعاملات (Transactions):** يتم تنفيذ `setGroup` داخل `DB::transaction()` لضمان الذرية (Atomicity).

---

## 5. الاختبارات ونتائجها الفعلية

تم تنفيذ `php artisan test tests/Feature/SettingsServiceTest.php`:
- **النتيجة:** `12 passed (29 assertions)`
- **التغطية:** حفظ واسترجاع النصوص، الأرقام، القيم المنطقية، المصفوفات، التفريق بين `null` و `false` و `0`، إرجاع `default`، عزل المنشآت، عدم تسرب الكاش، إبطال الكاش بعد التعديل والحذف، ذرية `setGroup`، التحقق من المنشأة غير الموجودة، وعدم التأثير على `accounting_settings` و `zatca_settings`.

---

## 6. أوامر التنفيذ والتحقق

1. `php artisan migrate` → `2026_12_07_000010_create_settings_table ... 639.07ms DONE`
2. `php artisan test tests/Feature/SettingsServiceTest.php` → `12 passed (29 assertions)`
3. `npm run build` → `Command exited with code 0`

---

## 7. ملاحظات وقرارات مؤجلة

- لم يتم البدء بواجهات React أو الشاشات 1–28 في هذه الدفعة.
- تظل `accounting_settings` و `zatca_settings` مستقلة كما هي دون تغيير.
