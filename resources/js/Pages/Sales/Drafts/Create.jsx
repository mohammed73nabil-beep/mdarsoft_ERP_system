import React, { useState, useMemo } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import ModalShell from '@/Components/Sales/ModalShell';
import SearchableSelect from '@/Components/SearchableSelect';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    FileCode,
    Plus,
    Trash2,
    Save,
    ArrowRight,
    Building2,
    Warehouse,
    Search,
    User,
    Calendar,
    DollarSign,
    Percent,
    CreditCard,
    Paperclip,
    Truck,
    Layers,
    Tag,
} from 'lucide-react';

/**
 * Screen 6: إضافة مسودة (Add Draft)
 * مطابقة حرفية لمرجع docs/screens/sales.md شاشة رقم 6
 */
export default function DraftCreate({
    customers = [],
    branches = [],
    warehouses = [],
    products = [],
    representatives = [],
    costCenters = [],
    taxes = [],
    sellingPriceGroups = [],
    defaultBranchId = null,
}) {
    const [customerList, setCustomerList] = useState(customers);
    const [showQuickCustomerModal, setShowQuickCustomerModal] = useState(false);
    const [quickCustomer, setQuickCustomer] = useState({
        name: '',
        phone: '',
        contact_group_id: '',
    });
    const [quickCustomerLoading, setQuickCustomerLoading] = useState(false);
    const [quickCustomerError, setQuickCustomerError] = useState('');

    const [productSearch, setProductSearch] = useState('');

    const initialLine = {
        product_id: '',
        variation_id: null,
        product_name: '',
        sku: '',
        quantity: 1,
        unit_name: 'قطعة',
        unit_price: 0,
        discount_amount: 0,
        tax_id: '',
        tax_amount: 0,
        tax_rate: 0,
        unit_price_inc_tax: 0,
        total_amount: 0,
        serial_ids: [],
        notes: '',
    };

    const { data, setData, post, processing, errors } = useForm({
        branch_id: defaultBranchId || (branches[0]?.id ?? ''),
        warehouse_id: warehouses[0]?.id ?? '',
        contact_id: '',
        date: new Date().toISOString().split('T')[0],
        representative_id: '',
        cost_center_id: '',
        selling_price_group_id: '',
        shipping_address: '',
        discount_amount: 0,
        tax_amount: 0,
        notes: '',
        payment_term_number: '',
        payment_term_type: 'days',
        lines: [initialLine],
    });

    // Warehouses filtered by branch
    const filteredWarehouses = useMemo(() => {
        return warehouses.filter(
            (w) => !data.branch_id || String(w.branch_id) === String(data.branch_id)
        );
    }, [warehouses, data.branch_id]);

    // Product search suggestions
    const productSuggestions = useMemo(() => {
        if (!productSearch.trim()) return [];
        const term = productSearch.toLowerCase();
        return products.filter(
            (p) =>
                p.name.toLowerCase().includes(term) ||
                (p.sku && p.sku.toLowerCase().includes(term))
        ).slice(0, 8);
    }, [products, productSearch]);

    // Recalculate line
    const recalculateLine = (line) => {
        const qty = Number(line.quantity || 0);
        const price = Number(line.unit_price || 0);
        const discount = Number(line.discount_amount || 0);
        const taxRate = Number(line.tax_rate || 0);

        const taxableBase = Math.max(0, (qty * price) - discount);
        const taxAmount = (taxableBase * taxRate) / 100;
        const total = taxableBase + taxAmount;
        const priceIncTax = price + (price * taxRate) / 100;

        return {
            ...line,
            tax_amount: Number(taxAmount.toFixed(4)),
            unit_price_inc_tax: Number(priceIncTax.toFixed(4)),
            total_amount: Number(total.toFixed(4)),
        };
    };

    const handleSelectProduct = (product, lineIndex = null) => {
        const targetIndex = lineIndex !== null ? lineIndex : (data.lines.length === 1 && !data.lines[0].product_id ? 0 : data.lines.length);
        const price = Number(product.selling_price || 0);
        const tax = taxes.find((t) => t.id === product.tax_id);
        const taxRate = tax ? Number(tax.rate) : 0;

        const updatedLine = recalculateLine({
            product_id: product.id,
            variation_id: null,
            product_name: product.name,
            sku: product.sku || '',
            quantity: 1,
            unit_name: product.unit?.name || 'قطعة',
            unit_price: price,
            discount_amount: 0,
            tax_id: product.tax_id || '',
            tax_amount: 0,
            tax_rate: taxRate,
            unit_price_inc_tax: price,
            total_amount: price,
            notes: '',
        });

        const newLines = [...data.lines];
        newLines[targetIndex] = updatedLine;
        setData('lines', newLines);
        setProductSearch('');
    };

    const handleLineChange = (index, field, value) => {
        const line = { ...data.lines[index], [field]: value };
        if (field === 'tax_id') {
            const tax = taxes.find((t) => String(t.id) === String(value));
            line.tax_rate = tax ? Number(tax.rate) : 0;
        }
        const updated = recalculateLine(line);
        const newLines = [...data.lines];
        newLines[index] = updated;
        setData('lines', newLines);
    };

    const handleSerialToggle = (lineIndex, serialId) => {
        const updatedLines = [...data.lines];
        const line = updatedLines[lineIndex];
        const exists = line.serial_ids?.includes(serialId);
        let newSerials = [];
        if (exists) {
            newSerials = line.serial_ids.filter((id) => id !== serialId);
        } else {
            newSerials = [...(line.serial_ids || []), serialId];
        }
        updatedLines[lineIndex] = {
            ...line,
            serial_ids: newSerials,
            quantity: newSerials.length > 0 ? newSerials.length : line.quantity,
        };
        const recalculated = recalculateLine(updatedLines[lineIndex]);
        updatedLines[lineIndex] = recalculated;
        setData('lines', updatedLines);
    };

    const addLine = () => {
        setData('lines', [...data.lines, { ...initialLine }]);
    };

    const removeLine = (index) => {
        if (data.lines.length === 1) return;
        setData('lines', data.lines.filter((_, i) => i !== index));
    };

    // Totals
    const totalItems = data.lines.filter(l => l.product_id).reduce((sum, l) => sum + Number(l.quantity || 0), 0);
    const subtotal = data.lines.reduce((sum, l) => sum + (Number(l.quantity || 0) * Number(l.unit_price || 0)), 0);
    const linesDiscount = data.lines.reduce((sum, l) => sum + Number(l.discount_amount || 0), 0);
    const linesTax = data.lines.reduce((sum, l) => sum + Number(l.tax_amount || 0), 0);
    const grandTotal = Math.max(0, subtotal - linesDiscount + linesTax - Number(data.discount_amount || 0));

    // Quick customer submit
    const handleQuickCustomerSubmit = async (e) => {
        e.preventDefault();
        setQuickCustomerLoading(true);
        setQuickCustomerError('');

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/contacts/customers', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                },
                body: JSON.stringify({
                    name: quickCustomer.name,
                    phone: quickCustomer.phone,
                    contact_group_id: quickCustomer.contact_group_id || null,
                    type: 'customer',
                }),
            });

            const result = await res.json();
            if (res.ok && result.contact) {
                setCustomerList(prev => [result.contact, ...prev]);
                setData('contact_id', result.contact.id);
                setShowQuickCustomerModal(false);
                setQuickCustomer({ name: '', phone: '', contact_group_id: '' });
            } else {
                setQuickCustomerError(result.message || 'تعذر إضافة العميل.');
            }
        } catch (err) {
            setQuickCustomerError('حدث خطأ أثناء حفظ العميل الجديد.');
        } finally {
            setQuickCustomerLoading(false);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const validLines = data.lines.filter((l) => l.product_id);
        if (validLines.length === 0) {
            alert('يرجى اختيار صنف واحد على الأقل للمسودة.');
            return;
        }

        router.post('/sales/drafts', {
            ...data,
            lines: validLines.map((l) => ({
                product_id: l.product_id,
                variation_id: l.variation_id || null,
                quantity: Number(l.quantity),
                unit_price: Number(l.unit_price),
                discount_amount: Number(l.discount_amount || 0),
                tax_amount: Number(l.tax_amount || 0),
                total_amount: Number(l.total_amount),
                notes: l.notes || null,
            })),
            tax_amount: linesTax,
        });
    };

    return (
        <AppLayout title="إضافة مسودة">
            <Head title="إضافة مسودة - مسودة مبيعات جديدة" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[var(--color-action)] transition">المبيعات</Link>
                            <span>/</span>
                            <Link href="/sales/drafts" className="hover:text-[var(--color-action)] transition">المسودات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">إضافة مسودة</span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center border border-purple-100 shadow-2xs">
                                <FileCode className="w-5 h-5" />
                            </div>
                            <span>إضافة مسودة</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-1">
                            إنشاء مسودة بيع جديدة للاحتفاظ ببنود البيع وتأجيل اعتمادها
                        </p>
                    </div>

                    <Link
                        href="/sales/drafts"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition self-start sm:self-auto"
                        aria-label="العودة لقائمة المسودات"
                        title="العودة"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>العودة لقائمة المسودات</span>
                    </Link>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* General Metadata Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-4">
                        <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <Building2 className="w-4 h-4 text-[var(--color-action)]" />
                            <span>البيانات العامة للمسودة</span>
                        </h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                            {/* Branch */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الفرع *</label>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-bold"
                                    required
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Warehouse */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المستودع *</label>
                                <select
                                    value={data.warehouse_id}
                                    onChange={(e) => setData('warehouse_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition font-bold"
                                    required
                                >
                                    {filteredWarehouses.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Customer + Quick Add Modal */}
                            <div>
                                <div className="flex items-center justify-between mb-1.5">
                                    <label className="text-xs font-bold text-slate-800">العميل</label>
                                    <button
                                        type="button"
                                        onClick={() => setShowQuickCustomerModal(true)}
                                        className="inline-flex items-center gap-1 text-[11px] font-bold text-[var(--color-action)] hover:underline"
                                        aria-label="إضافة عميل سريع"
                                        title="إضافة عميل جديد"
                                    >
                                        <Plus className="w-3 h-3" />
                                        <span>عميل سريع</span>
                                    </button>
                                </div>
                                <SearchableSelect
                                    value={data.contact_id}
                                    onChange={(val) => setData('contact_id', val)}
                                    emptyOptionLabel="عميل نقدي افتراضي"
                                    emptyOptionValue=""
                                    placeholder="اختر العميل..."
                                    searchPlaceholder="ابحث عن العميل بالاسم أو الجوال..."
                                    options={customerList.map((c) => ({
                                        value: c.id,
                                        label: c.name,
                                        subLabel: c.phone || '',
                                        searchText: `${c.name} ${c.phone || ''}`,
                                    }))}
                                />
                            </div>

                            {/* Date */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">تاريخ المسودة *</label>
                                <input
                                    type="date"
                                    value={data.date}
                                    onChange={(e) => setData('date', e.target.value)}
                                    dir="ltr"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    required
                                />
                            </div>

                            {/* Representative */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المندوب / البائع</label>
                                <select
                                    value={data.representative_id}
                                    onChange={(e) => setData('representative_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                >
                                    <option value="">بدون مندوب</option>
                                    {representatives.map((r) => (
                                        <option key={r.id} value={r.id}>{r.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Selling Price Group */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">مجموعة سعر البيع</label>
                                <select
                                    value={data.selling_price_group_id}
                                    onChange={(e) => setData('selling_price_group_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                >
                                    <option value="">السعر الافتراضي</option>
                                    {sellingPriceGroups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.name}</option>
                                    ))}
                                </select>
                            </div>

                            {/* Cost Center */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">مركز التكلفة</label>
                                <select
                                    value={data.cost_center_id}
                                    onChange={(e) => setData('cost_center_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                >
                                    <option value="">بدون مركز تكلفة</option>
                                    {costCenters.map((cc) => (
                                        <option key={cc.id} value={cc.id}>{cc.name} ({cc.code})</option>
                                    ))}
                                </select>
                            </div>

                            {/* Shipping Address */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">عنوان الشحن والتوصيل</label>
                                <input
                                    type="text"
                                    value={data.shipping_address}
                                    onChange={(e) => setData('shipping_address', e.target.value)}
                                    placeholder="أدخل عنوان الشحن والتوصيل..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                />
                            </div>

                            {/* Payment Term */}
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">فترة السداد والائتمان</label>
                                <div className="flex gap-2">
                                    <input
                                        type="number"
                                        min="0"
                                        value={data.payment_term_number}
                                        onChange={(e) => setData('payment_term_number', e.target.value)}
                                        placeholder="المدة"
                                        className="w-1/2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    />
                                    <select
                                        value={data.payment_term_type}
                                        onChange={(e) => setData('payment_term_type', e.target.value)}
                                        className="w-1/2 bg-slate-50 border border-slate-200 rounded-xl px-2 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    >
                                        <option value="days">يوم</option>
                                        <option value="months">أشهر</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Products & Line Items Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-4">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <Layers className="w-4 h-4 text-[var(--color-action)]" />
                                <span>جدول البنود والأصناف</span>
                            </h2>

                            {/* Product Search Bar */}
                            <div className="relative w-full sm:w-80">
                                <div className="relative">
                                    <Search className="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        value={productSearch}
                                        onChange={(e) => setProductSearch(e.target.value)}
                                        placeholder="ابحث باسم المنتج أو الباركود SKU..."
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition"
                                    />
                                </div>
                                {productSuggestions.length > 0 && (
                                    <div className="absolute right-0 left-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-56 overflow-y-auto divide-y divide-slate-100">
                                        {productSuggestions.map((prod) => (
                                            <button
                                                key={prod.id}
                                                type="button"
                                                onClick={() => handleSelectProduct(prod)}
                                                className="w-full text-right p-2.5 text-xs hover:bg-slate-50 transition flex items-center justify-between"
                                            >
                                                <div>
                                                    <span className="font-bold text-slate-800 block">{prod.name}</span>
                                                    <span className="text-[11px] text-slate-400 font-mono">SKU: {prod.sku || '-'}</span>
                                                </div>
                                                <span className="font-bold font-mono text-[var(--color-action)]" dir="ltr">
                                                    {formatCurrency(prod.selling_price)}
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Line Items Table (9 columns matching reference Screen 6) */}
                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200 whitespace-nowrap">
                                    <tr>
                                        <th className="px-3 py-2.5 w-10 text-center">#</th>
                                        <th className="px-3 py-2.5">منتج</th>
                                        <th className="px-3 py-2.5 w-24 text-center">الكمية</th>
                                        <th className="px-3 py-2.5 w-28 text-left">سعر الوحدة</th>
                                        <th className="px-3 py-2.5 w-24 text-left">الخصم</th>
                                        <th className="px-3 py-2.5 w-28">الضريبة</th>
                                        <th className="px-3 py-2.5 w-28 text-left">السعر شامل الضريبة</th>
                                        <th className="px-3 py-2.5 w-32 text-left">المجموع</th>
                                        <th className="px-3 py-2.5 w-10 text-center">x</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 bg-white">
                                    {data.lines.map((line, idx) => (
                                        <tr key={idx} className="hover:bg-slate-50/50 transition">
                                            {/* 1. # */}
                                            <td className="px-3 py-2 text-center font-mono text-slate-400">
                                                {idx + 1}
                                            </td>

                                            {/* 2. منتج */}
                                            <td className="px-3 py-2">
                                                <SearchableSelect
                                                    value={line.product_id}
                                                    onChange={(val) => {
                                                        const p = products.find((prod) => prod.id === Number(val));
                                                        if (p) handleSelectProduct(p, idx);
                                                    }}
                                                    placeholder="-- اختر صنفاً --"
                                                    searchPlaceholder="ابحث بالاسم أو SKU أو الباركود..."
                                                    buttonClassName="rounded-lg px-2.5 py-1.5"
                                                    options={products.map((p) => ({
                                                        value: p.id,
                                                        label: p.name,
                                                        subLabel: [p.sku ? `SKU: ${p.sku}` : '', p.barcode ? `باركود: ${p.barcode}` : ''].filter(Boolean).join(' | '),
                                                        searchText: `${p.name} ${p.sku || ''} ${p.barcode || ''}`,
                                                    }))}
                                                />

                                                {/* Serial Selection for Devices */}
                                                {(() => {
                                                    const selProd = products.find((prod) => prod.id === Number(line.product_id));
                                                    if (selProd?.tracking_type !== 'serial') return null;
                                                    const availableSerials = (selProd.serials || []).filter(
                                                        (s) => !data.warehouse_id || String(s.warehouse_id) === String(data.warehouse_id)
                                                    );
                                                    return (
                                                        <div className="mt-1.5 p-2 bg-slate-50 border border-slate-200 rounded-lg">
                                                            <div className="flex items-center justify-between text-[11px] mb-1">
                                                                <span className="font-bold text-[var(--color-action)]">اختر الأجهزة بالسيريال:</span>
                                                                <span className="font-mono text-slate-600 font-bold">المحدد: {line.serial_ids?.length || 0}</span>
                                                            </div>
                                                            {availableSerials.length === 0 ? (
                                                                <p className="text-[10px] text-rose-500">لا توجد سيريالات متاحة في المستودع المحدد</p>
                                                            ) : (
                                                                <div className="flex flex-wrap gap-1 max-h-20 overflow-y-auto">
                                                                    {availableSerials.map((s) => {
                                                                        const isSelected = line.serial_ids?.includes(s.id);
                                                                        return (
                                                                            <button
                                                                                key={s.id}
                                                                                type="button"
                                                                                onClick={() => handleSerialToggle(idx, s.id)}
                                                                                className={`px-1.5 py-0.5 rounded text-[10px] font-mono border transition ${
                                                                                    isSelected ? 'bg-blue-600 text-white border-blue-600 font-bold' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'
                                                                                }`}
                                                                            >
                                                                                {s.serial_number}
                                                                            </button>
                                                                        );
                                                                    })}
                                                                </div>
                                                            )}
                                                        </div>
                                                    );
                                                })()}
                                            </td>

                                            {/* 3. الكمية */}
                                            <td className="px-3 py-2">
                                                <input
                                                    type="number"
                                                    step="any"
                                                    min="0.001"
                                                    value={line.quantity}
                                                    onChange={(e) => handleLineChange(idx, 'quantity', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-center font-mono font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                    required
                                                />
                                            </td>

                                            {/* 4. سعر الوحدة */}
                                            <td className="px-3 py-2">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={line.unit_price}
                                                    onChange={(e) => handleLineChange(idx, 'unit_price', e.target.value)}
                                                    dir="ltr"
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-left font-mono font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                    required
                                                />
                                            </td>

                                            {/* 5. الخصم */}
                                            <td className="px-3 py-2">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={line.discount_amount}
                                                    onChange={(e) => handleLineChange(idx, 'discount_amount', e.target.value)}
                                                    dir="ltr"
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-left font-mono text-amber-700 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                />
                                            </td>

                                            {/* 6. الضريبة */}
                                            <td className="px-3 py-2">
                                                <select
                                                    value={line.tax_id}
                                                    onChange={(e) => handleLineChange(idx, 'tax_id', e.target.value)}
                                                    className="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                                >
                                                    <option value="">بدون ضريبة</option>
                                                    {taxes.map((t) => (
                                                        <option key={t.id} value={t.id}>{t.name} ({t.rate}%)</option>
                                                    ))}
                                                </select>
                                            </td>

                                            {/* 7. السعر شامل الضريبة */}
                                            <td className="px-3 py-2 text-left font-mono text-slate-700" dir="ltr">
                                                {formatCurrency(line.unit_price_inc_tax)}
                                            </td>

                                            {/* 8. المجموع */}
                                            <td className="px-3 py-2 text-left font-mono font-bold text-emerald-700" dir="ltr">
                                                {formatCurrency(line.total_amount)}
                                            </td>

                                            {/* 9. x */}
                                            <td className="px-3 py-2 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => removeLine(idx)}
                                                    disabled={data.lines.length === 1}
                                                    className="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition disabled:opacity-30"
                                                    aria-label="حذف السطر"
                                                    title="حذف"
                                                >
                                                    <Trash2 className="w-3.5 h-3.5" />
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Add line button */}
                        <div className="pt-2">
                            <button
                                type="button"
                                onClick={addLine}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-[var(--color-action)] bg-blue-50/70 hover:bg-blue-100/70 rounded-xl border border-blue-200 transition"
                            >
                                <Plus className="w-3.5 h-3.5" />
                                <span>إضافة سطر منتج</span>
                            </button>
                        </div>
                    </div>

                    {/* Footer Summary & Notes Card */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs grid grid-cols-1 md:grid-cols-2 gap-6">
                        {/* Notes */}
                        <div className="space-y-3">
                            <label className="text-xs font-bold text-slate-800 block">ملاحظات المسودة</label>
                            <textarea
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                rows={3}
                                placeholder="أي ملاحظات داخلية أو تفاصيل خاصة بمسودة البيع..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[var(--color-action)] transition resize-none"
                            />
                        </div>

                        {/* Summary Bar matching reference: عناصر: 0.00 | المجموع: 0.00 */}
                        <div className="bg-slate-50 border border-slate-200 rounded-xl p-4.5 space-y-2 text-xs self-start">
                            <div className="flex justify-between items-center text-slate-600 font-semibold">
                                <span>عدد العناصر:</span>
                                <span className="font-mono font-bold text-slate-900">{totalItems}</span>
                            </div>
                            <div className="flex justify-between items-center text-slate-600 font-semibold">
                                <span>المجموع قبل الضريبة:</span>
                                <span className="font-mono font-bold text-slate-900" dir="ltr">{formatCurrency(subtotal)}</span>
                            </div>
                            {linesDiscount > 0 && (
                                <div className="flex justify-between items-center text-amber-700 font-semibold">
                                    <span>إجمالي الخصم:</span>
                                    <span className="font-mono font-bold" dir="ltr">-{formatCurrency(linesDiscount)}</span>
                                </div>
                            )}
                            {linesTax > 0 && (
                                <div className="flex justify-between items-center text-slate-600 font-semibold">
                                    <span>إجمالي الضريبة:</span>
                                    <span className="font-mono font-bold text-slate-900" dir="ltr">+{formatCurrency(linesTax)}</span>
                                </div>
                            )}
                            <div className="flex justify-between items-center text-sm font-black text-slate-900 border-t border-slate-200 pt-2.5">
                                <span className="text-emerald-700">المجموع النهائي:</span>
                                <span className="text-emerald-700 font-mono font-black text-base" dir="ltr">
                                    {formatCurrency(grandTotal)}
                                </span>
                            </div>

                            {/* Submit button */}
                            <div className="pt-3">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[var(--color-action)] hover:opacity-90 text-white text-xs font-bold rounded-xl shadow-xs transition disabled:opacity-50"
                                >
                                    <Save className="w-4 h-4" />
                                    <span>{processing ? 'جارِ الحفظ...' : 'حفظ مسودة البيع'}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                {/* Quick Customer Modal */}
                <ModalShell
                    open={showQuickCustomerModal}
                    onClose={() => setShowQuickCustomerModal(false)}
                    title="إضافة عميل سريع"
                >
                    <form onSubmit={handleQuickCustomerSubmit} className="space-y-4 text-xs">
                        {quickCustomerError && (
                            <p className="p-2 bg-rose-50 text-rose-600 rounded-lg font-semibold">{quickCustomerError}</p>
                        )}
                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1 block">اسم العميل *</label>
                            <input
                                type="text"
                                required
                                placeholder="الاسم الكامل للعميل"
                                value={quickCustomer.name}
                                onChange={(e) => setQuickCustomer({ ...quickCustomer, name: e.target.value })}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                            />
                        </div>
                        <div>
                            <label className="text-xs font-bold text-slate-800 mb-1 block">رقم الهاتف</label>
                            <input
                                type="text"
                                placeholder="05XXXXXXXX"
                                value={quickCustomer.phone}
                                onChange={(e) => setQuickCustomer({ ...quickCustomer, phone: e.target.value })}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono focus:bg-white focus:outline-none focus:border-[var(--color-action)]"
                                dir="ltr"
                            />
                        </div>
                        <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setShowQuickCustomerModal(false)}
                                className="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={quickCustomerLoading}
                                className="px-4 py-1.5 rounded-xl bg-[var(--color-action)] text-white text-xs font-bold hover:opacity-90 disabled:opacity-50"
                            >
                                {quickCustomerLoading ? 'جارِ الحفظ...' : 'حفظ واختيار العميل'}
                            </button>
                        </div>
                    </form>
                </ModalShell>
            </div>
        </AppLayout>
    );
}
