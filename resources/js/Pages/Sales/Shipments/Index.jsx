import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Truck,
    Search,
    Eye,
    Package,
    CheckCircle2,
    Clock,
    XCircle,
    Filter,
    ArrowRight,
    RotateCcw,
} from 'lucide-react';

const STATUS_MAP = {
    pending:   { label: 'طلب',      bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
    packed:    { label: 'معبأة',    bg: 'bg-indigo-50', text: 'text-indigo-700', border: 'border-indigo-200' },
    shipped:   { label: 'شحنها',    bg: 'bg-blue-50', text: 'text-blue-700', border: 'border-blue-200' },
    delivered: { label: 'تم التوصيل', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    cancelled: { label: 'ألغيت',    bg: 'bg-slate-50', text: 'text-slate-700', border: 'border-slate-200' },
    returned:  { label: 'مرتجعة',   bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
};

const PAYMENT_STATUS_MAP = {
    paid:    { label: 'مدفوع', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    partial: { label: 'جزئي',  bg: 'bg-amber-50',   text: 'text-amber-700',   border: 'border-amber-200' },
    due:     { label: 'مستحق الدفع', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
    unpaid:  { label: 'مستحق الدفع', bg: 'bg-rose-50', text: 'text-rose-700', border: 'border-rose-200' },
};

export default function ShipmentsIndex({
    shipments,
    metrics = {},
    filters = {},
    shippingCompanies = [],
}) {
    const [status, setStatus] = useState(filters.status || '');
    const [companyId, setCompanyId] = useState(filters.shipping_company_id || '');
    const [search, setSearch] = useState(filters.search || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // Common list tools: Columns visibility & Per Page (Screen 13 reference columns)
    const [perPage, setPerPage] = useState(Number(filters.per_page || shipments.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'shipped_at', label: 'تاريخ', visible: true, accessor: s => s.shipped_at || '-' },
        { key: 'sale_order', label: 'الفاتورة رقم', visible: true, accessor: s => s.sale_order?.order_number || '-' },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: s => s.sale_order?.contact?.name || 'عميل نقدي' },
        { key: 'contact_number', label: 'رقم الاتصال', visible: true, accessor: s => s.sale_order?.contact?.phone || '-' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: s => s.sale_order?.branch?.name || '-' },
        { key: 'delivery_person', label: 'شخص التوصيل', visible: true, accessor: s => s.shipping_company?.name || '-' },
        { key: 'status', label: 'حالة الشحن', visible: true, accessor: s => STATUS_MAP[s.status]?.label || s.status },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: s => PAYMENT_STATUS_MAP[s.sale_order?.payment_status]?.label || 'مستحق الدفع' },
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
        router.get('/sales/shipments', {
            status, shipping_company_id: companyId, search, date_from: dateFrom, date_to: dateTo, per_page: newPerPage,
        }, { preserveState: true, replace: true });
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/shipments', {
            status, shipping_company_id: companyId, search, date_from: dateFrom, date_to: dateTo, per_page: perPage,
        }, { preserveState: true, replace: true });
    };

    const clearFilters = () => {
        setStatus('');
        setCompanyId('');
        setSearch('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/shipments');
    };

    const fmt = (val) => Number(val || 0).toFixed(2);

    return (
        <AppLayout title="قائمة الشحنات">
            <Head title="الشحنات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1 text-xs text-slate-500 font-semibold">
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition flex items-center gap-1">
                                <ArrowRight className="w-3.5 h-3.5" />
                                المبيعات
                            </Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">الشحنات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <div className="w-9 h-9 rounded-xl bg-cyan-50 border border-cyan-200 flex items-center justify-center text-cyan-600">
                                <Truck className="w-5 h-5" />
                            </div>
                            <span>إدارة الشحنات والتوصيل</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">
                            متابعة شحنات فواتير البيع وحالة التسليم مع شركات الشحن
                        </p>
                    </div>

                    <Link
                        href="/sales/all"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold rounded-xl shadow-2xs transition"
                    >
                        <span>فواتير المبيعات</span>
                    </Link>
                </div>

                {/* Metrics */}
                <div className="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    {[
                        { label: 'إجمالي الشحنات', value: metrics.total || 0, color: 'text-slate-900', icon: <Package className="w-5 h-5 text-slate-500" /> },
                        { label: 'معلقة', value: metrics.pending || 0, color: 'text-amber-600', icon: <Clock className="w-5 h-5 text-amber-500" /> },
                        { label: 'مشحونة', value: metrics.shipped || 0, color: 'text-blue-600', icon: <Truck className="w-5 h-5 text-blue-500" /> },
                        { label: 'مسلّمة', value: metrics.delivered || 0, color: 'text-emerald-600', icon: <CheckCircle2 className="w-5 h-5 text-emerald-500" /> },
                        { label: 'مرتجعة', value: metrics.returned || 0, color: 'text-rose-600', icon: <XCircle className="w-5 h-5 text-rose-500" /> },
                    ].map((m, i) => (
                        <div key={i} className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                            <div className="w-10 h-10 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-center shrink-0">
                                {m.icon}
                            </div>
                            <div>
                                <span className="text-[11px] font-semibold text-slate-500 block">{m.label}</span>
                                <span className={`text-xl font-bold font-mono block mt-0.5 ${m.color}`}>{m.value}</span>
                            </div>
                        </div>
                    ))}
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
                        <div className="md:col-span-2">
                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">بحث</label>
                            <div className="relative">
                                <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-2.5" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={e => setSearch(e.target.value)}
                                    placeholder="رقم التتبع أو رقم الفاتورة..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">الحالة</label>
                            <select
                                value={status}
                                onChange={e => setStatus(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">كل الحالات</option>
                                <option value="pending">طلب</option>
                                <option value="packed">معبأة</option>
                                <option value="shipped">شحنها</option>
                                <option value="delivered">تم التوصيل</option>
                                <option value="cancelled">ألغيت</option>
                                <option value="returned">مرتجعة</option>
                            </select>
                        </div>

                        {shippingCompanies.length > 0 && (
                            <div>
                                <label className="text-[11px] font-bold text-slate-700 mb-1 block">شركة الشحن</label>
                                <select
                                    value={companyId}
                                    onChange={e => setCompanyId(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">الكل</option>
                                    {shippingCompanies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                                </select>
                            </div>
                        )}

                        <div>
                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">من تاريخ</label>
                            <input
                                type="date"
                                value={dateFrom}
                                onChange={e => setDateFrom(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        <div>
                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">إلى تاريخ</label>
                            <input
                                type="date"
                                value={dateTo}
                                onChange={e => setDateTo(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        <div className="flex items-end gap-1.5">
                            <button
                                type="submit"
                                className="flex-1 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold py-1.5 rounded-xl shadow-2xs transition flex items-center justify-center gap-1"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تصفية</span>
                            </button>
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 rounded-xl border border-slate-200 transition"
                                title="إعادة ضبط الفلاتر"
                            >
                                <RotateCcw className="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </form>
                </div>

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    {/* Common List Tools */}
                    <DataTableToolbar
                        title="قائمة الشحنات"
                        filename="shipments"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={shipments?.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    {isColVisible('actions') && <th className="px-4 py-3 text-right">خيار</th>}
                                    {isColVisible('shipped_at') && <th className="px-4 py-3">تاريخ</th>}
                                    {isColVisible('sale_order') && <th className="px-4 py-3">الفاتورة رقم</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3">اسم العميل</th>}
                                    {isColVisible('contact_number') && <th className="px-4 py-3">رقم الاتصال</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                    {isColVisible('delivery_person') && <th className="px-4 py-3">شخص التوصيل</th>}
                                    {isColVisible('status') && <th className="px-4 py-3 text-center">حالة الشحن</th>}
                                    {isColVisible('payment_status') && <th className="px-4 py-3 text-center">حالة الدفع</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {shipments?.data?.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="px-4 py-12 text-center text-slate-500 font-medium">
                                            <Package className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                            لا توجد شحنات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                ) : (
                                    shipments?.data?.map((shipment) => {
                                        const s = STATUS_MAP[shipment.status] || STATUS_MAP.pending;
                                        const ps = PAYMENT_STATUS_MAP[shipment.sale_order?.payment_status] || PAYMENT_STATUS_MAP.due;
                                        return (
                                            <tr key={shipment.id} className="hover:bg-slate-50/60 transition">
                                                {isColVisible('actions') && (
                                                    <td className="px-4 py-3 text-right">
                                                        <div className="flex items-center gap-1.5">
                                                            <Link
                                                                href={`/sales/shipments/${shipment.id}`}
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-[#1E6CB6] hover:bg-sky-50 bg-white rounded-lg border border-slate-200 shadow-2xs transition"
                                                                title="عرض تفاصيل الشحنة"
                                                            >
                                                                <Eye className="w-3.5 h-3.5" />
                                                                <span>عرض</span>
                                                            </Link>
                                                        </div>
                                                    </td>
                                                )}
                                                {isColVisible('shipped_at') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                        {formatDate(shipment.shipped_at || shipment.created_at)}
                                                    </td>
                                                )}
                                                {isColVisible('sale_order') && (
                                                    <td className="px-4 py-3">
                                                        <Link
                                                             href={`/sales/${shipment.sale_order?.id}`}
                                                             className="text-[#1E6CB6] hover:underline font-bold font-mono"
                                                         >
                                                             {shipment.sale_order?.order_number || '—'}
                                                         </Link>
                                                    </td>
                                                )}
                                                {isColVisible('customer') && (
                                                    <td className="px-4 py-3 font-bold text-slate-900">
                                                        {shipment.sale_order?.contact?.name || 'عميل نقدي'}
                                                    </td>
                                                )}
                                                {isColVisible('contact_number') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono" dir="ltr">
                                                        {shipment.sale_order?.contact?.phone || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('branch') && (
                                                    <td className="px-4 py-3 text-slate-600">
                                                        {shipment.sale_order?.branch?.name || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('delivery_person') && (
                                                    <td className="px-4 py-3 text-slate-800 font-medium">
                                                        {shipment.shipping_company?.name || '—'}
                                                    </td>
                                                )}
                                                {isColVisible('status') && (
                                                    <td className="px-4 py-3 text-center">
                                                        <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border ${s.bg} ${s.text} ${s.border}`}>
                                                            {s.label}
                                                        </span>
                                                    </td>
                                                )}
                                                {isColVisible('payment_status') && (
                                                    <td className="px-4 py-3 text-center">
                                                        <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border ${ps.bg} ${ps.text} ${ps.border}`}>
                                                            {ps.label}
                                                        </span>
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {shipments?.last_page > 1 && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {shipments.from} إلى {shipments.to} من أصل {shipments.total} شحنة
                            </span>
                            <div className="flex gap-1">
                                {shipments.links?.map((link, i) => (
                                    <button
                                        key={i}
                                        onClick={() => link.url && router.get(link.url)}
                                        disabled={!link.url}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1 text-xs rounded-lg border transition ${
                                            link.active
                                                ? 'bg-[#1E6CB6] text-white border-[#1E6CB6] font-bold shadow-xs'
                                                : link.url
                                                ? 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'
                                                : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
