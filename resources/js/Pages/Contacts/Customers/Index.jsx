import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import SummaryCards from '@/Components/Sales/SummaryCards';
import FilterPanel, { FilterInput, FilterSelect } from '@/Components/Sales/FilterPanel';
import DataTableToolbar from '@/Components/DataTableToolbar';
import Pagination from '@/Components/Sales/Pagination';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Users,
    Plus,
    Eye,
    Edit3,
    Trash2,
    FileText,
    CheckCircle2,
    XCircle,
    Phone,
    Mail,
    Wallet,
    ShieldCheck,
    AlertCircle,
    ShoppingCart,
} from 'lucide-react';

export default function Index({
    customers,
    groups = [],
    sellingPriceGroups = [],
    representatives = [],
    metrics = {},
    filters = {},
    can = {},
}) {
    const { errors } = usePage().props;

    const [search, setSearch] = useState(filters?.search || '');
    const [groupId, setGroupId] = useState(filters?.contact_group_id || '');
    const [priceGroupId, setPriceGroupId] = useState(filters?.selling_price_group_id || '');
    const [repId, setRepId] = useState(filters?.representative_id || '');
    const [isActive, setIsActive] = useState(filters?.is_active ?? '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || customers?.per_page || 15));

    const [columns, setColumns] = useState([
        { key: 'actions', label: 'الإجراءات', visible: true },
        { key: 'code', label: 'معرف الاتصال', visible: true, accessor: c => c.code || `CUS-${c.id}` },
        { key: 'name', label: 'اسم العميل', visible: true, accessor: c => c.name },
        { key: 'phone', label: 'الجوال', visible: true, accessor: c => c.phone || '-' },
        { key: 'email', label: 'البريد الإلكتروني', visible: false, accessor: c => c.email || '-' },
        { key: 'tax_number', label: 'الرقم الضريبي', visible: false, accessor: c => c.tax_number || '-' },
        { key: 'group', label: 'مجموعة العملاء', visible: true, accessor: c => c.group?.name || '-' },
        { key: 'price_group', label: 'فئة السعر', visible: true, accessor: c => c.selling_price_group?.name || 'الافتراضي' },
        { key: 'representative', label: 'المندوب', visible: false, accessor: c => c.representative?.name || '-' },
        { key: 'credit_limit', label: 'الحد الائتماني', visible: true, accessor: c => Number(c.credit_limit || 0) > 0 ? Number(c.credit_limit).toFixed(2) : 'بلا حدود' },
        { key: 'opening_balance', label: 'الرصيد الافتتاحي', visible: false, accessor: c => Number(c.opening_balance || 0).toFixed(2) },
        { key: 'unpaid_sales', label: 'مبيعات غير مدفوعة', visible: true, accessor: c => Number(c.unpaid_sales || 0).toFixed(2) },
        { key: 'returns_due', label: 'مستحق المرتجعات', visible: false, accessor: c => Number(c.returns_due || 0).toFixed(2) },
        { key: 'current_balance', label: 'الرصيد الحالي', visible: true, accessor: c => Number(c.current_balance || 0).toFixed(2) },
        { key: 'address', label: 'العنوان', visible: false, accessor: c => c.address || '-' },
        { key: 'created_at', label: 'تاريخ الإضافة', visible: false, accessor: c => formatDate(c.created_at) },
        { key: 'is_active', label: 'الحالة', visible: true, accessor: c => (c.is_active ? 'نشط' : 'معطل') },
    ]);

    const isColVisible = (key) => columns.find(c => c.key === key)?.visible !== false;
    const handleToggleColumn = (key) => setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));

    const buildQueryParams = (override = {}) => ({
        search,
        contact_group_id: groupId,
        selling_price_group_id: priceGroupId,
        representative_id: repId,
        is_active: isActive,
        per_page: perPage,
        ...override,
    });

    const applyFilters = () => {
        router.get('/contacts/customers', buildQueryParams(), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setSearch('');
        setGroupId('');
        setPriceGroupId('');
        setRepId('');
        setIsActive('');
        router.get('/contacts/customers', { per_page: perPage });
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get('/contacts/customers', buildQueryParams({ per_page: newPerPage }), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleDelete = (id, name) => {
        if (confirm(`هل أنت متأكد من رغبتك في حذف العميل "${name}"؟`)) {
            router.delete(`/contacts/${id}`, { preserveScroll: true });
        }
    };

    const handleToggleActive = (id) => {
        router.post(`/contacts/${id}/toggle-active`, {}, { preserveScroll: true });
    };

    const rows = customers?.data || [];
    const totalCount = metrics?.total_count ?? customers?.total ?? rows.length;
    const totalReceivables = metrics?.total_receivables ?? rows.reduce((acc, c) => acc + (parseFloat(c.current_balance) || 0), 0);
    const activeInPage = rows.filter(c => c.is_active).length;

    const exportParams = new URLSearchParams(
        Object.entries(buildQueryParams()).filter(([, v]) => v !== '' && v !== null && v !== undefined)
    ).toString();
    const serverExportUrl = `/contacts/customers${exportParams ? `?${exportParams}` : ''}`;

    const summaryCards = [
        {
            icon: Users,
            label: 'إجمالي العملاء',
            value: Number(totalCount).toLocaleString('en-US'),
            bgVar: '--color-action-light',
            borderVar: '--color-action-border',
            colorVar: '--color-action',
        },
        {
            icon: Wallet,
            label: 'إجمالي أرصدة العملاء',
            value: formatCurrency(totalReceivables),
            bgVar: '--color-warning-light',
            borderVar: '--color-warning-border',
            colorVar: '--color-warning',
            valueColor: '--color-warning',
        },
        {
            icon: ShieldCheck,
            label: 'النشطون في الصفحة',
            value: `${activeInPage} / ${rows.length}`,
            bgVar: '--color-success-light',
            borderVar: '--color-success-border',
            colorVar: '--color-success',
        },
        {
            icon: ShoppingCart,
            label: 'مجموعات العملاء',
            value: `${groups.length} مجموعة`,
            bgVar: '--color-info-light',
            borderVar: '--color-info-border',
            colorVar: '--color-info',
        },
    ];

    const pageUnpaidSum = rows.reduce((s, c) => s + Number(c.unpaid_sales || 0), 0);
    const pageBalanceSum = rows.reduce((s, c) => s + Number(c.current_balance || 0), 0);

    return (
        <AppLayout title="إدارة العملاء">
            <Head title="العملاء" />

            <PageHeader
                title="قائمة العملاء"
                icon={Users}
                breadcrumb="جهات الاتصال / العملاء"
                actions={
                    <>
                        <Link
                            href="/contacts/customer-groups"
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                        >
                            <span>مجموعات العملاء</span>
                        </Link>
                        {can?.upcoming_visits && (
                            <Link
                                href="/contacts/reports/upcoming-visits"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                            >
                                <span>تقرير الزيارات القادمة</span>
                            </Link>
                        )}
                        {can?.import && (
                            <Link
                                href="/contacts/import"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                            >
                                <span>استيراد جهات الاتصال</span>
                            </Link>
                        )}
                        {can?.create && (
                            <Link
                                href="/contacts/customers/create"
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white font-bold text-sm shadow-sm transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Plus size={18} />
                                <span>إضافة عميل جديد</span>
                            </Link>
                        )}
                    </>
                }
            />

            {errors?.contact && (
                <div className="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="shrink-0" />
                    <span>{errors.contact}</span>
                </div>
            )}

            <SummaryCards cards={summaryCards} />

            <FilterPanel onSubmit={applyFilters} onReset={resetFilters}>
                <FilterInput
                    label="بحث (الاسم / الكود / الجوال / الضريبي)"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="ابحث..."
                    colSpan="lg:col-span-2"
                />
                <FilterSelect label="مجموعة العملاء" value={groupId} onChange={(e) => setGroupId(e.target.value)}>
                    <option value="">جميع المجموعات</option>
                    {groups.map((g) => (
                        <option key={g.id} value={g.id}>{g.name}</option>
                    ))}
                </FilterSelect>
                <FilterSelect label="فئة السعر" value={priceGroupId} onChange={(e) => setPriceGroupId(e.target.value)}>
                    <option value="">جميع الأسعار</option>
                    {sellingPriceGroups.map((sp) => (
                        <option key={sp.id} value={sp.id}>{sp.name}</option>
                    ))}
                </FilterSelect>
                <FilterSelect label="المندوب" value={repId} onChange={(e) => setRepId(e.target.value)}>
                    <option value="">كل المناديب</option>
                    {representatives.map((r) => (
                        <option key={r.id} value={r.id}>{r.name}</option>
                    ))}
                </FilterSelect>
                <FilterSelect label="الحالة" value={isActive} onChange={(e) => setIsActive(e.target.value)}>
                    <option value="">الكل</option>
                    <option value="1">نشط</option>
                    <option value="0">معطل</option>
                </FilterSelect>
            </FilterPanel>

            <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                <div className="p-4 border-b border-slate-100">
                    <DataTableToolbar
                        title="قائمة العملاء"
                        filename="customers"
                        columns={columns.filter(c => c.key !== 'actions')}
                        onToggleColumn={handleToggleColumn}
                        rows={rows}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                        serverExportUrl={serverExportUrl}
                    />
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm text-slate-700">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                {isColVisible('actions') && <th className="px-4 py-3.5 text-center">الإجراءات</th>}
                                {isColVisible('code') && <th className="px-4 py-3.5">المعرف</th>}
                                {isColVisible('name') && <th className="px-4 py-3.5">اسم العميل</th>}
                                {isColVisible('phone') && <th className="px-4 py-3.5">معلومات الاتصال</th>}
                                {isColVisible('email') && <th className="px-4 py-3.5">البريد</th>}
                                {isColVisible('tax_number') && <th className="px-4 py-3.5">الرقم الضريبي</th>}
                                {isColVisible('group') && <th className="px-4 py-3.5">المجموعة</th>}
                                {isColVisible('price_group') && <th className="px-4 py-3.5">فئة السعر</th>}
                                {isColVisible('representative') && <th className="px-4 py-3.5">المندوب</th>}
                                {isColVisible('credit_limit') && <th className="px-4 py-3.5 text-left">حد الائتمان</th>}
                                {isColVisible('opening_balance') && <th className="px-4 py-3.5 text-left">الرصيد الافتتاحي</th>}
                                {isColVisible('unpaid_sales') && <th className="px-4 py-3.5 text-left">مبيعات غير مدفوعة</th>}
                                {isColVisible('returns_due') && <th className="px-4 py-3.5 text-left">مرتجعات</th>}
                                {isColVisible('current_balance') && <th className="px-4 py-3.5 text-left">الرصيد</th>}
                                {isColVisible('address') && <th className="px-4 py-3.5">العنوان</th>}
                                {isColVisible('created_at') && <th className="px-4 py-3.5">تاريخ الإضافة</th>}
                                {isColVisible('is_active') && <th className="px-4 py-3.5 text-center">الحالة</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={columns.filter(c => c.visible !== false).length || 8} className="px-5 py-12 text-center text-slate-400 font-bold">
                                        لا يوجد عملاء مطابقين لمعايير البحث.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((c) => {
                                    const balance = parseFloat(c.current_balance) || 0;
                                    const creditLimit = parseFloat(c.credit_limit) || 0;
                                    return (
                                        <tr key={c.id} className="hover:bg-slate-50/80 transition">
                                            {isColVisible('actions') && (
                                                <td className="px-4 py-3.5 text-center">
                                                    <div className="flex items-center justify-center gap-1.5">
                                                        <Link
                                                            href={`/contacts/customers/${c.id}`}
                                                            className="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                            title="عرض التفاصيل"
                                                        >
                                                            <Eye size={16} />
                                                        </Link>
                                                        <Link
                                                            href={`/contacts/${c.id}/ledger`}
                                                            className="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1E6CB6] transition"
                                                            title="كشف الحساب"
                                                        >
                                                            <FileText size={16} />
                                                        </Link>
                                                        {can?.edit && (
                                                            <Link
                                                                href={`/contacts/customers/${c.id}/edit`}
                                                                className="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                                title="تعديل"
                                                            >
                                                                <Edit3 size={16} />
                                                            </Link>
                                                        )}
                                                        {can?.delete && (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleDelete(c.id, c.name)}
                                                                className="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                                                title="حذف"
                                                            >
                                                                <Trash2 size={16} />
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            )}
                                            {isColVisible('code') && (
                                                <td className="px-4 py-3.5 font-mono font-bold text-[#1E6CB6] whitespace-nowrap">
                                                    {c.code || `CUS-${c.id}`}
                                                </td>
                                            )}
                                            {isColVisible('name') && (
                                                <td className="px-4 py-3.5 font-bold text-slate-900">
                                                    <Link href={`/contacts/customers/${c.id}`} className="hover:text-[#1E6CB6] transition">
                                                        {c.name}
                                                    </Link>
                                                    {c.type === 'both' && (
                                                        <span className="mr-2 text-xs font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                            عميل ومورد
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                            {isColVisible('phone') && (
                                                <td className="px-4 py-3.5 text-slate-600 space-y-0.5">
                                                    {c.phone ? (
                                                        <div className="flex items-center gap-1.5">
                                                            <Phone size={13} className="text-slate-400" />
                                                            <span dir="ltr" className="font-mono">{c.phone}</span>
                                                        </div>
                                                    ) : '—'}
                                                    {c.email && (
                                                        <div className="flex items-center gap-1.5 text-xs text-slate-500">
                                                            <Mail size={12} className="text-slate-400" />
                                                            <span>{c.email}</span>
                                                        </div>
                                                    )}
                                                </td>
                                            )}
                                            {isColVisible('email') && <td className="px-4 py-3.5 text-slate-600">{c.email || '—'}</td>}
                                            {isColVisible('tax_number') && <td className="px-4 py-3.5 font-mono text-slate-600">{c.tax_number || '—'}</td>}
                                            {isColVisible('group') && <td className="px-4 py-3.5 text-slate-700">{c.group?.name || '—'}</td>}
                                            {isColVisible('price_group') && <td className="px-4 py-3.5 text-slate-600">{c.selling_price_group?.name || 'الافتراضي'}</td>}
                                            {isColVisible('representative') && <td className="px-4 py-3.5 text-slate-600">{c.representative?.name || '—'}</td>}
                                            {isColVisible('credit_limit') && (
                                                <td className="px-4 py-3.5 text-left font-mono whitespace-nowrap">
                                                    {creditLimit > 0 ? formatCurrency(creditLimit) : <span className="text-slate-400">بلا حدود</span>}
                                                </td>
                                            )}
                                            {isColVisible('opening_balance') && (
                                                <td className="px-4 py-3.5 text-left font-mono whitespace-nowrap">
                                                    {formatCurrency(c.opening_balance || 0)}
                                                </td>
                                            )}
                                            {isColVisible('unpaid_sales') && (
                                                <td className="px-4 py-3.5 text-left font-mono whitespace-nowrap text-slate-700">
                                                    {formatCurrency(c.unpaid_sales || 0)}
                                                </td>
                                            )}
                                            {isColVisible('returns_due') && (
                                                <td className="px-4 py-3.5 text-left font-mono whitespace-nowrap text-slate-600">
                                                    {formatCurrency(c.returns_due || 0)}
                                                </td>
                                            )}
                                            {isColVisible('current_balance') && (
                                                <td className="px-4 py-3.5 text-left font-mono font-bold whitespace-nowrap">
                                                    <span className={balance > 0 ? 'text-amber-600' : balance < 0 ? 'text-emerald-600' : 'text-slate-500'}>
                                                        {formatCurrency(balance)}
                                                    </span>
                                                </td>
                                            )}
                                            {isColVisible('address') && <td className="px-4 py-3.5 text-slate-600 max-w-xs truncate">{c.address || '—'}</td>}
                                            {isColVisible('created_at') && <td className="px-4 py-3.5 font-mono text-slate-500 whitespace-nowrap">{formatDate(c.created_at)}</td>}
                                            {isColVisible('is_active') && (
                                                <td className="px-4 py-3.5 text-center">
                                                    {can?.toggle ? (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleActive(c.id)}
                                                            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold transition border ${
                                                                c.is_active
                                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                                    : 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100'
                                                            }`}
                                                        >
                                                            {c.is_active ? <><CheckCircle2 size={13} /><span>نشط</span></> : <><XCircle size={13} /><span>معطل</span></>}
                                                        </button>
                                                    ) : (
                                                        <span className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border ${
                                                            c.is_active
                                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                                : 'bg-red-50 text-red-700 border-red-200'
                                                        }`}>
                                                            {c.is_active ? 'نشط' : 'معطل'}
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                        {rows.length > 0 && (
                            <tfoot className="bg-slate-50 border-t-2 border-slate-200 font-bold text-slate-800">
                                <tr>
                                    {isColVisible('actions') && <td className="px-4 py-3">إجمالي الصفحة</td>}
                                    {isColVisible('code') && <td />}
                                    {isColVisible('name') && <td />}
                                    {isColVisible('phone') && <td />}
                                    {isColVisible('email') && <td />}
                                    {isColVisible('tax_number') && <td />}
                                    {isColVisible('group') && <td />}
                                    {isColVisible('price_group') && <td />}
                                    {isColVisible('representative') && <td />}
                                    {isColVisible('credit_limit') && <td />}
                                    {isColVisible('opening_balance') && <td />}
                                    {isColVisible('unpaid_sales') && (
                                        <td className="px-4 py-3 text-left font-mono whitespace-nowrap">{formatCurrency(pageUnpaidSum)}</td>
                                    )}
                                    {isColVisible('returns_due') && <td />}
                                    {isColVisible('current_balance') && (
                                        <td className="px-4 py-3 text-left font-mono whitespace-nowrap text-amber-700">{formatCurrency(pageBalanceSum)}</td>
                                    )}
                                    {isColVisible('address') && <td />}
                                    {isColVisible('created_at') && <td />}
                                    {isColVisible('is_active') && <td />}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                <Pagination paginator={customers} label="عميل" />
            </div>
        </AppLayout>
    );
}
