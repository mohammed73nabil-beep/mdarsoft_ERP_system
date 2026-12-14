import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    Building2,
    Plus,
    Warehouse,
    Phone,
    MapPin,
    X,
    Search,
    Pencil,
    Power,
    Wrench,
} from 'lucide-react';

export default function SettingsBranches({ branches = [], filters = {} }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingBranch, setEditingBranch] = useState(null);
    const [searchQuery, setSearchQuery] = useState(filters?.search || '');

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        code: '',
        phone: '',
        address: '',
    });

    const openCreateModal = () => {
        setEditingBranch(null);
        reset();
        clearErrors();
        setIsModalOpen(true);
    };

    const openEditModal = (branch) => {
        setEditingBranch(branch);
        clearErrors();
        setData({
            name: branch.name || '',
            code: branch.code || '',
            phone: branch.phone || '',
            address: branch.address || '',
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingBranch) {
            put(`/settings/branches/${editingBranch.id}`, {
                onSuccess: () => {
                    setIsModalOpen(false);
                    setEditingBranch(null);
                    reset();
                },
            });
        } else {
            post('/settings/branches', {
                onSuccess: () => {
                    setIsModalOpen(false);
                    reset();
                },
            });
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/settings/branches', { search: searchQuery }, { preserveState: true, replace: true });
    };

    const handleToggleActive = (branch) => {
        router.patch(`/settings/branches/${branch.id}/toggle-active`, {}, { preserveScroll: true });
    };

    const inputStyle = {
        width: '100%',
        padding: '10px 12px',
        borderRadius: '8px',
        border: '1px solid #cbd5e1',
        fontSize: '14px',
        boxSizing: 'border-box',
    };

    return (
        <AppLayout>
            <Head title="فروع النشاط والمستودعات" />

            <div style={{ padding: '24px', maxWidth: '1240px', margin: '0 auto' }}>
                <div style={{
                    display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                    marginBottom: '24px', flexWrap: 'wrap', gap: '16px',
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                        <div style={{
                            width: '48px', height: '48px', borderRadius: '14px',
                            background: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            boxShadow: '0 6px 16px rgba(14, 165, 233, 0.25)',
                        }}>
                            <Building2 size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>
                                فروع النشاط والمستودعات
                            </h1>
                            <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>
                                إدارة فروع النشاط، المستودعات التابعة، وحالة التشغيل
                            </p>
                        </div>
                    </div>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <form onSubmit={handleSearch} style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <div style={{ position: 'relative' }}>
                                <Search size={15} color="#94a3b8" style={{ position: 'absolute', right: '10px', top: '50%', transform: 'translateY(-50%)' }} />
                                <input
                                    type="text"
                                    placeholder="بحث باسم الفرع أو الكود..."
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    style={{
                                        padding: '9px 34px 9px 12px',
                                        borderRadius: '10px',
                                        border: '1px solid #cbd5e1',
                                        fontSize: '13px',
                                        width: '230px',
                                    }}
                                />
                            </div>
                        </form>

                        <button
                            type="button"
                            onClick={openCreateModal}
                            style={{
                                display: 'flex', alignItems: 'center', gap: '8px',
                                padding: '10px 18px', borderRadius: '10px', border: 'none',
                                background: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
                                color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                            }}
                        >
                            <Plus size={16} />
                            إضافة فرع جديد
                        </button>
                    </div>
                </div>

                {/* Branches Table */}
                <div style={{
                    background: '#fff', border: '1px solid #e2e8f0',
                    borderRadius: '16px', overflow: 'hidden',
                    boxShadow: '0 4px 16px rgba(0,0,0,0.02)',
                }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                        <thead>
                            <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', fontSize: '13px', color: '#475569' }}>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>الاسم</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>معرف الموقع (الكود)</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>العنوان</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>الهاتف</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>المستودعات</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>الحالة</th>
                                <th style={{ padding: '14px 16px', fontWeight: 700 }}>خيارات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {branches.length === 0 ? (
                                <tr>
                                    <td colSpan={7} style={{ padding: '36px', textAlign: 'center', color: '#64748b', fontSize: '14px' }}>
                                        لا توجد فروع مطابقة للبحث.
                                    </td>
                                </tr>
                            ) : (
                                branches.map((b) => (
                                    <tr key={b.id} style={{ borderBottom: '1px solid #f1f5f9', fontSize: '14px', color: '#1e293b' }}>
                                        <td style={{ padding: '14px 16px', fontWeight: 700 }}>{b.name}</td>
                                        <td style={{ padding: '14px 16px', fontFamily: 'monospace', color: '#0369a1' }}>{b.code}</td>
                                        <td style={{ padding: '14px 16px', color: '#475569' }}>
                                            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                                                <MapPin size={13} color="#94a3b8" />
                                                {b.address || '—'}
                                            </span>
                                        </td>
                                        <td style={{ padding: '14px 16px', color: '#475569' }}>
                                            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                                                <Phone size={13} color="#94a3b8" />
                                                {b.phone || '—'}
                                            </span>
                                        </td>
                                        <td style={{ padding: '14px 16px' }}>
                                            <span style={{
                                                display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                padding: '3px 8px', borderRadius: '6px',
                                                background: '#f1f5f9', fontSize: '12px', fontWeight: 600,
                                            }}>
                                                <Warehouse size={13} />
                                                {b.warehouses_count ?? b.warehouses?.length ?? 0}
                                            </span>
                                        </td>
                                        <td style={{ padding: '14px 16px' }}>
                                            <span style={{
                                                padding: '4px 10px', borderRadius: '999px', fontSize: '12px', fontWeight: 700,
                                                background: b.is_active ? '#ecfdf5' : '#fef2f2',
                                                color: b.is_active ? '#047857' : '#b91c1c',
                                            }}>
                                                {b.is_active ? 'نشط' : 'معطل'}
                                            </span>
                                        </td>
                                        <td style={{ padding: '14px 16px' }}>
                                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                                <button
                                                    type="button"
                                                    onClick={() => openEditModal(b)}
                                                    style={{
                                                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                        padding: '6px 10px', borderRadius: '7px',
                                                        border: '1px solid #bae6fd', background: '#f0f9ff',
                                                        color: '#0369a1', fontSize: '12px', fontWeight: 700, cursor: 'pointer',
                                                    }}
                                                >
                                                    <Pencil size={13} />
                                                    تعديل
                                                </button>

                                                <button
                                                    type="button"
                                                    onClick={() => router.get(`/settings/branches/${b.id}/invoice-settings`)}
                                                    style={{
                                                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                        padding: '6px 10px', borderRadius: '7px',
                                                        border: '1px solid #bbf7d0', background: '#f0fdf4',
                                                        color: '#15803d', fontSize: '12px', fontWeight: 700, cursor: 'pointer',
                                                    }}
                                                >
                                                    <Wrench size={13} />
                                                    إعدادات
                                                </button>

                                                <button
                                                    type="button"
                                                    onClick={() => handleToggleActive(b)}
                                                    style={{
                                                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                        padding: '6px 10px', borderRadius: '7px',
                                                        border: b.is_active ? '1px solid #fecaca' : '1px solid #bbf7d0',
                                                        background: b.is_active ? '#fef2f2' : '#f0fdf4',
                                                        color: b.is_active ? '#b91c1c' : '#15803d',
                                                        fontSize: '12px', fontWeight: 700, cursor: 'pointer',
                                                    }}
                                                >
                                                    <Power size={13} />
                                                    {b.is_active ? 'تعطيل' : 'تفعيل'}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Create / Edit Branch Modal */}
            {isModalOpen && (
                <div style={{
                    position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.5)',
                    display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50,
                }}>
                    <div style={{
                        background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '500px',
                        padding: '24px', boxShadow: '0 20px 40px rgba(0,0,0,0.15)',
                    }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                            <h2 style={{ margin: 0, fontSize: '18px', fontWeight: 800, color: '#0f172a' }}>
                                {editingBranch ? 'تعديل بيانات فرع النشاط' : 'إضافة فرع نشاط جديد'}
                            </h2>
                            <button
                                type="button"
                                onClick={() => setIsModalOpen(false)}
                                style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}
                            >
                                <X size={20} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit}>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '14px', marginBottom: '22px' }}>
                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        اسم الفرع <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.name}
                                        onChange={e => setData('name', e.target.value)}
                                        style={inputStyle}
                                    />
                                    {errors.name && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.name}</p>}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        معرف الموقع / الكود <span style={{ color: '#ef4444' }}>*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.code}
                                        onChange={e => setData('code', e.target.value)}
                                        placeholder="مثال: BR-02"
                                        style={inputStyle}
                                    />
                                    {errors.code && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.code}</p>}
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        رقم الهاتف
                                    </label>
                                    <input
                                        type="text"
                                        value={data.phone}
                                        onChange={e => setData('phone', e.target.value)}
                                        style={inputStyle}
                                    />
                                </div>

                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, color: '#334155', marginBottom: '6px' }}>
                                        العنوان
                                    </label>
                                    <textarea
                                        rows={2}
                                        value={data.address}
                                        onChange={e => setData('address', e.target.value)}
                                        style={inputStyle}
                                    />
                                </div>
                            </div>

                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
                                    style={{
                                        padding: '9px 18px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                        background: '#fff', color: '#475569', fontSize: '13px', fontWeight: 700, cursor: 'pointer',
                                    }}
                                >
                                    إغلاق
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    style={{
                                        padding: '9px 20px', borderRadius: '8px', border: 'none',
                                        background: '#0ea5e9', color: '#fff', fontSize: '13px', fontWeight: 700,
                                        cursor: processing ? 'not-allowed' : 'pointer',
                                    }}
                                >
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
