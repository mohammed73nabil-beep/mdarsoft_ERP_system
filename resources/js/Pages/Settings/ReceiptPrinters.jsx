import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Printer, Plus, Pencil, Trash2, X } from 'lucide-react';

export default function SettingsReceiptPrinters({ printers = [] }) {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        connection_type: 'network',
        capability_profile: 'default',
        char_per_line: 42,
        ip_address: '',
        port: 9100,
        path: '',
    });

    const openCreate = () => { setEditing(null); reset(); setIsModalOpen(true); };
    const openEdit = (p) => {
        setEditing(p);
        setData({
            name: p.name,
            connection_type: p.connection_type,
            capability_profile: p.capability_profile,
            char_per_line: p.char_per_line,
            ip_address: p.ip_address || '',
            port: p.port || 9100,
            path: p.path || '',
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            put(`/settings/receipt-printers/${editing.id}`, { onSuccess: () => setIsModalOpen(false) });
        } else {
            post('/settings/receipt-printers', { onSuccess: () => { setIsModalOpen(false); reset(); } });
        }
    };

    const inputStyle = { width: '100%', padding: '9px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box' };

    return (
        <AppLayout>
            <Head title="طابعات الإيصالات" />
            <div style={{ padding: '24px', maxWidth: '1200px', margin: '0 auto' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '22px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <div style={{ width: '44px', height: '44px', borderRadius: '12px', background: '#0369a1', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <Printer size={22} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '20px', fontWeight: 800 }}>طابعات الإيصالات</h1>
                            <p style={{ margin: '2px 0 0', fontSize: '13px', color: '#64748b' }}>إدارة طابعات الكاشير الشبكية والمحلية</p>
                        </div>
                    </div>
                    <button type="button" onClick={openCreate} style={{ display: 'flex', alignItems: 'center', gap: '6px', padding: '10px 16px', borderRadius: '10px', border: 'none', background: '#0369a1', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>
                        <Plus size={16} /> أضف طابعة
                    </button>
                </div>

                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', overflow: 'hidden' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                        <thead>
                            <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', fontSize: '13px', color: '#475569' }}>
                                <th style={{ padding: '12px 16px' }}>اسم الطابعة</th>
                                <th style={{ padding: '12px 16px' }}>نوع الاتصال</th>
                                <th style={{ padding: '12px 16px' }}>الأحرف/سطر</th>
                                <th style={{ padding: '12px 16px' }}>IP / المنفذ</th>
                                <th style={{ padding: '12px 16px' }}>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {printers.length === 0 ? (
                                <tr><td colSpan={5} style={{ padding: '28px', textAlign: 'center', color: '#64748b' }}>لا توجد طابعات مسجلة.</td></tr>
                            ) : printers.map((p) => (
                                <tr key={p.id} style={{ borderBottom: '1px solid #f1f5f9', fontSize: '14px' }}>
                                    <td style={{ padding: '12px 16px', fontWeight: 700 }}>{p.name}</td>
                                    <td style={{ padding: '12px 16px' }}>{p.connection_type}</td>
                                    <td style={{ padding: '12px 16px' }}>{p.char_per_line}</td>
                                    <td style={{ padding: '12px 16px', fontFamily: 'monospace' }}>{p.ip_address ? `${p.ip_address}:${p.port || 9100}` : (p.path || '—')}</td>
                                    <td style={{ padding: '12px 16px' }}>
                                        <div style={{ display: 'flex', gap: '8px' }}>
                                            <button type="button" onClick={() => openEdit(p)} style={{ padding: '5px 10px', borderRadius: '6px', border: '1px solid #cbd5e1', background: '#fff', cursor: 'pointer' }}><Pencil size={13} /></button>
                                            <button type="button" onClick={() => router.delete(`/settings/receipt-printers/${p.id}`)} style={{ padding: '5px 10px', borderRadius: '6px', border: '1px solid #fecaca', background: '#fef2f2', color: '#b91c1c', cursor: 'pointer' }}><Trash2 size={13} /></button>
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
                            <h2 style={{ margin: 0, fontSize: '17px', fontWeight: 800 }}>{editing ? 'تعديل طابعة' : 'إضافة طابعة جديدة'}</h2>
                            <button type="button" onClick={() => setIsModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer' }}><X size={18} /></button>
                        </div>
                        <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <input type="text" required placeholder="اسم الطابعة" value={data.name} onChange={e => setData('name', e.target.value)} style={inputStyle} />
                            {errors.name && <p style={{ color: '#ef4444', fontSize: '12px', margin: 0 }}>{errors.name}</p>}
                            <select value={data.connection_type} onChange={e => setData('connection_type', e.target.value)} style={inputStyle}>
                                <option value="network">شبكة (Network)</option>
                                <option value="windows">Windows</option>
                                <option value="linux">Linux</option>
                            </select>
                            <input type="number" required placeholder="عدد الأحرف في السطر" value={data.char_per_line} onChange={e => setData('char_per_line', e.target.value)} style={inputStyle} />
                            <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: '8px' }}>
                                <input type="text" placeholder="IP Address (مثال: 192.168.1.100)" value={data.ip_address} onChange={e => setData('ip_address', e.target.value)} style={inputStyle} />
                                <input type="number" placeholder="Port" value={data.port} onChange={e => setData('port', e.target.value)} style={inputStyle} />
                            </div>
                            <button type="submit" disabled={processing} style={{ padding: '10px', borderRadius: '8px', border: 'none', background: '#0369a1', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>
                                {processing ? 'جاري الحفظ...' : 'حفظ'}
                            </button>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
