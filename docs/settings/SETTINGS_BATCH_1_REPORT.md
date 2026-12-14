# Settings Module — Batch 1 Report (الفواتير والعمليات المساندة)

- **الشاشات المنفذة:**
  - الشاشة 5: قوالب وتصميمات الفواتير (`invoice_layouts` + `InvoiceLayout` + CRUD في `SettingsController`)
  - الشاشة 6: شركات الشحن (`ShippingCompanies.jsx`)
  - الشاشة 8: إعدادات الباركود (`barcode_settings` + `BarcodeSetting` + `Settings/Barcodes.jsx`)
  - الشاشة 9: طابعات الإيصالات (`receipt_printers` + `ReceiptPrinter` + `Settings/ReceiptPrinters.jsx`)
  - الشاشة 10: معدلات ومجموعات الضرائب (`tax_groups`, `tax_group_items` + `TaxGroup`)
- **الاختبارات:** `SettingsBatchesTest::test_batch1_invoice_layouts_barcodes_printers_and_tax_groups` (Passed).
