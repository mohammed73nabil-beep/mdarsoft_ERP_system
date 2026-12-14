# خطة تنفيذ ZATCA Phase 2 (الفوترة الإلكترونية — المرحلة الثانية)

> **تاريخ الخطة:** 2026-12-12
> **الحالة:** خطة هندسية تنفيذية مبنية على الكود الفعلي — لم يتم تعديل أي ملف أو قاعدة بيانات.

---

## 1. فحص النظام الفعلي (ما هو موجود vs ما ينقص)

### أ. ما يمكن إعادة استخدامه مباشرة
1. **`zatca_branch_configs` (`App\Models\ZatcaBranchConfig`):** يحتوي بالفعل على كافة حقول العنوان الوطني والهوية الضريبية المطلوبة لـ CSR و XML (`vat_number`, `crn`, `street_name`, `building_number`, `plot_identification`, `subdivision`, `city_name`, `postal_zone`, `egs_serial`, `common_name`, `organization_name`, `organizational_unit`, `business_category`, `portal_mode`).
2. **`zatca_settings` (`App\Models\ZatcaSetting`):** إعدادات الامتثال والجدولة (`auto_sync_schedule`).
3. **`zatca_sync_logs` (`App\Models\ZatcaSyncLog`):** سجل المحاولات والاستجابات.
4. **`sale_orders` و `sale_returns`:** تحتوي على `zatca_uuid`, `invoice_hash`, `qr_code`, `zatca_status`, `zatca_submitted_at`, `zatca_portal_mode`, `zatca_error`.
5. **`App\Support\ZatcaTlv`:** جاهز لترميز Tags 1–5 (Phase 1)، ويحتاج توسيعاً لـ Tags 6–9 (Phase 2: Hash, Signature, Public Key, CA Stamp).
6. **`ZakatController`:** المسارات والواجهات وصلاحيات Spatie (`zakat.view`, `zakat.onboarding`, `zakat.sync`, `zakat.settings`) جاهزة ومختبرة.

### ب. ما يحتاج إلى تطوير جديد
1. **CSR & Keypair Generator (`ZatcaCryptoService`):** توليد مفتاح خاص `secp256k1` (ECDSA) + CSR متوافق مع ZATCA عبر PHP `openssl_*`.
2. **UBL 2.1 XML Generator (`ZatcaXmlBuilder`):** توليد XML قياسي للفواتير (388)، إشعارات الدائن (381)، وإشعارات المدين (383) مع أكواد الضرائب (`S`, `Z`, `E`, `O`).
3. **Canonicalization & Hashing (`ZatcaHasher`):** تطبيق C14N 1.1 وإزالة أقسام `UBLExtensions` و `Signature` و `QR` ثم حساب SHA-256 + Base64.
4. **Digital Signature & Cryptographic Stamp (`ZatcaSigner`):** توقيع `invoice_hash` بالمفتاح الخاص وبناء `UBLExtensions` و `Signature` وفق XAdES-BES.
5. **PIH & ICV Chain (`ZatcaChainService`):** تسلسل `icv_counter` و `last_invoice_hash` لكل فرع/وحدة EGS باستخدام `lockForUpdate()` لمنع فجوات أو تعارض PIH.
6. **FATOORA API Client (`ZatcaApiClient`):** الاتصال الفعلي بـ `/compliance`, `/compliance/invoices`, `/production/csids`, `/invoices/clearance/single` (B2B)، و `/invoices/reporting/single` (B2C).
7. **Queue Job (`SyncZatcaDocumentJob`):** معالجة الإرسال في الخلفية مع Backoff وإعادة المحاولة التلقائية.

---

## 2. تصميم قاعدة البيانات (Migrations المطلوبة لاحقاً)

1. **توسيع `zatca_branch_configs`:**
   - `private_key_encrypted` (`TEXT NULL`)
   - `csr` (`TEXT NULL`)
   - `compliance_csid` (`TEXT NULL`), `compliance_secret_encrypted` (`TEXT NULL`), `compliance_request_id` (`VARCHAR(100) NULL`)
   - `production_csid` (`TEXT NULL`), `production_secret_encrypted` (`TEXT NULL`), `production_request_id` (`VARCHAR(100) NULL`)
   - `icv_counter` (`BIGINT UNSIGNED DEFAULT 0`)
   - `last_invoice_hash` (`VARCHAR(128) NULL` — يبدأ بقيمة `NWZlY2ViNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==` وهي SHA-256 لـ `"0"`).
2. **توسيع `sale_orders` و `sale_returns`:**
   - `zatca_invoice_type` (`ENUM('standard','simplified') DEFAULT 'simplified'`)
   - `zatca_icv` (`BIGINT UNSIGNED NULL`)
   - `zatca_pih` (`VARCHAR(128) NULL`)
   - `zatca_xml_path` (`VARCHAR(255) NULL` — مسار حفظ XML الموقع في Storage)
   - `zatca_clearance_status` (`VARCHAR(30) NULL`)
3. **توسيع `taxes`:**
   - `zatca_category_code` (`ENUM('S','Z','E','O') DEFAULT 'S'`)
   - `zatca_exemption_reason_code` (`VARCHAR(30) NULL`)
   - `zatca_exemption_reason` (`VARCHAR(255) NULL`)

---

## 3. المعمارية وتدفق التنفيذ (Services & Data Flow)

```
SaleOrder / SaleReturn (Confirmed)
  └─> SyncZatcaDocumentJob (أو مزامنة يدوية من ZakatController)
        └─> DB::transaction + lockForUpdate() على ZatcaBranchConfig
              1. ZatcaChainService::nextIcvAndPih($branchConfig)
              2. ZatcaXmlBuilder::build($document, $icv, $pih) -> UBL 2.1 XML
              3. ZatcaHasher::hash($xml) -> invoice_hash (Base64 SHA-256)
              4. ZatcaSigner::sign($xml, $hash, $csid, $privateKey) -> Signed XML
              5. ZatcaTlv::encodePhase2(..., $hash, $signature, $publicKey, $stamp) -> QR
              6. ZatcaApiClient:
                   - Standard (B2B) -> POST /invoices/clearance/single
                   - Simplified (B2C) -> POST /invoices/reporting/single
              7. حفظ XML الموقع + تحديث zatca_status + تحديث last_invoice_hash + تسجيل zatca_sync_logs
```

---

## 4. مراحل التنفيذ بالترتيب

| المرحلة | النطاق | الملفات المتأثرة | الاختبارات المطلوبة |
|---|---|---|---|
| **المرحلة 1** | **Database & Models:** Migration لتوسيع `zatca_branch_configs`, `sale_orders`, `sale_returns`, `taxes` | Migration جديد + Models | Migration test + عزل المنشآت/الفروع |
| **المرحلة 2** | **Crypto & CSR & Onboarding:** `ZatcaCryptoService` + ربط `submitBranchOnboarding` بـ `/compliance` و `/production/csids` | `ZatcaCryptoService.php`, `ZatcaApiClient.php`, `ZatcaService.php` | Unit tests لتوليد `secp256k1` و CSR وتشفير المفاتيح |
| **المرحلة 3** | **XML Builder & Hasher & Signer & QR Phase 2:** بناء UBL 2.1 XML + C14N + SHA-256 + XAdES + Tags 6-9 | `ZatcaXmlBuilder.php`, `ZatcaHasher.php`, `ZatcaSigner.php`, `ZatcaTlv.php` | اختبارات Standard/Simplified + Credit/Debit Notes + رفض XML/توقيع غير صالح |
| **المرحلة 4** | **PIH Chain & Clearance/Reporting & Job:** قفل PIH/ICV + إرسال Clearance/Reporting + `SyncZatcaDocumentJob` | `ZatcaChainService.php`, `SyncZatcaDocumentJob.php`, `ZatcaService.php` | اختبارات PIH غير متطابق، انقطاع الاتصال، إعادة المحاولة، ومنع تكرار الطلب |
| **المرحلة 5** | **Sandbox Validation:** اختبار فعلي عبر ZATCA Developer/Simulation Portal | `ZatcaSandboxTest` | قبول Clearance (B2B) و Reporting (B2C) بـ `PASS` |

---

## 5. قائمة الملفات المتوقع إنشاؤها وتعديلها
- **جديد:**
  - `database/migrations/2026_12_xx_add_zatca_phase2_columns.php`
  - `app/Services/Zatca/ZatcaCryptoService.php`
  - `app/Services/Zatca/ZatcaXmlBuilder.php`
  - `app/Services/Zatca/ZatcaHasher.php`
  - `app/Services/Zatca/ZatcaSigner.php`
  - `app/Services/Zatca/ZatcaChainService.php`
  - `app/Services/Zatca/ZatcaApiClient.php`
  - `app/Jobs/SyncZatcaDocumentJob.php`
  - `tests/Feature/ZatcaPhase2Test.php`
- **تعديل:** `ZatcaService.php`, `ZatcaTlv.php`, `ZatcaBranchConfig.php`, `SaleOrder.php`, `SaleReturn.php`, `Tax.php`.

---

## 6. معايير قبول Phase 2
1. اجتياز الفواتير القياسية (B2B Clearance) والمبسطة (B2C Reporting) وإشعارات الدائن/المدين.
2. سلامة سلسلة PIH و ICV لكل وحدة EGS تحت التزامن (0 تكرار أو فجوات).
3. تشفير جميع المفاتيح الخاصة و CSID secrets وعدم تسريبها.
4. حفظ ملفات XML الموقعة واستجابات ZATCA في `zatca_sync_logs`.
5. عدم التأثير على القيود المحاسبية أو أرصدة المخزون في المبيعات والمرتجعات.

---

## 7. أول مهمة تنفيذية صغيرة نبدأ بها
**المهمة 1:** إنشاء Migration توسيع أعمدة Phase 2 (`zatca_branch_configs`, `sale_orders`, `sale_returns`, `taxes`) وتحديث النماذج (`ZatcaBranchConfig`, `Tax`) مع اختبار الترحيل وعزل الفروع.
