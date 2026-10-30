import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    CornerUpLeft,
    ArrowRight,
    ShoppingBag,
    Save,
    Calendar,
    Warehouse,
    AlertCircle,
    Barcode,
    Trash2,
    FileText,
    CheckCircle,
} from 'lucide-react';

export default function PurchaseReturnCreate({
    selectedOrder = null,
    orders = [],
}) {
    const today = new Date().toISOString().split('T')[0];

    const [selectedOrderId, setSelectedOrderId] = useState(selectedOrder?.id || '');

    const { data, setData, post, processing, errors } = useForm({
        original_purchase_id: selectedOrder?.id || '',
        branch_id: selectedOrder?.branch_id || '',
        warehouse_id: selectedOrder?.warehouse_id || '',
        date: today,
        refund_status: 'credited',
        document: null,
        notes: '',
        lines: selectedOrder
            ? selectedOrder.lines.map((line) => ({
                  original_line_id: line.id,
                  product_id: line.product_id,
                  variation_id: line.variation_id,
                  product_name: line.product?.name,
                  product_sku: line.product?.sku,
                  tracking_type: line.product?.tracking_type,
                  available_qty: line.available_return_qty || 0,
                  quantity: 0,
                  unit_cost: Number(line.unit_cost),
                  tax_rate: Number(line.tax_amount) / (Number(line.unit_cost) * Number(line.quantity) || 1),
                  tax_amount: 0,
                  total_amount: 0,
                  serials: line.serials || [],
                  serial_ids: [],
              }))
            : [],
    });

    const handleOrderSelect = (orderId) => {
        setSelectedOrderId(orderId);
        router.get('/purchases/returns/create', { order_id: orderId }, { preserveState: false });
    };

    const handleQuantityChange = (index, qtyVal) => {
        const qty = Number(qtyVal || 0);
        const updatedLines = [...data.lines];
        const line = updatedLines[index];

        const validQty = Math.max(0, Math.min(qty, line.available_qty));
        const subtotal = validQty * line.unit_cost;
        const taxAmt = Math.round(subtotal * (line.tax_rate || 0.15) * 100) / 100;

        updatedLines[index] = {
            ...line,
            quantity: validQty,
            tax_amount: taxAmt,
            total_amount: Math.round((subtotal + taxAmt) * 100) / 100,
        };

        setData('lines', updatedLines);
    };

    const handleResetLine = (index) => {
        const updatedLines = [...data.lines];
        updatedLines[index] = {
            ...updatedLines[index],
            quantity: 0,
            tax_amount: 0,
            total_amount: 0,
            serial_ids: [],
        };
        setData('lines', updatedLines);
    };

    const handleSerialToggle = (lineIndex, serialId) => {
        const updatedLines = [...data.lines];
        const line = updatedLines[lineIndex];
        const currentSerials = line.serial_ids || [];

        let newSerials;
        if (currentSerials.includes(serialId)) {
            newSerials = currentSerials.filter((id) => id !== serialId);
        } else {
            newSerials = [...currentSerials, serialId];
        }

        updatedLines[lineIndex] = {
            ...line,
            serial_ids: newSerials,
            quantity: newSerials.length,
            total_amount: Math.round((newSerials.length * line.unit_cost * 1.15) * 100) / 100,
            tax_amount: Math.round((newSerials.length * line.unit_cost * 0.15) * 100) / 100,
        };

        setData('lines', updatedLines);
    };

    const activeLines = data.lines.filter((l) => Number(l.quantity) > 0);
    const totalReturnAmount = activeLines.reduce((acc, l) => acc + Number(l.total_amount || 0), 0);
    const totalTaxAmount = activeLines.reduce((acc, l) => acc + Number(l.tax_amount || 0), 0);
    const totalSubtotal = totalReturnAmount - totalTaxAmount;

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/purchases/returns', {
            forceFormData: true,
        });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    return (
        <AppLayout>
            <Head title="إضافة مرتجع مشتريات" />

            <form onSubmit={handleSubmit} className="space-y-6 text-sm text-right">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs print:hidden">
                    <div className="flex items-center gap-3.5">
                        <Link
                            href="/purchases/returns"
                            className="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                            title="العودة لمرتجعات المشتريات"
                        >
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <h1 className="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">إضافة مرتجع مشتريات</h1>
                            <p className="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">تسجيل مرتجع بضاعة مستلمة وتخفيض مديونية المورد</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5">
                        <Link
                            href="/purchases/returns"
                            className="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold rounded-xl transition"
                        >
                            إلغاء
                        </Link>
                        <button
                            type="submit"
                            disabled={processing || activeLines.length === 0}
                            className="inline-flex items-center gap-2 px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition disabled:opacity-50 cursor-pointer"
                        >
                            <Save className="w-4 h-4" />
                            {processing ? 'جارٍ الحفظ...' : 'إرسال المرتجع'}
                        </button>
                    </div>
                </div>

                {/* Primary Data Card matching Ultra Soft ERP Screen 6 */}
                <div className="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                    <h2 className="text-sm font-bold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <ShoppingBag className="w-4 h-4 text-rose-600" />
                        البيانات الأساسية للمرتجع
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        {/* Original Purchase Order */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                فاتورة الشراء الأصلية *
                            </label>
                            <select
                                value={selectedOrderId}
                                onChange={(e) => handleOrderSelect(e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                            >
                                <option value="">اختر فاتورة الشراء لتحميل الأصناف...</option>
                                {orders.map((ord) => (
                                    <option key={ord.id} value={ord.id}>
                                        {ord.order_number} — {ord.contact?.name} ({formatCurrency(ord.total_amount)})
                                    </option>
                                ))}
                            </select>
                            {errors.original_purchase_id && (
                                <p className="text-[11px] text-rose-600 font-bold mt-1">{errors.original_purchase_id}</p>
                            )}
                        </div>

                        {/* Supplier (Readonly once order is selected) */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                المورد *
                            </label>
                            <input
                                type="text"
                                readOnly
                                value={selectedOrder?.contact?.name || 'يتم تحديده تلقائياً من الفاتورة'}
                                className="w-full px-3 py-2 bg-slate-100/80 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 cursor-not-allowed"
                            />
                        </div>

                        {/* Branch */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                الفرع *
                            </label>
                            <input
                                type="text"
                                readOnly
                                value={selectedOrder?.branch?.name || 'يتم تحديده من الفاتورة'}
                                className="w-full px-3 py-2 bg-slate-100/80 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 cursor-not-allowed"
                            />
                        </div>

                        {/* Warehouse */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                المستودع المرتجع منه
                            </label>
                            <input
                                type="text"
                                readOnly
                                value={selectedOrder?.warehouse?.name || 'يتم تحديده من الفاتورة'}
                                className="w-full px-3 py-2 bg-slate-100/80 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 cursor-not-allowed"
                            />
                        </div>

                        {/* Return Date */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                تاريخ المرتجع *
                            </label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                            />
                            {errors.date && (
                                <p className="text-[11px] text-rose-600 font-bold mt-1">{errors.date}</p>
                            )}
                        </div>

                        {/* Reference Number Note */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                الرقم المرجعي
                            </label>
                            <input
                                type="text"
                                readOnly
                                value="تلقائي (DocumentSequence)"
                                className="w-full px-3 py-2 bg-slate-100/80 border border-slate-200 rounded-xl text-xs font-mono text-slate-500 cursor-not-allowed"
                            />
                        </div>
                    </div>
                </div>

                {/* Return Items Selection Table */}
                {selectedOrder && (
                    <div className="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-4 sm:p-5 border-b border-slate-200/80 flex items-center justify-between">
                            <h2 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <CornerUpLeft className="w-4 h-4 text-rose-600" />
                                الأصناف المتاحة للإرجاع
                            </h2>
                            <span className="text-xs font-bold text-slate-600">
                                بنود الفاتورة: <span className="font-mono text-slate-900">{data.lines.length}</span>
                            </span>
                        </div>

                        {errors.lines && (
                            <div className="p-3 bg-rose-50 text-rose-700 border-b border-rose-100 text-xs font-bold">
                                {errors.lines}
                            </div>
                        )}

                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-xs">
                                <thead className="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold select-none">
                                    <tr>
                                        <th className="py-3 px-4 w-12 text-center">#</th>
                                        <th className="py-3 px-4">منتج</th>
                                        <th className="py-3 px-4 text-center">المتاح للإرجاع</th>
                                        <th className="py-3 px-4 text-center w-36">كمية المرتجع</th>
                                        <th className="py-3 px-4">سعر الوحدة</th>
                                        <th className="py-3 px-4">الضريبة المستردة</th>
                                        <th className="py-3 px-4 text-left">المجموع</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-slate-700 font-medium">
                                    {data.lines.map((line, idx) => (
                                        <tr key={idx} className="hover:bg-slate-50/70 transition">
                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => handleResetLine(idx)}
                                                    className="p-1 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded transition"
                                                    title="تصفير كمية هذا الصنف"
                                                >
                                                    <Trash2 className="w-3.5 h-3.5" />
                                                </button>
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="font-bold text-slate-900">
                                                    {line.product_name}
                                                </div>
                                                {line.product_sku && (
                                                    <div className="text-[11px] font-mono text-slate-400">
                                                        SKU: {line.product_sku}
                                                    </div>
                                                )}
                                                {line.tracking_type === 'serial' && line.serials && line.serials.length > 0 && (
                                                    <div className="mt-2 space-y-1">
                                                        <div className="text-[11px] text-teal-700 font-bold flex items-center gap-1">
                                                            <Barcode className="w-3 h-3" />
                                                            <span>اختر الأرقام التسلسلية للإرجاع:</span>
                                                        </div>
                                                        <div className="flex flex-wrap gap-1.5">
                                                            {line.serials.map((s) => {
                                                                const isChecked = line.serial_ids?.includes(s.serial?.id);
                                                                return (
                                                                    <button
                                                                        type="button"
                                                                        key={s.id}
                                                                        onClick={() => handleSerialToggle(idx, s.serial?.id)}
                                                                        className={`px-2 py-0.5 rounded text-[10px] font-mono border transition ${
                                                                            isChecked
                                                                                ? 'bg-rose-50 text-rose-700 border-rose-300 font-bold'
                                                                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-slate-300'
                                                                        }`}
                                                                    >
                                                                        {s.serial?.serial_number}
                                                                    </button>
                                                                );
                                                            })}
                                                        </div>
                                                    </div>
                                                )}
                                            </td>
                                            <td className="py-3 px-4 text-center font-mono font-bold text-slate-600">
                                                {line.available_qty}
                                            </td>
                                            <td className="py-3 px-4 text-center">
                                                {line.tracking_type === 'serial' ? (
                                                    <span className="font-mono font-bold text-slate-900 bg-slate-100 px-3 py-1 rounded-lg">
                                                        {line.quantity}
                                                    </span>
                                                ) : (
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max={line.available_qty}
                                                        step="any"
                                                        value={line.quantity}
                                                        onChange={(e) => handleQuantityChange(idx, e.target.value)}
                                                        className="w-24 text-center px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-900 focus:outline-none focus:border-rose-500"
                                                    />
                                                )}
                                            </td>
                                            <td className="py-3 px-4 font-mono text-slate-700">
                                                {formatCurrency(line.unit_cost)}
                                            </td>
                                            <td className="py-3 px-4 font-mono text-amber-700">
                                                {formatCurrency(line.tax_amount)}
                                            </td>
                                            <td className="py-3 px-4 text-left font-mono font-black text-rose-700">
                                                {formatCurrency(line.total_amount)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Settlement Details, Attachment & Summary Footer */}
                        <div className="p-5 border-t border-slate-200/80 bg-slate-50/50 space-y-4">
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                {/* Refund Status */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                        طريقة تسوية المرتجع (الاسترداد) *
                                    </label>
                                    <select
                                        value={data.refund_status}
                                        onChange={(e) => setData('refund_status', e.target.value)}
                                        className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition"
                                    >
                                        <option value="credited">مخصوم من الحساب (قيد دائن يخفض ذمة المورد)</option>
                                        <option value="refunded">مسترد نقداً</option>
                                        <option value="pending">معلق قيد التسوية</option>
                                    </select>
                                    <p className="text-[11px] text-slate-500 mt-1 font-medium">
                                        وفقاً لـ ADR-30: تخرج البضاعة المرتجعة بالتكلفة المحملة landed_unit_cost.
                                    </p>
                                </div>

                                {/* Attachment */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                        إرفاق وثيقة المرتجع (مستند الشحن/الإرجاع)
                                    </label>
                                    <input
                                        type="file"
                                        accept=".pdf,.png,.jpg,.jpeg"
                                        onChange={(e) => setData('document', e.target.files[0])}
                                        className="w-full text-xs text-slate-500 file:mr-0 file:ml-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300 cursor-pointer border border-slate-200 rounded-xl p-1 bg-white"
                                    />
                                    {errors.document && (
                                        <p className="text-[11px] text-rose-600 font-bold mt-1">{errors.document}</p>
                                    )}
                                </div>

                                {/* Calculation Summary Box */}
                                <div className="bg-white p-4 rounded-xl border border-slate-200 flex flex-col justify-center space-y-1 text-xs">
                                    <div className="flex justify-between text-slate-600 font-medium">
                                        <span>الصافي قبل الضريبة:</span>
                                        <span className="font-mono font-bold">{formatCurrency(totalSubtotal)}</span>
                                    </div>
                                    <div className="flex justify-between text-amber-700 font-medium">
                                        <span>ضريبة المشتريات المستردة:</span>
                                        <span className="font-mono font-bold">{formatCurrency(totalTaxAmount)}</span>
                                    </div>
                                    <div className="flex justify-between text-slate-900 font-bold text-sm pt-1 border-t border-slate-100">
                                        <span>الإجمالي النهائي للمرتجع:</span>
                                        <span className="font-mono font-black text-rose-700">{formatCurrency(totalReturnAmount)}</span>
                                    </div>
                                </div>
                            </div>

                            {/* Notes */}
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-1.5">
                                    سبب الإرجاع أو ملاحظات
                                </label>
                                <textarea
                                    rows={2}
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                    placeholder="اكتب سبب إرجاع البضاعة للمورد وملاحظات التسوية..."
                                    className="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 font-medium transition"
                                />
                            </div>
                        </div>
                    </div>
                )}
            </form>
        </AppLayout>
    );
}
