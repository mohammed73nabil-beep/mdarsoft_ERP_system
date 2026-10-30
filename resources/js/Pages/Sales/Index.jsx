import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShoppingCart,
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
    Trash2,
    CornerUpLeft,
    FileText,
    AlertCircle,
    ChevronLeft,
    ChevronRight,
    ArrowUpRight,
    X,
    RotateCcw
} from 'lucide-react';

export default function SaleIndex({
    sales,
    filters = {},
    metrics = {},
    branches = [],
    warehouses = [],
    customers = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [status, setStatus] = useState(filters.status || '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get(
            '/sales/all',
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

    const clearFilters = () => {
        setSearch('');
        setBranchId('');
        setWarehouseId('');
        setContactId('');
        setStatus('');
        setPaymentStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/all');
    };

    const handleDelete = (id, number) => {
        if (confirm(`هل أنت متأكد من حذف فاتورة المبيعات رقم ${number}؟`)) {
            router.delete(`/sales/${id}`);
        }
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const statusBadge = (s) => {
        switch (s) {
            case 'completed':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><CheckCircle2 className="w-3 h-3" /> مكتملة</span>;
            case 'shipped':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-700 border border-cyan-200"><ArrowUpRight className="w-3 h-3" /> تم الشحن</span>;
            case 'confirmed':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200"><CheckCircle2 className="w-3 h-3" /> مؤكدة</span>;
            case 'cancelled':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200"><X className="w-3 h-3" /> ملغاة</span>;
            default:
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">{s}</span>;
        }
    };

    const paymentBadge = (p) => {
        switch (p) {
            case 'paid':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">مدفوع بالكامل</span>;
            case 'partial':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">مدفوع جزئياً</span>;
            case 'unpaid':
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">غير مدفوع (آجل)</span>;
            default:
                return <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">{p}</span>;
        }
    };

    return (
        <AppLayout title="قائمة فواتير المبيعات">
            <Head title="قائمة فواتير المبيعات" />

            {/* Header */}
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">المبيعات</span>
                    </div>
                    <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <ShoppingCart className="w-6 h-6 text-[#1E6CB6]" />
                        <span>فواتير ومبيعات العملاء</span>
                    </h1>
                </div>

                <div className="flex items-center gap-2.5 flex-wrap">
                    <Link
                        href="/sales/returns"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                    >
                        <CornerUpLeft className="w-4 h-4 text-amber-600" />
                        <span>مرتجع المبيعات</span>
                    </Link>
                    <Link
                        href="/sales/create"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold rounded-xl shadow-xs transition"
                    >
                        <Plus className="w-4 h-4" />
                        <span>إضافة فاتورة بيع</span>
                    </Link>
                </div>
            </div>

            {/* Metrics */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5">
                    <div className="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                        <DollarSign className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-[11px] font-semibold block">إجمالي المبيعات</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {formatCurrency(metrics.total_sales)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5">
                    <div className="w-11 h-11 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-[#1E6CB6] shrink-0">
                        <CheckCircle2 className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-[11px] font-semibold block">المبالغ المحصلة</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {formatCurrency(metrics.total_paid)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5">
                    <div className="w-11 h-11 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                        <Clock className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-[11px] font-semibold block">المستحقات الآجلة (المتبقية)</span>
                        <span className="text-base font-mono font-bold text-rose-700 block mt-0.5">
                            {formatCurrency(metrics.total_unpaid)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3.5">
                    <div className="w-11 h-11 rounded-xl bg-purple-50 border border-purple-100 flex items-center justify-center text-purple-600 shrink-0">
                        <FileText className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-[11px] font-semibold block">عدد الفواتير الصادرة</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {metrics.invoices_count || 0} فاتورة
                        </span>
                    </div>
                </div>
            </div>

            {/* Filters */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-6">
                <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3">
                    <div className="lg:col-span-2">
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">بحث برقم الفاتورة أو العميل</label>
                        <div className="relative">
                            <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="رقم الفاتورة، اسم العميل..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-8 pl-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">الفرع</label>
                        <select
                            value={branchId}
                            onChange={(e) => setBranchId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>{b.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">المستودع</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل المستودعات</option>
                            {warehouses.map((w) => (
                                <option key={w.id} value={w.id}>{w.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">العميل</label>
                        <select
                            value={contactId}
                            onChange={(e) => setContactId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل العملاء</option>
                            {customers.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">حالة السداد</label>
                        <select
                            value={paymentStatus}
                            onChange={(e) => setPaymentStatus(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">الكل</option>
                            <option value="paid">مدفوع بالكامل</option>
                            <option value="partial">مدفوع جزئياً</option>
                            <option value="unpaid">غير مدفوع (آجل)</option>
                        </select>
                    </div>

                    <div>
                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">من تاريخ</label>
                        <input
                            type="date"
                            value={dateFrom}
                            onChange={(e) => setDateFrom(e.target.value)}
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

            {/* Table */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                <th className="px-4 py-3">رقم الفاتورة</th>
                                <th className="px-4 py-3">التاريخ</th>
                                <th className="px-4 py-3">العميل</th>
                                <th className="px-4 py-3">الفرع والمستودع</th>
                                <th className="px-4 py-3 text-center">الأسطر</th>
                                <th className="px-4 py-3">الإجمالي</th>
                                <th className="px-4 py-3">المدفوع</th>
                                <th className="px-4 py-3 text-center">حالة السداد</th>
                                <th className="px-4 py-3 text-center">الحالة</th>
                                <th className="px-4 py-3 text-left">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 bg-white">
                            {sales.data?.length === 0 ? (
                                <tr>
                                    <td colSpan="10" className="px-4 py-12 text-center text-slate-500 font-medium">
                                        <ShoppingCart className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                        لا توجد فواتير مبيعات مسجلة تطابق معايير البحث.
                                    </td>
                                </tr>
                            ) : (
                                sales.data.map((sale) => (
                                    <tr key={sale.id} className="hover:bg-slate-50/60 transition">
                                        <td className="px-4 py-3 font-semibold text-slate-900">
                                            <Link
                                                href={`/sales/${sale.id}`}
                                                className="text-[#1E6CB6] hover:underline font-bold font-mono flex items-center gap-1.5"
                                            >
                                                <FileText className="w-3.5 h-3.5 text-[#1E6CB6]" />
                                                <span>{sale.order_number}</span>
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-slate-600 font-mono">
                                            {sale.date}
                                        </td>
                                        <td className="px-4 py-3 font-bold text-slate-900">
                                            {sale.contact?.name || 'عميل نقدي'}
                                        </td>
                                        <td className="px-4 py-3 text-[11px] text-slate-500">
                                            <span className="block font-semibold text-slate-800">{sale.branch?.name}</span>
                                            <span className="block text-slate-500">{sale.warehouse?.name}</span>
                                        </td>
                                        <td className="px-4 py-3 text-center font-mono font-bold text-slate-800">
                                            {sale.lines_count}
                                        </td>
                                        <td className="px-4 py-3 font-mono font-bold text-slate-900">
                                            {formatCurrency(sale.total_amount)}
                                        </td>
                                        <td className="px-4 py-3 font-mono font-bold text-emerald-700">
                                            {formatCurrency(sale.paid_amount)}
                                        </td>
                                        <td className="px-4 py-3 text-center">
                                            {paymentBadge(sale.payment_status)}
                                        </td>
                                        <td className="px-4 py-3 text-center">
                                            {statusBadge(sale.status)}
                                        </td>
                                        <td className="px-4 py-3 text-left">
                                            <div className="flex items-center justify-end gap-1.5">
                                                <Link
                                                    href={`/sales/${sale.id}`}
                                                    className="p-1.5 text-[#1E6CB6] hover:bg-slate-100 bg-slate-50 rounded-lg border border-slate-200 transition"
                                                    title="عرض التفاصيل والطباعة والسداد"
                                                >
                                                    <Eye className="w-3.5 h-3.5" />
                                                </Link>

                                                <button
                                                    onClick={() => handleDelete(sale.id, sale.order_number)}
                                                    className="p-1.5 text-rose-600 hover:bg-rose-50 bg-rose-50/50 rounded-lg border border-rose-200 transition"
                                                    title="حذف الفاتورة"
                                                >
                                                    <Trash2 className="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {sales.links && sales.total > sales.per_page && (
                    <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                        <span className="text-xs text-slate-600 font-mono font-semibold">
                            عرض {sales.from} إلى {sales.to} من أصل {sales.total} فاتورة
                        </span>
                        <div className="flex gap-1">
                            {sales.links.map((link, idx) => (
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
        </AppLayout>
    );
}
