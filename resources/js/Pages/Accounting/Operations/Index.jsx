import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import Pagination from '@/Components/Sales/Pagination';
import {
    ShoppingBag,
    Search,
    Eye,
    Link2,
    CheckCircle2,
    AlertCircle,
    ExternalLink,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const SUB_TABS = [
    { key: 'sales', label: 'عمليات المبيعات' },
    { key: 'sale_payments', label: 'مدفوعات المبيعات' },
    { key: 'purchases', label: 'عمليات المشتريات' },
    { key: 'purchase_payments', label: 'مدفوعات المشتريات' },
];

export default function OperationalAccountingIndex({
    tab = 'sales',
    rows = { data: [] },
    branches = [],
    filters = {},
    can = {},
}) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const [search, setSearch] = useState(filters?.search || '');
    const [branchId, setBranchId] = useState(filters?.branch_id || '');

    const navigate = (overrides = {}) => {
        const params = {
            tab: overrides.tab ?? tab,
            search: overrides.search !== undefined ? overrides.search : search,
            branch_id: overrides.branch_id !== undefined ? overrides.branch_id : branchId,
        };
        if (!params.search) delete params.search;
        if (!params.branch_id) delete params.branch_id;
        router.get('/accounting/operations', params, { preserveState: true, preserveScroll: true });
    };

    const handlePostOperation = (row) => {
        router.post(
            '/accounting/operations/post',
            { type: tab, id: row.id },
            { preserveScroll: true }
        );
    };

    const items = rows?.data || [];

    return (
        <AppLayout title="عمليات المبيعات والمشتريات">
            <Head title="عمليات المبيعات والمشتريات" />

            <PageHeader
                title="عمليات المبيعات والمشتريات"
                subtitle="متابعة الربط المحاسبي التلقائي لفواتير ومدفوعات المبيعات والمشتريات"
                icon={ShoppingBag}
            />

            <AccountingTabs active="operations" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            {/* التبويبات الفرعية الأربع */}
            <div className="mb-4 flex items-center gap-2 flex-wrap">
                {SUB_TABS.map((t) => {
                    const active = tab === t.key;
                    return (
                        <button
                            key={t.key}
                            type="button"
                            onClick={() => navigate({ tab: t.key })}
                            className={`px-4 py-2 rounded-xl text-sm font-bold border transition cursor-pointer ${
                                active
                                    ? 'text-white shadow-2xs'
                                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                            }`}
                            style={active ? { background: 'var(--color-action)', borderColor: 'var(--color-action)' } : undefined}
                        >
                            {t.label}
                        </button>
                    );
                })}
            </div>

            {/* شريط البحث والفلترة */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-4 flex flex-wrap items-end gap-3">
                <div className="flex-1 min-w-[220px]">
                    <label className="text-xs font-bold text-slate-700 mb-1 block">بحث برقم المستند</label>
                    <div className="relative">
                        <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && navigate()}
                            placeholder="رقم الفاتورة أو السند..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-sm text-slate-800"
                        />
                    </div>
                </div>

                {can.view_all_branches && branches.length > 0 && (
                    <div className="w-56">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">الفرع</label>
                        <select
                            value={branchId}
                            onChange={(e) => {
                                setBranchId(e.target.value);
                                navigate({ branch_id: e.target.value });
                            }}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-800"
                        >
                            <option value="">كل الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={String(b.id)}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                    </div>
                )}

                <button
                    type="button"
                    onClick={() => navigate()}
                    className="px-4 py-2 rounded-xl text-white text-sm font-bold cursor-pointer"
                    style={{ background: 'var(--color-action)' }}
                >
                    بحث
                </button>
            </div>

            {/* جدول العمليات */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr
                                className="text-xs font-bold border-b border-slate-200"
                                style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}
                            >
                                <th className="px-3 py-3 whitespace-nowrap">رقم المستند</th>
                                <th className="px-3 py-3 whitespace-nowrap">التاريخ</th>
                                <th className="px-3 py-3 whitespace-nowrap">الفرع</th>
                                <th className="px-3 py-3 whitespace-nowrap">الطرف</th>
                                <th className="px-3 py-3 whitespace-nowrap">المبلغ</th>
                                <th className="px-3 py-3 whitespace-nowrap">الحالة المحاسبية</th>
                                <th className="px-3 py-3 whitespace-nowrap">القيد المرتبط</th>
                                <th className="px-3 py-3 whitespace-nowrap">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {items.length > 0 ? (
                                items.map((row) => (
                                    <tr key={row.id} className="border-b border-slate-100 hover:bg-slate-50/70">
                                        <td className="px-3 py-2.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                                            {row.document_number}
                                        </td>
                                        <td className="px-3 py-2.5 font-mono text-slate-600 whitespace-nowrap">
                                            {row.date}
                                        </td>
                                        <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">
                                            {row.branch_name}
                                        </td>
                                        <td className="px-3 py-2.5 text-slate-700 whitespace-nowrap">
                                            {row.party_name}
                                        </td>
                                        <td className="px-3 py-2.5 font-mono font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                            {formatAmount(row.amount)}
                                        </td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">
                                            {row.journal_entry_id ? (
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    {row.journal_status === 'reversed' ? 'معكوس' : 'مرحّل'}
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                    غير مرحّل
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">
                                            {row.journal_entry_id ? (
                                                <Link
                                                    href={`/accounting/journals/${row.journal_entry_id}`}
                                                    className="inline-flex items-center gap-1 font-mono font-bold text-[#1E6CB6] hover:underline"
                                                >
                                                    <Eye size={13} />
                                                    <span>{row.journal_number}</span>
                                                </Link>
                                            ) : (
                                                <span className="text-slate-400">—</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">
                                            <div className="flex items-center gap-2">
                                                {row.document_url && (
                                                    <Link
                                                        href={row.document_url}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold"
                                                    >
                                                        <ExternalLink size={12} />
                                                        <span>المستند</span>
                                                    </Link>
                                                )}
                                                {!row.journal_entry_id && can.post && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handlePostOperation(row)}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-white text-xs font-bold cursor-pointer"
                                                        style={{ background: 'var(--color-action)' }}
                                                    >
                                                        <Link2 size={12} />
                                                        <span>ترحيل آلي</span>
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={8} className="px-6 py-12 text-center text-sm text-slate-500">
                                        لا توجد عمليات مطابقة.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {rows?.links && <Pagination paginator={rows} label="عملية" />}
            </div>
        </AppLayout>
    );
}
