import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Barcode, Plus, Pencil, Trash2, X } from 'lucide-react';

export default function SettingsBarcodes({ barcodes = [] }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        description: '',
        sticker_type: 'sheet',
        width: 50,
        height: 25,
        paper_width: 210,
        is_default: false,
    });

    const openCreate = () => {
        setEditing(null);
        reset();
        setIsModalOpen(true);
    };

    const openEdit = (item) => {
        setEditing(item);
        setData({
            name: item.name,
            description: item.description || '',
            sticker_type: item.sticker_type,
            width: item.width,
            height: item.height,
            paper_width: item.paper_width,
            is_default: Boolean(item.is_default),
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/settings/barcodes/${editing.id}`, { onSuccess: () => setIsModalOpen(false) });
        } else {
            post('/settings/barcodes', { onSuccess: () => { setIsModalOpen(false); reset(); } });
        }
    };

    const inputStyle = { width: '100%', padding: '9px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' };

    return (
        <AppLayout>
            <Head title="إعدادات الباركود" />
            <div style={{ padding: '24px', maxWidth: '1200px', margin: '0 auto' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '22px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <div style={{ width: '44px', height: '44px', borderRadius: '12px', background: '#0f172a', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <Barcode size={22} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '20px', fontWeight: 800 }}>إعدادات الباركود</h1>
                            <p style={{ margin: '2px 0 0', fontSize: '13px', color: '#64748b' }}>إدارة قوالب ملصقات الباركود وأبعاد الطباعة</p>
                        </div>
                    </div>
                    <button type="button" onClick={openCreate} style={{ display: 'flex', alignItems: 'center', gap: '6px', padding: '10px 16px', borderRadius: '10px', border: 'none', background: '#0f172a', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>
                        <Plus size={16} /> إضافة لاصق باركود
                    </button>
                </div>

                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', overflow: 'hidden' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                        <thead>
                            <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', fontSize: '13px', color: '#475569' }}>
                                <th style={{ padding: '12px 16px' }}>الاسم</th>
                                <th style={{ padding: '12px 16px' }}>النوع</th>
                                <th style={{ padding: '12px 16px' }}>الأبعاد (مم)</th>
                                <th style={{ padding: '12px 16px' }}>عرض الورق</th>
                                <th style={{ padding: '12px 16px' }}>افتراضي</th>
                                <th style={{ padding: '12px 16px' }}>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {barcodes.length === 0 ? (
                                <tr><td colSpan={6} style={{ padding: '28px', textAlign: 'center', color: '#64748b' }}>لا توجد إعدادات باركود مسجلة.</td></tr>
                            ) : barcodes.map((b) => (
                                <tr key={b.id} style={{ borderBottom: '1px solid #f1f5f9', fontSize: '14px' }}>
                                    <td style={{ padding: '12px 16px', fontWeight: 700 }}>{b.name}</td>
                                    <td style={{ padding: '12px 16px' }}>{b.sticker_type === 'continuous' ? 'متصل (Roll)' : 'ورق ملصقات (Sheet)'}</td>
                                    <td style={{ padding: '12px 16px' }}>{b.width} × {b.height}</td>
                                    <td style={{ padding: '12px 16px' }}>{b.paper_width} مم</td>
                                    <td style={{ padding: '12px 16px' }}>{b.is_default ? 'نعم' : 'لا'}</td>
                                    <td style={{ padding: '12px 16px' }}>
                                        <div style={{ display: 'flex', gap: '8px' }}>
                                            <button type="button" onClick={() => openEdit(b)} style={{ padding: '5px 10px', borderRadius: '6px', border: '1px solid #cbd5e1', background: '#fff', cursor: 'pointer' }}><Pencil size={13} /></button>
                                            <button type="button" onClick={() => router.delete(`/settings/barcodes/${b.id}`)} style={{ padding: '5px 10px', borderRadius: '6px', border: '1px solid #fecaca', background: '#fef2f2', color: '#b91c1c', cursor: 'pointer' }}><Trash2 size={13} /></button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {isModalOpen && (
                <div style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50 }}>
                    <div style={{ background: '#fff', borderRadius: '14px', width: '100%', maxWidth: '460px', padding: '24px' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '16px' }}>
                            <h2 style={{ margin: 0, fontSize: '17px', fontWeight: 800 }}>{editing ? 'تعديل إعداد الباركود' : 'إضافة إعداد باركود'}</h2>
                            <button type="button" onClick={() => setIsModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer' }}><X size={18} /></button>
                        </div>
                        <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <input type="text" required placeholder="اسم القالب" value={data.name} onChange={e => setData('name', e.target.value)} style={inputStyle} />
                            {errors.name && <p style={{ color: '#ef4444', fontSize: '12px', margin: 0 }}>{errors.name}</p>}
                            <select value={data.sticker_type} onChange={e => setData('sticker_type', e.target.value)} style={inputStyle}>
                                <option value="sheet">ورق ملصقات (Sheet)</option>
                                <option value="continuous">متصل (Roll)</option>
                            </select>
                            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '8px' }}>
                                <input type="number" step="0.01" required placeholder="العرض" value={data.width} onChange={e => setData('width', e.target.value)} style={inputStyle} />
                                <input type="number" step="0.01" required placeholder="الارتفاع" value={data.height} onChange={e => setData('height', e.target.value)} style={inputStyle} />
                                <input type="number" step="0.01" required placeholder="عرض الورق" value={data.paper_width} onChange={e => setData('paper_width', e.target.value)} style={inputStyle} />
                            </div>
                            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
                                <input type="checkbox" checked={data.is_default} onChange={e => setData('is_default', e.target.checked)} />
                                تعيين كإعداد افتراضي
                            </label>
                            <button type="submit" disabled={processing} style={{ padding: '10px', borderRadius: '8px', border: 'none', background: '#0f172a', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>
                                {processing ? 'جاري الحفظ...' : 'حفظ'}
                            </button>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
