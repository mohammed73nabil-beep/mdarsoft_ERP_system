import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import SearchableSelect from '@/Components/SearchableSelect';
import {
    FileText,
    Plus,
    Trash2,
    Save,
    ArrowRight,
} from 'lucide-react';

export default function QuotationEdit({
    quotation,
    customers = [],
    branches = [],
    warehouses = [],
    products = [],
}) {
    const { data, setData, put, processing, errors } = useForm({
        branch_id: quotation.branch_id || (branches[0]?.id ?? ''),
        warehouse_id: quotation.warehouse_id || (warehouses[0]?.id ?? ''),
        contact_id: quotation.contact_id || '',
        date: quotation.date ? quotation.date.split('T')[0] : new Date().toISOString().split('T')[0],
        expiry_date: quotation.expiry_date ? quotation.expiry_date.split('T')[0] : '',
        discount_amount: Number(quotation.discount_amount || 0),
        status: quotation.status || 'draft',
        notes: quotation.notes || '',
        lines: quotation.lines?.length > 0
            ? quotation.lines.map((line) => ({
                product_id: line.product_id,
                quantity: Number(line.quantity || 1),
                unit_price: Number(line.unit_price || 0),
                discount_amount: Number(line.discount_amount || 0),
                tax_amount: Number(line.tax_amount || 0),
                total_amount: Number(line.total_amount || 0),
            }))
            : [
                {
                    product_id: '',
                    quantity: 1,
                    unit_price: 0,
                    discount_amount: 0,
                    tax_amount: 0,
                    total_amount: 0,
                },
            ],
    });

    const handleProductChange = (index, productId) => {
        const prod = products.find((p) => p.id === Number(productId));
        const updated = [...data.lines];

        if (prod) {
            const price = Number(prod.selling_price || 0);
            const qty = Number(updated[index].quantity || 1);
            updated[index] = {
                ...updated[index],
                product_id: prod.id,
                unit_price: price,
                total_amount: price * qty,
            };
        }
        setData('lines', updated);
    };

    const handleLineChange = (index, field, value) => {
        const updated = [...data.lines];
        updated[index][field] = value;
        const qty = Number(updated[index].quantity || 0);
        const price = Number(updated[index].unit_price || 0);
        updated[index].total_amount = qty * price;
        setData('lines', updated);
    };

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            { product_id: '', quantity: 1, unit_price: 0, discount_amount: 0, tax_amount: 0, total_amount: 0 },
        ]);
    };

    const removeLine = (index) => {
        if (data.lines.length === 1) return;
        setData('lines', data.lines.filter((_, i) => i !== index));
    };

    const grandTotal = data.lines.reduce((sum, l) => sum + Number(l.total_amount || 0), 0);

    const handleSubmit = (e) => {
        e.preventDefault();
        put(`/sales/quotations/${quotation.id}`);
    };

    return (
        <AppLayout title={`تعديل عرض السعر ${quotation.quotation_number}`}>
            <Head title={`تعديل عرض السعر ${quotation.quotation_number}`} />

            <div className="max-w-5xl mx-auto space-y-5">
                <div>
                    <Link
                        href={`/sales/quotations/${quotation.id}`}
                        className="inline-flex items-center gap-1.5 text-slate-600 hover:text-[#1E6CB6] text-sm font-semibold mb-2 transition-colors"
                    >
                        <ArrowRight className="w-4 h-4" />
                        العودة لتفاصيل عرض السعر
                    </Link>
                    <h1 className="text-2xl font-black text-slate-900 flex items-center gap-2">
                        <FileText className="w-7 h-7 text-[#1E6CB6]" />
                        <span>تعديل عرض السعر: {quotation.quotation_number}</span>
                    </h1>
                </div>

                {errors.status && (
                    <div className="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm font-semibold">
                        {errors.status}
                    </div>
                )}
                {errors.error && (
                    <div className="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm font-semibold">
                        {errors.error}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-5">
                    <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label className="text-xs font-bold text-slate-700 mb-1.5 block">الفرع *</label>
                            <select
                                value={data.branch_id}
                                onChange={(e) => setData('branch_id', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                            {errors.branch_id && <span className="text-rose-600 text-xs mt-1 block font-semibold">{errors.branch_id}</span>}
                        </div>

                        <div>
                            <label className="text-xs font-bold text-slate-700 mb-1.5 block">العميل</label>
                            <SearchableSelect
                                value={data.contact_id}
                                onChange={(val) => setData('contact_id', val)}
                                emptyOptionLabel="عميل محتمل"
                                emptyOptionValue=""
                                placeholder="اختر العميل..."
                                searchPlaceholder="ابحث عن العميل بالاسم أو الجوال..."
                                options={customers.map((c) => ({
                                    value: c.id,
                                    label: c.name,
                                    subLabel: c.phone || '',
                                    searchText: `${c.name} ${c.phone || ''}`,
                                }))}
                            />
                        </div>

                        <div>
                            <label className="text-xs font-bold text-slate-700 mb-1.5 block">تاريخ العرض *</label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                            {errors.date && <span className="text-rose-600 text-xs mt-1 block font-semibold">{errors.date}</span>}
                        </div>

                        <div>
                            <label className="text-xs font-bold text-slate-700 mb-1.5 block">تاريخ الانتهاء</label>
                            <input
                                type="date"
                                value={data.expiry_date}
                                onChange={(e) => setData('expiry_date', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>
                    </div>

                    <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                        <div className="flex justify-between items-center border-b border-slate-200 pb-3">
                            <h2 className="text-sm font-bold text-slate-900">البنود المقترحة</h2>
                            <button
                                type="button"
                                onClick={addLine}
                                className="text-xs px-3 py-1.5 bg-[#1E6CB6] hover:bg-[#15528A] text-white rounded-xl font-bold flex items-center gap-1.5 shadow-2xs transition cursor-pointer"
                            >
                                <Plus className="w-3.5 h-3.5" />
                                إضافة سطر
                            </button>
                        </div>

                        {data.lines.map((l, idx) => (
                            <div key={idx} className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                                <div className="md:col-span-6">
                                    <label className="text-xs font-bold text-slate-700 mb-1.5 block">المنتج</label>
                                    <SearchableSelect
                                        value={l.product_id}
                                        onChange={(val) => handleProductChange(idx, val)}
                                        placeholder="اختر المنتج..."
                                        searchPlaceholder="ابحث بالاسم أو SKU أو الباركود..."
                                        buttonClassName="bg-white rounded-xl px-3 py-2"
                                        options={products.map((p) => ({
                                            value: p.id,
                                            label: `${p.name} (${p.selling_price} ر.س)`,
                                            subLabel: [p.sku ? `SKU: ${p.sku}` : '', p.barcode ? `باركود: ${p.barcode}` : ''].filter(Boolean).join(' | '),
                                            searchText: `${p.name} ${p.sku || ''} ${p.barcode || ''}`,
                                        }))}
                                    />
                                </div>

                                <div className="md:col-span-2">
                                    <label className="text-xs font-bold text-slate-700 mb-1.5 block">الكمية</label>
                                    <input
                                        type="number"
                                        min="1"
                                        value={l.quantity}
                                        onChange={(e) => handleLineChange(idx, 'quantity', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 font-mono focus:outline-none focus:border-[#1E6CB6]"
                                    />
                                </div>

                                <div className="md:col-span-2">
                                    <label className="text-xs font-bold text-slate-700 mb-1.5 block">السعر</label>
                                    <input
                                        type="number"
                                        min="0"
                                        value={l.unit_price}
                                        onChange={(e) => handleLineChange(idx, 'unit_price', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-900 font-mono focus:outline-none focus:border-[#1E6CB6]"
                                    />
                                </div>

                                <div className="md:col-span-1">
                                    <span className="text-xs font-bold text-slate-600 block mb-1.5">الإجمالي</span>
                                    <span className="text-sm font-black text-slate-900 font-mono block py-1.5">
                                        {Number(l.total_amount).toFixed(2)}
                                    </span>
                                </div>

                                <div className="md:col-span-1 flex justify-center pb-1">
                                    <button
                                        type="button"
                                        onClick={() => removeLine(idx)}
                                        className="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition cursor-pointer"
                                        title="حذف السطر"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        ))}

                        <div className="flex flex-wrap justify-between items-center gap-4 pt-4 border-t border-slate-200">
                            <div>
                                <span className="text-xs font-semibold text-slate-500 block">المجموع الإجمالي للعرض</span>
                                <span className="text-xl font-black text-[#1E6CB6] font-mono">
                                    {grandTotal.toFixed(2)} ر.س
                                </span>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="px-6 py-2.5 bg-[#1E6CB6] hover:bg-[#15528A] disabled:opacity-60 text-white font-bold rounded-xl shadow-xs flex items-center gap-2 transition cursor-pointer"
                            >
                                <Save className="w-4 h-4" />
                                حفظ التعديلات
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
