import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    FileCheck, Plus, Trash2, Calendar, Building2, Warehouse,
    Truck, AlertCircle, ArrowRight, Save, X, Package, Info, Search,
} from 'lucide-react';

/* ── نافذة إضافة مورد سريع ── */
function QuickSupplierModal({ open, onClose, onSaved }) {
    const [form, setForm] = useState({ name: '', phone: '', tax_number: '', opening_balance: 0 });
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});

    if (!open) return null;

    const save = () => {
        setSaving(true);
        router.post('/contacts', { ...form, type: 'supplier' }, {
            preserveScroll: true,
            onSuccess: () => { onSaved?.(); onClose(); },
            onError: (errs) => { setErrors(errs); setSaving(false); },
            onFinish: () => setSaving(false),
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div className="absolute inset-0 bg-black/40 backdrop-blur-sm" onClick={onClose} />
            <div className="relative z-10 bg-white rounded-2xl shadow-2xl w-full max-w-md p-5 space-y-4">
                <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 className="text-sm font-bold text-slate-800">إضافة مورد سريع</h3>
                    <button onClick={onClose} className="p-1 hover:bg-slate-100 rounded-lg"><X className="w-4 h-4 text-slate-500" /></button>
                </div>
                <div className="space-y-3 text-xs">
                    <div>
                        <label className="block font-bold text-slate-700 mb-1">اسم المورد *</label>
                        <input
                            type="text"
                            value={form.name}
                            onChange={e => setForm(p => ({ ...p, name: e.target.value }))}
                            className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"
                            placeholder="اسم الشركة أو المورد..."
                        />
                        {errors.name && <p className="text-rose-600 mt-1">{errors.name}</p>}
                    </div>
                    <div>
                        <label className="block font-bold text-slate-700 mb-1">رقم الجوال</label>
                        <input
                            type="text"
                            value={form.phone}
                            onChange={e => setForm(p => ({ ...p, phone: e.target.value }))}
                            className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"
                            placeholder="05xxxxxxxx"
                        />
                    </div>
                    <div>
                        <label className="block font-bold text-slate-700 mb-1">الرقم الضريبي</label>
                        <input
                            type="text"
                            value={form.tax_number}
                            onChange={e => setForm(p => ({ ...p, tax_number: e.target.value }))}
                            className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"
                            placeholder="3xxxxxxxxxxxxxx"
                        />
                    </div>
                </div>
                <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button onClick={onClose} className="px-3 py-1.5 text-xs text-slate-600 bg-slate-100 rounded-xl">إلغاء</button>
                    <button onClick={save} disabled={saving} className="px-4 py-1.5 text-xs font-bold text-white bg-[#1E6CB6] rounded-xl disabled:opacity-50">
                        {saving ? 'جارٍ الحفظ...' : 'حفظ المورد'}
                    </button>
                </div>
            </div>
        </div>
    );
}

export default function PurchaseRequestCreate({
    suppliers = [],
    branches = [],
    warehouses = [],
    taxes = [],
    products = [],
}) {
    const today = new Date().toISOString().split('T')[0];
    const [showSupplierModal, setShowSupplierModal] = useState(false);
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

    const { data, setData, post, processing, errors } = useForm({
        request_number: '',
        date: today,
        delivery_date: '',
        supplier_id: '',
        branch_id: branches[0]?.id ?? '',
        warehouse_id: warehouses[0]?.id ?? '',
        payment_term_number: '',
        payment_term_type: 'days',
        shipping_details: '',
        shipping_address: '',
        shipping_charges: 0,
        shipping_status: 'معلق',
        delivered_to: '',
        notes: '',
        document_file: null,
        shipping_doc_file: null,
        lines: [newLine()],
    });

    // تحديث أسطر الفاتورة وحساب الإجمالي
    const updateLine = (index, field, value) => {
        const next = [...data.lines];
        next[index][field] = value;

        // إذا تم تغيير المنتج، نأخذ سعر الشراء الافتراضي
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
        post('/purchases/order-requests');
    };

    const totalQuantity = data.lines.reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0);
    const totalLinesAmount = data.lines.reduce((acc, l) => acc + (parseFloat(l.line_total) || 0), 0);
    const grandTotal = totalLinesAmount + (parseFloat(data.shipping_charges) || 0);

    return (
        <AppLayout>
            <Head title="إضافة طلبية شراء جديدة" />

            <QuickSupplierModal
                open={showSupplierModal}
                onClose={() => setShowSupplierModal(false)}
                onSaved={() => router.reload({ only: ['suppliers'] })}
            />

            <form onSubmit={handleSubmit} className="space-y-5">
                {/* ── العنوان والإجراء ── */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Link href="/purchases/order-requests" className="p-2 bg-white text-slate-700 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                            <ArrowRight className="w-5 h-5" />
                        </Link>
                        <div>
                            <h1 className="text-xl font-bold text-slate-800">إضافة طلبية شراء جديدة</h1>
                            <p className="text-xs text-slate-500">إنشاء طلبية شراء تعاقدية من المورد ومتابعة جدول التوريد والشحن</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link href="/purchases/order-requests" className="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-xl text-xs font-semibold hover:bg-slate-50 transition">
                            إلغاء
                        </Link>
                        <button type="submit" disabled={processing} className="inline-flex items-center gap-2 px-5 py-2 bg-[#1E6CB6] hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition disabled:opacity-50">
                            <Save className="w-4 h-4" />
                            {processing ? 'جارٍ الحفظ...' : 'حفظ طلبية الشراء'}
                        </button>
                    </div>
                </div>

                {/* ── بيانات الطلبية الأساسية ── */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <FileCheck className="w-4 h-4 text-[#1E6CB6]" /> بيانات طلبية الشراء
                    </h2>

                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                        {/* المورد */}
                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <label className="font-bold text-slate-700">المورد <span className="text-rose-500">*</span></label>
                                <button type="button" onClick={() => setShowSupplierModal(true)} className="text-[#1E6CB6] text-[11px] font-bold hover:underline flex items-center gap-1">
                                    <Plus className="w-3 h-3" /> مورد جديد
                                </button>
                            </div>
                            <select
                                value={data.supplier_id}
                                onChange={e => setData('supplier_id', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            >
                                <option value="">-- اختر المورد --</option>
                                {suppliers.map(s => <option key={s.id} value={s.id}>{s.name} ({s.phone || 'بدون هاتف'})</option>)}
                            </select>
                            {errors.supplier_id && <p className="text-rose-600 mt-1 text-[11px]">{errors.supplier_id}</p>}
                        </div>

                        {/* تاريخ الطلب */}
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تاريخ الطلب <span className="text-rose-500">*</span></label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={e => setData('date', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            />
                            {errors.date && <p className="text-rose-600 mt-1 text-[11px]">{errors.date}</p>}
                        </div>

                        {/* تاريخ التسليم المتوقع */}
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">تاريخ التسليم المتوقع</label>
                            <input
                                type="date"
                                value={data.delivery_date}
                                onChange={e => setData('delivery_date', e.target.value)}
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            />
                        </div>

                        {/* الرقم المرجعي (تلقائي إن ترك فارغاً) */}
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">الرقم المرجعي (تلقائي إن تُرك فارغاً)</label>
                            <input
                                type="text"
                                value={data.request_number}
                                onChange={e => setData('request_number', e.target.value)}
                                placeholder="PR-YYYY-XXXXX"
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none"
                            />
                        </div>

                        {/* الفرع */}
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

                        {/* المستودع المستلم */}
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

                        {/* مدة الدفع */}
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

                        {/* إرفاق وثيقة */}
                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">إرفاق وثيقة الفاتورة</label>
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

                {/* ── بيانات الشحن والتسليم ── */}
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
                                placeholder="اسم شركة الشحن أو الناقل..."
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">عنوان الشحن</label>
                            <input
                                type="text"
                                value={data.shipping_address}
                                onChange={e => setData('shipping_address', e.target.value)}
                                placeholder="المدينة، الحي، المستودع..."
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

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">سلمت لـ (اسم المستلم)</label>
                            <input
                                type="text"
                                value={data.delivered_to}
                                onChange={e => setData('delivered_to', e.target.value)}
                                placeholder="اسم الشخص أو المندوب..."
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>

                        <div className="md:col-span-2">
                            <label className="block font-bold text-slate-700 mb-1.5">وثائق ومستندات الشحن</label>
                            <input
                                type="file"
                                onChange={e => {
                                    setData('shipping_doc_file', e.target.files[0]);
                                    setShippingDocFileName(e.target.files[0]?.name || '');
                                }}
                                className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 hover:file:bg-slate-200"
                            />
                            {shippingDocFileName && <p className="text-[11px] text-emerald-600 mt-1">✓ {shippingDocFileName}</p>}
                        </div>

                        <div>
                            <label className="block font-bold text-slate-700 mb-1.5">ملاحظات الطلبية</label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={e => setData('notes', e.target.value)}
                                placeholder="أي تعليمات إضافية للمورد..."
                                className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"
                            />
                        </div>
                    </div>
                </div>

                {/* ── جدول الأصناف المطلوب شراؤها ── */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <Package className="w-4 h-4 text-[#1E6CB6]" /> جدول الأصناف والكميات المطلوبة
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
                                    <th className="p-3 w-28">الكمية المطلوبة</th>
                                    <th className="p-3 w-32">سعر الشراء للوحدة</th>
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

                    {/* مجاميع الطلبية */}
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

