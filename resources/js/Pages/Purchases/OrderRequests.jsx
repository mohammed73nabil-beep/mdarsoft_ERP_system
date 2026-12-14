import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    FileCheck, Plus, Search, Filter, Printer, Download, Eye,
    Edit2, Trash2, ArrowRightLeft, X, ChevronDown, CheckCircle2,
    Clock, AlertTriangle, Calendar, Building2, User, Truck,
    ChevronLeft, ChevronRight, SlidersHorizontal,
} from 'lucide-react';

/* ─── نافذة منبثقة لفحص الطلبية (Modal) ─── */
function ViewModal({ open, request, onClose }) {
    if (!open || !request) return null;

    const statusBadge = (st) => {
        switch (st) {
            case 'completed':
                return <span className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">مكتمل</span>;
            case 'partial':
                return <span className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-amber-50 text-amber-700 border border-amber-200">مستلم جزئياً</span>;
            case 'cancelled':
                return <span className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-rose-50 text-rose-700 border border-rose-200">ملغى</span>;
            default:
                return <span className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-blue-50 text-blue-700 border border-blue-200">قيد الطلب</span>;
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div className="absolute inset-0 bg-black/40 backdrop-blur-sm" onClick={onClose} />
            <div className="relative z-10 bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div className="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <div className="flex items-center gap-3">
                        <FileCheck className="w-5 h-5 text-[#1E6CB6]" />
                        <h3 className="text-base font-bold text-slate-800">
                            فحص طلبية الشراء رقم: {request.request_number}
                        </h3>
                        {statusBadge(request.status)}
                    </div>
                    <button onClick={onClose} className="p-1.5 hover:bg-slate-100 rounded-lg transition">
                        <X className="w-5 h-5 text-slate-500" />
                    </button>
                </div>

                <div className="p-6 space-y-6">
                    {/* معلومات الرأس */}
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4 bg-slate-50 p-4 rounded-xl text-xs">
                        <div>
                            <span className="text-slate-500 block mb-1">المورد</span>
                            <span className="font-bold text-slate-800">{request.supplier?.name || '—'}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">تاريخ الطلب</span>
                            <span className="font-bold text-slate-800">{request.date}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">تاريخ التسليم المتوقع</span>
                            <span className="font-bold text-slate-800">{request.delivery_date || '—'}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">الفرع / المستودع</span>
                            <span className="font-bold text-slate-800">{request.branch?.name} / {request.warehouse?.name}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">حالة الشحن</span>
                            <span className="font-bold text-slate-800">{request.shipping_status || '—'}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">رسوم الشحن</span>
                            <span className="font-bold text-slate-800">{Number(request.shipping_charges || 0).toFixed(2)} ر.س</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">سلمت لـ</span>
                            <span className="font-bold text-slate-800">{request.delivered_to || '—'}</span>
                        </div>
                        <div>
                            <span className="text-slate-500 block mb-1">أضيفت بواسطة</span>
                            <span className="font-bold text-slate-800">{request.creator?.name || '—'}</span>
                        </div>
                    </div>

                    {/* جدول الأصناف والكميات المتبقية */}
                    <div>
                        <h4 className="text-xs font-bold text-slate-700 mb-3">جدول الأصناف والكميات:</h4>
                        <div className="border border-slate-200 rounded-xl overflow-hidden">
                            <table className="w-full text-xs text-right">
                                <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="p-3">#</th>
                                        <th className="p-3">المنتج</th>
                                        <th className="p-3">الكمية المطلوبة</th>
                                        <th className="p-3">المستلم (المفوتر)</th>
                                        <th className="p-3">الكمية المتبقية</th>
                                        <th className="p-3">سعر الوحدة</th>
                                        <th className="p-3">خصم %</th>
                                        <th className="p-3">الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {request.lines?.map((line, idx) => (
                                        <tr key={line.id} className="hover:bg-slate-50/50">
                                            <td className="p-3 text-slate-500">{idx + 1}</td>
                                            <td className="p-3 font-semibold text-slate-800">
                                                {line.product?.name}
                                                {line.variation && <span className="text-[11px] text-slate-500 mr-1">({line.variation.name})</span>}
                                            </td>
                                            <td className="p-3 font-bold text-slate-700">{Number(line.quantity).toFixed(2)}</td>
                                            <td className="p-3 text-emerald-600 font-bold">{Number(line.invoiced_quantity || 0).toFixed(2)}</td>
                                            <td className="p-3 text-rose-600 font-bold">{Number(line.remaining_quantity || 0).toFixed(2)}</td>
                                            <td className="p-3 text-slate-700">{Number(line.unit_cost).toFixed(2)}</td>
                                            <td className="p-3 text-slate-500">{Number(line.discount_percent || 0)}%</td>
                                            <td className="p-3 font-bold text-slate-800">{Number(line.line_total).toFixed(2)} ر.س</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* الفواتير المحولة المرتبطة */}
                    {request.purchase_orders && request.purchase_orders.length > 0 && (
                        <div>
                            <h4 className="text-xs font-bold text-slate-700 mb-3">فواتير الشراء المنشأة من هذه الطلبية:</h4>
                            <div className="space-y-2">
                                {request.purchase_orders.map(po => (
                                    <div key={po.id} className="flex items-center justify-between p-3 bg-blue-50/50 border border-blue-100 rounded-xl text-xs">
                                        <div className="flex items-center gap-3">
                                            <span className="font-bold text-blue-900">فاتورة رقم: {po.order_number}</span>
                                            <span className="text-slate-500">{po.date}</span>
                                            <span className="font-bold text-slate-700">{Number(po.total_amount).toFixed(2)} ر.س</span>
                                        </div>
                                        <Link href={`/purchases/${po.id}`} className="text-blue-600 hover:underline font-bold">
                                            عرض الفاتورة
                                        </Link>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                <div className="flex justify-end gap-2 px-6 py-4 bg-slate-50 border-t border-slate-100">
                    <button onClick={onClose} className="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                        إغلاق
                    </button>
                    {request.status !== 'completed' && request.status !== 'cancelled' && (
                        <Link
                            href={`/purchases/create?from_request_id=${request.id}`}
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-sm"
                        >
                            <ArrowRightLeft className="w-3.5 h-3.5" />
                            تحويل إلى فاتورة مشتريات
                        </Link>
                    )}
                </div>
            </div>
        </div>
    );
}

/* ═══════════════════════════════════════════════════════════
   الصفحة الرئيسية: قائمة طلبيات الشراء (الشاشة 1)
═══════════════════════════════════════════════════════════ */
export default function PurchaseOrderRequests({
    requests = { data: [], links: [] },
    filters = {},
    suppliers = [],
    branches = [],
    warehouses = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [branchFilter, setBranchFilter] = useState(filters.branch_id || '');
    const [supplierFilter, setSupplierFilter] = useState(filters.supplier_id || '');
    const [shippingFilter, setShippingFilter] = useState(filters.shipping_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [perPage, setPerPage] = useState(filters.per_page || 10);

    // Modal state
    const [selectedRequest, setSelectedRequest] = useState(null);
    const [showViewModal, setShowViewModal] = useState(false);
    const [activeDropdown, setActiveDropdown] = useState(null);

    // Columns visibility
    const [visibleColumns, setVisibleColumns] = useState({
        date: true,
        reference: true,
        branch: true,
        supplier: true,
        status: true,
        remaining_qty: true,
        shipping_status: true,
        created_by: true,
        actions: true,
    });
    const [showColMenu, setShowColMenu] = useState(false);

    const applyFilter = (overrides = {}) => {
        router.get('/purchases/order-requests', {
            search,
            status: statusFilter,
            branch_id: branchFilter,
            supplier_id: supplierFilter,
            shipping_status: shippingFilter,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
            ...overrides,
        }, { preserveState: true, replace: true });
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilter({ search });
    };

    const handleDelete = (req) => {
        if (!confirm(`هل أنت متأكد من حذف طلبية الشراء رقم ${req.request_number}؟`)) return;
        router.delete(`/purchases/order-requests/${req.id}`, {
            onSuccess: () => setActiveDropdown(null),
        });
    };

    const openView = (req) => {
        // fetch full data
        fetch(`/purchases/order-requests/${req.id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            setSelectedRequest(data);
            setShowViewModal(true);
            setActiveDropdown(null);
        })
        .catch(() => {
            setSelectedRequest(req);
            setShowViewModal(true);
            setActiveDropdown(null);
        });
    };

    const exportCSV = () => {
        if (!requests.data || requests.data.length === 0) return;
        const headers = ['التاريخ', 'الرقم المرجعي', 'الفرع', 'المورد', 'الحالة', 'الكمية المطلوبة', 'الكمية المتبقية', 'حالة الشحن', 'أضيفت بواسطة'];
        const rows = requests.data.map(r => [
            r.date,
            r.request_number,
            r.branch?.name || '',
            r.supplier?.name || '',
            r.status,
            r.total_ordered_qty || 0,
            r.remaining_quantity || 0,
            r.shipping_status || '',
            r.creator?.name || '',
        ]);
        const csvContent = '\uFEFF' + [headers, ...rows].map(row => row.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `purchase_requests_${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    const statusBadge = (st) => {
        switch (st) {
            case 'completed':
                return <span className="px-2 py-0.5 text-[11px] font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">مكتمل</span>;
            case 'partial':
                return <span className="px-2 py-0.5 text-[11px] font-bold rounded-lg bg-amber-50 text-amber-700 border border-amber-200">مستلم جزئياً</span>;
            case 'cancelled':
                return <span className="px-2 py-0.5 text-[11px] font-bold rounded-lg bg-rose-50 text-rose-700 border border-rose-200">ملغى</span>;
            default:
                return <span className="px-2 py-0.5 text-[11px] font-bold rounded-lg bg-blue-50 text-blue-700 border border-blue-200">قيد الطلب</span>;
        }
    };

    return (
        <AppLayout>
            <Head title="طلبيات الشراء / كل أوامر الشراء" />

            <ViewModal
                open={showViewModal}
                request={selectedRequest}
                onClose={() => setShowViewModal(false)}
            />

            <div className="space-y-5">
                {/* ── العنوان والإجراء العلوي ── */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-bold text-slate-800">طلبية الشراء</h1>
                        <p className="text-xs text-slate-500">كل أوامر الشراء والمستندات بانتظار الاستلام الفعلي والتحويل لفواتير</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link
                            href="/purchases/order-requests/create"
                            className="inline-flex items-center gap-2 px-4 py-2 bg-[#1E6CB6] hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition"
                        >
                            <Plus className="w-4 h-4" />
                            أضف طلبية شراء
                        </Link>
                    </div>
                </div>

                {/* ── بطاقة الفلاتر والبحث ── */}
                <div className="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm space-y-3">
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">الموقع / الفرع</label>
                            <select
                                value={branchFilter}
                                onChange={e => { setBranchFilter(e.target.value); applyFilter({ branch_id: e.target.value }); }}
                                className="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">المورد</label>
                            <select
                                value={supplierFilter}
                                onChange={e => { setSupplierFilter(e.target.value); applyFilter({ supplier_id: e.target.value }); }}
                                className="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none"
                            >
                                <option value="">كل الموردين</option>
                                {suppliers.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">حالة الطلبية</label>
                            <select
                                value={statusFilter}
                                onChange={e => { setStatusFilter(e.target.value); applyFilter({ status: e.target.value }); }}
                                className="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none"
                            >
                                <option value="">كل الحالات</option>
                                <option value="ordered">قيد الطلب</option>
                                <option value="partial">مستلم جزئياً</option>
                                <option value="completed">مكتمل</option>
                                <option value="cancelled">ملغى</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-600 mb-1">حالة الشحن</label>
                            <select
                                value={shippingFilter}
                                onChange={e => { setShippingFilter(e.target.value); applyFilter({ shipping_status: e.target.value }); }}
                                className="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none"
                            >
                                <option value="">كل حالات الشحن</option>
                                <option value="معلق">معلق</option>
                                <option value="تم الشحن">تم الشحن</option>
                                <option value="تم التوصيل">تم التوصيل</option>
                            </select>
                        </div>
                    </div>

                    <div className="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2 border-t border-slate-100 text-xs">
                        {/* بحث بالرقم أو المورد */}
                        <form onSubmit={handleSearchSubmit} className="relative w-full sm:w-72">
                            <input
                                type="text"
                                value={search}
                                onChange={e => setSearch(e.target.value)}
                                placeholder="بحث بالرقم أو المورد..."
                                className="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                            />
                            <button type="submit" className="absolute left-2.5 top-2 text-slate-400 hover:text-slate-600">
                                <Search className="w-3.5 h-3.5" />
                            </button>
                        </form>

                        {/* أدوات الجدول */}
                        <div className="flex items-center gap-2 w-full sm:w-auto justify-end">
                            {/* إظهار / إخفاء أعمدة */}
                            <div className="relative">
                                <button
                                    onClick={() => setShowColMenu(!showColMenu)}
                                    className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition"
                                >
                                    <SlidersHorizontal className="w-3.5 h-3.5" />
                                    الأعمدة
                                </button>
                                {showColMenu && (
                                    <div className="absolute left-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-xl p-2 z-20 space-y-1 text-xs">
                                        {Object.entries({
                                            date: 'التاريخ',
                                            reference: 'الرقم المرجعي',
                                            branch: 'الفرع / الموقع',
                                            supplier: 'المورد',
                                            status: 'الحالة',
                                            remaining_qty: 'الكمية المتبقية',
                                            shipping_status: 'حالة الشحن',
                                            created_by: 'أضيفت بواسطة',
                                        }).map(([key, label]) => (
                                            <label key={key} className="flex items-center gap-2 px-2 py-1 hover:bg-slate-50 rounded-lg cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    checked={visibleColumns[key]}
                                                    onChange={e => setVisibleColumns(p => ({ ...p, [key]: e.target.checked }))}
                                                    className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                                />
                                                <span className="text-slate-700">{label}</span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <button
                                onClick={exportCSV}
                                className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition"
                            >
                                <Download className="w-3.5 h-3.5" />
                                تصدير CSV
                            </button>

                            <button
                                onClick={() => window.print()}
                                className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition"
                            >
                                <Printer className="w-3.5 h-3.5" />
                                طباعة
                            </button>
                        </div>
                    </div>
                </div>

                {/* ── جدول طلبيات الشراء ── */}
                <div className="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-right">
                            <thead className="bg-slate-50/80 text-slate-600 font-bold border-b border-slate-200">
                                <tr>
                                    {visibleColumns.date && <th className="p-3.5">التاريخ</th>}
                                    {visibleColumns.reference && <th className="p-3.5">الرقم المرجعي</th>}
                                    {visibleColumns.branch && <th className="p-3.5">الموقع / الفرع</th>}
                                    {visibleColumns.supplier && <th className="p-3.5">المورد</th>}
                                    {visibleColumns.status && <th className="p-3.5">الحالة</th>}
                                    {visibleColumns.remaining_qty && <th className="p-3.5">الكمية المتبقية</th>}
                                    {visibleColumns.shipping_status && <th className="p-3.5">حالة الشحن</th>}
                                    {visibleColumns.created_by && <th className="p-3.5">أضيفت بواسطة</th>}
                                    {visibleColumns.actions && <th className="p-3.5 text-center">خيارات</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700">
                                {requests.data && requests.data.length > 0 ? (
                                    requests.data.map((req) => (
                                        <tr key={req.id} className="hover:bg-slate-50/60 transition">
                                            {visibleColumns.date && (
                                                <td className="p-3.5 font-medium text-slate-600">{req.date}</td>
                                            )}
                                            {visibleColumns.reference && (
                                                <td className="p-3.5 font-bold text-[#1E6CB6]">
                                                    <button onClick={() => openView(req)} className="hover:underline">
                                                        {req.request_number}
                                                    </button>
                                                </td>
                                            )}
                                            {visibleColumns.branch && (
                                                <td className="p-3.5 text-slate-700">
                                                    <div>{req.branch?.name}</div>
                                                    <div className="text-[11px] text-slate-400">{req.warehouse?.name}</div>
                                                </td>
                                            )}
                                            {visibleColumns.supplier && (
                                                <td className="p-3.5 font-semibold text-slate-800">
                                                    {req.supplier?.name}
                                                </td>
                                            )}
                                            {visibleColumns.status && (
                                                <td className="p-3.5">{statusBadge(req.status)}</td>
                                            )}
                                            {visibleColumns.remaining_qty && (
                                                <td className="p-3.5 font-bold text-slate-800">
                                                    <span className={req.remaining_quantity > 0 ? 'text-amber-600' : 'text-slate-400'}>
                                                        {Number(req.remaining_quantity || 0).toFixed(2)}
                                                    </span>
                                                    <span className="text-[10px] text-slate-400 block">
                                                        من إجمالي {Number(req.total_ordered_qty || 0).toFixed(2)}
                                                    </span>
                                                </td>
                                            )}
                                            {visibleColumns.shipping_status && (
                                                <td className="p-3.5 text-slate-600">
                                                    {req.shipping_status ? (
                                                        <span className="px-2 py-0.5 bg-slate-100 rounded-md text-[11px]">
                                                            {req.shipping_status}
                                                        </span>
                                                    ) : '—'}
                                                </td>
                                            )}
                                            {visibleColumns.created_by && (
                                                <td className="p-3.5 text-slate-500">{req.creator?.name || '—'}</td>
                                            )}
                                            {visibleColumns.actions && (
                                                <td className="p-3.5 text-center relative">
                                                    <button
                                                        onClick={() => setActiveDropdown(activeDropdown === req.id ? null : req.id)}
                                                        className="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition inline-flex items-center gap-1"
                                                    >
                                                        خيارات
                                                        <ChevronDown className="w-3 h-3" />
                                                    </button>

                                                    {activeDropdown === req.id && (
                                                        <div className="absolute left-6 mt-1 w-44 bg-white border border-slate-200 rounded-xl shadow-xl py-1 z-30 text-right text-xs">
                                                            <button
                                                                onClick={() => openView(req)}
                                                                className="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                                                            >
                                                                <Eye className="w-3.5 h-3.5 text-blue-500" />
                                                                فحص الطلبية
                                                            </button>

                                                            {req.status !== 'completed' && req.status !== 'cancelled' && (
                                                                <Link
                                                                    href={`/purchases/create?from_request_id=${req.id}`}
                                                                    className="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                                                                >
                                                                    <ArrowRightLeft className="w-3.5 h-3.5 text-emerald-500" />
                                                                    تحويل إلى فاتورة
                                                                </Link>
                                                            )}

                                                            {req.status === 'ordered' && (
                                                                <Link
                                                                    href={`/purchases/order-requests/${req.id}/edit`}
                                                                    className="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                                                                >
                                                                    <Edit2 className="w-3.5 h-3.5 text-amber-500" />
                                                                    تعديل الطلبية
                                                                </Link>
                                                            )}

                                                            <button
                                                                onClick={() => { openView(req); setTimeout(() => window.print(), 300); }}
                                                                className="w-full px-3 py-1.5 text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                                                            >
                                                                <Printer className="w-3.5 h-3.5 text-slate-500" />
                                                                طباعة الطلبية
                                                            </button>

                                                            {req.status === 'ordered' && (
                                                                <button
                                                                    onClick={() => handleDelete(req)}
                                                                    className="w-full px-3 py-1.5 text-rose-600 hover:bg-rose-50 flex items-center gap-2 border-t border-slate-100"
                                                                >
                                                                    <Trash2 className="w-3.5 h-3.5 text-rose-500" />
                                                                    حذف الطلبية
                                                                </button>
                                                            )}
                                                        </div>
                                                    )}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="9" className="p-8 text-center text-slate-400">
                                            لا توجد طلبيات شراء مسجلة تطابق معايير البحث.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* الترقيم وعدد الإدخالات */}
                    {requests.links && requests.links.length > 3 && (
                        <div className="flex items-center justify-between px-4 py-3 bg-slate-50/50 border-t border-slate-100 text-xs">
                            <div className="text-slate-500">
                                عرض {requests.from || 0} إلى {requests.to || 0} من إجمالي {requests.total || 0} طلبية
                            </div>
                            <div className="flex items-center gap-1">
                                {requests.links.map((link, i) => (
                                    <Link
                                        key={i}
                                        href={link.url || '#'}
                                        disabled={!link.url}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1 rounded-lg font-semibold transition ${
                                            link.active
                                                ? 'bg-[#1E6CB6] text-white'
                                                : link.url
                                                ? 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'
                                                : 'text-slate-300 cursor-not-allowed'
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
