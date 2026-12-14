import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { Ruler, Plus, Edit, Trash2, X, ArrowRight, Info } from 'lucide-react';

function AuxModal({ title, isOpen, onClose, children }) {
    if (!isOpen) return null;
    return (
        <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-lg p-6 shadow-xl relative animate-in fade-in zoom-in duration-150">
                <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <Ruler size={16} className="text-[#1E6CB6]" />
                        <span>{title}</span>
                    </h3>
                    <button onClick={onClose} className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition">
                        <X size={16} />
                    </button>
                </div>
                {children}
            </div>
        </div>
    );
}

export default function Units({ units }) {
    const { auth, flash } = usePage().props;
    const perms = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || perms.includes('units.create');
    const canEdit   = isAdmin || perms.includes('units.edit');
    const canDelete = isAdmin || perms.includes('units.delete');

    const [isOpen, setIsOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const form = useForm({
        name: '', symbol: '', base_unit_id: '', operator: '*',
        operation_value: '', allow_decimal: true, is_active: true,
    });

    const openCreate = () => {
        setEditing(null);
        form.setData({ name: '', symbol: '', base_unit_id: '', operator: '*', operation_value: '', allow_decimal: true, is_active: true });
        setIsOpen(true);
    };

    const openEdit = (u) => {
        setEditing(u);
        form.setData({
            name: u.name, symbol: u.symbol || '', base_unit_id: u.base_unit_id || '',
            operator: u.operator || '*', operation_value: u.operation_value || '',
            allow_decimal: Boolean(u.allow_decimal), is_active: Boolean(u.is_active),
        });
        setIsOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            form.put(`/products/units/${editing.id}`, { onSuccess: () => setIsOpen(false) });
        } else {
            form.post('/products/units', { onSuccess: () => setIsOpen(false) });
        }
    };

    const handleDelete = (id) => {
        if (confirm('هل أنت متأكد من حذف هذه الوحدة؟')) {
            form.delete(`/products/units/${id}`);
        }
    };

    const baseUnits = units ? units.filter(u => !u.base_unit_id) : [];

    return (
        <AppLayout title="إدارة وحدات القياس">
            <Head title="وحدات القياس" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold shadow-2xs">
                    {flash.success}
                </div>
            )}
            {flash?.error && (
                <div className="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold shadow-2xs">
                    {flash.error}
                </div>
            )}

            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">وحدات القياس</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <Ruler className="text-[#1E6CB6]" size={22} />
                        <span>وحدات القياس والتحويل</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5">
                    {canCreate && (
                        <button
                            onClick={openCreate}
                            className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>إضافة وحدة قياس</span>
                        </button>
                    )}
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight size={14} />
                        <span>المنتجات</span>
                    </Link>
                </div>
            </div>

            {/* Table */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <table className="w-full text-right text-xs">
                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th className="py-3 px-4">اسم الوحدة</th>
                            <th className="py-3 px-4">الرمز</th>
                            <th className="py-3 px-4">الوحدة الأساسية</th>
                            <th className="py-3 px-4 text-center">معادلة التحويل</th>
                            <th className="py-3 px-4 text-center">كسور عشريّة</th>
                            <th className="py-3 px-4 text-center">عدد المنتجات</th>
                            <th className="py-3 px-4 text-center">الحالة</th>
                            <th className="py-3 px-4 text-left">خيارات</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {units && units.length > 0 ? units.map((u) => (
                            <tr key={u.id} className="hover:bg-slate-50/60 transition">
                                <td className="py-3 px-4 font-bold text-slate-900 text-xs">{u.name}</td>
                                <td className="py-3 px-4 text-slate-600 font-mono font-semibold">{u.symbol || '—'}</td>
                                <td className="py-3 px-4 text-slate-700 font-medium">
                                    {u.base_unit?.name || <span className="text-slate-400 italic text-[11px]">وحدة أساسية</span>}
                                </td>
                                <td className="py-3 px-4 text-center font-mono font-bold text-[#1E6CB6] text-xs">
                                    {u.base_unit_id && u.operation_value
                                        ? `1 ${u.name} = ${u.operation_value} ${u.operator === '*' ? '×' : '÷'} ${u.base_unit?.name || '?'}`
                                        : '—'}
                                </td>
                                <td className="py-3 px-4 text-center">
                                    <span className={`px-2 py-0.5 rounded-full text-xs font-bold border ${u.allow_decimal ? 'bg-blue-50 text-[#1E6CB6] border-blue-200' : 'bg-slate-100 text-slate-600 border-slate-200'}`}>
                                        {u.allow_decimal ? 'نعم' : 'لا'}
                                    </span>
                                </td>
                                <td className="py-3 px-4 text-center">
                                    <span className="font-mono font-bold text-[#1E6CB6] bg-blue-50 px-2 py-0.5 rounded-lg border border-blue-100 text-xs">
                                        {u.products_count || 0}
                                    </span>
                                </td>
                                <td className="py-3 px-4 text-center">
                                    <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold border ${u.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`}>
                                        {u.is_active ? 'نشطة' : 'معطلة'}
                                    </span>
                                </td>
                                <td className="py-3 px-4 text-left">
                                    <div className="flex items-center justify-end gap-1.5">
                                        {canEdit && (
                                            <button
                                                onClick={() => openEdit(u)}
                                                className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                title="تعديل"
                                            >
                                                <Edit size={14} />
                                            </button>
                                        )}
                                        {canDelete && (
                                            <button
                                                onClick={() => handleDelete(u.id)}
                                                className="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition"
                                                title="حذف"
                                            >
                                                <Trash2 size={14} />
                                            </button>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        )) : (
                            <tr>
                                <td colSpan={8} className="py-12 text-center text-slate-500 text-xs font-medium">
                                    لا توجد وحدات قياس مسجلة حالياً.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <AuxModal title={editing ? 'تعديل وحدة قياس' : 'إضافة وحدة قياس جديدة'} isOpen={isOpen} onClose={() => setIsOpen(false)}>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                اسم الوحدة <span className="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                required
                                value={form.data.name}
                                onChange={e => form.setData('name', e.target.value)}
                                placeholder="مثال: قطعة، كرتون، كجم"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                            {form.errors.name && <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.name}</div>}
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-800 mb-1.5">الرمز (اختياري)</label>
                            <input
                                type="text"
                                value={form.data.symbol}
                                onChange={e => form.setData('symbol', e.target.value)}
                                placeholder="مثال: pcs, box"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>
                    </div>

                    <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div className="flex items-center gap-1.5 text-slate-700 text-xs font-bold">
                            <Info size={14} className="text-[#1E6CB6]" />
                            <span>التحويل من وحدة أساسية (للوحدات الفرعية والمركبة)</span>
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">الوحدة الأساسية</label>
                            <select
                                value={form.data.base_unit_id}
                                onChange={e => form.setData('base_unit_id', e.target.value)}
                                className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6] transition"
                            >
                                <option value="">— لا شيء (هذه الوحدة أساسية بذاتها) —</option>
                                {baseUnits.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                        </div>
                        {form.data.base_unit_id && (
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1">العملية الرياضية</label>
                                    <select
                                        value={form.data.operator}
                                        onChange={e => form.setData('operator', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6] transition"
                                    >
                                        <option value="*">× ضرب (مثل الكرتون يحتوي على عدة قطع)</option>
                                        <option value="/">÷ قسمة</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1">معامل التحويل (القيمة)</label>
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0.0001"
                                        value={form.data.operation_value}
                                        onChange={e => form.setData('operation_value', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 font-mono font-bold focus:outline-none focus:border-[#1E6CB6] transition"
                                        placeholder="مثال: 12"
                                    />
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="flex gap-4">
                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={form.data.allow_decimal}
                                onChange={e => form.setData('allow_decimal', e.target.checked)}
                                className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                            <span className="text-xs font-bold text-slate-800">يسمح بالكسور العشرية</span>
                        </label>
                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={e => form.setData('is_active', e.target.checked)}
                                className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                            <span className="text-xs font-bold text-slate-800">نشطة</span>
                        </label>
                    </div>

                    <div className="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={() => setIsOpen(false)}
                            className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 transition"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold shadow-xs transition disabled:opacity-50"
                        >
                            {form.processing ? 'جارِ الحفظ...' : 'حفظ'}
                        </button>
                    </div>
                </form>
            </AuxModal>
        </AppLayout>
    );
}
