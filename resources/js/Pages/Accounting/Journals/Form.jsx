import React, { useMemo } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import {
    BookOpenCheck,
    Plus,
    Trash2,
    Save,
    CheckCircle2,
    AlertCircle,
    ArrowRight,
    Eye,
} from 'lucide-react';

function toScaledUnits(val) {
    const num = Number(val || 0);
    if (!Number.isFinite(num) || num < 0) return 0;
    return Math.round(num * 10000);
}

function formatScaled(units) {
    return (units / 10000).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }) + ' ر.س';
}

const emptyLine = () => ({
    account_id: '',
    cost_center_id: '',
    description: '',
    debit: '',
    credit: '',
});

export default function JournalEntryForm({
    accounts = [],
    costCenters = [],
    branches = [],
    defaultBranchId = null,
    canViewAllBranches = false,
    mode = 'create',
    defaultSubtype = 'manual',
    entry = null,
}) {
    const { errors: pageErrors = {} } = usePage().props;
    const isEdit = mode === 'edit' && Boolean(entry);

    const initialLines = isEdit && entry?.lines?.length >= 2
        ? entry.lines.map((l) => ({
            account_id: String(l.account_id || ''),
            cost_center_id: l.cost_center_id ? String(l.cost_center_id) : '',
            description: l.description || '',
            debit: Number(l.debit) > 0 ? String(l.debit) : '',
            credit: Number(l.credit) > 0 ? String(l.credit) : '',
        }))
        : [emptyLine(), emptyLine()];

    const { data, setData, post, put, processing, errors, transform } = useForm({
        date: isEdit ? entry.date : new Date().toISOString().slice(0, 10),
        branch_id: isEdit ? String(entry.branch_id || '') : String(defaultBranchId || ''),
        entry_subtype: isEdit ? (entry.entry_subtype === 'opening_balance' ? 'opening_balance' : 'manual') : defaultSubtype,
        description: isEdit ? (entry.description || '') : '',
        lines: initialLines,
    });

    const totals = useMemo(() => {
        let debitUnits = 0;
        let creditUnits = 0;
        (data.lines || []).forEach((l) => {
            debitUnits += toScaledUnits(l.debit);
            creditUnits += toScaledUnits(l.credit);
        });
        const diffUnits = Math.abs(debitUnits - creditUnits);
        const balanced = debitUnits > 0 && debitUnits === creditUnits;
        return { debitUnits, creditUnits, diffUnits, balanced };
    }, [data.lines]);

    const addLine = () => {
        setData('lines', [...data.lines, emptyLine()]);
    };

    const removeLine = (index) => {
        if (data.lines.length <= 2) return;
        setData('lines', data.lines.filter((_, i) => i !== index));
    };

    const updateLine = (index, field, value) => {
        const next = data.lines.map((line, idx) => {
            if (idx !== index) return line;
            const updated = { ...line, [field]: value };
            if (field === 'debit' && Number(value) > 0) {
                updated.credit = '';
            } else if (field === 'credit' && Number(value) > 0) {
                updated.debit = '';
            }
            return updated;
        });
        setData('lines', next);
    };

    const submitEntry = (saveAsDraft) => {
        transform((formData) => ({
            ...formData,
            save_as_draft: saveAsDraft,
            lines: formData.lines.map((l) => ({
                account_id: l.account_id ? Number(l.account_id) : '',
                cost_center_id: l.cost_center_id ? Number(l.cost_center_id) : null,
                description: l.description || null,
                debit: l.debit ? Number(l.debit) : 0,
                credit: l.credit ? Number(l.credit) : 0,
            })),
        }));

        if (isEdit) {
            put(`/accounting/journals/${entry.id}`);
        } else {
            post('/accounting/journals');
        }
    };

    const isOpening = data.entry_subtype === 'opening_balance';
    const pageTitle = isEdit
        ? (isOpening ? `تعديل القيد الافتتاحي: ${entry.entry_number}` : `تعديل مسودة القيد: ${entry.entry_number}`)
        : (isOpening ? 'إنشاء قيد افتتاحي جديد' : 'إنشاء قيد يومية جديد');

    return (
        <AppLayout title={pageTitle}>
            <Head title={pageTitle} />

            <PageHeader
                title={pageTitle}
                icon={BookOpenCheck}
                actions={
                    <div className="flex items-center gap-2">
                        {isEdit && (
                            <Link
                                href={`/accounting/journals/${entry.id}/print`}
                                className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold"
                            >
                                <Eye size={14} />
                                <span>عرض للطباعة</span>
                            </Link>
                        )}
                        <Link
                            href={isOpening ? '/accounting/opening-balances' : '/accounting/journals'}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold"
                        >
                            <ArrowRight size={14} />
                            <span>العودة للقائمة</span>
                        </Link>
                    </div>
                }
            />

            <AccountingTabs active={isOpening ? 'opening' : 'journals'} />

            {(pageErrors?.error || errors?.error || errors?.lines || errors?.status) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || errors.error || errors.lines || errors.status}</span>
                </div>
            )}

            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    submitEntry(false);
                }}
                className="space-y-5"
            >
                {/* بيانات رأس القيد */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الرقم المرجعي</label>
                            <input
                                type="text"
                                readOnly
                                value={isEdit ? entry.entry_number : 'توليد تلقائي عند الحفظ'}
                                className="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-600"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">تاريخ القيد *</label>
                            <input
                                type="date"
                                required
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            {errors.date && <p className="text-xs text-red-600 font-semibold mt-1">{errors.date}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">نوع القيد</label>
                            <select
                                value={data.entry_subtype}
                                onChange={(e) => setData('entry_subtype', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                            >
                                <option value="manual">قيد يومية يدوي</option>
                                <option value="opening_balance">قيد افتتاحي</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الفرع *</label>
                            <select
                                disabled={!canViewAllBranches}
                                value={data.branch_id}
                                onChange={(e) => setData('branch_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 disabled:bg-slate-100"
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={String(b.id)}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                            {errors.branch_id && <p className="text-xs text-red-600 font-semibold mt-1">{errors.branch_id}</p>}
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">ملاحظات القيد / البيان العام</label>
                        <textarea
                            rows={2}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="ملاحظات إضافية أو شرح القيد المحاسبي..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                </div>

                {/* جدول أسطر القيد */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                        <h2 className="text-base font-black text-slate-800">أطراف القيد المحاسبي</h2>
                        <button
                            type="button"
                            onClick={addLine}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold cursor-pointer"
                        >
                            <Plus size={14} />
                            <span>إضافة صف</span>
                        </button>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse text-sm">
                            <thead>
                                <tr
                                    className="text-xs font-bold border-b border-slate-200"
                                    style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}
                                >
                                    <th className="px-3 py-3 w-10 text-center">#</th>
                                    <th className="px-3 py-3 min-w-[230px]">الحساب *</th>
                                    <th className="px-3 py-3 min-w-[170px]">مركز التكلفة</th>
                                    <th className="px-3 py-3 min-w-[190px]">الوصف / ملاحظة السطر</th>
                                    <th className="px-3 py-3 w-36">مدين</th>
                                    <th className="px-3 py-3 w-36">دائن</th>
                                    <th className="px-3 py-3 w-14 text-center">حذف</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.lines.map((line, idx) => (
                                    <tr key={idx} className="border-b border-slate-100 align-top">
                                        <td className="px-3 py-2.5 text-center font-mono font-bold text-slate-500">
                                            {idx + 1}
                                        </td>
                                        <td className="px-3 py-2">
                                            <select
                                                required
                                                value={line.account_id}
                                                onChange={(e) => updateLine(idx, 'account_id', e.target.value)}
                                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                                            >
                                                <option value="">يرجى الاختيار</option>
                                                {accounts.map((acc) => (
                                                    <option key={acc.id} value={String(acc.id)}>
                                                        {acc.code} - {acc.name_ar || acc.name}
                                                    </option>
                                                ))}
                                            </select>
                                            {errors[`lines.${idx}.account_id`] && (
                                                <p className="text-xs text-red-600 font-semibold mt-1">
                                                    {errors[`lines.${idx}.account_id`]}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <select
                                                value={line.cost_center_id}
                                                onChange={(e) => updateLine(idx, 'cost_center_id', e.target.value)}
                                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                                            >
                                                <option value="">بدون مركز تكلفة</option>
                                                {costCenters.map((cc) => (
                                                    <option key={cc.id} value={String(cc.id)}>
                                                        {cc.code} - {cc.name}
                                                    </option>
                                                ))}
                                            </select>
                                            {errors[`lines.${idx}.cost_center_id`] && (
                                                <p className="text-xs text-red-600 font-semibold mt-1">
                                                    {errors[`lines.${idx}.cost_center_id`]}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="text"
                                                value={line.description}
                                                onChange={(e) => updateLine(idx, 'description', e.target.value)}
                                                placeholder="بيان السطر..."
                                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                                            />
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={line.debit}
                                                onChange={(e) => updateLine(idx, 'debit', e.target.value)}
                                                placeholder="0.00"
                                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm font-mono text-slate-900 text-left focus:bg-white focus:border-blue-500 focus:outline-none"
                                            />
                                            {errors[`lines.${idx}.debit`] && (
                                                <p className="text-xs text-red-600 font-semibold mt-1">
                                                    {errors[`lines.${idx}.debit`]}
                                                </p>
                                            )}
                                        </td>
                                        <td className="px-3 py-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={line.credit}
                                                onChange={(e) => updateLine(idx, 'credit', e.target.value)}
                                                placeholder="0.00"
                                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-sm font-mono text-slate-900 text-left focus:bg-white focus:border-blue-500 focus:outline-none"
                                            />
                                        </td>
                                        <td className="px-3 py-2.5 text-center">
                                            <button
                                                type="button"
                                                disabled={data.lines.length <= 2}
                                                onClick={() => removeLine(idx)}
                                                className="p-1.5 rounded-lg text-red-600 hover:bg-red-50 disabled:opacity-30 cursor-pointer"
                                                title="حذف صف"
                                            >
                                                <Trash2 size={15} />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="bg-slate-50 border-t-2 border-slate-200 font-black text-sm">
                                    <td colSpan={4} className="px-4 py-3 text-left text-slate-700">
                                        الإجماليات والتوازن:
                                    </td>
                                    <td className="px-3 py-3 font-mono text-slate-900 tabular-nums">
                                        {formatScaled(totals.debitUnits)}
                                    </td>
                                    <td className="px-3 py-3 font-mono text-slate-900 tabular-nums">
                                        {formatScaled(totals.creditUnits)}
                                    </td>
                                    <td className="px-3 py-3 text-center">
                                        {totals.balanced ? (
                                            <span className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-800">
                                                متوازن
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-red-100 text-red-800">
                                                فرق {formatScaled(totals.diffUnits)}
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {/* أزرار الحفظ */}
                    <div className="px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div className="text-sm font-bold">
                            {totals.balanced ? (
                                <span className="inline-flex items-center gap-1.5 text-emerald-700">
                                    <CheckCircle2 size={16} />
                                    <span>القيد متوازن وجاهز للحفظ والترحيل</span>
                                </span>
                            ) : (
                                <span className="inline-flex items-center gap-1.5 text-red-700">
                                    <AlertCircle size={16} />
                                    <span>يجب أن يتساوى إجمالي المدين مع إجمالي الدائن قبل الحفظ</span>
                                </span>
                            )}
                        </div>

                        <div className="flex items-center gap-2.5">
                            <button
                                type="button"
                                disabled={processing || !totals.balanced}
                                onClick={() => submitEntry(true)}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 text-sm font-bold disabled:opacity-50 cursor-pointer"
                            >
                                <Save size={15} />
                                <span>حفظ كمسودة</span>
                            </button>
                            <button
                                type="submit"
                                disabled={processing || !totals.balanced}
                                className="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-white text-sm font-bold shadow-2xs disabled:opacity-50 cursor-pointer"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <CheckCircle2 size={15} />
                                <span>{processing ? 'جاري الحفظ...' : 'حفظ وترحيل'}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
