# التصميم النهائي المصحح لقاعدة البيانات — ZATCA Phase 2 (V2)

> **تاريخ الاعتماد:** 2026-12-12
> **المرجع التنظيمي:** ZATCA E-Invoicing Implementation Standard & Security Features Implementation Standards (FATOORA Portal API Specifications).
> **الحالة:** مراجعة وتوثيق فقط — لم يتم إنشاء Migration أو تعديل أي ملف.

---

## 1. التصحيحات الهندسية المعتمدة في V2

### أ. آلية تعدد الإصدارات وإعادة إصدار الفواتير المرفوضة
بدلاً من `UNIQUE(document_type, document_id)` الذي يمنع إعادة إصدار الفاتورة بعد الرفض، يمثل جدول `zatca_documents` كل إصدار إلكتروني مستقل بالضوابط التالية:
- **`attempt_number`** (`UNSIGNED SMALLINT DEFAULT 1`): رقم الإصدار للمستند التجاري.
- **`supersedes_document_id`** (`BIGINT UNSIGNED NULL FK -> zatca_documents.id RESTRICT`): يربط الإصدار الجديد بالإصدار المرفوض السابق.
- **`UNIQUE(document_type, document_id, attempt_number)`**: يمنع تكرار نفس الإصدار عند تكرار Queue Job.
- **عمود مولّد لمنع التزامن (`active_lock`):**
  `active_lock TINYINT UNSIGNED GENERATED ALWAYS AS (IF(status IN ('pending','signed','submitting','uncertain','cleared','reported','accepted_with_warnings'), 1, NULL)) STORED`
  مع قيد **`UNIQUE(document_type, document_id, active_lock)`**.
  - **الأثر:** يسمح MySQL بقيم `NULL` متعددة، فيمنع وجود أكثر من إصدار نشط أو مقبول لنفس الفاتورة، ويسمح بإنشاء إصدار جديد (`attempt_number + 1`) فقط عندما يكون الإصدار السابق `rejected` أو `technical_failed`.

### ب. ضمان شهادة حالية واحدة لكل وحدة EGS (`current_lock`)
في جدول `zatca_egs_certificates`:
- `current_lock TINYINT UNSIGNED GENERATED ALWAYS AS (IF(is_current = 1, 1, NULL)) STORED`
- **`UNIQUE(egs_unit_id, cert_type, current_lock)`**: يضمن على مستوى قاعدة البيانات وجود شهادة حالية واحدة فقط لكل `(egs_unit_id, cert_type)` مع الاحتفاظ بجميع الشهادات السابقة وتواريخ انتهائها وإلغائها (`expires_at`, `revoked_at`).

---

## 2. التصميم النهائي للجداول والعلاقات والفهارس

### 1) `zatca_egs_units`
- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id RESTRICT`)
- `branch_id` (`BIGINT UNSIGNED FK -> branches.id RESTRICT`)
- `name` (`VARCHAR(150) NOT NULL`)
- `egs_serial` (`VARCHAR(191) UNIQUE NOT NULL`)
- `portal_mode` (`VARCHAR(20) DEFAULT 'developer'`)
- `icv_counter` (`BIGINT UNSIGNED DEFAULT 0`)
- `last_invoice_hash` (`VARCHAR(128) NOT NULL`)
- `is_active` (`BOOLEAN DEFAULT true`)
- `timestamps`
- **فهارس:** `INDEX(business_id, branch_id)`، وفهرس فريد مركب `UNIQUE(id, business_id, branch_id)` لدعم التحقق المركب من تطابق العزل.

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
- `current_lock` (`GENERATED ... STORED`)
- `expires_at`, `revoked_at` (`TIMESTAMP NULL`)
- `timestamps`
- **فهارس:** `UNIQUE(egs_unit_id, cert_type, current_lock)`

### 3) `zatca_documents`
- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id RESTRICT`)
- `branch_id` (`BIGINT UNSIGNED FK -> branches.id RESTRICT`)
- `egs_unit_id` (`BIGINT UNSIGNED FK -> zatca_egs_units.id RESTRICT`)
- `document_type` (`VARCHAR(30) NOT NULL` — `SaleOrder` | `SaleReturn`)
- `document_id` (`BIGINT UNSIGNED NOT NULL`)
- `attempt_number` (`UNSIGNED SMALLINT NOT NULL DEFAULT 1`)
- `supersedes_document_id` (`BIGINT UNSIGNED NULL FK -> zatca_documents.id RESTRICT`)
- `invoice_type` (`VARCHAR(20) NOT NULL` — `standard` | `simplified`)
- `invoice_type_code` (`VARCHAR(10) NOT NULL` — `388` | `381` | `383`)
- `uuid` (`CHAR(36) UNIQUE NOT NULL`)
- `icv` (`BIGINT UNSIGNED NOT NULL`)
- `pih` (`VARCHAR(128) NOT NULL`)
- `invoice_hash` (`VARCHAR(128) NOT NULL`)
- `qr_code` (`TEXT NULL`)
- `unsigned_xml_path`, `signed_xml_path`, `cleared_xml_path` (`VARCHAR(255) NULL`)
- `status` (`VARCHAR(30) NOT NULL DEFAULT 'pending'`)
- `active_lock` (`GENERATED ... STORED`)
- `zatca_warnings` (`JSON NULL`)
- `zatca_response` (`JSON NULL`)
- `error_message` (`TEXT NULL`)
- `last_http_status` (`UNSIGNED SMALLINT NULL`)
- `send_retries` (`UNSIGNED SMALLINT DEFAULT 0`)
- `submitted_at`, `accepted_at` (`TIMESTAMP NULL`)
- `timestamps`
- **فهارس فريدة:**
  - `UNIQUE(document_type, document_id, attempt_number)`
  - `UNIQUE(document_type, document_id, active_lock)`
  - `UNIQUE(egs_unit_id, icv)`
  - `UNIQUE(uuid)`
- **فهرس عزل:** `FOREIGN KEY (egs_unit_id, business_id, branch_id) REFERENCES zatca_egs_units(id, business_id, branch_id) RESTRICT` — يمنع على مستوى قاعدة البيانات أي ربط عرضي بين مستند في فرع/منشأة ووحدة EGS في فرع/منشأة أخرى.

### 4) `taxes` (توسيع)
- `zatca_category_code` (`VARCHAR(5) DEFAULT 'S'`) — (`S`, `Z`, `E`, `O`)
- `zatca_exemption_reason_code` (`VARCHAR(30) NULL`)
- `zatca_exemption_reason` (`VARCHAR(255) NULL`)

---

## 3. قواعد اختيار نوع الفاتورة (`standard` vs `simplified`)

- **فاتورة ضريبية (`standard` — Clearance):** تُختار عند المعاملات بين منشأتين (`B2B`) أو مع جهة حكومية (`B2G`)، أو فواتير التصدير، أو إشعارات الدائن/المدين المرتبطة بفاتورة `standard` أصلية (يتحقق من تصنيف العميل `contact_type` + توفر بيانات المشتري الضريبية وعنوانه الوطني).
- **فاتورة ضريبية مبسطة (`simplified` — Reporting):** تُختار لمعاملات الأفراد (`B2C`) وإشعاراتها المرتبطة بفاتورة `simplified`.
- **قاعدة الجمود:** بمجرد توليد الإصدار الأول (`attempt_number = 1`)، يُمنع تغيير `invoice_type` لنفس الإصدار؛ وأي تغيير يتطلب إنشاء إصدار جديد إذا كان السابق مرفوضاً.

---

## 4. قواعد PIH / ICV وحالات الإرسال

1. **تسلسل ICV/PIH:** كل مستند مولّد (سواء قُبل، قُبل بتحذيرات، أو رُفض من ZATCA) يحتفظ بـ `ICV` و `PIH` الخاصين به، وتنتقل السلسلة إلى الأمام دون تراجع أو فجوات. عند إعادة إصدار فاتورة مرفوضة، يحصل الإصدار الجديد (`attempt_number + 1`) على `UUID` و `ICV` و `PIH` جديدين.
2. **فصل حالات الإرسال والتصرف المسموح:**
   - `technical_failed`: فشل محلي قبل الإرسال -> يمكن تصحيح البيانات وإصدار محاولة جديدة.
   - `uncertain`: فشل اتصال/Timeout بعد الإرسال -> يُعاد إرسال **نفس `signed_xml_path`** فقط (`send_retries + 1`) دون تغيير `UUID` أو `ICV`.
   - `rejected`: رفض تنظيمي من ZATCA -> حالة نهائية للإصدار؛ لا يُعاد إرسال نفس الـ XML، ويتطلب تصحيح الفاتورة وإنشاء إصدار جديد (`supersedes_document_id`).
   - `accepted_with_warnings` / `cleared` / `reported`: حالات قبول نهائية؛ يُمنع التعديل أو إعادة الإرسال.

---

## 5. خطة Migration واختبارات القبول

- Migration واحد آمن مع `down()` عكسي كامل، متوافق مع MySQL 8.0 (`GENERATED ALWAYS AS ... STORED`).
- **اختبارات القبول:**
  1. منع إصدارين نشطين لنفس الفاتورة تحت التزامن (`active_lock`).
  2. السماح بإصدار جديد (`attempt_number = 2`) بعد `rejected` مع بقاء الإصدار 1 محفوظاً دون تعديل.
  3. منع وجود شهادتين حاليتين لنفس `(egs_unit_id, cert_type)` (`current_lock`).
  4. منع ربط مستند بـ `egs_unit_id` من فرع/منشأة أخرى على مستوى DB (`FK` مركب).
  5. إعادة المحاولة بعد `uncertain` بنفس `signed_xml_path` و `ICV` و `UUID`.

---

## 6. القرار النهائي

**READY** — التصميم النهائي V2 محصّن بالكامل ومطابق لمتطلبات ZATCA Phase 2 و MySQL 8 وجاهز لبدء التنفيذ.
