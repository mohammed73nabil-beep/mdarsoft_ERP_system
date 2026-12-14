import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    CornerUpLeft,
    Plus,
    Search,
    Filter,
    Calendar,
    Building2,
    Warehouse,
    UserCheck,
    DollarSign,
    CheckCircle2,
    Eye,
    FileText,
    ArrowRight,
    RotateCcw,
    Edit2,
    Trash2,
    CreditCard,
    ListOrdered,
    MoreVertical,
    X,
    AlertTriangle,
} from 'lucide-react';

export default function SaleReturnIndex({
    returns,
    summaryMetrics = null,
    filters = {},
    branches = [],
    warehouses = [],
    customers = [],
    paymentMethods = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // Popup Modals States (الشاشات المنبثقة السريعة)
    const [activeDropdownId, setActiveDropdownId] = useState(null);
    const [editModalOpen, setEditModalOpen] = useState(false);
    const [editingReturn, setEditingReturn] = useState(null);
    const [editForm, setEditForm] = useState({ date: '', refund_method: 'cash', status: 'confirmed', notes: '' });

    const [deleteModalOpen, setDeleteModalOpen] = useState(false);
    const [deletingReturn, setDeletingReturn] = useState(null);

    const [paymentModalOpen, setPaymentModalOpen] = useState(false);
    const [payingReturn, setPayingReturn] = useState(null);
    const [paymentForm, setPaymentForm] = useState({ amount: '', payment_method_id: paymentMethods[0]?.id || '', date: new Date().toISOString().slice(0, 10), reference: '', notes: '' });

    const [viewPaymentsModalOpen, setViewPaymentsModalOpen] = useState(false);
    const [selectedReturnForPayments, setSelectedReturnForPayments] = useState(null);

    // Common list tools: Columns visibility & Per Page
    const [perPage, setPerPage] = useState(Number(filters.per_page || returns.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'date', label: 'تاريخ', visible: true, accessor: r => r.date },
        { key: 'return_number', label: 'الفاتورة رقم', visible: true, accessor: r => r.return_number },
        { key: 'original_sale', label: 'بيانات الفاتورة', visible: true, accessor: r => r.original_sale?.order_number || '-' },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: r => r.contact?.name || 'عميل نقدي' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: r => r.branch?.name || '-' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: r => r.payment_status === 'paid' ? 'استلم' : 'مستحق الدفع' },
        { key: 'total_amount', label: 'الإجمالي', visible: true, accessor: r => Number(r.total_amount || 0).toFixed(2) },
        { key: 'due_amount', label: 'دفع مستحق', visible: true, accessor: r => Math.max(0, Number(r.total_amount || 0) - Number(r.paid_amount || 0)).toFixed(2) },
        { key: 'actions', label: 'خيار', visible: true },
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
        router.get(
            '/sales/returns',
            {
                search,
                branch_id: branchId,
                warehouse_id: warehouseId,
                contact_id: contactId,
                date_from: dateFrom,
                date_to: dateTo,
                per_page: newPerPage,
            },
            { preserveState: true }
        );
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/sales/returns',
            {
                search,
                branch_id: branchId,
                warehouse_id: warehouseId,
                contact_id: contactId,
                date_from: dateFrom,
                date_to: dateTo,
                per_page: perPage,
            },
            { preserveState: true }
        );
    };

    const clearFilters = () => {
        setSearch('');
        setBranchId('');
        setWarehouseId('');
        setContactId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/returns', {}, { preserveState: true });
    };

    // Open Edit Modal
    const openEditModal = (ret) => {
        setActiveDropdownId(null);
        setEditingReturn(ret);
        setEditForm({
            date: ret.date || '',
            refund_method: ret.refund_method || 'cash',
            status: ret.status || 'confirmed',
            notes: ret.notes || '',
        });
        setEditModalOpen(true);
    };

    const handleEditSubmit = (e) => {
        e.preventDefault();
        router.put(`/sales/returns/${editingReturn.id}`, editForm, {
            onSuccess: () => setEditModalOpen(false),
        });
    };

    // Open Delete Modal
    const openDeleteModal = (ret) => {
        setActiveDropdownId(null);
        setDeletingReturn(ret);
        setDeleteModalOpen(true);
    };

    const handleDeleteSubmit = () => {
        router.delete(`/sales/returns/${deletingReturn.id}`, {
            onSuccess: () => setDeleteModalOpen(false),
        });
    };

    // Open Add Installment Modal
    const openPaymentModal = (ret) => {
        setActiveDropdownId(null);
        setPayingReturn(ret);
        const due = Math.max(0, Number(ret.total_amount || 0) - Number(ret.paid_amount || 0));
        setPaymentForm({
            amount: due > 0 ? due : Number(ret.total_amount || 0),
            payment_method_id: paymentMethods[0]?.id || '',
            date: new Date().toISOString().slice(0, 10),
            reference: '',
            notes: '',
        });
        setPaymentModalOpen(true);
    };

    const handlePaymentSubmit = (e) => {
        e.preventDefault();
        router.post(`/sales/returns/${payingReturn.id}/payments`, paymentForm, {
            onSuccess: () => {
                setPaymentModalOpen(false);
                if (viewPaymentsModalOpen) {
                    // Refresh view payments data
                    router.reload({ only: ['returns', 'summaryMetrics'] });
                }
            },
        });
    };

    // Open View Payments Modal
    const openViewPaymentsModal = (ret) => {
        setActiveDropdownId(null);
        setSelectedReturnForPayments(ret);
        setViewPaymentsModalOpen(true);
    };

    const handleDeletePayment = (paymentId) => {
        if (!confirm('هل أنت متأكد من حذف هذا القسط؟')) return;
        router.delete(`/sales/returns/payments/${paymentId}`, {
            onSuccess: () => router.reload({ only: ['returns', 'summaryMetrics'] }),
        });
    };

    return (
        <AppLayout title="مرتجع المبيعات">
            <Head title="مرتجع المبيعات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-amber-700 transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-amber-700 transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">مرتجع المبيعات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600">
                                <CornerUpLeft className="w-5 h-5" />
                            </div>
                            <span>مرتجع المبيعات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">إدارة ومتابعة فواتير مرتجعات المبيعات وأقساط السداد</p>
                    </div>

                    <Link
                        href="/sales/returns/create"
                        className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-[#1E6CB6] hover:bg-[#165896] text-white shadow-2xs transition"
                    >
                        <Plus className="w-4 h-4" />
                        <span>إضافة مرتجع جديد</span>
                    </Link>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم المرتجع، الفاتورة الأصلية..."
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
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">العميل</label>
                            <div className="relative">
                                <UserCheck className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={contactId}
                                    onChange={(e) => setContactId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                >
                                    <option value="">كل العملاء</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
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

                        <div className="sm:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                className="px-5 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق الفلاتر</span>
                            </button>
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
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
                        title="قائمة مرتجعات المبيعات"
                        filename="sales_returns"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={returns.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50/90 text-slate-600 font-bold border-b border-slate-200 whitespace-nowrap">
                                <tr>
                                    {isColVisible('date') && <th className="px-4 py-3">تاريخ</th>}
                                    {isColVisible('return_number') && <th className="px-4 py-3">الفاتورة رقم</th>}
                                    {isColVisible('original_sale') && <th className="px-4 py-3">بيانات الفاتورة</th>}
                                    {isColVisible('customer') && <th className="px-4 py-3">اسم العميل</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                    {isColVisible('payment_status') && <th className="px-4 py-3 text-center">حالة الدفع</th>}
                                    {isColVisible('total_amount') && <th className="px-4 py-3">الإجمالي</th>}
                                    {isColVisible('due_amount') && <th className="px-4 py-3">دفع مستحق</th>}
                                    {isColVisible('actions') && <th className="px-4 py-3 text-center">خيار</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 whitespace-nowrap">
                                {returns.data?.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="px-4 py-8 text-center text-slate-400">
                                            لا توجد مرتجعات مسجلة مطابقة للبحث
                                        </td>
                                    </tr>
                                ) : (
                                    returns.data.map((ret) => {
                                        const due = Math.max(0, Number(ret.total_amount || 0) - Number(ret.paid_amount || 0));
                                        return (
                                            <tr key={ret.id} className="hover:bg-slate-50/70 transition">
                                                {isColVisible('date') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                        {formatDate(ret.date)}
                                                    </td>
                                                )}
                                                {isColVisible('return_number') && (
                                                    <td className="px-4 py-3">
                                                        <Link href={`/sales/returns/${ret.id}`} className="font-bold font-mono text-[#1E6CB6] hover:underline">
                                                            {ret.return_number}
                                                        </Link>
                                                    </td>
                                                )}
                                                {isColVisible('original_sale') && (
                                                    <td className="px-4 py-3 font-mono text-slate-600">
                                                        {ret.original_sale ? (
                                                            <Link href={`/sales/${ret.original_sale.id}`} className="text-slate-800 hover:text-[#1E6CB6] hover:underline">
                                                                {ret.original_sale.order_number}
                                                            </Link>
                                                        ) : (
                                                            <span className="text-slate-400">—</span>
                                                        )}
                                                    </td>
                                                )}
                                                {isColVisible('customer') && <td className="px-4 py-3 font-medium text-slate-800">{ret.contact?.name || 'عميل نقدي'}</td>}
                                                {isColVisible('branch') && <td className="px-4 py-3 text-slate-600">{ret.branch?.name || '—'}</td>}
                                                {isColVisible('payment_status') && (
                                                    <td className="px-4 py-3 text-center">
                                                        {ret.payment_status === 'paid' ? (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                <CheckCircle2 className="w-3 h-3" />
                                                                استلم
                                                            </span>
                                                        ) : ret.payment_status === 'partial' ? (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                استلم جزئياً
                                                            </span>
                                                        ) : (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                مستحق الدفع
                                                            </span>
                                                        )}
                                                    </td>
                                                )}
                                                {isColVisible('total_amount') && <td className="px-4 py-3 font-mono font-bold text-slate-900">{formatCurrency(ret.total_amount)}</td>}
                                                {isColVisible('due_amount') && (
                                                    <td className="px-4 py-3 font-mono font-bold text-rose-600">
                                                        {formatCurrency(due)}
                                                    </td>
                                                )}
                                                {isColVisible('actions') && (
                                                    <td className="px-4 py-3 text-center relative">
                                                        <div className="inline-flex items-center gap-1">
                                                            <Link
                                                                href={`/sales/returns/${ret.id}`}
                                                                className="px-2.5 py-1 text-slate-700 hover:text-[#1E6CB6] bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 text-xs font-semibold transition"
                                                            >
                                                                عرض
                                                            </Link>
                                                            
                                                            {/* خيار Dropdown زر القائمة المنسدلة للعمليات السريعة */}
                                                            <button
                                                                type="button"
                                                                onClick={() => setActiveDropdownId(activeDropdownId === ret.id ? null : ret.id)}
                                                                className="p-1 rounded-lg text-slate-500 hover:bg-slate-100 border border-slate-200"
                                                                title="خيارات إضافية"
                                                            >
                                                                <MoreVertical className="w-4 h-4" />
                                                            </button>

                                                            {activeDropdownId === ret.id && (
                                                                <div className="absolute left-4 top-10 z-30 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 min-w-[160px] text-right">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openEditModal(ret)}
                                                                        className="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 font-medium"
                                                                    >
                                                                        <Edit2 className="w-3.5 h-3.5 text-blue-600" />
                                                                        <span>تعديل المرتجع</span>
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openPaymentModal(ret)}
                                                                        className="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 font-medium"
                                                                    >
                                                                        <Plus className="w-3.5 h-3.5 text-emerald-600" />
                                                                        <span>إضافة قسط</span>
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openViewPaymentsModal(ret)}
                                                                        className="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 font-medium"
                                                                    >
                                                                        <ListOrdered className="w-3.5 h-3.5 text-amber-600" />
                                                                        <span>عرض المدفوعات</span>
                                                                    </button>
                                                                    <div className="border-t border-slate-100 my-1"></div>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openDeleteModal(ret)}
                                                                        className="w-full px-3 py-1.5 text-xs text-rose-600 hover:bg-rose-50 flex items-center gap-2 font-medium"
                                                                    >
                                                                        <Trash2 className="w-3.5 h-3.5 text-rose-600" />
                                                                        <span>حذف المرتجع</span>
                                                                    </button>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                            {summaryMetrics && returns.data?.length > 0 && (
                                <tfoot className="bg-slate-100/90 font-bold text-slate-900 border-t-2 border-slate-300">
                                    <tr>
                                        <td colSpan={5} className="px-4 py-3 text-slate-700">
                                            المجموع:
                                        </td>
                                        <td className="px-4 py-3 text-center">
                                            <span className="text-[11px]">
                                                استلم - {summaryMetrics.paid_count} / مستحق الدفع - {summaryMetrics.due_count}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-slate-900">
                                            {formatCurrency(summaryMetrics.total_amount)}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-rose-600">
                                            {formatCurrency(summaryMetrics.due_amount)}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>

                    {/* Pagination */}
                    {returns.links && returns.total > returns.per_page && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {returns.from} إلى {returns.to} من أصل {returns.total} مرتجع
                            </span>
                            <div className="flex gap-1">
                                {returns.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        disabled={!link.url}
                                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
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

            {/* 1. Modal: تعديل المرتجع (Edit Return Modal) */}
            {editModalOpen && editingReturn && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs animate-in fade-in">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6 space-y-5">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2 text-slate-900 font-bold text-base">
                                <Edit2 className="w-5 h-5 text-blue-600" />
                                <span>تعديل المرتجع: {editingReturn.return_number}</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditModalOpen(false)}
                                className="text-slate-400 hover:text-slate-600 p-1"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handleEditSubmit} className="space-y-4 text-xs">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">تاريخ المرتجع *</label>
                                <input
                                    type="date"
                                    required
                                    value={editForm.date}
                                    onChange={(e) => setEditForm({ ...editForm, date: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                />
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">طريقة استرداد المبلغ *</label>
                                <select
                                    value={editForm.refund_method}
                                    onChange={(e) => setEditForm({ ...editForm, refund_method: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                >
                                    <option value="cash">نقدي (Cash)</option>
                                    <option value="credit">رصيد بالآجل في حساب العميل (Credit)</option>
                                    <option value="replacement">استبدال بضاعة (Replacement)</option>
                                </select>
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">حالة المرتجع *</label>
                                <select
                                    value={editForm.status}
                                    onChange={(e) => setEditForm({ ...editForm, status: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                >
                                    <option value="confirmed">مؤكد ومستلم (Confirmed)</option>
                                    <option value="draft">مسودة (Draft)</option>
                                    <option value="cancelled">ملغي (Cancelled)</option>
                                </select>
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">ملاحظات</label>
                                <textarea
                                    rows="3"
                                    value={editForm.notes}
                                    onChange={(e) => setEditForm({ ...editForm, notes: e.target.value })}
                                    placeholder="سبب الإرجاع أو ملاحظات أخرى..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-[#1E6CB6] outline-none"
                                />
                            </div>

                            <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setEditModalOpen(false)}
                                    className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl font-bold shadow-xs"
                                >
                                    حفظ التعديلات
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* 2. Modal: تأكيد حذف المرتجع (Delete Return Modal) */}
            {deleteModalOpen && deletingReturn && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs animate-in fade-in">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6 space-y-4">
                        <div className="flex items-center gap-3 text-rose-600">
                            <div className="w-10 h-10 rounded-full bg-rose-50 flex items-center justify-center shrink-0">
                                <AlertTriangle className="w-6 h-6" />
                            </div>
                            <div>
                                <h3 className="font-bold text-base text-slate-900">تأكيد حذف المرتجع</h3>
                                <p className="text-xs text-slate-500 mt-0.5">هل أنت متأكد من رغبتك في حذف هذا المرتجع نهائياً؟</p>
                            </div>
                        </div>

                        <div className="bg-slate-50 rounded-xl p-3 space-y-1.5 text-xs text-slate-700 font-mono">
                            <div>رقم المرتجع: <span className="font-bold text-[#1E6CB6]">{deletingReturn.return_number}</span></div>
                            <div>العميل: <span className="font-bold text-slate-900 font-sans">{deletingReturn.contact?.name || 'عميل نقدي'}</span></div>
                            <div>المبلغ الإجمالي: <span className="font-bold text-rose-600">{formatCurrency(deletingReturn.total_amount)}</span></div>
                        </div>

                        <div className="flex justify-end gap-2 pt-3">
                            <button
                                type="button"
                                onClick={() => setDeleteModalOpen(false)}
                                className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold text-xs"
                            >
                                تراجع
                            </button>
                            <button
                                type="button"
                                onClick={handleDeleteSubmit}
                                className="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-xs"
                            >
                                تأكيد الحذف
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* 3. Modal: إضافة قسط للمرتجع (Add Installment Modal) */}
            {paymentModalOpen && payingReturn && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs animate-in fade-in">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2 text-slate-900 font-bold text-sm">
                                <CreditCard className="w-5 h-5 text-emerald-600" />
                                <span>إضافة قسط استرداد: {payingReturn.return_number}</span>
                            </div>
                            <button type="button" onClick={() => setPaymentModalOpen(false)} className="text-slate-400 hover:text-slate-600">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handlePaymentSubmit} className="space-y-3.5 text-xs">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">المبلغ المراد سداده *</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    value={paymentForm.amount}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, amount: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-bold text-emerald-700 focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">طريقة الدفع *</label>
                                <select
                                    required
                                    value={paymentForm.payment_method_id}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, payment_method_id: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                >
                                    {paymentMethods.map((pm) => (
                                        <option key={pm.id} value={pm.id}>{pm.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">تاريخ السداد *</label>
                                <input
                                    type="date"
                                    required
                                    value={paymentForm.date}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, date: e.target.value })}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الرقم المرجعي / رقم السند</label>
                                <input
                                    type="text"
                                    value={paymentForm.reference}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, reference: e.target.value })}
                                    placeholder="اختياري (سند صرف، رقم تحويل...)"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">ملاحظات السداد</label>
                                <input
                                    type="text"
                                    value={paymentForm.notes}
                                    onChange={(e) => setPaymentForm({ ...paymentForm, notes: e.target.value })}
                                    placeholder="ملاحظات اختيارية..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                                />
                            </div>

                            <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setPaymentModalOpen(false)}
                                    className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-xs"
                                >
                                    حفظ القسط
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* 4. Modal: عرض مدفوعات المرتجع كجدول أقساط منفصل (View Payments Modal) */}
            {viewPaymentsModalOpen && selectedReturnForPayments && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs animate-in fade-in">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-2xl p-6 space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2 text-slate-900 font-bold text-base">
                                <ListOrdered className="w-5 h-5 text-amber-600" />
                                <span>سجل أقساط ومدفوعات المرتجع: {selectedReturnForPayments.return_number}</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => setViewPaymentsModalOpen(false)}
                                className="text-slate-400 hover:text-slate-600 p-1"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        {/* Financial summary bar inside modal */}
                        <div className="grid grid-cols-3 gap-3 bg-slate-50 rounded-xl p-3 text-center text-xs">
                            <div>
                                <span className="text-slate-500 block">إجمالي المرتجع</span>
                                <span className="font-bold font-mono text-slate-900 text-sm">
                                    {formatCurrency(selectedReturnForPayments.total_amount)}
                                </span>
                            </div>
                            <div>
                                <span className="text-emerald-600 block">المسدد فعلياً</span>
                                <span className="font-bold font-mono text-emerald-700 text-sm">
                                    {formatCurrency(selectedReturnForPayments.paid_amount)}
                                </span>
                            </div>
                            <div>
                                <span className="text-rose-600 block">المتبقي المطلوب</span>
                                <span className="font-bold font-mono text-rose-700 text-sm">
                                    {formatCurrency(Math.max(0, Number(selectedReturnForPayments.total_amount || 0) - Number(selectedReturnForPayments.paid_amount || 0)))}
                                </span>
                            </div>
                        </div>

                        {/* Installments Table */}
                        <div className="overflow-x-auto rounded-xl border border-slate-200 max-h-64">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200 sticky top-0">
                                    <tr>
                                        <th className="px-3 py-2"># المرجع</th>
                                        <th className="px-3 py-2">التاريخ</th>
                                        <th className="px-3 py-2">المبلغ</th>
                                        <th className="px-3 py-2">طريقة الدفع</th>
                                        <th className="px-3 py-2">المستخدم</th>
                                        <th className="px-3 py-2 text-center">إجراء</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {(!selectedReturnForPayments.payments || selectedReturnForPayments.payments.length === 0) ? (
                                        <tr>
                                            <td colSpan={6} className="px-4 py-8 text-center text-slate-400">
                                                لا توجد أقساط مسددة مسجلة لهذا المرتجع بعد.
                                            </td>
                                        </tr>
                                    ) : (
                                        selectedReturnForPayments.payments.map((pmt) => (
                                            <tr key={pmt.id} className="hover:bg-slate-50/70 transition">
                                                <td className="px-3 py-2 font-mono font-bold text-[#1E6CB6]">
                                                    {pmt.reference || `#PAY-${pmt.id}`}
                                                </td>
                                                <td className="px-3 py-2 font-mono text-slate-600">
                                                    {pmt.date}
                                                </td>
                                                <td className="px-3 py-2 font-mono font-bold text-emerald-700">
                                                    {formatCurrency(pmt.amount)}
                                                </td>
                                                <td className="px-3 py-2 text-slate-700">
                                                    {pmt.payment_method?.name || 'نقدي'}
                                                </td>
                                                <td className="px-3 py-2 text-slate-600">
                                                    {pmt.user?.name || '—'}
                                                </td>
                                                <td className="px-3 py-2 text-center">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDeletePayment(pmt.id)}
                                                        className="p-1 rounded text-rose-600 hover:bg-rose-50"
                                                        title="حذف هذا القسط"
                                                    >
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <div className="flex justify-between items-center pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => openPaymentModal(selectedReturnForPayments)}
                                className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs transition"
                            >
                                <Plus className="w-4 h-4" />
                                <span>إضافة قسط جديد الآن</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewPaymentsModalOpen(false)}
                                className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
