import React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Scale, Plus, Trash2, Save, ArrowRight, AlertCircle } from 'lucide-react';

export default function BudgetForm({
    accounts = [],
    branches = [],
    fiscalYears = [],
    defaultBranchId = null,
    canViewAllBranches = false,
    mode = 'create',
    budget = null,
}) {
    const { errors: pageErrors = {} } = usePage().props;
    const isEdit = mode === 'edit' && Boolean(budget);
    const defaultFy = fiscalYears[0] || null;

    const { data, setData, post, put, processing, errors } = useForm({
        name: isEdit ? budget.name : '',
        branch_id: isEdit ? String(budget.branch_id) : String(defaultBranchId || branches[0]?.id || ''),
        fiscal_year_id: isEdit ? String(budget.fiscal_year_id) : String(defaultFy?.id || ''),
        period_type: isEdit ? budget.period_type : 'annual',
        start_date: isEdit ? String(budget.start_date).slice(0, 10) : (defaultFy ? String(defaultFy.start_date).slice(0, 10) : new Date().toISOString().slice(0, 10)),
        end_date: isEdit ? String(budget.end_date).slice(0, 10) : (defaultFy ? String(defaultFy.end_date).slice(0, 10) : new Date().toISOString().slice(0, 10)),
        notes: isEdit ? (budget.notes || '') : '',
        lines: isEdit && budget.lines?.length
            ? budget.lines.map((l) => ({ account_id: String(l.account_id), planned_amount: String(l.planned_amount), notes: l.notes || '' }))
            : [{ account_id: '', planned_amount: '', notes: '' }],
    });

    const addLine = () => setData('lines', [...data.lines, { account_id: '', planned_amount: '', notes: '' }]);
    const removeLine = (idx) => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };
    const updateLine = (idx, field, val) => {
        setData('lines', data.lines.map((l, i) => (i === idx ? { ...l, [field]: val } : l)));
    };

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(`/accounting/budgets/${budget.id}`);
        } else {
            post('/accounting/budgets');
        }
    };

    return (
        <AppLayout title={isEdit ? `تعديل ميزانية: ${budget.name}` : 'إنشاء ميزانية تقديرية'}>
            <Head title={isEdit ? 'تعديل ميزانية' : 'إنشاء ميزانية تقديرية'} />

            <PageHeader
                title={isEdit ? `تعديل ميزانية: ${budget.name}` : 'إنشاء ميزانية تقديرية'}
                icon={Scale}
                actions={
                    <Link href="/accounting/budgets" className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700">
                        <ArrowRight size={14} />
                        <span>العودة</span>
                    </Link>
                }
            />

            <AccountingTabs active="budgets" />

            {(pageErrors?.error || Object.keys(errors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} />
                    <span>{pageErrors.error || Object.values(errors)[0]}</span>
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">اسم الميزانية *</label>
                        <input type="text" required value={data.name} onChange={(e) => setData('name', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">السنة المالية *</label>
                        <select value={data.fiscal_year_id} onChange={(e) => setData('fiscal_year_id', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                            {fiscalYears.map((fy) => <option key={fy.id} value={String(fy.id)}>{fy.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">الفرع *</label>
                        <select disabled={!canViewAllBranches} value={data.branch_id} onChange={(e) => setData('branch_id', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm disabled:bg-slate-100">
                            {branches.map((b) => <option key={b.id} value={String(b.id)}>{b.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">نوع الفترة</label>
                        <select value={data.period_type} onChange={(e) => setData('period_type', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                            <option value="annual">سنوية</option>
                            <option value="quarterly">ربع سنوية</option>
                            <option value="monthly">شهرية</option>
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">من تاريخ *</label>
                        <input type="date" required value={data.start_date} onChange={(e) => setData('start_date', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">إلى تاريخ *</label>
                        <input type="date" required value={data.end_date} onChange={(e) => setData('end_date', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                        <h2 className="text-base font-black text-slate-800">بنود الميزانية التقديرية</h2>
                        <button type="button" onClick={addLine} className="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold cursor-pointer">
                            <Plus size={14} />
                            <span>إضافة بند</span>
                        </button>
                    </div>
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                <th className="px-3 py-3">الحساب *</th>
                                <th className="px-3 py-3 w-48">المبلغ التقديري *</th>
                                <th className="px-3 py-3">ملاحظات</th>
                                <th className="px-3 py-3 w-14 text-center">حذف</th>
                            </tr>
                        </thead>
                        <tbody>
                            {data.lines.map((line, idx) => (
                                <tr key={idx} className="border-b border-slate-100">
                                    <td className="px-3 py-2">
                                        <select required value={line.account_id} onChange={(e) => updateLine(idx, 'account_id', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm">
                                            <option value="">يرجى الاختيار</option>
                                            {accounts.map((a) => <option key={a.id} value={String(a.id)}>{a.code} - {a.name_ar || a.name}</option>)}
                                        </select>
                                    </td>
                                    <td className="px-3 py-2">
                                        <input type="number" step="0.01" min="0" required value={line.planned_amount} onChange={(e) => updateLine(idx, 'planned_amount', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm font-mono" />
                                    </td>
                                    <td className="px-3 py-2">
                                        <input type="text" value={line.notes} onChange={(e) => updateLine(idx, 'notes', e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm" />
                                    </td>
                                    <td className="px-3 py-2 text-center">
                                        <button type="button" disabled={data.lines.length <= 1} onClick={() => removeLine(idx)} className="p-1.5 text-red-600 disabled:opacity-30 cursor-pointer">
                                            <Trash2 size={15} />
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <div className="p-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                        <button type="submit" disabled={processing} className="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-white text-sm font-bold cursor-pointer" style={{ background: 'var(--color-action)' }}>
                            <Save size={16} />
                            <span>{processing ? 'جاري الحفظ...' : 'حفظ الميزانية'}</span>
                        </button>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
