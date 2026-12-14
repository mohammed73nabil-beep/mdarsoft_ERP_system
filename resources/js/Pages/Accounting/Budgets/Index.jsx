import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import Pagination from '@/Components/Sales/Pagination';
import { Scale, Plus, Eye, Edit3, Search, CheckCircle2, AlertCircle } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

const PERIOD_LABELS = { annual: 'سنوية', quarterly: 'ربع سنوية', monthly: 'شهرية' };

export default function BudgetsIndex({ budgets = { data: [] }, branches = [], filters = {}, can = {} }) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || 'all');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    const apply = (overrides = {}) => {
        const params = {
            search: overrides.search !== undefined ? overrides.search : search,
            status: overrides.status !== undefined ? overrides.status : status,
            branch_id: overrides.branch_id !== undefined ? overrides.branch_id : branchId,
        };
        if (!params.search) delete params.search;
        if (!params.status || params.status === 'all') delete params.status;
        if (!params.branch_id) delete params.branch_id;
        router.get('/accounting/budgets', params, { preserveState: true });
    };

    const rows = budgets?.data || [];

    return (
        <AppLayout title="الميزانية التقديرية">
            <Head title="الميزانية التقديرية" />

            <PageHeader
                title="الميزانية التقديرية"
                subtitle="إدارة الموازنات التقديرية ومقارنة الأداء الفعلي بالتقديري"
                icon={Scale}
                actions={
                    can.create && (
                        <Link href="/accounting/budgets/create" className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-sm font-bold shadow-2xs" style={{ background: 'var(--color-action)' }}>
                            <Plus size={16} />
                            <span>إضافة ميزانية</span>
                        </Link>
                    )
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

            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-4 flex flex-wrap gap-3 items-end">
                <div className="flex-1 min-w-[200px]">
                    <label className="block text-xs font-bold text-slate-700 mb-1">بحث</label>
                    <div className="relative">
                        <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                        <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && apply()} placeholder="اسم الميزانية..." className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-sm" />
                    </div>
                </div>
                <div className="w-40">
                    <label className="block text-xs font-bold text-slate-700 mb-1">الحالة</label>
                    <select value={status} onChange={(e) => { setStatus(e.target.value); apply({ status: e.target.value }); }} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                        <option value="all">الكل</option>
                        <option value="draft">مسودة</option>
                        <option value="approved">معتمدة</option>
                    </select>
                </div>
                {can.view_all_branches && branches.length > 0 && (
                    <div className="w-48">
                        <label className="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                        <select value={branchId} onChange={(e) => { setBranchId(e.target.value); apply({ branch_id: e.target.value }); }} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                            <option value="">كل الفروع</option>
                            {branches.map((b) => <option key={b.id} value={String(b.id)}>{b.name}</option>)}
                        </select>
                    </div>
                )}
                <button type="button" onClick={() => apply()} className="px-4 py-2 rounded-xl text-white text-sm font-bold cursor-pointer" style={{ background: 'var(--color-action)' }}>بحث</button>
            </div>

            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                <th className="px-3 py-3">اسم الميزانية</th>
                                <th className="px-3 py-3">السنة المالية</th>
                                <th className="px-3 py-3">الفرع</th>
                                <th className="px-3 py-3">الفترة</th>
                                <th className="px-3 py-3">من - إلى</th>
                                <th className="px-3 py-3">الإجمالي التقديري</th>
                                <th className="px-3 py-3">الحالة</th>
                                <th className="px-3 py-3">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length > 0 ? rows.map((b) => (
                                <tr key={b.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                    <td className="px-3 py-2.5 font-bold text-slate-800">{b.name}</td>
                                    <td className="px-3 py-2.5 font-mono text-slate-700">{b.fiscal_year?.name || '—'}</td>
                                    <td className="px-3 py-2.5 text-slate-700">{b.branch?.name || '—'}</td>
                                    <td className="px-3 py-2.5 text-slate-700">{PERIOD_LABELS[b.period_type] || b.period_type}</td>
                                    <td className="px-3 py-2.5 font-mono text-xs text-slate-600">{String(b.start_date).slice(0, 10)} / {String(b.end_date).slice(0, 10)}</td>
                                    <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{fmt(b.planned_total)}</td>
                                    <td className="px-3 py-2.5">
                                        {b.status === 'approved' ? (
                                            <span className="inline-flex px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">معتمدة</span>
                                        ) : (
                                            <span className="inline-flex px-2.5 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">مسودة</span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2.5">
                                        <div className="flex items-center gap-2">
                                            <Link href={`/accounting/budgets/${b.id}`} className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                                <Eye size={13} />
                                                <span>مقارنة</span>
                                            </Link>
                                            {b.status === 'draft' && can.edit && (
                                                <Link href={`/accounting/budgets/${b.id}/edit`} className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold">
                                                    <Edit3 size={13} />
                                                    <span>تعديل</span>
                                                </Link>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            )) : (
                                <tr><td colSpan={8} className="px-6 py-10 text-center text-slate-500">لا توجد ميزانيات مسجلة.</td></tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {budgets?.links && <Pagination paginator={budgets} label="ميزانية" />}
            </div>
        </AppLayout>
    );
}
