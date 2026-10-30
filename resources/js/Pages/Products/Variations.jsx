import React, { useState, useRef } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Shuffle,
    Plus,
    Edit,
    Trash2,
    X,
    Search,
    Printer,
    FileSpreadsheet,
    Eye,
    ArrowUpDown,
    RotateCcw,
    Tag,
    Hash,
    ArrowRight
} from 'lucide-react';

/* ========================================================
   قوالب التباين – Variations.jsx
   تصميم Ultra Soft ERP الخفيف عالي الوضوح
   ======================================================== */
export default function Variations({ templates, filters }) {
    const { auth, flash } = usePage().props;
    const perms   = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');

    const canCreate = isAdmin || perms.includes('products.create');
    const canEdit   = isAdmin || perms.includes('products.edit');
    const canDelete = isAdmin || perms.includes('products.delete');

    /* ── فلاتر محلية ── */
    const [search,   setSearch]   = useState(filters?.search   || '');
    const [perPage,  setPerPage]  = useState(filters?.per_page || 25);
    const [sortBy,   setSortBy]   = useState(filters?.sort_by  || 'id');
    const [sortDir,  setSortDir]  = useState(filters?.sort_direction || 'desc');

    /* ── نوافذ ── */
    const [isModalOpen,    setIsModalOpen]    = useState(false);
    const [editingTpl,     setEditingTpl]     = useState(null);
    const [deleteModalTpl, setDeleteModalTpl] = useState(null);
    const [showColMenu,    setShowColMenu]    = useState(false);
    const [formLoading,    setFormLoading]    = useState(false);
    const [formErrors,     setFormErrors]     = useState({});
    const [flashMsg,       setFlashMsg]       = useState(flash?.success || flash?.error || '');
    const [flashType,      setFlashType]      = useState(flash?.success ? 'success' : 'error');

    /* ── نموذج ── */
    const [formName,   setFormName]   = useState('');
    const [formValues, setFormValues] = useState(['']);

    /* ── إخفاء/إظهار الأعمدة ── */
    const [visibleCols, setVisibleCols] = useState({
        name:        true,
        values:      true,
        values_count:true,
        created_at:  false,
    });

    const colMenuRef = useRef(null);

    const applyFilters = (overrides = {}) => {
        const params = {
            search,
            per_page: perPage,
            sort_by: sortBy,
            sort_direction: sortDir,
            ...overrides,
        };
        Object.keys(params).forEach((k) => {
            if (params[k] === '' || params[k] === null || params[k] === undefined) delete params[k];
        });
        router.get('/products/variations', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleSort = (col) => {
        const nextDir = sortBy === col && sortDir === 'asc' ? 'desc' : 'asc';
        setSortBy(col);
        setSortDir(nextDir);
        applyFilters({ sort_by: col, sort_direction: nextDir });
    };

    const openCreate = () => {
        setEditingTpl(null);
        setFormName('');
        setFormValues(['']);
        setFormErrors({});
        setIsModalOpen(true);
    };

    const openEdit = (tpl) => {
        setEditingTpl(tpl);
        setFormName(tpl.name || '');
        const existing = (tpl.values || []).map((v) => v.value);
        setFormValues(existing.length > 0 ? existing : ['']);
        setFormErrors({});
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingTpl(null);
        setFormName('');
        setFormValues(['']);
        setFormErrors({});
    };

    const addValueField = () => setFormValues((prev) => [...prev, '']);
    const removeValueField = (idx) => {
        if (formValues.length <= 1) return;
        setFormValues((prev) => prev.filter((_, i) => i !== idx));
    };
    const updateValue = (idx, val) => {
        setFormValues((prev) => {
            const next = [...prev];
            next[idx] = val;
            return next;
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setFormLoading(true);
        setFormErrors({});

        const cleanValues = formValues.map((v) => v.trim()).filter(Boolean);
        const payload = { name: formName.trim(), values: cleanValues };

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setFormLoading(false);
                closeModal();
            },
            onError: (errs) => {
                setFormLoading(false);
                setFormErrors(errs);
            },
        };

        if (editingTpl) {
            router.put(`/products/variations/${editingTpl.id}`, payload, options);
        } else {
            router.post('/products/variations', payload, options);
        }
    };

    const confirmDelete = (tpl) => setDeleteModalTpl(tpl);
    const handleDelete = () => {
        if (!deleteModalTpl) return;
        router.delete(`/products/variations/${deleteModalTpl.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteModalTpl(null),
        });
    };

    const exportCSV = () => {
        const rows = [
            ['#', 'اسم القالب', 'القيم', 'عدد القيم'],
            ...(templates?.data || []).map((t, i) => [
                i + 1,
                `"${(t.name || '').replace(/"/g, '""')}"`,
                `"${(t.values || []).map((v) => v.value).join(' ، ').replace(/"/g, '""')}"`,
                t.values_count ?? (t.values?.length ?? 0),
            ]),
        ];
        const csvContent = '\uFEFF' + rows.map((r) => r.join(',')).join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url  = URL.createObjectURL(blob);
        const a    = document.createElement('a');
        a.href = url; a.download = 'variation-templates.csv'; a.click();
        URL.revokeObjectURL(url);
    };

    const handlePrint = () => {
        window.print();
    };

    const toggleCol = (col) =>
        setVisibleCols((prev) => ({ ...prev, [col]: !prev[col] }));

    const allCols = [
        { key: 'name',        label: 'اسم القالب' },
        { key: 'values',      label: 'القيم' },
        { key: 'values_count',label: 'عدد القيم' },
        { key: 'created_at',  label: 'تاريخ الإضافة' },
    ];

    return (
        <AppLayout title="قوالب التباين">
            <Head title="قوالب التباين" />

            {/* Flash notification */}
            {flashMsg && (
                <div className={`mb-4 p-3.5 rounded-xl border text-xs font-bold shadow-2xs flex items-center justify-between ${
                    flashType === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                        : 'bg-rose-50 border-rose-200 text-rose-800'
                }`}>
                    <span>{flashMsg}</span>
                    <button onClick={() => setFlashMsg('')} className="p-1 hover:opacity-75">
                        <X size={14} />
                    </button>
                </div>
            )}

            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                        <Link href="/products" className="hover:text-[#1E6CB6] transition">دليل المنتجات</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">قوالب التباين</span>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <Shuffle className="text-[#1E6CB6]" size={22} />
                            <span>قوالب تباين ومواصفات المنتجات</span>
                        </h2>
                        <span className="bg-blue-50 text-[#1E6CB6] border border-blue-100 rounded-full px-2.5 py-0.5 text-xs font-mono font-bold">
                            {templates?.total ?? 0} قالب
                        </span>
                    </div>
                </div>

                <div className="flex items-center gap-2.5">
                    {canCreate && (
                        <button
                            id="btn-add-variation"
                            onClick={openCreate}
                            className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Plus size={15} />
                            <span>إضافة قالب تباين</span>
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

            {/* Toolbar */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-6">
                <div className="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3.5">
                    {/* Search */}
                    <form onSubmit={(e) => { e.preventDefault(); applyFilters(); }} className="flex flex-1 items-center gap-2.5">
                        <div className="relative flex-1 min-w-[220px]">
                            <Search className="absolute right-3.5 top-2.5 text-slate-400" size={15} />
                            <input
                                id="search-variations"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="البحث باسم القالب..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3.5 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                            />
                        </div>
                        <button
                            type="submit"
                            className="px-4 py-1.5 bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-xs rounded-xl shadow-2xs transition"
                        >
                            بحث
                        </button>
                        {search && (
                            <button
                                type="button"
                                onClick={() => { setSearch(''); applyFilters({ search: '' }); }}
                                className="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition"
                                title="إعادة ضبط"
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
                                id="per-page-variations"
                                value={perPage}
                                onChange={(e) => { const v = Number(e.target.value); setPerPage(v); applyFilters({ per_page: v }); }}
                                className="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-xs text-slate-800 focus:outline-none focus:border-[#1E6CB6] font-mono"
                            >
                                {[10, 25, 50, 100].map((n) => <option key={n} value={n}>{n}</option>)}
                            </select>
                        </div>

                        <div className="h-5 w-px bg-slate-200 mx-1"></div>

                        {/* Export CSV */}
                        <button
                            id="btn-export-csv-variations"
                            onClick={exportCSV}
                            className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            title="تصدير CSV"
                        >
                            <FileSpreadsheet size={14} className="text-emerald-600" />
                            <span>CSV</span>
                        </button>

                        {/* Print */}
                        <button
                            id="btn-print-variations"
                            onClick={handlePrint}
                            className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            title="طباعة"
                        >
                            <Printer size={14} className="text-[#1E6CB6]" />
                            <span>طباعة</span>
                        </button>

                        {/* Columns toggle */}
                        <div className="relative" ref={colMenuRef}>
                            <button
                                id="btn-toggle-cols-variations"
                                onClick={() => setShowColMenu((v) => !v)}
                                className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs shadow-2xs transition"
                            >
                                <Eye size={14} className="text-slate-600" />
                                <span>الأعمدة</span>
                            </button>
                            {showColMenu && (
                                <div className="absolute left-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl p-3 shadow-xl z-20 space-y-2 text-xs text-slate-700">
                                    {allCols.map((col) => (
                                        <label key={col.key} className="flex items-center gap-2 cursor-pointer hover:text-slate-900 font-medium">
                                            <input
                                                type="checkbox"
                                                checked={visibleCols[col.key]}
                                                onChange={() => toggleCol(col.key)}
                                                className="rounded border-slate-300 text-[#1E6CB6] focus:ring-0"
                                            />
                                            <span>{col.label}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Table */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden mb-6">
                <table className="w-full text-right text-xs">
                    <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th className="py-3 px-4 w-12 text-center">#</th>
                            {visibleCols.name && (
                                <th onClick={() => handleSort('name')} className="py-3 px-4 cursor-pointer hover:text-slate-900 transition">
                                    <div className="flex items-center gap-1.5">
                                        <span>اسم القالب</span>
                                        <ArrowUpDown size={13} />
                                    </div>
                                </th>
                            )}
                            {visibleCols.values && <th className="py-3 px-4">قيم التباين</th>}
                            {visibleCols.values_count && (
                                <th onClick={() => handleSort('values_count')} className="py-3 px-4 text-center cursor-pointer hover:text-slate-900 transition">
                                    <div className="flex items-center justify-center gap-1.5">
                                        <span>عدد القيم</span>
                                        <ArrowUpDown size={13} />
                                    </div>
                                </th>
                            )}
                            {visibleCols.created_at && (
                                <th onClick={() => handleSort('created_at')} className="py-3 px-4 text-center cursor-pointer hover:text-slate-900 transition">
                                    <div className="flex items-center justify-center gap-1.5">
                                        <span>تاريخ الإضافة</span>
                                        <ArrowUpDown size={13} />
                                    </div>
                                </th>
                            )}
                            <th className="py-3 px-4 text-left">خيارات</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {(templates?.data || []).length === 0 ? (
                            <tr>
                                <td colSpan={6} className="py-12 text-center text-slate-500 text-xs font-medium">
                                    لا توجد قوالب تباين مسجلة حالياً.
                                </td>
                            </tr>
                        ) : (
                            (templates?.data || []).map((tpl, i) => {
                                const rowNum = (templates.from ?? 1) + i;
                                return (
                                    <tr key={tpl.id} className="hover:bg-slate-50/60 transition">
                                        <td className="py-3 px-4 text-center font-mono font-bold text-slate-400 text-xs">{rowNum}</td>
                                        {visibleCols.name && (
                                            <td className="py-3 px-4 font-bold text-slate-900 text-xs">
                                                <div className="flex items-center gap-1.5">
                                                    <Tag size={13} className="text-[#1E6CB6]" />
                                                    <span>{tpl.name}</span>
                                                </div>
                                            </td>
                                        )}
                                        {visibleCols.values && (
                                            <td className="py-3 px-4">
                                                <div className="flex flex-wrap gap-1.5">
                                                    {(tpl.values || []).map((v) => (
                                                        <span key={v.id} className="bg-blue-50 text-[#1E6CB6] border border-blue-100 rounded-lg px-2 py-0.5 text-xs font-semibold">
                                                            {v.value}
                                                        </span>
                                                    ))}
                                                    {(!tpl.values || tpl.values.length === 0) && (
                                                        <span className="text-slate-400 text-xs">—</span>
                                                    )}
                                                </div>
                                            </td>
                                        )}
                                        {visibleCols.values_count && (
                                            <td className="py-3 px-4 text-center">
                                                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                                    <Hash size={11} /> {tpl.values_count ?? (tpl.values?.length ?? 0)}
                                                </span>
                                            </td>
                                        )}
                                        {visibleCols.created_at && (
                                            <td className="py-3 px-4 text-center text-slate-500 font-mono text-xs">
                                                {tpl.created_at ? new Date(tpl.created_at).toLocaleDateString('ar-EG') : '—'}
                                            </td>
                                        )}
                                        <td className="py-3 px-4 text-left">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {canEdit && (
                                                    <button
                                                        id={`btn-edit-variation-${tpl.id}`}
                                                        onClick={() => openEdit(tpl)}
                                                        className="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-[#1E6CB6] border border-slate-200 transition"
                                                        title="تعديل"
                                                    >
                                                        <Edit size={14} />
                                                    </button>
                                                )}
                                                {canDelete && (
                                                    <button
                                                        id={`btn-delete-variation-${tpl.id}`}
                                                        onClick={() => confirmDelete(tpl)}
                                                        className="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition"
                                                        title="حذف"
                                                    >
                                                        <Trash2 size={14} />
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })
                        )}
                    </tbody>
                </table>

                {/* Pagination */}
                {templates?.links && templates.links.length > 3 && (
                    <div className="p-3.5 bg-slate-50/80 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3.5">
                        <div className="text-xs text-slate-600 font-mono font-semibold">
                            عرض {templates.from} إلى {templates.to} من {templates.total} قالب
                        </div>
                        <div className="flex items-center gap-1">
                            {templates.links.map((link, idx) => (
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

            {/* Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-md shadow-xl overflow-hidden animate-in fade-in zoom-in duration-150">
                        <div className="flex items-center justify-between p-4 border-b border-slate-100">
                            <h3 className="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <Shuffle size={16} className="text-[#1E6CB6]" />
                                <span>{editingTpl ? 'تعديل قالب التباين' : 'إضافة قالب تباين جديد'}</span>
                            </h3>
                            <button onClick={closeModal} className="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition">
                                <X size={16} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="p-5 space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-800 mb-1.5">
                                    اسم القالب <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    id="input-variation-name"
                                    value={formName}
                                    onChange={(e) => setFormName(e.target.value)}
                                    placeholder="مثال: اللون، المقاس، الحجم..."
                                    required
                                    className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                                {formErrors.name && <p className="text-rose-600 text-xs mt-1 font-semibold">{formErrors.name}</p>}
                            </div>

                            <div>
                                <div className="flex items-center justify-between mb-2">
                                    <label className="block text-xs font-bold text-slate-800">قيم ومفردات القالب</label>
                                    <button
                                        type="button"
                                        id="btn-add-value"
                                        onClick={addValueField}
                                        className="flex items-center gap-1 text-xs font-bold text-[#1E6CB6] hover:text-[#15528A] transition"
                                    >
                                        <Plus size={13} />
                                        <span>إضافة قيمة</span>
                                    </button>
                                </div>
                                <div className="space-y-2 max-h-48 overflow-y-auto pr-1">
                                    {formValues.map((val, i) => (
                                        <div key={i} className="flex gap-2 items-center">
                                            <input
                                                id={`input-value-${i}`}
                                                value={val}
                                                onChange={(e) => updateValue(i, e.target.value)}
                                                placeholder={`القيمة ${i + 1} (مثال: أحمر، أسود)`}
                                                className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                                            />
                                            {formValues.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() => removeValueField(i)}
                                                    className="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition"
                                                >
                                                    <X size={14} />
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                                {formErrors.values && <p className="text-rose-600 text-xs mt-1 font-semibold">{formErrors.values}</p>}
                            </div>

                            <div className="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={closeModal}
                                    className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    id="btn-submit-variation"
                                    type="submit"
                                    disabled={formLoading}
                                    className="px-6 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-xs transition disabled:opacity-50"
                                >
                                    {formLoading ? 'جارِ الحفظ...' : editingTpl ? 'حفظ التعديلات' : 'إضافة القالب'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Delete Modal */}
            {deleteModalTpl && (
                <div className="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white border border-slate-200 rounded-2xl w-full max-w-sm p-6 shadow-xl animate-in fade-in zoom-in duration-150 text-center">
                        <Trash2 size={36} className="text-rose-600 mx-auto mb-3" />
                        <h3 className="text-base font-bold text-slate-900 mb-1">تأكيد حذف قالب التباين</h3>
                        <p className="text-xs text-slate-600 mb-4 font-medium">
                            هل أنت متأكد من حذف قالب التباين "<strong>{deleteModalTpl.name}</strong>"؟ لا يمكن التراجع عن هذه العملية.
                        </p>
                        <div className="flex gap-2.5 justify-center">
                            <button
                                onClick={() => setDeleteModalTpl(null)}
                                className="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 transition"
                            >
                                إلغاء
                            </button>
                            <button
                                id="btn-confirm-delete-variation"
                                onClick={handleDelete}
                                className="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs transition shadow-xs"
                            >
                                حذف
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
