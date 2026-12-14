import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import ReportFilters from '@/Components/Reports/ReportFilters';
import ReportDataTable from '@/Components/Reports/ReportDataTable';
import { Edit3, X } from 'lucide-react';

export default function PriceListReport({ groups = [], rows = [], filters = {} }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [editing, setEditing] = useState(null);
    const [groupId, setGroupId] = useState('');
    const [newPrice, setNewPrice] = useState('');
    const [saving, setSaving] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');

    const applyFilters = () => {
        router.get('/reports/price-list', { search: search || undefined }, { preserveState: true });
    };

    const openEdit = (row) => {
        setEditing(row);
        setGroupId('');
        setNewPrice(String(Number(row.selling_price || 0)));
        setErrorMsg('');
    };

    const onGroupChange = (val) => {
        setGroupId(val);
        if (!editing) return;
        const raw = val ? editing[`group_${val}`] : editing.selling_price;
        setNewPrice(raw !== null && raw !== undefined ? String(Number(raw)) : String(Number(editing.selling_price || 0)));
    };

    const submitPrice = async (e) => {
        e.preventDefault();
        if (!editing) return;
        setSaving(true);
        setErrorMsg('');
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`/reports/price-list/${editing.id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    selling_price: newPrice,
                    selling_price_group_id: groupId ? Number(groupId) : null,
                }),
            });
            if (res.ok) {
                setEditing(null);
                router.reload({ only: ['rows'] });
            } else {
                const body = await res.json().catch(() => ({}));
                setErrorMsg(body.message || 'تعذر حفظ السعر. تحقق من الصلاحيات.');
            }
        } finally {
            setSaving(false);
        }
    };

    const groupColumns = groups.map((g) => ({
        key: `group_${g.id}`,
        label: g.name,
        type: 'currency',
    }));

    const columns = [
        { key: 'sku', label: 'الكود' },
        { key: 'name', label: 'المنتج' },
        { key: 'category', label: 'التصنيف' },
        { key: 'selling_price', label: 'السعر الافتراضي', type: 'currency' },
        ...groupColumns,
        {
            key: 'actions',
            label: 'تعديل',
            sortable: false,
            render: (row) => (
                <button
                    type="button"
                    onClick={() => openEdit(row)}
                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-[#FF6A00] text-white text-xs hover:bg-[#e55f00] cursor-pointer"
                >
                    <Edit3 className="w-3.5 h-3.5" />
                    <span>تعديل السعر</span>
                </button>
            ),
        },
    ];

    return (
        <ReportsLayout title="تقرير قوائم الأسعار" subtitle="عرض وتحديث أسعار البيع الافتراضية وأسعار مجموعات البيع">
            <ReportFilters
                showDates={false}
                showBranch={false}
                onApply={applyFilters}
                onReset={() => router.get('/reports/price-list')}
            >
                <div>
                    <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">بحث بالمنتج أو الكود</label>
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="ابحث..."
                        className="h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A]"
                    />
                </div>
            </ReportFilters>

            <ReportDataTable columns={columns} rows={rows} exportFilename="price-list" />

            {editing && (
                <div className="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" dir="rtl">
                    <form onSubmit={submitPrice} className="bg-white rounded-xl border border-[#D5DEE8] max-w-sm w-full p-5 space-y-4">
                        <div className="flex items-center justify-between border-b pb-3">
                            <h2 className="text-base font-bold text-[#0B1F3A]">تعديل سعر المنتج</h2>
                            <button type="button" onClick={() => setEditing(null)} className="text-[#64748B] hover:text-[#0B1F3A] cursor-pointer">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="text-xs text-[#64748B]">
                            المنتج: <strong className="text-[#0B1F3A]">{editing.name}</strong>
                        </div>
                        {groups.length > 0 && (
                            <div>
                                <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">قائمة السعر</label>
                                <select
                                    value={groupId}
                                    onChange={(e) => onGroupChange(e.target.value)}
                                    className="w-full h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A] bg-white"
                                >
                                    <option value="">السعر الافتراضي للمنتج</option>
                                    {groups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}
                        <div>
                            <label className="block text-xs font-semibold text-[#0B1F3A] mb-1">السعر الجديد (SAR)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                required
                                value={newPrice}
                                onChange={(e) => setNewPrice(e.target.value)}
                                className="w-full h-9 px-3 border border-[#D5DEE8] rounded-lg text-xs text-[#0B1F3A]"
                            />
                        </div>
                        {errorMsg && <div className="text-xs text-rose-700 font-semibold">{errorMsg}</div>}
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setEditing(null)}
                                className="px-3 py-2 rounded-lg border border-[#D5DEE8] text-xs font-semibold cursor-pointer"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={saving}
                                className="px-4 py-2 rounded-lg bg-[#FF6A00] text-white text-xs font-semibold hover:bg-[#e55f00] cursor-pointer disabled:opacity-50"
                            >
                                {saving ? 'جاري الحفظ...' : 'حفظ السعر'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </ReportsLayout>
    );
}
