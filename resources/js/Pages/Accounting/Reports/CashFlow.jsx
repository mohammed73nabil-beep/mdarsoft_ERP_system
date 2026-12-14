import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Wallet, Info, Printer } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function CashFlowReport({ report, branches = [], filters = {}, can = {} }) {
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    const apply = (e) => {
        e?.preventDefault();
        router.get('/accounting/reports/cash-flow', {
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            branch_id: branchId || undefined,
        }, { preserveState: true });
    };

    return (
        <AppLayout title="قائمة التدفقات النقدية">
            <Head title="قائمة التدفقات النقدية" />

            <PageHeader
                title="قائمة التدفقات النقدية"
                icon={Wallet}
                actions={
                    <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 print:hidden">
                        <Printer size={15} />
                        <span>طباعة</span>
                    </button>
                }
            />

            <AccountingTabs active="reports" />

            <div className="mb-4 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-semibold flex items-center gap-2">
                <Info size={16} className="shrink-0" />
                <span>يعرض هذا التقرير صافي حركة النقدية وما في حكمها (الصندوق 1111، البنك 1121، الشبكة 1131)؛ التصنيف الثلاثي (تشغيلي/استثماري/تمويلي) مؤجل لعدم توفر حقول تصنيف التدفق على مستوى الحسابات.</span>
            </div>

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

            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden max-w-2xl">
                <table className="w-full text-right border-collapse text-sm">
                    <tbody>
                        <tr className="border-b border-slate-100">
                            <td className="px-4 py-3 font-bold text-slate-700">رصيد النقدية أول المدة</td>
                            <td className="px-4 py-3 font-mono font-bold text-left tabular-nums">{fmt(report?.opening_balance)}</td>
                        </tr>
                        <tr className="border-b border-slate-100">
                            <td className="px-4 py-3 font-bold text-emerald-700">إجمالي التدفقات الداخلة (مدين)</td>
                            <td className="px-4 py-3 font-mono font-bold text-emerald-700 text-left tabular-nums">{fmt(report?.total_inflow)}</td>
                        </tr>
                        <tr className="border-b border-slate-100">
                            <td className="px-4 py-3 font-bold text-red-700">إجمالي التدفقات الخارجة (دائن)</td>
                            <td className="px-4 py-3 font-mono font-bold text-red-700 text-left tabular-nums">{fmt(report?.total_outflow)}</td>
                        </tr>
                        <tr className="border-b border-slate-200 bg-slate-50 font-black">
                            <td className="px-4 py-3">صافي التغير في النقدية</td>
                            <td className="px-4 py-3 font-mono text-left tabular-nums">{fmt(report?.net_change)}</td>
                        </tr>
                        <tr className="bg-blue-50/50 font-black">
                            <td className="px-4 py-3 text-[#1E6CB6]">رصيد النقدية آخر المدة</td>
                            <td className="px-4 py-3 font-mono text-[#1E6CB6] text-left tabular-nums">{fmt(report?.closing_balance)}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppLayout>
    );
}
