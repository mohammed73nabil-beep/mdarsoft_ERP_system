import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    ShieldCheck,
    Search,
    Printer,
    Building2,
    Calendar,
    Filter,
    RotateCcw,
    FileText,
    AlertCircle,
    Info,
    CheckCircle,
} from 'lucide-react';

export default function ZatcaIndex({
    invoices = { data: [] },
    stats = {},
    branches = [],
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [zatcaStatus, setZatcaStatus] = useState(filters.zatca_status || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // 12 Saudi Columns
    const [perPage, setPerPage] = useState(Number(filters.per_page || invoices.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'order_number', label: 'رقم الفاتورة', visible: true, accessor: inv => inv.order_number },
        {
            key: 'invoice_type',
            label: 'نوع الفاتورة',
            visible: true,
            accessor: inv => inv.contact?.tax_number ? 'ضريبية (B2B)' : 'مبسطة (B2C)',
        },
        { key: 'date_time', label: 'التاريخ والوقت', visible: true, accessor: inv => inv.date },
        { key: 'customer', label: 'العميل', visible: true, accessor: inv => inv.contact?.name || 'عميل نقدي عام' },
        { key: 'customer_tax_number', label: 'الرقم الضريبي للعميل', visible: true, accessor: inv => inv.contact?.tax_number || '—' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: inv => inv.branch?.name || '—' },
        { key: 'taxable_amount', label: 'المبلغ الخاضع للضريبة', visible: true, accessor: inv => Number(inv.subtotal || (inv.total_amount - (inv.tax_amount || 0))).toFixed(2) },
        { key: 'tax_amount', label: 'ضريبة القيمة المضافة', visible: true, accessor: inv => Number(inv.tax_amount || 0).toFixed(2) },
        { key: 'total_amount', label: 'الإجمالي', visible: true, accessor: inv => Number(inv.total_amount || 0).toFixed(2) },
        { key: 'currency', label: 'العملة', visible: true, accessor: () => 'SAR' },
        { key: 'uuid', label: 'UUID', visible: true, accessor: inv => inv.zatca_uuid || '—' },
        { key: 'zatca_status', label: 'حالة ZATCA', visible: true, accessor: inv => inv.zatca_status || 'غير مرسلة' },
    ]);

    const isColVisible = (key) => {
        const col = columns.find(c => c.key === key);
        return col ? col.visible !== false : true;
    };

    const handleToggleColumn = (key) => {
        setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get('/sales/electronic-invoice', {
            search,
            zatca_status: zatcaStatus,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: newPerPage,
        }, { preserveState: true });
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/electronic-invoice', {
            search,
            zatca_status: zatcaStatus,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setSearch('');
        setZatcaStatus('');
        setBranchId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/electronic-invoice', {}, { preserveState: true });
    };

    return (
        <AppLayout title="تقرير الفاتورة الإلكترونية (ZATCA)">
            <Head title="تقرير الفاتورة الإلكترونية (ZATCA)" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">تقرير الفاتورة الإلكترونية (ZATCA)</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <ShieldCheck className="w-5 h-5" />
                            </div>
                            <span>تقرير الفاتورة الإلكترونية (ZATCA)</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">سجل بيانات ومواصفات الفاتورة الإلكترونية السعودية ورمز الاستجابة السريع (TLV)</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>طباعة التقرير</span>
                        </button>
                    </div>
                </div>

                {/* تنبيه ظاهر وصريح: الربط مع هيئة الزكاة غير مفعّل */}
                <div className="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start sm:items-center gap-3.5 text-amber-900 shadow-2xs print:hidden">
                    <AlertCircle className="w-5 h-5 text-amber-600 shrink-0 mt-0.5 sm:mt-0" />
                    <div>
                        <p className="text-xs font-bold">
                            تنبيه امتثال: الربط المباشر مع هيئة الزكاة والضريبة والجمارك (ZATCA Phase 2) غير مفعّل حالياً
                        </p>
                        <p className="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                            يقوم النظام بإنشاء رمز الاستجابة السريعة (QR TLV) ومعرف الفاتورة العالمي (UUID) محلياً طبقاً للمرحلة الأولى، بينما تم تأجيل الإرسال الحي والاعتماد لمنصة "فاتورة" بقرار إداري. تُعرض الحالات كما هي مخزّنة داخلياً.
                        </p>
                    </div>
                </div>

                {/* Quick Neutral Metric Cards (بدون بطاقات توحي بالاعتماد أو الإرسال) */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 print:hidden">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">إجمالي الفواتير</span>
                        <div className="text-xl font-bold text-slate-900 mt-1 font-mono">{stats.total || 0}</div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-[#1E6CB6] font-semibold block">فواتير ضريبية (B2B)</span>
                        <div className="text-xl font-bold text-[#1E6CB6] mt-1 font-mono">{stats.standard || 0}</div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-slate-600 font-semibold block">فواتير مبسطة (B2C)</span>
                        <div className="text-xl font-bold text-slate-800 mt-1 font-mono">{stats.simplified || 0}</div>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                        <span className="text-xs text-emerald-600 font-semibold block">إجمالي الضريبة (SAR)</span>
                        <div className="text-xl font-bold text-emerald-700 mt-1 font-mono">{formatCurrency(stats.total_vat || 0)}</div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                        <div className="lg:col-span-1">
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة أو العميل أو UUID..."
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                            <input
                                type="date"
                                dir="ltr"
                                lang="en-CA"
                                value={dateFrom}
                                onChange={(e) => setDateFrom(e.target.value)}
                                className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                            <input
                                type="date"
                                dir="ltr"
                                lang="en-CA"
                                value={dateTo}
                                onChange={(e) => setDateTo(e.target.value)}
                                className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                            />
                        </div>

                        <div className="flex items-center gap-2">
                            <button
                                type="submit"
                                className="flex-1 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تصفية</span>
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1"
                            >
                                <RotateCcw className="w-3.5 h-3.5" />
                                <span>مسح</span>
                            </button>
                        </div>
                    </form>
                </div>

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    <DataTableToolbar
                        title="سجل الفواتير الإلكترونية (ZATCA)"
                        filename="zatca_invoices_report"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={invoices.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200/90 whitespace-nowrap">
                                <tr>
                                    {isColVisible('order_number') && <th className="px-4 py-3.5">رقم الفاتورة</th>}
                                    {isColVisible('invoice_type') && <th className="px-4 py-3.5 text-center">نوع الفاتورة</th>}
                                    {isColVisible('date_time') && <th className="px-4 py-3.5">التاريخ والوقت</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3.5">العميل</th>}
                                    {isColVisible('customer_tax_number') && <th className="px-4 py-3.5">الرقم الضريبي للعميل</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3.5">الفرع</th>}
                                    {isColVisible('taxable_amount') && <th className="px-4 py-3.5 text-left">المبلغ الخاضع للضريبة</th>}
                                    {isColVisible('tax_amount') && <th className="px-4 py-3.5 text-left">ضريبة القيمة المضافة</th>}
                                    {isColVisible('total_amount') && <th className="px-4 py-3.5 text-left">الإجمالي</th>}
                                    {isColVisible('currency') && <th className="px-4 py-3.5 text-center">العملة</th>}
                                    {isColVisible('uuid') && <th className="px-4 py-3.5">UUID</th>}
                                    {isColVisible('zatca_status') && <th className="px-4 py-3.5 text-center">حالة ZATCA</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 whitespace-nowrap">
                                {invoices.data && invoices.data.length > 0 ? (
                                    invoices.data.map((inv) => {
                                        const isB2B = Boolean(inv.contact?.tax_number);
                                        const taxable = Number(inv.subtotal || (inv.total_amount - (inv.tax_amount || 0)));
                                        return (
                                            <tr key={inv.id} className="hover:bg-slate-50/80 transition">
                                                {isColVisible('order_number') && (
                                                    <td className="px-4 py-3 font-mono font-bold text-[#1E6CB6]">
                                                        <Link href={`/sales/${inv.id}`} className="hover:underline">
                                                            {inv.order_number}
                                                        </Link>
                                                    </td>
                                                )}
                                                {isColVisible('invoice_type') && (
                                                    <td className="px-4 py-3 text-center">
                                                        {isB2B ? (
                                                            <span className="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                                ضريبية (B2B)
                                                            </span>
                                                        ) : (
                                                            <span className="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                                مبسطة (B2C)
                                                            </span>
                                                        )}
                                                    </td>
                                                )}
                                                {isColVisible('date_time') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                        {formatDate(inv.date)}
                                                    </td>
                                                )}
                                                {isColVisible('customer') && (
                                                    <td className="px-4 py-3 font-medium text-slate-800">
                                                        {inv.contact?.name || 'عميل نقدي عام'}
                                                    </td>
                                                )}
                                                {isColVisible('customer_tax_number') && (
                                                    <td className="px-4 py-3 font-mono text-slate-600" dir="ltr">
                                                        {inv.contact?.tax_number || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('branch') && (
                                                    <td className="px-4 py-3 text-slate-700">
                                                        {inv.branch?.name || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('taxable_amount') && (
                                                    <td className="px-4 py-3 text-left font-mono text-slate-700">
                                                        {formatCurrency(taxable)}
                                                    </td>
                                                )}
                                                {isColVisible('tax_amount') && (
                                                    <td className="px-4 py-3 text-left font-mono text-slate-700">
                                                        {formatCurrency(inv.tax_amount || 0)}
                                                    </td>
                                                )}
                                                {isColVisible('total_amount') && (
                                                    <td className="px-4 py-3 text-left font-mono font-bold text-emerald-700">
                                                        {formatCurrency(inv.total_amount || 0)}
                                                    </td>
                                                )}
                                                {isColVisible('currency') && (
                                                    <td className="px-4 py-3 text-center font-mono text-slate-500 font-bold">
                                                        SAR
                                                    </td>
                                                )}
                                                {isColVisible('uuid') && (
                                                    <td className="px-4 py-3 font-mono text-[11px] text-slate-500 max-w-xs truncate" title={inv.zatca_uuid || ''}>
                                                        {inv.zatca_uuid || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('zatca_status') && (
                                                    <td className="px-4 py-3 text-center">
                                                        <span className="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 font-mono">
                                                            {inv.zatca_status || 'غير مرسلة'}
                                                        </span>
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan={12} className="px-4 py-12 text-center text-slate-400">
                                            لا توجد فواتير مطابقة للبحث أو معايير التصفية.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
