import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Eye, X } from 'lucide-react';
import { formatSar } from '@/Components/Reports/formatters';

export default function DamagedStockReport({ records }) {
    const [selected, setSelected] = useState(null);
    const [loading, setLoading] = useState(false);

    const openDetails = async (id) => {
        setLoading(true);
        try {
            const res = await fetch(`/reports/damaged-stock/${id}`);
            if (res.ok) {
                setSelected(await res.json());
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout>
            <Head title="تقرير المخزون التالف" />
            <div className="mb-5" dir="rtl">
                <h1 className="text-xl font-bold text-[#172033]">تقرير المخزون التالف</h1>
            </div>
            <div className="bg-white border border-[#D5DEE8] rounded-xl overflow-hidden" dir="rtl">
                <table className="w-full text-right text-xs border-collapse">
                    <thead className="bg-[#0B1F3A] text-white font-bold">
                        <tr>
                            <th className="p-3">الرقم المرجعي</th>
                            <th className="p-3">التاريخ</th>
                            <th className="p-3">المستودع</th>
                            <th className="p-3">نوع التلف</th>
                            <th className="p-3 text-left">إجمالي التكلفة</th>
                            <th className="p-3">بواسطة</th>
                            <th className="p-3 text-center">التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#D5DEE8]">
                        {records.data?.length === 0 ? (
                            <tr><td colSpan={7} className="p-8 text-center text-[#64748B]">لا توجد سجلات.</td></tr>
                        ) : records.data?.map((r) => (
                            <tr key={r.id} className="even:bg-[#F7F9FC]">
                                <td className="p-3 font-mono text-[#2167B2] font-bold">{r.reference_number || r.id}</td>
                                <td className="p-3 font-mono">{r.date ? String(r.date).slice(0, 10) : '—'}</td>
                                <td className="p-3">{r.warehouse?.name}</td>
                                <td className="p-3">{r.damage_type === 'abnormal' ? 'غير عادي' : 'عادي'}</td>
                                <td className="p-3 text-left font-mono font-bold text-rose-700">{formatSar(r.total_cost || 0)}</td>
                                <td className="p-3">{r.creator?.name || '—'}</td>
                                <td className="p-3 text-center">
                                    <button
                                        type="button"
                                        onClick={() => openDetails(r.id)}
                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-[#0B1F3A] text-white text-xs hover:bg-[#142F54] cursor-pointer"
                                    >
                                        <Eye className="w-3.5 h-3.5" />
                                        <span>عرض</span>
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            {loading && (
                <div className="fixed inset-0 bg-black/30 flex items-center justify-center z-50 text-white text-sm font-bold">
                    جاري تحميل التفاصيل...
                </div>
            )}

            {selected && (
                <div className="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" dir="rtl">
                    <div className="bg-white rounded-xl border border-[#D5DEE8] max-w-2xl w-full p-5 space-y-4">
                        <div className="flex items-center justify-between border-b pb-3">
                            <h2 className="text-base font-bold text-[#0B1F3A]">
                                تفاصيل تسوية / إتلاف المخزون: {selected.reference_number}
                            </h2>
                            <button type="button" onClick={() => setSelected(null)} className="text-[#64748B] hover:text-[#0B1F3A] cursor-pointer">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div><span className="text-[#64748B]">التاريخ:</span> <strong className="font-mono">{selected.date?.slice(0, 10)}</strong></div>
                            <div><span className="text-[#64748B]">الفرع:</span> <strong>{selected.branch_name}</strong></div>
                            <div><span className="text-[#64748B]">المستودع:</span> <strong>{selected.warehouse_name}</strong></div>
                            <div><span className="text-[#64748B]">النوع:</span> <strong>{selected.damage_type}</strong></div>
                            <div><span className="text-[#64748B]">التكلفة:</span> <strong className="text-rose-700">{formatSar(selected.total_cost)}</strong></div>
                            <div><span className="text-[#64748B]">المسترد:</span> <strong>{formatSar(selected.recovered_amount)}</strong></div>
                        </div>
                        <div className="overflow-x-auto border rounded-lg">
                            <table className="w-full text-xs text-right">
                                <thead className="bg-slate-100 text-[#0B1F3A]">
                                    <tr>
                                        <th className="p-2">المنتج</th>
                                        <th className="p-2">الكود</th>
                                        <th className="p-2">الكمية</th>
                                        <th className="p-2">تكلفة الوحدة</th>
                                        <th className="p-2">الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {(selected.lines || []).map((l) => (
                                        <tr key={l.id}>
                                            <td className="p-2">{l.product_name}</td>
                                            <td className="p-2 font-mono">{l.sku}</td>
                                            <td className="p-2">{l.quantity}</td>
                                            <td className="p-2">{formatSar(l.unit_cost)}</td>
                                            <td className="p-2 font-semibold">{formatSar(l.total_cost)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
