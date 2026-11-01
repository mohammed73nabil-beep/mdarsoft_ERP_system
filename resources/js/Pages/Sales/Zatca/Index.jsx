import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShieldCheck,
    Search,
    Printer,
    Building2,
    Calendar,
    RefreshCw,
    QrCode,
    CheckCircle2,
    Clock,
    AlertCircle,
    FileText,
    ExternalLink,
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
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        <CheckCircle2 className="w-3.5 h-3.5" />
                        معتمدة ومقبولة (Accepted)
                    </span>
                );
            case 'submitted':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">
                        <CheckCircle2 className="w-3.5 h-3.5" />
                        تم الإرسال (Submitted)
                    </span>
                );
            case 'rejected':
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-500/10 text-rose-400 border border-rose-500/20">
                        <AlertCircle className="w-3.5 h-3.5" />
                        مرفوضة (Rejected)
                    </span>
                );
            default:
                return (
                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/20">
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
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-emerald-500/10 rounded-xl border border-emerald-500/20 text-emerald-400">
                            <ShieldCheck className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">الفاتورة الإلكترونية (ZATCA)</h1>
                            <p className="text-xs text-slate-400">متابعة الفواتير الضريبية وامتثالها لهيئة الزكاة والضريبة والجمارك</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition shadow-sm"
                        >
                            <Printer className="w-4 h-4" />
                            طباعة القائمة
                        </button>
                    </div>
                </div>

                {/* Stats Cards */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4">
                        <span className="text-xs text-slate-400 font-medium">إجمالي الفواتير</span>
                        <h3 className="text-xl font-bold text-white mt-1">{stats.total || 0}</h3>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4">
                        <span className="text-xs text-blue-400 font-medium">مبلّغة لهيئة الزكاة</span>
                        <h3 className="text-xl font-bold text-blue-400 mt-1">{stats.reported || 0}</h3>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4">
                        <span className="text-xs text-emerald-400 font-medium">معتمدة ومطابقة</span>
                        <h3 className="text-xl font-bold text-emerald-400 mt-1">{stats.cleared || 0}</h3>
                    </div>

                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4">
                        <span className="text-xs text-amber-400 font-medium">بانتظار الإرسال</span>
                        <h3 className="text-xl font-bold text-amber-400 mt-1">{stats.pending || 0}</h3>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">بحث بالفاتورة أو الـ UUID أو العميل</label>
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="رقم الفاتورة أو المعرّف..."
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">حالة الامتثال ZATCA</label>
                            <select
                                value={zatcaStatus}
                                onChange={(e) => setZatcaStatus(e.target.value)}
                                className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
                            >
                                <option value="">كل الحالات</option>
                                <option value="cleared">معتمدة (Cleared)</option>
                                <option value="reported">تم الإبلاغ (Reported)</option>
                                <option value="failed">خطأ / مرفوضة</option>
                                <option value="pending">بانتظار الإرسال</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-emerald-500 focus:border-transparent outline-none transition"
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
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-sm font-semibold transition"
                            >
                                <RefreshCw className="w-4 h-4" />
                                تطبيق
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-medium border border-slate-700 transition"
                            >
                                مسح
                            </button>
                        </div>
                    </form>
                </div>

                {/* Table */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm">
                            <thead className="bg-slate-950/60 text-slate-400 text-xs font-medium border-b border-slate-800">
                                <tr>
                                    <th className="px-4 py-3">رقم الفاتورة</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">العميل</th>
                                    <th className="px-4 py-3">الرقم الضريبي للعميل</th>
                                    <th className="px-4 py-3">حالة الامتثال ZATCA</th>
                                    <th className="px-4 py-3">معرّف UUID</th>
                                    <th className="px-4 py-3 text-left">الإجمالي</th>
                                    <th className="px-4 py-3 text-center">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {invoices.data && invoices.data.length > 0 ? (
                                    invoices.data.map((inv) => (
                                        <tr key={inv.id} className="hover:bg-slate-800/30 transition">
                                            <td className="px-4 py-3 font-semibold text-blue-400">
                                                <Link href={`/sales/${inv.id}`} className="hover:underline">
                                                    {inv.order_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-slate-300 text-xs">{inv.date}</td>
                                            <td className="px-4 py-3 text-white font-medium">{inv.contact?.name || 'عميل نقدي مبسط'}</td>
                                            <td className="px-4 py-3 font-mono text-xs text-slate-400">
                                                {inv.contact?.tax_number || 'فاتورة ضريبية مبسطة (B2C)'}
                                            </td>
                                            <td className="px-4 py-3">{getStatusBadge(inv.zatca_status)}</td>
                                            <td className="px-4 py-3 font-mono text-xs text-slate-400 max-w-[140px] truncate" title={inv.zatca_uuid}>
                                                {inv.zatca_uuid || 'لم يُنشأ بعد'}
                                            </td>
                                            <td className="px-4 py-3 text-left font-bold text-white">
                                                {formatCurrency(inv.total_amount)}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <Link
                                                    href={`/sales/${inv.id}`}
                                                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 transition"
                                                >
                                                    <FileText className="w-3.5 h-3.5" />
                                                    عرض الفاتورة
                                                </Link>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan="8" className="text-center py-8 text-slate-500">
                                            لا توجد فواتير مطابقة
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {invoices.links && invoices.links.length > 3 && (
                        <div className="px-4 py-3 border-t border-slate-800 flex justify-center gap-1 print:hidden">
                            {invoices.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                                    disabled={!link.url}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`px-3 py-1 rounded-lg text-xs font-medium transition ${
                                        link.active
                                            ? 'bg-emerald-600 text-white'
                                            : link.url
                                            ? 'bg-slate-800 text-slate-300 hover:bg-slate-700'
                                            : 'text-slate-600 cursor-not-allowed'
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
