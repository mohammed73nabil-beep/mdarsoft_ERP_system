import React, { useState, useMemo } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import Pagination from '@/Components/Sales/Pagination';
import ModalShell from '@/Components/Sales/ModalShell';
import DataTableToolbar from '@/Components/DataTableToolbar';
import NotificationsTabs from '@/Components/Notifications/NotificationsTabs';
import {
    BellRing,
    Plus,
    Search,
    Mail,
    MessageSquare,
    MessageCircle,
    Eye,
    Pencil,
    Copy,
    Trash2,
    Power,
    CheckCircle2,
    XCircle,
    RotateCcw,
    X,
    FileText,
    Sparkles,
} from 'lucide-react';

const CHANNEL_META = {
    sms: {
        label: 'SMS',
        arLabel: 'رسالة نصية SMS',
        icon: MessageSquare,
        badgeClass: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-900',
    },
    email: {
        label: 'Email',
        arLabel: 'بريد إلكتروني',
        icon: Mail,
        badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-900',
    },
    whatsapp: {
        label: 'WhatsApp',
        arLabel: 'واتساب',
        icon: MessageCircle,
        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
    },
};

function renderSampleText(text, variablesMap) {
    if (!text) return '';
    return text.replace(/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/g, (full, key) => {
        if (variablesMap && variablesMap[key] && variablesMap[key].sample !== undefined) {
            return variablesMap[key].sample;
        }
        return full;
    });
}

function formatDateTime(value) {
    if (!value) return '—';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return String(value).slice(0, 10);
    return d.toISOString().slice(0, 16).replace('T', ' ');
}

export default function NotificationTemplatesIndex({
    templates,
    summary = {},
    events = {},
    filters = {},
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.flash?.error;

    const eventList = useMemo(() => Object.values(events), [events]);

    const [search, setSearch] = useState(filters.search || '');
    const [eventFilter, setEventFilter] = useState(filters.event || '');
    const [channelFilter, setChannelFilter] = useState(filters.channel || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [perPage, setPerPage] = useState(Number(filters.per_page || 15));

    const [drawerTemplate, setDrawerTemplate] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const [columns, setColumns] = useState([
        { key: 'name', label: 'اسم النموذج', visible: true, accessor: (r) => r.name },
        { key: 'event', label: 'الحدث', visible: true, accessor: (r) => events[r.event]?.label || r.event },
        { key: 'channel', label: 'القناة', visible: true, accessor: (r) => CHANNEL_META[r.channel]?.label || r.channel },
        { key: 'body', label: 'المقتطف', visible: true, accessor: (r) => r.subject || r.body },
        { key: 'status', label: 'الحالة', visible: true, accessor: (r) => (r.is_active ? 'مفعل' : 'معطل') },
        { key: 'updated_at', label: 'آخر تحديث', visible: true, accessor: (r) => formatDateTime(r.updated_at) },
    ]);

    const toggleColumn = (key) => {
        setColumns((prev) => prev.map((c) => (c.key === key ? { ...c, visible: !c.visible } : c)));
    };
    const isColVisible = (key) => columns.find((c) => c.key === key)?.visible !== false;

    const applyFilters = (overrides = {}) => {
        const params = {
            search,
            event: eventFilter,
            channel: channelFilter,
            status: statusFilter,
            per_page: perPage,
            ...overrides,
        };
        Object.keys(params).forEach((k) => {
            if (params[k] === '' || params[k] === null || params[k] === undefined) {
                delete params[k];
            }
        });
        router.get('/notifications/templates', params, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setSearch('');
        setEventFilter('');
        setChannelFilter('');
        setStatusFilter('');
        setPerPage(15);
        router.get('/notifications/templates', {}, { preserveState: true, replace: true });
    };

    const quickTab = useMemo(() => {
        if (statusFilter === 'active' && !channelFilter) return 'active';
        if (statusFilter === 'inactive' && !channelFilter) return 'inactive';
        if (channelFilter && !statusFilter) return channelFilter;
        if (!statusFilter && !channelFilter) return 'all';
        return '';
    }, [statusFilter, channelFilter]);

    const selectQuickTab = (key) => {
        if (key === 'all') {
            setStatusFilter('');
            setChannelFilter('');
            applyFilters({ status: '', channel: '', page: 1 });
        } else if (key === 'active' || key === 'inactive') {
            setStatusFilter(key);
            setChannelFilter('');
            applyFilters({ status: key, channel: '', page: 1 });
        } else {
            setChannelFilter(key);
            setStatusFilter('');
            applyFilters({ channel: key, status: '', page: 1 });
        }
    };

    const handleToggleActive = (tpl) => {
        router.post(`/notifications/templates/${tpl.id}/toggle-active`, {}, { preserveScroll: true });
    };

    const handleDuplicate = (tpl) => {
        router.post(`/notifications/templates/${tpl.id}/duplicate`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/notifications/templates/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    const rows = templates?.data || [];

    return (
        <AppLayout title="نماذج الإشعارات">
            <Head title="نماذج الإشعارات" />

            <PageHeader
                title="نماذج الإشعارات"
                icon={BellRing}
                breadcrumb="نماذج الإشعارات"
                actions={
                    can.create && (
                        <Link
                            href="/notifications/templates/create"
                            className="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-white text-sm font-bold shadow-xs transition"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Plus size={18} />
                            <span>إضافة نموذج جديد</span>
                        </Link>
                    )
                }
            />

            <NotificationsTabs active="templates" />

            {flashSuccess && (
                <div className="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-200 text-sm font-semibold">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flashSuccess}</span>
                </div>
            )}
            {flashError && (
                <div className="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-200 text-sm font-semibold">
                    <XCircle size={18} className="text-red-600 shrink-0" />
                    <span>{flashError}</span>
                </div>
            )}

            {/* بطاقات KPI هادئة */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <div className="flex items-center justify-between mb-1.5">
                        <span className="text-xs font-bold text-slate-500 dark:text-slate-400">إجمالي النماذج</span>
                        <FileText size={16} className="text-slate-400" />
                    </div>
                    <p className="text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{summary.total ?? 0}</p>
                </div>

                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <div className="flex items-center justify-between mb-1.5">
                        <span className="text-xs font-bold text-slate-500 dark:text-slate-400">النشطة</span>
                        <CheckCircle2 size={16} className="text-emerald-600" />
                    </div>
                    <p className="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 tabular-nums">{summary.active ?? 0}</p>
                </div>

                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <div className="flex items-center justify-between mb-1.5">
                        <span className="text-xs font-bold text-slate-500 dark:text-slate-400">المعطلة</span>
                        <Power size={16} className="text-amber-600" />
                    </div>
                    <p className="text-2xl font-extrabold text-amber-700 dark:text-amber-300 tabular-nums">{summary.inactive ?? 0}</p>
                </div>

                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <div className="flex items-center justify-between mb-1.5">
                        <span className="text-xs font-bold text-slate-500 dark:text-slate-400">القنوات</span>
                        <Mail size={16} className="text-[#1E6CB6]" />
                    </div>
                    <div className="flex items-center gap-2.5 text-xs font-bold text-slate-700 dark:text-slate-300 tabular-nums mt-2">
                        <span>WA: {summary.by_channel?.whatsapp ?? 0}</span>
                        <span className="text-slate-300 dark:text-slate-700">|</span>
                        <span>SMS: {summary.by_channel?.sms ?? 0}</span>
                        <span className="text-slate-300 dark:text-slate-700">|</span>
                        <span>Email: {summary.by_channel?.email ?? 0}</span>
                    </div>
                </div>
            </div>

            {/* التبويبات السريعة + شريط البحث والفلاتر */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 mb-5 shadow-2xs space-y-3.5">
                <div className="flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    {[
                        { key: 'all', label: `الكل (${summary.total ?? 0})` },
                        { key: 'active', label: `النشطة (${summary.active ?? 0})` },
                        { key: 'inactive', label: `المعطلة (${summary.inactive ?? 0})` },
                        { key: 'whatsapp', label: `WhatsApp (${summary.by_channel?.whatsapp ?? 0})` },
                        { key: 'sms', label: `SMS (${summary.by_channel?.sms ?? 0})` },
                        { key: 'email', label: `Email (${summary.by_channel?.email ?? 0})` },
                    ].map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => selectQuickTab(t.key)}
                            className={`h-8 px-3 rounded-lg text-xs font-bold transition cursor-pointer ${
                                quickTab === t.key
                                    ? 'bg-[#1E6CB6] text-white'
                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div className="relative lg:col-span-2">
                        <Search size={16} className="absolute right-3 top-3 text-slate-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters({ page: 1 })}
                            placeholder="بحث باسم النموذج أو العنوان أو النص..."
                            className="w-full h-10 pr-9 pl-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>

                    <select
                        value={eventFilter}
                        onChange={(e) => {
                            setEventFilter(e.target.value);
                            applyFilters({ event: e.target.value, page: 1 });
                        }}
                        className="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                    >
                        <option value="">كل الأحداث</option>
                        {eventList.map((ev) => (
                            <option key={ev.key} value={ev.key}>
                                {ev.label}
                            </option>
                        ))}
                    </select>

                    <select
                        value={channelFilter}
                        onChange={(e) => {
                            setChannelFilter(e.target.value);
                            applyFilters({ channel: e.target.value, page: 1 });
                        }}
                        className="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                    >
                        <option value="">كل القنوات</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="email">Email</option>
                    </select>

                    <div className="flex items-center gap-2">
                        <select
                            value={statusFilter}
                            onChange={(e) => {
                                setStatusFilter(e.target.value);
                                applyFilters({ status: e.target.value, page: 1 });
                            }}
                            className="flex-1 h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                        >
                            <option value="">كل الحالات</option>
                            <option value="active">مفعل</option>
                            <option value="inactive">معطل</option>
                        </select>
                        <button
                            type="button"
                            onClick={() => applyFilters({ page: 1 })}
                            className="h-10 px-4 rounded-xl text-white text-sm font-bold cursor-pointer shrink-0"
                            style={{ background: 'var(--color-action)' }}
                        >
                            بحث
                        </button>
                        {(search || eventFilter || channelFilter || statusFilter) && (
                            <button
                                type="button"
                                onClick={resetFilters}
                                title="إعادة تعيين"
                                className="h-10 w-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer shrink-0"
                            >
                                <RotateCcw size={16} />
                            </button>
                        )}
                    </div>
                </div>
            </div>

            {/* جدول النماذج */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                <DataTableToolbar
                    title="قائمة نماذج الإشعارات"
                    filename="notification-templates"
                    columns={columns}
                    onToggleColumn={toggleColumn}
                    rows={rows}
                    perPage={perPage}
                    onPerPageChange={(val) => {
                        setPerPage(val);
                        applyFilters({ per_page: val, page: 1 });
                    }}
                />

                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse">
                        <thead>
                            <tr className="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300">
                                {isColVisible('name') && <th className="py-3.5 px-4">اسم النموذج</th>}
                                {isColVisible('event') && <th className="py-3.5 px-4">الحدث المرتبط</th>}
                                {isColVisible('channel') && <th className="py-3.5 px-4">القناة</th>}
                                {isColVisible('body') && <th className="py-3.5 px-4">مقتطف المحتوى</th>}
                                {isColVisible('status') && <th className="py-3.5 px-4 text-center">الحالة</th>}
                                {isColVisible('updated_at') && <th className="py-3.5 px-4">آخر تحديث</th>}
                                <th className="py-3.5 px-4 text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="py-12 text-center text-slate-500 dark:text-slate-400">
                                        <div className="flex flex-col items-center gap-2">
                                            <BellRing size={32} className="text-slate-300 dark:text-slate-700" />
                                            <p className="font-bold text-slate-700 dark:text-slate-300">لا توجد نماذج إشعارات مطابقة</p>
                                            {can.create && (
                                                <Link
                                                    href="/notifications/templates/create"
                                                    className="mt-1 text-xs font-bold text-[#1E6CB6] hover:underline"
                                                >
                                                    + إضافة نموذج إشعار جديد
                                                </Link>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ) : (
                                rows.map((tpl) => {
                                    const chMeta = CHANNEL_META[tpl.channel] || CHANNEL_META.sms;
                                    const ChIcon = chMeta.icon;
                                    const evMeta = events[tpl.event];

                                    return (
                                        <tr key={tpl.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                            {isColVisible('name') && (
                                                <td className="py-3.5 px-4 font-bold text-slate-900 dark:text-white">
                                                    {tpl.name}
                                                </td>
                                            )}
                                            {isColVisible('event') && (
                                                <td className="py-3.5 px-4">
                                                    <div className="font-semibold text-slate-800 dark:text-slate-200">
                                                        {evMeta?.label || tpl.event}
                                                    </div>
                                                    {evMeta?.department_label && (
                                                        <span className="text-xs text-slate-500 dark:text-slate-400">
                                                            {evMeta.department_label}
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                            {isColVisible('channel') && (
                                                <td className="py-3.5 px-4">
                                                    <span
                                                        className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold ${chMeta.badgeClass}`}
                                                    >
                                                        <ChIcon size={13} />
                                                        <span>{chMeta.label}</span>
                                                    </span>
                                                </td>
                                            )}
                                            {isColVisible('body') && (
                                                <td className="py-3.5 px-4 max-w-xs">
                                                    {tpl.subject && (
                                                        <div className="font-semibold text-slate-800 dark:text-slate-200 truncate">
                                                            {tpl.subject}
                                                        </div>
                                                    )}
                                                    <div className="text-xs text-slate-500 dark:text-slate-400 truncate">
                                                        {tpl.body}
                                                    </div>
                                                </td>
                                            )}
                                            {isColVisible('status') && (
                                                <td className="py-3.5 px-4 text-center">
                                                    <span
                                                        className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border ${
                                                            tpl.is_active
                                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900'
                                                                : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'
                                                        }`}
                                                    >
                                                        {tpl.is_active ? 'مفعل' : 'معطل'}
                                                    </span>
                                                </td>
                                            )}
                                            {isColVisible('updated_at') && (
                                                <td className="py-3.5 px-4 text-xs text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">
                                                    {formatDateTime(tpl.updated_at)}
                                                </td>
                                            )}
                                            <td className="py-3.5 px-4">
                                                <div className="flex items-center justify-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => setDrawerTemplate(tpl)}
                                                        title="معاينة التفاصيل"
                                                        className="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                                                    >
                                                        <Eye size={16} />
                                                    </button>
                                                    {can.edit && (
                                                        <Link
                                                            href={`/notifications/templates/${tpl.id}/edit`}
                                                            title="تعديل"
                                                            className="p-1.5 rounded-lg text-[#1E6CB6] hover:bg-blue-50 dark:hover:bg-blue-950/40 transition"
                                                        >
                                                            <Pencil size={16} />
                                                        </Link>
                                                    )}
                                                    {can.create && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDuplicate(tpl)}
                                                            title="نسخ النموذج"
                                                            className="p-1.5 rounded-lg text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition cursor-pointer"
                                                        >
                                                            <Copy size={16} />
                                                        </button>
                                                    )}
                                                    {can.edit && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleActive(tpl)}
                                                            title={tpl.is_active ? 'تعطيل النموذج' : 'تفعيل النموذج'}
                                                            className={`p-1.5 rounded-lg transition cursor-pointer ${
                                                                tpl.is_active
                                                                    ? 'text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40'
                                                                    : 'text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40'
                                                            }`}
                                                        >
                                                            <Power size={16} />
                                                        </button>
                                                    )}
                                                    {can.delete && (
                                                        <button
                                                            type="button"
                                                            onClick={() => setDeleteTarget(tpl)}
                                                            title={tpl.is_active ? 'عطّل النموذج أولاً للحذف' : 'حذف'}
                                                            className="p-1.5 rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 transition cursor-pointer"
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={templates} label="نموذج" />
            </div>

            {/* Side Drawer لمعاينة القالب الكاملة */}
            {drawerTemplate && (
                <div
                    className="fixed inset-0 z-50 flex justify-end bg-slate-900/45 backdrop-blur-2xs"
                    onClick={(e) => {
                        if (e.target === e.currentTarget) setDrawerTemplate(null);
                    }}
                >
                    <div className="w-full max-w-lg bg-white dark:bg-slate-900 h-full shadow-2xl border-r border-slate-200 dark:border-slate-800 flex flex-col">
                        <div
                            className="px-5 py-4 flex items-center justify-between"
                            style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}
                        >
                            <div className="flex items-center gap-2">
                                <Eye size={18} />
                                <h3 className="text-sm font-bold text-white">معاينة نموذج الإشعار</h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setDrawerTemplate(null)}
                                className="p-1 rounded-lg text-white/80 hover:text-white cursor-pointer"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="flex-1 overflow-y-auto p-5 space-y-5 text-sm">
                            <div className="grid grid-cols-2 gap-3 bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-700">
                                <div>
                                    <span className="text-xs text-slate-500 dark:text-slate-400">اسم النموذج</span>
                                    <p className="font-bold text-slate-900 dark:text-white mt-0.5">{drawerTemplate.name}</p>
                                </div>
                                <div>
                                    <span className="text-xs text-slate-500 dark:text-slate-400">الحدث</span>
                                    <p className="font-bold text-slate-900 dark:text-white mt-0.5">
                                        {events[drawerTemplate.event]?.label || drawerTemplate.event}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-xs text-slate-500 dark:text-slate-400">القناة</span>
                                    <p className="font-bold text-slate-900 dark:text-white mt-0.5">
                                        {CHANNEL_META[drawerTemplate.channel]?.arLabel || drawerTemplate.channel}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-xs text-slate-500 dark:text-slate-400">الحالة</span>
                                    <p className="font-bold text-slate-900 dark:text-white mt-0.5">
                                        {drawerTemplate.is_active ? 'مفعل' : 'معطل'}
                                    </p>
                                </div>
                            </div>

                            {drawerTemplate.subject && (
                                <div>
                                    <span className="text-xs font-bold text-slate-600 dark:text-slate-300">عنوان الرسالة:</span>
                                    <div className="mt-1.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 font-semibold text-slate-900 dark:text-white">
                                        {drawerTemplate.subject}
                                    </div>
                                </div>
                            )}

                            <div>
                                <span className="text-xs font-bold text-slate-600 dark:text-slate-300">النص الخام للقالب:</span>
                                <div className="mt-1.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 whitespace-pre-wrap leading-relaxed text-slate-800 dark:text-slate-200">
                                    {drawerTemplate.body}
                                </div>
                            </div>

                            <div>
                                <div className="flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                    <Sparkles size={14} className="text-[#F97316]" />
                                    <span>المعاينة بالبيانات الافتراضية:</span>
                                </div>
                                <div className="mt-1.5 p-3.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900 whitespace-pre-wrap leading-relaxed text-slate-800 dark:text-slate-100">
                                    {renderSampleText(
                                        drawerTemplate.body,
                                        events[drawerTemplate.event]?.variables || {}
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 flex items-center justify-end gap-2.5">
                            {can.edit && (
                                <Link
                                    href={`/notifications/templates/${drawerTemplate.id}/edit`}
                                    className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-white text-sm font-bold"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    <Pencil size={15} />
                                    <span>فتح في المحرر</span>
                                </Link>
                            )}
                            <button
                                type="button"
                                onClick={() => setDrawerTemplate(null)}
                                className="h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm font-bold cursor-pointer"
                            >
                                إغلاق
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* نافذة تأكيد الحذف */}
            <ModalShell
                open={Boolean(deleteTarget)}
                onClose={() => setDeleteTarget(null)}
                title="تأكيد حذف نموذج الإشعار"
                maxWidth="max-w-md"
            >
                {deleteTarget && (
                    <div className="space-y-4">
                        {deleteTarget.is_active ? (
                            <div className="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                                لا يمكن حذف النموذج <span className="font-bold">«{deleteTarget.name}»</span> لأنه نشط حالياً. يرجى تعطيله أولاً لحماية ارتباطات الإشعارات.
                            </div>
                        ) : (
                            <p className="text-sm text-slate-700">
                                هل أنت متأكد من رغبتك في حذف النموذج <span className="font-bold text-slate-900">«{deleteTarget.name}»</span>؟ لا يمكن التراجع عن هذا الإجراء.
                            </p>
                        )}
                        <div className="flex items-center justify-end gap-2.5 pt-2">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                className="h-10 px-4 rounded-xl border border-slate-200 text-slate-700 text-sm font-bold hover:bg-slate-50 cursor-pointer"
                            >
                                إغلاق
                            </button>
                            {!deleteTarget.is_active && (
                                <button
                                    type="button"
                                    onClick={confirmDelete}
                                    className="h-10 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold cursor-pointer"
                                >
                                    تأكيد الحذف
                                </button>
                            )}
                        </div>
                    </div>
                )}
            </ModalShell>
        </AppLayout>
    );
}
