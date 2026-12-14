import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Scale, CheckCircle2, Edit3, Trash2, ArrowRight, AlertCircle } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function BudgetShow({ budget, comparison, can = {} }) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const lines = comparison?.lines || [];
    const totals = comparison?.totals || {};

    return (
        <AppLayout title={`مقارنة الميزانية: ${budget.name}`}>
            <Head title={`مقارنة الميزانية: ${budget.name}`} />

            <PageHeader
                title={budget.name}
                subtitle={`السنة المالية: ${budget.fiscal_year?.name || '—'} | الفرع: ${budget.branch?.name || '—'} | ${String(budget.start_date).slice(0, 10)} إلى ${String(budget.end_date).slice(0, 10)}`}
                icon={Scale}
                actions={
                    <div className="flex items-center gap-2">
                        {budget.status === 'draft' && can.approve && (
                            <button type="button" onClick={() => router.post(`/accounting/budgets/${budget.id}/approve`)} className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-xs font-bold cursor-pointer" style={{ background: 'var(--color-action)' }}>
                                <CheckCircle2 size={14} />
                                <span>اعتماد الميزانية</span>
                            </button>
                        )}
                        {budget.status === 'draft' && can.edit && (
                            <Link href={`/accounting/budgets/${budget.id}/edit`} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                                <Edit3 size={14} />
                                <span>تعديل</span>
                            </Link>
                        )}
                        {budget.status === 'draft' && can.delete && (
                            <button type="button" onClick={() => router.delete(`/accounting/budgets/${budget.id}`)} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold cursor-pointer">
                                <Trash2 size={14} />
                                <span>حذف</span>
                            </button>
                        )}
                        <Link href="/accounting/budgets" className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">
                            <ArrowRight size={14} />
                            <span>العودة</span>
                        </Link>
                    </div>
                }
            />

            <AccountingTabs active="budgets" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                <th className="px-3 py-3">الكود</th>
                                <th className="px-3 py-3">الحساب</th>
                                <th className="px-3 py-3">التقديري</th>
                                <th className="px-3 py-3">الفعلي</th>
                                <th className="px-3 py-3">الانحراف (القيمة)</th>
                                <th className="px-3 py-3">الانحراف (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            {lines.map((l) => (
                                <tr key={l.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                    <td className="px-3 py-2.5 font-mono font-bold text-slate-800">{l.account_code}</td>
                                    <td className="px-3 py-2.5 font-bold text-slate-800">{l.account_name}</td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{fmt(l.planned)}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{fmt(l.actual)}</td>
                                    <td className={`px-3 py-2.5 font-mono font-bold tabular-nums ${l.variance > 0 ? 'text-amber-700' : l.variance < 0 ? 'text-emerald-700' : 'text-slate-700'}`}>
                                        {fmt(l.variance)}
                                    </td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{l.variance_pct !== null && l.variance_pct !== undefined ? `${l.variance_pct}%` : '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <td colSpan={2} className="px-4 py-3 text-left">الإجماليات:</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.planned)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.actual)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.variance)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{totals.variance_pct !== null && totals.variance_pct !== undefined ? `${totals.variance_pct}%` : '—'}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
