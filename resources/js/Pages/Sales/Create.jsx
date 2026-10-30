import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ShoppingCart,
    Plus,
    Trash2,
    Save,
    ArrowRight,
    Building2,
    Warehouse,
    UserCheck,
    Calendar,
    Tag,
    Hash,
    DollarSign,
    CheckCircle2,
    AlertCircle,
    Percent,
} from 'lucide-react';

export default function SaleCreate({
    customers = [],
    branches = [],
    warehouses = [],
    products = [],
    taxes = [],
    paymentMethods = [],
    treasuries = [],
    bankAccounts = [],
    representatives = [],
    discounts = [],
    defaultBranchId = null,
}) {
    const { data, setData, post, processing, errors } = useForm({
        branch_id: defaultBranchId || (branches[0]?.id ?? ''),
        warehouse_id: warehouses[0]?.id ?? '',
        contact_id: '',
        date: new Date().toISOString().split('T')[0],
        representative_id: '',
        discount_id: '',
        discount_type: '',
        discount_value: 0,
        shipping_amount: 0,
        notes: '',
        lines: [
            {
                product_id: '',
                variation_id: '',
                unit_id: '',
                quantity: 1,
                unit_price: 0,
                discount_type: 'fixed',
                discount_value: 0,
                discount_amount: 0,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
                notes: '',
            },
        ],
    });

    const [withPayment, setWithPayment] = useState(false);
    const [initialPayment, setInitialPayment] = useState({
        amount: 0,
        payment_method_id: paymentMethods[0]?.id || '',
        treasury_id: treasuries[0]?.id || '',
        bank_account_id: bankAccounts[0]?.id || '',
        reference_number: '',
        notes: '',
    });

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: '',
                variation_id: '',
                unit_id: '',
                quantity: 1,
                unit_price: 0,
                discount_type: 'fixed',
                discount_value: 0,
                discount_amount: 0,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
                notes: '',
            },
        ]);
    };

    const removeLine = (index) => {
        if (data.lines.length <= 1) return;
        setData(
            'lines',
            data.lines.filter((_, idx) => idx !== index)
        );
    };

    const handleProductChange = (index, productId) => {
        const product = products.find((p) => p.id === Number(productId));
        const updatedLines = [...data.lines];

        if (product) {
            const tax = taxes.find((t) => t.id === product.tax_id);
            const rate = tax ? Number(tax.rate) : 0;
            const price = Number(product.selling_price || 0);
            const qty = 1;
            const subtotal = price * qty;
            const taxAmount = (subtotal * rate) / 100;
            const total = subtotal + taxAmount;

            updatedLines[index] = {
                ...updatedLines[index],
                product_id: product.id,
                unit_id: product.unit_id || '',
                unit_price: price,
                tax_id: product.tax_id || '',
                tax_amount: taxAmount,
                total_amount: total,
                serial_ids: [],
            };
        } else {
            updatedLines[index] = {
                ...updatedLines[index],
                product_id: '',
                unit_id: '',
                unit_price: 0,
                tax_id: '',
                tax_amount: 0,
                total_amount: 0,
                serial_ids: [],
            };
        }

        setData('lines', updatedLines);
    };

    const handleLineChange = (index, field, value) => {
        const updatedLines = [...data.lines];
        updatedLines[index][field] = value;

        const line = updatedLines[index];
        const qty = Number(line.quantity || 0);
        const price = Number(line.unit_price || 0);
        let discount = Number(line.discount_value || 0);

        if (line.discount_type === 'percentage') {
            discount = (price * qty * discount) / 100;
        }

        const subtotal = Math.max(0, price * qty - discount);
        const tax = taxes.find((t) => t.id === Number(line.tax_id));
        const rate = tax ? Number(tax.rate) : 0;
        const taxAmount = (subtotal * rate) / 100;
        const total = subtotal + taxAmount;

        updatedLines[index].discount_amount = discount;
        updatedLines[index].tax_amount = taxAmount;
        updatedLines[index].total_amount = total;

        setData('lines', updatedLines);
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

        updatedLines[lineIndex].serial_ids = newSerials;
        updatedLines[lineIndex].quantity = newSerials.length > 0 ? newSerials.length : 1;

        const qty = updatedLines[lineIndex].quantity;
        const price = Number(line.unit_price || 0);
        const subtotal = price * qty;
        const tax = taxes.find((t) => t.id === Number(line.tax_id));
        const rate = tax ? Number(tax.rate) : 0;
        const taxAmount = (subtotal * rate) / 100;
        const total = subtotal + taxAmount;

        updatedLines[lineIndex].tax_amount = taxAmount;
        updatedLines[lineIndex].total_amount = total;

        setData('lines', updatedLines);
    };

    const linesSubtotal = data.lines.reduce((acc, l) => acc + Number(l.total_amount || 0), 0);
    const linesTaxTotal = data.lines.reduce((acc, l) => acc + Number(l.tax_amount || 0), 0);

    let headerDiscount = Number(data.discount_value || 0);
    if (data.discount_id) {
        const foundDisc = discounts.find((d) => d.id === Number(data.discount_id));
        if (foundDisc) {
            if (foundDisc.type === 'percentage') {
                headerDiscount = (linesSubtotal * Number(foundDisc.value)) / 100;
            } else {
                headerDiscount = Number(foundDisc.value);
            }
        }
    }

    const shipping = Number(data.shipping_amount || 0);
    const grandTotal = Math.max(0, linesSubtotal - headerDiscount + shipping);

    const handleSubmit = (e) => {
        e.preventDefault();

        const payload = {
            ...data,
            initial_payment: withPayment ? initialPayment : null,
        };

        post('/sales', {
            data: payload,
        });
    };

    const filteredWarehouses = warehouses.filter(
        (w) => !data.branch_id || String(w.branch_id) === String(data.branch_id)
    );

    return (
        <AppLayout title="إضافة فاتورة بيع جديدة">
            <Head title="إضافة فاتورة بيع جديدة" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">فاتورة جديدة</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <ShoppingCart className="w-6 h-6 text-[#1E6CB6]" />
                            <span>إنشاء فاتورة مبيعات جديدة</span>
                        </h1>
                    </div>

                    <Link
                        href="/sales/all"
                        className="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>العودة لقائمة المبيعات</span>
                    </Link>
                </div>

                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Basic Info */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                        <h2 className="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <div className="w-2.5 h-2.5 rounded-full bg-[#1E6CB6]"></div>
                            <span>بيانات الفاتورة، الفرع والعميل</span>
                        </h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الفرع *</label>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                                {errors.branch_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.branch_id}</p>}
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المستودع المصدر *</label>
                                <select
                                    value={data.warehouse_id}
                                    onChange={(e) => setData('warehouse_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    {filteredWarehouses.map((w) => (
                                        <option key={w.id} value={w.id}>{w.name}</option>
                                    ))}
                                </select>
                                {errors.warehouse_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.warehouse_id}</p>}
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">العميل</label>
                                <select
                                    value={data.contact_id}
                                    onChange={(e) => setData('contact_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">عميل نقدي (بدون حساب آجل)</option>
                                    {customers.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name} {c.phone ? `(${c.phone})` : ''}</option>
                                    ))}
                                </select>
                                {errors.contact_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.contact_id}</p>}
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">تاريخ الفاتورة *</label>
                                <input
                                    type="date"
                                    value={data.date}
                                    onChange={(e) => setData('date', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition font-mono font-semibold"
                                />
                                {errors.date && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.date}</p>}
                            </div>
                        </div>
                    </div>

                    {/* Line Items */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <div className="w-2.5 h-2.5 rounded-full bg-emerald-600"></div>
                                <span>بنود الفاتورة والمنتجات</span>
                            </h2>

                            <button
                                type="button"
                                onClick={addLine}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl shadow-2xs transition"
                            >
                                <Plus className="w-3.5 h-3.5" />
                                <span>إضافة سطر جديد</span>
                            </button>
                        </div>

                        {errors.lines && <p className="text-rose-600 text-xs font-semibold">{errors.lines}</p>}

                        <div className="space-y-3.5">
                            {data.lines.map((line, idx) => {
                                const selectedProduct = products.find((p) => p.id === Number(line.product_id));
                                const availableSerials = selectedProduct?.serials?.filter(
                                    (s) => String(s.warehouse_id) === String(data.warehouse_id)
                                ) || [];

                                return (
                                    <div key={idx} className="bg-slate-50/80 border border-slate-200 rounded-xl p-4 space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                            {/* Product Select */}
                                            <div className="md:col-span-4">
                                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">المنتج *</label>
                                                <select
                                                    value={line.product_id}
                                                    onChange={(e) => handleProductChange(idx, e.target.value)}
                                                    className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6] transition font-semibold"
                                                >
                                                    <option value="">اختر المنتج...</option>
                                                    {products.map((p) => (
                                                        <option key={p.id} value={p.id}>
                                                            {p.name} {p.sku ? `(${p.sku})` : ''} - سعر: {p.selling_price} ر.س
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>

                                            {/* Quantity */}
                                            <div className="md:col-span-2">
                                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">
                                                    الكمية {selectedProduct?.tracking_type === 'serial' && '(من السيريالات)'}
                                                </label>
                                                <input
                                                    type="number"
                                                    step="any"
                                                    min="1"
                                                    readOnly={selectedProduct?.tracking_type === 'serial'}
                                                    value={line.quantity}
                                                    onChange={(e) => handleLineChange(idx, 'quantity', e.target.value)}
                                                    className={`w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:outline-none focus:border-[#1E6CB6] transition ${
                                                        selectedProduct?.tracking_type === 'serial' ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : ''
                                                    }`}
                                                />
                                            </div>

                                            {/* Unit Price */}
                                            <div className="md:col-span-2">
                                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">سعر البيع (ر.س)</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={line.unit_price}
                                                    onChange={(e) => handleLineChange(idx, 'unit_price', e.target.value)}
                                                    className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:outline-none focus:border-[#1E6CB6] transition"
                                                />
                                            </div>

                                            {/* Line Discount */}
                                            <div className="md:col-span-2">
                                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">خصم السطر</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={line.discount_value}
                                                    onChange={(e) => handleLineChange(idx, 'discount_value', e.target.value)}
                                                    placeholder="0.00"
                                                    className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:outline-none focus:border-[#1E6CB6] transition"
                                                />
                                            </div>

                                            {/* Line Total */}
                                            <div className="md:col-span-1">
                                                <label className="text-xs font-bold text-slate-800 mb-1.5 block">الإجمالي</label>
                                                <span className="block text-xs font-mono font-black text-emerald-700 py-2">
                                                    {Number(line.total_amount || 0).toFixed(2)}
                                                </span>
                                            </div>

                                            {/* Remove Line */}
                                            <div className="md:col-span-1 flex justify-center pb-1">
                                                <button
                                                    type="button"
                                                    onClick={() => removeLine(idx)}
                                                    className="p-1.5 text-rose-500 hover:bg-rose-50 bg-white rounded-lg border border-slate-200 transition"
                                                    title="حذف السطر"
                                                >
                                                    <Trash2 className="w-4 h-4" />
                                                </button>
                                            </div>
                                        </div>

                                        {/* Serial Numbers Selector for Serial Tracked Products */}
                                        {selectedProduct?.tracking_type === 'serial' && (
                                            <div className="pt-2 border-t border-slate-200 bg-white p-3 rounded-xl space-y-2">
                                                <div className="flex items-center justify-between text-xs text-slate-700">
                                                    <span className="font-bold flex items-center gap-1.5 text-[#1E6CB6]">
                                                        <Hash className="w-3.5 h-3.5" />
                                                        <span>تحديد الأجهزة بالسيريال (المتوفر بالمستودع: {availableSerials.length})</span>
                                                    </span>
                                                    <span className="font-bold text-slate-900">تم تحديد: {line.serial_ids?.length || 0} جهاز</span>
                                                </div>

                                                {availableSerials.length === 0 ? (
                                                    <p className="text-rose-600 text-xs font-semibold">
                                                        لا توجد أرقام تسلسلية بحالة متوفرة (in_stock) في هذا المستودع لهذا المنتج.
                                                    </p>
                                                ) : (
                                                    <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 max-h-36 overflow-y-auto pr-1">
                                                        {availableSerials.map((s) => {
                                                            const isSelected = line.serial_ids?.includes(s.id);
                                                            return (
                                                                <button
                                                                    key={s.id}
                                                                    type="button"
                                                                    onClick={() => handleSerialToggle(idx, s.id)}
                                                                    className={`px-2.5 py-1.5 text-xs rounded-lg border text-right transition ${
                                                                        isSelected
                                                                            ? 'bg-blue-50 border-[#1E6CB6] text-[#1E6CB6] font-bold'
                                                                            : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'
                                                                    }`}
                                                                >
                                                                    <div className="font-mono font-bold">{s.serial_number}</div>
                                                                    {s.imei1 && <div className="text-[10px] text-slate-500 font-mono">IMEI: {s.imei1}</div>}
                                                                </button>
                                                            );
                                                        })}
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Discounts, Shipping & Payments */}
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {/* Header Discounts & Shipping */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                            <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-3">
                                <Percent className="w-4 h-4 text-[#1E6CB6]" />
                                <span>الخصومات، الشحن والدفع</span>
                            </h2>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">خصم مخصص من النظام</label>
                                    <select
                                        value={data.discount_id}
                                        onChange={(e) => setData('discount_id', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="">بدون خصم تلقائي</option>
                                        {discounts.map((d) => (
                                            <option key={d.id} value={d.id}>
                                                {d.name} ({d.value} {d.type === 'percentage' ? '%' : 'ر.س'})
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-slate-800 mb-1.5 block">رسوم الشحن والتوصيل</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.shipping_amount}
                                        onChange={(e) => setData('shipping_amount', e.target.value)}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                    />
                                </div>
                            </div>

                            {/* Initial Payment Toggle */}
                            <div className="pt-3 border-t border-slate-100 space-y-3">
                                <label className="inline-flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={withPayment}
                                        onChange={(e) => {
                                            setWithPayment(e.target.checked);
                                            if (e.target.checked) {
                                                setInitialPayment({
                                                    ...initialPayment,
                                                    amount: grandTotal,
                                                });
                                            }
                                        }}
                                        className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                                    />
                                    <span className="text-xs font-bold text-slate-800">تسجيل سداد فوري مع الفاتورة (نقداً أو شبكة)</span>
                                </label>

                                {withPayment && (
                                    <div className="grid grid-cols-2 gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200">
                                        <div>
                                            <label className="text-xs font-bold text-slate-800 mb-1 block">المبلغ المدفوع</label>
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                value={initialPayment.amount}
                                                onChange={(e) => setInitialPayment({ ...initialPayment, amount: e.target.value })}
                                                className="w-full bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-900 font-mono font-bold focus:outline-none focus:border-[#1E6CB6]"
                                            />
                                        </div>

                                        <div>
                                            <label className="text-xs font-bold text-slate-800 mb-1 block">طريقة الدفع</label>
                                            <select
                                                value={initialPayment.payment_method_id}
                                                onChange={(e) => setInitialPayment({ ...initialPayment, payment_method_id: e.target.value })}
                                                className="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6]"
                                            >
                                                {paymentMethods.map((pm) => (
                                                    <option key={pm.id} value={pm.id}>{pm.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Summary & Submit */}
                        <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col justify-between space-y-4">
                            <h2 className="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3">
                                ملخص الفاتورة النهائي
                            </h2>

                            <div className="space-y-2.5 text-xs">
                                <div className="flex justify-between text-slate-600 font-medium">
                                    <span>المجموع الفرعي للبنود:</span>
                                    <span className="font-bold text-slate-900 font-mono">{linesSubtotal.toFixed(2)} ر.س</span>
                                </div>

                                {headerDiscount > 0 && (
                                    <div className="flex justify-between text-amber-700 font-semibold">
                                        <span>إجمالي الخصم المطبق:</span>
                                        <span className="font-bold font-mono">-{headerDiscount.toFixed(2)} ر.س</span>
                                    </div>
                                )}

                                {linesTaxTotal > 0 && (
                                    <div className="flex justify-between text-slate-600 font-medium">
                                        <span>ضريبة القيمة المضافة:</span>
                                        <span className="font-bold text-slate-900 font-mono">+{linesTaxTotal.toFixed(2)} ر.س</span>
                                    </div>
                                )}

                                {shipping > 0 && (
                                    <div className="flex justify-between text-slate-600 font-medium">
                                        <span>رسوم الشحن والتوصيل:</span>
                                        <span className="font-bold text-slate-900 font-mono">+{shipping.toFixed(2)} ر.س</span>
                                    </div>
                                )}

                                <div className="flex justify-between text-base font-bold text-slate-900 border-t border-slate-100 pt-3">
                                    <span className="text-emerald-700">الإجمالي النهائي المستحق:</span>
                                    <span className="text-emerald-700 font-mono font-black text-lg">{grandTotal.toFixed(2)} ر.س</span>
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full py-3 bg-[#F97316] hover:bg-[#EA580C] disabled:opacity-50 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
                            >
                                <Save className="w-4 h-4" />
                                <span>{processing ? 'جارِ الحفظ...' : 'حفظ وترحيل فاتورة المبيعات'}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
