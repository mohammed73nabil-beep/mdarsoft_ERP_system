import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import Pagination from '@/Components/Sales/Pagination';
import NotificationsTabs from '@/Components/Notifications/NotificationsTabs';
import {
    Bell,
    BellRing,
    Check,
    CheckCheck,
    Search,
    ExternalLink,
    ShoppingCart,
    ShoppingBag,
    AlertTriangle,
    FileCheck,
    ShieldAlert,
    Contact,
    ArrowLeftRight,
    Info,
    RotateCcw,
    Settings,
    CheckCircle2,
} from 'lucide-react';

function getIcon(item) {
    const iconName = item?.icon;
    const type = item?.type;
    if (iconName === 'ShoppingCart') return ShoppingCart;
    if (iconName === 'ShoppingBag') return ShoppingBag;
    if (iconName === 'AlertTriangle' || type === 'warning') return AlertTriangle;
    if (iconName === 'FileCheck' || iconName === 'FileWarning') return FileCheck;
    if (iconName === 'ShieldAlert' || type === 'danger') return ShieldAlert;
    if (iconName === 'Contact') return Contact;
    if (iconName === 'ArrowLeftRight') return ArrowLeftRight;
    return Info;
}

function getTypeStyle(type) {
    switch (type) {
        case 'success':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900';
        case 'warning':
            return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900';
        case 'danger':
            return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900';
        default:
            return 'bg-blue-50 text-[#1E6CB6] border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-900';
    }
}

export default function NotificationsIndex({
    notifications,
    summary = {},
    filters = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;

    const [tab, setTab] = useState(filters.tab || 'all');
    const [department, setDepartment] = useState(filters.department || '');
    const [type, setType] = useState(filters.type || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [search, setSearch] = useState(filters.search || '');

    const applyFilters = (overrides = {}) => {
        const params = {
            tab,
            department,
            type,
            date_from: dateFrom,
            date_to: dateTo,
            search,
            ...overrides,
        };
        Object.keys(params).forEach((k) => {
            if (!params[k]) delete params[k];
        });
        router.get('/notifications', params, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setTab('all');
        setDepartment('');
        setType('');
        setDateFrom('');
        setDateTo('');
        setSearch('');
        router.get('/notifications', {}, { preserveState: true, replace: true });
    };

    const handleMarkRead = (id) => {
        router.post(`/notifications/${id}/read`, {}, { preserveScroll: true });
    };

    const handleMarkAllRead = () => {
        router.post('/notifications/read-all', {}, { preserveScroll: true });
    };

    const rows = notifications?.data || [];
    const activeNavTab = tab === 'unread' ? 'center' : 'log';

    return (
        <AppLayout title={tab === 'unread' ? 'مركز الإشعارات' : 'سجل الإشعارات'}>
            <Head title={tab === 'unread' ? 'مركز الإشعارات' : 'سجل الإشعارات'} />

            <PageHeader
                title={tab === 'unread' ? 'مركز الإشعارات الواردة' : 'سجل الإشعارات'}
                icon={BellRing}
                breadcrumb={tab === 'unread' ? 'مركز الإشعارات' : 'سجل الإشعارات'}
                actions={
                    <div className="flex items-center gap-2.5 flex-wrap">
                        <Link
                            href="/notifications/settings"
                            className="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-sm font-bold transition"
                        >
                            <Settings size={16} className="text-[#1E6CB6]" />
                            <span>إعدادات الصوت</span>
                        </Link>
                        {(summary.unread ?? 0) > 0 && (
                            <button
                                type="button"
                                onClick={handleMarkAllRead}
                                className="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-white text-sm font-bold transition cursor-pointer"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <CheckCheck size={16} />
                                <span>تحديد الكل كمقروء</span>
                            </button>
                        )}
                    </div>
                }
            />

            <NotificationsTabs active={activeNavTab} />

            {flashSuccess && (
                <div className="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-200 text-sm font-semibold">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flashSuccess}</span>
                </div>
            )}

            {/* بطاقات KPI */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <span className="text-xs font-bold text-slate-500 dark:text-slate-400">إجمالي الإشعارات</span>
                    <p className="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{summary.total ?? 0}</p>
                </div>
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <span className="text-xs font-bold text-slate-500 dark:text-slate-400">غير المقروءة</span>
                    <p className="text-2xl font-extrabold text-[#F97316] mt-1 tabular-nums">{summary.unread ?? 0}</p>
                </div>
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <span className="text-xs font-bold text-slate-500 dark:text-slate-400">المقروءة</span>
                    <p className="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{summary.read ?? 0}</p>
                </div>
                <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 shadow-2xs">
                    <span className="text-xs font-bold text-slate-500 dark:text-slate-400">إشعارات اليوم</span>
                    <p className="text-2xl font-extrabold text-[#1E6CB6] mt-1 tabular-nums">{summary.today ?? 0}</p>
                </div>
            </div>

            {/* التبويبات والفلاتر */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-4 mb-5 shadow-2xs space-y-3.5">
                <div className="flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    {[
                        { key: 'all', label: `جميع الإشعارات (${summary.total ?? 0})` },
                        { key: 'unread', label: `غير المقروءة (${summary.unread ?? 0})` },
                        { key: 'read', label: `المقروءة (${summary.read ?? 0})` },
                    ].map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => {
                                setTab(t.key);
                                applyFilters({ tab: t.key, page: 1 });
                            }}
                            className={`h-8 px-3.5 rounded-lg text-xs font-bold transition cursor-pointer ${
                                tab === t.key
                                    ? 'bg-[#1E6CB6] text-white'
                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div className="relative lg:col-span-2">
                        <Search size={15} className="absolute right-3 top-3 text-slate-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters({ page: 1 })}
                            placeholder="بحث في عنوان أو نص الإشعار..."
                            className="w-full h-10 pr-9 pl-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>

                    <select
                        value={department}
                        onChange={(e) => {
                            setDepartment(e.target.value);
                            applyFilters({ department: e.target.value, page: 1 });
                        }}
                        className="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                    >
                        <option value="">كل الأقسام</option>
                        <option value="sales">المبيعات</option>
                        <option value="purchases">المشتريات</option>
                        <option value="inventory">المخزون</option>
                        <option value="accounting">الحسابات والسندات</option>
                        <option value="contacts">جهات التعامل</option>
                        <option value="admin">الإدارة والأمان</option>
                    </select>

                    <select
                        value={type}
                        onChange={(e) => {
                            setType(e.target.value);
                            applyFilters({ type: e.target.value, page: 1 });
                        }}
                        className="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                    >
                        <option value="">كل الأنواع</option>
                        <option value="info">معلومة</option>
                        <option value="success">نجاح</option>
                        <option value="warning">تحذير</option>
                        <option value="danger">تنبيه هام</option>
                    </select>

                    <input
                        type="date"
                        value={dateFrom}
                        onChange={(e) => setDateFrom(e.target.value)}
                        className="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                        title="من تاريخ"
                    />

                    <div className="flex items-center gap-2">
                        <input
                            type="date"
                            value={dateTo}
                            onChange={(e) => setDateTo(e.target.value)}
                            className="flex-1 h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm"
                            title="إلى تاريخ"
                        />
                        <button
                            type="button"
                            onClick={() => applyFilters({ page: 1 })}
                            className="h-10 px-4 rounded-xl text-white text-sm font-bold cursor-pointer shrink-0"
                            style={{ background: 'var(--color-action)' }}
                        >
                            بحث
                        </button>
                        {(department || type || dateFrom || dateTo || search || tab !== 'all') && (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="h-10 w-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer shrink-0"
                                title="إعادة تعيين"
                            >
                                <RotateCcw size={16} />
                            </button>
                        )}
                    </div>
                </div>
            </div>

            {/* قائمة الإشعارات */}
            <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                <div className="divide-y divide-slate-100 dark:divide-slate-800">
                    {rows.length === 0 ? (
                        <div className="py-14 text-center text-slate-500 dark:text-slate-400">
                            <Bell size={34} className="mx-auto text-slate-300 dark:text-slate-700 mb-2" />
                            <p className="font-bold text-slate-700 dark:text-slate-300">لا توجد إشعارات مطابقة</p>
                        </div>
                    ) : (
                        rows.map((item) => {
                            const IconComp = getIcon(item);
                            const typeCls = getTypeStyle(item.type);

                            return (
                                <div
                                    key={item.id}
                                    className={`p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition ${
                                        !item.is_read
                                            ? 'bg-blue-50/40 dark:bg-blue-950/20'
                                            : 'bg-white dark:bg-slate-900 hover:bg-slate-50/70 dark:hover:bg-slate-800/40'
                                    }`}
                                >
                                    <div className="flex items-start gap-3.5">
                                        <div className={`p-2.5 rounded-xl border shrink-0 ${typeCls}`}>
                                            <IconComp size={18} />
                                        </div>
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                {!item.is_read && (
                                                    <span className="w-2.5 h-2.5 rounded-full bg-[#F97316]" />
                                                )}
                                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">{item.title}</h3>
                                                <span className="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                                                    {item.department_label}
                                                </span>
                                                <span
                                                    className={`px-2 py-0.5 rounded-full text-[11px] font-bold ${
                                                        item.is_read
                                                            ? 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'
                                                            : 'bg-orange-50 dark:bg-orange-950/50 text-[#C2410C] dark:text-orange-300'
                                                    }`}
                                                >
                                                    {item.is_read ? 'مقروء' : 'جديد'}
                                                </span>
                                            </div>
                                            {item.message && (
                                                <p className="text-sm text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                                                    {item.message}
                                                </p>
                                            )}
                                            <p className="text-xs text-slate-400 mt-1.5 tabular-nums">
                                                {item.created_at_human}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                        {item.action_url && (
                                            <button
                                                type="button"
                                                onClick={() => router.visit(item.action_url)}
                                                className="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 text-[#1E6CB6] hover:bg-blue-50 dark:hover:bg-blue-950/40 text-xs font-bold transition cursor-pointer"
                                            >
                                                <span>فتح المستند</span>
                                                <ExternalLink size={13} />
                                            </button>
                                        )}
                                        {!item.is_read && (
                                            <button
                                                type="button"
                                                onClick={() => handleMarkRead(item.id)}
                                                className="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition cursor-pointer"
                                            >
                                                <Check size={14} />
                                                <span>تحديد كمقروء</span>
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })
                    )}
                </div>

                <Pagination paginator={notifications} label="إشعار" />
            </div>
        </AppLayout>
    );
}
