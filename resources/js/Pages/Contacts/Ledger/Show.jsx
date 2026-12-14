import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import FilterPanel, { FilterDate } from '@/Components/Sales/FilterPanel';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    FileText,
    Printer,
    ArrowRight,
    Download,
    ExternalLink,
} from 'lucide-react';

export default function Show({ contact, entries = [], summary = {}, filters = {} }) {
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');

    const applyFilters = () => {
        router.get(`/contacts/${contact.id}/ledger`, {
            date_from: dateFrom,
            date_to: dateTo,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setDateFrom('');
        setDateTo('');
        router.get(`/contacts/${contact.id}/ledger`);
    };

    const handlePrint = () => {
        window.print();
    };

    const handleCsvExport = () => {
        const params = new URLSearchParams();
        params.set('export', 'csv');
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);
        window.location.href = `/contacts/${contact.id}/ledger?${params.toString()}`;
    };

    const isSupplier = contact.type === 'supplier';
    const backProfileUrl = isSupplier ? `/contacts/suppliers/${contact.id}` : `/contacts/customers/${contact.id}`;

    return (
        <AppLayout title={`كشف حساب: ${contact.name}`}>
            <Head title={`كشف حساب - ${contact.name}`} />

            <div className="print:hidden">
                <PageHeader
                    title={`كشف حساب تفصيلي: ${contact.name}`}
                    icon={FileText}
                    breadcrumb={`جهات الاتصال / ${isSupplier ? 'الموردين' : 'العملاء'} / كشف الحساب`}
                    actions={
                        <>
                            <button
                                type="button"
                                onClick={handleCsvExport}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                            >
                                <Download size={16} />
                                <span>تصدير CSV</span>
                            </button>
                            <button
                                type="button"
                                onClick={handlePrint}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white font-bold text-sm shadow-sm transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Printer size={16} />
                                <span>طباعة كشف الحساب</span>
                            </button>
                            <Link
                                href={backProfileUrl}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition"
                            >
                                <ArrowRight size={16} />
                                <span>ملف جهة التعامل</span>
                            </Link>
                        </>
                    }
                />

                <FilterPanel onSubmit={applyFilters} onReset={resetFilters}>
                    <FilterDate label="من تاريخ" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
                    <FilterDate label="إلى تاريخ" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
                </FilterPanel>
            </div>

            {/* Statement Document Container */}
            <div className="bg-white border border-slate-200/90 print:border-none rounded-2xl p-6 sm:p-8 shadow-2xs print:shadow-none text-slate-800">
                <div className="border-b border-slate-200 pb-5 mb-6">
                    <div className="flex flex-col sm:flex-row justify-between items-start gap-4">
                        <div>
                            <h2 className="text-xl font-black text-slate-900 mb-1">
                                كشف حساب تفصيلي (Statement of Account)
                            </h2>
                            <p className="text-sm text-slate-500">
                                سجل حركات دفتر الأستاذ المساعد (Sub-Ledger)
                            </p>
                        </div>
                        <div className="text-left font-mono text-xs text-slate-600 space-y-0.5">
                            <div>تاريخ الطباعة: {new Date().toISOString().split('T')[0]}</div>
                            {filters?.date_from && <div>من تاريخ: {filters.date_from}</div>}
                            {filters?.date_to && <div>إلى تاريخ: {filters.date_to}</div>}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5 p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm">
                        <div>
                            <span className="text-slate-500 text-xs block mb-0.5">اسم جهة التعامل:</span>
                            <span className="font-bold text-slate-900">{contact.name}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs block mb-0.5">المعرف / الكود:</span>
                            <span className="font-bold font-mono text-[#1E6CB6]">{contact.code || `#${contact.id}`}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs block mb-0.5">الرقم الضريبي:</span>
                            <span className="font-mono font-bold text-slate-800">{contact.tax_number || '—'}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 text-xs block mb-0.5">الجوال:</span>
                            <span dir="ltr" className="font-mono text-slate-800">{contact.phone || '—'}</span>
                        </div>
                    </div>
                </div>

                {/* Summary Cards */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div className="bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <span className="text-xs font-bold text-slate-500 block mb-1">رصيد الفترة السابقة</span>
                        <div className="text-lg font-black font-mono text-slate-900">
                            {formatCurrency(summary?.opening_balance || 0)}
                        </div>
                    </div>
                    <div className="bg-amber-50/70 border border-amber-200 rounded-xl p-4">
                        <span className="text-xs font-bold text-amber-800 block mb-1">إجمالي المدين</span>
                        <div className="text-lg font-black font-mono text-amber-700">
                            {formatCurrency(summary?.period_debit || 0)}
                        </div>
                    </div>
                    <div className="bg-blue-50/70 border border-blue-200 rounded-xl p-4">
                        <span className="text-xs font-bold text-blue-800 block mb-1">إجمالي الدائن</span>
                        <div className="text-lg font-black font-mono text-[#1E6CB6]">
                            {formatCurrency(summary?.period_credit || 0)}
                        </div>
                    </div>
                    <div className="bg-emerald-50/70 border border-emerald-200 rounded-xl p-4">
                        <span className="text-xs font-bold text-emerald-800 block mb-1">الرصيد الختامي</span>
                        <div className="text-lg font-black font-mono text-emerald-700">
                            {formatCurrency(summary?.closing_balance || 0)}
                        </div>
                    </div>
                </div>

                {/* Ledger Table */}
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th className="px-4 py-3">#</th>
                                <th className="px-4 py-3">التاريخ</th>
                                <th className="px-4 py-3">نوع المعاملة</th>
                                <th className="px-4 py-3">رقم المرجع / المستند</th>
                                <th className="px-4 py-3">الوصف</th>
                                <th className="px-4 py-3 text-left">مدين</th>
                                <th className="px-4 py-3 text-left">دائن</th>
                                <th className="px-4 py-3 text-left">الرصيد المتراكم</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {filters?.date_from && (
                                <tr className="bg-slate-50 font-bold">
                                    <td className="px-4 py-3 text-slate-400">—</td>
                                    <td className="px-4 py-3 font-mono text-slate-600">{filters.date_from}</td>
                                    <td className="px-4 py-3">رصيد منقول</td>
                                    <td className="px-4 py-3 text-slate-400">—</td>
                                    <td className="px-4 py-3 text-slate-700">الرصيد المرحل قبل {filters.date_from}</td>
                                    <td className="px-4 py-3 text-left font-mono">—</td>
                                    <td className="px-4 py-3 text-left font-mono">—</td>
                                    <td className="px-4 py-3 text-left font-mono text-emerald-700">
                                        {formatCurrency(summary?.opening_balance || 0)}
                                    </td>
                                </tr>
                            )}

                            {entries.length === 0 ? (
                                <tr>
                                    <td colSpan="8" className="px-4 py-10 text-center text-slate-400 font-bold">
                                        لا توجد معاملات مسجلة خلال الفترة المحددة.
                                    </td>
                                </tr>
                            ) : (
                                entries.map((entry, idx) => (
                                    <tr key={entry.id} className="hover:bg-slate-50/80 transition">
                                        <td className="px-4 py-3 font-mono text-slate-500">{idx + 1}</td>
                                        <td className="px-4 py-3 font-mono text-slate-700 whitespace-nowrap">{formatDate(entry.date)}</td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                {entry.reference_label || entry.reference_type || 'قيد'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                            {entry.document_url ? (
                                                <Link
                                                    href={entry.document_url}
                                                    className="inline-flex items-center gap-1 font-bold text-[#1E6CB6] hover:underline print:text-black"
                                                >
                                                    <span>{entry.reference_type} #{entry.reference_id}</span>
                                                    <ExternalLink size={12} className="print:hidden" />
                                                </Link>
                                            ) : entry.reference_type ? (
                                                <span className="text-slate-500">{entry.reference_type} #{entry.reference_id || ''}</span>
                                            ) : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-slate-800">{entry.description || '—'}</td>
                                        <td className="px-4 py-3 text-left font-mono font-bold text-amber-700 whitespace-nowrap">
                                            {parseFloat(entry.debit) > 0 ? formatCurrency(entry.debit) : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-left font-mono font-bold text-[#1E6CB6] whitespace-nowrap">
                                            {parseFloat(entry.credit) > 0 ? formatCurrency(entry.credit) : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-left font-mono font-black text-slate-900 whitespace-nowrap">
                                            {formatCurrency(entry.running_balance)}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                        <tfoot className="bg-slate-50 font-bold border-t-2 border-slate-300">
                            <tr>
                                <td colSpan="5" className="px-4 py-3 text-slate-900">إجمالي الفترة</td>
                                <td className="px-4 py-3 text-left font-mono text-amber-700 whitespace-nowrap">
                                    {formatCurrency(summary?.period_debit || 0)}
                                </td>
                                <td className="px-4 py-3 text-left font-mono text-[#1E6CB6] whitespace-nowrap">
                                    {formatCurrency(summary?.period_credit || 0)}
                                </td>
                                <td className="px-4 py-3 text-left font-mono text-emerald-700 whitespace-nowrap">
                                    {formatCurrency(summary?.closing_balance || 0)}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div className="mt-10 pt-5 border-t border-slate-200 flex flex-col sm:flex-row justify-between gap-4 text-xs text-slate-500">
                    <div>تم استخراج كشف الحساب من النظام المحاسبي الآلي.</div>
                    <div className="flex gap-12">
                        <div>توقيع المحاسب: ___________________</div>
                        <div>توقيع المدير المالي: ___________________</div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
