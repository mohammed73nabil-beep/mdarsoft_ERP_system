import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { TrendingUp, Settings2, Printer } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function IncomeStatementReport({ report, branches = [], filters = {}, can = {} }) {
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    const apply = (e) => {
        e?.preventDefault();
        router.get('/accounting/reports/income-statement', {
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            branch_id: branchId || undefined,
        }, { preserveState: true });
    };

    return (
        <AppLayout title="قائمة الدخل">
            <Head title="قائمة الدخل" />

            <PageHeader
                title="قائمة الدخل"
                icon={TrendingUp}
                actions={
                    <div className="flex items-center gap-2 print:hidden">
                        {can.builder && (
                            <Link href="/accounting/reports/builder?statement_type=income_statement" className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700">
                                <Settings2 size={15} />
                                <span>إعدادات البنود</span>
                            </Link>
                        )}
                        <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700">
                            <Printer size={15} />
                            <span>طباعة</span>
                        </button>
                    </div>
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
                {can.view_all_branches && branches.length > 0 && (
                    <div className="md:col-span-4">
                        <label className="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                        <select value={branchId} onChange={(e) => setBranchId(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                            <option value="">كل الفروع</option>
                            {branches.map((b) => <option key={b.id} value={String(b.id)}>{b.name}</option>)}
                        </select>
                    </div>
                )}
                <div className="md:col-span-2">
                    <button type="submit" className="w-full px-4 py-2 rounded-xl text-white text-sm font-bold cursor-pointer" style={{ background: 'var(--color-action)' }}>
                        عرض
                    </button>
                </div>
            </form>

            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden max-w-3xl">
                <table className="w-full text-right border-collapse text-sm">
                    <thead>
                        <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                            <th className="px-4 py-3">البند</th>
                            <th className="px-4 py-3 text-left">المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        {(report?.items || []).map((item) => (
                            <tr key={item.id} className={`border-b border-slate-100 ${item.item_type === 'formula' ? 'bg-slate-50 font-black' : ''}`}>
                                <td className="px-4 py-3 text-slate-800">{item.name}</td>
                                <td className="px-4 py-3 font-mono text-left tabular-nums">{fmt(item.amount)}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}
