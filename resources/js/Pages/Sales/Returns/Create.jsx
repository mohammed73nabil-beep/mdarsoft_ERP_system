import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import SearchableSelect from '@/Components/SearchableSelect';
import {
    CornerUpLeft,
    Save,
    ArrowRight,
    Building2,
    Calendar,
    FileText,
    Hash,
    CheckCircle2,
    AlertCircle,
} from 'lucide-react';

export default function SaleReturnCreate({
    sales = [],
    selectedSale = null,
}) {
    const [currentSale, setCurrentSale] = useState(selectedSale);

    const roundHalfUp2 = (val) => {
        const num = Number(val || 0);
        if (!Number.isFinite(num)) return 0;
        const sign = num < 0 ? -1 : 1;
        const abs = Math.abs(num);
        return sign * (Math.round(Number(`${abs}e+2`)) / 100);
    };

    const mapSaleLinesForReturn = (sale) => {
        if (!sale || !Array.isArray(sale.lines)) return [];
        const saleSubtotal = Number(sale.subtotal || 0);
        const saleHeaderDiscount = Number(sale.discount_amount || 0);

        return sale.lines.map((l) => {
            const origQty = Number(l.quantity || 0);
            const origTotal = Number(l.total_amount || 0);
            const origTax = Number(l.tax_amount || 0);
            const origSubtotal = Math.max(0, origTotal - origTax);
            const headerDiscountShare = (saleHeaderDiscount > 0 && saleSubtotal > 0)
                ? (saleHeaderDiscount * (origSubtotal / saleSubtotal))
                : 0;
            const origNet = Math.max(0, origSubtotal - headerDiscountShare);

            const alreadyReturnedQty = Number(l.already_returned_qty || 0);
            const alreadyReturnedNet = Number(l.already_returned_net || 0);
            const alreadyReturnedTax = Number(l.already_returned_tax || 0);
            const availableToReturn = l.available_to_return !== undefined
                ? Number(l.available_to_return)
                : Math.max(0, origQty - alreadyReturnedQty);

            return {
                original_line_id: l.id,
                product_id: l.product_id,
                variation_id: l.variation_id,
                unit_id: l.unit_id,
                product_name: l.product?.name,
                tracking_type: l.product?.tracking_type,
                sold_quantity: origQty,
                available_to_return: availableToReturn,
                already_returned_qty: alreadyReturnedQty,
                already_returned_net: alreadyReturnedNet,
                already_returned_tax: alreadyReturnedTax,
                orig_net_amount: origNet,
                orig_tax_amount: origTax,
                orig_total_amount: origTotal,
                quantity: 0,
                unit_price: Number(l.unit_price || 0),
                tax_amount: 0,
                total_amount: 0,
                sold_serials: l.serials || [],
                serial_ids: [],
            };
        });
    };

    const computeLineReturnAmounts = (line, returnQty) => {
        const origQty = Number(line.sold_quantity || 0);
        const availableQty = Number(line.available_to_return ?? origQty);
        if (origQty <= 0 || returnQty <= 0) {
            return { tax_amount: 0, total_amount: 0 };
        }

        let net = 0;
        let tax = 0;
        if (Math.abs(returnQty - availableQty) < 0.0001) {
            net = roundHalfUp2(Math.max(0, Number(line.orig_net_amount || 0) - Number(line.already_returned_net || 0)));
            tax = roundHalfUp2(Math.max(0, Number(line.orig_tax_amount || 0) - Number(line.already_returned_tax || 0)));
        } else {
            const ratio = returnQty / origQty;
            net = roundHalfUp2(Number(line.orig_net_amount || 0) * ratio);
            tax = roundHalfUp2(Number(line.orig_tax_amount || 0) * ratio);
        }

        const total = roundHalfUp2(net + tax);
        return { tax_amount: tax, total_amount: total };
    };

    const { data, setData, post, transform, processing, errors } = useForm({
        original_sale_id: selectedSale?.id ?? '',
        date: new Date().toISOString().split('T')[0],
        refund_method: 'cash',
        accept_into_stock: true,
        notes: '',
        lines: mapSaleLinesForReturn(selectedSale),
    });

    const handleSelectSale = (saleId) => {
        if (!saleId) {
            setCurrentSale(null);
            setData('lines', []);
            return;
        }

        router.get('/sales/returns/create', { sale_id: saleId }, {
            preserveState: true,
            onSuccess: (page) => {
                const s = page.props.selectedSale;
                setCurrentSale(s);
                if (s) {
                    setData({
                        ...data,
                        original_sale_id: s.id,
                        lines: mapSaleLinesForReturn(s),
                    });
                }
            },
        });
    };

    const handleQuantityChange = (idx, qty) => {
        const updated = [...data.lines];
        const maxQty = Number(updated[idx].available_to_return ?? updated[idx].sold_quantity);
        const numQty = Math.max(0, Math.min(Number(qty || 0), maxQty));
        const amounts = computeLineReturnAmounts(updated[idx], numQty);
        updated[idx].quantity = numQty;
        updated[idx].tax_amount = amounts.tax_amount;
        updated[idx].total_amount = amounts.total_amount;
        setData('lines', updated);
    };

    const handleSerialToggle = (lineIdx, serialId) => {
        const updated = [...data.lines];
        const currentSerials = updated[lineIdx].serial_ids || [];

        if (currentSerials.includes(serialId)) {
            updated[lineIdx].serial_ids = currentSerials.filter((id) => id !== serialId);
        } else {
            updated[lineIdx].serial_ids = [...currentSerials, serialId];
        }

        const numQty = updated[lineIdx].serial_ids.length;
        const amounts = computeLineReturnAmounts(updated[lineIdx], numQty);
        updated[lineIdx].quantity = numQty;
        updated[lineIdx].tax_amount = amounts.tax_amount;
        updated[lineIdx].total_amount = amounts.total_amount;
        setData('lines', updated);
    };

    const returnTaxTotal = roundHalfUp2(data.lines.reduce((sum, l) => sum + Number(l.tax_amount || 0), 0));
    const returnTotal = roundHalfUp2(data.lines.reduce((sum, l) => sum + Number(l.total_amount || 0), 0));

    const handleSubmit = (e) => {
        e.preventDefault();

        const activeLines = data.lines.filter((l) => Number(l.quantity) > 0);

        if (activeLines.length === 0) {
            alert('يجب تحديد كمية أكبر من صفر لسطر واحد على الأقل للإرجاع.');
            return;
        }

        transform((formData) => ({
            ...formData,
            lines: formData.lines.filter((l) => Number(l.quantity) > 0),
        }));

        post('/sales/returns');
    };

    return (
        <AppLayout title="تسجيل مرتجع مبيعات">
            <Head title="تسجيل مرتجع مبيعات" />

            <div className="max-w-5xl mx-auto space-y-5">
                <div>
                    <Link
                        href="/sales/returns"
                        className="inline-flex items-center gap-1.5 text-slate-600 hover:text-[#1E6CB6] text-sm font-semibold mb-2 transition-colors"
                    >
                        <ArrowRight className="w-4 h-4" />
                        العودة لقائمة المرتجعات
                    </Link>
                    <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2">
                        <CornerUpLeft className="w-7 h-7 text-amber-600" />
                        <span>تسجيل مرتجع مبيعات من عميل</span>
                    </h1>
                </div>

                <form onSubmit={handleSubmit} className="space-y-5">
                    {/* Invoice Selection & Details */}
                    <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                        <h2 className="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2.5 flex items-center gap-2">
                            <FileText className="w-4 h-4 text-amber-600" />
                            بيانات فاتورة البيع الأصلية
                        </h2>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label className="text-xs font-bold text-slate-700 mb-1.5 block">اختر فاتورة البيع *</label>
                                <SearchableSelect
                                    value={data.original_sale_id}
                                    onChange={(val) => handleSelectSale(val)}
                                    placeholder="اختر الفاتورة..."
                                    searchPlaceholder="ابحث برقم الفاتورة أو التاريخ أو المبلغ..."
                                    options={sales.map((s) => ({
                                        value: s.id,
                                        label: `${s.order_number} (${s.date})`,
                                        subLabel: `إجمالي: ${Number(s.total_amount).toFixed(2)} ر.س`,
                                        searchText: `${s.order_number} ${s.date} ${Number(s.total_amount).toFixed(2)}`,
                                    }))}
                                />
                                {errors.original_sale_id && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.original_sale_id}</p>}
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-700 mb-1.5 block">تاريخ المرتجع *</label>
                                <input
                                    type="date"
                                    value={data.date}
                                    onChange={(e) => setData('date', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-amber-500 transition"
                                />
                                {errors.date && <p className="text-rose-600 text-xs mt-1 font-semibold">{errors.date}</p>}
                            </div>

                            <div>
                                <label className="text-xs font-bold text-slate-700 mb-1.5 block">طريقة رد المبلغ</label>
                                <select
                                    value={data.refund_method}
                                    onChange={(e) => setData('refund_method', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-amber-500 transition"
                                >
                                    <option value="cash">نقداً (رد من الصندوق)</option>
                                    <option value="credit">رصيد حساب (تقليل مديونية العميل)</option>
                                    <option value="replacement">استبدال بجهاز آخر</option>
                                </select>
                            </div>
                        </div>

                        {/* Accept into stock toggle */}
                        <div className="pt-2">
                            <label className="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={data.accept_into_stock}
                                    onChange={(e) => setData('accept_into_stock', e.target.checked)}
                                    className="rounded border-slate-300 bg-white text-amber-600 focus:ring-amber-500"
                                />
                                <span className="text-xs font-semibold text-slate-700">
                                    قبول البضاعة المسترجعة وإعادتها فوراً لمخزون المستودع بتكلفتها الأصلية (ADR-14/17)
                                </span>
                            </label>
                        </div>
                    </div>

                    {/* Return Lines */}
                    {currentSale && (
                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                            <h2 className="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2.5">
                                تحديد الكميات والأجهزة المرتجعة
                            </h2>

                            {errors.lines && <p className="text-rose-600 text-xs font-semibold">{errors.lines}</p>}

                            <div className="space-y-4">
                                {data.lines.map((line, idx) => (
                                    <div key={line.original_line_id} className="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                            <div className="md:col-span-5">
                                                <span className="font-bold text-slate-900 text-sm block">{line.product_name}</span>
                                                <span className="text-xs text-slate-500 block mt-0.5">
                                                    الكمية المباعة: {line.sold_quantity} | المتاح للإرجاع: {line.available_to_return} | سعر الوحدة: {line.unit_price} ر.س
                                                </span>
                                            </div>

                                            <div className="md:col-span-3">
                                                <label className="text-xs font-bold text-slate-700 mb-1 block">الكمية المراد إرجاعها</label>
                                                <input
                                                    type="number"
                                                    step="any"
                                                    min="0"
                                                    max={line.available_to_return}
                                                    readOnly={line.tracking_type === 'serial'}
                                                    value={line.quantity}
                                                    onChange={(e) => handleQuantityChange(idx, e.target.value)}
                                                    className={`w-full bg-white border border-slate-200 rounded-xl px-3 py-1.5 text-sm font-bold text-slate-900 font-mono focus:outline-none focus:border-amber-500 ${
                                                        line.tracking_type === 'serial' ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : ''
                                                    }`}
                                                />
                                            </div>

                                            <div className="md:col-span-4 text-left">
                                                <span className="text-xs font-semibold text-slate-500 block">إجمالي قيمة المرتجع (شامل الضريبة)</span>
                                                <span className="text-base font-black text-amber-600 font-mono block mt-0.5">
                                                    {Number(line.total_amount).toFixed(2)} ر.س
                                                </span>
                                                {Number(line.tax_amount) > 0 && (
                                                    <span className="text-[11px] text-slate-500 font-mono block">
                                                        شامل ضريبة: {Number(line.tax_amount).toFixed(2)} ر.س
                                                    </span>
                                                )}
                                            </div>
                                        </div>

                                        {/* Serial selector if serial product */}
                                        {line.tracking_type === 'serial' && line.sold_serials?.length > 0 && (
                                            <div className="pt-2.5 border-t border-slate-200 bg-white p-3 rounded-xl space-y-2">
                                                <span className="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                                    <Hash className="w-3.5 h-3.5" />
                                                    اختر الأجهزة المسترجعة من العميل:
                                                </span>
                                                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                    {line.sold_serials.map((s) => {
                                                        const isSelected = line.serial_ids.includes(s.serial_id);
                                                        return (
                                                            <button
                                                                key={s.id}
                                                                type="button"
                                                                onClick={() => handleSerialToggle(idx, s.serial_id)}
                                                                className={`px-3 py-1.5 text-xs rounded-lg border text-right transition-colors cursor-pointer ${
                                                                    isSelected
                                                                        ? 'bg-amber-50 border-amber-500 text-amber-900 font-bold'
                                                                        : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'
                                                                }`}
                                                            >
                                                                <div className="font-mono">{s.serial?.serial_number}</div>
                                                                {s.serial?.imei1 && <div className="text-[10px] text-slate-500 font-mono">IMEI: {s.serial.imei1}</div>}
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>

                            {/* Total & Submit */}
                            <div className="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-slate-200">
                                <div className="space-y-0.5">
                                    <span className="text-xs font-semibold text-slate-500 block">إجمالي مبلغ المرتجع للعميل (شامل الضريبة)</span>
                                    <span className="text-xl font-black text-amber-600 font-mono block">
                                        {returnTotal.toFixed(2)} ر.س
                                    </span>
                                    {returnTaxTotal > 0 && (
                                        <span className="text-xs text-slate-500 font-mono block">
                                            منها ضريبة القيمة المضافة: {returnTaxTotal.toFixed(2)} ر.س
                                        </span>
                                    )}
                                </div>

                                <button
                                    type="submit"
                                    disabled={processing || returnTotal <= 0}
                                    className="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-xs transition-colors flex items-center gap-2 cursor-pointer"
                                >
                                    <Save className="w-4 h-4" />
                                    {processing ? 'جاري الحفظ...' : 'تأكيد وحفظ مرتجع المبيعات'}
                                </button>
                            </div>
                        </div>
                    )}
                </form>
            </div>
        </AppLayout>
    );
}
