import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { FileText, Search, Printer, FileSpreadsheet, Download } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const TABS = [
    { key: 'treasuries', label: 'أرصدة الخزائن' },
    { key: 'banks', label: 'أرصدة الحسابات البنكية' },
    { key: 'receipts_payments', label: 'المقبوضات والمدفوعات' },
    { key: 'transfers', label: 'التحويلات والإيداعات والسحوبات' },
    { key: 'checks', label: 'الشيكات وحالاتها' },
    { key: 'period_summary', label: 'إجمالي الحركات المالية' },
];

export default function FinancialReports({
    tab = 'treasuries',
    treasuryBalances = { rows: [], total_balance: 0 },
    bankBalances = { rows: [], total_balance: 0 },
    receiptsPayments = { rows: [], total_receipts: 0, total_payments: 0, net: 0 },
    transfersReport = { rows: [], total_deposits: 0, total_withdrawals: 0, total_transfers: 0 },
    checksReport = { rows: [], by_status: {}, total_amount: 0 },
    periodSummary = { rows: [], total_debit: 0, total_credit: 0 },
    branches = [],
    fiscalYears = [],
    filters = {},
    can = {},
}) {
    const [activeTab, setActiveTab] = useState(tab);
    const [state, setState] = useState({
        branch_id: filters.branch_id || '',
        fiscal_year_id: filters.fiscal_year_id || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
    });

    const applyFilter = (e) => {
        e?.preventDefault();
        router.get('/general-ledger/reports', { ...state, tab: activeTab }, { preserveState: true, replace: true });
    };

    const switchTab = (nextTab) => {
        setActiveTab(nextTab);
        router.get('/general-ledger/reports', { ...state, tab: nextTab }, { preserveState: true, replace: true });
    };

    const exportUrl = (type) => {
        const params = new URLSearchParams({ ...state, tab: activeTab, export: type });
        return `/general-ledger/reports?${params.toString()}`;
    };

    return (
        <AppLayout title="التقارير المالية وكشوف الأرصدة">
            <Head title="التقارير المالية" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="التقارير المالية وكشوف الأرصدة"
                    subtitle="تقارير أرصدة الخزائن والبنوك والمقبوضات والمدفوعات والتحويلات والشيكات وإجمالي حركات الفترة"
                    icon={FileText}
                    actions={
                        <div className="flex flex-wrap items-center gap-2 print:hidden">
                            <a
                                href={exportUrl('excel')}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold"
                            >
                                <FileSpreadsheet size={16} />
                                تصدير Excel
                            </a>
                            <a
                                href={exportUrl('csv')}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold"
                            >
                                <Download size={16} />
                                CSV
                            </a>
                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 text-white font-bold"
                            >
                                <Printer size={16} />
                                طباعة
                            </button>
                        </div>
                    }
                />

                {/* شريط التبويبات */}
                <div className="flex flex-wrap gap-2 print:hidden">
                    {TABS.map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => switchTab(t.key)}
                            className={`px-4 py-2.5 rounded-xl font-bold border transition ${
                                activeTab === t.key
                                    ? 'bg-[#1E6CB6] text-white border-[#1E6CB6]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {/* الفلاتر */}
                <form onSubmit={applyFilter} className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-end gap-3 print:hidden">
                    {can.view_all_branches && (
                        <div className="w-48">
                            <label className="block font-bold text-slate-700 mb-1">الفرع</label>
                            <select
                                value={state.branch_id}
                                onChange={(e) => setState({ ...state, branch_id: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                        </div>
                    )}
                    <div className="w-48">
                        <label className="block font-bold text-slate-700 mb-1">السنة المالية</label>
                        <select
                            value={state.fiscal_year_id}
                            onChange={(e) => setState({ ...state, fiscal_year_id: e.target.value })}
                            className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="">الكل</option>
                            {fiscalYears.map((fy) => (
                                <option key={fy.id} value={fy.id}>{fy.name}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="block font-bold text-slate-700 mb-1">من تاريخ</label>
                        <input
                            type="date"
                            value={state.date_from}
                            onChange={(e) => setState({ ...state, date_from: e.target.value })}
                            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label className="block font-bold text-slate-700 mb-1">إلى تاريخ</label>
                        <input
                            type="date"
                            value={state.date_to}
                            onChange={(e) => setState({ ...state, date_to: e.target.value })}
                            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <button
                        type="submit"
                        className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold"
                    >
                        <Search size={16} />
                        عرض
                    </button>
                </form>

                {/* محتوى التبويب النشط */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    {activeTab === 'treasuries' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">الخزينة</th>
                                    <th className="py-3 px-4">الفرع</th>
                                    <th className="py-3 px-4">الحساب المحاسبي</th>
                                    <th className="py-3 px-4">مدين</th>
                                    <th className="py-3 px-4">دائن</th>
                                    <th className="py-3 px-4">الرصيد</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {treasuryBalances.rows.map((r) => (
                                    <tr key={r.id}>
                                        <td className="py-2.5 px-4 font-bold">{r.name}</td>
                                        <td className="py-2.5 px-4">{r.branch_name}</td>
                                        <td className="py-2.5 px-4">{r.account_code} - {r.account_name}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{formatAmount(r.debit)}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{formatAmount(r.credit)}</td>
                                        <td className="py-2.5 px-4 tabular-nums font-black text-[#1E6CB6]">{formatAmount(r.balance)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={5} className="py-3 px-4">إجمالي أرصدة الخزائن (دون تكرار الحساب المشترك)</td>
                                    <td className="py-3 px-4 tabular-nums text-[#1E6CB6]">{formatAmount(treasuryBalances.total_balance)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    )}

                    {activeTab === 'banks' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">البنك</th>
                                    <th className="py-3 px-4">رقم الحساب</th>
                                    <th className="py-3 px-4">الفرع</th>
                                    <th className="py-3 px-4">الحساب المحاسبي</th>
                                    <th className="py-3 px-4">مدين</th>
                                    <th className="py-3 px-4">دائن</th>
                                    <th className="py-3 px-4">الرصيد</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {bankBalances.rows.map((r) => (
                                    <tr key={r.id}>
                                        <td className="py-2.5 px-4 font-bold">{r.bank_name}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{r.account_number}</td>
                                        <td className="py-2.5 px-4">{r.branch_name}</td>
                                        <td className="py-2.5 px-4">{r.account_code} - {r.account_name}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{formatAmount(r.debit)}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{formatAmount(r.credit)}</td>
                                        <td className="py-2.5 px-4 tabular-nums font-black text-emerald-700">{formatAmount(r.balance)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={6} className="py-3 px-4">إجمالي أرصدة الحسابات البنكية</td>
                                    <td className="py-3 px-4 tabular-nums text-emerald-700">{formatAmount(bankBalances.total_balance)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    )}

                    {activeTab === 'receipts_payments' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">رقم السند</th>
                                    <th className="py-3 px-4">النوع</th>
                                    <th className="py-3 px-4">التاريخ</th>
                                    <th className="py-3 px-4">القناة</th>
                                    <th className="py-3 px-4">الحساب المقابل</th>
                                    <th className="py-3 px-4">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {receiptsPayments.rows.map((r) => (
                                    <tr key={r.id}>
                                        <td className="py-2.5 px-4 font-bold">
                                            <Link href={r.url} className="text-[#1E6CB6]">{r.voucher_number}</Link>
                                        </td>
                                        <td className="py-2.5 px-4 font-bold">{r.type === 'receipt' ? 'قبض' : 'صرف'}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{r.date}</td>
                                        <td className="py-2.5 px-4">{r.channel}</td>
                                        <td className="py-2.5 px-4">{r.contra_account}</td>
                                        <td className="py-2.5 px-4 tabular-nums font-black">{formatAmount(r.amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={5} className="py-3 px-4">
                                        إجمالي المقبوضات: {formatAmount(receiptsPayments.total_receipts)} | إجمالي المدفوعات:{' '}
                                        {formatAmount(receiptsPayments.total_payments)}
                                    </td>
                                    <td className="py-3 px-4 tabular-nums text-[#1E6CB6]">الصافي: {formatAmount(receiptsPayments.net)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    )}

                    {activeTab === 'transfers' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">رقم المستند</th>
                                    <th className="py-3 px-4">النوع</th>
                                    <th className="py-3 px-4">التاريخ</th>
                                    <th className="py-3 px-4">المصدر</th>
                                    <th className="py-3 px-4">الوجهة</th>
                                    <th className="py-3 px-4">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {transfersReport.rows.map((r) => (
                                    <tr key={r.id}>
                                        <td className="py-2.5 px-4 font-bold">
                                            <Link href={r.url} className="text-[#1E6CB6]">{r.transfer_number}</Link>
                                        </td>
                                        <td className="py-2.5 px-4 font-bold">
                                            {r.type === 'deposit' ? 'إيداع بنكي' : r.type === 'withdrawal' ? 'سحب بنكي' : 'تحويل بنكي'}
                                        </td>
                                        <td className="py-2.5 px-4 tabular-nums">{r.date}</td>
                                        <td className="py-2.5 px-4">{r.from_label}</td>
                                        <td className="py-2.5 px-4">{r.to_label}</td>
                                        <td className="py-2.5 px-4 tabular-nums font-black">{formatAmount(r.amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={6} className="py-3 px-4">
                                        إيداعات: {formatAmount(transfersReport.total_deposits)} | سحوبات:{' '}
                                        {formatAmount(transfersReport.total_withdrawals)} | تحويلات:{' '}
                                        {formatAmount(transfersReport.total_transfers)}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    )}

                    {activeTab === 'checks' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">رقم الشيك</th>
                                    <th className="py-3 px-4">النوع</th>
                                    <th className="py-3 px-4">الحالة</th>
                                    <th className="py-3 px-4">التاريخ</th>
                                    <th className="py-3 px-4">الجهة</th>
                                    <th className="py-3 px-4">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {checksReport.rows.map((r) => (
                                    <tr key={r.id}>
                                        <td className="py-2.5 px-4 font-bold">
                                            <Link href={r.url} className="text-[#1E6CB6]">{r.check_number}</Link>
                                        </td>
                                        <td className="py-2.5 px-4 font-bold">{r.type === 'received' ? 'وارد' : 'صادر'}</td>
                                        <td className="py-2.5 px-4 font-bold">{r.status}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{r.date}</td>
                                        <td className="py-2.5 px-4">{r.contact_name}</td>
                                        <td className="py-2.5 px-4 tabular-nums font-black">{formatAmount(r.amount)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={5} className="py-3 px-4">إجمالي الشيكات (باستثناء الملغاة)</td>
                                    <td className="py-3 px-4 tabular-nums text-[#1E6CB6]">{formatAmount(checksReport.total_amount)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    )}

                    {activeTab === 'period_summary' && (
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">نوع الحركة المحاسبية</th>
                                    <th className="py-3 px-4">عدد القيود</th>
                                    <th className="py-3 px-4">إجمالي المدين</th>
                                    <th className="py-3 px-4">إجمالي الدائن</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {periodSummary.rows.map((r, idx) => (
                                    <tr key={idx}>
                                        <td className="py-2.5 px-4 font-bold">{r.label}</td>
                                        <td className="py-2.5 px-4 tabular-nums">{r.entries_count}</td>
                                        <td className="py-2.5 px-4 tabular-nums text-emerald-700 font-bold">{formatAmount(r.total_debit)}</td>
                                        <td className="py-2.5 px-4 tabular-nums text-red-700 font-bold">{formatAmount(r.total_credit)}</td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={2} className="py-3 px-4">الإجمالي المتوازن للفترة</td>
                                    <td className="py-3 px-4 tabular-nums text-emerald-700">{formatAmount(periodSummary.total_debit)}</td>
                                    <td className="py-3 px-4 tabular-nums text-red-700">{formatAmount(periodSummary.total_credit)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
