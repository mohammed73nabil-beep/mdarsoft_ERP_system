import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import {
    FileCheck,
    ArrowDownLeft,
    ArrowUpRight,
    Search,
    Eye,
    Printer,
    Clock,
    X,
    Activity,
} from 'lucide-react';

function formatAmount(val) {
    return (
        Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

const STATUS_LABELS = {
    pending: 'معلق',
    deposited: 'حافظة بنك',
    collected: 'محصّل / مصروف',
    endorsed: 'مظهّر',
    bounced: 'مرتجع',
    cancelled: 'ملغي',
};

const STATUS_BADGES = {
    pending: 'bg-slate-100 text-slate-700 border-slate-200',
    deposited: 'bg-amber-50 text-amber-700 border-amber-200',
    collected: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    endorsed: 'bg-purple-50 text-purple-700 border-purple-200',
    bounced: 'bg-red-50 text-red-700 border-red-200',
    cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
};

export default function ChecksReport({
    checks = { data: [], links: [] },
    metrics = {},
    filters = {},
    branches = [],
    can = {},
}) {
    const { flash, errors } = usePage().props;
    const [filterState, setFilterState] = useState({
        type: filters.type || '',
        status: filters.status || '',
        issue_date_from: filters.issue_date_from || '',
        issue_date_to: filters.issue_date_to || '',
        due_date_from: filters.due_date_from || '',
        due_date_to: filters.due_date_to || '',
        search: filters.search || '',
        branch_id: filters.branch_id || '',
    });

    const applyFilters = (e) => {
        e?.preventDefault();
        router.get('/general-ledger/checks/report', filterState, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        const empty = {
            type: '',
            status: '',
            issue_date_from: '',
            issue_date_to: '',
            due_date_from: '',
            due_date_to: '',
            search: '',
            branch_id: '',
        };
        setFilterState(empty);
        router.get('/general-ledger/checks/report', empty, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="تقارير الشيكات">
            <Head title="تقارير الشيكات" />

            <div className="space-y-6 text-sm">
                <PageHeader
                    title="تقارير الشيكات"
                    subtitle="متابعة الشيكات الواردة والصادرة وتحت التحصيل وحالاتها المحاسبية"
                    icon={FileCheck}
                    actions={
                        <div className="flex flex-wrap items-center gap-2 print:hidden">
                            {can.create_received && (
                                <Link
                                    href="/general-ledger/checks/received/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700"
                                >
                                    <ArrowDownLeft size={17} />
                                    إنشاء شيك وارد
                                </Link>
                            )}
                            {can.create_issued && (
                                <Link
                                    href="/general-ledger/checks/issued/create"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700"
                                >
                                    <ArrowUpRight size={17} />
                                    إنشاء شيك صادر
                                </Link>
                            )}
                            {can.transactions && (
                                <Link
                                    href="/general-ledger/checks/transactions"
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E6CB6] text-white font-bold hover:bg-[#175795]"
                                >
                                    <Activity size={17} />
                                    حركة الشيكات
                                </Link>
                            )}
                            {can.print && (
                                <button
                                    type="button"
                                    onClick={() => window.print()}
                                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold hover:bg-slate-50"
                                >
                                    <Printer size={17} />
                                    طباعة التقرير
                                </button>
                            )}
                        </div>
                    }
                />

                {flash?.success && (
                    <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-800 font-semibold">
                        {flash.success}
                    </div>
                )}
                {errors?.error && (
                    <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-red-800 font-semibold">
                        {errors.error}
                    </div>
                )}

                {/* 5 بطاقات مؤشرات */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي الشيكات</p>
                        <p className="text-2xl font-black text-slate-900 tabular-nums mt-1">{metrics.all_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">شيكات واردة</p>
                        <p className="text-2xl font-black text-emerald-700 tabular-nums mt-1">{metrics.received_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">شيكات صادرة</p>
                        <p className="text-2xl font-black text-amber-700 tabular-nums mt-1">{metrics.issued_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold flex items-center gap-1">
                            <Clock size={15} className="text-amber-600" /> تحت التحصيل / معلقة
                        </p>
                        <p className="text-2xl font-black text-amber-600 tabular-nums mt-1">{metrics.under_collection_count ?? 0}</p>
                    </div>
                    <div className="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                        <p className="text-slate-500 font-bold">إجمالي القيمة</p>
                        <p className="text-xl font-black text-[#1E6CB6] tabular-nums mt-1">
                            {formatAmount(metrics.total_value)}
                        </p>
                    </div>
                </div>

                {/* الفلاتر */}
                <form onSubmit={applyFilters} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4 print:hidden">
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">بحث (رقم الشيك / المستند / البنك)</label>
                            <input
                                type="text"
                                value={filterState.search}
                                onChange={(e) => setFilterState({ ...filterState, search: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                placeholder="رقم الشيك..."
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">نوع الشيك</label>
                            <select
                                value={filterState.type}
                                onChange={(e) => setFilterState({ ...filterState, type: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">جميع الحالات</option>
                                <option value="received">وارد</option>
                                <option value="issued">صادر</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">الحالة</label>
                            <select
                                value={filterState.status}
                                onChange={(e) => setFilterState({ ...filterState, status: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">الكل</option>
                                <option value="pending">معلق</option>
                                <option value="deposited">حافظة بنك</option>
                                <option value="collected">محصّل / مصروف</option>
                                <option value="endorsed">مظهّر</option>
                                <option value="bounced">مرتجع</option>
                                <option value="cancelled">ملغي</option>
                            </select>
                        </div>
                        {can.view_all_branches && (
                            <div>
                                <label className="block font-bold text-slate-700 mb-1">الفرع</label>
                                <select
                                    value={filterState.branch_id}
                                    onChange={(e) => setFilterState({ ...filterState, branch_id: e.target.value })}
                                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ التحرير من</label>
                            <input
                                type="date"
                                value={filterState.issue_date_from}
                                onChange={(e) => setFilterState({ ...filterState, issue_date_from: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ التحرير إلى</label>
                            <input
                                type="date"
                                value={filterState.issue_date_to}
                                onChange={(e) => setFilterState({ ...filterState, issue_date_to: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ الاستحقاق من</label>
                            <input
                                type="date"
                                value={filterState.due_date_from}
                                onChange={(e) => setFilterState({ ...filterState, due_date_from: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-700 mb-1">تاريخ الاستحقاق إلى</label>
                            <input
                                type="date"
                                value={filterState.due_date_to}
                                onChange={(e) => setFilterState({ ...filterState, due_date_to: e.target.value })}
                                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <button
                            type="submit"
                            className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#1E6CB6] text-white font-bold hover:bg-[#175795]"
                        >
                            <Search size={16} />
                            عرض
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold hover:bg-slate-50"
                        >
                            <X size={16} />
                            مسح الفلاتر
                        </button>
                    </div>
                </form>

                {/* الجدول */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse">
                            <thead className="bg-slate-50 border-b border-slate-200 text-slate-600">
                                <tr>
                                    <th className="py-3 px-4 font-bold">#</th>
                                    <th className="py-3 px-4 font-bold">نوع الشيك</th>
                                    <th className="py-3 px-4 font-bold">رقم الشيك</th>
                                    <th className="py-3 px-4 font-bold">اسم البنك</th>
                                    <th className="py-3 px-4 font-bold">اسم الحساب / الجهة</th>
                                    <th className="py-3 px-4 font-bold">مركز التكلفة</th>
                                    <th className="py-3 px-4 font-bold">تاريخ التحرير</th>
                                    <th className="py-3 px-4 font-bold">تاريخ الاستحقاق</th>
                                    <th className="py-3 px-4 font-bold">قيمة الشيك</th>
                                    <th className="py-3 px-4 font-bold">الحالة</th>
                                    <th className="py-3 px-4 font-bold print:hidden">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {checks.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={11} className="py-10 text-center text-slate-500 font-semibold">
                                            لا توجد شيكات مسجلة مطابقة لمعايير البحث.
                                        </td>
                                    </tr>
                                ) : (
                                    checks.data.map((row, idx) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="py-3 px-4 tabular-nums">{(checks.from || 1) + idx}</td>
                                            <td className="py-3 px-4">
                                                <span
                                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border font-bold ${
                                                        row.type === 'received'
                                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                            : 'bg-amber-50 text-amber-700 border-amber-200'
                                                    }`}
                                                >
                                                    {row.type === 'received' ? <ArrowDownLeft size={14} /> : <ArrowUpRight size={14} />}
                                                    {row.type === 'received' ? 'وارد' : 'صادر'}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4 font-bold text-[#1E6CB6] tabular-nums">
                                                <Link href={`/general-ledger/checks/${row.id}`}>
                                                    {row.check_number}
                                                </Link>
                                            </td>
                                            <td className="py-3 px-4">{row.bank_account?.bank_name || row.bank_name || '—'}</td>
                                            <td className="py-3 px-4 font-semibold text-slate-800">
                                                {row.contact?.name || row.contra_account?.name_ar || row.contra_account?.name || '—'}
                                            </td>
                                            <td className="py-3 px-4">{row.cost_center ? row.cost_center.name : '—'}</td>
                                            <td className="py-3 px-4 tabular-nums">{String(row.date).slice(0, 10)}</td>
                                            <td className="py-3 px-4 tabular-nums">{row.due_date ? String(row.due_date).slice(0, 10) : '—'}</td>
                                            <td className="py-3 px-4 font-black text-slate-900 tabular-nums">{formatAmount(row.amount)}</td>
                                            <td className="py-3 px-4">
                                                <span className={`inline-flex px-2.5 py-1 rounded-lg border font-bold ${STATUS_BADGES[row.status] || ''}`}>
                                                    {STATUS_LABELS[row.status] || row.status}
                                                </span>
                                            </td>
                                            <td className="py-3 px-4 print:hidden">
                                                <div className="flex items-center gap-1">
                                                    <Link
                                                        href={`/general-ledger/checks/${row.id}`}
                                                        title="عرض التفاصيل"
                                                        className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                                                    >
                                                        <Eye size={16} />
                                                    </Link>
                                                    {can.print && (
                                                        <Link
                                                            href={`/general-ledger/checks/${row.id}/print`}
                                                            title="طباعة الشيك"
                                                            className="p-2 rounded-lg text-[#1E6CB6] hover:bg-blue-50"
                                                        >
                                                            <Printer size={16} />
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
