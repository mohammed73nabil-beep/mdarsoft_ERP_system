import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import FilterPanel, { FilterInput, FilterSelect, FilterDate } from '@/Components/Sales/FilterPanel';
import RowActionsMenu from '@/Components/Sales/RowActionsMenu';
import Pagination from '@/Components/Sales/Pagination';
import { StatusBadge, PaymentBadge, ShipmentBadge } from '@/Components/Sales/StatusBadge';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    ShoppingCart,
    Plus,
    Monitor,
    Clock,
    DollarSign,
    CornerUpLeft,
    CheckCircle2,
    Calendar,
    Building2,
    Filter,
    ChevronDown,
    ChevronUp,
} from 'lucide-react';

/**
 * Screen 4: قائمة نقطة البيع (POS Invoices List)
 * مطابقة للمرجع الحرفي docs/screens/sales.md — الشاشة رقم 4 (18 عموداً مرجعياً وصف الإجماليات)
 */
export default function PosInvoicesList({
    sales,
    filters = {},
    totals = {},
    branches = [],
    warehouses = [],
    customers = [],
}) {
    const hasActiveFilters = Boolean(
        filters.search || filters.branch_id || filters.warehouse_id ||
        filters.contact_id || filters.payment_status || filters.date_from || filters.date_to
    );
    const [showFilters, setShowFilters] = useState(false);

    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [perPage, setPerPage] = useState(Number(filters.per_page || sales?.per_page || 15));

    // أعمدة الجدول الـ 18 المرجعية
    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'date', label: 'التاريخ', visible: true, accessor: s => formatDate(s.date) },
        { key: 'order_number', label: 'الفاتورة رقم', visible: true, accessor: s => s.order_number },
        { key: 'customer', label: 'اسم العميل', visible: true, accessor: s => s.contact?.name || 'عميل نقدي عام', summaryValue: 'المجموع:' },
        { key: 'phone', label: 'رقم الاتصال', visible: true, accessor: s => s.contact?.phone || '—' },
        { key: 'branch', label: 'الفرع', visible: true, accessor: s => s.branch?.name || '—' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, accessor: s => ({ paid: 'مدفوع', partial: 'مدفوع جزئياً', unpaid: 'غير مدفوع', due: 'غير مدفوع' }[String(s.payment_status || '').toLowerCase()] || '—') },
        { key: 'payment_method', label: 'طريقة الدفع', visible: true, accessor: s => s.payments?.map(p => p.payment_method?.name).filter(Boolean).join(', ') || '—' },
        { key: 'total_amount', label: 'الإجمالي', visible: true, accessor: s => formatCurrency(s.total_amount), summaryValue: formatCurrency(totals.total_amount || 0) },
        { key: 'paid_amount', label: 'المدفوع', visible: true, accessor: s => formatCurrency(s.paid_amount), summaryValue: formatCurrency(totals.paid_amount || 0) },
        { key: 'due_amount', label: 'بيع مستحق', visible: true, accessor: s => formatCurrency(Math.max(0, Number(s.total_amount || 0) - Number(s.paid_amount || 0))), summaryValue: formatCurrency(totals.due_amount || 0) },
        { key: 'returns_due', label: 'مرتجعات البيع المستحقة', visible: true, accessor: s => formatCurrency(s.returns?.reduce((acc, r) => acc + Number(r.total_amount || 0), 0) || 0) },
        { key: 'shipping_status', label: 'حالة الشحن', visible: true, accessor: s => s.shipments?.[0]?.status || '—' },
        { key: 'items_count', label: 'مجموع العناصر', visible: true, accessor: s => s.lines_count || s.lines?.length || 0 },
        { key: 'added_by', label: 'أضيفت بواسطة', visible: true, accessor: s => s.user?.name || '—' },
        { key: 'notes', label: 'ملاحظة البيع', visible: false, accessor: s => s.notes || '—' },
        { key: 'staff_notes', label: 'ملاحظة الموظفين', visible: false, accessor: s => s.staff_notes || '—' },
        { key: 'shipping_details', label: 'تفاصيل الشحن', visible: false, accessor: s => s.shipping_address || '—' },
    ]);

    const isColVisible = (key) => {
        const col = columns.find(c => c.key === key);
        return col ? col.visible !== false : true;
    };

    const handleToggleColumn = (key) => {
        setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));
    };

    const applyFilters = (override = {}) => {
        const params = {
            search,
            branch_id: branchId,
            warehouse_id: warehouseId,
            contact_id: contactId,
            payment_status: paymentStatus,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: perPage,
            ...override,
        };
        Object.keys(params).forEach(k => {
            if (!params[k]) delete params[k];
        });
        router.get('/sales/pos-list', params, { preserveState: true, replace: true });
    };

    const handleResetFilters = () => {
        setSearch('');
        setBranchId('');
        setWarehouseId('');
        setContactId('');
        setPaymentStatus('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/pos-list', {}, { preserveState: true, replace: true });
    };

    const handleExport = (format) => {
        const params = new URLSearchParams(window.location.search);
        params.set('export', format);
        window.location.href = `/sales/pos-list?${params.toString()}`;
    };

    const salesList = sales?.data || [];

    return (
        <AppLayout title="قائمة نقطة البيع">
            <Head title="قائمة نقطة البيع - فواتير الكاشير" />

            <div className="space-y-6">
                {/* Header & Tabs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">قائمة نقطة البيع</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 text-[var(--color-action)] flex items-center justify-center border border-blue-100 shadow-2xs">
                                <Monitor className="w-5 h-5" />
                            </div>
                            <span>قائمة نقطة البيع</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-1">
                            سجل فواتير المبيعات الصادرة من واجهة نقطة البيع (POS) وإدارتها
                        </p>
                    </div>

                    <div className="flex items-center gap-3">
                        {/* Tab Switcher: POS Invoices vs POS Sessions */}
                        <div className="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                            <span className="px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-[var(--color-action)] shadow-2xs">
                                فواتير الكاشير
                            </span>
                            <Link
                                href="/sales/pos-sessions"
                                className="px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 hover:text-slate-900 transition"
                            >
                                جلسات الكاشير
                            </Link>
                        </div>

                        {/* + Add POS Sale Button */}
                        <Link
                            href="/sales/pos"
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white rounded-xl shadow-2xs transition"
                            style={{ background: 'var(--color-action)' }}
                            aria-label="فتح واجهة الكاشير التفاعلية"
                            title="نقطة بيع جديدة"
                        >
                            <Plus className="w-4 h-4" />
                            <span>+ إضافة</span>
                        </Link>
                    </div>
                </div>

                {/* Filter Trigger & Toolbar Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl border transition"
                            style={showFilters ? {
                                background: 'var(--color-action)',
                                color: '#FFFFFF',
                                borderColor: 'var(--color-action)',
                            } : {
                                background: '#FFFFFF',
                                color: 'var(--color-text-primary)',
                                borderColor: 'var(--color-border)',
                            }}
                            aria-label="تبديل شريط التصفية"
                        >
                            <Filter className="w-4 h-4" />
                            <span>التصفية المتقدمة</span>
                            {showFilters ? <ChevronUp className="w-4 h-4" /> : <ChevronDown className="w-4 h-4" />}
                            {hasActiveFilters && (
                                <span className="w-2 h-2 rounded-full bg-amber-400 inline-block" />
                            )}
                        </button>

                        <DataTableToolbar
                            title="قائمة فواتير نقطة البيع (POS)"
                            filename="pos_invoices"
                            columns={columns}
                            onToggleColumn={handleToggleColumn}
                            rows={sales?.data || []}
                            perPage={perPage}
                            onPerPageChange={(n) => {
                                setPerPage(n);
                                applyFilters({ per_page: n });
                            }}
                        />
                    </div>

                    {/* Filter Panel */}
                    <FilterPanel
                        isOpen={showFilters}
                        onReset={handleResetFilters}
                        onApply={() => applyFilters()}
                    >
                        <FilterInput
                            label="بحث شامل"
                            value={search}
                            onChange={setSearch}
                            placeholder="الفاتورة، العميل، الهاتف..."
                        />
                        {branches.length > 1 && (
                            <FilterSelect
                                label="الفرع"
                                value={branchId}
                                onChange={setBranchId}
                                options={branches.map(b => ({ value: b.id, label: b.name }))}
                            />
                        )}
                        <FilterSelect
                            label="المستودع"
                            value={warehouseId}
                            onChange={setWarehouseId}
                            options={warehouses.map(w => ({ value: w.id, label: w.name }))}
                        />
                        <FilterSelect
                            label="العميل"
                            value={contactId}
                            onChange={setContactId}
                            options={customers.map(c => ({ value: c.id, label: `${c.name} ${c.phone ? `(${c.phone})` : ''}` }))}
                        />
                        <FilterSelect
                            label="حالة الدفع"
                            value={paymentStatus}
                            onChange={setPaymentStatus}
                            options={[
                                { value: 'paid', label: 'مدفوع' },
                                { value: 'partial', label: 'مدفوع جزئياً' },
                                { value: 'unpaid', label: 'مستحق (غير مدفوع)' },
                            ]}
                        />
                        <FilterDate
                            label="من تاريخ"
                            value={dateFrom}
                            onChange={setDateFrom}
                        />
                        <FilterDate
                            label="إلى تاريخ"
                            value={dateTo}
                            onChange={setDateTo}
                        />
                    </FilterPanel>
                </div>

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse text-[11px] print:text-[10.5px]">
                            <thead>
                                <tr className="border-b border-blue-200 bg-blue-50 text-blue-900 font-bold print:bg-blue-100">
                                    {isColVisible('actions') && <th className="px-[5px] py-[6px] w-16 text-center">خيار</th>}
                                    {isColVisible('date') && <th className="px-[5px] py-[6px] whitespace-nowrap">التاريخ</th>}
                                    {isColVisible('order_number') && <th className="px-[5px] py-[6px] whitespace-nowrap">الفاتورة رقم</th>}
                                    {isColVisible('customer') && <th className="px-[5px] py-[6px]">اسم العميل</th>}
                                    {isColVisible('phone') && <th className="px-[5px] py-[6px] whitespace-nowrap">رقم الاتصال</th>}
                                    {isColVisible('branch') && <th className="px-[5px] py-[6px]">الفرع</th>}
                                    {isColVisible('payment_status') && <th className="px-[5px] py-[6px] whitespace-nowrap">حالة الدفع</th>}
                                    {isColVisible('payment_method') && <th className="px-[5px] py-[6px] whitespace-nowrap">طريقة الدفع</th>}
                                    {isColVisible('total_amount') && <th className="px-[5px] py-[6px] text-left whitespace-nowrap">الإجمالي</th>}
                                    {isColVisible('paid_amount') && <th className="px-[5px] py-[6px] text-left whitespace-nowrap">المدفوع</th>}
                                    {isColVisible('due_amount') && <th className="px-[5px] py-[6px] text-left whitespace-nowrap">بيع مستحق</th>}
                                    {isColVisible('returns_due') && <th className="px-[5px] py-[6px] text-left whitespace-nowrap">مرتجعات البيع المستحقة</th>}
                                    {isColVisible('shipping_status') && <th className="px-[5px] py-[6px] whitespace-nowrap">حالة الشحن</th>}
                                    {isColVisible('items_count') && <th className="px-[5px] py-[6px] text-center whitespace-nowrap">مجموع العناصر</th>}
                                    {isColVisible('added_by') && <th className="px-[5px] py-[6px] whitespace-nowrap">أضيفت بواسطة</th>}
                                    {isColVisible('notes') && <th className="px-[5px] py-[6px]">ملاحظة البيع</th>}
                                    {isColVisible('staff_notes') && <th className="px-[5px] py-[6px]">ملاحظة الموظفين</th>}
                                    {isColVisible('shipping_details') && <th className="px-[5px] py-[6px]">تفاصيل الشحن</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {salesList.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible).length} className="px-4 py-12 text-center text-slate-400">
                                            <Monitor className="w-10 h-10 mx-auto mb-2 text-slate-300" strokeWidth={1.5} />
                                            <p className="font-semibold text-sm text-slate-600">لا توجد فواتير نقطة بيع مطابقة</p>
                                            <p className="text-xs text-slate-400 mt-1">ابدأ بإنشاء عمليات بيع عبر شاشة الكاشير التفاعلية</p>
                                        </td>
                                    </tr>
                                ) : (
                                    salesList.map((sale) => {
                                        const returnTotal = sale.returns?.reduce((acc, r) => acc + Number(r.total_amount || 0), 0) || 0;
                                        const dueAmount = Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0));
                                        return (
                                            <tr key={sale.id} className="hover:bg-slate-50/70 transition">
                                                {/* 1. خيار */}
                                                {isColVisible('actions') && (
                                                    <td className="px-[5px] py-[6px] text-center">
                                                        <RowActionsMenu
                                                            sale={sale}
                                                            onAddPayment={() => {}}
                                                            onShowPayments={() => {}}
                                                        />
                                                    </td>
                                                )}

                                                {/* 2. التاريخ */}
                                                {isColVisible('date') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap font-mono tabular-nums text-slate-700" dir="ltr">
                                                        {formatDate(sale.date)}
                                                    </td>
                                                )}

                                                {/* 3. الفاتورة رقم */}
                                                {isColVisible('order_number') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap">
                                                        <Link
                                                            href={`/sales/${sale.id}`}
                                                            className="font-mono font-bold tabular-nums whitespace-nowrap text-[var(--color-action)] hover:underline"
                                                        >
                                                            {sale.order_number}
                                                        </Link>
                                                    </td>
                                                )}

                                                {/* 4. اسم العميل */}
                                                {isColVisible('customer') && (
                                                    <td className="px-[5px] py-[6px] font-medium text-slate-900">
                                                        {sale.contact?.name || 'عميل نقدي عام'}
                                                    </td>
                                                )}

                                                {/* 5. رقم الاتصال */}
                                                {isColVisible('phone') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap font-mono text-slate-600" dir="ltr">
                                                        {sale.contact?.phone || '-'}
                                                    </td>
                                                )}

                                                {/* 6. الفرع */}
                                                {isColVisible('branch') && (
                                                    <td className="px-[5px] py-[6px] text-slate-700">
                                                        {sale.branch?.name || '-'}
                                                    </td>
                                                )}

                                                {/* 7. حالة الدفع */}
                                                {isColVisible('payment_status') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap">
                                                        <PaymentBadge status={sale.payment_status} />
                                                    </td>
                                                )}

                                                {/* 8. طريقة الدفع */}
                                                {isColVisible('payment_method') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap text-slate-700">
                                                        {sale.payments?.map(p => p.payment_method?.name).filter(Boolean).join(', ') || '-'}
                                                    </td>
                                                )}

                                                {/* 9. الإجمالي */}
                                                {isColVisible('total_amount') && (
                                                    <td className="px-[5px] py-[6px] text-left font-mono font-bold tabular-nums whitespace-nowrap text-slate-900" dir="ltr">
                                                        {formatCurrency(sale.total_amount)}
                                                    </td>
                                                )}

                                                {/* 10. المدفوع */}
                                                {isColVisible('paid_amount') && (
                                                    <td className="px-[5px] py-[6px] text-left font-mono tabular-nums whitespace-nowrap text-emerald-700" dir="ltr">
                                                        {formatCurrency(sale.paid_amount)}
                                                    </td>
                                                )}

                                                {/* 11. بيع مستحق */}
                                                {isColVisible('due_amount') && (
                                                    <td className="px-[5px] py-[6px] text-left font-mono font-bold tabular-nums whitespace-nowrap text-rose-700" dir="ltr">
                                                        {formatCurrency(dueAmount)}
                                                    </td>
                                                )}

                                                {/* 12. مرتجعات البيع المستحقة */}
                                                {isColVisible('returns_due') && (
                                                    <td className="px-[5px] py-[6px] text-left font-mono tabular-nums whitespace-nowrap text-amber-700" dir="ltr">
                                                        {formatCurrency(returnTotal)}
                                                    </td>
                                                )}

                                                {/* 13. حالة الشحن */}
                                                {isColVisible('shipping_status') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap">
                                                        {sale.shipments?.[0]?.status ? (
                                                            <ShipmentBadge status={sale.shipments[0].status} />
                                                        ) : (
                                                            <span className="text-slate-400">-</span>
                                                        )}
                                                    </td>
                                                )}

                                                {/* 14. مجموع العناصر */}
                                                {isColVisible('items_count') && (
                                                    <td className="px-[5px] py-[6px] text-center font-mono text-slate-700">
                                                        {sale.lines_count || sale.lines?.length || 0}
                                                    </td>
                                                )}

                                                {/* 15. أضيفت بواسطة */}
                                                {isColVisible('added_by') && (
                                                    <td className="px-[5px] py-[6px] whitespace-nowrap text-slate-600">
                                                        {sale.user?.name || '-'}
                                                    </td>
                                                )}

                                                {/* 16. ملاحظة البيع */}
                                                {isColVisible('notes') && (
                                                    <td className="px-[5px] py-[6px] text-slate-600 truncate max-w-xs">
                                                        {sale.notes || '-'}
                                                    </td>
                                                )}

                                                {/* 17. ملاحظة الموظفين */}
                                                {isColVisible('staff_notes') && (
                                                    <td className="px-[5px] py-[6px] text-slate-600 truncate max-w-xs">
                                                        {sale.staff_notes || '-'}
                                                    </td>
                                                )}

                                                {/* 18. تفاصيل الشحن */}
                                                {isColVisible('shipping_details') && (
                                                    <td className="px-[5px] py-[6px] text-slate-600 truncate max-w-xs">
                                                        {sale.shipping_address || '-'}
                                                    </td>
                                                )}
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                            {/* صف الإجمالي السفلي كما في المرجع حرفياً */}
                            <tfoot className="border-t-2 border-slate-300 bg-slate-100/80 font-bold text-slate-900">
                                <tr>
                                    <td colSpan={columns.filter(c => ['actions', 'date', 'order_number', 'customer', 'phone', 'branch', 'payment_status', 'payment_method'].includes(c.key) && c.visible).length} className="px-[5px] py-[6px] text-right">
                                        <span>المجموع:</span>
                                    </td>
                                    {isColVisible('total_amount') && (
                                        <td className="px-[5px] py-[6px] text-left font-mono font-bold tabular-nums whitespace-nowrap" dir="ltr">
                                            {formatCurrency(totals.total_amount || 0)}
                                        </td>
                                    )}
                                    {isColVisible('paid_amount') && (
                                        <td className="px-[5px] py-[6px] text-left font-mono tabular-nums whitespace-nowrap text-emerald-700" dir="ltr">
                                            {formatCurrency(totals.paid_amount || 0)}
                                        </td>
                                    )}
                                    {isColVisible('due_amount') && (
                                        <td className="px-[5px] py-[6px] text-left font-mono tabular-nums whitespace-nowrap text-rose-700" dir="ltr">
                                            {formatCurrency(totals.due_amount || 0)}
                                        </td>
                                    )}
                                    {isColVisible('returns_due') && (
                                        <td className="px-[5px] py-[6px] text-left font-mono tabular-nums whitespace-nowrap text-amber-700" dir="ltr">
                                            {formatCurrency(totals.returns_due || 0)}
                                        </td>
                                    )}
                                    <td colSpan={columns.filter(c => ['shipping_status', 'items_count', 'added_by', 'notes', 'staff_notes', 'shipping_details'].includes(c.key) && c.visible).length}></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {/* Pagination */}
                    {sales?.links && (
                        <div className="p-4 border-t border-slate-200">
                            <Pagination links={sales.links} />
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}

