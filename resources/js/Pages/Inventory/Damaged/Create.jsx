import React, { useState, useEffect } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    AlertTriangle,
    ArrowRight,
    Plus,
    Trash2,
    Save,
    Send,
    Smartphone,
    Warehouse as WarehouseIcon,
    AlertCircle,
    Check
} from 'lucide-react';

export default function Create({ warehouses, products }) {
    const today = new Date().toISOString().split('T')[0];

    const { data, setData, post, processing, errors, transform } = useForm({
        warehouse_id: warehouses?.[0]?.id || '',
        date: today,
        damage_type: 'normal',
        recovered_amount: 0,
        notes: '',
        auto_post: true,
        lines: [
            {
                product_id: '',
                variation_id: null,
                quantity: 1,
                unit_cost: '0.00',
                serial_id: null,
                serial_ids: [],
                tracking_type: 'none',
                notes: '',
            }
        ]
    });

    const [warehouseSerials, setWarehouseSerials] = useState({});

    useEffect(() => {
        if (!data.warehouse_id) return;
        fetch(`/products/serials?warehouse_id=${data.warehouse_id}&status=in_stock`, {
            headers: { 'Accept': 'application/json' }
        })
        .then((res) => res.json())
        .then((json) => {
            const list = json.data || json || [];
            const grouped = {};
            list.forEach((s) => {
                if (!grouped[s.product_id]) grouped[s.product_id] = [];
                grouped[s.product_id].push(s);
            });
            setWarehouseSerials(grouped);
        })
        .catch(() => {});
    }, [data.warehouse_id]);

    const addLine = () => {
        setData('lines', [
            ...data.lines,
            {
                product_id: '',
                variation_id: null,
                quantity: 1,
                unit_cost: '0.00',
                serial_id: null,
                serial_ids: [],
                tracking_type: 'none',
                notes: '',
            }
        ]);
    };

    const removeLine = (index) => {
        if (data.lines.length <= 1) return;
        const newLines = [...data.lines];
        newLines.splice(index, 1);
        setData('lines', newLines);
    };

    const handleProductChange = (index, productId) => {
        const product = products.find((p) => p.id === parseInt(productId));
        const newLines = [...data.lines];
        if (product) {
            newLines[index].product_id = product.id;
            newLines[index].unit_cost = product.cost_price || '0.00';
            newLines[index].tracking_type = product.tracking_type;
            newLines[index].serial_ids = [];
            newLines[index].serial_id = null;
            if (product.tracking_type === 'serial') {
                newLines[index].quantity = 0;
            }
        } else {
            newLines[index].product_id = '';
            newLines[index].tracking_type = 'none';
        }
        setData('lines', newLines);
    };

    const handleSerialToggle = (index, serialId) => {
        const newLines = [...data.lines];
        const currentIds = [...(newLines[index].serial_ids || [])];
        const existsIdx = currentIds.indexOf(serialId);

        if (existsIdx > -1) {
            currentIds.splice(existsIdx, 1);
        } else {
            currentIds.push(serialId);
        }

        newLines[index].serial_ids = currentIds;
        newLines[index].quantity = currentIds.length;
        newLines[index].serial_id = currentIds[0] || null;

        setData('lines', newLines);
    };

    const handleLineChange = (index, field, value) => {
        const newLines = [...data.lines];
        newLines[index][field] = value;
        setData('lines', newLines);
    };

    const handleSubmit = (autoPost = true) => {
        transform((prevData) => ({
            ...prevData,
            auto_post: autoPost,
        }));
        post('/inventory/damaged');
    };

    const totalQty = data.lines.reduce((acc, l) => acc + (parseFloat(l.quantity) || 0), 0);
    const totalCost = data.lines.reduce((acc, l) => {
        const q = parseFloat(l.quantity) || 0;
        const c = parseFloat(l.unit_cost) || 0;
        return acc + (q * c);
    }, 0);

    return (
        <AppLayout title="إضافة مخزون تالف">
            <Head title="إضافة مخزون تالف" />

            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-[#475467] mb-1">
                        <Link href="/inventory" className="hover:text-[#2167B2] transition">المخازن</Link>
                        <span>/</span>
                        <Link href="/inventory/damaged" className="hover:text-[#2167B2] transition">المخزون التالف</Link>
                        <span>/</span>
                        <span className="text-[#172033] font-bold">سند تالف جديد</span>
                    </div>
                    <h2 className="text-xl font-extrabold text-[#172033] flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-rose-600">
                            <AlertTriangle size={20} />
                        </div>
                        <span>تسجيل مخزون تالف (إثبات التالف وخصم المخزون)</span>
                    </h2>
                </div>

                <Link
                    href="/inventory/damaged"
                    className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] font-bold text-xs border border-[#D5DEE8] shadow-xs transition"
                >
                    <ArrowRight size={15} />
                    <span>العودة للقائمة</span>
                </Link>
            </div>

            {Object.keys(errors).length > 0 && (
                <div className="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-xs">
                    <div className="flex items-center gap-2 font-bold mb-1">
                        <AlertCircle size={18} className="text-rose-600" />
                        <span>يرجى تصحيح الأخطاء التالية:</span>
                    </div>
                    <ul className="list-disc list-inside space-y-1 mr-4 text-xs font-medium">
                        {Object.values(errors).map((err, i) => (
                            <li key={i}>{err}</li>
                        ))}
                    </ul>
                </div>
            )}

            <form onSubmit={(e) => { e.preventDefault(); handleSubmit(true); }}>
                {/* Header Info Card */}
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-5 mb-6 shadow-xs">
                    <h3 className="text-sm font-bold text-[#172033] mb-4 pb-3 border-b border-[#D5DEE8] flex items-center gap-2">
                        <WarehouseIcon className="text-rose-600" size={18} />
                        <span>بيانات سند التالف والمستودع</span>
                    </h3>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-[#172033] mb-1.5">
                                المستودع <span className="text-rose-500">*</span>
                            </label>
                            <select
                                value={data.warehouse_id}
                                onChange={(e) => setData('warehouse_id', e.target.value)}
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none font-bold"
                                required
                            >
                                <option value="">اختر المستودع...</option>
                                {warehouses?.map((w) => (
                                    <option key={w.id} value={w.id}>{w.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-[#172033] mb-1.5">
                                تاريخ الإثبات <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                value={data.date}
                                onChange={(e) => setData('date', e.target.value)}
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none font-mono font-bold"
                                required
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-[#172033] mb-1.5">نوع التلف</label>
                            <select
                                value={data.damage_type}
                                onChange={(e) => setData('damage_type', e.target.value)}
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none font-bold"
                            >
                                <option value="normal">تلف عادي (ضمن النسب المسموحة)</option>
                                <option value="abnormal">تلف غير عادي (قوة قاهرة / إهمال)</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-[#172033] mb-1.5">المبلغ المسترد / تعويض التأمين (SAR)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.recovered_amount}
                                onChange={(e) => setData('recovered_amount', e.target.value)}
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none font-mono"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="block text-xs font-bold text-[#172033] mb-1.5">ملاحظات / سبب التلف:</label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder="كسر، عيب مصنعي، سوء تخزين..."
                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none"
                            />
                        </div>
                    </div>
                </div>

                {/* Lines Box Card */}
                <div className="bg-[#FFFFFF] border border-[#D5DEE8] rounded-xl p-5 mb-6 shadow-xs">
                    <div className="flex items-center justify-between pb-3 mb-4 border-b border-[#D5DEE8]">
                        <h3 className="text-sm font-bold text-[#172033] flex items-center gap-2">
                            <span>الأصناف التالفة</span>
                            <span className="text-xs px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-mono tabular-nums font-bold">
                                {data.lines.length} أسطر
                            </span>
                        </h3>

                        <button
                            type="button"
                            onClick={addLine}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>إضافة سطر</span>
                        </button>
                    </div>

                    <div className="space-y-4">
                        {data.lines.map((line, idx) => {
                            const availableSerials = (warehouseSerials[line.product_id] || []);

                            return (
                                <div key={idx} className="p-4 rounded-xl bg-[#F8FAFC] border border-[#D5DEE8] space-y-3">
                                    <div className="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                        <div className="sm:col-span-5">
                                            <label className="block text-xs font-bold text-[#172033] mb-1">المنتج:</label>
                                            <select
                                                value={line.product_id}
                                                onChange={(e) => handleProductChange(idx, e.target.value)}
                                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm text-[#172033] focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2] focus:outline-none font-bold"
                                                required
                                            >
                                                <option value="">اختر المنتج...</option>
                                                {products?.map((p) => (
                                                    <option key={p.id} value={p.id}>
                                                        {p.name} [{p.sku}] {p.tracking_type === 'serial' ? '(سيريال)' : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>

                                        <div className="sm:col-span-2">
                                            <label className="block text-xs font-bold text-[#172033] mb-1">
                                                {line.tracking_type === 'serial' ? 'الكمية (المحددة بالسيريال):' : 'الكمية التالفة:'}
                                            </label>
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                value={line.quantity}
                                                readOnly={line.tracking_type === 'serial'}
                                                onChange={(e) => handleLineChange(idx, 'quantity', e.target.value)}
                                                className={`w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm font-mono tabular-nums font-bold text-[#172033] focus:outline-none ${
                                                    line.tracking_type === 'serial' ? 'bg-[#F1F5F9] cursor-not-allowed text-rose-700' : 'focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2]'
                                                }`}
                                                required
                                            />
                                        </div>

                                        <div className="sm:col-span-2">
                                            <label className="block text-xs font-bold text-[#172033] mb-1">تكلفة الوحدة (SAR):</label>
                                            <input
                                                type="number"
                                                step="0.0001"
                                                min="0"
                                                value={line.unit_cost}
                                                onChange={(e) => handleLineChange(idx, 'unit_cost', e.target.value)}
                                                className="w-full bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg px-3 py-2 text-sm font-mono tabular-nums font-bold text-[#172033] focus:outline-none focus:border-[#2167B2] focus:ring-1 focus:ring-[#2167B2]"
                                            />
                                        </div>

                                        <div className="sm:col-span-2">
                                            <label className="block text-xs font-bold text-[#172033] mb-1">خسارة التالف:</label>
                                            <div className="px-3 py-2 bg-[#FFFFFF] border border-[#D5DEE8] rounded-lg text-sm font-mono tabular-nums font-bold text-rose-700">
                                                {((parseFloat(line.quantity) || 0) * (parseFloat(line.unit_cost) || 0)).toFixed(2)} SAR
                                            </div>
                                        </div>

                                        <div className="sm:col-span-1 flex justify-end">
                                            <button
                                                type="button"
                                                onClick={() => removeLine(idx)}
                                                disabled={data.lines.length <= 1}
                                                className="p-2 rounded-lg text-[#64748B] hover:text-rose-600 hover:bg-rose-50 transition disabled:opacity-30 disabled:cursor-not-allowed"
                                                title="حذف السطر"
                                            >
                                                <Trash2 size={16} />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Serial Selection */}
                                    {line.tracking_type === 'serial' && (
                                        <div className="p-3 bg-rose-50/50 border border-rose-200 rounded-xl">
                                            <div className="flex items-center justify-between mb-2">
                                                <span className="text-xs font-bold text-[#172033] flex items-center gap-1.5">
                                                    <Smartphone size={14} className="text-rose-600" />
                                                    <span>اختر الأجهزة التالفة من المخزن لنقل حالتها إلى تالف (damaged):</span>
                                                </span>
                                                <span className="text-xs font-mono tabular-nums text-rose-700 font-bold">
                                                    {line.serial_ids?.length || 0} أجهزة محددة
                                                </span>
                                            </div>

                                            {availableSerials.length === 0 ? (
                                                <div className="text-xs text-[#64748B] py-2">
                                                    لا توجد أجهزة متوفرة في هذا المستودع لهذا المنتج حالياً.
                                                </div>
                                            ) : (
                                                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 max-h-36 overflow-y-auto p-1">
                                                    {availableSerials.map((s) => {
                                                        const isSelected = (line.serial_ids || []).includes(s.id);
                                                        return (
                                                            <button
                                                                type="button"
                                                                key={s.id}
                                                                onClick={() => handleSerialToggle(idx, s.id)}
                                                                className={`p-2 rounded-lg text-right border text-xs font-mono tabular-nums transition flex items-center justify-between ${
                                                                    isSelected
                                                                        ? 'bg-rose-700 border-rose-700 text-white font-bold shadow-xs'
                                                                        : 'bg-[#FFFFFF] border-[#D5DEE8] text-[#172033] hover:border-rose-600'
                                                                }`}
                                                            >
                                                                <span className="truncate">{s.serial_number}</span>
                                                                {isSelected && <Check size={14} className="text-white shrink-0 mr-1" />}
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

                    <div className="mt-6 pt-4 border-t border-[#D5DEE8] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div className="flex items-center gap-6 text-xs">
                            <span className="text-[#475467] font-bold">
                                عدد البنود: <strong className="text-[#172033] font-mono tabular-nums">{data.lines.length}</strong>
                            </span>
                            <span className="text-[#475467] font-bold">
                                إجمالي الكميات: <strong className="text-[#172033] font-mono tabular-nums font-bold">{totalQty.toFixed(2)}</strong>
                            </span>
                            <span className="text-[#475467] font-bold">
                                إجمالي خسارة التالف: <strong className="text-rose-700 font-mono tabular-nums font-black text-sm">{totalCost.toFixed(2)} SAR</strong>
                            </span>
                        </div>

                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(false)}
                                className="px-4 py-2 rounded-lg bg-[#FFFFFF] hover:bg-[#F1F5F9] text-[#172033] font-bold text-xs border border-[#D5DEE8] shadow-xs transition flex items-center gap-1.5"
                            >
                                <Save size={15} />
                                <span>حفظ كمسودة</span>
                            </button>

                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleSubmit(true)}
                                className="px-5 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5"
                            >
                                <Send size={15} />
                                <span>حفظ وإثبات التالف</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
