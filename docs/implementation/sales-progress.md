# سجل حالة تنفيذ موديول المبيعات — Sales Progress

> **آخر تحديث:** 2026-11-01
> **المرجع:** `docs/screens/sales-gap.md` + `docs/implementation/sales-roadmap.md`
> **الفحص مبني على:** كود فعلي (migrations + controllers + services + tests)

---

## 1. ملخص تنفيذي

| المؤشر | القيمة |
|--------|--------|
| الوظائف المكتملة بالكامل (Backend + Frontend + Test) | **7** |
| الوظائف المكتملة جزئياً | **2** |
| الوظائف كـ Placeholder (غير مبنية) | **6** |
| الوظائف غير موجودة | **2** |
| **نسبة الإنجاز الوظيفي** | **~68%** |
| الاختبارات الموجودة | **46 test case** |

> **ملاحظة حول نسبة الإنجاز:** محسوبة على أساس الوظائف وليس عدد الشاشات. الشاشات ذات المنطق الجزئي تُحسب 50%.

---

## 2. الوظائف المكتملة بالكامل ✅

### 2.1 إنشاء فاتورة البيع (`SaleService::create`)
- **ما يفعله:** ينشئ `sale_order` + `sale_order_lines` + يخصم المخزون + يسجل COGS + يكتب `contact_ledger_entry`
- **الاختبارات:**
  - ✅ `test_create_sale_order_for_regular_product_deducts_stock_and_records_cogs_cost`
  - ✅ `test_create_sale_order_for_serial_product_transitions_serial_to_sold`
  - ✅ `test_sale_order_cannot_be_created_with_empty_lines`
  - ✅ `test_prevent_selling_serial_not_in_stock`
  - ✅ `test_serial_count_mismatch_throws_exception`
  - ✅ `test_header_and_line_discounts_calculated_correctly`
  - ✅ `test_sale_order_insufficient_stock_exception_inertia_and_json_responses`
  - ✅ `test_sale_order_rejected_in_closed_fiscal_year`
  - ✅ `test_sale_order_branch_isolation_and_scoping`

### 2.2 مدفوعات البيع (`SaleService::recordPayment` + `deletePayment`)
- **ما يفعله:** يسجل دفعة + يحدّث `paid_amount` و`payment_status` + يكتب `contact_ledger_entry`
- **الاختبارات:**
  - ✅ `test_sale_payment_lifecycle_and_paid_amount_sync`
  - ✅ `test_sub_ledger_written_on_credit_sale_and_reduced_on_payment_and_return`
  - ✅ `test_sale_payment_sync_after_adding_two_payments_and_deleting_one`
  - ✅ `test_sale_payment_delete_updates_order_and_subledger` (SaleScreensTest)

### 2.3 مرتجع المبيعات (`SaleService::createReturn`)
- **ما يفعله:** ينشئ مرتجعاً + يُعيد المخزون بالتكلفة الأصلية + يسجل دفتر الأستاذ المساعد
- **الاختبارات:**
  - ✅ `test_sale_return_restores_stock_at_original_cost_adr17`
  - ✅ `test_sale_return_serial_transitions_sold_to_returned_and_in_stock_with_actual_cost`
  - ✅ `test_prevent_returning_more_than_sold_quantity`
  - ✅ `test_sale_returns_index_create_and_store_lifecycle` (SaleScreensTest)

### 2.4 POS Checkout (`PosCheckoutService`)
- **ما يفعله:** checkout كامل مع idempotency + حماية credit_limit + min_selling_price + دفع متعدد
- **الاختبارات:**
  - ✅ `test_checkout_requires_open_cashier_session_and_binds_session_to_order_and_payments`
  - ✅ `test_checkout_serial_product_requires_serial_per_unit_in_stock_in_session_warehouse`
  - ✅ `test_checkout_multi_payment_cash_network_and_credit_limit_check`
  - ✅ `test_checkout_idempotency_key_prevents_duplicate_orders`
  - ✅ `test_checkout_min_selling_price_requires_override_permission`
  - ✅ `test_checkout_discount_requires_pos_discount_permission`
  - ✅ `test_stock_reconcile_runs_clean_after_pos_checkout_scenario`

### 2.5 إدارة جلسات POS
- **الاختبارات:**
  - ✅ `test_open_pos_session_creates_new_session_for_cashier`
  - ✅ `test_cannot_open_second_pos_session_while_first_is_open`
  - ✅ `test_close_pos_session_updates_status_and_calculates_difference`
  - ✅ `test_cashier_cannot_open_new_session_before_closing_previous` (PosSessionTest)
  - ✅ `test_cashier_can_open_new_session_after_closing_previous` (PosSessionTest)

### 2.6 إدارة الخصومات (CRUD)
- **الاختبارات:**
  - ✅ `test_discounts_index_store_update_and_delete_lifecycle` (SaleScreensTest)

### 2.7 إدارة الشحنات (Index + Store + Show + Update)
- **الاختبارات:**
  - ✅ `test_shipments_index_requires_permission_and_returns_200`
  - ✅ `test_store_shipment_creates_record_linked_to_sale_order`
  - ✅ `test_show_and_update_shipment_status_lifecycle`
  - ✅ `test_branch_isolation_in_shipments`

### 2.8 دورة حياة عروض الأسعار بالكامل (Quotations Lifecycle) ✅
- **ما يفعله:** دورة كاملة: إنشاء، تعديل، حذف، تغيير الحالة (مسودة، مرسل، مقبول، مرفوض، منتهي)، والتحويل إلى فاتورة بيع مع ربط `source_quotation_id` وحماية العروض المقبولة والمنتهية.
- **الاختبارات (QuotationLifecycleTest — 12 اختباراً):**
  - ✅ `test_quotation_can_be_updated_with_new_lines_and_recalculates_totals`
  - ✅ `test_accepted_quotation_cannot_be_updated`
  - ✅ `test_quotation_can_be_deleted_if_not_accepted`
  - ✅ `test_accepted_quotation_cannot_be_deleted`
  - ✅ `test_quotation_convert_to_sale_sets_source_and_updates_status_to_accepted`
  - ✅ `test_quotation_cannot_be_converted_twice`
  - ✅ `test_rejected_quotation_cannot_be_converted`
  - ✅ `test_expired_quotation_cannot_be_converted`
  - ✅ `test_quotation_status_update_sent_rejected_expired`
  - ✅ `test_accepted_status_cannot_be_changed_after_conversion`
  - ✅ `test_quotation_edit_screen_renders_for_unaccepted_quotation`
  - ✅ `test_quotation_edit_screen_redirects_for_accepted_quotation`

### 2.9 دورة مسودات البيع بالكامل (Sale Drafts Lifecycle) ✅
- **ما يفعله:** دورة كاملة للمسودات: إنشاء، تعديل، حذف، عرض تفاصيل، دعم فلاتر التواريخ والفرع، والتحويل/الترحيل إلى فاتورة بيع.
- **الاختبارات (SaleDraftLifecycleTest — 5 اختبارات):**
  - ✅ `test_draft_show_page_requires_permission_and_renders_200`
  - ✅ `test_draft_edit_page_requires_permission_and_renders_200`
  - ✅ `test_draft_can_be_updated_and_recalculates_totals`
  - ✅ `test_draft_index_supports_date_filters`
  - ✅ `test_draft_can_be_deleted`

### 2.10 ملخص الوردية وتفصيل المدفوعات في POS (Shift Summary) ✅
- **ما يفعله:** تفصيل المدفوعات لكل وسيلة دفع (نقد، شبكة، إلخ) في تفاصيل الجلسة `SessionShow`، ونافذة منبثقة تفاعلية في شاشة POS تعرض ملخص الوردية المباشر للكاشير مع الرصيد الدفتري المتوقع.
- **الاختبارات (PosSessionSummaryTest — اختباران):**
  - ✅ `test_session_show_includes_payment_breakdown_by_method`
  - ✅ `test_pos_screen_includes_live_shift_summary`

---

## 3. الوظائف المكتملة جزئياً ⚠️

| الوظيفة | ما يعمل | ما ينقصه | الدفعة |
|---------|---------|---------|--------|
| قائمة المبيعات | قائمة + فلاتر + metrics + حذف | إجراءات (طباعة، نسخ، بريد) | D7 |
| صفحة Show الفاتورة | عرض كامل + إضافة دفعة + المرتجعات | عرض الشحنات | D6 |
| شاشة POS | checkout كامل + ملخص الوردية + 11 اختبار | Hold, مسودة من POS, عرض سعر من POS | D5 |

---

## 4. الوظائف غير المنفذة / Placeholder ❌

| الوظيفة | المسار | الملاحظة |
|---------|--------|---------|
| استيراد المبيعات | `/sales/import` | `renderModule()` placeholder |
| تقرير مشتريات/مبيعات | `/sales/purchases-and-sales` | placeholder |
| تقرير سجل المدفوعات | `/sales/reports/sales-report` | placeholder |
| تقرير ZATCA | `/sales/electronic-invoice` | حقول موجودة — منطق إرسال غير مبني |
| تقرير مبيعات المنتجات | `/sales/reports/products-sales` | placeholder |
| تقرير مرتجع المنتجات | `/sales/reports/products-returns` | placeholder |
| المرتجع المباشر | `return_type='direct'` | `original_sale_id` إلزامي حالياً |
| تغيير حالة الاسترداد | `PATCH /sales/returns/{id}/refund-method` | لا route |
| حذف المرتجع | `DELETE /sales/returns/{id}` | لا route |
| Hold في POS | — | لا منطق |
| حالة `packed` في الشحنات | `shipments.status` | غير موجودة في ENUM |
| `delivered_to` في الشحنات | `shipments.delivered_to` | العمود غير موجود |
| مركز التكلفة في البيع | `sale_orders.cost_center_id` | موجود في purchases فقط |

---

## 5. الاختبارات الموجودة — الجدول الكامل

### `SaleOrderTest.php` (PhaseC2) — 13 اختبار

| # | الاسم | يختبر |
|---|-------|-------|
| 1 | `test_create_sale_order_for_regular_product_deducts_stock_and_records_cogs_cost` | مخزون + COGS |
| 2 | `test_create_sale_order_for_serial_product_transitions_serial_to_sold` | سيريال + مخزون |
| 3 | `test_sale_order_cannot_be_created_with_empty_lines` | validation |
| 4 | `test_prevent_selling_serial_not_in_stock` | حالة السيريال |
| 5 | `test_serial_count_mismatch_throws_exception` | عدد السيريالات |
| 6 | `test_sale_payment_lifecycle_and_paid_amount_sync` | حالة الدفع |
| 7 | `test_sub_ledger_written_on_credit_sale_and_reduced_on_payment_and_return` | دفتر الأستاذ المساعد |
| 8 | `test_sale_return_restores_stock_at_original_cost_adr17` | إعادة المخزون |
| 9 | `test_sale_return_serial_transitions_sold_to_returned_and_in_stock_with_actual_cost` | مرتجع سيريال |
| 10 | `test_prevent_returning_more_than_sold_quantity` | حماية الكمية |
| 11 | `test_header_and_line_discounts_calculated_correctly` | الخصومات |
| 12 | `test_quotation_creation_and_lines` | إنشاء عرض السعر |
| 13 | `test_sale_draft_creation_and_lines` | إنشاء مسودة |
| 14 | `test_sale_order_rejected_in_closed_fiscal_year` | السنة المالية |
| 15 | `test_sale_order_branch_isolation_and_scoping` | عزل الفروع |
| 16 | `test_sale_order_insufficient_stock_exception_inertia_and_json_responses` | استجابة المخزون |
| 17 | `test_sale_payment_sync_after_adding_two_payments_and_deleting_one` | تزامن المدفوعات |
| 18 | `test_product_price_group_price_adr20_variation_null` | ADR-20 |

### `PosCheckoutTest.php` (PhaseC2) — 7 اختبار

| # | الاسم | يختبر |
|---|-------|-------|
| 1 | `test_checkout_requires_open_cashier_session_and_binds_session_to_order_and_payments` | ربط الجلسة |
| 2 | `test_checkout_serial_product_requires_serial_per_unit_in_stock_in_session_warehouse` | سيريال POS |
| 3 | `test_checkout_multi_payment_cash_network_and_credit_limit_check` | دفع متعدد + حد الائتمان |
| 4 | `test_checkout_idempotency_key_prevents_duplicate_orders` | منع التكرار |
| 5 | `test_checkout_min_selling_price_requires_override_permission` | حماية السعر الأدنى |
| 6 | `test_checkout_discount_requires_pos_discount_permission` | صلاحية الخصم |
| 7 | `test_stock_reconcile_runs_clean_after_pos_checkout_scenario` | توازن المخزون |

### `SaleScreensTest.php` + `PosScreensTest.php` (PhaseC2) — 19 اختبار (شاشات وواجهات)

| # | الاسم | يختبر |
|---|-------|-------|
| 1 | `test_sales_index_requires_permission_and_returns_200_for_admin` | صلاحية + 200 |
| 2 | `test_sales_create_page_requires_permission_and_returns_200_for_admin` | صلاحية + 200 |
| 3 | `test_sale_store_lifecycle_and_validation` | store + validation |
| 4 | `test_sale_show_page_and_payments_recording` | show + دفعة |
| 5 | `test_sale_payment_delete_updates_order_and_subledger` | حذف دفعة |
| 6 | `test_sale_returns_index_create_and_store_lifecycle` | مرتجع lifecycle |
| 7 | `test_quotations_index_create_and_store_lifecycle` | اقتباس lifecycle |
| 8 | `test_sale_drafts_index_create_and_store_lifecycle` | مسودة lifecycle |
| 9 | `test_discounts_index_store_update_and_delete_lifecycle` | خصومات CRUD |
| 10 | `test_branch_isolation_in_sales` | عزل الفروع |
| 11 | `test_pos_screen_requires_permission_and_returns_200_for_admin` | POS permission |
| 12 | `test_pos_screen_renders_with_open_session_and_catalog` | POS مع جلسة |
| 13 | `test_open_pos_session_creates_new_session_for_cashier` | فتح جلسة |
| 14 | `test_cannot_open_second_pos_session_while_first_is_open` | منع جلستين |
| 15 | `test_close_pos_session_updates_status_and_calculates_difference` | إغلاق جلسة |
| 16 | `test_pos_sessions_list_requires_permission_and_returns_200` | قائمة جلسات |
| 17 | `test_pos_session_show_renders_200_with_session_data` | تفاصيل جلسة |
| 18 | `test_cannot_open_pos_session_in_closed_fiscal_year` | سنة مالية مغلقة |
| 19 | `test_shipments_index_requires_permission_and_returns_200` | شحنات index |
| 20 | `test_store_shipment_creates_record_linked_to_sale_order` | إنشاء شحنة |
| 21 | `test_show_and_update_shipment_status_lifecycle` | تحديث حالة شحنة |
| 22 | `test_branch_isolation_in_shipments` | عزل فروع شحنات |
| 23 | `test_pos_session_shows_sales_linked_to_it` | مبيعات الجلسة |
| 24 | `test_pos_checkout_endpoint_creates_order_and_returns_json` | POS endpoint |

### `PosSessionTest.php` (PhaseA) — 2 اختبار
| # | الاسم |
|---|-------|
| 1 | `test_cashier_cannot_open_new_session_before_closing_previous` |
| 2 | `test_cashier_can_open_new_session_after_closing_previous` |

**إجمالي الاختبارات: 51 اختبار في 4 ملفات**

---

## 6. القرارات المعمارية المفتوحة (تتطلب موافقة)

| # | القرار | البدائل | التأثير |
|---|--------|---------|---------|
| 1 | هل يدعم المرتجع المباشر (بلا فاتورة)؟ | أ) دائماً مرتبط بفاتورة (الوضع الحالي) ب) `original_sale_id` nullable + `return_type` | Migration + تعديل SaleService |
| 2 | تخزين Hold في POS: `localStorage` أم جدول DB؟ | أ) localStorage (بسيط) ب) `pos_held_orders` جدول (أشمل) | في حالة ب: migration جديد |
| 3 | مركز التكلفة في المبيعات: هل يُضاف؟ | أ) نعم مثل المشتريات ب) لا (غير مطلوب للعميل) | Migration + واجهة |
| 4 | شروط الدفع في المبيعات: هل تُضاف؟ | أ) نعم ب) لا (الاقتباس يتضمنها ضمنياً) | Migration |

---

## 7. البنية الحالية لقاعدة البيانات — موديول المبيعات

### الجداول الموجودة مع الأعمدة الرئيسية

**`sale_orders`:**
`id, order_number, date, fiscal_year_id, pos_session_id, contact_id, branch_id, warehouse_id, user_id, representative_id, shipping_company_id, discount_id, subtotal, discount_type, discount_value, discount_amount, tax_amount, shipping_amount, total_amount, paid_amount, payment_status [unpaid|partial|paid], status [confirmed|shipped|completed|cancelled], source_draft_id, source_quotation_id, zatca_uuid, invoice_hash, qr_code, zatca_status, zatca_submitted_at, notes, timestamps, soft_deletes`

**`sale_order_lines`:**
`id, sale_order_id, product_id, variation_id, discount_id, quantity, unit_id, unit_price, discount_type, discount_value, discount_amount, tax_id, tax_amount, total_amount, cost_price, warranty_expires_at, notes, timestamps`

**`quotations`:**
`id, quotation_number, date, expiry_date, fiscal_year_id, contact_id, branch_id, warehouse_id, user_id, subtotal, discount_amount, tax_amount, total_amount, status [draft|sent|accepted|rejected|expired], notes, timestamps`

**`sale_drafts`:**
`id, draft_number, date, fiscal_year_id, contact_id, branch_id, warehouse_id, user_id, subtotal, discount_amount, tax_amount, total_amount, notes, timestamps`

**`sale_returns`:**
`id, return_number, date, fiscal_year_id, original_sale_id [NOT NULL], contact_id, branch_id, warehouse_id, user_id, total_amount, tax_amount, status [draft|confirmed|cancelled], refund_method [cash|credit|replacement], notes, timestamps`

**`shipments`:**
`id, sale_order_id, shipping_company_id, tracking_number, shipped_at, delivered_at, shipping_cost, status [pending|shipped|delivered|returned], notes, timestamps`

**`pos_sessions`:**
`id, session_number, branch_id, warehouse_id, treasury_id, user_id, fiscal_year_id, opened_at, closed_at, opening_balance, expected_closing, actual_closing, difference, status [open|closed], notes, timestamps`

**`discounts`:**
`id, name, type [percentage|fixed], value, applies_to [all|category|product|contact_group], target_id, start_date, end_date, min_amount, is_active, timestamps`

---

## 8. التشغيل والاختبار

```bash
# تشغيل كل اختبارات المبيعات
php artisan test --filter="SaleOrderTest|PosCheckoutTest|SaleScreensTest|PosScreensTest|PosSessionTest"

# تشغيل اختبار محدد
php artisan test --filter="test_checkout_multi_payment_cash_network_and_credit_limit_check"

# بناء الواجهات
npm run build

# تطوير مباشر
npm run dev
```

