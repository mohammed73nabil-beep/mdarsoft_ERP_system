import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    FolderTree,
    Plus,
    Edit,
    Trash2,
    X,
    ArrowRight,
    Package
} from 'lucide-react';

export default function Categories({ categories }) {
    const { auth, flash } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || userPermissions.includes('categories.create');
    const canEdit = isAdmin || userPermissions.includes('categories.edit');
    const canDelete = isAdmin || userPermissions.includes('categories.delete');

    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingCategory, setEditingCategory] = useState(null);

    const form = useForm({
        name: '',
        parent_id: '',
        description: '',
    });

    const openCreateModal = () => {
        setEditingCategory(null);
        form.setData({ name: '', parent_id: '', description: '' });
        setIsModalOpen(true);
    };

    const openEditModal = (cat) => {
        setEditingCategory(cat);
        form.setData({
            name: cat.name || '',
            parent_id: cat.parent_id || '',
            description: cat.description || '',
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingCategory) {
            form.put(`/products/categories/${editingCategory.id}`, {
                onSuccess: () => setIsModalOpen(false),
            });
        } else {
            form.post('/products/categories', {
                onSuccess: () => setIsModalOpen(false),
            });
        }
    };

    const handleDelete = (id) => {
        if (confirm('هل أنت متأكد من رغبتك في حذف هذا الصنف؟')) {
            form.delete(`/products/categories/${id}`);
        }
    };

    return (
        <AppLayout title="إدارة الأصناف (Categories)">
            <Head title="أصناف المنتجات" />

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
                        <span className="text-slate-800 font-bold">هيكل الأصناف</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <FolderTree className="text-[#1E6CB6]" size={22} />
                        <span>أصناف وتصنيفات المنتجات</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5">
                    {canCreate && (
                        <button
                            onClick={openCreateModal}
                            className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>إضافة صنف جديد</span>
                        </button>
                    )}
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition"
                    >
                        <ArrowRight size={14} />
                        <span>دليل المنتجات</span>
                    </Link>
                </div>
            </div>

            {/* Table Card */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <table className="w-full text-right text-xs">
                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th className="py-3 px-4">اسم الصنف</th>
                            <th className="py-3 px-4">الصنف الرئيسي (الأب)</th>
                            <th className="py-3 px-4">الوصف</th>
                            <th className="py-3 px-4 text-center">عدد المنتجات</th>
                            <th className="py-3 px-4 text-left">خيارات</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {categories && categories.length > 0 ? (
                            categories.map((c) => (
                                <tr key={c.id} className="hover:bg-slate-50/60 transition">
                                    <td className="py-3 px-4 font-bold text-slate-900 text-xs">{c.name}</td>
                                    <td className="py-3 px-4 text-slate-600 text-xs font-semibold">{c.parent?.name || '— صنف رئيسي —'}</td>
                                    <td className="py-3 px-4 text-slate-500 text-xs">{c.description || '—'}</td>
                                    <td className="py-3 px-4 text-center">
                                        <span className="font-mono font-bold text-[#1E6CB6] bg-blue-50 px-2 py-0.5 rounded-lg border border-blue-100 text-xs">
                                            {c.products_count || 0}
                                        </span>
                                    </td>
                                    <td className="py-3 px-4 text-left">
                                        <div className="flex items-center justify-end gap-1.5">
                                            {canEdit && (
                                                <button
                                                    onClick={() => openEditModal(c)}
                                                    className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                    title="تعديل"
                                                >
                                                    <Edit size={14} />
                                                </button>
                                            )}
                                            {canDelete && (
                                                <button
                                                    onClick={() => handleDelete(c.id)}
                                                    className="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition"
                                                    title="حذف"
                                                >
                                                    <Trash2 size={14} />
                                                </button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan={5} className="py-12 text-center text-slate-500 text-xs font-medium">
                                    لا توجد أصناف مسجلة حالياً. انقر على "إضافة صنف جديد" للبدء.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {/* Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 shadow-xl relative animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <FolderTree size={16} className="text-[#1E6CB6]" />
                                <span>{editingCategory ? 'تعديل صنف' : 'إضافة صنف جديد'}</span>
                            </h3>
                            <button
                                onClick={() => setIsModalOpen(false)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                    اسم الصنف <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="مثال: هواتف ذكية أو إلكترونيات"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                {form.errors.name && <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.name}</div>}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">الصنف الأب (للتصنيف الفرعي)</label>
                                <select
                                    value={form.data.parent_id}
                                    onChange={(e) => form.setData('parent_id', e.target.value)}
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                >
                                    <option value="">— صنف رئيسي (بدون أب) —</option>
                                    {categories
                                        .filter((c) => !editingCategory || c.id !== editingCategory.id)
                                        .map((c) => (
                                            <option key={c.id} value={c.id}>{c.name}</option>
                                        ))}
                                </select>
                                {form.errors.parent_id && <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.parent_id}</div>}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">الوصف والملاحظات</label>
                                <textarea
                                    rows={2}
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    placeholder="وصف مختصر للصنف..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                            </div>

                            <div className="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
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
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
