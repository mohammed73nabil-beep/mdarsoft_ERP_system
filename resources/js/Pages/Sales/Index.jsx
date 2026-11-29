import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import PageHeader from '@/Components/Sales/PageHeader';
import SummaryCards from '@/Components/Sales/SummaryCards';
import { StatusBadge, PaymentBadge, ShipmentBadge } from '@/Components/Sales/StatusBadge';
import FilterPanel, { FilterInput, FilterSelect, FilterDate } from '@/Components/Sales/FilterPanel';
import RowActionsMenu from '@/Components/Sales/RowActionsMenu';
import ModalShell from '@/Components/Sales/ModalShell';
import Pagination from '@/Components/Sales/Pagination';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    ShoppingCart,
    Plus,
    DollarSign,
    Clock,
    CheckCircle2,
    FileText,
    CornerUpLeft,
    Filter,
} from 'lucide-react';

export default function SaleIndex({
    sales,
    filters = {},
    metrics = {},
    branches = [],
    warehouses = [],
    customers = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    shippingCompanies = [],
}) {
    // حالة طي/فتح شريط التصفية المتقدمة (زر التصفية)
    const hasActiveFilters = Boolean(
        filters.search || filters.branch_id || filters.warehouse_id ||
        filters.contact_id || filters.status || filters.payment_status ||
        filters.date_from || filters.date_to
    );
    const [showFilters, setShowFilters] = useState(hasActiveFilters);

    // حالة قيم الفلاتر
    const [search, setSearch] = useState(filters.search || '');
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [contactId, setContactId] = useState(filters.contact_id || '');
    const [status, setStatus] = useState(filters.status || '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');
    const [perPage, setPerPage] = useState(Number(filters.per_page || sales.per_page || 15));

    // نافذة سداد دفعة جديدة السريعة
    const [paymentModalOpen, setPaymentModalOpen] = useState(false);
    const [selectedSaleForPayment, setSelectedSaleForPayment] = useState(null);
    const paymentForm = useForm({
        date: new Date().toISOString().split('T')[0],
        amount: 0,
        payment_method_id: paymentMethods[0]?.id || '',
        treasury_id: treasuries[0]?.id || '',
        bank_account_id: bankAccounts[0]?.id || '',
        reference: '',
        notes: '',
    });

    // نافذة إنشاء شحنة فعلية لفاتورة
    const [shipmentModalOpen, setShipmentModalOpen] = useState(false);
    const [selectedSaleForShipment, setSelectedSaleForShipment] = useState(null);
    const shipmentForm = useForm({
        sale_order_id: '',
        shipping_company_id: shippingCompanies[0]?.id || '',
        tracking_number: '',
        shipping_cost: '0',
        status: 'pending',
        notes: '',
    });

    // قائمة الأعمدة الـ 21 حرفياً:
    // الأعمدة الافتراضية الظاهرة: أول 12 عموداً + "بيع مستحق" + "حالة الشحن" (المجموع 14 عموداً)
    // الأعمدة المخفية افتراضياً: الـ 7 أعمدة الباقية (مرتجعات مستحقة، أضيفت بواسطة، مجموع العناصر، شركة الشحن، ملاحظة البيع، ملاحظة الموظفين، تفاصيل الشحن)
    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true, align: 'right' },
        { key: 'date', label: 'التاريخ', visible: true, align: 'right', accessor: s => s.date },
        { key: 'order_number', label: 'الفاتورة رقم', visible: true, align: 'right', accessor: s => s.order_number },
        { key: 'customer', label: 'اسم العميل', visible: true, align: 'right', accessor: s => s.contact?.name || 'عميل نقدي' },
        { key: 'contact_phone', label: 'رقم الاتصال', visible: true, align: 'right', accessor: s => s.contact?.phone || '-' },
        { key: 'branch', label: 'الفرع', visible: true, align: 'right', accessor: s => s.branch?.name || '-' },
        { key: 'payment_status', label: 'حالة الدفع', visible: true, align: 'center', accessor: s => s.payment_status },
        { key: 'payment_methods', label: 'طريقة الدفع', visible: true, align: 'right', accessor: s => s.payments?.map(p => p.payment_method?.name).filter(Boolean).join(', ') || 'نقدي' },
        { key: 'subtotal', label: 'الإجمالي قبل الضريبة', visible: true, align: 'left', accessor: s => Number(s.subtotal || s.total_amount || 0).toFixed(2) },
        { key: 'tax_amount', label: 'إجمالي الضريبة', visible: true, align: 'left', accessor: s => Number(s.tax_amount || 0).toFixed(2) },
        { key: 'discount_amount', label: 'الخصم', visible: true, align: 'left', accessor: s => Number(s.discount_amount || 0).toFixed(2) },
        { key: 'total_amount', label: 'الإجمالي', visible: true, align: 'left', accessor: s => Number(s.total_amount || 0).toFixed(2) },
        { key: 'due_amount', label: 'بيع مستحق', visible: true, align: 'left', accessor: s => Math.max(0, Number(s.total_amount || 0) - Number(s.paid_amount || 0)).toFixed(2) },
        { key: 'shipment_status', label: 'حالة الشحن', visible: true, align: 'center', accessor: s => s.shipments?.[0]?.status || 'لا يوجد' },
        // الأعمدة الثانوية المخفية افتراضياً
        { key: 'return_amount', label: 'مرتجعات البيع المستحقة', visible: false, align: 'left', accessor: s => (s.returns?.reduce((acc, r) => acc + Number(r.total_amount || 0), 0) || 0).toFixed(2) },
        { key: 'created_by', label: 'أضيفت بواسطة', visible: false, align: 'right', accessor: s => s.user?.name || '-' },
        { key: 'lines_count', label: 'مجموع العناصر', visible: false, align: 'center', accessor: s => s.lines_count ?? 0 },
        { key: 'shipping_company', label: 'شركة الشحن', visible: false, align: 'right', accessor: s => s.shipping_company?.name || '-' },
        { key: 'notes', label: 'ملاحظة البيع', visible: false, align: 'right', accessor: s => s.notes || '-' },
        { key: 'staff_note', label: 'ملاحظة الموظفين', visible: false, align: 'right', accessor: () => '-' },
        { key: 'shipping_details', label: 'تفاصيل الشحن', visible: false, align: 'right', accessor: s => s.shipments?.[0]?.tracking_number || '-' },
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
        router.get(
            '/sales/all',
            { search, branch_id: branchId, warehouse_id: warehouseId, contact_id: contactId, status, payment_status: paymentStatus, date_from: dateFrom, date_to: dateTo, per_page: newPerPage },
            { preserveState: true, only: ['sales', 'filters', 'metrics'] }
        );
    };

    const handleFilter = () => {
        router.get(
            '/sales/all',
            { search, branch_id: branchId, warehouse_id: warehouseId, contact_id: contactId, status, payment_status: paymentStatus, date_from: dateFrom, date_to: dateTo, per_page: perPage },
            { preserveState: true, only: ['sales', 'filters', 'metrics'] }
        );
    };

    const clearFilters = () => {
        setSearch(''); setBranchId(''); setWarehouseId(''); setContactId('');
        setStatus(''); setPaymentStatus(''); setDateFrom(''); setDateTo('');
        router.get('/sales/all', {}, { only: ['sales', 'filters', 'metrics'] });
    };

    // فتح نافذة السداد
    const openRecordPaymentModal = (sale) => {
        const due = Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0));
        setSelectedSaleForPayment(sale);
        paymentForm.setData({
            date: new Date().toISOString().split('T')[0],
            amount: due > 0 ? due : Number(sale.total_amount || 0),
            payment_method_id: paymentMethods[0]?.id || '',
            treasury_id: treasuries[0]?.id || '',
            bank_account_id: bankAccounts[0]?.id || '',
            reference: '',
            notes: '',
        });
        setPaymentModalOpen(true);
    };

    const handlePaymentSubmit = (e) => {
        e.preventDefault();
        if (!selectedSaleForPayment) return;
        paymentForm.post(`/sales/${selectedSaleForPayment.id}/payments`, {
            onSuccess: () => {
                setPaymentModalOpen(false);
                setSelectedSaleForPayment(null);
                paymentForm.reset();
            },
        });
    };

    // فتح نافذة إنشاء الشحنة
    const openShipmentModal = (sale) => {
        setSelectedSaleForShipment(sale);
        shipmentForm.setData({
            sale_order_id: sale.id,
            shipping_company_id: shippingCompanies[0]?.id || '',
            tracking_number: '',
            shipping_cost: '0',
            status: 'pending',
            notes: '',
        });
        setShipmentModalOpen(true);
    };

    const handleShipmentSubmit = (e) => {
        e.preventDefault();
        shipmentForm.post('/sales/shipments', {
            onSuccess: () => {
                setShipmentModalOpen(false);
                setSelectedSaleForShipment(null);
                shipmentForm.reset();
            },
        });
    };

    // بطاقات الملخص — Tokens عبر SummaryCards
    const summaryCards = [
        {
            icon: DollarSign,
            label: 'إجمالي المبيعات',
            value: formatCurrency(metrics.total_sales),
            bgVar: '--color-success-light',
            borderVar: '--color-success-border',
            colorVar: '--color-success',
        },
        {
            icon: CheckCircle2,
            label: 'المبالغ المحصلة',
            value: formatCurrency(metrics.total_paid),
            bgVar: '--color-action-light',
            borderVar: '--color-action-border',
            colorVar: '--color-action',
        },
        {
            icon: Clock,
            label: 'المستحقات الآجلة (المتبقية)',
            value: formatCurrency(metrics.total_unpaid),
            bgVar: '--color-danger-light',
            borderVar: '--color-danger-border',
            colorVar: '--color-danger',
            valueColor: '--color-danger',
        },
        {
            icon: FileText,
            label: 'عدد الفواتير الصادرة',
            value: `${metrics.invoices_count || 0} فاتورة`,
            bgVar: '--color-info-light',
            borderVar: '--color-info-border',
            colorVar: '--color-info',
        },
    ];

    // حساب مجاميع الصفحة الحالية لصف الذيل (Table Totals Row)
    const pageRows = sales.data || [];
    const totals = {
        subtotal: pageRows.reduce((sum, s) => sum + Number(s.subtotal || s.total_amount || 0), 0),
        tax_amount: pageRows.reduce((sum, s) => sum + Number(s.tax_amount || 0), 0),
        discount_amount: pageRows.reduce((sum, s) => sum + Number(s.discount_amount || 0), 0),
        total_amount: pageRows.reduce((sum, s) => sum + Number(s.total_amount || 0), 0),
        return_amount: pageRows.reduce((sum, s) => sum + (s.returns?.reduce((rSum, r) => rSum + Number(r.total_amount || 0), 0) || 0), 0),
        due_amount: pageRows.reduce((sum, s) => sum + Math.max(0, Number(s.total_amount || 0) - Number(s.paid_amount || 0)), 0),
        lines_count: pageRows.reduce((sum, s) => sum + Number(s.lines_count || 0), 0),
    };

    return (
        <AppLayout title="قائمة فواتير المبيعات">
            <Head title="قائمة فواتير المبيعات" />

            {/* رأس الصفحة الموحد */}
            <PageHeader
                title="فواتير ومبيعات العملاء"
                icon={ShoppingCart}
                breadcrumb="المبيعات"
                actions={
                    <>
                        {/* زر التصفية القابل للطي */}
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="inline-flex items-center gap-1.5 px-3 py-2 bg-white text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs hover:bg-slate-50 transition"
                            style={showFilters ? { borderColor: 'var(--color-action)', color: 'var(--color-action)' } : {}}
                        >
                            <Filter className="w-4 h-4" />
                            <span>{showFilters ? 'إخفاء التصفية' : 'التصفية'}</span>
                        </button>

                        <Link
                            href="/sales/returns"
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                        >
                            <CornerUpLeft className="w-4 h-4" style={{ color: 'var(--color-warning)' }} />
                            <span>مرتجع المبيعات</span>
                        </Link>

                        <Link
                            href="/sales/create"
                            className="inline-flex items-center gap-1.5 px-4 py-2 text-white text-xs font-bold rounded-xl shadow-xs transition"
                            style={{ background: 'var(--color-primary)' }}
                            onMouseEnter={e => (e.currentTarget.style.background = 'var(--color-primary-hover)')}
                            onMouseLeave={e => (e.currentTarget.style.background = 'var(--color-primary)')}
                        >
                            <Plus className="w-4 h-4" />
                            <span>إضافة فاتورة بيع</span>
                        </Link>
                    </>
                }
            />

            {/* بطاقات الملخص */}
            <SummaryCards cards={summaryCards} />

            {/* لوحة الفلاتر المشتركة القابلة للطي عبر زر التصفية */}
            {showFilters && (
                <FilterPanel onSubmit={handleFilter} onReset={clearFilters}>
                    <FilterInput
                        label="بحث برقم الفاتورة أو العميل أو الملاحظة"
                        value={search}
                        onChange={e => setSearch(e.target.value)}
                        placeholder="رقم الفاتورة، اسم العميل، ملاحظة..."
                        colSpan="lg:col-span-2"
                    />
                    <FilterSelect label="الفرع" value={branchId} onChange={e => setBranchId(e.target.value)}>
                        <option value="">كل الفروع</option>
                        {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                    </FilterSelect>
                    <FilterSelect label="المستودع" value={warehouseId} onChange={e => setWarehouseId(e.target.value)}>
                        <option value="">كل المستودعات</option>
                        {warehouses.map(w => <option key={w.id} value={w.id}>{w.name}</option>)}
                    </FilterSelect>
                    <FilterSelect label="العميل" value={contactId} onChange={e => setContactId(e.target.value)}>
                        <option value="">كل العملاء</option>
                        {customers.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </FilterSelect>
                    <FilterSelect label="حالة السداد" value={paymentStatus} onChange={e => setPaymentStatus(e.target.value)}>
                        <option value="">كل حالات السداد</option>
                        <option value="paid">مدفوع بالكامل</option>
                        <option value="partial">مدفوع جزئياً</option>
                        <option value="unpaid">غير مدفوع (آجل)</option>
                    </FilterSelect>
                    <FilterSelect label="حالة الفاتورة" value={status} onChange={e => setStatus(e.target.value)}>
                        <option value="">كل الحالات</option>
                        <option value="completed">مكتملة</option>
                        <option value="confirmed">مؤكدة</option>
                        <option value="cancelled">ملغاة</option>
                    </FilterSelect>
                    <FilterDate label="من تاريخ" value={dateFrom} onChange={e => setDateFrom(e.target.value)} />
                    <FilterDate label="إلى تاريخ" value={dateTo} onChange={e => setDateTo(e.target.value)} />
                </FilterPanel>
            )}

            {/* جدول البيانات الـ 21 عموداً */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
                <DataTableToolbar
                    title="قائمة فواتير المبيعات"
                    filename="sales_invoices"
                    columns={columns}
                    onToggleColumn={handleToggleColumn}
                    rows={pageRows}
                    perPage={perPage}
                    onPerPageChange={handlePerPageChange}
                    serverExportUrl="/sales/all"
                />

                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200 whitespace-nowrap">
                            <tr>
                                {isColVisible('actions') && <th className="px-3 py-3 text-right">خيار</th>}
                                {isColVisible('date') && <th className="px-3 py-3">التاريخ</th>}
                                {isColVisible('order_number') && <th className="px-3 py-3">الفاتورة رقم</th>}
                                {isColVisible('customer') && <th className="px-3 py-3">اسم العميل</th>}
                                {isColVisible('contact_phone') && <th className="px-3 py-3">رقم الاتصال</th>}
                                {isColVisible('branch') && <th className="px-3 py-3">الفرع</th>}
                                {isColVisible('payment_status') && <th className="px-3 py-3 text-center">حالة الدفع</th>}
                                {isColVisible('payment_methods') && <th className="px-3 py-3">طريقة الدفع</th>}
                                {isColVisible('subtotal') && <th className="px-3 py-3 text-left">الإجمالي قبل الضريبة</th>}
                                {isColVisible('tax_amount') && <th className="px-3 py-3 text-left">إجمالي الضريبة</th>}
                                {isColVisible('discount_amount') && <th className="px-3 py-3 text-left">الخصم</th>}
                                {isColVisible('total_amount') && <th className="px-3 py-3 text-left">الإجمالي</th>}
                                {isColVisible('due_amount') && <th className="px-3 py-3 text-left">بيع مستحق</th>}
                                {isColVisible('shipment_status') && <th className="px-3 py-3 text-center">حالة الشحن</th>}
                                {isColVisible('return_amount') && <th className="px-3 py-3 text-left">مرتجعات البيع المستحقة</th>}
                                {isColVisible('created_by') && <th className="px-3 py-3">أضيفت بواسطة</th>}
                                {isColVisible('lines_count') && <th className="px-3 py-3 text-center">مجموع العناصر</th>}
                                {isColVisible('shipping_company') && <th className="px-3 py-3">شركة الشحن</th>}
                                {isColVisible('notes') && <th className="px-3 py-3">ملاحظة البيع</th>}
                                {isColVisible('staff_note') && <th className="px-3 py-3">ملاحظة الموظفين</th>}
                                {isColVisible('shipping_details') && <th className="px-3 py-3">تفاصيل الشحن</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 bg-white whitespace-nowrap">
                            {pageRows.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={columns.filter(c => c.visible !== false).length}
                                        className="px-4 py-12 text-center text-slate-500 font-medium"
                                    >
                                        <ShoppingCart className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                        لا توجد فواتير مبيعات مسجلة تطابق معايير البحث.
                                    </td>
                                </tr>
                            ) : (
                                pageRows.map((sale) => {
                                    const paymentMethodNames = sale.payments?.map(p => p.payment_method?.name).filter(Boolean).filter((v, i, a) => a.indexOf(v) === i).join(', ') || 'نقدي';
                                    const returnTotal = sale.returns?.reduce((acc, r) => acc + Number(r.total_amount || 0), 0) || 0;
                                    const dueAmount = Math.max(0, Number(sale.total_amount || 0) - Number(sale.paid_amount || 0));
                                    const latestShipment = sale.shipments?.[0];

                                    return (
                                        <tr key={sale.id} className="hover:bg-slate-50/60 transition">
                                            {/* 1. خيار */}
                                            {isColVisible('actions') && (
                                                <td className="px-3 py-2.5 text-right">
                                                    <RowActionsMenu
                                                        sale={sale}
                                                        onRecordPayment={openRecordPaymentModal}
                                                        onOpenShipment={openShipmentModal}
                                                    />
                                                </td>
                                            )}

                                            {/* 2. التاريخ */}
                                            {isColVisible('date') && (
                                                <td className="px-3 py-2.5 text-slate-600 font-mono" dir="ltr">
                                                    {formatDate(sale.date)}
                                                </td>
                                            )}

                                            {/* 3. الفاتورة رقم */}
                                            {isColVisible('order_number') && (
                                                <td className="px-3 py-2.5 font-bold font-mono">
                                                    <Link
                                                        href={`/sales/${sale.id}`}
                                                        className="hover:underline flex items-center gap-1"
                                                        style={{ color: 'var(--color-action)' }}
                                                    >
                                                        <span>{sale.order_number}</span>
                                                    </Link>
                                                </td>
                                            )}

                                            {/* 4. اسم العميل */}
                                            {isColVisible('customer') && (
                                                <td className="px-3 py-2.5 font-bold text-slate-900">
                                                    {sale.contact?.name || 'عميل نقدي'}
                                                </td>
                                            )}

                                            {/* 5. رقم الاتصال */}
                                            {isColVisible('contact_phone') && (
                                                <td className="px-3 py-2.5 text-slate-600 font-mono" dir="ltr">
                                                    {sale.contact?.phone || '-'}
                                                </td>
                                            )}

                                            {/* 6. الفرع */}
                                            {isColVisible('branch') && (
                                                <td className="px-3 py-2.5 text-slate-700">
                                                    {sale.branch?.name || '-'}
                                                </td>
                                            )}

                                            {/* 7. حالة الدفع */}
                                            {isColVisible('payment_status') && (
                                                <td className="px-3 py-2.5 text-center">
                                                    <PaymentBadge status={sale.payment_status} />
                                                </td>
                                            )}

                                            {/* 8. طريقة الدفع */}
                                            {isColVisible('payment_methods') && (
                                                <td className="px-3 py-2.5 text-slate-600 font-medium">
                                                    {paymentMethodNames}
                                                </td>
                                            )}

                                            {/* 9. الإجمالي قبل الضريبة */}
                                            {isColVisible('subtotal') && (
                                                <td className="px-3 py-2.5 text-left font-mono font-bold text-slate-800" dir="ltr">
                                                    {formatCurrency(sale.subtotal || sale.total_amount)}
                                                </td>
                                            )}

                                            {/* 10. إجمالي الضريبة */}
                                            {isColVisible('tax_amount') && (
                                                <td className="px-3 py-2.5 text-left font-mono text-slate-700" dir="ltr">
                                                    {formatCurrency(sale.tax_amount || 0)}
                                                </td>
                                            )}

                                            {/* 11. الخصم */}
                                            {isColVisible('discount_amount') && (
                                                <td className="px-3 py-2.5 text-left font-mono text-slate-600" dir="ltr">
                                                    {formatCurrency(sale.discount_amount || 0)}
                                                </td>
                                            )}

                                            {/* 12. الإجمالي */}
                                            {isColVisible('total_amount') && (
                                                <td className="px-3 py-2.5 text-left font-mono font-bold text-slate-900" dir="ltr">
                                                    {formatCurrency(sale.total_amount)}
                                                </td>
                                            )}

                                            {/* 13. بيع مستحق (افتراضي ظاهر) */}
                                            {isColVisible('due_amount') && (
                                                <td
                                                    className="px-3 py-2.5 text-left font-mono font-bold"
                                                    dir="ltr"
                                                    style={{ color: dueAmount > 0 ? 'var(--color-danger)' : 'var(--color-success)' }}
                                                >
                                                    {formatCurrency(dueAmount)}
                                                </td>
                                            )}

                                            {/* 14. حالة الشحن (افتراضي ظاهر) */}
                                            {isColVisible('shipment_status') && (
                                                <td className="px-3 py-2.5 text-center">
                                                    <ShipmentBadge status={latestShipment?.status} />
                                                </td>
                                            )}

                                            {/* 15. مرتجعات البيع المستحقة (ثانوي مخفي افتراضياً) */}
                                            {isColVisible('return_amount') && (
                                                <td className="px-3 py-2.5 text-left font-mono" dir="ltr" style={{ color: 'var(--color-warning)' }}>
                                                    {formatCurrency(returnTotal)}
                                                </td>
                                            )}

                                            {/* 16. أضيفت بواسطة */}
                                            {isColVisible('created_by') && (
                                                <td className="px-3 py-2.5 text-slate-600">
                                                    {sale.user?.name || '-'}
                                                </td>
                                            )}

                                            {/* 17. مجموع العناصر */}
                                            {isColVisible('lines_count') && (
                                                <td className="px-3 py-2.5 text-center font-mono font-bold text-slate-800">
                                                    {sale.lines_count ?? 0}
                                                </td>
                                            )}

                                            {/* 18. شركة الشحن */}
                                            {isColVisible('shipping_company') && (
                                                <td className="px-3 py-2.5 text-slate-600">
                                                    {sale.shipping_company?.name || '-'}
                                                </td>
                                            )}

                                            {/* 19. ملاحظة البيع */}
                                            {isColVisible('notes') && (
                                                <td className="px-3 py-2.5 text-slate-500 max-w-xs truncate" title={sale.notes || ''}>
                                                    {sale.notes || '-'}
                                                </td>
                                            )}

                                            {/* 20. ملاحظة الموظفين */}
                                            {isColVisible('staff_note') && (
                                                <td className="px-3 py-2.5 text-slate-400">
                                                    -
                                                </td>
                                            )}

                                            {/* 21. تفاصيل الشحن */}
                                            {isColVisible('shipping_details') && (
                                                <td className="px-3 py-2.5 text-slate-600 font-mono text-xs">
                                                    {latestShipment?.tracking_number || '-'}
                                                </td>
                                            )}
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>

                        {/* صف مجاميع الجدول (Table Totals Row) */}
                        {pageRows.length > 0 && (
                            <tfoot className="bg-slate-100/90 text-slate-900 font-bold border-t-2 border-slate-300 whitespace-nowrap">
                                <tr>
                                    {isColVisible('actions') && <td className="px-3 py-2.5 text-right">المجموع</td>}
                                    {isColVisible('date') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('order_number') && <td className="px-3 py-2.5 text-slate-500 font-normal">{pageRows.length} فواتير</td>}
                                    {isColVisible('customer') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('contact_phone') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('branch') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('payment_status') && <td className="px-3 py-2.5 text-center text-slate-500 font-normal">-</td>}
                                    {isColVisible('payment_methods') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('subtotal') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr">
                                            {formatCurrency(totals.subtotal)}
                                        </td>
                                    )}
                                    {isColVisible('tax_amount') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr">
                                            {formatCurrency(totals.tax_amount)}
                                        </td>
                                    )}
                                    {isColVisible('discount_amount') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr">
                                            {formatCurrency(totals.discount_amount)}
                                        </td>
                                    )}
                                    {isColVisible('total_amount') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr">
                                            {formatCurrency(totals.total_amount)}
                                        </td>
                                    )}
                                    {isColVisible('due_amount') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr" style={{ color: totals.due_amount > 0 ? 'var(--color-danger)' : 'var(--color-success)' }}>
                                            {formatCurrency(totals.due_amount)}
                                        </td>
                                    )}
                                    {isColVisible('shipment_status') && <td className="px-3 py-2.5 text-center text-slate-500 font-normal">-</td>}
                                    {isColVisible('return_amount') && (
                                        <td className="px-3 py-2.5 text-left font-mono font-bold" dir="ltr" style={{ color: 'var(--color-warning)' }}>
                                            {formatCurrency(totals.return_amount)}
                                        </td>
                                    )}
                                    {isColVisible('created_by') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('lines_count') && (
                                        <td className="px-3 py-2.5 text-center font-mono font-bold">
                                            {totals.lines_count}
                                        </td>
                                    )}
                                    {isColVisible('shipping_company') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('notes') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('staff_note') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                    {isColVisible('shipping_details') && <td className="px-3 py-2.5 text-slate-500 font-normal">-</td>}
                                </tr>
                            </tfoot>
                        )}
                    </table>
                </div>

                {/* شريط التنقل بالصفحات */}
                <Pagination paginator={sales} label="فاتورة" />
            </div>

            {/* مودال تسجيل دفعة جديدة السريعة (ModalShell) */}
            <ModalShell
                open={paymentModalOpen}
                onClose={() => setPaymentModalOpen(false)}
                title={`تسجيل دفعة مبيعات — ${selectedSaleForPayment?.order_number || ''}`}
            >
                <form onSubmit={handlePaymentSubmit} className="space-y-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">تاريخ الدفعة</label>
                        <input
                            type="date"
                            value={paymentForm.data.date}
                            onChange={e => paymentForm.setData('date', e.target.value)}
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                            required
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">المبلغ (ر.س)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            value={paymentForm.data.amount}
                            onChange={e => paymentForm.setData('amount', e.target.value)}
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none font-mono font-bold transition"
                            style={{ borderColor: 'var(--color-border)' }}
                            required
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">طريقة الدفع</label>
                        <select
                            value={paymentForm.data.payment_method_id}
                            onChange={e => paymentForm.setData('payment_method_id', e.target.value)}
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                            required
                        >
                            {paymentMethods.map(pm => (
                                <option key={pm.id} value={pm.id}>{pm.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الخزينة (نقدي)</label>
                            <select
                                value={paymentForm.data.treasury_id}
                                onChange={e => paymentForm.setData('treasury_id', e.target.value)}
                                className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                                style={{ borderColor: 'var(--color-border)' }}
                            >
                                <option value="">بدون تحديد</option>
                                {treasuries.map(t => (
                                    <option key={t.id} value={t.id}>{t.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الحساب البنكي (تحويل/شبكة)</label>
                            <select
                                value={paymentForm.data.bank_account_id}
                                onChange={e => paymentForm.setData('bank_account_id', e.target.value)}
                                className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                                style={{ borderColor: 'var(--color-border)' }}
                            >
                                <option value="">بدون تحديد</option>
                                {bankAccounts.map(b => (
                                    <option key={b.id} value={b.id}>{b.bank_name}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">رقم المرجع / العملية</label>
                        <input
                            type="text"
                            value={paymentForm.data.reference}
                            onChange={e => paymentForm.setData('reference', e.target.value)}
                            placeholder="رقم إيصال الشبكة أو الحوالة..."
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">ملاحظات</label>
                        <textarea
                            value={paymentForm.data.notes}
                            onChange={e => paymentForm.setData('notes', e.target.value)}
                            rows={2}
                            placeholder="ملاحظات اختيارية عن الدفعة..."
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                        />
                    </div>

                    <div className="flex items-center justify-end gap-2 pt-3 border-t" style={{ borderColor: 'var(--color-border-light)' }}>
                        <button
                            type="button"
                            onClick={() => setPaymentModalOpen(false)}
                            className="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={paymentForm.processing}
                            className="px-4 py-2 text-xs font-bold text-white rounded-xl shadow-xs transition disabled:opacity-50"
                            style={{ background: 'var(--color-primary)' }}
                        >
                            {paymentForm.processing ? 'جاري التسجيل...' : 'حفظ الدفعة'}
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* مودال إنشاء شحنة جديدة للفاتورة (ModalShell) */}
            <ModalShell
                open={shipmentModalOpen}
                onClose={() => setShipmentModalOpen(false)}
                title={`إنشاء شحنة جديدة — ${selectedSaleForShipment?.order_number || ''}`}
            >
                <form onSubmit={handleShipmentSubmit} className="space-y-4">
                    {shipmentForm.errors.sale_order_id && (
                        <div className="p-3 bg-red-50 border border-red-200 rounded-xl text-xs text-red-600 font-bold">
                            {shipmentForm.errors.sale_order_id}
                        </div>
                    )}

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">شركة الشحن</label>
                        <select
                            value={shipmentForm.data.shipping_company_id}
                            onChange={e => shipmentForm.setData('shipping_company_id', e.target.value)}
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                        >
                            <option value="">توصيل داخلي / بدون شركة</option>
                            {shippingCompanies.map(sc => (
                                <option key={sc.id} value={sc.id}>{sc.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">رقم التتبع (Boleto/Tracking)</label>
                            <input
                                type="text"
                                value={shipmentForm.data.tracking_number}
                                onChange={e => shipmentForm.setData('tracking_number', e.target.value)}
                                placeholder="رقم الشحنة أو البوليصة..."
                                className="w-full px-3 py-2 text-xs border rounded-xl outline-none font-mono transition"
                                style={{ borderColor: 'var(--color-border)' }}
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">تكلفة الشحن (ر.س)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={shipmentForm.data.shipping_cost}
                                onChange={e => shipmentForm.setData('shipping_cost', e.target.value)}
                                className="w-full px-3 py-2 text-xs border rounded-xl outline-none font-mono transition"
                                style={{ borderColor: 'var(--color-border)' }}
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">حالة الشحنة المبدئية</label>
                        <select
                            value={shipmentForm.data.status}
                            onChange={e => shipmentForm.setData('status', e.target.value)}
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                        >
                            <option value="pending">طلب (قيد المعالجة)</option>
                            <option value="packed">معبأة (تم التجهيز)</option>
                            <option value="shipped">شحنها (خرجت للتسليم)</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">ملاحظات الشحنة / شخص التوصيل</label>
                        <textarea
                            value={shipmentForm.data.notes}
                            onChange={e => shipmentForm.setData('notes', e.target.value)}
                            rows={2}
                            placeholder="بيانات المندوب أو العنوان التفصيلي للشحن..."
                            className="w-full px-3 py-2 text-xs border rounded-xl outline-none transition"
                            style={{ borderColor: 'var(--color-border)' }}
                        />
                    </div>

                    <div className="flex items-center justify-end gap-2 pt-3 border-t" style={{ borderColor: 'var(--color-border-light)' }}>
                        <button
                            type="button"
                            onClick={() => setShipmentModalOpen(false)}
                            className="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={shipmentForm.processing}
                            className="px-4 py-2 text-xs font-bold text-white rounded-xl shadow-xs transition disabled:opacity-50"
                            style={{ background: 'var(--color-action)' }}
                        >
                            {shipmentForm.processing ? 'جاري الإنشاء...' : 'إنشاء الشحنة'}
                        </button>
                    </div>
                </form>
            </ModalShell>
        </AppLayout>
    );
}
