import React, { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { printTable } from '@/utils/exportUtils';
import {
    Briefcase, Plus, Edit2, Trash2, X, Search,
    Download, Printer, SlidersHorizontal, ArrowUpDown,
} from 'lucide-react';

const DEFAULT_COLS = {
    name: true,
    email: true,
    phone: true,
    address: true,
    commission_rate: true,
    status: true,
};

const COL_LABELS = {
    name: 'الاسم',
    email: 'البريد الإلكتروني',
    phone: 'رقم الاتصال',
    address: 'العنوان',
    commission_rate: 'نسبة عمولة المبيعات (%)',
    status: 'الحالة',
};

export default function UsersRepresentatives({ representatives, filters = {} }) {
    const [search, setSearch]       = useState(filters.search || '');
    const [perPage, setPerPage]     = useState(Number(filters.per_page || 25));
    const [sortBy, setSortBy]       = useState(filters.sort_by || 'id');
    const [sortDir, setSortDir]     = useState(filters.sort_dir || 'desc');
    const [colVis, setColVis]       = useState(DEFAULT_COLS);
    const [colMenuOpen, setColMenuOpen] = useState(false);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingRep, setEditingRep]   = useState(null);

    const { data, setData, post, processing, errors, reset } = useForm({
        id: '',
        name: '',
        email: '',
        phone: '',
        address: '',
        commission_rate: '0',
        is_active: true,
    });

    const navigate = (overrides = {}) => {
        router.get('/users/representatives', {
            search,
            per_page: perPage,
            sort_by: sortBy,
            sort_dir: sortDir,
            ...overrides,
        }, { preserveState: true, preserveScroll: true });
    };

    const handleSort = (col) => {
        const nextDir = sortBy === col && sortDir === 'asc' ? 'desc' : 'asc';
        setSortBy(col);
        setSortDir(nextDir);
        navigate({ sort_by: col, sort_dir: nextDir });
    };

    const handlePerPage = (val) => {
        setPerPage(val);
        navigate({ per_page: val, page: 1 });
    };

    const buildExportUrl = (type) => {
        const params = new URLSearchParams({
            search,
            sort_by: sortBy,
            sort_dir: sortDir,
            export: type,
        });
        return `/users/representatives?${params.toString()}`;
    };

    const handlePrint = () => {
        const rows = (representatives.data || []).map((r) => ({
            'الاسم': r.name,
            'البريد الإلكتروني': r.email || '—',
            'رقم الاتصال': r.phone || '—',
            'العنوان': r.address || '—',
            'نسبة عمولة المبيعات (%)': `${Number(r.commission_rate).toFixed(2)}%`,
            'الحالة': r.is_active ? 'نشط' : 'معطل',
        }));
        printTable(rows, Object.keys(rows[0] || COL_LABELS), 'المندوبون');
    };

    const openCreateModal = () => {
        setEditingRep(null);
        reset();
        setData({ id: '', name: '', email: '', phone: '', address: '', commission_rate: '0', is_active: true });
        setIsModalOpen(true);
    };

    const openEditModal = (rep) => {
        setEditingRep(rep);
        setData({
            id: rep.id,
            name: rep.name,
            email: rep.email || '',
            phone: rep.phone || '',
            address: rep.address || '',
            commission_rate: String(rep.commission_rate || 0),
            is_active: rep.is_active,
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/users/representatives', {
            onSuccess: () => setIsModalOpen(false),
        });
    };

    const handleDelete = (rep) => {
        if (confirm(`هل أنت متأكد من حذف المندوب "${rep.name}"؟`)) {
            router.delete(`/users/representatives/${rep.id}`);
        }
    };

    const SortableTh = ({ col, label }) => (
        <th
            onClick={() => handleSort(col)}
            style={{ padding: '14px 16px', cursor: 'pointer', userSelect: 'none' }}
        >
            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                {label}
                <ArrowUpDown size={13} color={sortBy === col ? '#059669' : '#94a3b8'} />
            </span>
        </th>
    );

    return (
        <AppLayout>
            <Head title="المندوبون" />

            <div dir="rtl" style={{ padding: '24px', maxWidth: '1240px', margin: '0 auto' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', flexWrap: 'wrap', gap: '12px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                        <div style={{
                            width: '48px', height: '48px', borderRadius: '14px',
                            background: 'linear-gradient(135deg, #10b981, #059669)',
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            boxShadow: '0 6px 16px rgba(16, 185, 129, 0.25)',
                        }}>
                            <Briefcase size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>المندوبون</h1>
                            <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>إدارة مناديب المبيعات ونسب العمولة</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={openCreateModal}
                        style={{
                            display: 'flex', alignItems: 'center', gap: '8px',
                            padding: '10px 18px', borderRadius: '10px', border: 'none',
                            background: 'linear-gradient(135deg, #10b981, #059669)',
                            color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                        }}
                    >
                        <Plus size={16} />
                        إضافة
                    </button>
                </div>

                {/* شريط الأدوات: عرض، تصدير، طباعة، رؤية العمود، بحث */}
                <div style={{
                    background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px',
                    padding: '12px 16px', marginBottom: '16px', display: 'flex',
                    alignItems: 'center', gap: '10px', flexWrap: 'wrap',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', color: '#475569' }}>
                        <span>عرض</span>
                        <select
                            value={perPage}
                            onChange={(e) => handlePerPage(Number(e.target.value))}
                            style={{ padding: '6px 10px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '13px', background: '#fff' }}
                        >
                            {[10, 25, 50, 100].map((n) => <option key={n} value={n}>{n}</option>)}
                        </select>
                        <span>إدخالات</span>
                    </div>

                    <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
                        <a href={buildExportUrl('csv')} style={toolBtnStyle}>
                            <Download size={14} /> تصدير إلى CSV
                        </a>
                        <a href={buildExportUrl('excel')} style={toolBtnStyle}>
                            <Download size={14} /> تصدير إلى Excel
                        </a>
                        <button type="button" onClick={handlePrint} style={toolBtnStyle}>
                            <Printer size={14} /> طباعة
                        </button>

                        <div style={{ position: 'relative' }}>
                            <button type="button" onClick={() => setColMenuOpen(!colMenuOpen)} style={toolBtnStyle}>
                                <SlidersHorizontal size={14} /> رؤية العمود
                            </button>
                            {colMenuOpen && (
                                <div style={{
                                    position: 'absolute', top: '110%', right: 0, background: '#fff',
                                    border: '1px solid #e2e8f0', borderRadius: '10px', padding: '8px',
                                    zIndex: 40, minWidth: '180px', boxShadow: '0 8px 24px rgba(0,0,0,.1)',
                                }}>
                                    {Object.entries(COL_LABELS).map(([k, lbl]) => (
                                        <label key={k} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '5px 8px', fontSize: '13px', cursor: 'pointer' }}>
                                            <input type="checkbox" checked={colVis[k]} onChange={() => setColVis((p) => ({ ...p, [k]: !p[k] }))} />
                                            {lbl}
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    <div style={{ position: 'relative', marginRight: 'auto', minWidth: '220px' }}>
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && navigate({ page: 1 })}
                            placeholder="بحث ..."
                            style={{ width: '100%', padding: '7px 12px 7px 34px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '13px', boxSizing: 'border-box' }}
                        />
                        <Search
                            size={15}
                            color="#94a3b8"
                            onClick={() => navigate({ page: 1 })}
                            style={{ position: 'absolute', left: '10px', top: '50%', transform: 'translateY(-50%)', cursor: 'pointer' }}
                        />
                    </div>
                </div>

                {/* الجدول */}
                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px', overflow: 'hidden', boxShadow: '0 4px 16px rgba(0,0,0,0.02)' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                        <thead>
                            <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', color: '#475569', fontSize: '13px', fontWeight: 700 }}>
                                {colVis.name && <SortableTh col="name" label="الاسم" />}
                                {colVis.email && <SortableTh col="email" label="البريد الإلكتروني" />}
                                {colVis.phone && <SortableTh col="phone" label="رقم الاتصال" />}
                                {colVis.address && <SortableTh col="address" label="العنوان" />}
                                {colVis.commission_rate && <SortableTh col="commission_rate" label="نسبة عمولة المبيعات (%)" />}
                                {colVis.status && <th style={{ padding: '14px 16px' }}>الحالة</th>}
                                <th style={{ padding: '14px 16px', textAlign: 'left' }}>خيار</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(representatives.data || []).map((rep, i) => (
                                <tr key={rep.id} style={{ borderBottom: i === representatives.data.length - 1 ? 'none' : '1px solid #f1f5f9', fontSize: '14px' }}>
                                    {colVis.name && <td style={{ padding: '14px 16px', fontWeight: 700, color: '#1e293b' }}>{rep.name}</td>}
                                    {colVis.email && <td style={{ padding: '14px 16px', color: '#64748b' }}>{rep.email || '—'}</td>}
                                    {colVis.phone && <td style={{ padding: '14px 16px', color: '#64748b' }}>{rep.phone || '—'}</td>}
                                    {colVis.address && <td style={{ padding: '14px 16px', color: '#64748b' }}>{rep.address || '—'}</td>}
                                    {colVis.commission_rate && <td style={{ padding: '14px 16px', fontWeight: 700, color: '#059669' }}>{Number(rep.commission_rate).toFixed(2)}%</td>}
                                    {colVis.status && (
                                        <td style={{ padding: '14px 16px' }}>
                                            <span style={{
                                                padding: '4px 8px', borderRadius: '6px', fontSize: '11px', fontWeight: 700,
                                                background: rep.is_active ? '#ecfdf5' : '#fef2f2',
                                                color: rep.is_active ? '#047857' : '#b91c1c',
                                            }}>
                                                {rep.is_active ? 'نشط' : 'معطل'}
                                            </span>
                                        </td>
                                    )}
                                    <td style={{ padding: '14px 16px', textAlign: 'left' }}>
                                        <div style={{ display: 'inline-flex', gap: '6px' }}>
                                            <button
                                                type="button"
                                                onClick={() => openEditModal(rep)}
                                                style={{
                                                    padding: '6px 10px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                                    background: '#fff', color: '#334155', cursor: 'pointer',
                                                    fontSize: '12px', fontWeight: 600, display: 'flex', alignItems: 'center', gap: '4px',
                                                }}
                                            >
                                                <Edit2 size={13} /> تعديل
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(rep)}
                                                style={{
                                                    padding: '6px 10px', borderRadius: '8px', border: 'none',
                                                    background: '#fef2f2', color: '#b91c1c', cursor: 'pointer',
                                                    fontSize: '12px', fontWeight: 600, display: 'flex', alignItems: 'center', gap: '4px',
                                                }}
                                            >
                                                <Trash2 size={13} /> حذف
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {(representatives.data || []).length === 0 && (
                                <tr>
                                    <td colSpan="7" style={{ textAlign: 'center', padding: '32px', color: '#94a3b8' }}>
                                        لا يوجد مناديب مسجلون حالياً.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {/* عداد الترقيم وأزرار السابق / التالي */}
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: '14px', fontSize: '13px', color: '#64748b', flexWrap: 'wrap', gap: '8px' }}>
                    <span>
                        عرض {representatives.from || 0} إلى {representatives.to || 0} من {representatives.total || 0} إدخالات
                    </span>
                    <div style={{ display: 'flex', gap: '6px' }}>
                        <button
                            type="button"
                            disabled={!representatives.prev_page_url}
                            onClick={() => representatives.prev_page_url && router.get(representatives.prev_page_url)}
                            style={{ ...pageBtnStyle, opacity: representatives.prev_page_url ? 1 : 0.5 }}
                        >
                            السابق
                        </button>
                        <span style={{ ...pageBtnStyle, background: '#059669', color: '#fff', borderColor: '#059669' }}>
                            {representatives.current_page || 1}
                        </span>
                        <button
                            type="button"
                            disabled={!representatives.next_page_url}
                            onClick={() => representatives.next_page_url && router.get(representatives.next_page_url)}
                            style={{ ...pageBtnStyle, opacity: representatives.next_page_url ? 1 : 0.5 }}
                        >
                            التالي
                        </button>
                    </div>
                </div>
            </div>

            {isModalOpen && (
                <div style={{ position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.65)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50, backdropFilter: 'blur(4px)' }}>
                    <div dir="rtl" style={{ background: '#fff', borderRadius: '18px', width: '90%', maxWidth: '480px', padding: '24px', boxShadow: '0 25px 50px rgba(0,0,0,0.25)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                            <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800, color: '#0f172a' }}>
                                {editingRep ? 'تعديل مندوب' : 'إضافة مندوب'}
                            </h3>
                            <button type="button" onClick={() => setIsModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}>
                                <X size={20} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit}>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '14px', marginBottom: '20px' }}>
                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        الاسم <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input type="text" required value={data.name} onChange={e => setData('name', e.target.value)}
                                        style={{ width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' }} />
                                    {errors.name && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.name}</p>}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>البريد الإلكتروني</label>
                                    <input type="email" value={data.email} onChange={e => setData('email', e.target.value)}
                                        style={{ width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' }} />
                                    {errors.email && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.email}</p>}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>رقم الاتصال</label>
                                    <input type="text" value={data.phone} onChange={e => setData('phone', e.target.value)}
                                        style={{ width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' }} />
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>العنوان</label>
                                    <textarea rows={2} value={data.address} onChange={e => setData('address', e.target.value)}
                                        style={{ width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' }} />
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        نسبة عمولة المبيعات (%) <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input type="number" step="0.01" min="0" max="100" required value={data.commission_rate}
                                        onChange={e => setData('commission_rate', e.target.value)}
                                        style={{ width: '100%', padding: '10px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' }} />
                                </div>
                            </div>

                            <div style={{ display: 'flex', gap: '10px' }}>
                                <button type="button" onClick={() => setIsModalOpen(false)}
                                    style={{ padding: '10px 18px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#fff', color: '#475569', fontWeight: 600, fontSize: '14px', cursor: 'pointer' }}>
                                    إغلاق
                                </button>
                                <button type="submit" disabled={processing}
                                    style={{ flex: 1, padding: '10px 18px', borderRadius: '8px', border: 'none', background: 'linear-gradient(135deg, #10b981, #059669)', color: '#fff', fontWeight: 700, fontSize: '14px', cursor: 'pointer' }}>
                                    {processing ? 'جاري الحفظ...' : 'حفظ'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

const toolBtnStyle = {
    display: 'inline-flex', alignItems: 'center', gap: '5px',
    padding: '7px 11px', borderRadius: '8px', border: '1px solid #e2e8f0',
    background: '#f8fafc', color: '#475569', fontSize: '12px',
    fontWeight: 600, cursor: 'pointer', textDecoration: 'none',
};

const pageBtnStyle = {
    padding: '6px 12px', borderRadius: '8px', border: '1px solid #e2e8f0',
    background: '#fff', color: '#475569', fontSize: '12px',
    fontWeight: 600, cursor: 'pointer',
};
