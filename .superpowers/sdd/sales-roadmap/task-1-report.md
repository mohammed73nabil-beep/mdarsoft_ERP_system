# تقرير إنجاز المهمة 1: دورة عروض الأسعار (Quotation Lifecycle)

## الحالة
**Status:** DONE

## Commit
- `23b5e4f` feat(sales): complete quotation lifecycle (edit, delete, convert to sale, update status)

## ما تم تنفيذه
1. **الـ Backend Services:**
   - `SaleService::updateQuotation`: تعديل بيانات عرض السعر واستبدال الأسطر وحساب المجاميع، مع منع تعديل العروض المقبولة.
   - `SaleService::deleteQuotation`: حذف أسطر عرض السعر ثم حذف العرض مع منع حذف المقبول.
   - `SaleService::convertQuotationToSale`: تحويل عرض السعر إلى فاتورة بيع مع تمرير `source_quotation_id` وتحديث حالة الاقتباس إلى `accepted` داخل transaction مالي موحد.

2. **الـ Form Requests والـ Controllers:**
   - إنشاء `UpdateQuotationRequest` للتحقق من المدخلات.
   - إضافة `edit`, `update`, `destroy`, `convertToSale`, `updateStatus` إلى `QuotationController`.

3. **الـ Routes:**
   - `GET /sales/quotations/{quotation}/edit`
   - `PUT /sales/quotations/{quotation}`
   - `DELETE /sales/quotations/{quotation}`
   - `POST /sales/quotations/{quotation}/convert`
   - `POST /sales/quotations/{quotation}/status`

4. **الـ Frontend (React / Inertia):**
   - إنشاء صفحة `Sales/Quotations/Edit.jsx` بكامل وظائفها والتوافق مع RTL وتصميم النظام.
   - تحديث `Sales/Quotations/Show.jsx` لإضافة زر التحويل إلى فاتورة، التعديل، الحذف، وتغيير الحالة (إرسال/رفض).
   - تحديث `Sales/Quotations/Index.jsx` لعرض شارات الحالات وتوفير إجراءات سريعة (عرض، تحويل، تعديل، حذف).

5. **الاختبارات:**
   - إنشاء `tests/Feature/PhaseC2/QuotationLifecycleTest.php` يحتوي على 12 اختباراً تغطي كل الحالات.
   - نجاح 12/12 اختباراً في `QuotationLifecycleTest`.
   - نجاح 10/10 اختبارات في `SaleScreensTest` (عدم كسر أي سلوك سابق).
   - نجاح 18/18 اختباراً في `SaleOrderTest`.

