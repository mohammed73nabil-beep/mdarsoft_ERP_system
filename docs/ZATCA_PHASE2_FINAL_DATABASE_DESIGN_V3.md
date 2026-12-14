# التصميم النهائي لقاعدة البيانات ودورة الحياة — ZATCA Phase 2 (V3)

> **تاريخ الاعتماد:** 2026-12-12
> **المرجع التنظيمي:** ZATCA E-Invoicing XML Implementation Standard & Security Features Implementation Standards.
> **الحالة:** مراجعة وتوثيق فقط — لم يتم إنشاء Migration أو تعديل أي ملف برمجي.

---

## 1. ملخص التصحيحات مقارنة بـ V2

1. **حسم دورة حياة `ICV` و `PIH`:** فصل صارم بين الفشل قبل حجز `ICV` (لا يستهلك رقماً) والفشل بعد بناء XML وحساب Hash (يدخل السلسلة نهائياً ولا يُتجاوز).
2. **تصحيح مرجعية `PIH` عند إعادة الإصدار:** `PIH` للإصدار الجديد يُؤخذ دائماً من `last_invoice_hash` (آخر مستند مولّد على نفس وحدة EGS)، وليس من `supersedes_document_id`.
3. **توثيق وإثبات `PIH` الابتدائي حسابياً:** `base64_encode(hash('sha256', '0'))` = `NWZlY2ViNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==`.
4. **إضافة `invoice_type_subcode` (`VARCHAR(7)`):** لتمثيل خاصية `name` ذات السبعة أحرف في `<cbc:InvoiceTypeCode name="...">` (`0100000` للقياسية، `0200000` للمبسطة)، وتحديد نطاق `388`, `381`, `383` واستثناء `386` (Prepayment) من الإصدار الأول.
5. **توضيح قواعد `standard` vs `simplified`:** مبنية على نوع المعاملة (B2B / B2G / تصدير / B2C) مع وراثة نوع الفاتورة الأصلية في الإشعارات الدائنة والمدينة.

---

## 2. التصميم النهائي للجداول (حفاظاً على بنية V2 مع الإضافات المعتمدة)

### 1) `zatca_egs_units`
- `id`, `business_id` (RESTRICT), `branch_id` (RESTRICT), `name`, `egs_serial` (UNIQUE), `portal_mode` (`VARCHAR(20)`), `icv_counter` (`BIGINT UNSIGNED DEFAULT 0`), `last_invoice_hash` (`VARCHAR(128) NOT NULL`), `is_active`, `timestamps`.
- **فهارس:** `UNIQUE(id, business_id, branch_id)`.

### 2) `zatca_egs_certificates`
- `id`, `egs_unit_id` (RESTRICT), `cert_type` (`compliance` | `production`), `csr`, `private_key_encrypted`, `csid`, `secret_encrypted`, `request_id`, `is_current`, `current_lock` (`GENERATED ... STORED`), `expires_at`, `revoked_at`, `timestamps`.
- **فهرس فريد:** `UNIQUE(egs_unit_id, cert_type, current_lock)`.

### 3) `zatca_documents`
- جميع حقول V2 + إضافة:
  - `invoice_type_subcode` (`VARCHAR(7) NOT NULL` — `0100000` | `0200000`)
- **الفهارس الفريدة:**
  - `UNIQUE(document_type, document_id, attempt_number)`
  - `UNIQUE(document_type, document_id, active_lock)`
  - `UNIQUE(egs_unit_id, icv)`
  - `UNIQUE(uuid)`
- **العزل:** `FOREIGN KEY (egs_unit_id, business_id, branch_id) REFERENCES zatca_egs_units(id, business_id, branch_id) RESTRICT`.

### 4) `taxes` (توسيع)
- `zatca_category_code` (`VARCHAR(5) DEFAULT 'S'`), `zatca_exemption_reason_code` (`VARCHAR(30) NULL`), `zatca_exemption_reason` (`VARCHAR(255) NULL`).

---

## 3. دورة حياة `ICV` و `PIH` (القاعدة الصارمة)

1. **الفشل قبل حجز `ICV` (Validation / Pre-check):** مثل نقص الرقم الضريبي في B2B أو غياب شهادة EGS نشطة -> **لا ينشأ صف في `zatca_documents` ولا يُحجز `ICV`**.
2. **الحجز الذري (داخل `DB::transaction` مع `lockForUpdate()` على `zatca_egs_units`):**
   - قراءة `icv = egs.icv_counter + 1` و `pih = egs.last_invoice_hash`.
   - بناء UBL 2.1 XML -> حساب `invoice_hash` (`base64_encode(hash('sha256', $canonicalXml, true))`) -> توقيع XML وحفظ `signed_xml_path`.
   - إدراج `zatca_documents` + تحديث `egs.icv_counter = icv` و `egs.last_invoice_hash = invoice_hash` في نفس المعاملة.
   - **بمجرد التزام المعاملة:** يصبح `ICV` مستهلكاً نهائياً ويدخل المستند في السلسلة سواء قُبل لاحقاً أو رُفض أو فشل الاتصال.
3. **إعادة إصدار المستند المرفوض:**
   - يأخذ الإصدار الجديد (`attempt_number + 1`) `UUID` و `ICV` و `Hash` جديداً.
   - `PIH` للإصدار الجديد = `egs.last_invoice_hash` (Hash آخر مستند مولّد مباشرة قبله على نفس الوحدة، وليس `supersedes_document_id`).
   - `supersedes_document_id` للتتبع التاريخي فقط.

---

## 4. جدول حالات دورة حياة المستند

| الحالة | المعنى | هل دخل السلسلة؟ | التصرف المسموح |
|---|---|---|---|
| `signed` | تم بناء XML وتوقيعه محلياً وحجز ICV/PIH | نعم | إرسال إلى ZATCA |
| `submitting` | قيد الإرسال عبر HTTP | نعم | انتظار الاستجابة |
| `uncertain` | انقطاع اتصال / Timeout بعد الإرسال | نعم | إعادة إرسال **نفس `signed_xml_path`** فقط |
| `technical_failed` | فشل تقني بعد الحجز أو قبل استلام رد صالح | نعم | إعادة إصدار (`attempt_number + 1`) إذا تعذر إرسال نفس XML |
| `rejected` | رفض تنظيمي من ZATCA | نعم | تصحيح البيانات وإنشاء إصدار جديد (`supersedes_document_id`) |
| `accepted_with_warnings` | مقبول من ZATCA مع تحذيرات | نعم (نهائي) | لا يُعاد إرساله؛ تُحفظ التحذيرات للمراجعة |
| `cleared` / `reported` | مقبول نهائياً | نعم (نهائي) | حالة نهائية غير قابلة للتعديل |

---

## 5. تمثيل `InvoiceTypeCode` وقواعد التصنيف

- **تمثيل UBL 2.1:** `<cbc:InvoiceTypeCode name="0100000">388</cbc:InvoiceTypeCode>` (أو `0200000`).
- **الأكواد المدعومة في الإصدار الأول:** `388` (Tax Invoice)، `381` (Credit Note — مرتجع مبيعات)، `383` (Debit Note).
- **خارج نطاق الإصدار الأول:** `386` (Prepayment Invoice) لعدم وجود دورة فواتير دفعات مقدمة ضريبية مستقلة في النظام حالياً.
- **قواعد التصنيف:**
  - `standard` (`0100000`): معاملات B2B / B2G / التصدير (مع إلزامية هوية المشتري وعنوانه الوطني)، والإشعارات المرتبطة بفاتورة `standard`.
  - `simplified` (`0200000`): معاملات الأفراد (B2C)، والإشعارات المرتبطة بفاتورة `simplified`.

---

## 6. سيناريوهات اختبار القبول المطلوبة للتنفيذ

1. **PIH الابتدائي:** مطابقة `last_invoice_hash` عند إنشاء وحدة EGS مع `base64_encode(hash('sha256', '0'))`.
2. **سيناريو إعادة الإصدار:** مستند 1 (مقبول) -> مستند 2 (مرفوض) -> مستند 3 (مولّد) -> إعادة إصدار مستند 2 كمستند 4 -> التحقق من أن `PIH(4) === Hash(3)`.
3. **التزامن:** طلبان متزامنان لنفس الفاتورة -> ينجح واحد فقط (`active_lock`).
4. **إعادة المحاولة بعد `uncertain`:** يعيد إرسال نفس `signed_xml_path` و `UUID` و `ICV`.

---

## 7. الافتراضات التي تتطلب تأكيداً أثناء التنفيذ (Sandbox)

- التحقق من خوارزمية حساب `invoice_hash` (Raw binary SHA-256 -> Base64 مقابل Hex) ومطابقتها الفورية مع أداة ZATCA SDK / Sandbox أثناء المرحلة 3.
- المطابقة النهائية مع ZATCA لا تكتمل إلا بعد تنفيذ XML و XAdES Signing واجتياز اختبارات بوابة ZATCA Sandbox الفعلية.

---

## 8. القرار النهائي

**READY** — تصميم قاعدة البيانات ودورة الحياة (V3) مكتمل وجاهز لبدء تنفيذ Migration المرحلة الأولى.
