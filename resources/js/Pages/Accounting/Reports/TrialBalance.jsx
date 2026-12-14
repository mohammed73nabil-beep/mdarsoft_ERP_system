import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Scale, CheckCircle2, AlertCircle, Printer } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function TrialBalanceReport({ report, branches = [], filters = {}, can = {} }) {
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [accountType, setAccountType] = useState(filters.account_type || 'all');

    const apply = (e) => {
        e?.preventDefault();
        router.get('/accounting/reports/trial-balance', {
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            branch_id: branchId || undefined,
            account_type: accountType !== 'all' ? accountType : undefined,
        }, { preserveState: true });
    };

    const totals = report?.totals || {};

    return (
        <AppLayout title="ميزان المراجعة">
            <Head title="ميزان المراجعة" />

            <PageHeader
                title="ميزان المراجعة"
                icon={Scale}
                actions={
                    <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 print:hidden">
                        <Printer size={15} />
                        <span>طباعة</span>
                    </button>
                }
            />

            <AccountingTabs active="reports" />

            <form onSubmit={apply} className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end print:hidden">
                <div className="md:col-span-3">
                    <label className="block text-xs font-bold text-slate-700 mb-1">من تاريخ</label>
                    <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
                </div>
                <div className="md:col-span-3">
                    <label className="block text-xs font-bold text-slate-700 mb-1">إلى تاريخ</label>
                    <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
                </div>
                <div className="md:col-span-2">
                    <label className="block text-xs font-bold text-slate-700 mb-1">نوع الحساب</label>
                    <select value={accountType} onChange={(e) => setAccountType(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                        <option value="all">الكل</option>
                        <option value="asset">الأصول</option>
                        <option value="liability">الالتزامات</option>
                        <option value="equity">حقوق الملكية</option>
                        <option value="revenue">الإيرادات</option>
                        <option value="expense">المصروفات</option>
                    </select>
                </div>
                {can.view_all_branches && branches.length > 0 && (
                    <div className="md:col-span-2">
                        <label className="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                        <select value={branchId} onChange={(e) => setBranchId(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                            <option value="">كل الفروع</option>
                            {branches.map((b) => <option key={b.id} value={String(b.id)}>{b.name}</option>)}
                        </select>
                    </div>
                )}
                <div className="md:col-span-2">
                    <button type="submit" className="w-full px-4 py-2 rounded-xl text-white text-sm font-bold cursor-pointer" style={{ background: 'var(--color-action)' }}>
                        تحديث
                    </button>
                </div>
            </form>

            <div className="mb-4">
                {report?.is_balanced ? (
                    <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                        <CheckCircle2 size={15} />
                        <span>ميزان المراجعة متوازن</span>
                    </span>
                ) : (
                    <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 text-red-700 border border-red-200 text-xs font-bold">
                        <AlertCircle size={15} />
                        <span>ميزان المراجعة غير متوازن</span>
                    </span>
                )}
            </div>

            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                <th className="px-3 py-3">الكود</th>
                                <th className="px-3 py-3">اسم الحساب</th>
                                <th className="px-3 py-3">أول المدة (مدين)</th>
                                <th className="px-3 py-3">أول المدة (دائن)</th>
                                <th className="px-3 py-3">حركة الفترة (مدين)</th>
                                <th className="px-3 py-3">حركة الفترة (دائن)</th>
                                <th className="px-3 py-3">آخر المدة (مدين)</th>
                                <th className="px-3 py-3">آخر المدة (دائن)</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(report?.rows || []).length > 0 ? report.rows.map((r) => (
                                <tr key={r.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                    <td className="px-3 py-2.5 font-mono font-bold text-slate-800">{r.code}</td>
                                    <td className="px-3 py-2.5 font-bold text-slate-800">{r.name}</td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{fmt(r.opening_debit)}</td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{fmt(r.opening_credit)}</td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{fmt(r.period_debit)}</td>
                                    <td className="px-3 py-2.5 font-mono tabular-nums">{fmt(r.period_credit)}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{fmt(r.closing_debit)}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{fmt(r.closing_credit)}</td>
                                </tr>
                            )) : (
                                <tr><td colSpan={8} className="px-6 py-10 text-center text-slate-500">لا توجد حركات مطابقة.</td></tr>
                            )}
                        </tbody>
                        <tfoot>
                            <tr className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <td colSpan={2} className="px-4 py-3 text-left">الإجماليات:</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.opening_debit)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.opening_credit)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.period_debit)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums">{fmt(totals.period_credit)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums text-[#1E6CB6]">{fmt(totals.closing_debit)}</td>
                                <td className="px-3 py-3 font-mono tabular-nums text-[#1E6CB6]">{fmt(totals.closing_credit)}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
