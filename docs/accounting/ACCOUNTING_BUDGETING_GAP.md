# تقرير فجوات الميزانية التقديرية (SCR-09 — Budgeting)

## 1. ما أثبته المرجع (`ultra_soft_erp_accounts_module_spec.md`)
- شاشة **SCR-09 (الميزانية التقديرية)** ضمن موديول المحاسبة: قائمة الميزانيات + زر `+ إضافة` لتحديد وتتبع الموازنات التقديرية حسب السنة المالية.
- تقارير مقارنة الميزانية التقديرية بالفعلي في مركز التقارير.

## 2. ما أثبته الكود الحالي
- مسار `/accounts/budget` في `routes/web.php` كان Placeholder عبر `$renderModule(...)` مع صلاحية `accounts.budget.view` في `menu.config.js`.
- لا توجد جداول `budgets` أو `budget_lines` ولا خدمات أو واجهات للميزانيات.
- توجد بنية `FiscalYear`, `BranchScope`, `Account`, `JournalService::decimalToScaledUnits()`, و`journal_lines` كمصدر وحيد للأرقام الفعلية.

## 3. ما تم تنفيذه وتدقيقه
- جداول `budgets` و`budget_lines` مع عزل الفروع والسنة المالية وحالة الميزانية (`draft` / `approved`) ومنع تكرار الحساب داخل الميزانية الواحدة ومنع تكرار اسم الميزانية لنفس الفرع والسنة المالية.
- `BudgetService` لحساب الفعلي من `journal_lines` (للحسابات المربوطة في `posted`/`reversed` مع استبعاد `draft`) ومقارنته بالتقديري وحساب الانحراف بالقيمة والنسبة بنقاط الأساس الصحيحة (`intdiv`) دون `float` (مع إرجاع `null` عند الميزانية الصفرية وفعلي غير صفري).
- حماية الميزانية المعتمدة (`approved`) وبنودها (`BudgetLine`) من التعديل أو الحذف المباشر على مستوى النموذج والخدمة وطلبات HTTP، وحصر صلاحيات الإنشاء والتعديل والاعتماد والحذف بـ `accounting.budgets.*` دون تصعيد عبر `accounting.view`.
- واجهات React (`Accounting/Budgets/Index`, `Form`, `Show`) وربط `/accounts/budget` و`/accounting/budgets`.
- توثيق `created_by` و`approved_by` و`approved_at` على سجل الميزانية (مع تأجيل جدول سجل النشاطات العام `activity_logs` غير المنفذ في النظام حالياً).

## 4. ما تم تأجيله / يحتاج اعتماداً
- تعديل الميزانية المعتمدة عبر مسار إضافات/ملاحق ميزانية (Budget Revisions) مؤجل لعدم وجود تفاصيله في المرجع.
