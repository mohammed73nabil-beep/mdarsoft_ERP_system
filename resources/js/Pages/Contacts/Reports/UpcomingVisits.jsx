import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import FilterPanel, { FilterInput, FilterSelect } from '@/Components/Sales/FilterPanel';
import DataTableToolbar from '@/Components/DataTableToolbar';
import Pagination from '@/Components/Sales/Pagination';
import ModalShell from '@/Components/Sales/ModalShell';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    CalendarClock,
    CalendarCheck2,
    CalendarX2,
    AlertTriangle,
    History,
    CalendarPlus,
    Phone,
    CheckCircle2,
    Clock,
    MapPin,
    UserCheck,
    FileText,
} from 'lucide-react';

function addIntervalToDate(baseDateStr, amount, unit) {
    const num = parseInt(amount, 10);
    if (!num || num <= 0) return '';
    const base = baseDateStr ? new Date(`${baseDateStr}T00:00:00`) : new Date();
    if (Number.isNaN(base.getTime())) return '';

    if (unit === 'day') {
        base.setDate(base.getDate() + num);
    } else if (unit === 'week') {
        base.setDate(base.getDate() + num * 7);
    } else if (unit === 'month') {
        base.setMonth(base.getMonth() + num);
    }

    const yyyy = base.getFullYear();
    const mm = String(base.getMonth() + 1).padStart(2, '0');
    const dd = String(base.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

export default function UpcomingVisits({
    visits,
    kpis = {},
    groups = [],
    representatives = [],
    branches = [],
    defaultBranchId = null,
    filters = {},
    can = {},
}) {
    const { flash } = usePage().props;

    const [search, setSearch] = useState(filters?.search || '');
    const [visitStatus, setVisitStatus] = useState(filters?.visit_status || 'all');
    const [groupId, setGroupId] = useState(filters?.contact_group_id || '');
    const [repId, setRepId] = useState(filters?.representative_id || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');
    const [dateFrom, setDateFrom] = useState(filters?.date_from || '');
    const [dateTo, setDateTo] = useState(filters?.date_to || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || visits?.per_page || 15));

    // Modal state: Log visit / Schedule appointment
    const [logModalOpen, setLogModalOpen] = useState(false);
    const [selectedContact, setSelectedContact] = useState(null);

    const todayStr = new Date().toISOString().slice(0, 10);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        visited: true,
        visit_date: todayStr,
        visit_notes: '',
        follow_up_interval: '',
        follow_up_unit: 'week',
        next_visit_date: '',
        next_visit_notes: '',
        branch_id: defaultBranchId || '',
        representative_id: '',
    });

    // Modal state: Visit history
    const [historyModalOpen, setHistoryModalOpen] = useState(false);
    const [historyContact, setHistoryContact] = useState(null);
    const [historyRows, setHistoryRows] = useState([]);
    const [historyLoading, setHistoryLoading] = useState(false);
    const [historyError, setHistoryError] = useState(null);

    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'next_visit_date', label: 'تاريخ المتابعة / الزيارة القادمة', visible: true, accessor: r => r.next_visit_date || '-' },
        { key: 'remaining', label: 'المتبقي', visible: true, accessor: r => r.remaining_label },
        { key: 'name', label: 'عميل', visible: true, accessor: r => r.name },
        { key: 'code', label: 'معرف الاتصال', visible: true, accessor: r => r.code || `CUS-${r.id}` },
        { key: 'phone', label: 'الموبايل', visible: true, accessor: r => r.phone || '-' },
        { key: 'group_name', label: 'مجموعة العملاء', visible: true, accessor: r => r.group_name || '-' },
        { key: 'representative_name', label: 'المندوب', visible: true, accessor: r => r.representative_name || '-' },
        { key: 'branch_name', label: 'الفرع', visible: true, accessor: r => r.branch_name || '-' },
        { key: 'next_visit_notes', label: 'ملاحظة الزيارة القادمة', visible: true, accessor: r => r.next_visit_notes || '-' },
        { key: 'last_visit_date', label: 'تاريخ آخر زيارة', visible: true, accessor: r => r.last_visit_date || '-' },
        { key: 'last_sale_date', label: 'تاريخ آخر بيع', visible: true, accessor: r => r.last_sale_date || '-' },
    ]);

    const isColVisible = (key) => columns.find(c => c.key === key)?.visible !== false;
    const handleToggleColumn = (key) => setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));

    const buildQueryParams = (override = {}) => ({
        search,
        visit_status: visitStatus,
        contact_group_id: groupId,
        representative_id: repId,
        branch_id: branchId,
        date_from: dateFrom,
        date_to: dateTo,
        per_page: perPage,
        ...override,
    });

    const applyFilters = (override = {}) => {
        router.get('/contacts/reports/upcoming-visits', buildQueryParams(override), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleResetFilters = () => {
        setSearch('');
        setVisitStatus('all');
        setGroupId('');
        setRepId('');
        setBranchId('');
        setDateFrom('');
        setDateTo('');
        router.get('/contacts/reports/upcoming-visits', { per_page: perPage });
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        applyFilters({ per_page: newPerPage, page: 1 });
    };

    const handleKpiClick = (statusKey) => {
        const nextStatus = visitStatus === statusKey ? 'all' : statusKey;
        setVisitStatus(nextStatus);
        applyFilters({ visit_status: nextStatus, page: 1 });
    };

    const exportQueryParams = new URLSearchParams(
        Object.entries(buildQueryParams()).filter(([, v]) => v !== '' && v !== null && v !== undefined)
    ).toString();
    const serverExportUrl = `/contacts/reports/upcoming-visits${exportQueryParams ? `?${exportQueryParams}` : ''}`;

    const openLogVisitModal = (row) => {
        clearErrors();
        setSelectedContact(row);
        setData({
            visited: true,
            visit_date: todayStr,
            visit_notes: '',
            follow_up_interval: 7,
            follow_up_unit: 'day',
            next_visit_date: addIntervalToDate(todayStr, 7, 'day'),
            next_visit_notes: '',
            branch_id: row.branch_id || defaultBranchId || branches[0]?.id || '',
            representative_id: row.representative_id || '',
        });
        setLogModalOpen(true);
    };

    const handleApplyInterval = (unitValue, intervalOverride = null) => {
        const amount = intervalOverride ?? data.follow_up_interval;
        const base = data.visited && data.visit_date ? data.visit_date : todayStr;
        const computed = addIntervalToDate(base, amount, unitValue);
        setData(prev => ({
            ...prev,
            follow_up_unit: unitValue,
            follow_up_interval: amount,
            next_visit_date: computed || prev.next_visit_date,
        }));
    };

    const handleIntervalNumberChange = (val) => {
        const base = data.visited && data.visit_date ? data.visit_date : todayStr;
        const computed = addIntervalToDate(base, val, data.follow_up_unit || 'day');
        setData(prev => ({
            ...prev,
            follow_up_interval: val,
            next_visit_date: computed || prev.next_visit_date,
        }));
    };

    const handleSubmitVisit = (e) => {
        e.preventDefault();
        if (!selectedContact) return;
        post(`/contacts/${selectedContact.id}/visits`, {
            preserveScroll: true,
            onSuccess: () => {
                setLogModalOpen(false);
                reset();
            },
        });
    };

    const openHistoryModal = async (row) => {
        setHistoryContact(row);
        setHistoryRows([]);
        setHistoryError(null);
        setHistoryLoading(true);
        setHistoryModalOpen(true);

        try {
            const response = await fetch(`/contacts/${row.id}/visits`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error('تعذر تحميل سجل الزيارات.');
            }
            const json = await response.json();
            setHistoryRows(json.visits || []);
        } catch (err) {
            setHistoryError(err.message || 'تعذر تحميل سجل الزيارات.');
        } finally {
            setHistoryLoading(false);
        }
    };

    const renderRemainingBadge = (row) => {
        const map = {
            overdue: {
                bg: '#FEF2F2',
                border: '#FECACA',
                color: '#B91C1C',
            },
            today: {
                bg: '#FFF7ED',
                border: '#FED7AA',
                color: '#C2410C',
            },
            upcoming_7_days: {
                bg: '#ECFDF5',
                border: '#A7F3D0',
                color: '#047857',
            },
            scheduled: {
                bg: '#EFF6FF',
                border: '#BFDBFE',
                color: '#1D4ED8',
            },
            no_appointment: {
                bg: '#F8FAFC',
                border: '#E2E8F0',
                color: '#64748B',
            },
        };
        const style = map[row.visit_status_key] || map.no_appointment;
        return (
            <span
                className="inline-flex items-center px-2.5 py-1 rounded-full text-sm font-bold whitespace-nowrap"
                style={{
                    background: style.bg,
                    border: `1px solid ${style.border}`,
                    color: style.color,
                }}
            >
                {row.remaining_label}
            </span>
        );
    };

    const rows = visits?.data || [];

    const kpiCards = [
        {
            key: 'overdue',
            label: 'زيارات متأخرة',
            value: Number(kpis?.overdue_count || 0),
            icon: AlertTriangle,
            bg: '#FEF2F2',
            border: visitStatus === 'overdue' ? '#DC2626' : '#FECACA',
            iconBg: '#FEE2E2',
            color: '#B91C1C',
        },
        {
            key: 'today',
            label: 'زيارات اليوم',
            value: Number(kpis?.today_count || 0),
            icon: CalendarClock,
            bg: '#FFF7ED',
            border: visitStatus === 'today' ? '#EA580C' : '#FED7AA',
            iconBg: '#FFEDD5',
            color: '#C2410C',
        },
        {
            key: 'upcoming_7_days',
            label: 'زيارات خلال 7 أيام',
            value: Number(kpis?.upcoming_7_days_count || 0),
            icon: CalendarCheck2,
            bg: '#ECFDF5',
            border: visitStatus === 'upcoming_7_days' ? '#059669' : '#A7F3D0',
            iconBg: '#D1FAE5',
            color: '#047857',
        },
        {
            key: 'no_appointment',
            label: 'عملاء بدون موعد',
            value: Number(kpis?.no_appointment_count || 0),
            icon: CalendarX2,
            bg: '#FFFFFF',
            border: visitStatus === 'no_appointment' ? '#475569' : 'var(--color-border)',
            iconBg: '#F1F5F9',
            color: '#334155',
        },
    ];

    return (
        <AppLayout title="تقرير الزيارات القادمة">
            <Head title="تقرير الزيارات القادمة" />

            <div className="p-4 sm:p-6 space-y-5 max-w-[1600px] mx-auto" dir="rtl">
                <PageHeader
                    title="تقرير الزيارات القادمة"
                    icon={CalendarClock}
                    breadcrumb="جهات الاتصال / تقرير الزيارات القادمة"
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href="/contacts/customers"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold border transition"
                                style={{
                                    background: 'var(--color-surface)',
                                    borderColor: 'var(--color-border)',
                                    color: 'var(--color-text-primary)',
                                }}
                            >
                                قائمة العملاء
                            </Link>
                        </div>
                    }
                />
                <p className="text-sm font-medium -mt-3" style={{ color: 'var(--color-text-secondary)' }}>
                    العملاء الذين اقترب أو فات موعد زيارتهم ومتابعتهم الميدانية
                </p>

                {flash?.success && (
                    <div
                        className="rounded-xl p-4 flex items-center gap-2 text-sm font-bold"
                        style={{
                            background: 'var(--color-success-light)',
                            border: '1px solid #A7F3D0',
                            color: '#065F46',
                        }}
                    >
                        <CheckCircle2 className="w-5 h-5 shrink-0" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {/* 4 KPI Summary Cards matching reference 4.7 */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    {kpiCards.map(card => {
                        const IconComponent = card.icon;
                        const active = visitStatus === card.key;
                        return (
                            <button
                                key={card.key}
                                type="button"
                                onClick={() => handleKpiClick(card.key)}
                                className="text-right rounded-2xl p-5 border transition-all shadow-sm hover:shadow-md flex items-center justify-between gap-4"
                                style={{
                                    background: card.bg,
                                    borderColor: card.border,
                                    boxShadow: active ? `0 0 0 2px ${card.border}` : undefined,
                                }}
                            >
                                <div>
                                    <p className="text-sm font-bold" style={{ color: card.color }}>
                                        {card.label}
                                    </p>
                                    <p className="text-2xl font-extrabold mt-1" style={{ color: card.color }}>
                                        {card.value}
                                    </p>
                                    <p className="text-sm mt-1 opacity-80" style={{ color: card.color }}>
                                        {active ? 'مُصفّى حالياً (انقر للإلغاء)' : 'انقر للتصفية'}
                                    </p>
                                </div>
                                <div
                                    className="w-12 h-12 rounded-xl flex items-center justify-center shrink-0"
                                    style={{ background: card.iconBg, color: card.color }}
                                >
                                    <IconComponent className="w-6 h-6" />
                                </div>
                            </button>
                        );
                    })}
                </div>

                {/* Filters */}
                <FilterPanel onApply={() => applyFilters({ page: 1 })} onReset={handleResetFilters}>
                    <FilterInput
                        label="بحث (الاسم / الكود / الجوال)"
                        value={search}
                        onChange={setSearch}
                        placeholder="ابحث باسم العميل أو الموبايل..."
                    />
                    <FilterSelect
                        label="حالة الموعد"
                        value={visitStatus}
                        onChange={setVisitStatus}
                        options={[
                            { value: 'all', label: 'جميع العملاء' },
                            { value: 'overdue', label: 'زيارات متأخرة' },
                            { value: 'today', label: 'زيارات اليوم' },
                            { value: 'upcoming_7_days', label: 'زيارات خلال 7 أيام' },
                            { value: 'scheduled', label: 'المجدولة فقط' },
                            { value: 'no_appointment', label: 'عملاء بدون موعد' },
                        ]}
                    />
                    <FilterSelect
                        label="مجموعة العملاء"
                        value={groupId}
                        onChange={setGroupId}
                        options={[
                            { value: '', label: 'جميع المجموعات' },
                            ...groups.map(g => ({ value: String(g.id), label: g.name })),
                        ]}
                    />
                    <FilterSelect
                        label="المندوب"
                        value={repId}
                        onChange={setRepId}
                        options={[
                            { value: '', label: 'جميع المندوبين' },
                            ...representatives.map(r => ({ value: String(r.id), label: r.name })),
                        ]}
                    />
                    <FilterSelect
                        label="الفرع"
                        value={branchId}
                        onChange={setBranchId}
                        options={[
                            { value: '', label: 'جميع الفروع' },
                            ...branches.map(b => ({ value: String(b.id), label: b.name })),
                        ]}
                    />
                    <FilterInput
                        label="من تاريخ المتابعة"
                        type="date"
                        value={dateFrom}
                        onChange={setDateFrom}
                    />
                    <FilterInput
                        label="إلى تاريخ المتابعة"
                        type="date"
                        value={dateTo}
                        onChange={setDateTo}
                    />
                </FilterPanel>

                {/* Main Table Card */}
                <div
                    className="rounded-2xl border shadow-sm overflow-hidden"
                    style={{
                        background: 'var(--color-surface)',
                        borderColor: 'var(--color-border)',
                    }}
                >
                    <div className="p-4 border-b" style={{ borderColor: 'var(--color-border)' }}>
                        <DataTableToolbar
                            title="تقرير الزيارات القادمة والمتابعات"
                            filename="upcoming-visits-report"
                            columns={columns}
                            onToggleColumn={handleToggleColumn}
                            rows={rows}
                            perPage={perPage}
                            onPerPageChange={handlePerPageChange}
                            serverExportUrl={serverExportUrl}
                        />
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead>
                                <tr
                                    className="border-b text-sm font-bold"
                                    style={{
                                        background: 'var(--color-surface-subtle)',
                                        borderColor: 'var(--color-border)',
                                        color: 'var(--color-text-secondary)',
                                    }}
                                >
                                    {isColVisible('actions') && <th className="py-3.5 px-4 whitespace-nowrap">خيار</th>}
                                    {isColVisible('next_visit_date') && <th className="py-3.5 px-4 whitespace-nowrap">تاريخ المتابعة / الزيارة القادمة</th>}
                                    {isColVisible('remaining') && <th className="py-3.5 px-4 whitespace-nowrap">المتبقي</th>}
                                    {isColVisible('name') && <th className="py-3.5 px-4 whitespace-nowrap">عميل</th>}
                                    {isColVisible('code') && <th className="py-3.5 px-4 whitespace-nowrap">معرف الاتصال</th>}
                                    {isColVisible('phone') && <th className="py-3.5 px-4 whitespace-nowrap">الموبايل</th>}
                                    {isColVisible('group_name') && <th className="py-3.5 px-4 whitespace-nowrap">مجموعة العملاء</th>}
                                    {isColVisible('representative_name') && <th className="py-3.5 px-4 whitespace-nowrap">المندوب</th>}
                                    {isColVisible('branch_name') && <th className="py-3.5 px-4 whitespace-nowrap">الفرع</th>}
                                    {isColVisible('next_visit_notes') && <th className="py-3.5 px-4 whitespace-nowrap">ملاحظة الزيارة القادمة</th>}
                                    {isColVisible('last_visit_date') && <th className="py-3.5 px-4 whitespace-nowrap">تاريخ آخر زيارة</th>}
                                    {isColVisible('last_sale_date') && <th className="py-3.5 px-4 whitespace-nowrap">تاريخ آخر بيع</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y text-sm" style={{ borderColor: 'var(--color-border)' }}>
                                {rows.length === 0 ? (
                                    <tr>
                                        <td colSpan={12} className="py-12 text-center text-sm font-semibold" style={{ color: 'var(--color-text-muted)' }}>
                                            لا توجد نتائج مطابقة لمعايير البحث والتصفية الحالية.
                                        </td>
                                    </tr>
                                ) : (
                                    rows.map(row => (
                                        <tr key={row.id} className="hover:bg-slate-50/70 transition">
                                            {isColVisible('actions') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap">
                                                    <div className="flex items-center gap-2">
                                                        {can?.log_visit && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openLogVisitModal(row)}
                                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold text-white transition hover:opacity-90"
                                                                style={{ background: 'var(--color-action)' }}
                                                            >
                                                                <CalendarPlus className="w-4 h-4" />
                                                                <span>تسجيل زيارة / تحديد موعد</span>
                                                            </button>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => openHistoryModal(row)}
                                                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold border transition hover:bg-slate-100"
                                                            style={{
                                                                background: 'var(--color-surface)',
                                                                borderColor: 'var(--color-border)',
                                                                color: 'var(--color-text-primary)',
                                                            }}
                                                        >
                                                            <History className="w-4 h-4" />
                                                            <span>سجل الزيارات</span>
                                                        </button>
                                                    </div>
                                                </td>
                                            )}
                                            {isColVisible('next_visit_date') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap font-semibold" style={{ color: 'var(--color-text-primary)' }}>
                                                    {row.next_visit_date ? formatDate(row.next_visit_date) : '—'}
                                                </td>
                                            )}
                                            {isColVisible('remaining') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap">
                                                    {renderRemainingBadge(row)}
                                                </td>
                                            )}
                                            {isColVisible('name') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap font-bold">
                                                    <Link
                                                        href={`/contacts/customers/${row.id}`}
                                                        className="hover:underline"
                                                        style={{ color: 'var(--color-action)' }}
                                                    >
                                                        {row.name}
                                                    </Link>
                                                </td>
                                            )}
                                            {isColVisible('code') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap font-mono text-sm" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.code || `CUS-${row.id}`}
                                                </td>
                                            )}
                                            {isColVisible('phone') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap">
                                                    {row.phone ? (
                                                        <span className="inline-flex items-center gap-1" style={{ color: 'var(--color-text-primary)' }}>
                                                            <Phone className="w-3.5 h-3.5 opacity-60" />
                                                            {row.phone}
                                                        </span>
                                                    ) : '—'}
                                                </td>
                                            )}
                                            {isColVisible('group_name') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.group_name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('representative_name') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.representative_name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('branch_name') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.branch_name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('next_visit_notes') && (
                                                <td className="py-3.5 px-4 max-w-xs truncate" title={row.next_visit_notes || ''} style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.next_visit_notes || '—'}
                                                </td>
                                            )}
                                            {isColVisible('last_visit_date') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.last_visit_date ? formatDate(row.last_visit_date) : '—'}
                                                </td>
                                            )}
                                            {isColVisible('last_sale_date') && (
                                                <td className="py-3.5 px-4 whitespace-nowrap" style={{ color: 'var(--color-text-secondary)' }}>
                                                    {row.last_sale_date ? formatDate(row.last_sale_date) : '—'}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {visits && (
                        <div className="p-4 border-t" style={{ borderColor: 'var(--color-border)' }}>
                            <Pagination paginator={visits} />
                        </div>
                    )}
                </div>
            </div>

            {/* Modal 1: تسجيل زيارة / تحديد موعد (Reference 4.8) */}
            <ModalShell
                open={logModalOpen}
                onClose={() => setLogModalOpen(false)}
                title={`تسجيل زيارة / تحديد موعد — ${selectedContact?.name || ''}`}
                maxWidth="max-w-2xl"
            >
                <form onSubmit={handleSubmitVisit} className="space-y-4 text-sm" dir="rtl">
                    <div
                        className="rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 border"
                        style={{
                            background: 'var(--color-surface-subtle)',
                            borderColor: 'var(--color-border)',
                        }}
                    >
                        <span className="font-semibold" style={{ color: 'var(--color-text-secondary)' }}>
                            تاريخ المتابعة / الزيارة القادمة المسجل مسبقاً:
                        </span>
                        <span className="font-bold" style={{ color: 'var(--color-text-primary)' }}>
                            {selectedContact?.next_visit_date ? formatDate(selectedContact.next_visit_date) : 'لا يوجد موعد مسبق'}
                        </span>
                    </div>

                    <div className="flex items-center gap-3 p-3 rounded-xl border" style={{ borderColor: 'var(--color-border)' }}>
                        <input
                            id="visit-visited-checkbox"
                            type="checkbox"
                            checked={Boolean(data.visited)}
                            onChange={e => setData('visited', e.target.checked)}
                            className="w-5 h-5 rounded accent-blue-600"
                        />
                        <label htmlFor="visit-visited-checkbox" className="font-bold cursor-pointer" style={{ color: 'var(--color-text-primary)' }}>
                            تم تنفيذ الزيارة
                        </label>
                    </div>

                    {data.visited && (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                                    تاريخ الزيارة <span className="text-red-600">*</span>
                                </label>
                                <input
                                    type="date"
                                    value={data.visit_date}
                                    onChange={e => setData('visit_date', e.target.value)}
                                    className="w-full rounded-xl border px-3 py-2 text-sm"
                                    style={{ borderColor: 'var(--color-border)' }}
                                    required
                                />
                                {errors.visit_date && <p className="text-red-600 text-sm mt-1">{errors.visit_date}</p>}
                            </div>
                            <div>
                                <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                                    الفرع
                                </label>
                                <select
                                    value={data.branch_id}
                                    onChange={e => setData('branch_id', e.target.value)}
                                    className="w-full rounded-xl border px-3 py-2 text-sm"
                                    style={{ borderColor: 'var(--color-border)' }}
                                >
                                    <option value="">— اختر الفرع —</option>
                                    {branches.map(b => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                                {errors.branch_id && <p className="text-red-600 text-sm mt-1">{errors.branch_id}</p>}
                            </div>
                            <div className="md:col-span-2">
                                <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                                    ملاحظات الزيارة
                                </label>
                                <textarea
                                    rows={3}
                                    value={data.visit_notes}
                                    onChange={e => setData('visit_notes', e.target.value)}
                                    placeholder="ملخص التقرير الميداني وما تم الاتفاق عليه مع العميل..."
                                    className="w-full rounded-xl border px-3 py-2 text-sm"
                                    style={{ borderColor: 'var(--color-border)' }}
                                />
                                {errors.visit_notes && <p className="text-red-600 text-sm mt-1">{errors.visit_notes}</p>}
                            </div>
                        </div>
                    )}

                    {/* الزيارة القادمة بعد: رقم + أزرار (يوم | أسبوع | شهر) */}
                    <div>
                        <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                            الزيارة القادمة بعد
                        </label>
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                type="number"
                                min="1"
                                max="3650"
                                value={data.follow_up_interval}
                                onChange={e => handleIntervalNumberChange(e.target.value)}
                                placeholder="المدة (مثل 7)"
                                className="w-32 rounded-xl border px-3 py-2 text-sm"
                                style={{ borderColor: 'var(--color-border)' }}
                            />
                            {[
                                { key: 'day', label: 'يوم' },
                                { key: 'week', label: 'أسبوع' },
                                { key: 'month', label: 'شهر' },
                            ].map(unit => {
                                const isActive = data.follow_up_unit === unit.key;
                                return (
                                    <button
                                        key={unit.key}
                                        type="button"
                                        onClick={() => handleApplyInterval(unit.key)}
                                        className="px-3.5 py-2 rounded-xl text-sm font-bold border transition"
                                        style={{
                                            background: isActive ? 'var(--color-action)' : 'var(--color-surface)',
                                            borderColor: isActive ? 'var(--color-action)' : 'var(--color-border)',
                                            color: isActive ? '#FFFFFF' : 'var(--color-text-primary)',
                                        }}
                                    >
                                        {unit.label}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                                تاريخ المتابعة / الزيارة القادمة <span className="text-red-600">*</span>
                            </label>
                            <input
                                type="date"
                                value={data.next_visit_date}
                                onChange={e => setData('next_visit_date', e.target.value)}
                                className="w-full rounded-xl border px-3 py-2 text-sm"
                                style={{ borderColor: 'var(--color-border)' }}
                                required
                            />
                            {errors.next_visit_date && <p className="text-red-600 text-sm mt-1">{errors.next_visit_date}</p>}
                        </div>
                        <div>
                            <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                                المندوب المسؤول
                            </label>
                            <select
                                value={data.representative_id}
                                onChange={e => setData('representative_id', e.target.value)}
                                className="w-full rounded-xl border px-3 py-2 text-sm"
                                style={{ borderColor: 'var(--color-border)' }}
                            >
                                <option value="">— حسب إعداد العميل —</option>
                                {representatives.map(r => (
                                    <option key={r.id} value={r.id}>{r.name}</option>
                                ))}
                            </select>
                            {errors.representative_id && <p className="text-red-600 text-sm mt-1">{errors.representative_id}</p>}
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold mb-1.5" style={{ color: 'var(--color-text-primary)' }}>
                            ملاحظة الزيارة القادمة
                        </label>
                        <input
                            type="text"
                            value={data.next_visit_notes}
                            onChange={e => setData('next_visit_notes', e.target.value)}
                            placeholder="الغرض والهدف المطلوب في الزيارة القادمة..."
                            className="w-full rounded-xl border px-3 py-2 text-sm"
                            style={{ borderColor: 'var(--color-border)' }}
                        />
                        {errors.next_visit_notes && <p className="text-red-600 text-sm mt-1">{errors.next_visit_notes}</p>}
                    </div>

                    <div className="flex items-center justify-end gap-2 pt-3 border-t" style={{ borderColor: 'var(--color-border)' }}>
                        <button
                            type="button"
                            onClick={() => setLogModalOpen(false)}
                            className="px-4 py-2 rounded-xl text-sm font-bold text-white transition hover:opacity-90"
                            style={{ background: '#334155' }}
                        >
                            إغلاق
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2 rounded-xl text-sm font-bold text-white transition hover:opacity-90 disabled:opacity-60"
                            style={{ background: 'var(--color-action)' }}
                        >
                            {processing ? 'جاري الحفظ...' : 'حفظ'}
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* Modal 2: سجل الزيارات */}
            <ModalShell
                open={historyModalOpen}
                onClose={() => setHistoryModalOpen(false)}
                title={`سجل الزيارات — ${historyContact?.name || ''}`}
                maxWidth="max-w-4xl"
            >
                <div className="space-y-4 text-sm" dir="rtl">
                    {historyLoading ? (
                        <div className="py-10 text-center font-semibold" style={{ color: 'var(--color-text-secondary)' }}>
                            جاري تحميل سجل الزيارات...
                        </div>
                    ) : historyError ? (
                        <div className="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-bold">
                            {historyError}
                        </div>
                    ) : historyRows.length === 0 ? (
                        <div className="py-10 text-center font-semibold" style={{ color: 'var(--color-text-muted)' }}>
                            لا توجد زيارات أو مواعيد مسجلة لهذا العميل حتى الآن.
                        </div>
                    ) : (
                        <div className="overflow-x-auto border rounded-xl" style={{ borderColor: 'var(--color-border)' }}>
                            <table className="w-full text-right border-collapse">
                                <thead>
                                    <tr className="border-b text-sm font-bold" style={{ background: 'var(--color-surface-subtle)', borderColor: 'var(--color-border)' }}>
                                        <th className="py-3 px-3">الحالة</th>
                                        <th className="py-3 px-3">تاريخ الزيارة</th>
                                        <th className="py-3 px-3">ملاحظات الزيارة</th>
                                        <th className="py-3 px-3">الموعد القادم</th>
                                        <th className="py-3 px-3">ملاحظة القادم</th>
                                        <th className="py-3 px-3">المندوب</th>
                                        <th className="py-3 px-3">الفرع</th>
                                        <th className="py-3 px-3">بواسطة</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y" style={{ borderColor: 'var(--color-border)' }}>
                                    {historyRows.map(item => (
                                        <tr key={item.id}>
                                            <td className="py-2.5 px-3 whitespace-nowrap">
                                                <span
                                                    className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-sm font-bold"
                                                    style={{
                                                        background: item.visited ? '#ECFDF5' : '#EFF6FF',
                                                        color: item.visited ? '#047857' : '#1D4ED8',
                                                    }}
                                                >
                                                    {item.visited ? (
                                                        <><CheckCircle2 className="w-3.5 h-3.5" /> منفذة</>
                                                    ) : (
                                                        <><Clock className="w-3.5 h-3.5" /> مجدولة</>
                                                    )}
                                                </span>
                                            </td>
                                            <td className="py-2.5 px-3 whitespace-nowrap">{item.visit_date || '—'}</td>
                                            <td className="py-2.5 px-3 max-w-xs">{item.visit_notes || '—'}</td>
                                            <td className="py-2.5 px-3 whitespace-nowrap font-bold">{item.next_visit_date || '—'}</td>
                                            <td className="py-2.5 px-3 max-w-xs">{item.next_visit_notes || '—'}</td>
                                            <td className="py-2.5 px-3 whitespace-nowrap">{item.representative_name || '—'}</td>
                                            <td className="py-2.5 px-3 whitespace-nowrap">{item.branch_name || '—'}</td>
                                            <td className="py-2.5 px-3 whitespace-nowrap">{item.user_name || '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div className="flex justify-end pt-2">
                        <button
                            type="button"
                            onClick={() => setHistoryModalOpen(false)}
                            className="px-4 py-2 rounded-xl text-sm font-bold text-white"
                            style={{ background: '#334155' }}
                        >
                            إغلاق
                        </button>
                    </div>
                </div>
            </ModalShell>
        </AppLayout>
    );
}
