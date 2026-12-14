# التصميم المعماري لقاعدة بيانات ومحرك التقارير البريدية (Email Reports Backend Design)

**تاريخ التصميم:** 2026-12-09  
**البيئة المستهدفة:** PHP `^8.2` | Laravel `^12.0` | MySQL `>= 8.0.1` (`SKIP LOCKED`)  
**الحالة:** تصميم معماري نهائي معتمد تقنياً وجاهز للمرحلة الأولى

---

## 1. الجداول والخدمات الموجودة القابلة لإعادة الاستخدام

| العنصر الموجود | الاستخدام في موديول التقارير البريدية |
|---|---|
| `businesses` و`branches` و`users` | ربط التقرير بالمنشأة (`business_id`) والفرع (`branch_id`) ومنشئ التقرير (`created_by`). |
| `settings` + `SettingsService` | قراءة إعدادات SMTP (`group = 'email'`) والمنطقة الزمنية (`group = 'business'`, `timezone` افتراضياً `Asia/Riyadh`) دون إضافة أعمدة جديدة. |
| `FinancialStatementService` | مصدر جاهز لتقرير **حركة الخزائن والبنوك**. |
| `FinancialReportService` | مصدر جاهز جزئياً لتقرير **الأرباح والخسائر** و**التقرير المالي اليومي**. |
| `BranchScope` / `branches.view_all` | عزل بيانات التقارير وسجلاتها حسب الفرع والصلاحية. |

> **ملاحظة:** لا يتم خلط الموديول مع `notification_templates` ولا استخدام `daily_report_logs` كسجل إرسال.

---

## 2. تصميم قاعدة البيانات المقترح

### أ. جدول `email_reports` (التقارير المجدولة)

| العمود | النوع | القيود / الوصف |
|---|---|---|
| `id` | `bigint unsigned` | PK |
| `business_id` | `bigint unsigned` | FK -> `businesses.id` (`cascadeOnDelete`), مفهرس |
| `branch_id` | `bigint unsigned` | `nullable`, FK -> `branches.id` (**`restrictOnDelete`** لمنع تحول `branch_id` إلى `NULL` وتعني جميع الفروع) |
| `name` | `varchar(191)` | اسم التقرير |
| `report_type` | `varchar(60)` | `sales`, `purchases`, `expenses`, `profit_loss`, `stock_balances`, `treasury_bank_movements`, `daily_financial_summary` |
| `description` | `text` | `nullable` |
| `data_scope` | `varchar(60)` | نطاق البيانات المعتمد لنوع التقرير |
| `date_from` | `date` | `nullable` (يجب أن يكونا معاً محددين أو معاً `NULL`) |
| `date_to` | `date` | `nullable` |
| `frequency` | `enum` | `'daily'`, `'weekly'`, `'monthly'` |
| `send_time` | `time` | وقت الإرسال بتوقيت المنشأة |
| `day_of_week` | `varchar(16)` | `nullable` (`saturday`..`friday` عند `weekly`) |
| `day_of_month` | `tinyint unsigned` | `nullable` (`1..31` عند `monthly`) |
| `recipients` | `json` | مصفوفة عناوين البريد الإلكتروني |
| `file_format` | `enum` | `'pdf'`, `'excel'` |
| `status` | `enum` | `'active'`, `'paused'` (افتراضي `'active'`) |
| `last_sent_at` | `timestamp` | `nullable` |
| `next_send_at` | `timestamp` | `nullable` (مخزن بـ `UTC`) |
| `created_by` | `bigint unsigned` | FK -> `users.id` (`restrictOnDelete`) |
| `updated_by` | `bigint unsigned` | `nullable`, FK -> `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` / `deleted_at` | `timestamps` + `softDeletes` | تتبع التعديلات والحذف الآمن |

**الفهارس:**
- `INDEX (business_id, status, next_send_at)`
- `INDEX (business_id, branch_id)`

---

### ب. جدول `email_report_logs` (سجل عمليات الإرسال والتدقيق)

| العمود | النوع | القيود / الوصف |
|---|---|---|
| `id` | `bigint unsigned` | PK |
| `business_id` | `bigint unsigned` | FK -> `businesses.id` (`cascadeOnDelete`) |
| `branch_id` | `bigint unsigned` | `nullable`, FK -> `branches.id` (**`restrictOnDelete`**) |
| `email_report_id` | `bigint unsigned` | `nullable`, FK -> `email_reports.id` (**`nullOnDelete`** لمنع حذف سجلات التدقيق عند حذف التقرير) |
| `report_name` | `varchar(191)` | نسخة تاريخية لاسم التقرير وقت الإرسال |
| `report_type` | `varchar(60)` | نسخة تاريخية لنوع التقرير |
| `branch_name` | `varchar(191)` | `nullable` — نسخة تاريخية لاسم الفرع |
| `idempotency_key` | `varchar(64)` | `UNIQUE` — يمنع تكرار الإرسال لنفس التقرير ونفس نافذة الجدولة |
| `trigger_type` | `enum` | `'scheduled'`, `'manual'`, `'retry'` |
| `recipients` | `json` | قائمة المستلمين وقت التنفيذ |
| `file_format` | `enum` | `'pdf'`, `'excel'` |
| `file_path` | `varchar(255)` | `nullable` (`storage/app/private/email-reports/{business_id}/`) |
| `file_deleted_at` | `timestamp` | `nullable` (عند حذف الملف المؤقت بعد 7 أيام) |
| `status` | `enum` | `'not_sent'`, `'processing'`, `'sent'`, `'failed'` |
| `attempts` | `tinyint unsigned` | يزداد عند بدء كل محاولة تنفيذ فعلية (افتراضي `0`) |
| `next_attempt_at` | `timestamp` | `nullable` (موعد المحاولة التالية وفق Backoff) |
| `locked_until` | `timestamp` | `nullable` (عقد الحجز/Lease لحماية المعالجة النشطة) |
| `worker_token` | `varchar(64)` | `nullable` (معرّف العامل المالك للـ Lease) |
| `failure_stage` | `varchar(32)` | `nullable` (`generation_failed`, `mail_send_failed`, `delivery_uncertain`) |
| `error_message` | `text` | `nullable` |
| `generated_at` / `attempted_at` / `sent_at` | `timestamp` | `nullable` |
| `triggered_by` | `bigint unsigned` | `nullable`, FK -> `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` | `timestamps` | |

**الفهارس والقيود الفريدة:**
- `UNIQUE (idempotency_key)`
- `INDEX (business_id, status, created_at)`
- `INDEX (email_report_id, created_at)`
- `INDEX (status, locked_until)` و`INDEX (status, next_attempt_at)`

---

## 3. الجدولة الذرّية، ضمان عدم فقدان المهام، وحماية المعالجة (Lease)

1. **الالتقاط الذرّي (`lockForUpdate()->skipLocked()`):**
   - يتطلب `MySQL >= 8.0.1` لدعم `SKIP LOCKED` (وفي الإصدارات الأقدم يُكتفى بـ `lockForUpdate()`).
   - داخل `DB::transaction()`: يُنشأ سجل `email_report_logs` بحالة `not_sent` ومفتاح `idempotency_key`، ويُحدَّث `next_send_at` للتقرير.
   - يُطلق `EmailReportDispatchJob` عبر `DB::afterCommit()`. **تنبيه معماري:** فشل callback في `afterCommit()` **لا** يُرجع المعاملة المعتمدة؛ لذلك يبقى السجل في `not_sent`.
2. **استعادة سجلات `not_sent` المفقودة:**
   - مهمة مجدولة كل 5 دقائق تلتقط سجلات `status = 'not_sent'` التي مضى على إنشائها أكثر من دقيقتين (`created_at < now()->subMinutes(2)`).
   - تعيد إطلاق `EmailReportDispatchJob` لنفس `log_id` دون إنشاء أي سجل جديد.
3. **حماية المعالجة عبر Lease (`locked_until` + `worker_token`):**
   - قبل التنفيذ، يستحوذ العامل على السجل ذرّياً بتعيين `status = 'processing'`، `locked_until = now()->addMinutes(5)`، `worker_token = Str::uuid()`، وزيادة `attempts = attempts + 1` **فقط** إذا كان السجل `not_sent`/`failed` أو انتهى عقد `locked_until < now()`.
   - إذا كانت المعالجة نشطة (`locked_until >= now()`)، لا يُحوَّل السجل إلى `failed` ولا يُسمح بإعادة المحاولة اليدوية (`422`).
   - **حدود ضمان عدم التكرار:** إذا نجح إرسال البريد عبر SMTP وتوقف العامل فجأة قبل تحديث `status = 'sent'`، فقد تتكرر الرسالة عند الاستعادة (At-least-once delivery)، ويُوثَّق ذلك بـ `failure_stage = 'delivery_uncertain'` عند تجاوز الحد الأقصى للمحاولات.

---

## 4. إعادة المحاولة، التحقق من المدخلات، وإدارة الملفات

1. **إعادة المحاولة:** الحد الأقصى `3` محاولات؛ Backoff تصاعدي `[60, 300, 900]` ثانية يُسجَّل في `next_attempt_at`. إعادة المحاولة اليدوية (`retryLog`) تعمل على نفس السجل إذا كان `status = 'failed'` و`attempts < 3`.
2. **التحقق من المدخلات (`FormRequest`):**
   - `date_from` و`date_to`: إما محددان معاً (`date_to >= date_from`) أو `null` معاً (نطاق ديناميكي).
   - `report_type`: ضمن الأنواع السبعة المعتمدة؛ `data_scope`: ضمن الخيارات المسموح بها لكل `report_type`.
   - `recipients`: مصفوفة إلزامية (`min:1`, `max:20`)، كل عنصر بريد إلكتروني صالح ومميز.
3. **الملفات والمكتبات:**
   - حفظ الملفات في `storage/app/private/email-reports/{business_id}/` وحذفها بعد 7 أيام مع تحديث `file_path = null` و`file_deleted_at = now()` والاحتفاظ بسجل التدقيق.
   - `mpdf/mpdf` (`^8.2`) للـ PDF العربي، و`phpoffice/phpspreadsheet` (`^2.0`/`^3.0`) للـ XLSX الحقيقي.

---

## 5. القرارات المعمارية النهائية، المخاطر، وترتيب التنفيذ

- **القرارات المعتمدة:** جدولان فقط مع `nullOnDelete` للتقارير و`restrictOnDelete` للفروع، `Lease` عبر `locked_until`، استعادة `not_sent`، و`timezone` من إعدادات المنشأة.
- **المخاطر المتبقية:** احتمالية إعادة الإرسال عند تعطل العامل بعد نجاح SMTP مباشرة (At-least-once)، والحاجة لتشغيل Queue Worker باستمرار في الإنتاج.
- **ترتيب التنفيذ:**
  1. **المرحلة 1:** Migration + النماذج + `FormRequests` + CRUD الكامل + اختبارات العزل والصلاحيات.
  2. **المرحلة 2:** استخراج خدمات التقارير المتبقية + `mpdf`/`phpspreadsheet` + `EmailReportDispatchJob` + Scheduler + مهام الاستعادة والتنظيف.
- **التأكيد:** **التصميم جاهز تماماً لبدء تنفيذ المرحلة الأولى.**
