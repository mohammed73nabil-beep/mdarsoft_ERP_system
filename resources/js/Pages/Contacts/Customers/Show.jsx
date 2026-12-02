import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import SummaryCards from '@/Components/Sales/SummaryCards';
import { PaymentBadge, StatusBadge } from '@/Components/Sales/StatusBadge';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Users,
    ArrowRight,
    Edit3,
    FileText,
    CreditCard,
    Building2,
    Trash2,
    Wallet,
    ShoppingCart,
    Receipt,
    RotateCcw,
    AlertCircle,
    ArrowUpRight,
    Calendar,
} from 'lucide-react';

export default function Show({ contact, payments = [], stats = {}, can = {} }) {
    const { errors } = usePage().props;
    const [activeTab, setActiveTab] = useState('overview');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');

    const balance = Number(stats?.current_balance || 0);
    const saleOrders = contact?.sale_orders || [];
    const saleReturns = contact?.sale_returns || [];
    const ledgerEntries = contact?.ledger_entries || [];

    const handleDelete = () => {
        if (confirm(`هل أنت متأكد من حذف العميل "${contact.name}"؟`)) {
            router.delete(`/contacts/${contact.id}`);
        }
    };

    const handleToggleActive = () => {
        router.post(`/contacts/${contact.id}/toggle-active`, {}, { preserveScroll: true });
    };

    const openFilteredLedger = (e) => {
        e.preventDefault();
        router.get(`/contacts/${contact.id}/ledger`, {
            date_from: dateFrom,
            date_to: dateTo,
        });
    };

    const summaryCards = [
        {
            icon: Wallet,
            label: 'الرصيد الحالي (مدين لنا)',
            value: formatCurrency(balance),
            bgVar: '--color-warning-light',
            borderVar: '--color-warning-border',
            colorVar: '--color-warning',
            valueColor: balance > 0 ? '--color-warning' : balance < 0 ? '--color-success' : '--color-text-heading',
        },
        {
            icon: CreditCard,
            label: 'سقف الائتمان / المتاح',
            value: stats?.is_unlimited_credit
                ? 'بلا حدود'
                : `${formatCurrency(stats?.credit_limit || 0)} (${formatCurrency(stats?.credit_balance || 0)} متاح)`,
            bgVar: '--color-action-light',
            borderVar: '--color-action-border',
            colorVar: '--color-action',
        },
        {
            icon: ShoppingCart,
            label: `إجمالي المبيعات (${stats?.orders_count || 0} فاتورة)`,
            value: formatCurrency(stats?.total_sales || 0),
            bgVar: '--color-info-light',
            borderVar: '--color-info-border',
            colorVar: '--color-info',
        },
        {
            icon: Receipt,
            label: 'المحصل / المرتجعات',
            value: `${formatCurrency(stats?.total_paid || 0)} / ${formatCurrency(stats?.total_returns || 0)}`,
            bgVar: '--color-success-light',
            borderVar: '--color-success-border',
            colorVar: '--color-success',
        },
    ];

    const tabs = [
        { key: 'overview', label: 'البيانات وكشف الحساب', icon: FileText },
        { key: 'invoices', label: `فواتير المبيعات (${saleOrders.length})`, icon: ShoppingCart },
        { key: 'payments', label: `المدفوعات (${payments.length})`, icon: Receipt },
        { key: 'returns', label: `المرتجعات (${saleReturns.length})`, icon: RotateCcw },
    ];

    return (
        <AppLayout title={`العميل: ${contact.name}`}>
            <Head title={`العميل: ${contact.name}`} />

            <PageHeader
                title={
                    <span className="flex flex-wrap items-center gap-2.5">
                        <span>{contact.name}</span>
                        <span className="font-mono text-xs px-2.5 py-1 rounded-lg bg-blue-50 text-[#1E6CB6] border border-blue-200">
                            {contact.code || `CUS-${contact.id}`}
                        </span>
                        <span className={`text-xs font-bold px-2.5 py-1 rounded-full border ${
                            contact.is_active
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-red-50 text-red-700 border-red-200'
                        }`}>
                            {contact.is_active ? 'نشط' : 'معطل'}
                        </span>
                        {contact.type === 'both' && (
                            <span className="text-xs font-bold px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 border border-purple-200">
                                عميل ومورد
                            </span>
                        )}
                    </span>
                }
                icon={Users}
                breadcrumb={`جهات الاتصال / العملاء / ${contact.name}`}
                actions={
                    <>
                        <Link
                            href={`/contacts/${contact.id}/ledger`}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white font-bold text-sm shadow-sm transition"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <FileText size={16} />
                            <span>كشف الحساب التفصيلي والطباعة</span>
                        </Link>
                        {can?.edit && (
                            <Link
                                href={`/contacts/customers/${contact.id}/edit`}
                                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-sm border border-slate-200 transition"
                            >
                                <Edit3 size={16} />
                                <span>تعديل</span>
                            </Link>
                        )}
                        {can?.toggle && (
                            <button
                                type="button"
                                onClick={handleToggleActive}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold border border-slate-200 transition"
                            >
                                {contact.is_active ? 'تعطيل' : 'تفعيل'}
                            </button>
                        )}
                        {can?.delete && (
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 text-sm font-bold border border-red-200 transition"
                            >
                                <Trash2 size={16} />
                                <span>حذف</span>
                            </button>
                        )}
                        <Link
                            href="/contacts/customers"
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition"
                        >
                            <ArrowRight size={16} />
                            <span>القائمة</span>
                        </Link>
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

            {/* Tabs Navigation */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-2 mb-6 shadow-2xs flex flex-wrap gap-2">
                {tabs.map((tab) => {
                    const Icon = tab.icon;
                    const active = activeTab === tab.key;
                    return (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => setActiveTab(tab.key)}
                            className={`inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold transition ${
                                active
                                    ? 'text-white shadow-2xs'
                                    : 'text-slate-600 hover:bg-slate-100'
                            }`}
                            style={active ? { background: 'var(--color-action)' } : undefined}
                        >
                            <Icon size={16} />
                            <span>{tab.label}</span>
                        </button>
                    );
                })}
            </div>

            {activeTab === 'overview' && (
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {/* Contact Details Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs lg:col-span-1">
                        <h3 className="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                            <Building2 className="text-[#1E6CB6]" size={18} />
                            <span>بيانات العميل والتواصل</span>
                        </h3>

                        <div className="space-y-3 text-sm">
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">المجموعة:</span>
                                <span className="font-bold text-slate-800">{contact.group?.name || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">فئة سعر البيع:</span>
                                <span className="font-bold text-[#1E6CB6]">{contact.selling_price_group?.name || 'الافتراضي'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">الرقم الضريبي:</span>
                                <span className="font-mono font-bold text-slate-800">{contact.tax_number || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">الهاتف:</span>
                                <span dir="ltr" className="font-mono text-slate-800">{contact.phone || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">هاتف بديل:</span>
                                <span dir="ltr" className="font-mono text-slate-800">{contact.phone_alt || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">البريد الإلكتروني:</span>
                                <span className="text-slate-800">{contact.email || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">المندوب المسؤول:</span>
                                <span className="text-slate-800">{contact.representative?.name || '—'}</span>
                            </div>
                            <div className="flex items-center justify-between py-2 border-b border-slate-100">
                                <span className="text-slate-500">الرصيد الافتتاحي المسجل:</span>
                                <span className="font-mono font-bold text-slate-800">{formatCurrency(contact.opening_balance || 0)}</span>
                            </div>
                            <div className="py-2">
                                <span className="text-slate-500 block mb-1">العنوان:</span>
                                <span className="text-slate-800">{contact.address || '—'}</span>
                            </div>
                            {contact.notes && (
                                <div className="py-2 border-t border-slate-100">
                                    <span className="text-slate-500 block mb-1">ملاحظات:</span>
                                    <p className="text-sm text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-200">
                                        {contact.notes}
                                    </p>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Ledger Preview & Quick Date Filter */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs lg:col-span-2">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                            <h3 className="text-base font-bold text-slate-900 flex items-center gap-2">
                                <FileText className="text-[#1E6CB6]" size={18} />
                                <span>آخر حركات كشف الحساب (Sub-Ledger)</span>
                            </h3>
                            <Link
                                href={`/contacts/${contact.id}/ledger`}
                                className="text-sm font-bold text-[#1E6CB6] hover:underline flex items-center gap-1"
                            >
                                <span>فتح كشف الحساب الكامل</span>
                                <ArrowUpRight size={15} />
                            </Link>
                        </div>

                        {/* Quick Date Range -> Opens Ledger */}
                        <form onSubmit={openFilteredLedger} className="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div>
                                <label className="text-xs font-bold text-slate-600 mb-1 flex items-center gap-1">
                                    <Calendar size={13} />
                                    <span>من تاريخ</span>
                                </label>
                                <input
                                    type="date"
                                    dir="ltr"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-sm font-mono"
                                />
                            </div>
                            <div>
                                <label className="text-xs font-bold text-slate-600 mb-1 flex items-center gap-1">
                                    <Calendar size={13} />
                                    <span>إلى تاريخ</span>
                                </label>
                                <input
                                    type="date"
                                    dir="ltr"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-sm font-mono"
                                />
                            </div>
                            <div className="flex items-end">
                                <button
                                    type="submit"
                                    className="w-full py-1.5 px-3 rounded-lg text-white text-sm font-bold transition"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    عرض الكشف والطباعة للفترة
                                </button>
                            </div>
                        </form>

                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-sm text-slate-700">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th className="px-4 py-3">التاريخ</th>
                                        <th className="px-4 py-3">المرجع</th>
                                        <th className="px-4 py-3">البيان</th>
                                        <th className="px-4 py-3 text-left">مدين (+)</th>
                                        <th className="px-4 py-3 text-left">دائن (-)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {ledgerEntries.length === 0 ? (
                                        <tr>
                                            <td colSpan="5" className="px-4 py-8 text-center text-slate-400 font-bold">
                                                لا توجد حركات مالية مسجلة لهذا العميل بعد.
                                            </td>
                                        </tr>
                                    ) : (
                                        ledgerEntries.map((e) => (
                                            <tr key={e.id} className="hover:bg-slate-50 transition">
                                                <td className="px-4 py-2.5 font-mono text-slate-600 whitespace-nowrap">{formatDate(e.date)}</td>
                                                <td className="px-4 py-2.5 font-mono text-xs text-slate-500">
                                                    {e.reference_type ? `${e.reference_type} #${e.reference_id || ''}` : '—'}
                                                </td>
                                                <td className="px-4 py-2.5 text-slate-800">{e.description || '—'}</td>
                                                <td className="px-4 py-2.5 text-left font-mono font-bold text-amber-700 whitespace-nowrap">
                                                    {parseFloat(e.debit) > 0 ? formatCurrency(e.debit) : '—'}
                                                </td>
                                                <td className="px-4 py-2.5 text-left font-mono font-bold text-emerald-700 whitespace-nowrap">
                                                    {parseFloat(e.credit) > 0 ? formatCurrency(e.credit) : '—'}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}

            {activeTab === 'invoices' && (
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <h3 className="text-base font-bold text-slate-900">فواتير المبيعات الأخيرة</h3>
                        <Link
                            href={`/sales/all?contact_id=${contact.id}`}
                            className="text-sm font-bold text-[#1E6CB6] hover:underline flex items-center gap-1"
                        >
                            <span>كل فواتير العميل</span>
                            <ArrowUpRight size={15} />
                        </Link>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm text-slate-700">
                            <thead className="bg-slate-50 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-4 py-3">رقم الفاتورة</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">الفرع</th>
                                    <th className="px-4 py-3 text-left">الإجمالي</th>
                                    <th className="px-4 py-3 text-left">المدفوع</th>
                                    <th className="px-4 py-3 text-center">حالة السداد</th>
                                    <th className="px-4 py-3 text-center">الحالة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {saleOrders.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="px-4 py-8 text-center text-slate-400 font-bold">
                                            لا توجد فواتير مبيعات مسجلة لهذا العميل.
                                        </td>
                                    </tr>
                                ) : (
                                    saleOrders.map((so) => (
                                        <tr key={so.id} className="hover:bg-slate-50 transition">
                                            <td className="px-4 py-3 font-mono font-bold">
                                                <Link href={`/sales/${so.id}`} className="text-[#1E6CB6] hover:underline">
                                                    {so.order_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 font-mono text-slate-600">{formatDate(so.date)}</td>
                                            <td className="px-4 py-3 text-slate-700">{so.branch?.name || '—'}</td>
                                            <td className="px-4 py-3 text-left font-mono font-bold">{formatCurrency(so.total_amount)}</td>
                                            <td className="px-4 py-3 text-left font-mono text-emerald-700">{formatCurrency(so.paid_amount)}</td>
                                            <td className="px-4 py-3 text-center"><PaymentBadge status={so.payment_status} /></td>
                                            <td className="px-4 py-3 text-center"><StatusBadge status={so.status} /></td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {activeTab === 'payments' && (
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <h3 className="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100">سجل مدفوعات العميل</h3>
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm text-slate-700">
                            <thead className="bg-slate-50 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">الفاتورة</th>
                                    <th className="px-4 py-3">وسيلة الدفع</th>
                                    <th className="px-4 py-3">المرجع</th>
                                    <th className="px-4 py-3 text-left">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {payments.length === 0 ? (
                                    <tr>
                                        <td colSpan="5" className="px-4 py-8 text-center text-slate-400 font-bold">
                                            لا توجد دفعات مسجلة لهذا العميل.
                                        </td>
                                    </tr>
                                ) : (
                                    payments.map((p) => (
                                        <tr key={p.id} className="hover:bg-slate-50 transition">
                                            <td className="px-4 py-3 font-mono text-slate-600">{formatDate(p.date)}</td>
                                            <td className="px-4 py-3 font-mono font-bold">
                                                {p.sale_order ? (
                                                    <Link href={`/sales/${p.sale_order.id}`} className="text-[#1E6CB6] hover:underline">
                                                        {p.sale_order.order_number}
                                                    </Link>
                                                ) : '—'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-700">{p.payment_method?.name || '—'}</td>
                                            <td className="px-4 py-3 font-mono text-slate-500">{p.reference || '—'}</td>
                                            <td className="px-4 py-3 text-left font-mono font-bold text-emerald-700">{formatCurrency(p.amount)}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {activeTab === 'returns' && (
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <h3 className="text-base font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100">مرتجعات المبيعات</h3>
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-sm text-slate-700">
                            <thead className="bg-slate-50 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-4 py-3">رقم المرتجع</th>
                                    <th className="px-4 py-3">التاريخ</th>
                                    <th className="px-4 py-3">الفاتورة الأصلية</th>
                                    <th className="px-4 py-3">طريقة الاسترداد</th>
                                    <th className="px-4 py-3 text-left">المبلغ</th>
                                    <th className="px-4 py-3 text-center">الحالة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {saleReturns.length === 0 ? (
                                    <tr>
                                        <td colSpan="6" className="px-4 py-8 text-center text-slate-400 font-bold">
                                            لا توجد مرتجعات مسجلة لهذا العميل.
                                        </td>
                                    </tr>
                                ) : (
                                    saleReturns.map((sr) => (
                                        <tr key={sr.id} className="hover:bg-slate-50 transition">
                                            <td className="px-4 py-3 font-mono font-bold">
                                                <Link href={`/sales/returns/${sr.id}`} className="text-[#1E6CB6] hover:underline">
                                                    {sr.return_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 font-mono text-slate-600">{formatDate(sr.date)}</td>
                                            <td className="px-4 py-3 font-mono text-slate-600">
                                                {sr.original_sale ? (
                                                    <Link href={`/sales/${sr.original_sale.id}`} className="text-[#1E6CB6] hover:underline">
                                                        {sr.original_sale.order_number}
                                                    </Link>
                                                ) : '—'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-700">{sr.refund_method === 'cash' ? 'استرداد نقدي' : 'رصيد للعميل'}</td>
                                            <td className="px-4 py-3 text-left font-mono font-bold">{formatCurrency(sr.total_amount)}</td>
                                            <td className="px-4 py-3 text-center"><StatusBadge status={sr.status} /></td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
