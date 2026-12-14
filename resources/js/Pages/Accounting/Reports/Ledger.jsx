import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { BookOpen, Eye, Printer } from 'lucide-react';

function fmt(val) {
    return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ر.س';
}

export default function GeneralLedgerReport({ report, accounts = [], branches = [], filters = {}, can = {} }) {
    const [accountId, setAccountId] = useState(filters.account_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    const apply = (e) => {
        e?.preventDefault();
        router.get('/accounting/reports/ledger', {
            account_id: accountId || undefined,
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            branch_id: branchId || undefined,
        }, { preserveState: true });
    };

    return (
        <AppLayout title="دفتر الأستاذ العام">
            <Head title="دفتر الأستاذ العام" />

            <PageHeader
                title="دفتر الأستاذ العام (كشف حساب)"
                icon={BookOpen}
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
                    <label className="block text-xs font-bold text-slate-700 mb-1">الحساب</label>
                    <select value={accountId} onChange={(e) => setAccountId(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                        {accounts.map((a) => (
                            <option key={a.id} value={String(a.id)}>{a.code} - {a.name_ar || a.name}</option>
                        ))}
                    </select>
                </div>
                <div className="md:col-span-2">
                    <label className="block text-xs font-bold text-slate-700 mb-1">من تاريخ</label>
                    <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
                </div>
                <div className="md:col-span-2">
                    <label className="block text-xs font-bold text-slate-700 mb-1">إلى تاريخ</label>
                    <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono" />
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
                        عرض الكشف
                    </button>
                </div>
            </form>

            {report && (
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <span className="font-bold text-slate-500">الحساب: </span>
                            <span className="font-black text-slate-900">{report.account?.code} - {report.account?.name_ar || report.account?.name}</span>
                        </div>
                        <div className="flex items-center gap-6 font-mono font-bold">
                            <span>الرصيد الافتتاحي: {fmt(report.opening_balance)}</span>
                            <span className="text-[#1E6CB6]">الرصيد الختامي: {fmt(report.closing_balance)}</span>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse text-sm">
                            <thead>
                                <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                    <th className="px-3 py-3">التاريخ</th>
                                    <th className="px-3 py-3">رقم القيد</th>
                                    <th className="px-3 py-3">الفرع</th>
                                    <th className="px-3 py-3">البيان</th>
                                    <th className="px-3 py-3">مدين</th>
                                    <th className="px-3 py-3">دائن</th>
                                    <th className="px-3 py-3">الرصيد المتحرك</th>
                                </tr>
                            </thead>
                            <tbody>
                                {(report.rows || []).length > 0 ? report.rows.map((r) => (
                                    <tr key={r.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                        <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{r.date}</td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">
                                            <Link href={`/accounting/journals/${r.journal_entry_id}`} className="inline-flex items-center gap-1 font-mono font-bold text-[#1E6CB6] hover:underline">
                                                <Eye size={13} />
                                                <span>{r.entry_number}</span>
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">{r.branch_name}</td>
                                        <td className="px-3 py-2.5 text-slate-700">{r.description}</td>
                                        <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{r.debit > 0 ? fmt(r.debit) : '—'}</td>
                                        <td className="px-3 py-2.5 font-mono font-bold tabular-nums">{r.credit > 0 ? fmt(r.credit) : '—'}</td>
                                        <td className="px-3 py-2.5 font-mono font-black tabular-nums">{fmt(r.running_balance)}</td>
                                    </tr>
                                )) : (
                                    <tr><td colSpan={7} className="px-6 py-10 text-center text-slate-500">لا توجد حركات في هذه الفترة.</td></tr>
                                )}
                            </tbody>
                            <tfoot>
                                <tr className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                    <td colSpan={4} className="px-4 py-3 text-left">الإجماليات:</td>
                                    <td className="px-3 py-3 font-mono tabular-nums">{fmt(report.total_debit)}</td>
                                    <td className="px-3 py-3 font-mono tabular-nums">{fmt(report.total_credit)}</td>
                                    <td className="px-3 py-3 font-mono tabular-nums text-[#1E6CB6]">{fmt(report.closing_balance)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
