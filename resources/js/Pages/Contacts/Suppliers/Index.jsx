import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    Truck,
    Plus,
    Filter,
    Search,
    RotateCcw,
    Eye,
    Edit3,
    Trash2,
    FileText,
    CheckCircle2,
    XCircle,
    Phone,
    Mail,
    Building2,
    CreditCard
} from 'lucide-react';

export default function Index({ suppliers, groups, filters }) {
    const { auth } = usePage().props;
    const userPermissions = auth?.user?.permissions || [];
    const isAdmin = auth?.user?.roles?.includes('مدير النظام') || auth?.user?.roles?.includes('admin');
    const canCreate = isAdmin || userPermissions.includes('contacts.suppliers.view') || userPermissions.includes('contacts.view');

    const [search, setSearch] = useState(filters?.search || '');
    const [groupId, setGroupId] = useState(filters?.contact_group_id || '');
    const [isActive, setIsActive] = useState(filters?.is_active ?? '');

    const applyFilters = () => {
        router.get('/contacts/suppliers', {
            search,
            contact_group_id: groupId,
            is_active: isActive,
        }, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const resetFilters = () => {
        setSearch('');
        setGroupId('');
        setIsActive('');
        router.get('/contacts/suppliers');
    };

    const handleDelete = (id, name) => {
        if (confirm(`هل أنت متأكد من رغبتك في حذف المورد "${name}"؟`)) {
            router.delete(`/contacts/${id}`);
        }
    };

    const handleToggleActive = (id) => {
        router.post(`/contacts/${id}/toggle-active`, {}, {
            preserveScroll: true,
        });
    };

    // Calculate totals for summary cards
    const totalCount = suppliers?.total || suppliers?.data?.length || 0;
    const totalPayable = suppliers?.data?.reduce((acc, s) => acc + (parseFloat(s.current_balance) || 0), 0) || 0;

    return (
        <AppLayout title="إدارة الموردين">
            <Head title="الموردين" />

            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div className="flex items-center gap-2 text-xs text-slate-500 mb-1">
                        <Link href="/contacts" className="hover:text-slate-700 transition">جهات الاتصال</Link>
                        <span>/</span>
                        <span className="text-slate-800 font-bold">الموردين</span>
                    </div>
                    <h2 className="text-xl font-black text-slate-800 flex items-center gap-2">
                        <Truck className="text-[#1E6CB6]" size={24} />
                        <span>قائمة الموردين</span>
                    </h2>
                </div>

                {canCreate && (
                    <Link
                        href="/contacts/suppliers/create"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-sm hover:shadow transition"
                    >
                        <Plus size={16} />
                        <span>إضافة مورد جديد</span>
                    </Link>
                )}
            </div>

            {/* Summary Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-2">
                        <span className="text-xs font-bold text-slate-500">إجمالي الموردين</span>
                        <div className="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600">
                            <Truck size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-800">{totalCount}</div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-2">
                        <span className="text-xs font-bold text-slate-500">إجمالي المستحق في الصفحة</span>
                        <div className="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600">
                            <CreditCard size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-amber-600">
                        {totalPayable.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <span className="text-xs text-slate-400 font-medium">ر.س</span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-2">
                        <span className="text-xs font-bold text-slate-500">إدارة المجموعات</span>
                        <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-[#1E6CB6]">
                            <Building2 size={18} />
                        </div>
                    </div>
                    <Link
                        href="/contacts/customer-groups"
                        className="text-xs font-bold text-[#1E6CB6] hover:text-[#15528A] transition flex items-center gap-1 mt-2"
                    >
                        <span>عرض وتعديل المجموعات</span>
                        <span>←</span>
                    </Link>
                </div>
            </div>

            {/* Filters Bar */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 mb-6 shadow-2xs">
                <div className="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <Search size={14} className="text-slate-400" />
                            <span>البحث (الاسم / الكود / الهاتف)</span>
                        </label>
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                            placeholder="ابحث بالاسم، الكود، الهاتف، الضريبة..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <Building2 size={14} className="text-slate-400" />
                            <span>المجموعة</span>
                        </label>
                        <select
                            value={groupId}
                            onChange={(e) => setGroupId(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">جميع المجموعات</option>
                            {groups?.map((g) => (
                                <option key={g.id} value={g.id}>{g.name}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5">الحالة</label>
                        <select
                            value={isActive}
                            onChange={(e) => setIsActive(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-[#1E6CB6] transition"
                        >
                            <option value="">جميع الحالات</option>
                            <option value="1">نشط</option>
                            <option value="0">معطل</option>
                        </select>
                    </div>

                    <div className="flex items-end gap-2">
                        <button
                            type="button"
                            onClick={applyFilters}
                            className="flex-1 bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold py-2 px-4 rounded-xl text-xs transition flex items-center justify-center gap-2 shadow-2xs"
                        >
                            <Filter size={15} />
                            <span>تطبيق</span>
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition border border-slate-200"
                            title="إعادة تعيين"
                        >
                            <RotateCcw size={16} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Table */}
            <div className="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
                <div className="overflow-x-auto">
                    <table className="w-full text-right text-xs text-slate-700">
                        <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200 uppercase">
                            <tr>
                                <th className="px-5 py-3.5">الرمز</th>
                                <th className="px-5 py-3.5">اسم المورد</th>
                                <th className="px-5 py-3.5">الهاتف / البريد</th>
                                <th className="px-5 py-3.5">المجموعة</th>
                                <th className="px-5 py-3.5 text-left">الرصيد المستحق</th>
                                <th className="px-5 py-3.5 text-center">الحالة</th>
                                <th className="px-5 py-3.5 text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {suppliers?.data?.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="px-5 py-12 text-center text-slate-400 font-bold">
                                        لا يوجد موردين مطابقين للبحث.
                                    </td>
                                </tr>
                            ) : (
                                suppliers?.data?.map((s) => {
                                    const balance = parseFloat(s.current_balance) || 0;
                                    return (
                                        <tr key={s.id} className="hover:bg-slate-50/80 transition">
                                            <td className="px-5 py-3.5 font-mono font-bold text-[#1E6CB6]">
                                                {s.code || `SUP-${s.id}`}
                                            </td>
                                            <td className="px-5 py-3.5 font-bold text-slate-800">
                                                <Link
                                                    href={`/contacts/suppliers/${s.id}`}
                                                    className="hover:text-[#1E6CB6] transition"
                                                >
                                                    {s.name}
                                                </Link>
                                                {s.type === 'both' && (
                                                    <span className="mr-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                        عميل ومورد
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5 text-slate-500 text-xs space-y-1">
                                                {s.phone && (
                                                    <div className="flex items-center gap-1.5 text-slate-600">
                                                        <Phone size={12} className="text-slate-400" />
                                                        <span dir="ltr">{s.phone}</span>
                                                    </div>
                                                )}
                                                {s.email && (
                                                    <div className="flex items-center gap-1.5 text-slate-500">
                                                        <Mail size={12} className="text-slate-400" />
                                                        <span>{s.email}</span>
                                                    </div>
                                                )}
                                                {!s.phone && !s.email && <span>—</span>}
                                            </td>
                                            <td className="px-5 py-3.5 text-slate-600 text-xs">
                                                {s.group?.name || '—'}
                                            </td>
                                            <td className="px-5 py-3.5 text-left font-mono font-bold">
                                                <span className={balance > 0 ? 'text-amber-600' : balance < 0 ? 'text-[#1E6CB6]' : 'text-slate-500'}>
                                                    {balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                                                </span>
                                                <span className="text-[11px] text-slate-400 mr-1">ر.س</span>
                                            </td>
                                            <td className="px-5 py-3.5 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => handleToggleActive(s.id)}
                                                    className={`inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold transition border ${
                                                        s.is_active
                                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                                            : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                                    }`}
                                                >
                                                    {s.is_active ? (
                                                        <>
                                                            <CheckCircle2 size={12} />
                                                            <span>نشط</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <XCircle size={12} />
                                                            <span>معطل</span>
                                                        </>
                                                    )}
                                                </button>
                                            </td>
                                            <td className="px-5 py-3.5 text-center">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <Link
                                                        href={`/contacts/suppliers/${s.id}`}
                                                        className="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 transition"
                                                        title="عرض التفاصيل"
                                                    >
                                                        <Eye size={14} />
                                                    </Link>
                                                    <Link
                                                        href={`/contacts/${s.id}/ledger`}
                                                        className="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1E6CB6] transition"
                                                        title="كشف الحساب"
                                                    >
                                                        <FileText size={14} />
                                                    </Link>
                                                    <Link
                                                        href={`/contacts/suppliers/${s.id}/edit`}
                                                        className="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 transition"
                                                        title="تعديل"
                                                    >
                                                        <Edit3 size={14} />
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDelete(s.id, s.name)}
                                                        className="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition"
                                                        title="حذف"
                                                    >
                                                        <Trash2 size={14} />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* Pagination */}
                {suppliers?.links?.length > 3 && (
                    <div className="p-4 border-t border-slate-200 bg-slate-50/50 flex items-center justify-between text-xs text-slate-500">
                        <div>
                            عرض {suppliers?.from || 0} إلى {suppliers?.to || 0} من أصل {suppliers?.total || 0} مورد
                        </div>
                        <div className="flex gap-1">
                            {suppliers?.links?.map((link, idx) => (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    preserveState
                                    className={`px-3 py-1.5 rounded-lg font-bold transition text-xs ${
                                        link.active
                                            ? 'bg-[#1E6CB6] text-white shadow-2xs'
                                            : !link.url
                                            ? 'text-slate-400 cursor-not-allowed bg-transparent'
                                            : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
