# التدقيق المحاسبي والتشغيلي الشامل (ERP Core Audit)

> **تاريخ التدقيق:** 2026-12-10
> **النطاق:** فحص فعلي للخدمات، قاعدة البيانات، والاختبارات دون تعديل أي كود.

---

## 1. دورة المشتريات

- **الحالة:** **سليم ومختبر** (مع فجوة تكامل إعدادات التشغيل).
- **الأدلة:** `PurchaseService`, `AccountingService::postPurchaseInvoice`, `postPurchaseReturn`, `postSupplierPayment`.
- **الاختبارات الفعلية:** `PhaseC1\PurchaseOrderTest`, `PurchaseLandedCostTest`, `PhaseD2\PurchaseInvoiceJournalTest`, `ReturnJournalTest`, `PaymentJournalTest`.
- **التحقق:** تحديث المخزون ومتوسط التكلفة المرجح (WAV)، تحميل مصاريف الشحن والخصم (`ADR-28`)، عكس القيود عند حذف الدفعة، وتحديث رصيد المورد عبر `contact_ledger_entries`.

---

## 2. دورة المبيعات ونقاط البيع (POS)

- **الحالة:** **سليم ومختبر** (مع فجوة ربط إعدادات `SettingsService`).
- **الأدلة:** `SaleService`, `PosCheckoutService`, `AccountingService::postSaleInvoice`, `postSaleReturn`, `postCustomerPayment`.
- **الاختبارات الفعلية:** `PhaseC2\SaleOrderTest`, `PosCheckoutTest`, `PosTaxCalculationTest`, `PhaseD2\SaleInvoiceJournalTest`.
- **ملاحظة تدقيقية (P2):** إعدادات التشغيل المحفوظة في `SettingsService` (مثل `default_sale_discount`, `allow_overselling`, `reward_points`) غير مقروءة بعد داخل `SaleService` و `PosCheckoutService`.

---

## 3. المخزون والقطع ذات الأرقام التسلسلية (IMEI / Serial)

- **الحالة:** **سليم ومختبر**.
- **الأدلة:** `StockService`, `SerialStateMachine`, `stock_movements` (محمية بـ MySQL Triggers ضد التعديل والحذف)، `serial_events` (غير قابلة للتعديل)، وأمر `stock:reconcile`.
- **الاختبارات الفعلية:** `SerialStateMachineTest` (بما فيها اختبار التزامن)، `StockServiceTest`, `StockReconciliationTest`, `AccountingInvariantTest`.
- **التحقق:** استقلال كل قطعة برقمها التسلسلي، منع بيع القطعة مرتين، إلزام فحص المرتجع قبل إعادة بيعه (`ADR-14`, `ADR-22`).

---

## 4. المحاسبة العامة

- **الحالة:** **سليم ومختبر**.
- **الأدلة:** `JournalService`, `AccountingService` (17 دالة ترحيل متخصصة)، فهرس `uq_je_journalable_subtype` لمنع الترحيل المكرر، وتقريب قيود COGS لخانتين عشريتين (`ADR-26`).
- **الاختبارات الفعلية:** `JournalServiceTest`, `AccountingCorePhase1Test`, `FinancialStatementsTest`, `VouchersTest`, `ChecksTest`, `BankTransfersServiceTest`, `ExpensesModuleTest`.

---

## 5. الفترات المحاسبية والإقفال السنوي

- **الحالة:** **سليم ومختبر**.
- **الأدلة:** `FiscalPeriodService` (`generateMonthlyPeriods`, `closePeriod`, `reopenPeriod`), `YearEndClosingService` (`preCloseCheck`, `closeYear`, `buildClosingReport`).
- **الاختبارات الفعلية:** `PhaseA\FiscalYearDocumentProtectionTest`, `PhaseD3\FiscalClosingTest`.

---

## 6. فجوات الاختبارات (QA Gaps)

- **اختبارات Browser E2E (Playwright):** **غير موجودة** — جميع الاختبارات الحالية هي Laravel Feature/Unit Tests.
- **اختبارات ربط إعدادات التشغيل (`SettingsService`):** تحتاج Integration Tests فور ربطها بـ `SaleService` و `PosCheckoutService`.

---

## 7. الأحكام النهائية المنفصلة

1. **جاهزية المحاسبة:** **جاهز** (القيود، التوازن، التقارير، السندات، الشيكات، والفترات مختبرة).
2. **جاهزية المخزون:** **جاهز** (WAV، السيريال State Machine، التطابق، ومنع السالب مختبرة).
3. **جاهزية المبيعات والمشتريات:** **جاهز تشغيلياً** (مع ملاحظة P2 لربط إعدادات `SettingsService` مستقبلاً).
4. **جاهزية التكامل:** **جاهز للنواة الأساسية** (المبيعات/المشتريات/المخزون/المحاسبة متكاملة).
5. **جاهزية التشغيل الإنتاجي:** **جاهز جزئياً** — ينقصه النسخ الاحتياطي التلقائي (Backup & Restore) واختبارات E2E للمتصفح.
