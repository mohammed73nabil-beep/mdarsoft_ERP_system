# تقرير إنجاز المهمة 2: دورة مسودات البيع (Draft Edit + Show + Date Filter)

## الحالة
**Status:** DONE

## Commit
- `8d6150e` feat(sales): complete sale drafts lifecycle (show, edit, update, date filters)

## ما تم تنفيذه
1. **الـ Backend Services:**
   - `SaleService::updateDraft`: تعديل بيانات مسودة البيع وحساب المجاميع وإعادة بناء أسطر المسودة.

2. **الـ Form Requests والـ Controllers:**
   - إنشاء `UpdateSaleDraftRequest` للتحقق من بيانات المسودة.
   - إضافة `show`, `edit`, `update` في `SaleDraftController`.
   - دعم الفلاتر الزمنية `start_date` و `end_date` وفلاتر `branch_id` و `contact_id` في `index`.

3. **الـ Routes:**
   - `GET /sales/drafts/{draft}`
   - `GET /sales/drafts/{draft}/edit`
   - `PUT /sales/drafts/{draft}`

4. **الـ Frontend (React / Inertia):**
   - إنشاء `resources/js/Pages/Sales/Drafts/Show.jsx` لعرض كامل تفاصيل المسودة مع أزرار الإجراءات (تحويل، تعديل، حذف، طباعة).
   - إنشاء `resources/js/Pages/Sales/Drafts/Edit.jsx` لتعديل بنود وبيانات المسودة وإعادة حساب المجاميع.
   - تحديث `resources/js/Pages/Sales/Drafts/Index.jsx` بإضافة فلاتر التاريخ والفرع وإجراءات الجدول (عرض، تحويل، تعديل، حذف).

5. **الاختبارات:**
   - إنشاء `tests/Feature/PhaseC2/SaleDraftLifecycleTest.php` يحتوي على 5 اختبارات غطت الـ Show والـ Edit والـ Update وفلاتر التاريخ والـ Delete.
   - نجاح 5/5 اختبارات في `SaleDraftLifecycleTest`.
   - نجاح 10/10 اختبارات في `SaleScreensTest`.

