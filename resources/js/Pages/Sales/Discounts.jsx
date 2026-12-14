import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import DataTableToolbar from '@/Components/DataTableToolbar';
import { formatDate } from '@/Components/Sales/formatDate';
import {
    Percent,
    Plus,
    Trash2,
    Edit2,
    ArrowRight,
    CheckCircle2,
    X,
    Info,
    Ban,
    Search,
} from 'lucide-react';

export default function Discounts({
    discounts = {},
    branches = [],
    brands = [],
    categories = [],
    products = [],
    sellingPriceGroups = [],
    filters = {},
}) {
    const [showModal, setShowModal] = useState(false);
    const [editingDiscount, setEditingDiscount] = useState(null);
    const [selectedIds, setSelectedIds] = useState([]);
    const [search, setSearch] = useState(filters.search || '');

    const discountList = discounts?.data || (Array.isArray(discounts) ? discounts : []);

    // Common list tools: Columns visibility (Screen 14 reference columns)
    const [perPage, setPerPage] = useState(Number(filters.per_page || discounts.per_page || 15));
    const [columns, setColumns] = useState([
        { key: 'actions', label: 'خيار', visible: true },
        { key: 'name', label: 'الإسم', visible: true, accessor: d => d.name },
        { key: 'start_date', label: 'يبدأ في', visible: true, accessor: d => d.start_date || '-' },
        { key: 'end_date', label: 'ينتهي عند', visible: true, accessor: d => d.end_date || '-' },
        { key: 'value', label: 'مبلغ الخصم', visible: true, accessor: d => d.type === 'percentage' ? `${d.value}%` : `${Number(d.value).toFixed(2)} ر.س` },
        { key: 'priority', label: 'أفضليّة', visible: true, accessor: d => d.priority ?? '-' },
        { key: 'brand', label: 'العلامة التجارية', visible: true, accessor: d => d.brand?.name || '-' },
        { key: 'category', label: 'الصنف', visible: true, accessor: d => d.category?.name || '-' },
        { key: 'product', label: 'المنتجات', visible: true, accessor: d => d.product?.name || (d.applies_to === 'all' ? 'الكل' : '-') },
        { key: 'branch', label: 'الفرع', visible: true, accessor: d => d.branch?.name || 'كل الفروع' },
    ]);

    const isColVisible = (key) => {
        const col = columns.find(c => c.key === key);
        return col ? col.visible !== false : true;
    };

    const handleToggleColumn = (key) => {
        setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get('/sales/discounts', { search, per_page: newPerPage }, { preserveState: true, replace: true });
    };

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/sales/discounts', { search, per_page: perPage }, { preserveState: true, replace: true });
    };

    // Form for Add / Edit Modal (Screen 15)
    const { data, setData, post, put, processing, reset, errors } = useForm({
        name: '',
        branch_id: branches.length > 0 ? branches[0].id : '',
        type: 'percentage',
        value: 10,
        priority: 1,
        brand_id: '',
        category_id: '',
        target_id: '',
        selling_price_group_id: '',
        start_date: '',
        end_date: '',
        is_active: true,
        applicable_in_cg: false,
    });

    const openCreateModal = () => {
        setEditingDiscount(null);
        reset();
        if (branches.length > 0) setData('branch_id', branches[0].id);
        setShowModal(true);
    };

    const openEditModal = (d) => {
        setEditingDiscount(d);
        setData({
            name: d.name || '',
            branch_id: d.branch_id || (branches.length > 0 ? branches[0].id : ''),
            type: d.type || 'percentage',
            value: Number(d.value) || 0,
            priority: d.priority ?? 1,
            brand_id: d.brand_id || '',
            category_id: d.category_id || '',
            target_id: d.target_id || '',
            selling_price_group_id: d.selling_price_group_id || '',
            start_date: d.start_date ? d.start_date.substring(0, 10) : '',
            end_date: d.end_date ? d.end_date.substring(0, 10) : '',
            is_active: Boolean(d.is_active),
            applicable_in_cg: Boolean(d.applicable_in_cg),
        });
        setShowModal(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingDiscount) {
            put(`/sales/discounts/${editingDiscount.id}`, {
                onSuccess: () => {
                    setShowModal(false);
                    reset();
                },
            });
        } else {
            post('/sales/discounts', {
                onSuccess: () => {
                    setShowModal(false);
                    reset();
                },
            });
        }
    };

    const handleDelete = (id, name) => {
        if (confirm(`هل أنت متأكد من حذف الخصم "${name}"؟`)) {
            router.delete(`/sales/discounts/${id}`);
        }
    };

    // Bulk selection
    const toggleSelectAll = (e) => {
        if (e.target.checked) {
            setSelectedIds(discountList.map(d => d.id));
        } else {
            setSelectedIds([]);
        }
    };

    const toggleSelectRow = (id) => {
        setSelectedIds(prev => prev.includes(id) ? prev.filter(x => x !== id) : [...prev, id]);
    };

    const handleDeactivateSelected = () => {
        if (selectedIds.length === 0) {
            alert('يرجى تحديد عنصر واحد على الأقل لتعطيله.');
            return;
        }
        if (confirm(`هل أنت متأكد من تعطيل ${selectedIds.length} خصم محدد؟`)) {
            router.post('/sales/discounts/deactivate-selected', { selected_ids: selectedIds }, {
                onSuccess: () => setSelectedIds([]),
            });
        }
    };

    return (
        <AppLayout title="الخصم">
            <Head title="الخصم" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1 text-xs text-slate-500 font-semibold">
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition flex items-center gap-1">
                                <ArrowRight className="w-3.5 h-3.5" />
                                المبيعات
                            </Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">الخصم</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <div className="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                                <Percent className="w-5 h-5" />
                            </div>
                            <span>الخصم</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">
                            إدارة الخصومات والعروض الترويجية وتطبيقها التلقائي
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        {/* Deactivate Selected (زر شارة أصفر من المرجع) */}
                        <button
                            type="button"
                            onClick={handleDeactivateSelected}
                            disabled={selectedIds.length === 0}
                            className={`inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl border shadow-2xs transition ${
                                selectedIds.length > 0
                                    ? 'bg-amber-500 hover:bg-amber-600 text-white border-amber-600'
                                    : 'bg-amber-50 text-amber-700 border-amber-200 opacity-60 cursor-not-allowed'
                            }`}
                            title="تعطيل المحدد (lang_v1.deactivate_selected)"
                        >
                            <Ban className="w-4 h-4" />
                            <span>تعطيل المحدد ({selectedIds.length})</span>
                        </button>

                        {/* Add Button (+ إضافة أزرق أعلى اليمين من المرجع) */}
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl shadow-2xs transition"
                        >
                            <Plus className="w-4 h-4" />
                            <span>+ إضافة</span>
                        </button>
                    </div>
                </div>

                {/* Table Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                    {/* Common List Tools */}
                    <div className="p-3 bg-slate-50/50 border-b border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <form onSubmit={handleSearch} className="relative w-full sm:w-64">
                            <Search className="w-3.5 h-3.5 text-slate-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="بحث..."
                                className="w-full bg-white border border-slate-200 rounded-xl pr-9 pl-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </form>

                        <DataTableToolbar
                            title="قائمة الخصومات"
                            filename="discounts"
                            columns={columns}
                            onToggleColumn={handleToggleColumn}
                            rows={discountList}
                            perPage={perPage}
                            onPerPageChange={handlePerPageChange}
                        />
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-3 py-3 w-8 text-center">
                                        <input
                                            type="checkbox"
                                            onChange={toggleSelectAll}
                                            checked={discountList.length > 0 && selectedIds.length === discountList.length}
                                            className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300"
                                        />
                                    </th>
                                    {isColVisible('actions') && <th className="px-3 py-3">خيار</th>}
                                    {isColVisible('name') && <th className="px-4 py-3">الإسم</th>}
                                    {isColVisible('start_date') && <th className="px-4 py-3">يبدأ في</th>}
                                    {isColVisible('end_date') && <th className="px-4 py-3">ينتهي عند</th>}
                                    {isColVisible('value') && <th className="px-4 py-3">مبلغ الخصم</th>}
                                    {isColVisible('priority') && <th className="px-4 py-3 text-center">أفضليّة</th>}
                                    {isColVisible('brand') && <th className="px-4 py-3">العلامة التجارية</th>}
                                    {isColVisible('category') && <th className="px-4 py-3">الصنف</th>}
                                    {isColVisible('product') && <th className="px-4 py-3">المنتجات</th>}
                                    {isColVisible('branch') && <th className="px-4 py-3">الفرع</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {discountList.length === 0 ? (
                                    <tr>
                                        <td colSpan={columns.filter(c => c.visible !== false).length + 1} className="px-4 py-12 text-center text-slate-500 font-medium">
                                            <Percent className="w-10 h-10 mx-auto text-slate-400 mb-2 opacity-50" />
                                            لا توجد بيانات متاحة في الجدول
                                        </td>
                                    </tr>
                                ) : (
                                    discountList.map((d) => (
                                        <tr key={d.id} className="hover:bg-slate-50/60 transition">
                                            <td className="px-3 py-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(d.id)}
                                                    onChange={() => toggleSelectRow(d.id)}
                                                    className="w-4 h-4 rounded text-[#1E6CB6] border-slate-300"
                                                />
                                            </td>
                                            {isColVisible('actions') && (
                                                <td className="px-3 py-3">
                                                    <div className="flex items-center gap-1">
                                                        <button
                                                            onClick={() => openEditModal(d)}
                                                            className="p-1.5 text-slate-600 hover:text-amber-600 bg-slate-50 hover:bg-slate-100 rounded-lg border border-slate-200 transition"
                                                            title="تعديل الخصم"
                                                        >
                                                            <Edit2 className="w-3.5 h-3.5" />
                                                        </button>
                                                        <button
                                                            onClick={() => handleDelete(d.id, d.name)}
                                                            className="p-1.5 text-rose-600 hover:bg-rose-50 bg-rose-50/50 rounded-lg border border-rose-200 transition"
                                                            title="حذف الخصم"
                                                        >
                                                            <Trash2 className="w-3.5 h-3.5" />
                                                        </button>
                                                    </div>
                                                </td>
                                            )}
                                            {isColVisible('name') && (
                                                <td className="px-4 py-3 font-bold text-slate-900 flex items-center gap-2">
                                                    <span>{d.name}</span>
                                                    {!d.is_active && (
                                                        <span className="text-[10px] px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-semibold">
                                                            معطل
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                            {isColVisible('start_date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {formatDate(d.start_date)}
                                                </td>
                                            )}
                                            {isColVisible('end_date') && (
                                                <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                    {formatDate(d.end_date)}
                                                </td>
                                            )}
                                            {isColVisible('value') && (
                                                <td className="px-4 py-3 font-mono font-bold text-emerald-700">
                                                    {d.type === 'percentage' ? `${d.value}%` : `${Number(d.value).toFixed(2)} ر.س`}
                                                </td>
                                            )}
                                            {isColVisible('priority') && (
                                                <td className="px-4 py-3 text-center font-mono font-semibold text-slate-700">
                                                    {d.priority ?? '—'}
                                                </td>
                                            )}
                                            {isColVisible('brand') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {d.brand?.name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('category') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {d.category?.name || '—'}
                                                </td>
                                            )}
                                            {isColVisible('product') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {d.product?.name || (d.applies_to === 'all' ? 'جميع المنتجات' : '—')}
                                                </td>
                                            )}
                                            {isColVisible('branch') && (
                                                <td className="px-4 py-3 text-slate-700">
                                                    {d.branch?.name || 'كل الفروع'}
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {discounts?.last_page > 1 && (
                        <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                            <span className="text-xs text-slate-600 font-mono font-semibold">
                                عرض {discounts.from} إلى {discounts.to} من أصل {discounts.total} خصم
                            </span>
                            <div className="flex gap-1">
                                {discounts.links?.map((link, i) => (
                                    <button
                                        key={i}
                                        onClick={() => link.url && router.get(link.url)}
                                        disabled={!link.url}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                        className={`px-3 py-1 text-xs rounded-lg border transition ${
                                            link.active
                                                ? 'bg-[#1E6CB6] text-white border-[#1E6CB6] font-bold shadow-xs'
                                                : link.url
                                                ? 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'
                                                : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                        }`}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                {/* Modal: Screen 15 إضافة خصم (Add Discount Modal) */}
                {showModal && (
                    <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-start justify-center p-4 overflow-y-auto">
                        <div className="my-auto bg-white border border-slate-200 rounded-2xl w-full max-w-xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                            <div className="flex items-center justify-between border-b border-slate-100 px-6 py-4 bg-slate-50/50 shrink-0">
                                <h3 className="text-base font-bold text-slate-900 flex items-center gap-2">
                                    <Percent className="w-5 h-5 text-[#1E6CB6]" />
                                    <span>{editingDiscount ? 'تعديل الخصم' : 'إضافة خصم'}</span>
                                </h3>
                                <button
                                    onClick={() => setShowModal(false)}
                                    className="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handleSubmit} className="p-6 space-y-4 overflow-y-auto">
                                {/* 1. الإسم:* */}
                                <div>
                                    <label className="text-xs font-bold text-slate-700 mb-1 block">
                                        الإسم:*
                                    </label>
                                    <input
                                        type="text"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="اسم الخصم..."
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        required
                                    />
                                    {errors.name && <p className="text-rose-500 text-xs mt-1">{errors.name}</p>}
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {/* 2. المنتجات */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            المنتجات:
                                        </label>
                                        <select
                                            value={data.target_id}
                                            onChange={(e) => setData('target_id', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        >
                                            <option value="">يرجى الاختيار (جميع المنتجات)</option>
                                            {products.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
                                        </select>
                                    </div>

                                    {/* 3. العلامة التجارية */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            العلامة التجارية:
                                        </label>
                                        <select
                                            value={data.brand_id}
                                            onChange={(e) => setData('brand_id', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        >
                                            <option value="">يرجى الاختيار</option>
                                            {brands.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                                        </select>
                                    </div>

                                    {/* 4. الصنف */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            الصنف:
                                        </label>
                                        <select
                                            value={data.category_id}
                                            onChange={(e) => setData('category_id', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        >
                                            <option value="">يرجى الاختيار</option>
                                            {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                                        </select>
                                    </div>

                                    {/* 5. الفرع:* */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            الفرع:*
                                        </label>
                                        <select
                                            value={data.branch_id}
                                            onChange={(e) => setData('branch_id', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                            required
                                        >
                                            <option value="">يرجى الاختيار</option>
                                            {branches.map(br => <option key={br.id} value={br.id}>{br.name}</option>)}
                                        </select>
                                        {errors.branch_id && <p className="text-rose-500 text-xs mt-1">{errors.branch_id}</p>}
                                    </div>

                                    {/* 6. أفضليّة */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 flex items-center gap-1">
                                            <span>أفضليّة:</span>
                                            <Info className="w-3.5 h-3.5 text-slate-400" title="الأولوية في تطبيق الخصم عند تعدد الخصومات (الرقم الأقل يعني أولوية أعلى)" />
                                        </label>
                                        <input
                                            type="number"
                                            value={data.priority}
                                            onChange={(e) => setData('priority', e.target.value)}
                                            placeholder="1"
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        />
                                    </div>

                                    {/* 7. نوع الخصم:* */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            نوع الخصم:*
                                        </label>
                                        <select
                                            value={data.type}
                                            onChange={(e) => setData('type', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                            required
                                        >
                                            <option value="percentage">نسبة مئوية (%)</option>
                                            <option value="fixed">مبلغ ثابت (ر.س)</option>
                                        </select>
                                    </div>

                                    {/* 8. مبلغ الخصم:* */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            مبلغ الخصم:*
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            value={data.value}
                                            onChange={(e) => setData('value', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                            required
                                        />
                                        {errors.value && <p className="text-rose-500 text-xs mt-1">{errors.value}</p>}
                                    </div>

                                    {/* 11. مجموعة أسعار البيع */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            مجموعة أسعار البيع:
                                        </label>
                                        <select
                                            value={data.selling_price_group_id}
                                            onChange={(e) => setData('selling_price_group_id', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        >
                                            <option value="">الكل</option>
                                            {sellingPriceGroups.map(spg => <option key={spg.id} value={spg.id}>{spg.name}</option>)}
                                        </select>
                                    </div>

                                    {/* 9. يبدأ في */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            يبدأ في:
                                        </label>
                                        <input
                                            type="date"
                                            value={data.start_date}
                                            onChange={(e) => setData('start_date', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        />
                                    </div>

                                    {/* 10. ينتهي عند */}
                                    <div>
                                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                                            ينتهي عند:
                                        </label>
                                        <input
                                            type="date"
                                            value={data.end_date}
                                            onChange={(e) => setData('end_date', e.target.value)}
                                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                        />
                                    </div>
                                </div>

                                {/* Checkboxes: lang_v1.is_active and lang_v1.applicable_in_cg (عُرّبت كما طُلب) */}
                                <div className="space-y-2 pt-2 border-t border-slate-100">
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            id="is_active"
                                            checked={data.is_active}
                                            onChange={(e) => setData('is_active', e.target.checked)}
                                            className="w-4 h-4 rounded text-[#1E6CB6] focus:ring-[#1E6CB6] border-slate-300"
                                        />
                                        <label htmlFor="is_active" className="text-xs font-bold text-slate-700 cursor-pointer">
                                            فعّال (تفعيل العرض الترويجي)
                                        </label>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            id="applicable_in_cg"
                                            checked={data.applicable_in_cg}
                                            onChange={(e) => setData('applicable_in_cg', e.target.checked)}
                                            className="w-4 h-4 rounded text-[#1E6CB6] focus:ring-[#1E6CB6] border-slate-300"
                                        />
                                        <label htmlFor="applicable_in_cg" className="text-xs font-bold text-slate-700 cursor-pointer">
                                            قابل للتطبيق على مجموعات العملاء
                                        </label>
                                    </div>
                                </div>

                                {/* Actions: حفظ (أزرق) | إغلاق (أسود) */}
                                <div className="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                                    <button
                                        type="button"
                                        onClick={() => setShowModal(false)}
                                        className="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition"
                                    >
                                        إغلاق
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="px-5 py-2 bg-[#1E6CB6] hover:bg-[#15528A] text-white text-xs font-bold rounded-xl transition disabled:opacity-50"
                                    >
                                        {processing ? 'جاري الحفظ...' : 'حفظ'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
