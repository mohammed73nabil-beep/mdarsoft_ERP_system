import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import { Wallet, Search, Printer, Download, FileSpreadsheet, ExternalLink } from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function TreasuryStatement({
    treasuries = [],
    selectedTreasury = null,
    statement = { opening_balance: 0, total_debit: 0, total_credit: 0, closing_balance: 0, rows: [] },
    branches = [],
    fiscalYears = [],
    filters = {},
    can = {},
}) {
    const [state, setState] = useState({
        treasury_id: filters.treasury_id || selectedTreasury?.id || '',
        branch_id: filters.branch_id || '',
        fiscal_year_id: filters.fiscal_year_id || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        entry_subtype: filters.entry_subtype || '',
    });

    const applyFilter = (e) => {
        e?.preventDefault();
        router.get('/general-ledger/treasury/statement', state, { preserveState: true, replace: true });
    };

    const exportUrl = (type) => {
        const params = new URLSearchParams({ ...state, export: type });
        return `/general-ledger/treasury/statement?${params.toString()}`;
    };

    return (
        <AppLayout title="كشف حركة الخزينة">
            <Head title="كشف حركة الخزينة" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="كشف حركة الخزينة"
                    subtitle={
                        selectedTreasury
                            ? `الخزينة: ${selectedTreasury.name} | الحساب: ${selectedTreasury.account?.code || ''} - ${
                                  selectedTreasury.account?.name_ar || selectedTreasury.account?.name || ''
                              }`
                            : 'استعراض الحركات المالية المرحّلة والرصيد الافتتاحي والختامي'
                    }
                    icon={Wallet}
                    actions={
                        <div className="flex flex-wrap items-center gap-2 print:hidden">
                            <Link
                                href="/general-ledger/reports"
                                className="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                            >
                                التقارير المالية
                            </Link>
                            <a
                                href={exportUrl('excel')}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700"
                            >
                                <FileSpreadsheet size={16} />
                                تصدير Excel
                            </a>
                            <a
                                href={exportUrl('csv')}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                            >
                                <Download size={16} />
                                CSV
                            </a>
                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 text-white font-bold hover:bg-slate-900"
                            >
                                <Printer size={16} />
                                طباعة
                            </button>
                        </div>
                    }
                />

                {/* الفلاتر */}
                <form onSubmit={applyFilter} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4 print:hidden">
                    <div className="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-3">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الخزنة</label>
                            <select
                                value={state.treasury_id}
                                onChange={(e) => setState({ ...state, treasury_id: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                {treasuries.map((t) => (
                                    <option key={t.id} value={t.id}>{t.name}</option>
                                ))}
                            </select>
                        </div>

                        {can.view_all_branches && (
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الفرع</label>
                                <select
                                    value={state.branch_id}
                                    onChange={(e) => setState({ ...state, branch_id: e.target.value, treasury_id: '' })}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div>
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
                            <label className="block font-bold text-slate-700 mb-1">نوع المعاملة</label>
                            <select
                                value={state.entry_subtype}
                                onChange={(e) => setState({ ...state, entry_subtype: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">جميع الأنواع</option>
                                <option value="voucher_receipt">سند قبض</option>
                                <option value="voucher_payment">سند صرف</option>
                                <option value="bank_deposit">إيداع بنكي</option>
                                <option value="bank_withdrawal">سحب بنكي</option>
                                <option value="bank_transfer">تحويل بنكي</option>
                                <option value="customer_payment">تحصيل عميل</option>
                                <option value="supplier_payment">سداد مورد</option>
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">من تاريخ</label>
                            <input
                                type="date"
                                value={state.date_from}
                                onChange={(e) => setState({ ...state, date_from: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1">إلى تاريخ</label>
                            <input
                                type="date"
                                value={state.date_to}
                                onChange={(e) => setState({ ...state, date_to: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold hover:bg-[#175795]"
                    >
                        <Search size={16} />
                        عرض
                    </button>
                </form>

                {/* بطاقات الأرصدة */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">الرصيد الافتتاحي</p>
                        <p className="text-xl font-black text-slate-900 tabular-nums mt-1">{formatAmount(statement.opening_balance)}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي المدين (الوارد)</p>
                        <p className="text-xl font-black text-emerald-700 tabular-nums mt-1">{formatAmount(statement.total_debit)}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي الدائن (المنصرف)</p>
                        <p className="text-xl font-black text-red-700 tabular-nums mt-1">{formatAmount(statement.total_credit)}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">الرصيد الختامي</p>
                        <p className="text-xl font-black text-[#1E6CB6] tabular-nums mt-1">{formatAmount(statement.closing_balance)}</p>
                    </div>
                </div>

                {/* جدول الحركات */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                <tr>
                                    <th className="py-3 px-4 font-bold">#</th>
                                    <th className="py-3 px-4 font-bold">التاريخ</th>
                                    <th className="py-3 px-4 font-bold">نوع المعاملة</th>
                                    <th className="py-3 px-4 font-bold">رقم المستند</th>
                                    <th className="py-3 px-4 font-bold">رقم القيد</th>
                                    <th className="py-3 px-4 font-bold">البيان</th>
                                    <th className="py-3 px-4 font-bold">مدين</th>
                                    <th className="py-3 px-4 font-bold">دائن</th>
                                    <th className="py-3 px-4 font-bold">الرصيد الجاري</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {(statement.rows || []).length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد حركات مالية مرحّلة في الفترة المحددة.
                                        </td>
                                    </tr>
                                ) : (
                                    statement.rows.map((row, idx) => (
                                        <tr key={row.line_id} className="hover:bg-slate-50/70">
                                            <td className="py-2.5 px-4 tabular-nums">{idx + 1}</td>
                                            <td className="py-2.5 px-4 tabular-nums">{row.date}</td>
                                            <td className="py-2.5 px-4 font-bold text-slate-700">{row.type_label}</td>
                                            <td className="py-2.5 px-4 font-bold tabular-nums">
                                                {row.document_url ? (
                                                    <Link href={row.document_url} className="inline-flex items-center gap-1 text-[#1E6CB6] hover:underline">
                                                        {row.document_number}
                                                        <ExternalLink size={13} />
                                                    </Link>
                                                ) : (
                                                    row.document_number
                                                )}
                                            </td>
                                            <td className="py-2.5 px-4 tabular-nums text-slate-600">{row.entry_number}</td>
                                            <td className="py-2.5 px-4 text-slate-700">{row.description || '—'}</td>
                                            <td className="py-2.5 px-4 tabular-nums font-bold text-emerald-700">{formatAmount(row.debit)}</td>
                                            <td className="py-2.5 px-4 tabular-nums font-bold text-red-700">{formatAmount(row.credit)}</td>
                                            <td className="py-2.5 px-4 tabular-nums font-black text-slate-900">{formatAmount(row.running_balance)}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-black">
                                <tr>
                                    <td colSpan={6} className="py-3 px-4 text-slate-800">الإجمالي</td>
                                    <td className="py-3 px-4 tabular-nums text-emerald-700">{formatAmount(statement.total_debit)}</td>
                                    <td className="py-3 px-4 tabular-nums text-red-700">{formatAmount(statement.total_credit)}</td>
                                    <td className="py-3 px-4 tabular-nums text-[#1E6CB6]">{formatAmount(statement.closing_balance)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
