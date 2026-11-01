import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShieldCheck,
    Search,
    Printer,
    Building2,
    Calendar,
    Filter,
    RotateCcw,
    CheckCircle2,
    Clock,
    AlertCircle,
    FileText,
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

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/electronic-invoice', {
            search,
            zatca_status: zatcaStatus,
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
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

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const getStatusBadge = (status) => {
        switch (status) {
            case 'accepted':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <CheckCircle2 className="w-3.5 h-3.5" />
                        معتمدة ومقبولة (Accepted)
                    </span>
                );
            case 'submitted':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                        <CheckCircle2 className="w-3.5 h-3.5" />
                        تم الإرسال (Submitted)
                    </span>
                );
            case 'rejected':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <AlertCircle className="w-3.5 h-3.5" />
                        مرفوضة (Rejected)
                    </span>
                );
            default:
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <Clock className="w-3.5 h-3.5" />
                        بانتظار الإرسال
                    </span>
                );
        }
    };

    return (
        <AppLayout title="الفواتير الإلكترونية ZATCA">
            <Head title="الفواتير الإلكترونية ZATCA" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">الفاتورة الإلكترونية ZATCA</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                                <ShieldCheck className="w-5 h-5" />
                            </div>
                            <span>الفاتورة الإلكترونية (ZATCA)</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">متابعة الفواتير الضريبية وامتثالها لهيئة الزكاة والضريبة والجمارك</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>طباعة القائمة</span>
                        </button>
                    </div>
                </div>

                {/* Stats Cards */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs">
                        <span className="text-xs text-slate-500 font-semibold block">إجمالي الفواتير</span>
                        <h3 className="text-xl font-bold text-slate-900 mt-1 font-mono">{stats.total || 0}</h3>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs">
                        <span className="text-xs text-[#1E6CB6] font-semibold block">مبلّغة للهيئة</span>
                        <h3 className="text-xl font-bold text-[#1E6CB6] mt-1 font-mono">{stats.reported || 0}</h3>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs">
                        <span className="text-xs text-emerald-600 font-semibold block">معتمدة ومطابقة</span>
                        <h3 className="text-xl font-bold text-emerald-700 mt-1 font-mono">{stats.cleared || 0}</h3>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-2xl p-4.5 shadow-2xs">
                        <span className="text-xs text-amber-600 font-semibold block">بانتظار الإرسال</span>
                        <h3 className="text-xl font-bold text-amber-700 mt-1 font-mono">{stats.pending || 0}</h3>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">بحث بالفاتورة أو الـ UUID أو العميل</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة أو المعرّف..."
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">حالة الامتثال ZATCA</label>
                            <select
                                value={zatcaStatus}
                                onChange={(e) => setZatcaStatus(e.target.value)}
                                className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                            >
                                <option value="">كل الحالات</option>
                                <option value="accepted">معتمدة ومقبولة (Accepted)</option>
                                <option value="submitted">تم الإرسال (Submitted)</option>
                                <option value="rejected">مرفوضة (Rejected)</option>
                                <option value="pending">بانتظار الإرسال</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold shadow-xs transition"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق</span>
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

                {/* Table */}
                <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200/90">
                                <tr>
                                    <th className="px-4 py-3.5">رقم الفاتورة</th>
                                    <th className="px-4 py-3.5">التاريخ</th>
                                    <th className="px-4 py-3.5">العميل</th>
                                    <th className="px-4 py-3.5">الرقم الضريبي للعميل</th>
                                    <th className="px-4 py-3.5">حالة الامتثال ZATCA</th>
                                    <th className="px-4 py-3.5">معرّف UUID</th>
                                    <th className="px-4 py-3.5 text-left">الإجمالي</th>
                                    <th className="px-4 py-3.5 text-center">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {invoices.data && invoices.data.length > 0 ? (
                                    invoices.data.map((inv) => (
                                        <tr key={inv.id} className="hover:bg-slate-50/80 transition">
                                            <td className="px-4 py-3">
                                                <Link href={`/sales/${inv.id}`} className="font-bold text-[#1E6CB6] hover:underline font-mono">
                                                    {inv.order_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-slate-600 font-mono text-[11px]">{inv.date}</td>
                                            <td className="px-4 py-3 text-slate-800 font-semibold">{inv.contact?.name || 'عميل نقدي مبسط'}</td>
                                            <td className="px-4 py-3 font-mono text-slate-600">
                                                {inv.contact?.tax_number || 'فاتورة ضريبية مبسطة (B2C)'}
                                            </td>
                                            <td className="px-4 py-3">{getStatusBadge(inv.zatca_status)}</td>
                                            <td className="px-4 py-3 font-mono text-slate-500 max-w-[140px] truncate" title={inv.zatca_uuid}>
                                                {inv.zatca_uuid || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-left font-bold text-slate-900 font-mono">
                                                {formatCurrency(inv.total_amount)}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <Link
                                                    href={`/sales/${inv.id}`}
                                                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition"
                                                >
                                                    <FileText className="w-3.5 h-3.5 text-[#1E6CB6]" />
                                                    عرض الفاتورة
                                                </Link>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="8" className="text-center py-10 text-slate-500 font-medium">
                                            لا توجد فواتير مطابقة
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {invoices.links && invoices.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-200/80 bg-slate-50/50 flex justify-center gap-1.5 print:hidden">
                            {invoices.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    disabled={!link.url}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                            : link.url
                                            ? 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'
                                            : 'text-slate-400 cursor-not-allowed'
                                    }`}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
