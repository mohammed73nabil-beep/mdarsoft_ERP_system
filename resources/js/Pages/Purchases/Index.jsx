import React, { useState, useEffect, useRef } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShoppingBag,
    Plus,
    Search,
    Filter,
    Calendar,
    Building2,
    Warehouse,
    UserCheck,
    CreditCard,
    DollarSign,
    Clock,
    CheckCircle2,
    Eye,
    Edit,
    Trash2,
    CornerUpLeft,
    FileText,
    AlertCircle,
    ChevronDown,
    ChevronUp,
    X,
    Columns,
    Printer,
    Download,
    Receipt,
    Paperclip,
    Upload,
} from 'lucide-react';

export default function PurchaseIndex({
    orders,
    filters = {},
    metrics = {},
    branches = [],
    warehouses = [],
    suppliers = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
}) {
    const today = new Date().toISOString().split('T')[0];

    // Filters state
    const [search, setSearch] = useState(filters.search || '');
    const [showFilters, setShowFilters] = useState(false);
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [status, setStatus] = useState(filters.status || '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    // Row dropdown menu state
    const [activeDropdownId, setActiveDropdownId] = useState(null);
    const dropdownRef = useRef(null);

    // Column visibility state
    const [showColumnVisibility, setShowColumnVisibility] = useState(false);
    const columnMenuRef = useRef(null);
    const [visibleColumns, setVisibleColumns] = useState({
        order_number: true,
        date: true,
        supplier: true,
        warehouse: true,
        lines_count: true,
        total_amount: true,
        paid_amount: true,
        remaining: true,
        status: true,
        payment_status: true,
        actions: true,
    });

    // Modals state
    const [addPaymentOrder, setAddPaymentOrder] = useState(null);
    const [viewPaymentsOrder, setViewPaymentsOrder] = useState(null);
    const [attachmentsOrder, setAttachmentsOrder] = useState(null);
    const [inspectOrder, setInspectOrder] = useState(null);
    // Attachment Form
    const attachmentForm = useForm({
        document: null,
    });

    // Payment Form (useForm)
    const paymentForm = useForm({
        amount: '',
        date: today,
        payment_method_id: paymentMethods[0]?.id || '',
        treasury_id: '',
        bank_account_id: '',
        reference: '',
    });

    // Close dropdowns on click outside
    useEffect(() => {
        const handleClickOutside = (event) => {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
                setActiveDropdownId(null);
            }
            if (columnMenuRef.current && !columnMenuRef.current.contains(event.target)) {
                setShowColumnVisibility(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const toggleColumn = (key) => {
        setVisibleColumns((prev) => ({
            ...prev,
            [key]: !prev[key],
        }));
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/purchases/list',
            {
                search,
                branch_id: branchId,
                warehouse_id: warehouseId,
                contact_id: contactId,
                status,
                payment_status: paymentStatus,
                date_from: dateFrom,
                date_to: dateTo,
            },
            { preserveState: true }
        );
    };

    const handleReset = () => {
        setSearch('');
        setBranchId('');
        setWarehouseId('');
        setContactId('');
        setStatus('');
        setPaymentStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/purchases/list', {}, { preserveState: true });
    };

    const handleDelete = (order) => {
        setActiveDropdownId(null);
        if (confirm(`هل أنت متأكد من حذف أمر الشراء رقم ${order.order_number}؟`)) {
            router.delete(`/purchases/${order.id}`);
        }
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    // Open Add Payment Modal
    const openAddPaymentModal = (order) => {
        const remaining = Math.max(0, Number(order.total_amount) - Number(order.paid_amount));
        setAddPaymentOrder(order);
        paymentForm.setData({
            amount: remaining > 0 ? remaining : '',
            date: today,
            payment_method_id: paymentMethods[0]?.id || '',
            treasury_id: treasuries.find((t) => t.branch_id === order.branch_id)?.id || treasuries[0]?.id || '',
            bank_account_id: bankAccounts.find((b) => b.branch_id === order.branch_id)?.id || bankAccounts[0]?.id || '',
            reference: '',
        });
        setActiveDropdownId(null);
    };

    const handleStorePayment = (e) => {
        e.preventDefault();
        if (!addPaymentOrder) return;

        paymentForm.post(`/purchases/${addPaymentOrder.id}/payments`, {
            preserveScroll: true,
            onSuccess: () => {
                setAddPaymentOrder(null);
                paymentForm.reset();
            },
        });
    };

    // Open View Payments Modal
    const openViewPaymentsModal = (order) => {
        setViewPaymentsOrder(order);
        setActiveDropdownId(null);
    };

    // Delete Payment
    const handleDeletePayment = (paymentId) => {
        if (!confirm('هل أنت متأكد من حذف هذه الدفعة؟ سيتم إعادة احتساب رصيد الفاتورة والمورد.')) return;

        router.delete(`/purchases/payments/${paymentId}`, {
            preserveScroll: true,
            onSuccess: () => {
                // If viewing payments, update local modal state or close
                if (viewPaymentsOrder) {
                    setViewPaymentsOrder((prev) => {
                        if (!prev) return null;
                        const updatedPayments = (prev.payments || []).filter((p) => p.id !== paymentId);
                        const deletedPayment = (prev.payments || []).find((p) => p.id === paymentId);
                        const deletedAmt = Number(deletedPayment?.amount || 0);
                        const newPaid = Math.max(0, Number(prev.paid_amount) - deletedAmt);
                        return {
                            ...prev,
                            paid_amount: newPaid,
                            payment_status: newPaid === 0 ? 'unpaid' : 'partial',
                            payments: updatedPayments,
                        };
                    });
                }
            },
        });
    };

    // Export CSV
    const exportCSV = () => {
        const rows = orders.data || [];
        if (rows.length === 0) {
            alert('لا توجد بيانات مشتريات للتصدير.');
            return;
        }

        const headers = [
            'رقم الفاتورة',
            'التاريخ',
            'المورد',
            'الفرع',
            'المستودع',
            'عدد الأسطر',
            'الإجمالي (ر.س)',
            'المدفوع (ر.س)',
            'المتبقي (ر.س)',
            'حالة الاستلام',
            'حالة الدفع',
        ];

        const csvRows = [headers.join(',')];

        rows.forEach((order) => {
            const remaining = Math.max(0, Number(order.total_amount) - Number(order.paid_amount));
            const statusLabel = order.status === 'received' ? 'مستلم بالمخزن' : order.status === 'confirmed' ? 'بانتظار الاستلام' : 'ملغى';
            const payLabel = order.payment_status === 'paid' ? 'مدفوع بالكامل' : order.payment_status === 'partial' ? 'سداد جزئي' : 'غير مدفوع (آجل)';

            const row = [
                `"${order.order_number || ''}"`,
                `"${order.date || ''}"`,
                `"${(order.contact?.name || 'مورد عام').replace(/"/g, '""')}"`,
                `"${(order.branch?.name || '').replace(/"/g, '""')}"`,
                `"${(order.warehouse?.name || '—').replace(/"/g, '""')}"`,
                `"${order.lines_count || 0}"`,
                `"${Number(order.total_amount || 0).toFixed(2)}"`,
                `"${Number(order.paid_amount || 0).toFixed(2)}"`,
                `"${remaining.toFixed(2)}"`,
                `"${statusLabel}"`,
                `"${payLabel}"`,
            ];
            csvRows.push(row.join(','));
        });

        const csvContent = '\uFEFF' + csvRows.join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `purchases_${new Date().toISOString().slice(0, 10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    // Print table
    const handlePrint = () => {
        window.print();
    };

    const getStatusBadge = (statusVal) => {
        switch (statusVal) {
            case 'received':
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <CheckCircle2 className="w-3.5 h-3.5" />
                        مستلم بالمخزن
                    </span>
                );
            case 'confirmed':
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <Clock className="w-3.5 h-3.5" />
                        بانتظار الاستلام
                    </span>
                );
            case 'cancelled':
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <X className="w-3.5 h-3.5" />
                        ملغى
                    </span>
                );
            default:
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        {statusVal}
                    </span>
                );
        }
    };

    const getPaymentBadge = (payStatus) => {
        switch (payStatus) {
            case 'paid':
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        مدفوع بالكامل
                    </span>
                );
            case 'partial':
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                        سداد جزئي
                    </span>
                );
            case 'unpaid':
            default:
                return (
                    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        غير مدفوع (آجل)
                    </span>
                );
        }
    };

    const orderList = orders.data || [];

    return (
        <AppLayout>
            <Head title="قائمة المشتريات وفواتير الشراء" />

            <div className="space-y-6 text-sm">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <div className="p-3 bg-blue-50 rounded-2xl border border-blue-100 text-blue-600 shadow-2xs">
                            <ShoppingBag className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">قائمة المشتريات وفواتير الشراء</h1>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">إدارة أوامر الشراء، استلام البضائع، وتتبع سداد الموردين</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5 flex-wrap">
                        <Link
                            href="/purchases/returns"
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <CornerUpLeft className="w-4 h-4 text-rose-500" />
                            مرتجع المشتريات
                        </Link>
                        <Link
                            href="/purchases/create"
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs hover:shadow transition"
                        >
                            <Plus className="w-4 h-4 stroke-[2.5]" />
                            إضافة فاتورة مشتريات
                        </Link>
                    </div>
                </div>

                {/* Metrics */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 print:hidden">
                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">إجمالي المشتريات</span>
                            <div className="p-2 rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
                                <ShoppingBag className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 font-mono tracking-tight">
                            {formatCurrency(metrics.total_purchases)}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            {metrics.total_count || 0} فاتورة مسجلة
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">المسدد للموردين</span>
                            <div className="p-2 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                                <DollarSign className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-emerald-600 font-mono tracking-tight">
                            {formatCurrency(metrics.total_paid)}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            دفعات نقدية وبنكية
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">المتبقي غير المسدد</span>
                            <div className="p-2 rounded-xl bg-amber-50 text-amber-600 border border-amber-100">
                                <CreditCard className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-amber-600 font-mono tracking-tight">
                            {formatCurrency(metrics.total_due)}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            مستحقات واجبة السداد
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs hover:shadow-md transition">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-xs font-bold text-slate-600">عدد الفواتير</span>
                            <div className="p-2 rounded-xl bg-teal-50 text-teal-600 border border-teal-100">
                                <FileText className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 font-mono tracking-tight">
                            {orders.total || 0}
                        </div>
                        <div className="text-xs font-semibold text-slate-500 mt-1">
                            بحسب الفلاتر المحددة
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs print:hidden space-y-4">
                    <div className="flex items-center justify-between">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl border transition cursor-pointer"
                            style={showFilters ? { background: '#2563eb', color: '#fff', borderColor: '#2563eb' } : { background: '#fff', color: '#1e293b', borderColor: '#cbd5e1' }}
                        >
                            <Filter className="w-4 h-4" />
                            <span>التصفية المتقدمة</span>
                            {showFilters ? <ChevronUp className="w-4 h-4" /> : <ChevronDown className="w-4 h-4" />}
                        </button>
                    </div>
                    {showFilters && (
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3">
                        <div className="lg:col-span-2">
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3.5" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة، اسم المورد..."
                                    className="w-full pl-3 pr-9 py-2.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                                />
                            </div>
                        </div>

                        <div>
                            <select
                                value={contactId}
                                onChange={(e) => setContactId(e.target.value)}
                                className="w-full px-3 py-2.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                            >
                                <option value="">كل الموردين</option>
                                {suppliers.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <select
                                value={warehouseId}
                                onChange={(e) => setWarehouseId(e.target.value)}
                                className="w-full px-3 py-2.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                            >
                                <option value="">كل المستودعات</option>
                                {warehouses.map((w) => (
                                    <option key={w.id} value={w.id}>{w.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <select
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="w-full px-3 py-2.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                            >
                                <option value="">حالة الاستلام</option>
                                <option value="received">مستلم بالمخزن</option>
                                <option value="confirmed">بانتظار الاستلام</option>
                                <option value="cancelled">ملغى</option>
                            </select>
                        </div>

                        <div>
                            <select
                                value={paymentStatus}
                                onChange={(e) => setPaymentStatus(e.target.value)}
                                className="w-full px-3 py-2.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                            >
                                <option value="">حالة الدفع</option>
                                <option value="paid">مدفوع</option>
                                <option value="partial">جزئي</option>
                                <option value="unpaid">غير مدفوع (آجل)</option>
                            </select>
                        </div>

                        <div>
                            <input
                                type="date"
                                value={dateFrom}
                                onChange={(e) => setDateFrom(e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition"
                            />
                        </div>

                        <div className="flex items-center gap-1.5">
                            <button
                                type="submit"
                                className="flex-1 py-2.5 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-2xs transition"
                            >
                                تصفية
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="py-2.5 px-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs transition border border-slate-200"
                                title="إعادة تعيين"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                    </form>
                    )}
                </div>

                {/* Table Actions Toolbar (Export, Print, Column Visibility) */}
                <div className="flex items-center justify-between gap-3 bg-white px-4 py-3 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="text-xs font-bold text-slate-700">
                        عرض <span className="text-blue-600">{orderList.length}</span> من أصل <span className="text-slate-900">{orders.total || 0}</span> فاتورة
                    </div>

                    <div className="flex items-center gap-2">
                        {/* Export CSV */}
                        <button
                            type="button"
                            onClick={exportCSV}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                            title="تصدير إلى ملف CSV"
                        >
                            <Download className="w-3.5 h-3.5 text-emerald-600" />
                            تصدير CSV
                        </button>

                        {/* Print */}
                        <button
                            type="button"
                            onClick={handlePrint}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                            title="طباعة الجدول"
                        >
                            <Printer className="w-3.5 h-3.5 text-blue-600" />
                            طباعة
                        </button>

                        {/* Column Visibility Menu */}
                        <div className="relative" ref={columnMenuRef}>
                            <button
                                type="button"
                                onClick={() => setShowColumnVisibility(!showColumnVisibility)}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 shadow-2xs transition"
                            >
                                <Columns className="w-3.5 h-3.5 text-slate-600" />
                                رؤية الأعمدة
                                <ChevronDown className="w-3 h-3 text-slate-400" />
                            </button>

                            {showColumnVisibility && (
                                <div className="absolute left-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-slate-200 p-2.5 z-50 space-y-1">
                                    <div className="text-[11px] font-bold text-slate-500 px-2 py-1 border-b border-slate-100">
                                        إظهار / إخفاء أعمدة الجدول:
                                    </div>
                                    {[
                                        { key: 'order_number', label: 'رقم الفاتورة' },
                                        { key: 'date', label: 'التاريخ' },
                                        { key: 'supplier', label: 'المورد' },
                                        { key: 'warehouse', label: 'المستودع' },
                                        { key: 'lines_count', label: 'الأسطر' },
                                        { key: 'total_amount', label: 'الإجمالي' },
                                        { key: 'paid_amount', label: 'المدفوع' },
                                        { key: 'remaining', label: 'المتبقي' },
                                        { key: 'status', label: 'حالة الاستلام' },
                                        { key: 'payment_status', label: 'حالة الدفع' },
                                        { key: 'actions', label: 'خيار' },
                                    ].map((col) => (
                                        <label
                                            key={col.key}
                                            className="flex items-center gap-2 p-1.5 hover:bg-slate-50 rounded-lg cursor-pointer text-xs font-medium text-slate-700"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={visibleColumns[col.key]}
                                                onChange={() => toggleColumn(col.key)}
                                                className="w-3.5 h-3.5 rounded text-blue-600 border-slate-300 focus:ring-0"
                                            />
                                            <span>{col.label}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* Table */}
                <div className="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-xs print:border-none print:shadow-none">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50/90 border-b border-slate-200 text-slate-700 font-bold uppercase tracking-wider print:bg-gray-100">
                                <tr>
                                    {visibleColumns.order_number && <th className="py-3.5 px-4 font-black">رقم الفاتورة</th>}
                                    {visibleColumns.date && <th className="py-3.5 px-4 font-black">التاريخ</th>}
                                    {visibleColumns.supplier && <th className="py-3.5 px-4 font-black">المورد</th>}
                                    {visibleColumns.warehouse && <th className="py-3.5 px-4 font-black">المستودع</th>}
                                    {visibleColumns.lines_count && <th className="py-3.5 px-4 text-center font-black">الأسطر</th>}
                                    {visibleColumns.total_amount && <th className="py-3.5 px-4 font-black">الإجمالي</th>}
                                    {visibleColumns.paid_amount && <th className="py-3.5 px-4 font-black">المدفوع</th>}
                                    {visibleColumns.remaining && <th className="py-3.5 px-4 font-black">المتبقي</th>}
                                    {visibleColumns.status && <th className="py-3.5 px-4 text-center font-black">حالة الاستلام</th>}
                                    {visibleColumns.payment_status && <th className="py-3.5 px-4 text-center font-black">حالة الدفع</th>}
                                    {visibleColumns.actions && <th className="py-3.5 px-4 text-center font-black print:hidden">خيار</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-800">
                                {orderList.length > 0 ? (
                                    orderList.map((order) => {
                                        const remaining = Math.max(0, Number(order.total_amount) - Number(order.paid_amount));
                                        return (
                                            <tr key={order.id} className="hover:bg-blue-50/40 transition">
                                                {visibleColumns.order_number && (
                                                    <td className="py-3.5 px-4 font-bold text-blue-600">
                                                        <Link href={`/purchases/${order.id}`} className="hover:underline">
                                                            {order.order_number}
                                                        </Link>
                                                    </td>
                                                )}
                                                {visibleColumns.date && (
                                                    <td className="py-3.5 px-4 font-mono font-medium text-slate-600">
                                                        {order.date}
                                                    </td>
                                                )}
                                                {visibleColumns.supplier && (
                                                    <td className="py-3.5 px-4 font-bold text-slate-900">
                                                        {order.contact?.name || 'مورد عام'}
                                                    </td>
                                                )}
                                                {visibleColumns.warehouse && (
                                                    <td className="py-3.5 px-4 font-medium text-slate-600">
                                                        {order.warehouse?.name || '—'}
                                                    </td>
                                                )}
                                                {visibleColumns.lines_count && (
                                                    <td className="py-3.5 px-4 text-center">
                                                        <span className="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200">
                                                            {order.lines_count || 0}
                                                        </span>
                                                    </td>
                                                )}
                                                {visibleColumns.total_amount && (
                                                    <td className="py-3.5 px-4 font-black text-slate-900 font-mono">
                                                        {formatCurrency(order.total_amount)}
                                                    </td>
                                                )}
                                                {visibleColumns.paid_amount && (
                                                    <td className="py-3.5 px-4 font-bold text-emerald-600 font-mono">
                                                        {formatCurrency(order.paid_amount)}
                                                    </td>
                                                )}
                                                {visibleColumns.remaining && (
                                                    <td className="py-3.5 px-4 font-bold text-amber-600 font-mono">
                                                        {formatCurrency(remaining)}
                                                    </td>
                                                )}
                                                {visibleColumns.status && (
                                                    <td className="py-3.5 px-4 text-center">
                                                        {getStatusBadge(order.status)}
                                                    </td>
                                                )}
                                                {visibleColumns.payment_status && (
                                                    <td className="py-3.5 px-4 text-center">
                                                        {getPaymentBadge(order.payment_status)}
                                                    </td>
                                                )}
                                                {visibleColumns.actions && (
                                                    <td className="py-3.5 px-4 text-center relative print:hidden">
                                                        <div className="inline-block text-right">
                                                            <button
                                                                type="button"
                                                                onClick={(e) => {
                                                                    e.stopPropagation();
                                                                    setActiveDropdownId(activeDropdownId === order.id ? null : order.id);
                                                                }}
                                                                className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-[#1E6CB6] hover:bg-[#185590] text-white shadow-2xs transition"
                                                            >
                                                                خيار
                                                                <ChevronDown className="w-3.5 h-3.5 stroke-[2.5]" />
                                                            </button>

                                                            {activeDropdownId === order.id && (
                                                                <div
                                                                    ref={dropdownRef}
                                                                    className="absolute left-4 top-10 mt-1 w-48 bg-white rounded-xl shadow-2xl border border-slate-200 py-1.5 z-50 text-right animate-in fade-in-50 duration-100"
                                                                >
                                                                    {/* 1. فحص */}
                                                                    <Link
                                                                        href={`/purchases/${order.id}`}
                                                                        className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-600 transition"
                                                                    >
                                                                        <Eye className="w-3.5 h-3.5 text-blue-500" />
                                                                        فحص الفاتورة
                                                                    </Link>

                                                                    {/* 2. تعديل */}
                                                                    {order.status === 'confirmed' ? (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                setActiveDropdownId(null);
                                                                                alert('تعديل فاتورة الشراء غير مدعوم برمجياً حالياً حفاظاً على القيود وسجل الاعتماد المحاسبي؛ يرجى حذف الفاتورة غير المستلمة وإعادة إدخالها.');
                                                                            }}
                                                                            className="w-full flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition text-right"
                                                                        >
                                                                            <Edit className="w-3.5 h-3.5 text-amber-500" />
                                                                            تعديل (غير مستلمة)
                                                                        </button>
                                                                    ) : (
                                                                        <span
                                                                            className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-400 cursor-not-allowed bg-slate-50/60"
                                                                            title="الفاتورة مقفلة ومستلمة بالمخزن"
                                                                        >
                                                                            <Edit className="w-3.5 h-3.5 text-slate-400" />
                                                                            تعديل (مقفلة)
                                                                        </span>
                                                                    )}

                                                                    {/* 3. إضافة قسط */}
                                                                    {remaining > 0 ? (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openAddPaymentModal(order)}
                                                                            className="w-full flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50 transition text-right"
                                                                        >
                                                                            <DollarSign className="w-3.5 h-3.5 text-emerald-600" />
                                                                            إضافة قسط (سداد)
                                                                        </button>
                                                                    ) : (
                                                                        <span className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-400 cursor-not-allowed bg-slate-50/60">
                                                                            <DollarSign className="w-3.5 h-3.5 text-slate-400" />
                                                                            إضافة قسط (مسددة)
                                                                        </span>
                                                                    )}

                                                                    {/* 4. عرض المدفوعات */}
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openViewPaymentsModal(order)}
                                                                        className="w-full flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition text-right"
                                                                    >
                                                                        <Receipt className="w-3.5 h-3.5 text-sky-600" />
                                                                        عرض المدفوعات ({order.payments?.length || 0})
                                                                    </button>

                                                                    {/* 5. مرتجع مشتريات */}
                                                                    {order.status === 'received' ? (
                                                                        <Link
                                                                            href={`/purchases/returns/create?order_id=${order.id}`}
                                                                            className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-600 transition"
                                                                        >
                                                                            <CornerUpLeft className="w-3.5 h-3.5 text-rose-500" />
                                                                            مرتجع مشتريات
                                                                        </Link>
                                                                    ) : (
                                                                        <span
                                                                            className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-400 cursor-not-allowed bg-slate-50/60"
                                                                            title="يجب استلام الفاتورة بالمخزن قبل عمل مرتجع"
                                                                        >
                                                                            <CornerUpLeft className="w-3.5 h-3.5 text-slate-400" />
                                                                            مرتجع مشتريات (غير مستلمة)
                                                                        </span>
                                                                    )}

                                                                    {/* 6. الملفات والمرفقات */}
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            setActiveDropdownId(null);
                                                                            setAttachmentsOrder(order);
                                                                            attachmentForm.reset();
                                                                        }}
                                                                        className="w-full flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-600 transition text-right"
                                                                    >
                                                                        <Paperclip className="w-3.5 h-3.5 text-indigo-500" />
                                                                        الملفات والمرفقات
                                                                        {order.document && (
                                                                            <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-auto" title="يوجد ملف مرفق" />
                                                                        )}
                                                                    </button>

                                                                    {/* Divider */}
                                                                    <div className="my-1 border-t border-slate-100" />

                                                                    {/* 6. حذف */}
                                                                    {order.status === 'confirmed' && (!order.payments || order.payments.length === 0) ? (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => handleDelete(order)}
                                                                            className="w-full flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 transition text-right"
                                                                        >
                                                                            <Trash2 className="w-3.5 h-3.5 text-rose-500" />
                                                                            حذف أمر الشراء
                                                                        </button>
                                                                    ) : (
                                                                        <span
                                                                            className="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-400 cursor-not-allowed bg-slate-50/60"
                                                                            title="لا يمكن حذف فاتورة مستلمة أو مسجل عليها دفعات"
                                                                        >
                                                                            <Trash2 className="w-3.5 h-3.5 text-slate-400" />
                                                                            حذف (مقفلة/مدفوعة)
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            )}
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan={11} className="py-12 text-center text-slate-500">
                                            <div className="flex flex-col items-center justify-center gap-2">
                                                <ShoppingBag className="w-10 h-10 text-slate-300" />
                                                <span className="font-bold text-slate-600">لا توجد فواتير مشتريات مطابقة للبحث</span>
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {orders.links && orders.links.length > 3 && (
                        <div className="p-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-600 font-medium print:hidden">
                            <div>
                                عرض {orders.from || 0} إلى {orders.to || 0} من أصل {orders.total} فاتورة
                            </div>
                            <div className="flex items-center gap-1">
                                {orders.links.map((link, i) => (
                                    <Link
                                        key={i}
                                        href={link.url || '#'}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1.5 rounded-lg transition text-xs font-bold ${
                                            link.active
                                                ? 'bg-blue-600 text-white shadow-2xs'
                                                : link.url
                                                ? 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'
                                                : 'text-slate-400 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>

            {/* Modal: إضافة قسط (Add Payment Modal) */}
            {addPaymentOrder && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg p-5 sm:p-6 space-y-4 animate-in fade-in-50 zoom-in-95">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2.5">
                                <div className="p-2 bg-emerald-50 rounded-xl text-emerald-600">
                                    <DollarSign className="w-5 h-5" />
                                </div>
                                <div>
                                    <h2 className="text-base font-black text-slate-900">إضافة قسط / سداد لمورد</h2>
                                    <p className="text-xs text-slate-500">فاتورة رقم: {addPaymentOrder.order_number} ({addPaymentOrder.contact?.name})</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setAddPaymentOrder(null)}
                                className="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Order financials summary */}
                        <div className="grid grid-cols-3 gap-2 p-3 bg-slate-50 rounded-xl text-xs">
                            <div>
                                <span className="text-slate-500 block">إجمالي الفاتورة:</span>
                                <span className="font-bold text-slate-900 font-mono">{formatCurrency(addPaymentOrder.total_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 block">المسدد سابقاً:</span>
                                <span className="font-bold text-emerald-600 font-mono">{formatCurrency(addPaymentOrder.paid_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 block">المتبقي المطلوب:</span>
                                <span className="font-bold text-amber-600 font-mono">
                                    {formatCurrency(Math.max(0, Number(addPaymentOrder.total_amount) - Number(addPaymentOrder.paid_amount)))}
                                </span>
                            </div>
                        </div>

                        <form onSubmit={handleStorePayment} className="space-y-3.5 text-xs">
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">المبلغ المراد سداده (ر.س) *</label>
                                <input
                                    type="number"
                                    min="0.01"
                                    step="any"
                                    max={Math.max(0, Number(addPaymentOrder.total_amount) - Number(addPaymentOrder.paid_amount))}
                                    value={paymentForm.data.amount}
                                    onChange={(e) => paymentForm.setData('amount', e.target.value)}
                                    placeholder="0.00"
                                    required
                                    className="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 font-mono font-bold focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                />
                                {paymentForm.errors.amount && (
                                    <p className="text-[11px] text-rose-500 mt-1">{paymentForm.errors.amount}</p>
                                )}
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">تاريخ السداد *</label>
                                    <input
                                        type="date"
                                        value={paymentForm.data.date}
                                        onChange={(e) => paymentForm.setData('date', e.target.value)}
                                        required
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                    />
                                    {paymentForm.errors.date && (
                                        <p className="text-[11px] text-rose-500 mt-1">{paymentForm.errors.date}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="block font-bold text-slate-700 mb-1">طريقة الدفع *</label>
                                    <select
                                        value={paymentForm.data.payment_method_id}
                                        onChange={(e) => paymentForm.setData('payment_method_id', e.target.value)}
                                        required
                                        className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                    >
                                        {paymentMethods.map((pm) => (
                                            <option key={pm.id} value={pm.id}>{pm.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {treasuries.length > 0 && (
                                    <div>
                                        <label className="block font-bold text-slate-700 mb-1">الخزينة (الصندوق)</label>
                                        <select
                                            value={paymentForm.data.treasury_id}
                                            onChange={(e) => paymentForm.setData('treasury_id', e.target.value)}
                                            className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                        >
                                            <option value="">بدون خزينة</option>
                                            {treasuries.map((t) => (
                                                <option key={t.id} value={t.id}>{t.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                {bankAccounts.length > 0 && (
                                    <div>
                                        <label className="block font-bold text-slate-700 mb-1">الحساب البنكي</label>
                                        <select
                                            value={paymentForm.data.bank_account_id}
                                            onChange={(e) => paymentForm.setData('bank_account_id', e.target.value)}
                                            className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                        >
                                            <option value="">بدون حساب بنكي</option>
                                            {bankAccounts.map((b) => (
                                                <option key={b.id} value={b.id}>{b.bank_name} - {b.account_number}</option>
                                            ))}
                                        </select>
                                    </div>
                                )}
                            </div>

                            <div>
                                <label className="block font-bold text-slate-700 mb-1">رقم المرجع أو سند الصرف</label>
                                <input
                                    type="text"
                                    value={paymentForm.data.reference}
                                    onChange={(e) => paymentForm.setData('reference', e.target.value)}
                                    placeholder="رقم التحويل البنكي أو الشيك..."
                                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:border-emerald-500 transition"
                                />
                            </div>

                            <div className="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => setAddPaymentOrder(null)}
                                    className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={paymentForm.processing}
                                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition disabled:opacity-50"
                                >
                                    {paymentForm.processing ? 'جارٍ الحفظ...' : 'تأكيد وحفظ القسط'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Modal: عرض المدفوعات (View Payments Modal) */}
            {viewPaymentsOrder && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl p-5 sm:p-6 space-y-4 animate-in fade-in-50 zoom-in-95">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2.5">
                                <div className="p-2 bg-sky-50 rounded-xl text-sky-600">
                                    <Receipt className="w-5 h-5" />
                                </div>
                                <div>
                                    <h2 className="text-base font-black text-slate-900">سجل مدفوعات وأقساط الفاتورة</h2>
                                    <p className="text-xs text-slate-500">فاتورة رقم: {viewPaymentsOrder.order_number} ({viewPaymentsOrder.contact?.name})</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setViewPaymentsOrder(null)}
                                className="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Financial summary bar */}
                        <div className="grid grid-cols-3 gap-2 p-3 bg-slate-50 rounded-xl text-xs">
                            <div>
                                <span className="text-slate-500 block">إجمالي الفاتورة:</span>
                                <span className="font-bold text-slate-900 font-mono">{formatCurrency(viewPaymentsOrder.total_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 block">إجمالي المسدد:</span>
                                <span className="font-bold text-emerald-600 font-mono">{formatCurrency(viewPaymentsOrder.paid_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 block">المتبقي:</span>
                                <span className="font-bold text-amber-600 font-mono">
                                    {formatCurrency(Math.max(0, Number(viewPaymentsOrder.total_amount) - Number(viewPaymentsOrder.paid_amount)))}
                                </span>
                            </div>
                        </div>

                        {/* Payments list table */}
                        {viewPaymentsOrder.payments && viewPaymentsOrder.payments.length > 0 ? (
                            <div className="overflow-x-auto border border-slate-100 rounded-xl">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                        <tr>
                                            <th className="py-2.5 px-3">التاريخ</th>
                                            <th className="py-2.5 px-3">المبلغ</th>
                                            <th className="py-2.5 px-3">طريقة الدفع</th>
                                            <th className="py-2.5 px-3">الخزينة / الحساب</th>
                                            <th className="py-2.5 px-3">المرجع</th>
                                            <th className="py-2.5 px-2 text-center w-12">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-800">
                                        {viewPaymentsOrder.payments.map((p) => (
                                            <tr key={p.id} className="hover:bg-slate-50/60 transition">
                                                <td className="py-2.5 px-3 font-mono text-slate-600">{p.date}</td>
                                                <td className="py-2.5 px-3 font-bold text-emerald-600 font-mono">
                                                    {formatCurrency(p.amount)}
                                                </td>
                                                <td className="py-2.5 px-3 font-medium">
                                                    {p.payment_method?.name || 'نقدي'}
                                                </td>
                                                <td className="py-2.5 px-3 text-slate-600">
                                                    {p.treasury?.name || p.bank_account?.bank_name || '—'}
                                                </td>
                                                <td className="py-2.5 px-3 font-mono text-slate-500">
                                                    {p.reference || '—'}
                                                </td>
                                                <td className="py-2.5 px-2 text-center">
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDeletePayment(p.id)}
                                                        className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                                        title="حذف هذه الدفعة"
                                                    >
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <div className="py-8 text-center text-slate-500 text-xs bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                                لا توجد دفعات مسجلة لهذه الفاتورة حتى الآن.
                            </div>
                        )}

                        <div className="pt-2 flex items-center justify-between border-t border-slate-100">
                            {Math.max(0, Number(viewPaymentsOrder.total_amount) - Number(viewPaymentsOrder.paid_amount)) > 0 && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        const ord = viewPaymentsOrder;
                                        setViewPaymentsOrder(null);
                                        openAddPaymentModal(ord);
                                    }}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition"
                                >
                                    <Plus className="w-3.5 h-3.5" />
                                    إضافة قسط جديد
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={() => setViewPaymentsOrder(null)}
                                className="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition mr-auto"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* 3. Modal الملفات والمرفقات */}
            {attachmentsOrder && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs animate-in fade-in duration-150">
                    <div className="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-lg overflow-hidden animate-in zoom-in-95 duration-150 text-right">
                        {/* Header */}
                        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                            <div className="flex items-center gap-2.5">
                                <div className="p-2 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600">
                                    <Paperclip className="w-4 h-4" />
                                </div>
                                <div>
                                    <h3 className="font-bold text-sm text-slate-800">الملفات والمرفقات</h3>
                                    <p className="text-xs text-slate-500 font-medium">فاتورة رقم: {attachmentsOrder.order_number}</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setAttachmentsOrder(null)}
                                className="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Content */}
                        <div className="p-6 space-y-5">
                            {/* Current Document View */}
                            {attachmentsOrder.document ? (
                                <div className="p-4 bg-indigo-50/50 border border-indigo-100 rounded-xl space-y-3">
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-2.5">
                                            <FileText className="w-5 h-5 text-indigo-600" />
                                            <div>
                                                <div className="text-xs font-bold text-slate-800">مستند الفاتورة المرفق</div>
                                                <div className="text-[11px] text-slate-500 font-mono truncate max-w-xs">
                                                    {attachmentsOrder.document}
                                                </div>
                                            </div>
                                        </div>
                                        <a
                                            href={`/storage/${attachmentsOrder.document}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-xs"
                                        >
                                            <Download className="w-3.5 h-3.5" />
                                            معاينة / تنزيل
                                        </a>
                                    </div>

                                    <div className="pt-2 border-t border-indigo-100/60 flex items-center justify-between text-xs">
                                        <span className="text-slate-500">حذف الملف المرفق نهائياً:</span>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (confirm('هل أنت متأكد من حذف المستند المرفق لهذه الفاتورة؟')) {
                                                    router.delete(`/purchases/${attachmentsOrder.id}/document`, {
                                                        preserveScroll: true,
                                                        onSuccess: () => {
                                                            setAttachmentsOrder((prev) => ({ ...prev, document: null }));
                                                        },
                                                    });
                                                }
                                            }}
                                            className="text-rose-600 hover:text-rose-700 hover:underline font-bold inline-flex items-center gap-1"
                                        >
                                            <Trash2 className="w-3 h-3" />
                                            حذف المرفق
                                        </button>
                                    </div>
                                </div>
                            ) : (
                                <div className="py-6 text-center text-slate-500 text-xs bg-slate-50/60 rounded-xl border border-dashed border-slate-200">
                                    لا يوجد مستند مرفق مسجل لهذه الفاتورة حالياً.
                                </div>
                            )}

                            {/* Upload New / Replace Form */}
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    if (!attachmentForm.data.document) {
                                        alert('يرجى اختيار ملف لرفعه أولاً.');
                                        return;
                                    }
                                    attachmentForm.post(`/purchases/${attachmentsOrder.id}/document`, {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            attachmentForm.reset();
                                            setAttachmentsOrder(null);
                                        },
                                    });
                                }}
                                className="space-y-3 pt-2 border-t border-slate-100"
                            >
                                <label className="block text-xs font-bold text-slate-700">
                                    {attachmentsOrder.document ? 'استبدال الملف بمستند جديد:' : 'رفع مستند الفاتورة (PDF أو صورة):'}
                                </label>
                                <div className="flex items-center gap-2">
                                    <input
                                        type="file"
                                        accept=".pdf,.png,.jpg,.jpeg"
                                        onChange={(e) => attachmentForm.setData('document', e.target.files[0])}
                                        className="w-full text-xs text-slate-600 file:mr-0 file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer border border-slate-200 rounded-xl p-1"
                                    />
                                    <button
                                        type="submit"
                                        disabled={attachmentForm.processing || !attachmentForm.data.document}
                                        className="inline-flex items-center gap-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold transition shrink-0"
                                    >
                                        <Upload className="w-3.5 h-3.5" />
                                        {attachmentForm.processing ? 'جاري الرفع...' : 'رفع'}
                                    </button>
                                </div>
                                {attachmentForm.errors.document && (
                                    <div className="text-rose-600 text-[11px] font-medium">{attachmentForm.errors.document}</div>
                                )}
                                <div className="text-[11px] text-slate-400">
                                    الصيغ المدعومة: PDF, JPG, PNG — الحد الأقصى 5 ميجابايت.
                                </div>
                            </form>
                        </div>

                        {/* Footer */}
                        <div className="px-6 py-3 bg-slate-50/70 border-t border-slate-100 flex justify-end">
                            <button
                                type="button"
                                onClick={() => setAttachmentsOrder(null)}
                                className="px-4 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl text-xs transition"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* 4. Large Inspection Modal (نافذة فحص الفاتورة المنبثقة الكبيرة والواضحة) */}
            {inspectOrder && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-950/50 backdrop-blur-xs">
                    <div className="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-5xl w-full max-h-[92vh] overflow-y-auto p-6 sm:p-8 space-y-6">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                            <div className="flex items-center gap-3">
                                <div className="p-2.5 bg-blue-50 text-blue-600 rounded-2xl border border-blue-100">
                                    <Receipt className="w-6 h-6" />
                                </div>
                                <div>
                                    <h3 className="text-lg sm:text-xl font-black text-slate-900">
                                        فحص فاتورة الشراء #{inspectOrder.order_number}
                                    </h3>
                                    <div className="flex items-center gap-2 mt-1">
                                        {getStatusBadge(inspectOrder.status)}
                                        {getPaymentBadge(inspectOrder.payment_status)}
                                    </div>
                                </div>
                            </div>
                            <button
                                onClick={() => setInspectOrder(null)}
                                className="p-2 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition cursor-pointer"
                            >
                                <X className="w-6 h-6" />
                            </button>
                        </div>

                        {/* Order Header Summary */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3.5 bg-slate-50 p-4 rounded-2xl text-xs border border-slate-100">
                            <div>
                                <span className="text-slate-500 font-medium block">تاريخ الفاتورة:</span>
                                <span className="font-mono font-bold text-slate-900 text-sm">{inspectOrder.date}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">المورد:</span>
                                <span className="font-bold text-slate-900 text-sm">{inspectOrder.contact?.name || 'مورد عام'}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">الفرع:</span>
                                <span className="font-bold text-slate-900 text-sm">{inspectOrder.branch?.name || '—'}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">المستودع:</span>
                                <span className="font-bold text-slate-900 text-sm">{inspectOrder.warehouse?.name || '—'}</span>
                            </div>
                        </div>

                        {/* Order Lines */}
                        <div>
                            <h4 className="text-sm font-bold text-slate-900 mb-2.5">بنود وأصناف الفاتورة:</h4>
                            <div className="border border-slate-200 rounded-2xl overflow-hidden">
                                <table className="w-full text-right text-xs">
                                    <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                                        <tr>
                                            <th className="py-3 px-4">المنتج</th>
                                            <th className="py-3 px-4 text-center">الكمية</th>
                                            <th className="py-3 px-4">سعر الوحدة</th>
                                            <th className="py-3 px-4">الضريبة</th>
                                            <th className="py-3 px-4 text-left">الإجمالي</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-800">
                                        {inspectOrder.lines && inspectOrder.lines.length > 0 ? (
                                            inspectOrder.lines.map((l) => (
                                                <tr key={l.id} className="hover:bg-slate-50/70 transition">
                                                    <td className="py-3 px-4 font-bold text-slate-900">
                                                        {l.product?.name}
                                                        {l.product?.sku && <span className="text-[11px] text-slate-400 font-mono block">SKU: {l.product.sku}</span>}
                                                    </td>
                                                    <td className="py-3 px-4 text-center font-mono font-bold text-slate-900 text-sm">{Number(l.quantity)}</td>
                                                    <td className="py-3 px-4 font-mono">{formatCurrency(l.unit_cost)}</td>
                                                    <td className="py-3 px-4 font-mono text-amber-700">{formatCurrency(l.tax_amount)}</td>
                                                    <td className="py-3 px-4 text-left font-mono font-black text-slate-900">{formatCurrency(l.total_amount)}</td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td colSpan={5} className="py-6 text-center text-slate-400">
                                                    لا توجد تفاصيل بنود متاحة
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {/* Financial Totals */}
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-2xl text-xs border border-slate-200">
                            <div>
                                <span className="text-slate-500 font-medium block">المبلغ قبل الضريبة:</span>
                                <span className="font-mono font-bold text-slate-900 text-sm">{formatCurrency(inspectOrder.subtotal)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">إجمالي الضريبة:</span>
                                <span className="font-mono font-bold text-amber-700 text-sm">{formatCurrency(inspectOrder.tax_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">المبلغ المسدد:</span>
                                <span className="font-mono font-bold text-emerald-700 text-sm">{formatCurrency(inspectOrder.paid_amount)}</span>
                            </div>
                            <div>
                                <span className="text-slate-500 font-medium block">المتبقي غير المسدد:</span>
                                <span className="font-mono font-black text-rose-700 text-sm">{formatCurrency(Math.max(0, Number(inspectOrder.total_amount) - Number(inspectOrder.paid_amount)))}</span>
                            </div>
                        </div>

                        {/* Footer & Actions */}
                        <div className="flex items-center justify-between pt-3 border-t border-slate-100">
                            <Link
                                href={`/purchases/${inspectOrder.id}`}
                                className="text-xs sm:text-sm font-bold text-blue-600 hover:underline"
                            >
                                فتح صفحة الفاتورة الكاملة (سند الفاتورة) ←
                            </Link>
                            <div className="flex items-center gap-2.5">
                                <button
                                    type="button"
                                    onClick={() => setInspectOrder(null)}
                                    className="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer"
                                >
                                    إغلاق
                                </button>
                                <Link
                                    href={`/purchases/${inspectOrder.id}`}
                                    className="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl transition shadow-xs"
                                >
                                    <Printer className="w-4 h-4" />
                                    طباعة الفاتورة
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
