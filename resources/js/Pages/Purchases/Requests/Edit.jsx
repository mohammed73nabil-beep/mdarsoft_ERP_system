import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    FileCheck, Plus, Trash2, Calendar, Building2, Warehouse,
    Truck, ArrowRight, Save, Package,
} from 'lucide-react';

export default function PurchaseRequestEdit({
    purchaseRequest,
    suppliers = [],
    branches = [],
    warehouses = [],
    taxes = [],
    products = [],
}) {
    const [docFileName, setDocFileName] = useState('');
    const [shippingDocFileName, setShippingDocFileName] = useState('');

    const newLine = () => ({
        product_id: '',
        variation_id: '',
        quantity: 1,
        unit_cost: 0,
        discount_percent: 0,
        tax_id: '',
        tax_amount: 0,
        line_total: 0,
    });

    const initialLines = purchaseRequest.lines?.map(l => ({
        id: l.id,
        product_id: l.product_id,
        variation_id: l.variation_id || '',
        quantity: parseFloat(l.quantity),
        unit_cost: parseFloat(l.unit_cost),
        discount_percent: parseFloat(l.discount_percent || 0),
        tax_id: l.tax_id || '',
        tax_amount: parseFloat(l.tax_amount || 0),
        line_total: parseFloat(l.line_total || 0),
    })) || [newLine()];

    const { data, setData, put, processing, errors } = useForm({
        date: purchaseRequest.date || '',
        delivery_date: purchaseRequest.delivery_date || '',
        supplier_id: purchaseRequest.supplier_id || '',
        branch_id: purchaseRequest.branch_id || (branches[0]?.id ?? ''),
        warehouse_id: purchaseRequest.warehouse_id || (warehouses[0]?.id ?? ''),
        payment_term_number: purchaseRequest.payment_term_number || '',
        payment_term_type: purchaseRequest.payment_term_type || 'days',
        shipping_details: purchaseRequest.shipping_details || '',
        shipping_address: purchaseRequest.shipping_address || '',
        shipping_charges: parseFloat(purchaseRequest.shipping_charges || 0),
        shipping_status: purchaseRequest.shipping_status || 'معلق',
        delivered_to: purchaseRequest.delivered_to || '',
        notes: purchaseRequest.notes || '',
        document_file: null,
        shipping_doc_file: null,
        lines: initialLines,
    });

    const updateLine = (index, field, value) => {
        const next = [...data.lines];
        next[index][field] = value;

        if (field === 'product_id') {
            const prod = products.find(p => p.id === parseInt(value));
            if (prod) {
                next[index].unit_cost = parseFloat(prod.cost_price || 0);
            }
        }

        const qty = parseFloat(next[index].quantity) || 0;
        const cost = parseFloat(next[index].unit_cost) || 0;
        const discPct = parseFloat(next[index].discount_percent) || 0;
        const taxRate = parseFloat(taxes.find(t => t.id === parseInt(next[index].tax_id))?.rate || 0);

        const subtotal = qty * cost;
        const discAmt = (subtotal * discPct) / 100;
        const net = Math.max(0, subtotal - discAmt);
        const taxAmt = (net * taxRate) / 100;

        next[index].tax_amount = taxAmt;
        next[index].line_total = net + taxAmt;

        setData('lines', next);
    };

    const addLine = () => setData('lines', [...data.lines, newLine()]);
    const removeLine = (idx) => {
        if (data.lines.length <= 1) return;
        setData('lines', data.lines.filter((_, i) => i !== idx));
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        put(`/purchases/order-requests/${purchaseRequest.id}`);
    };

    const totalQuantity = data.lines.reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0);
    const totalLinesAmount = data.lines.reduce((acc, l) => acc + (parseFloat(l.line_total) || 0), 0);
    const grandTotal = totalLinesAmount + (parseFloat(data.shipping_charges) || 0);

    return (
        <AppLayout>
            <Head title={`تعديل طلبية الشراء ${purchaseRequest.request_number}`} />

            <form onSubmit={handleSubmit} className="space-y-5">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Link href="/purchases/order-requests" className="p-2 bg-white text-slate-700 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <h1 className="text-xl font-bold text-slate-800">تعديل طلبية الشراء: {purchaseRequest.request_number}</h1>
                            <p className="text-xs text-slate-500">تعديل الأصناف، الأسعار، ومواعيد التسليم للطلبية غير المحولة</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link href="/purchases/order-requests" className="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-xl text-xs font-semibold hover:bg-slate-50 transition">
                            إلغاء
                        </Link>
                        <button type="submit" disabled={processing} className="inline-flex items-center gap-2 px-5 py-2 bg-[#1E6CB6] hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition disabled:opacity-50">
                            <Save className="w-4 h-4" />
                            {processing ? 'جارٍ الحفظ...' : 'حفظ التعديلات'}
                        </button>
                    </div>
                </div>

                {/* بيانات الطلبية الأساسية */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <FileCheck className="w-4 h-4 text-[#1E6CB6]" /> بيانات طلبية الشراء
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">المورد <span className="text-rose-500">*</span></label>
                            <select
                                value={data.supplier_id}
                                onChange={e => setData('supplier_id', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            >
                                <option value="">-- اختر المورد --</option>
                                {suppliers.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تاريخ الطلب <span className="text-rose-500">*</span></label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={e => setData('date', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تاريخ التسليم المتوقع</label>
                            <input
                                type="date"
                                value={data.delivery_date}
                                onChange={e => setData('delivery_date', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">الرقم المرجعي</label>
                            <input
                                type="text"
                                value={purchaseRequest.request_number}
                                disabled
                                className="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-500 cursor-not-allowed"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">الفرع <span className="text-rose-500">*</span></label>
                            <select
                                value={data.branch_id}
                                onChange={e => setData('branch_id', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            >
                                {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">المستودع المستلم <span className="text-rose-500">*</span></label>
                            <select
                                value={data.warehouse_id}
                                onChange={e => setData('warehouse_id', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            >
                                {warehouses.filter(w => !data.branch_id || w.branch_id == data.branch_id).map(w => (
                                    <option key={w.id} value={w.id}>{w.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">فترة الدفع</label>
                            <div className="flex gap-2">
                                <input
                                    type="number"
                                    min="0"
                                    value={data.payment_term_number}
                                    onChange={e => setData('payment_term_number', e.target.value)}
                                    placeholder="30"
                                    className="w-1/2 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                                />
                                <select
                                    value={data.payment_term_type}
                                    onChange={e => setData('payment_term_type', e.target.value)}
                                    className="w-1/2 px-2 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                                >
                                    <option value="days">أيام</option>
                                    <option value="months">أشهر</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تحديث وثيقة الفاتورة</label>
                            <input
                                type="file"
                                onChange={e => {
                                    setData('document_file', e.target.files[0]);
                                    setDocFileName(e.target.files[0]?.name || '');
                                }}
                                className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 hover:file:bg-slate-200"
                            />
                            {docFileName && <p className="text-[11px] text-emerald-600 mt-1">✓ {docFileName}</p>}
                        </div>
                    </div>
                </div>

                {/* بيانات الشحن */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <Truck className="w-4 h-4 text-[#1E6CB6]" /> بيانات الشحن والتسليم
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تفاصيل الشحن</label>
                            <input
                                type="text"
                                value={data.shipping_details}
                                onChange={e => setData('shipping_details', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">عنوان الشحن</label>
                            <input
                                type="text"
                                value={data.shipping_address}
                                onChange={e => setData('shipping_address', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تكاليف الشحن (ر.س)</label>
                            <input
                                type="number"
                                min="0"
                                step="any"
                                value={data.shipping_charges}
                                onChange={e => setData('shipping_charges', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">حالة الشحن</label>
                            <select
                                value={data.shipping_status}
                                onChange={e => setData('shipping_status', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            >
                                <option value="معلق">معلق</option>
                                <option value="تم الشحن">تم الشحن</option>
                                <option value="تم التوصيل">تم التوصيل</option>
                            </select>
                        </div>
                    </div>
                </div>

                {/* جدول الأصناف */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <Package className="w-4 h-4 text-[#1E6CB6]" /> جدول الأصناف والكميات
                        </h2>
                        <button
                            type="button"
                            onClick={addLine}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-[#1E6CB6] hover:bg-blue-700 rounded-xl transition"
                        >
                            <Plus className="w-3.5 h-3.5" /> إضافة سطر
                        </button>
                    </div>

                    <div className="border border-slate-200 rounded-xl overflow-hidden">
                        <table className="w-full text-xs text-right">
                            <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="p-3 w-10">#</th>
                                    <th className="p-3 w-64">المنتج <span className="text-rose-500">*</span></th>
                                    <th className="p-3 w-28">الكمية</th>
                                    <th className="p-3 w-32">سعر الشراء</th>
                                    <th className="p-3 w-24">خصم %</th>
                                    <th className="p-3 w-32">الضريبة</th>
                                    <th className="p-3 w-32">الإجمالي</th>
                                    <th className="p-3 w-12 text-center">إجراء</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {data.lines.map((line, idx) => (
                                    <tr key={idx} className="hover:bg-slate-50/50">
                                        <td className="p-3 text-slate-400 font-semibold">{idx + 1}</td>
                                        <td className="p-3">
                                            <select
                                                value={line.product_id}
                                                onChange={e => updateLine(idx, 'product_id', e.target.value)}
                                                className="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs"
                                            >
                                                <option value="">-- اختر المنتج --</option>
                                                {products.map(p => (
                                                    <option key={p.id} value={p.id}>
                                                        {p.name} {p.sku ? `(${p.sku})` : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="p-3">
                                            <input
                                                type="number"
                                                min="0.0001"
                                                step="any"
                                                value={line.quantity}
                                                onChange={e => updateLine(idx, 'quantity', e.target.value)}
                                                className="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-800"
                                            />
                                        </td>
                                        <td className="p-3">
                                            <input
                                                type="number"
                                                min="0"
                                                step="any"
                                                value={line.unit_cost}
                                                onChange={e => updateLine(idx, 'unit_cost', e.target.value)}
                                                className="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs"
                                            />
                                        </td>
                                        <td className="p-3">
                                            <input
                                                type="number"
                                                min="0"
                                                max="100"
                                                step="any"
                                                value={line.discount_percent}
                                                onChange={e => updateLine(idx, 'discount_percent', e.target.value)}
                                                className="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs"
                                            />
                                        </td>
                                        <td className="p-3">
                                            <select
                                                value={line.tax_id}
                                                onChange={e => updateLine(idx, 'tax_id', e.target.value)}
                                                className="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs"
                                            >
                                                <option value="">بدون ضريبة (0%)</option>
                                                {taxes.map(t => (
                                                    <option key={t.id} value={t.id}>{t.name} ({t.rate}%)</option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="p-3 font-bold text-slate-800">
                                            {Number(line.line_total || 0).toFixed(2)} ر.س
                                        </td>
                                        <td className="p-3 text-center">
                                            <button
                                                type="button"
                                                onClick={() => removeLine(idx)}
                                                disabled={data.lines.length <= 1}
                                                className="p-1 text-slate-400 hover:text-rose-600 disabled:opacity-30 transition"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-col sm:flex-row items-center justify-between gap-4 p-4 bg-slate-50 rounded-xl text-xs">
                        <div className="text-slate-600">
                            عدد الأصناف: <span className="font-bold text-slate-800">{data.lines.length}</span> |
                            إجمالي الكميات: <span className="font-bold text-slate-800">{Number(totalQuantity).toFixed(2)}</span>
                        </div>

                        <div className="flex items-center gap-6">
                            <div>
                                <span className="text-slate-500">إجمالي الأسطر: </span>
                                <span className="font-bold text-slate-800">{Number(totalLinesAmount).toFixed(2)} ر.س</span>
                            </div>
                            <div>
                                <span className="text-slate-500">الشحن: </span>
                                <span className="font-bold text-slate-800">{Number(data.shipping_charges || 0).toFixed(2)} ر.س</span>
                            </div>
                            <div className="text-sm font-extrabold text-[#1E6CB6] bg-blue-100/60 px-3 py-1.5 rounded-xl border border-blue-200/50">
                                الإجمالي التقديري: {Number(grandTotal).toFixed(2)} ر.س
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}

