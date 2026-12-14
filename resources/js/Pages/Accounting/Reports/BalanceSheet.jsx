import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Landmark, CheckCircle2, AlertCircle, Printer } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function BalanceSheetReport({ report, branches = [], filters = {}, can = {} }) {
    const [asOf, setAsOf] = useState(filters.as_of || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    const apply = (e) => {
        e?.preventDefault();
        router.get('/accounting/reports/balance-sheet', {
            as_of: asOf || undefined,
            branch_id: branchId || undefined,
        }, { preserveState: true });
    };

    return (
        <AppLayout title="قائمة المركز المالي">
            <Head title="قائمة المركز المالي" />

            <PageHeader
                title="قائمة المركز المالي (الميزانية العمومية)"
                icon={Landmark}
                actions={
                    <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 print:hidden">
                        <Printer size={15} />
                        <span>طباعة</span>
                    </button>
                }
            />

            <AccountingTabs active="reports" />

            <form onSubmit={apply} className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end print:hidden">
                <div className="md:col-span-4">
                    <label className="block text-xs font-bold text-slate-700 mb-1">كما في تاريخ</label>
                    <input type="date" value={asOf} onChange={(e) => setAsOf(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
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

            <div className="mb-4">
                {report?.is_balanced ? (
                    <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                        <CheckCircle2 size={15} />
                        <span>الميزانية متوازنة (الأصول = الالتزامات + حقوق الملكية)</span>
                    </span>
                ) : (
                    <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 text-red-700 border border-red-200 text-xs font-bold">
                        <AlertCircle size={15} />
                        <span>يوجد فرق في الميزانية قدره: {fmt(report?.difference)}</span>
                    </span>
                )}
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-5 max-w-4xl">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3">
                    <h2 className="text-base font-black text-slate-800 border-b border-slate-100 pb-2">الأصول</h2>
                    <div className="flex justify-between text-sm font-black pt-2">
                        <span>إجمالي الأصول</span>
                        <span className="font-mono text-[#1E6CB6] tabular-nums">{fmt(report?.assets)}</span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3">
                    <h2 className="text-base font-black text-slate-800 border-b border-slate-100 pb-2">الالتزامات وحقوق الملكية</h2>
                    <div className="flex justify-between text-sm">
                        <span className="text-slate-600 font-bold">إجمالي الالتزامات</span>
                        <span className="font-mono font-bold tabular-nums">{fmt(report?.liabilities)}</span>
                    </div>
                    <div className="flex justify-between text-sm">
                        <span className="text-slate-600 font-bold">حقوق الملكية</span>
                        <span className="font-mono font-bold tabular-nums">{fmt(report?.equity)}</span>
                    </div>
                    <div className="flex justify-between text-sm">
                        <span className="text-slate-600 font-bold">صافي نتيجة الفترة</span>
                        <span className="font-mono font-bold tabular-nums">{fmt(report?.net_profit)}</span>
                    </div>
                    <div className="flex justify-between text-sm font-black border-t border-slate-200 pt-2">
                        <span>إجمالي الالتزامات وحقوق الملكية</span>
                        <span className="font-mono text-[#1E6CB6] tabular-nums">{fmt(report?.liabilities_and_equity)}</span>
                    </div>
                </div>
            </div>

            {report?.is_custom && report?.items?.length > 0 && (
                <div className="mt-5 max-w-4xl bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    <div className="px-5 py-3 bg-slate-50 border-b border-slate-200 text-sm font-black text-slate-800">
                        بنود المركز المالي المخصصة
                    </div>
                    <div className="divide-y divide-slate-100">
                        {report.items.map((item) => (
                            <div
                                key={item.id}
                                className={`px-5 py-3 flex items-center justify-between text-sm ${
                                    item.item_type === 'formula' ? 'bg-slate-50/70 font-black' : 'font-semibold'
                                }`}
                            >
                                <span className="text-slate-800">{item.name}</span>
                                <span className="font-mono text-[#1E6CB6] tabular-nums">{fmt(item.amount)}</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
