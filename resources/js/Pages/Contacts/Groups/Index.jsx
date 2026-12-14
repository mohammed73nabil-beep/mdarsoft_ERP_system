import React, { useState } from 'react';
import { Head, useForm, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import FilterPanel, { FilterInput, FilterSelect } from '@/Components/Sales/FilterPanel';
import DataTableToolbar from '@/Components/DataTableToolbar';
import Pagination from '@/Components/Sales/Pagination';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    Building2,
    Plus,
    Edit3,
    Trash2,
    Save,
    AlertCircle,
} from 'lucide-react';

export default function Index({ groups, sellingPriceGroups = [], filters = {}, can = {} }) {
    const { errors: pageErrors } = usePage().props;

    const [search, setSearch] = useState(filters?.search || '');
    const [typeFilter, setTypeFilter] = useState(filters?.type || '');
    const [perPage, setPerPage] = useState(Number(filters?.per_page || groups?.per_page || 15));

    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingGroup, setEditingGroup] = useState(null);

    const [columns, setColumns] = useState([
        { key: 'name', label: 'اسم المجموعة', visible: true, accessor: g => g.name },
        { key: 'type', label: 'النوع', visible: true, accessor: g => g.type === 'supplier' ? 'موردين' : g.type === 'customer' ? 'عملاء' : 'مشترك' },
        { key: 'discount_percent', label: 'نسبة الخصم (%)', visible: true, accessor: g => Number(g.discount_percent || 0).toFixed(2) },
        { key: 'selling_price_group', label: 'فئة سعر البيع', visible: true, accessor: g => g.selling_price_group?.name || '-' },
        { key: 'contacts_count', label: 'عدد الأعضاء', visible: true, accessor: g => g.contacts_count || 0 },
        { key: 'actions', label: 'الإجراءات', visible: true },
    ]);

    const isColVisible = (key) => columns.find(c => c.key === key)?.visible !== false;
    const handleToggleColumn = (key) => setColumns(prev => prev.map(c => c.key === key ? { ...c, visible: !c.visible } : c));

    const { data, setData, post, put, reset, processing, errors, clearErrors } = useForm({
        name: '',
        type: 'customer',
        discount_percent: '0.00',
        selling_price_group_id: '',
    });

    const applyFilters = () => {
        router.get('/contacts/customer-groups', {
            search,
            type: typeFilter,
            per_page: perPage,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setSearch('');
        setTypeFilter('');
        router.get('/contacts/customer-groups', { per_page: perPage });
    };

    const handlePerPageChange = (newPerPage) => {
        setPerPage(newPerPage);
        router.get('/contacts/customer-groups', {
            search,
            type: typeFilter,
            per_page: newPerPage,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const openCreateModal = () => {
        clearErrors();
        reset();
        setEditingGroup(null);
        setIsModalOpen(true);
    };

    const openEditModal = (group) => {
        clearErrors();
        setEditingGroup(group);
        setData({
            name: group.name || '',
            type: group.type || 'customer',
            discount_percent: group.discount_percent || '0.00',
            selling_price_group_id: group.selling_price_group_id || '',
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingGroup(null);
        reset();
        clearErrors();
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingGroup) {
            put(`/contacts/customer-groups/${editingGroup.id}`, {
                onSuccess: () => closeModal(),
            });
        } else {
            post('/contacts/customer-groups', {
                onSuccess: () => closeModal(),
            });
        }
    };

    const handleDelete = (id, name) => {
        if (confirm(`هل أنت متأكد من حذف المجموعة "${name}"؟`)) {
            router.delete(`/contacts/customer-groups/${id}`, { preserveScroll: true });
        }
    };

    const rows = groups?.data || [];

    return (
        <AppLayout title="مجموعات جهات التعامل">
            <Head title="مجموعات جهات التعامل" />

            <PageHeader
                title="مجموعات العملاء والموردين"
                icon={Building2}
                breadcrumb="جهات الاتصال / المجموعات"
                actions={
                    can?.manage && (
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white font-bold text-sm shadow-sm transition"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Plus size={18} />
                            <span>إضافة مجموعة جديدة</span>
                        </button>
                    )
                }
            />

            {pageErrors?.group && (
                <div className="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="shrink-0" />
                    <span>{pageErrors.group}</span>
                </div>
            )}

            <FilterPanel onSubmit={applyFilters} onReset={resetFilters}>
                <FilterInput
                    label="بحث باسم المجموعة"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="ابحث..."
                    colSpan="lg:col-span-3"
                />
                <FilterSelect label="النوع" value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)}>
                    <option value="">جميع الأنواع</option>
                    <option value="customer">عملاء فقط</option>
                    <option value="supplier">موردين فقط</option>
                    <option value="both">مشترك</option>
                </FilterSelect>
            </FilterPanel>

            <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                <div className="p-4 border-b border-slate-100">
                    <DataTableToolbar
                        title="مجموعات جهات التعامل"
                        filename="contact_groups"
                        columns={columns.filter(c => c.key !== 'actions')}
                        onToggleColumn={handleToggleColumn}
                        rows={rows}
                        perPage={perPage}
                        onPerPageChange={handlePerPageChange}
                    />
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-right text-sm text-slate-700">
                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                            <tr>
                                {isColVisible('name') && <th className="px-5 py-3.5">اسم المجموعة</th>}
                                {isColVisible('type') && <th className="px-5 py-3.5">النوع</th>}
                                {isColVisible('discount_percent') && <th className="px-5 py-3.5 text-center">نسبة الخصم (%)</th>}
                                {isColVisible('selling_price_group') && <th className="px-5 py-3.5">فئة سعر البيع المربوطة</th>}
                                {isColVisible('contacts_count') && <th className="px-5 py-3.5 text-center">عدد الأعضاء</th>}
                                {isColVisible('actions') && <th className="px-5 py-3.5 text-center">الإجراءات</th>}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan="6" className="px-5 py-12 text-center text-slate-400 font-bold">
                                        لا توجد مجموعات مسجلة مطابقة للبحث.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((g) => (
                                    <tr key={g.id} className="hover:bg-slate-50/80 transition">
                                        {isColVisible('name') && (
                                            <td className="px-5 py-3.5 font-bold text-slate-900">
                                                <div className="flex items-center gap-2">
                                                    <Building2 size={16} className="text-[#1E6CB6]" />
                                                    <span>{g.name}</span>
                                                </div>
                                            </td>
                                        )}
                                        {isColVisible('type') && (
                                            <td className="px-5 py-3.5 text-xs font-bold">
                                                <span className={`px-2.5 py-1 rounded-full border ${
                                                    g.type === 'supplier'
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : g.type === 'customer'
                                                        ? 'bg-blue-50 text-[#1E6CB6] border-blue-200'
                                                        : 'bg-purple-50 text-purple-700 border-purple-200'
                                                }`}>
                                                    {g.type === 'supplier' ? 'موردين' : g.type === 'customer' ? 'عملاء' : 'مشترك (عملاء وموردين)'}
                                                </span>
                                            </td>
                                        )}
                                        {isColVisible('discount_percent') && (
                                            <td className="px-5 py-3.5 text-center font-mono font-bold text-emerald-700">
                                                {parseFloat(g.discount_percent || 0).toFixed(2)}%
                                            </td>
                                        )}
                                        {isColVisible('selling_price_group') && (
                                            <td className="px-5 py-3.5 text-slate-700">
                                                {g.selling_price_group?.name || '—'}
                                            </td>
                                        )}
                                        {isColVisible('contacts_count') && (
                                            <td className="px-5 py-3.5 text-center font-mono font-bold text-slate-800">
                                                {g.contacts_count || 0}
                                            </td>
                                        )}
                                        {isColVisible('actions') && (
                                            <td className="px-5 py-3.5 text-center">
                                                <div className="flex items-center justify-center gap-2">
                                                    {can?.manage && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditModal(g)}
                                                            className="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                            title="تعديل"
                                                        >
                                                            <Edit3 size={16} />
                                                        </button>
                                                    )}
                                                    {can?.delete && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(g.id, g.name)}
                                                            className="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition"
                                                            title="حذف"
                                                        >
                                                            <Trash2 size={16} />
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination paginator={groups} label="مجموعة" />
            </div>

            <ModalShell
                open={isModalOpen}
                onClose={closeModal}
                title={editingGroup ? 'تعديل مجموعة جهات تعامل' : 'إضافة مجموعة جديدة'}
                maxWidth="max-w-md"
            >
                {Object.keys(errors).length > 0 && (
                    <div className="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
                        <ul className="list-disc list-inside space-y-1">
                            {Object.values(errors).map((err, i) => (
                                <li key={i}>{err}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            اسم المجموعة <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            required
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="مثال: تجار الجملة VIP"
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            نوع المجموعة
                        </label>
                        <select
                            value={data.type}
                            onChange={(e) => setData('type', e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 font-bold focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        >
                            <option value="customer">عملاء فقط</option>
                            <option value="supplier">موردين فقط</option>
                            <option value="both">مشترك (عملاء وموردين)</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            نسبة الخصم التلقائية (%)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            value={data.discount_percent}
                            onChange={(e) => setData('discount_percent', e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 font-mono focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-bold text-slate-700 mb-1.5">
                            فئة سعر البيع المربوطة
                        </label>
                        <select
                            value={data.selling_price_group_id}
                            onChange={(e) => setData('selling_price_group_id', e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-[#1E6CB6]"
                        >
                            <option value="">بدون فئة خاصة (الافتراضي)</option>
                            {sellingPriceGroups.map((sp) => (
                                <option key={sp.id} value={sp.id}>{sp.name}</option>
                            ))}
                        </select>
                    </div>

                    <div className="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={closeModal}
                            className="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-5 py-2 rounded-xl text-white font-bold text-sm shadow-sm transition disabled:opacity-50"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Save size={16} />
                            <span>{processing ? 'جاري الحفظ...' : 'حفظ'}</span>
                        </button>
                    </div>
                </form>
            </ModalShell>
        </AppLayout>
    );
}
