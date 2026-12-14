import React, { useState, useMemo } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { ClipboardCheck, Search, RotateCcw, CheckCircle2, AlertTriangle } from 'lucide-react';

export default function StocktakingSession({ items = [], filters, warehouses, categories }) {
    const pageErrors = usePage().props.errors || {};
    const [warehouseId, setWarehouseId] = useState(filters?.warehouse_id || '');
    const [categoryId, setCategoryId] = useState(filters?.category_id || '');
    const [search, setSearch] = useState(filters?.search || '');
    const [actualCounts, setActualCounts] = useState(() => {
        const init = {};
        items.forEach((it) => {
            init[it.id] = it.book_qty;
        });
        return init;
    });

    const { data, setData, post, processing } = useForm({
        warehouse_id: filters?.warehouse_id || '',
        adjustment_date: new Date().toISOString().slice(0, 10),
        notes: 'تسوية جرد فعلي',
        lines: [],
    });

    const handleFilter = (e) => {
        e?.preventDefault();
        router.get('/inventory/stocktaking-session', {
            warehouse_id: warehouseId || undefined,
            category_id: categoryId || undefined,
            search: search || undefined,
        }, { preserveState: false });
    };

    const handleReset = () => {
        setWarehouseId('');
        setCategoryId('');
        setSearch('');
        router.get('/inventory/stocktaking-session');
    };

    const handleCountChange = (id, val) => {
        setActualCounts((prev) => ({
            ...prev,
            [id]: val === '' ? '' : Number(val),
        }));
    };

    const diffSummary = useMemo(() => {
        let changed = 0;
        let surplus = 0;
        let shortage = 0;
        items.forEach((it) => {
            const actual = actualCounts[it.id] ?? it.book_qty;
            if (actual === '' || Number.isNaN(Number(actual))) return;
            const diff = Number(actual) - Number(it.book_qty);
            if (Math.abs(diff) >= 0.0001) {
                changed++;
                if (diff > 0) surplus += diff;
                else shortage += Math.abs(diff);
            }
        });
        return { changed, surplus, shortage };
    }, [items, actualCounts]);

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!warehouseId) return;

        const lines = items
            .map((it) => {
                const counted = actualCounts[it.id] === '' || actualCounts[it.id] === undefined ? it.book_qty : Number(actualCounts[it.id]);
                return {
                    product_id: it.product_id,
                    variation_id: it.variation_id || null,
                    counted_quantity: counted,
                    actual_qty: counted,
                };
            })
            .filter((line, idx) => Math.abs(line.counted_quantity - Number(items[idx].book_qty)) >= 0.0001);

        if (lines.length === 0) return;

        router.post('/inventory/stocktaking-session', {
            warehouse_id: warehouseId,
            date: data.adjustment_date,
            adjustment_date: data.adjustment_date,
            notes: data.notes,
            lines,
        });
    };

    return (
        <AppLayout title="جلسة الجرد الفعلي وتسوية الفروقات">
            <Head title="جلسة الجرد الفعلي وتسوية الفروقات" />

            <div className="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div className="text-xs text-[#64748B] mb-1">المخازن / تقارير الجرد / جلسة الجرد الفعلي</div>
                    <h1 className="text-xl font-bold text-[#172033] flex items-center gap-2">
                        <ClipboardCheck className="text-[#2167B2]" size={22} />
                        جلسة الجرد الفعلي وترحيل الفروقات
                    </h1>
                    <p className="text-xs text-[#475467] mt-0.5">
                        أدخل العدد الفعلي المجرود للأصناف ليتم احتساب الفروقات وترحيل سندات التسوية آلياً.
                    </p>
                </div>
            </div>

            {Object.keys(pageErrors).length > 0 && (
                <div className="mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs font-semibold flex items-center gap-2">
                    <AlertTriangle size={16} className="shrink-0" />
                    <span>{Object.values(pageErrors)[0]}</span>
                </div>
            )}

            {/* Filters */}
            <form onSubmit={handleFilter} className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-5 shadow-xs">
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label className="block text-xs font-semibold text-[#172033] mb-1.5">المستودع (مطلوب) *</label>
                        <select
                            value={warehouseId}
                            onChange={(e) => setWarehouseId(e.target.value)}
                            className="w-full h-10 px-3 bg-white border border-[#D5DEE8] rounded-lg text-sm text-[#172033] focus:border-[#2167B2]"
                        >
                            <option value="">— اختر المستودع —</option>
                            {warehouses?.map((w) => (
                                <option key={w.id} value={w.id}>{w.name}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-semibold text-[#172033] mb-1.5">التصنيف</label>
                        <select
                            value={categoryId}
                            onChange={(e) => setCategoryId(e.target.value)}
                            className="w-full h-10 px-3 bg-white border border-[#D5DEE8] rounded-lg text-sm text-[#172033] focus:border-[#2167B2]"
                        >
                            <option value="">جميع التصنيفات</option>
                            {categories?.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="block text-xs font-semibold text-[#172033] mb-1.5">بحث بالاسم أو SKU</label>
                        <div className="relative">
                            <Search size={15} className="absolute right-3 top-3 text-[#64748B]" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="ابحث..."
                                className="w-full h-10 pr-9 pl-3 bg-white border border-[#D5DEE8] rounded-lg text-sm text-[#172033] focus:border-[#2167B2]"
                            />
                        </div>
                    </div>
                    <div className="flex items-end gap-2">
                        <button
                            type="submit"
                            className="flex-1 h-10 bg-inv-brand-orange hover:bg-inv-brand-orange-hover text-white font-bold rounded-lg text-sm transition"
                        >
                            عرض الأصناف
                        </button>
                        <button
                            type="button"
                            onClick={handleReset}
                            className="h-10 px-3 bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475467] rounded-lg transition"
                            title="إعادة تعيين"
                        >
                            <RotateCcw size={16} />
                        </button>
                    </div>
                </div>
            </form>

            {!filters?.warehouse_id ? (
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-10 text-center text-[#64748B] text-sm">
                    الرجاء اختيار المستودع أولاً لعرض الأصناف وبدء جلسة الجرد الفعلي.
                </div>
            ) : (
                <form onSubmit={handleSubmit}>
                    {/* Summary & Posting Bar */}
                    <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 mb-4 flex flex-wrap items-center justify-between gap-4">
                        <div className="flex flex-wrap items-center gap-4 text-xs">
                            <span className="px-3 py-1.5 rounded-lg bg-[#F1F5F9] text-[#172033] font-bold">
                                أصناف بفروقات: {diffSummary.changed}
                            </span>
                            <span className="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold">
                                إجمالي الزيادة: +{diffSummary.surplus}
                            </span>
                            <span className="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 font-bold">
                                إجمالي العجز: -{diffSummary.shortage}
                            </span>
                        </div>
                        <div className="flex items-center gap-3">
                            <input
                                type="date"
                                value={data.adjustment_date}
                                onChange={(e) => setData('adjustment_date', e.target.value)}
                                className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs"
                            />
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder="ملاحظات التسوية"
                                className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs w-48"
                            />
                            <button
                                type="submit"
                                disabled={processing || diffSummary.changed === 0}
                                className="h-9 px-4 bg-[#2167B2] hover:bg-[#184f8a] disabled:opacity-50 text-white font-bold rounded-lg text-xs flex items-center gap-1.5 transition"
                            >
                                <CheckCircle2 size={15} />
                                ترحيل الفروقات للمخزون
                            </button>
                        </div>
                    </div>

                    <div className="bg-white border border-[#D5DEE8] rounded-xl overflow-hidden shadow-xs">
                        <div className="overflow-x-auto">
                            <table className="w-full text-right text-xs whitespace-nowrap border-collapse">
                                <thead className="bg-inv-table-header-dark text-white font-bold">
                                    <tr>
                                        <th className="py-2.5 px-3 w-12 text-center border-l border-white/20">#</th>
                                        <th className="py-2.5 px-3 border-l border-white/20">رمز الصنف (SKU)</th>
                                        <th className="py-2.5 px-3 border-l border-white/20">اسم المنتج</th>
                                        <th className="py-2.5 px-3 border-l border-white/20">التصنيف</th>
                                        <th className="py-2.5 px-3 border-l border-white/20">الوحدة</th>
                                        <th className="py-2.5 px-3 text-center border-l border-white/20">الرصيد الدفتري</th>
                                        <th className="py-2.5 px-3 text-center border-l border-white/20 w-36">العدد الفعلي</th>
                                        <th className="py-2.5 px-3 text-center w-28">الفرق (+/-)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#D5DEE8] text-[#172033]">
                                    {items.length === 0 ? (
                                        <tr>
                                            <td colSpan={8} className="text-center p-8 text-[#64748B]">
                                                لا توجد أصناف كمية في هذا المستودع.
                                            </td>
                                        </tr>
                                    ) : (
                                        items.map((it, idx) => {
                                            const actual = actualCounts[it.id] ?? it.book_qty;
                                            const diff = actual === '' ? 0 : Number(actual) - Number(it.book_qty);
                                            return (
                                                <tr key={it.id} className={idx % 2 === 0 ? 'bg-white' : 'bg-[#F7F9FC]'}>
                                                    <td className="p-2.5 text-center text-[#64748B] font-mono">{idx + 1}</td>
                                                    <td className="p-2.5 font-mono text-[#2167B2] font-semibold">{it.sku}</td>
                                                    <td className="p-2.5 font-bold">
                                                        {it.product_name}
                                                        {it.variation_name && (
                                                            <span className="text-[#2167B2] text-xs font-normal mr-1">({it.variation_name})</span>
                                                        )}
                                                    </td>
                                                    <td className="p-2.5 text-[#475467]">{it.category_name}</td>
                                                    <td className="p-2.5 text-[#475467]">{it.unit_name}</td>
                                                    <td className="p-2.5 text-center font-mono font-bold">{it.book_qty}</td>
                                                    <td className="p-2.5 text-center">
                                                        <input
                                                            type="number"
                                                            step="any"
                                                            min="0"
                                                            value={actual}
                                                            onChange={(e) => handleCountChange(it.id, e.target.value)}
                                                            className="w-28 h-8 px-2 text-center font-mono font-bold border border-[#D5DEE8] rounded focus:border-[#2167B2]"
                                                        />
                                                    </td>
                                                    <td className="p-2.5 text-center font-mono font-bold">
                                                        {Math.abs(diff) < 0.0001 ? (
                                                            <span className="text-[#64748B]">0</span>
                                                        ) : diff > 0 ? (
                                                            <span className="text-emerald-700">+{diff}</span>
                                                        ) : (
                                                            <span className="text-rose-700">{diff}</span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>
            )}
        </AppLayout>
    );
}
