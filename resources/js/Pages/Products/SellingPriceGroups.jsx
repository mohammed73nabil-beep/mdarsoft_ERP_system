import React, { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Tag,
    Plus,
    Edit,
    Trash2,
    X,
    ArrowRight,
    Search,
    Printer,
    FileSpreadsheet,
    Eye,
    Power,
    ArrowUpDown,
    RotateCcw,
    Layers,
    Users
} from 'lucide-react';

export default function SellingPriceGroups({ groups, filters }) {
    const { auth, flash } = usePage().props;
    const perms = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');

    const canCreate = isAdmin || perms.includes('selling_price_groups.create') || perms.includes('products.create');
    const canEdit = isAdmin || perms.includes('selling_price_groups.edit') || perms.includes('products.edit');
    const canDelete = isAdmin || perms.includes('selling_price_groups.delete') || perms.includes('products.delete');

    // Local filter state
    const [search, setSearch] = useState(filters?.search || '');
    const [isActive, setIsActive] = useState(filters?.is_active ?? '');
    const [perPage, setPerPage] = useState(filters?.per_page || 25);
    const [sortBy, setSortBy] = useState(filters?.sort_by || 'id');
    const [sortDirection, setSortDirection] = useState(filters?.sort_direction || 'desc');

    // Modals
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingGroup, setEditingGroup] = useState(null);
    const [deleteModalGroup, setDeleteModalGroup] = useState(null);
    const [showColumnMenu, setShowColumnMenu] = useState(false);

    // Column visibility state
    const [visibleColumns, setVisibleColumns] = useState({
        name: true,
        description: true,
        products_count: true,
        contacts_count: true,
        status: true,
        created_at: false,
    });

    // Form for create/edit
    const form = useForm({
        name: '',
        description: '',
        is_active: true,
    });

    const openCreateModal = () => {
        setEditingGroup(null);
        form.setData({
            name: '',
            description: '',
            is_active: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (group) => {
        setEditingGroup(group);
        form.setData({
            name: group.name || '',
            description: group.description || '',
            is_active: Boolean(group.is_active),
        });
        setIsModalOpen(true);
    };

    const applyFilters = (newFilters = {}) => {
        const query = {
            search,
            is_active: isActive,
            per_page: perPage,
            sort_by: sortBy,
            sort_direction: sortDirection,
            ...newFilters,
        };

        // Clean empty keys
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) {
                delete query[key];
            }
        });

        router.get('/products/selling-price-groups', query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilters({ page: 1 });
    };

    const handleResetFilters = () => {
        setSearch('');
        setIsActive('');
        router.get('/products/selling-price-groups', {}, {
            preserveState: false,
            replace: true,
        });
    };

    const handleSort = (field) => {
        const newDirection = sortBy === field && sortDirection === 'asc' ? 'desc' : 'asc';
        setSortBy(field);
        setSortDirection(newDirection);
        applyFilters({ sort_by: field, sort_direction: newDirection });
    };

    const handleModalSubmit = (e) => {
        e.preventDefault();
        if (editingGroup) {
            form.put(`/products/selling-price-groups/${editingGroup.id}`, {
                onSuccess: () => setIsModalOpen(false),
            });
        } else {
            form.post('/products/selling-price-groups', {
                onSuccess: () => setIsModalOpen(false),
            });
        }
    };

    const handleToggleActive = (id) => {
        router.post(`/products/selling-price-groups/${id}/toggle-active`, {}, {
            preserveScroll: true,
        });
    };

    const handleDelete = () => {
        if (!deleteModalGroup) return;
        router.delete(`/products/selling-price-groups/${deleteModalGroup.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteModalGroup(null),
        });
    };

    // Export to CSV functionality
    const handleExportCsv = () => {
        const items = groups?.data || [];
        if (items.length === 0) {
            alert('لا توجد بيانات متاحة للتصدير.');
            return;
        }

        const headers = ['المعرف', 'اسم المجموعة', 'الوصف', 'عدد أسعار المنتجات', 'عدد العملاء', 'الحالة', 'تاريخ الإنشاء'];
        const rows = items.map((g) => [
            g.id,
            `"${(g.name || '').replace(/"/g, '""')}"`,
            `"${(g.description || '').replace(/"/g, '""')}"`,
            g.product_prices_count || 0,
            g.contacts_count || 0,
            g.is_active ? 'نشط' : 'معطل',
            `"${g.created_at ? g.created_at.substring(0, 10) : ''}"`,
        ]);

        const csvContent = '\uFEFF' + [headers.join(','), ...rows.map((e) => e.join(','))].join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.setAttribute('href', url);
        link.setAttribute('download', `selling_price_groups_${new Date().toISOString().slice(0, 10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    const handlePrint = () => {
        window.print();
    };

    const toggleColumn = (colKey) => {
        setVisibleColumns((prev) => ({
            ...prev,
            [colKey]: !prev[colKey],
        }));
    };

    return (
        <AppLayout title="مجموعة أسعار البيع">
            <Head title="مجموعة أسعار البيع" />

            {/* Print Stylesheet */}
            <style>{`
                @media print {
                    nav, header, aside, .no-print {
                        display: none !important;
                    }
                    body {
                        background: #ffffff !important;
                        color: #000000 !important;
                        font-size: 14px !important;
                    }
                    .print-area {
                        width: 100% !important;
                        box-shadow: none !important;
                        border: 1px solid #cccccc !important;
                    }
                    table {
                        width: 100% !important;
                        border-collapse: collapse !important;
                    }
                    th, td {
                        border: 1px solid #dddddd !important;
                        padding: 8px !important;
                        color: #000000 !important;
                    }
                }
            `}</style>

            {/* Flash Messages */}
            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold shadow-2xs no-print">
                    <span>{flash.success}</span>
                </div>
            )}
            {flash?.error && (
                <div className="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold shadow-2xs no-print">
                    <span>{flash.error}</span>
                </div>
            )}

            {/* Header and Breadcrumb */}
            <div className="no-print flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                        <span>/</span>
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">مجموعات أسعار البيع</span>
                    </div>
                    <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                        <Tag className="text-[#1E6CB6]" size={22} />
                        <span>مجموعات أسعار البيع وقنوات التوزيع</span>
                    </h2>
                </div>

                <div className="flex items-center gap-2.5 flex-wrap">
                    {canCreate && (
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>+ إضافة مجموعة</span>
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

            {/* Filter and Action Toolbar */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-6 no-print">
                <div className="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3.5">
                    {/* Search & Status Filter */}
                    <form onSubmit={handleSearchSubmit} className="flex flex-1 items-center gap-2.5 flex-wrap">
                        <div className="relative flex-1 min-w-[220px]">
                            <Search className="absolute right-3.5 top-2.5 text-slate-400" size={15} />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="بحث باسم المجموعة أو الوصف..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3.5 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>

                        <select
                            value={isActive}
                            onChange={(e) => {
                                setIsActive(e.target.value);
                                applyFilters({ is_active: e.target.value });
                            }}
                            className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">كل الحالات</option>
                            <option value="1">نشط</option>
                            <option value="0">معطل</option>
                        </select>

                        <button
                            type="submit"
                            className="px-4 py-1.5 bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-xs rounded-xl shadow-2xs transition"
                        >
                            بحث
                        </button>

                        {(search || isActive !== '') && (
                            <button
                                type="button"
                                onClick={handleResetFilters}
                                className="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                                title="إعادة تعيين الفلاتر"
                            >
                                <RotateCcw size={15} />
                            </button>
                        )}
                    </form>

                    {/* Data Tools */}
                    <div className="flex items-center gap-2 flex-wrap">
                        {/* Per Page */}
                        <div className="flex items-center gap-1.5 text-xs text-slate-600 font-semibold">
                            <span>عرض:</span>
                            <select
                                value={perPage}
                                onChange={(e) => {
                                    const val = Number(e.target.value);
                                    setPerPage(val);
                                    applyFilters({ per_page: val });
                                }}
                                className="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6] font-mono"
                            >
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>

                        <div className="h-5 w-px bg-slate-200 mx-1"></div>

                        {/* Export CSV */}
                        <button
                            type="button"
                            onClick={handleExportCsv}
                            className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            title="تصدير إلى CSV"
                        >
                            <FileSpreadsheet size={14} className="text-emerald-600" />
                            <span>تصدير CSV</span>
                        </button>

                        {/* Print */}
                        <button
                            type="button"
                            onClick={handlePrint}
                            className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            title="طباعة"
                        >
                            <Printer size={14} className="text-[#1E6CB6]" />
                            <span>طباعة</span>
                        </button>

                        {/* Column Visibility Menu */}
                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => setShowColumnMenu(!showColumnMenu)}
                                className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            >
                                <Eye size={14} className="text-slate-600" />
                                <span>رؤية الأعمدة</span>
                            </button>

                            {showColumnMenu && (
                                <div className="absolute left-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl p-3 shadow-xl z-20 space-y-2 text-xs text-slate-700">
                                    <label className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                        <input
                                            type="checkbox"
                                            checked={visibleColumns.name}
                                            onChange={() => toggleColumn('name')}
                                            className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span>اسم المجموعة</span>
                                    </label>
                                    <label className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                        <input
                                            type="checkbox"
                                            checked={visibleColumns.description}
                                            onChange={() => toggleColumn('description')}
                                            className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span>الوصف</span>
                                    </label>
                                    <label className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                        <input
                                            type="checkbox"
                                            checked={visibleColumns.products_count}
                                            onChange={() => toggleColumn('products_count')}
                                            className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span>المنتجات المرتبطة</span>
                                    </label>
                                    <label className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                        <input
                                            type="checkbox"
                                            checked={visibleColumns.contacts_count}
                                            onChange={() => toggleColumn('contacts_count')}
                                            className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span>العملاء المرتبطين</span>
                                    </label>
                                    <label className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                        <input
                                            type="checkbox"
                                            checked={visibleColumns.status}
                                            onChange={() => toggleColumn('status')}
                                            className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                        />
                                        <span>الحالة</span>
                                    </label>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Selling Price Groups Table */}
            <div className="print-area bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                {visibleColumns.name && (
                                    <th
                                        onClick={() => handleSort('name')}
                                        className="py-3 px-4 cursor-pointer hover:text-slate-900 transition"
                                    >
                                        <div className="flex items-center gap-1.5">
                                            <span>اسم المجموعة</span>
                                            <ArrowUpDown size={13} />
                                        </div>
                                    </th>
                                )}
                                {visibleColumns.description && (
                                    <th
                                        onClick={() => handleSort('description')}
                                        className="py-3 px-4 cursor-pointer hover:text-slate-900 transition"
                                    >
                                        <div className="flex items-center gap-1.5">
                                            <span>الوصف</span>
                                            <ArrowUpDown size={13} />
                                        </div>
                                    </th>
                                )}
                                {visibleColumns.products_count && (
                                    <th className="py-3 px-4 text-center">المنتجات المرتبطة</th>
                                )}
                                {visibleColumns.contacts_count && (
                                    <th className="py-3 px-4 text-center">العملاء المرتبطين</th>
                                )}
                                {visibleColumns.status && (
                                    <th
                                        onClick={() => handleSort('is_active')}
                                        className="py-3 px-4 text-center cursor-pointer hover:text-slate-900 transition"
                                    >
                                        <div className="flex items-center justify-center gap-1.5">
                                            <span>الحالة</span>
                                            <ArrowUpDown size={13} />
                                        </div>
                                    </th>
                                )}
                                <th className="py-3 px-4 text-left no-print">خيارات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 bg-white">
                            {groups.data && groups.data.length > 0 ? (
                                groups.data.map((item) => (
                                    <tr key={item.id} className="hover:bg-slate-50/60 transition">
                                        {/* Name */}
                                        {visibleColumns.name && (
                                            <td className="py-3 px-4 font-bold text-slate-900 text-xs">
                                                {item.name}
                                            </td>
                                        )}

                                        {/* Description */}
                                        {visibleColumns.description && (
                                            <td className="py-3 px-4 text-slate-600 text-xs max-w-md font-medium">
                                                {item.description || '—'}
                                            </td>
                                        )}

                                        {/* Products Count */}
                                        {visibleColumns.products_count && (
                                            <td className="py-3 px-4 text-center">
                                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-blue-50 text-[#1E6CB6] border border-blue-100">
                                                    <Layers size={12} />
                                                    <span>{item.product_prices_count || 0}</span>
                                                </span>
                                            </td>
                                        )}

                                        {/* Contacts Count */}
                                        {visibleColumns.contacts_count && (
                                            <td className="py-3 px-4 text-center">
                                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                                    <Users size={12} />
                                                    <span>{item.contacts_count || 0}</span>
                                                </span>
                                            </td>
                                        )}

                                        {/* Status */}
                                        {visibleColumns.status && (
                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    disabled={!canEdit}
                                                    onClick={() => canEdit && handleToggleActive(item.id)}
                                                    className={`px-2.5 py-0.5 rounded-full text-xs font-bold border transition ${
                                                        item.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                            : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                                    }`}
                                                >
                                                    {item.is_active ? 'نشط' : 'معطل'}
                                                </button>
                                            </td>
                                        )}

                                        {/* Options / Actions */}
                                        <td className="py-3 px-4 text-left no-print">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {canEdit && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal(item)}
                                                        className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                        title="تعديل"
                                                    >
                                                        <Edit size={14} />
                                                    </button>
                                                )}

                                                {canEdit && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handleToggleActive(item.id)}
                                                        className={`p-1.5 rounded-lg border transition ${
                                                            item.is_active
                                                                ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-200'
                                                                : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200'
                                                        }`}
                                                        title={item.is_active ? 'تعطيل المجموعة' : 'تفعيل المجموعة'}
                                                    >
                                                        <Power size={14} />
                                                    </button>
                                                )}

                                                {canDelete && (
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteModalGroup(item)}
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
                                    <td colSpan={6} className="py-12 text-center text-slate-500 text-xs font-medium">
                                        لا توجد مجموعات أسعار بيع مسجلة حالياً.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Server-Side Pagination Bar */}
                {groups.links && (
                    <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5 no-print">
                        <div className="text-xs text-slate-600 font-mono font-semibold">
                            عرض {groups.from || 0} إلى {groups.to || 0} من أصل {groups.total || 0} سجل
                        </div>

                        <div className="flex items-center gap-1">
                            {groups.links.map((link, idx) => (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    className={`px-3 py-1 rounded-lg text-xs font-bold transition ${
                                        link.active
                                            ? 'bg-[#1E6CB6] text-white shadow-xs'
                                            : !link.url
                                            ? 'text-slate-400 cursor-not-allowed'
                                            : 'text-slate-700 hover:bg-slate-200 hover:text-slate-900'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>

            {/* Modal for Add / Edit */}
            {isModalOpen && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-lg shadow-xl overflow-hidden animate-in fade-in zoom-in duration-150">
                        {/* Modal Header */}
                        <div className="flex items-center justify-between p-4 border-b border-slate-100">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <Tag size={16} className="text-[#1E6CB6]" />
                                <span>{editingGroup ? 'تعديل مجموعة سعر البيع' : 'إضافة مجموعة سعر البيع'}</span>
                            </h3>
                            <button
                                type="button"
                                onClick={() => setIsModalOpen(false)}
                                className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        {/* Modal Form */}
                        <form onSubmit={handleModalSubmit} className="p-6 space-y-4">
                            {/* Name */}
                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                    اسم المجموعة <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="مثال: سعر الجملة، كبار العملاء، المتجر الإلكتروني"
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                {form.errors.name && (
                                    <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.name}</div>
                                )}
                            </div>

                            {/* Description */}
                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                    الوصف والملاحظات
                                </label>
                                <textarea
                                    rows={3}
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    placeholder="وصف تفصيلي للشريحة أو شروط الاستحقاق..."
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition resize-none"
                                />
                                {form.errors.description && (
                                    <div className="text-rose-600 text-xs mt-1 font-semibold">{form.errors.description}</div>
                                )}
                            </div>

                            {/* Active Toggle */}
                            <label className="flex items-center gap-2 cursor-pointer pt-1">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_active}
                                    onChange={(e) => form.setData('is_active', e.target.checked)}
                                    className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                                />
                                <span className="text-xs font-bold text-slate-800">مجموعة نشطة ومتاحة للتسعير في الفواتير</span>
                            </label>

                            {/* Modal Actions */}
                            <div className="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
                                    className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition disabled:opacity-50"
                                >
                                    {form.processing ? 'جارِ الحفظ...' : 'حفظ'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Confirmation Modal */}
            {deleteModalGroup && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 shadow-xl animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center gap-2.5 text-rose-600 mb-3">
                            <Trash2 size={20} />
                            <h3 className="text-base font-bold text-slate-900">تأكيد حذف مجموعة سعر البيع</h3>
                        </div>
                        <p className="text-xs text-slate-700 mb-3 font-medium">
                            هل أنت متأكد من حذف مجموعة سعر البيع: <span className="font-bold text-slate-900">{deleteModalGroup.name}</span>؟
                        </p>
                        {(deleteModalGroup.product_prices_count > 0 || deleteModalGroup.contacts_count > 0) && (
                            <div className="p-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl mb-4 font-semibold">
                                تنبيه: هذه المجموعة مرتبطة بـ {deleteModalGroup.product_prices_count || 0} منتج و {deleteModalGroup.contacts_count || 0} عميل. سيتم منع الحذف إذا كانت هناك قيود تسعير نشطة مرتبطة بها.
                            </div>
                        )}
                        <div className="flex items-center justify-end gap-2.5 mt-4 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setDeleteModalGroup(null)}
                                className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition"
                            >
                                إلغاء
                            </button>
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs transition shadow-xs"
                            >
                                تأكيد الحذف
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
