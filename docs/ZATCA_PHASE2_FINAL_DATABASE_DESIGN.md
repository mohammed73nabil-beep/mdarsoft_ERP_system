# التصميم النهائي المحصّن لقاعدة البيانات — ZATCA Phase 2 (Final Hardening)

> **تاريخ الاعتماد:** 2026-12-12
> **الحالة:** تصميم نهائي محصّن (مراجعة وتوثيق فقط — لا يوجد أي تعديل على الكود أو قاعدة البيانات).

---

## 1. القرارات الجوهرية للتحصين

### أ. فصل جدول `zatca_documents` (مصدر الحقيقة الوحيد + Idempotency)
بدلاً من تشتيت حقول Phase 2 على `sale_orders` و `sale_returns` معاً:
- ننشئ جدولاً موحداً **`zatca_documents`** مرتبطاً بـ Polymorphic `(document_type, document_id)`!
- **الفوائد الحاسمة:**
  1. **Idempotency صارم:** فهرس فريد `UNIQUE(document_type, document_id)` يمنع إنشاء أكثر من سجل ZATCA لنفس الفاتورة أو المرتجع تحت أي تزامن أو تكرار Job.
  2. **حجز PIH و ICV موحد:** فهرس فريد `UNIQUE(egs_unit_id, icv)` يمنع تكرار `ICV` لنفس وحدة EGS، و `UNIQUE(uuid)` يمنع تكرار UUID.
  3. **عدم إثقال جداول المبيعات والمرتجعات:** تبقى `sale_orders` و `sale_returns` نظيفة (مع الاحتفاظ بحقولها الحالية للتوافق الخلفي).

### ب. فصل شهادات EGS (`zatca_egs_certificates`) ودورة حياة الوحدة
- `zatca_egs_units`: يحتفظ بهوية الوحدة (`business_id`, `branch_id`, `name`, `egs_serial`, `portal_mode`, `icv_counter`, `last_invoice_hash`, `is_active`).
- عند تجديد الشهادة أو المفتاح الخاص، لا نمسح المفتاح القديم، بل نخزنه في `zatca_egs_certificates` (`egs_unit_id`, `cert_type` ['compliance'/'production'], `csr`, `private_key_encrypted`, `csid`, `secret_encrypted`, `request_id`, `is_current`, `expires_at`, `revoked_at`).
- **الحذف:** استخدام **`restrictOnDelete()`** على `zatca_documents.egs_unit_id` و `zatca_egs_units.branch_id` و `zatca_egs_units.business_id` لمنع حذف أي وحدة أو فرع مرتبط بفواتير إلكترونية تاريخية (يُسمح فقط بالتعطيل `is_active = false`).

---

## 2. التصميم النهائي للجداول والأعمدة والفهارس

### 1) `zatca_egs_units`
- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id RESTRICT`)
- `branch_id` (`BIGINT UNSIGNED FK -> branches.id RESTRICT`)
- `name` (`VARCHAR(150) NOT NULL`)
- `egs_serial` (`VARCHAR(191) UNIQUE NOT NULL`)
- `portal_mode` (`VARCHAR(20) DEFAULT 'developer'`)
- `icv_counter` (`BIGINT UNSIGNED DEFAULT 0`)
- `last_invoice_hash` (`VARCHAR(128) NOT NULL` — القيمة الابتدائية: Base64(SHA-256("0")))
- `is_active` (`BOOLEAN DEFAULT true`)
- `timestamps`
- **فهارس:** `INDEX(business_id, branch_id)`

### 2) `zatca_egs_certificates`
- `id` (`BIGINT UNSIGNED PK`)
- `egs_unit_id` (`BIGINT UNSIGNED FK -> zatca_egs_units.id RESTRICT`)
- `cert_type` (`VARCHAR(20) NOT NULL` — `compliance` | `production`)
- `csr` (`TEXT NOT NULL`)
- `private_key_encrypted` (`TEXT NOT NULL`)
- `csid` (`TEXT NULL`)
- `secret_encrypted` (`TEXT NULL`)
- `request_id` (`VARCHAR(100) NULL`)
- `is_current` (`BOOLEAN DEFAULT true`)
- `expires_at` (`TIMESTAMP NULL`)
- `revoked_at` (`TIMESTAMP NULL`)
- `timestamps`
- **فهارس:** `INDEX(egs_unit_id, cert_type, is_current)`

### 3) `zatca_documents`
- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id RESTRICT`)
- `branch_id` (`BIGINT UNSIGNED FK -> branches.id RESTRICT`)
- `egs_unit_id` (`BIGINT UNSIGNED FK -> zatca_egs_units.id RESTRICT`)
- `document_type` (`VARCHAR(30) NOT NULL` — `SaleOrder` | `SaleReturn`)
- `document_id` (`BIGINT UNSIGNED NOT NULL`)
- `invoice_type` (`VARCHAR(20) NOT NULL` — `standard` | `simplified`)
- `invoice_type_code` (`VARCHAR(10) NOT NULL` — `388` | `381` | `383`)
- `uuid` (`CHAR(36) UNIQUE NOT NULL`)
- `icv` (`BIGINT UNSIGNED NOT NULL`)
- `pih` (`VARCHAR(128) NOT NULL`)
- `invoice_hash` (`VARCHAR(128) NOT NULL`)
- `qr_code` (`TEXT NULL`)
- `unsigned_xml_path` (`VARCHAR(255) NULL`)
- `signed_xml_path` (`VARCHAR(255) NULL`)
- `cleared_xml_path` (`VARCHAR(255) NULL`)
- `status` (`VARCHAR(30) DEFAULT 'pending'` — `pending` | `signed` | `submitting` | `uncertain` | `cleared` | `reported` | `rejected` | `failed`)
- `attempts` (`UNSIGNED SMALLINT DEFAULT 0`)
- `last_http_status` (`UNSIGNED SMALLINT NULL`)
- `zatca_response` (`JSON NULL`)
- `error_message` (`TEXT NULL`)
- `submitted_at`, `accepted_at` (`TIMESTAMP NULL`)
- `timestamps`
- **فهارس فريدة:**
  - `UNIQUE(document_type, document_id)` — **يمنع تكرار المستند (Idempotency)**
  - `UNIQUE(egs_unit_id, icv)` — **يمنع تكرار أو تصادم ICV**
  - `UNIQUE(uuid)`
- **فهرس بحث:** `INDEX(business_id, branch_id, status)`

### 4) توسيع `taxes`
- `zatca_category_code` (`VARCHAR(5) DEFAULT 'S'`) — (`S`, `Z`, `E`, `O`)
- `zatca_exemption_reason_code` (`VARCHAR(30) NULL`)
- `zatca_exemption_reason` (`VARCHAR(255) NULL`)

---

## 3. قواعد حجز PIH / ICV ومعالجة فشل الشبكة

1. **متى يُحجز الرقم؟**
   - فقط داخل `DB::transaction()` مع `lockForUpdate()` على صف `zatca_egs_units` عند إنشاء سجل `zatca_documents` لأول مرة.
   - يُقرأ `icv = egs.icv_counter + 1` و `pih = egs.last_invoice_hash`، ثم يُولَّد XML ويُوقَّع ويُحفظ، ويُحدَّث `egs.icv_counter = icv` و `egs.last_invoice_hash = invoice_hash` **في نفس المعاملة** قبل أي اتصال خارجي بـ ZATCA!
2. **لماذا قبل الاتصال الخارجي؟**
   - لضمان أن الـ XML الموقع والـ `ICV` والـ `PIH` مثبتة في قاعدة البيانات ولا تضيع أو تتكرر إذا انقطع الاتصال.
3. **التعامل مع انقطاع الشبكة / النتيجة غير المؤكدة (`uncertain`):**
   - قبل الإرسال: تُحدَّث الحالة إلى `submitting` ويزداد `attempts`.
   - إذا انتهى وقت الاتصال (Timeout) أو فشل الاتصال، تتحول الحالة إلى **`uncertain`** (لا نفترض أن ZATCA لم تستلم المستند!).
   - عند إعادة المحاولة: **ممنوع** توليد XML أو ICV جديد؛ يُعاد إرسال نفس `signed_xml_path` (و نفس `uuid` و `invoice_hash`)؛ وبوابة ZATCA تدعم كشف التكرار بالـ `uuid`/`hash` وتعيد النتيجة النهائية، فتنتقل الحالة إلى `cleared`/`reported` أو `rejected`.

---

## 4. نوع المستند والانتقالات المسموح بها

- **اختيار `standard` vs `simplified`:**
  - إذا كان للعميل رقم ضريبي (`contact.tax_number` غير فارغ وبطول 15 رقماً) -> **`standard`** (يرسل إلى `/invoices/clearance/single`).
  - غير ذلك (عميل نقدي / فرد بدون رقم ضريبي) -> **`simplified`** (يرسل إلى `/invoices/reporting/single`).
- **انتقالات الحالة المسموح بها:**
  - `pending` -> `signed` -> `submitting` -> (`cleared` | `reported` | `rejected` | `uncertain` | `failed`)
  - `uncertain` / `failed` -> `submitting` (إعادة إرسال نفس الـ XML فقط).
  - `cleared` و `reported` حالات نهائية غير قابلة للتعديل أو إعادة الإرسال.

---

## 5. خطة Migration الآمنة والتوافق مع MySQL

- استخدام `VARCHAR` بدلاً من `ENUM`.
- استخدام `Schema::hasTable` و `Schema::hasColumn` وتوفير `down()` كامل يعكس الجداول بالترتيب العكسي (`zatca_documents` -> `zatca_egs_certificates` -> `zatca_egs_units` + أعمدة `taxes`).
- لا يؤثر إطلاقاً على الفواتير السابقة (`sale_orders`, `sale_returns` تبقى كما هي).

---

## 6. اختبارات القبول المطلوبة للتنفيذ

1. التزامن: عاملان يحاولان إنشاء سجل ZATCA لنفس الفاتورة -> ينجح واحد فقط (`UNIQUE(document_type, document_id)`).
2. تسلسل ICV/PIH: فاتورتان متتاليتان على نفس وحدة EGS تأخذان `ICV = 1, 2` و `PIH(2) = Hash(1)`.
3. إعادة المحاولة بعد `uncertain`: يعيد إرسال نفس `signed_xml_path` و `ICV` و `UUID` دون تغيير.
4. حماية الحذف: رفض حذف فرع أو وحدة EGS مرتبطة بـ `zatca_documents` (`RESTRICT`).
5. تشفير الأسرار وعدم ظهورها في `toArray()` / JSON.

---

## 7. القرار النهائي

**READY** — التصميم النهائي محصّن ومعتمد للانتقال إلى تنفيذ Migration المرحلة الأولى.
