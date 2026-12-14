# مراجعة تصميم قاعدة البيانات قبل التنفيذ — ZATCA Phase 2

> **تاريخ المراجعة:** 2026-12-12
> **الحالة:** مراجعة معمارية فقط (لم يتم إنشاء أو تعديل أي ملف Migration أو قاعدة بيانات).

---

## 1. الوضع الحالي والمشكلات المكتشفة

1. **مشكلة تعدد وحدات EGS (`zatca_branch_configs`):**
   - في `2026_12_07_000001_create_zatca_tables.php:83`، العمود `branch_id` معرف كـ `UNIQUE`.
   - هذا يفترض أن **كل فرع = وحدة EGS واحدة**، وهو ما يمنع ربط أكثر من جهاز POS أو نقطة إصدار فواتير واحدة لنفس الفرع مستقبلاً.
2. **مشكلة `ENUM` الصارم:**
   - `sale_orders.zatca_status` و `sale_returns.zatca_status` تستخدمان `ENUM('pending','submitted','accepted','rejected')`، بينما تتطلب Phase 2 حالات إضافية (`signed`, `cleared`, `reported`, `warning`, `failed`).
3. **غياب حفظ XML الموقع وربط وحدة EGS:**
   - لا يوجد `zatca_icv` أو `zatca_pih` أو `zatca_egs_unit_id` أو `zatca_xml_path` على الفواتير والمرتجعات.
4. **خطر إعادة المحاولة (Retry Risk):**
   - بدون حفظ XML الموقع وربطه بـ `UNIQUE(zatca_egs_unit_id, zatca_icv)`، فإن أي إعادة محاولة بعد انقطاع الشبكة قد تولد `ICV` أو `PIH` جديداً وتكسر سلسلة ZATCA.

---

## 2. التصميم النهائي المقترح لقاعدة البيانات

### أ. جدول جديد: `zatca_egs_units` (بدلاً من حصر EGS في `zatca_branch_configs`)
يبقى `zatca_branch_configs` كما هو لبيانات العنوان الوطني والفرع دون كسر أي كود حالي، ويُنشأ جدول `zatca_egs_units`:
- `id` (`BIGINT UNSIGNED PK`)
- `business_id` (`BIGINT UNSIGNED FK -> businesses.id CASCADE`)
- `branch_id` (`BIGINT UNSIGNED FK -> branches.id CASCADE`)
- `name` (`VARCHAR(150)`)
- `egs_serial` (`VARCHAR(191) UNIQUE`)
- `portal_mode` (`VARCHAR(20) DEFAULT 'developer'`) — بدلاً من `ENUM`
- `private_key_encrypted` (`TEXT NULL`)
- `csr` (`TEXT NULL`)
- `compliance_csid` (`TEXT NULL`), `compliance_secret_encrypted` (`TEXT NULL`), `compliance_request_id` (`VARCHAR(100) NULL`)
- `production_csid` (`TEXT NULL`), `production_secret_encrypted` (`TEXT NULL`), `production_request_id` (`VARCHAR(100) NULL`)
- `icv_counter` (`BIGINT UNSIGNED DEFAULT 0`)
- `last_invoice_hash` (`VARCHAR(128) NULL`)
- `is_active` (`BOOLEAN DEFAULT true`)
- `timestamps`
- **فهارس:** `INDEX(business_id, branch_id)`

### ب. توسيع `sale_orders` و `sale_returns` (بأسلوب غير كاسر)
- `zatca_egs_unit_id` (`BIGINT UNSIGNED NULL FK -> zatca_egs_units.id NULL ON DELETE`)
- `zatca_document_type` (`VARCHAR(20) DEFAULT 'simplified'`) — (`standard`, `simplified`)
- `zatca_icv` (`BIGINT UNSIGNED NULL`)
- `zatca_pih` (`VARCHAR(128) NULL`)
- `zatca_xml_path` (`VARCHAR(255) NULL`) — مسار XML الموقع
- `zatca_lifecycle_status` (`VARCHAR(30) NULL`) — (`pending`, `signed`, `cleared`, `reported`, `accepted`, `rejected`, `failed`)
- `zatca_response_payload` (`JSON NULL`)
- **فهرس فريد:** `UNIQUE(zatca_egs_unit_id, zatca_icv)`

*(ملاحظة: نُبقي `zatca_status` الحالي دون تعديل `ENUM` لتجنب `ALTER TABLE` كاسر أو بطيء على MySQL، ونستخدم `zatca_lifecycle_status` كـ `VARCHAR(30)`).*

### ج. توسيع `taxes`
- `zatca_category_code` (`VARCHAR(5) DEFAULT 'S'`) — (`S`, `Z`, `E`, `O`)
- `zatca_exemption_reason_code` (`VARCHAR(30) NULL`)
- `zatca_exemption_reason` (`VARCHAR(255) NULL`)

---

## 3. حجز ICV و PIH ومنع التكرار تحت التزامن

1. **الحجز الذري:** عند إرسال المستند لأول مرة، يُقفل صف `zatca_egs_units` عبر `lockForUpdate()` داخل `DB::transaction()`.
2. **Idempotency عند إعادة المحاولة:** إذا كان للمستند `zatca_xml_path` و `zatca_icv` محفوظان مسبقاً، يُمنع إعادة التوليد أو التوقيع أو زيادة `icv_counter`، ويُعاد إرسال نفس الـ XML المحفوظ فقط.
3. **أمان الأسرار:** استخدام `encrypted` cast على `private_key_encrypted`, `compliance_secret_encrypted`, `production_secret_encrypted` وإضافتها إلى `$hidden` في `ZatcaEgsUnit`.

---

## 4. خطة Migration الآمنة

- إنشاء Migration واحد باسم `2026_12_xx_000001_create_zatca_phase2_schema.php` مع `down()` يعكس الإضافات بأمان (`dropForeign`, `dropUnique`, `dropColumn`, `dropIfExists('zatca_egs_units')`).

---

## 5. القرار النهائي

**نعم — أصبحت المرحلة الأولى جاهزة للتنفيذ** وفق هذا التصميم المنقّح (`zatca_egs_units` + `VARCHAR` + `UNIQUE(zatca_egs_unit_id, zatca_icv)` + تشفير الأسرار).
