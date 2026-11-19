import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import {
    Monitor,
    Clock,
    CheckCircle2,
    XCircle,
    Building2,
    Warehouse,
    Landmark,
    DollarSign,
    PowerOff,
    Eye,
    Search,
    Filter,
    ShoppingCart,
    Plus,
    RotateCcw,
} from 'lucide-react';

const STATUS_LABELS = {
    open:   { label: 'مفتوحة', bg: 'bg-emerald-50', text: 'text-emerald-700', border: 'border-emerald-200' },
    closed: { label: 'مغلقة',  bg: 'bg-slate-100', text: 'text-slate-600', border: 'border-slate-200' },
};

export default function PosSessionsList({
    sessions,
    openSession = null,
    filters = {},
    branches = [],
}) {
    const [status, setStatus] = useState(filters.status || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');

    // Close session form
    const { data: closeData, setData: setCloseData, post: closePost, processing: closing, errors: closeErrors } = useForm({
        actual_closing: openSession ? String(openSession.opening_balance || '0') : '0',
        notes: '',
    });

    const [showCloseForm, setShowCloseForm] = useState(false);

    // Common list tools: Columns visibility & Per Page
    const [perPage, setPerPage] = useState(Number(filters.per_page || sessions?.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'session_number', label: 'رقم الجلسة', visible: true, accessor: s => s.session_number },
        { key: 'branch', label: 'الفرع', visible: true, accessor: s => s.branch?.name || '-' },
        { key: 'warehouse', label: 'المستودع', visible: true, accessor: s => s.warehouse?.name || '-' },
        { key: 'cashier', label: 'الكاشير', visible: true, accessor: s => s.user?.name || '-' },
        { key: 'opened_at', label: 'وقت الفتح', visible: true, accessor: s => s.opened_at || '-' },
        { key: 'closed_at', label: 'وقت الإغلاق', visible: true, accessor: s => s.closed_at || '-' },
        { key: 'opening_balance', label: 'الرصيد الافتتاحي', visible: true, accessor: s => Number(s.opening_balance || 0).toFixed(2) },
        { key: 'actual_closing', label: 'الرصيد الفعلي', visible: true, accessor: s => s.actual_closing !== null ? Number(s.actual_closing).toFixed(2) : '-' },
        { key: 'difference', label: 'الفرق', visible: true, accessor: s => s.difference !== null ? Number(s.difference).toFixed(2) : '-' },
        { key: 'status', label: 'الحالة', visible: true, accessor: s => STATUS_LABELS[s.status]?.label || s.status },
        { key: 'actions', label: 'الإجراءات', visible: true },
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
        router.get('/sales/pos-sessions', { status, branch_id: branchId, per_page: newPerPage }, { preserveState: true, replace: true });
    };

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/pos-sessions', { status, branch_id: branchId, per_page: perPage }, { preserveState: true, replace: true });
    };

    const clearFilters = () => {
        setStatus('');
        setBranchId('');
        router.get('/sales/pos-sessions');
    };

    const handleClose = (e) => {
        e.preventDefault();
        closePost(`/sales/pos/${openSession.id}/close`, {
            onSuccess: () => setShowCloseForm(false),
        });
    };

    const fmt = (val) => Number(val || 0).toFixed(2);

    return (
        <AppLayout title="سجل جلسات نقطة البيع">
            <Head title="جلسات نقطة البيع" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <div className="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center justify-center text-indigo-600">
                                <Monitor className="w-5 h-5" />
                            </div>
                            <span>سجل جلسات نقطة البيع</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">
                            متابعة جلسات الصندوق اليومية للكاشير والإيرادات وفروقات الإغلاق
                        </p>
                    </div>

                    <div className="flex items-center gap-3">
                        <div className="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                            <Link
                                href="/sales/pos-list"
                                className="px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 hover:text-slate-900 transition"
                            >
                                فواتير الكاشير
                            </Link>
                            <span className="px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-[#1E6CB6] shadow-2xs">
                                جلسات الكاشير
                            </span>
                        </div>

                        <Link
                            href="/sales/pos"
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl shadow-2xs transition"
                        >
                            <ShoppingCart className="w-4 h-4" />
                            <span>شاشة البيع السريع (POS)</span>
                        </Link>
                    </div>
                </div>

                {/* Open Session Alert/Banner */}
                {openSession && (
                    <div className="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-4 shadow-2xs">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <div className="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-700">
                                    <Clock className="w-5 h-5" />
                                </div>
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-bold text-slate-900 text-sm">الجلسة الحالية: {openSession.session_number}</span>
                                        <span className="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">نشطة</span>
                                    </div>
                                    <div className="flex items-center gap-3 text-xs text-slate-600 mt-0.5">
                                        <span>الفرع: {openSession.branch?.name}</span>
                                        <span>•</span>
                                        <span>المستودع: {openSession.warehouse?.name}</span>
                                        <span>•</span>
                                        <span>الرصيد الافتتاحي: {fmt(openSession.opening_balance)} ر.س</span>
                                    </div>
                                </div>
                            </div>

                            <div className="flex items-center gap-2">
                                <Link
                                    href="/sales/pos"
                                    className="px-3 py-1.5 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl transition"
                                >
                                    دخول الشاشة
                                </Link>
                                {!showCloseForm && (
                                    <button
                                        type="button"
                                        onClick={() => setShowCloseForm(true)}
                                        className="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1"
                                    >
                                        <PowerOff className="w-3.5 h-3.5" />
                                        <span>إغلاق الجلسة</span>
                                    </button>
                                )}
                            </div>
                        </div>

                        {showCloseForm && (
                            <form onSubmit={handleClose} className="mt-4 pt-4 border-t border-emerald-200/80 space-y-3">
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">
                                            الرصيد الفعلي في الدرج (ر.س) *
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            value={closeData.actual_closing}
                                            onChange={e => setCloseData('actual_closing', e.target.value)}
                                            className="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-rose-500"
                                            required
                                        />
                                        {closeErrors.actual_closing && <p className="text-rose-600 text-xs mt-1">{closeErrors.actual_closing}</p>}
                                    </div>
                                    <div>
                                        <label className="text-[11px] font-bold text-slate-700 mb-1 block">
                                            ملاحظات الإغلاق
                                        </label>
                                        <input
                                            type="text"
                                            value={closeData.notes}
                                            onChange={e => setCloseData('notes', e.target.value)}
                                            placeholder="ملاحظات (اختياري)..."
                                            className="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-rose-500"
                                        />
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="submit"
                                        disabled={closing}
                                        className="px-4 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition disabled:opacity-50"
                                    >
                                        {closing ? 'جارٍ الإغلاق...' : 'تأكيد إغلاق الجلسة'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setShowCloseForm(false)}
                                        className="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition"
                                    >
                                        إلغاء
                                    </button>
                                </div>
                            </form>
                        )}
                    </div>
                )}

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                        <div>
                            <label className="text-[11px] font-bold text-slate-700 mb-1 block">الحالة</label>
                            <select
                                value={status}
                                onChange={e => setStatus(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">كل الحالات</option>
                                <option value="open">مفتوحة</option>
                                <option value="closed">مغلقة</option>
                            </select>
                        </div>

                        {branches.length > 1 && (
                            <div>
                                <label className="text-[11px] font-bold text-slate-700 mb-1 block">الفرع</label>
                                <select
                                    value={branchId}
                                    onChange={e => setBranchId(e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                                </select>
                            </div>
                        )}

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
                        title="سجل جلسات نقطة البيع"
                        filename="pos_sessions"
                        columns={columns}
                        onToggleColumn={handleToggleColumn}
                        rows={sessions?.data || []}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    {isColVisible('session_number') && <th className="px-4 py-3">رقم الجلسة</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                    {isColVisible('warehouse') && <th className="px-4 py-3">المستودع</th>}
                                    {isColVisible('cashier') && <th className="px-4 py-3">الكاشير</th>}
                                    {isColVisible('opened_at') && <th className="px-4 py-3">وقت الفتح</th>}
                                    {isColVisible('closed_at') && <th className="px-4 py-3">وقت الإغلاق</th>}
                                    {isColVisible('opening_balance') && <th className="px-4 py-3">الرصيد الافتتاحي</th>}
                                    {isColVisible('actual_closing') && <th className="px-4 py-3">الرصيد الفعلي</th>}
                                    {isColVisible('difference') && <th className="px-4 py-3">الفرق</th>}
                                    {isColVisible('status') && <th className="px-4 py-3 text-center">الحالة</th>}
                                    {isColVisible('actions') && <th className="px-4 py-3 text-left">الإجراءات</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {sessions?.data?.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length} className="px-4 py-12 text-center text-slate-500 font-medium">
                                            <Monitor className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                            لا توجد جلسات مطابقة لمعايير البحث
                                        </td>
                                    </tr>
                                ) : (
                                    sessions?.data?.map((session) => {
                                        const s = STATUS_LABELS[session.status] || STATUS_LABELS.closed;
                                        return (
                                            <tr key={session.id} className="hover:bg-slate-50/60 transition">
                                                {isColVisible('session_number') && (
                                                    <td className="px-4 py-3 font-semibold text-indigo-700 font-mono">
                                                        {session.session_number}
                                                    </td>
                                                )}
                                                {isColVisible('branch') && <td className="px-4 py-3 text-slate-700 font-medium">{session.branch?.name || '—'}</td>}
                                                {isColVisible('warehouse') && <td className="px-4 py-3 text-slate-600">{session.warehouse?.name || '—'}</td>}
                                                {isColVisible('cashier') && <td className="px-4 py-3 text-slate-900 font-semibold">{session.user?.name || '—'}</td>}
                                                {isColVisible('opened_at') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]">
                                                        {session.opened_at ? new Date(session.opened_at).toLocaleString('ar-SA') : '—'}
                                                    </td>
                                                )}
                                                {isColVisible('closed_at') && (
                                                    <td className="px-4 py-3 text-slate-600 font-mono text-[11px]">
                                                        {session.closed_at ? new Date(session.closed_at).toLocaleString('ar-SA') : '—'}
                                                    </td>
                                                )}
                                                {isColVisible('opening_balance') && <td className="px-4 py-3 font-mono font-bold text-slate-800">{fmt(session.opening_balance)}</td>}
                                                {isColVisible('actual_closing') && (
                                                    <td className="px-4 py-3 font-mono font-bold text-slate-800">
                                                        {session.actual_closing !== null ? fmt(session.actual_closing) : '—'}
                                                    </td>
                                                )}
                                                {isColVisible('difference') && (
                                                    <td className={`px-4 py-3 font-mono font-bold ${
                                                        session.difference > 0 ? 'text-emerald-700' : session.difference < 0 ? 'text-rose-700' : 'text-slate-800'
                                                    }`}>
                                                        {session.difference !== null ? fmt(session.difference) : '—'}
                                                    </td>
                                                )}
                                                {isColVisible('status') && (
                                                    <td className="px-4 py-3 text-center">
                                                        <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border ${s.bg} ${s.text} ${s.border}`}>
                                                            {s.label}
                                                        </span>
                                                    </td>
                                                )}
                                                {isColVisible('actions') && (
                                                    <td className="px-4 py-3 text-left">
                                                        <div className="flex items-center justify-end gap-1.5">
                                                            <Link
                                                                href={`/sales/pos/${session.id}`}
                                                                className="p-1.5 text-[#1E6CB6] hover:bg-slate-100 bg-slate-50 rounded-lg border border-slate-200 transition"
                                                                title="عرض تفاصيل الجلسة"
                                                            >
                                                                <Eye className="w-3.5 h-3.5" />
                                                            </Link>
                                                        </div>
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
                    {sessions?.last_page > 1 && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {sessions.from} إلى {sessions.to} من أصل {sessions.total} جلسة
                            </span>
                            <div className="flex gap-1">
                                {sessions.links?.map((link, i) => (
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
