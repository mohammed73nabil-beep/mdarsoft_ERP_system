import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { Award, Plus, Edit, Trash2, X, ArrowRight } from 'lucide-react';

function AuxModal({ title, isOpen, onClose, children }) {
    if (!isOpen) return null;
    return (
        <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 shadow-xl relative animate-in fade-in zoom-in duration-150">
                <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <Award size={16} className="text-[#1E6CB6]" />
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

export default function Brands({ brands }) {
    const { auth, flash } = usePage().props;
    const perms = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || perms.includes('brands.create');
    const canEdit   = isAdmin || perms.includes('brands.edit');
    const canDelete = isAdmin || perms.includes('brands.delete');

    const [isOpen, setIsOpen]       = useState(false);
    const [editing, setEditing]     = useState(null);

    const form = useForm({ name: '', description: '', is_active: true });

    const openCreate = () => {
        setEditing(null);
        form.setData({ name: '', description: '', is_active: true });
        setIsOpen(true);
    };

    const openEdit = (b) => {
        setEditing(b);
        form.setData({ name: b.name, description: b.description || '', is_active: Boolean(b.is_active) });
        setIsOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            form.put(`/products/brands/${editing.id}`, { onSuccess: () => setIsOpen(false) });
        } else {
            form.post('/products/brands', { onSuccess: () => setIsOpen(false) });
        }
    };

    const handleDelete = (id) => {
        if (confirm('هل أنت متأكد من حذف هذه العلامة التجارية؟')) {
            form.delete(`/products/brands/${id}`);
        }
    };

    return (
        <AppLayout title="إدارة العلامات التجارية">
            <Head title="العلامات التجارية" />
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
                        <span className="text-slate-800 font-bold">العلامات التجارية</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <Award className="text-[#1E6CB6]" size={22} />
                        <span>العلامات التجارية (Brands)</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5">
                    {canCreate && (
                        <button
                            onClick={openCreate}
                            className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>إضافة علامة تجارية</span>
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
                            <th className="py-3 px-4">اسم العلامة</th>
                            <th className="py-3 px-4">الوصف</th>
                            <th className="py-3 px-4 text-center">عدد المنتجات</th>
                            <th className="py-3 px-4 text-center">الحالة</th>
                            <th className="py-3 px-4 text-left">خيارات</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {brands && brands.length > 0 ? brands.map((b) => (
                            <tr key={b.id} className="hover:bg-slate-50/60 transition">
                                <td className="py-3 px-4 font-bold text-slate-900 text-xs">{b.name}</td>
                                <td className="py-3 px-4 text-slate-500 text-xs">{b.description || '—'}</td>
                                <td className="py-3 px-4 text-center">
                                    <span className="font-mono font-bold text-[#1E6CB6] bg-blue-50 px-2 py-0.5 rounded-lg border border-blue-100 text-xs">
                                        {b.products_count || 0}
                                    </span>
                                </td>
                                <td className="py-3 px-4 text-center">
                                    <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold border ${b.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`}>
                                        {b.is_active ? 'نشطة' : 'معطلة'}
                                    </span>
                                </td>
                                <td className="py-3 px-4 text-left">
                                    <div className="flex items-center justify-end gap-1.5">
                                        {canEdit && (
                                            <button
                                                onClick={() => openEdit(b)}
                                                className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                title="تعديل"
                                            >
                                                <Edit size={14} />
                                            </button>
                                        )}
                                        {canDelete && (
                                            <button
                                                onClick={() => handleDelete(b.id)}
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
                                <td colSpan={5} className="py-12 text-center text-slate-500 text-xs font-medium">
                                    لا توجد علامات تجارية مسجلة حالياً.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <AuxModal title={editing ? 'تعديل علامة تجارية' : 'إضافة علامة تجارية جديدة'} isOpen={isOpen} onClose={() => setIsOpen(false)}>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-800 mb-1.5">
                            اسم العلامة التجارية <span className="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            placeholder="مثال: Apple, Samsung, Anker"
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                        {form.errors.name && <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.name}</div>}
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-800 mb-1.5">الوصف والملاحظات</label>
                        <textarea
                            rows={2}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder="ملاحظات اختيارية..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            id="brand_active"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                        />
                        <label htmlFor="brand_active" className="text-xs font-bold text-slate-800 cursor-pointer">العلامة نشطة ومتاحة للاختيار</label>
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
