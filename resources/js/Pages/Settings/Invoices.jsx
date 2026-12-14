import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    FileText,
    Plus,
    Search,
    Pencil,
    Trash2,
    X,
    LayoutTemplate,
} from 'lucide-react';

const DOC_TYPES = [
    { value: 'sale_invoice', label: 'فاتورة مبيعات (sale_invoice)' },
    { value: 'sale_return', label: 'مرتجع مبيعات (sale_return)' },
    { value: 'sale_draft', label: 'مسودة مبيعات (sale_draft)' },
    { value: 'quotation', label: 'عرض سعر (quotation)' },
    { value: 'purchase', label: 'فاتورة مشتريات (purchase)' },
    { value: 'purchase_return', label: 'مرتجع مشتريات (purchase_return)' },
    { value: 'pos_session', label: 'جلسة نقطة بيع (pos_session)' },
    { value: 'voucher_receipt', label: 'سند قبض (voucher_receipt)' },
    { value: 'voucher_payment', label: 'سند صرف (voucher_payment)' },
];

export default function SettingsInvoices({ sequences, layouts = [], branches = [], fiscalYears = [], filters = {} }) {
    const [activeTab, setActiveTab] = useState('schemes');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingSeq, setEditingSeq] = useState(null);
    const [searchQuery, setSearchQuery] = useState(filters?.search || '');

    const [isLayoutModalOpen, setIsLayoutModalOpen] = useState(false);
    const [editingLayout, setEditingLayout] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        branch_id: branches[0]?.id || '',
        fiscal_year_id: fiscalYears[0]?.id || '',
        doc_type: 'sale_invoice',
        prefix: 'INV',
        last_number: 0,
        padding: 5,
    });

    const layoutForm = useForm({
        name: '',
        header_text: '',
        footer_text: '',
        show_logo: true,
        show_tax_number: true,
        is_default: false,
    });

    const openCreateModal = () => {
        setEditingSeq(null);
        reset();
        clearErrors();
        setIsModalOpen(true);
    };

    const openEditModal = (seq) => {
        setEditingSeq(seq);
        clearErrors();
        setData({
            branch_id: seq.branch_id,
            fiscal_year_id: seq.fiscal_year_id,
            doc_type: seq.doc_type,
            prefix: seq.prefix,
            last_number: seq.last_number,
            padding: seq.padding,
        });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingSeq) {
            put(`/settings/invoices/${editingSeq.id}`, {
                onSuccess: () => {
                    setIsModalOpen(false);
                    setEditingSeq(null);
                },
            });
        } else {
            post('/settings/invoices', {
                onSuccess: () => {
                    setIsModalOpen(false);
                    reset();
                },
            });
        }
    };

    const openCreateLayout = () => {
        setEditingLayout(null);
        layoutForm.reset();
        setIsLayoutModalOpen(true);
    };

    const openEditLayout = (layout) => {
        setEditingLayout(layout);
        layoutForm.setData({
            name: layout.name || '',
            header_text: layout.header_text || '',
            footer_text: layout.footer_text || '',
            show_logo: Boolean(layout.show_logo),
            show_tax_number: Boolean(layout.show_tax_number),
            is_default: Boolean(layout.is_default),
        });
        setIsLayoutModalOpen(true);
    };

    const handleLayoutSubmit = (e) => {
        e.preventDefault();
        if (editingLayout) {
            layoutForm.put(`/settings/invoice-layouts/${editingLayout.id}`, {
                onSuccess: () => setIsLayoutModalOpen(false),
            });
        } else {
            layoutForm.post('/settings/invoice-layouts', {
                onSuccess: () => {
                    setIsLayoutModalOpen(false);
                    layoutForm.reset();
                },
            });
        }
    };

    const handleDelete = (seq) => {
        if (seq.last_number > 0) return;
        if (confirm(`هل أنت متأكد من حذف نموذج الترقيم (${seq.prefix})؟`)) {
            router.delete(`/settings/invoices/${seq.id}`, { preserveScroll: true });
        }
    };

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/settings/invoices', { search: searchQuery }, { preserveState: true, replace: true });
    };

    const rows = sequences?.data || [];
    const inputStyle = {
        width: '100%', padding: '10px 12px', borderRadius: '8px',
        border: '1px solid #cbd5e1', fontSize: '14px', boxSizing: 'border-box',
    };

    return (
        <AppLayout>
            <Head title="إعدادات الفواتير" />

            <div style={{ padding: '24px', maxWidth: '1240px', margin: '0 auto' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px', flexWrap: 'wrap', gap: '14px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                        <div style={{
                            width: '48px', height: '48px', borderRadius: '14px',
                            background: 'linear-gradient(135deg, #6366f1, #4f46e5)',
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            boxShadow: '0 6px 16px rgba(99, 102, 241, 0.25)',
                        }}>
                            <FileText size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>
                                إعدادات الفواتير
                            </h1>
                            <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>
                                إدارة نماذج الترقيم التسلسلي وقوالب تصميم الفواتير
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={activeTab === 'schemes' ? openCreateModal : openCreateLayout}
                        style={{
                            display: 'flex', alignItems: 'center', gap: '8px',
                            padding: '10px 18px', borderRadius: '10px', border: 'none',
                            background: '#4f46e5', color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                        }}
                    >
                        <Plus size={16} />
                        {activeTab === 'schemes' ? 'إضافة نموذج ترقيم' : 'إضافة قالب فاتورة'}
                    </button>
                </div>

                {/* Tabs */}
                <div style={{ display: 'flex', gap: '8px', marginBottom: '20px', borderBottom: '1px solid #e2e8f0', paddingBottom: '10px' }}>
                    <button
                        type="button"
                        onClick={() => setActiveTab('schemes')}
                        style={{
                            padding: '8px 16px', borderRadius: '8px', border: 'none',
                            background: activeTab === 'schemes' ? '#eef2ff' : '#f8fafc',
                            color: activeTab === 'schemes' ? '#4338ca' : '#475569',
                            fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                        }}
                    >
                        تصميم الفواتير (نماذج الترقيم)
                    </button>
                    <button
                        type="button"
                        onClick={() => setActiveTab('layouts')}
                        style={{
                            display: 'inline-flex', alignItems: 'center', gap: '6px',
                            padding: '8px 16px', borderRadius: '8px', border: 'none',
                            background: activeTab === 'layouts' ? '#eef2ff' : '#f8fafc',
                            color: activeTab === 'layouts' ? '#4338ca' : '#475569',
                            fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                        }}
                    >
                        <LayoutTemplate size={15} />
                        تصميمات الفواتير (قوالب الطباعة)
                    </button>
                </div>

                {activeTab === 'schemes' ? (
                    <>
                        <div style={{ marginBottom: '16px', display: 'flex', justifyContent: 'flex-end' }}>
                            <form onSubmit={handleSearch} style={{ position: 'relative' }}>
                                <Search size={15} color="#94a3b8" style={{ position: 'absolute', right: '10px', top: '50%', transform: 'translateY(-50%)' }} />
                                <input
                                    type="text"
                                    placeholder="بحث بنوع المستند أو الاختصار..."
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    style={{
                                        padding: '9px 34px 9px 12px', borderRadius: '10px',
                                        border: '1px solid #cbd5e1', fontSize: '13px', width: '250px',
                                    }}
                                />
                            </form>
                        </div>

                        <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px', overflow: 'hidden' }}>
                            <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                                <thead>
                                    <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', fontSize: '13px', color: '#475569' }}>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>نوع المستند</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>الفرع</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>السنة المالية</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>الاختصار (Prefix)</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>آخر رقم</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>عدد الأرقام</th>
                                        <th style={{ padding: '14px 16px', fontWeight: 700 }}>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 ? (
                                        <tr><td colSpan={7} style={{ padding: '32px', textAlign: 'center', color: '#64748b' }}>لا توجد نماذج ترقيم مسجلة.</td></tr>
                                    ) : rows.map((seq) => (
                                        <tr key={seq.id} style={{ borderBottom: '1px solid #f1f5f9', fontSize: '14px' }}>
                                            <td style={{ padding: '14px 16px', fontWeight: 700 }}>{seq.doc_type}</td>
                                            <td style={{ padding: '14px 16px' }}>{seq.branch?.name || '—'}</td>
                                            <td style={{ padding: '14px 16px' }}>{seq.fiscal_year?.name || '—'}</td>
                                            <td style={{ padding: '14px 16px', fontFamily: 'monospace', color: '#4338ca', fontWeight: 700 }}>{seq.prefix}</td>
                                            <td style={{ padding: '14px 16px' }}>{seq.last_number}</td>
                                            <td style={{ padding: '14px 16px' }}>{seq.padding}</td>
                                            <td style={{ padding: '14px 16px' }}>
                                                <div style={{ display: 'flex', gap: '8px' }}>
                                                    <button type="button" onClick={() => openEditModal(seq)} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '6px 10px', borderRadius: '7px', border: '1px solid #c7d2fe', background: '#eef2ff', color: '#4338ca', fontSize: '12px', fontWeight: 700, cursor: 'pointer' }}>
                                                        <Pencil size={13} /> تعديل
                                                    </button>
                                                    <button type="button" disabled={seq.last_number > 0} onClick={() => handleDelete(seq)} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '6px 10px', borderRadius: '7px', border: '1px solid #fecaca', background: seq.last_number > 0 ? '#f8fafc' : '#fef2f2', color: seq.last_number > 0 ? '#94a3b8' : '#b91c1c', fontSize: '12px', fontWeight: 700, cursor: seq.last_number > 0 ? 'not-allowed' : 'pointer' }}>
                                                        <Trash2 size={13} /> حذف
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                ) : (
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px', overflow: 'hidden' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right' }}>
                            <thead>
                                <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', fontSize: '13px', color: '#475569' }}>
                                    <th style={{ padding: '14px 16px', fontWeight: 700 }}>اسم القالب</th>
                                    <th style={{ padding: '14px 16px', fontWeight: 700 }}>إظهار الشعار</th>
                                    <th style={{ padding: '14px 16px', fontWeight: 700 }}>الرقم الضريبي</th>
                                    <th style={{ padding: '14px 16px', fontWeight: 700 }}>افتراضي</th>
                                    <th style={{ padding: '14px 16px', fontWeight: 700 }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {layouts.length === 0 ? (
                                    <tr><td colSpan={5} style={{ padding: '32px', textAlign: 'center', color: '#64748b' }}>لا توجد قوالب فواتير مخصصة بعد.</td></tr>
                                ) : layouts.map((layout) => (
                                    <tr key={layout.id} style={{ borderBottom: '1px solid #f1f5f9', fontSize: '14px' }}>
                                        <td style={{ padding: '14px 16px', fontWeight: 700 }}>{layout.name}</td>
                                        <td style={{ padding: '14px 16px' }}>{layout.show_logo ? 'نعم' : 'لا'}</td>
                                        <td style={{ padding: '14px 16px' }}>{layout.show_tax_number ? 'نعم' : 'لا'}</td>
                                        <td style={{ padding: '14px 16px' }}>{layout.is_default ? 'افتراضي' : '—'}</td>
                                        <td style={{ padding: '14px 16px' }}>
                                            <div style={{ display: 'flex', gap: '8px' }}>
                                                <button type="button" onClick={() => openEditLayout(layout)} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '6px 10px', borderRadius: '7px', border: '1px solid #c7d2fe', background: '#eef2ff', color: '#4338ca', fontSize: '12px', fontWeight: 700, cursor: 'pointer' }}>
                                                    <Pencil size={13} /> تعديل
                                                </button>
                                                <button type="button" onClick={() => router.delete(`/settings/invoice-layouts/${layout.id}`)} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '6px 10px', borderRadius: '7px', border: '1px solid #fecaca', background: '#fef2f2', color: '#b91c1c', fontSize: '12px', fontWeight: 700, cursor: 'pointer' }}>
                                                    <Trash2 size={13} /> حذف
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {isModalOpen && (
                <div style={{ position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50 }}>
                    <div style={{ background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '480px', padding: '24px' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '18px' }}>
                            <h2 style={{ margin: 0, fontSize: '18px', fontWeight: 800 }}>{editingSeq ? 'تعديل نموذج الترقيم' : 'إضافة نموذج ترقيم جديد'}</h2>
                            <button type="button" onClick={() => setIsModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer' }}><X size={20} /></button>
                        </div>
                        <form onSubmit={handleSubmit}>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '14px', marginBottom: '20px' }}>
                                {!editingSeq && (
                                    <>
                                        <div>
                                            <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>الفرع</label>
                                            <select value={data.branch_id} onChange={e => setData('branch_id', Number(e.target.value))} style={inputStyle}>
                                                {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                                            </select>
                                        </div>
                                        <div>
                                            <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>السنة المالية</label>
                                            <select value={data.fiscal_year_id} onChange={e => setData('fiscal_year_id', Number(e.target.value))} style={inputStyle}>
                                                {fiscalYears.map(fy => <option key={fy.id} value={fy.id}>{fy.name}</option>)}
                                            </select>
                                        </div>
                                        <div>
                                            <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>نوع المستند</label>
                                            <select value={data.doc_type} onChange={e => setData('doc_type', e.target.value)} style={inputStyle}>
                                                {DOC_TYPES.map(dt => <option key={dt.value} value={dt.value}>{dt.label}</option>)}
                                            </select>
                                            {errors.doc_type && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.doc_type}</p>}
                                        </div>
                                    </>
                                )}
                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>الاختصار (Prefix)</label>
                                    <input type="text" required value={data.prefix} onChange={e => setData('prefix', e.target.value)} style={inputStyle} />
                                </div>
                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>تبدأ من / آخر رقم</label>
                                    <input type="number" min={editingSeq ? editingSeq.last_number : 0} required value={data.last_number} onChange={e => setData('last_number', Number(e.target.value))} style={inputStyle} />
                                </div>
                                <div>
                                    <label style={{ display: 'block', fontSize: '13px', fontWeight: 700, marginBottom: '6px' }}>عدد الأرقام (Padding)</label>
                                    <input type="number" min={1} max={10} required value={data.padding} onChange={e => setData('padding', Number(e.target.value))} style={inputStyle} />
                                </div>
                            </div>
                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                                <button type="button" onClick={() => setIsModalOpen(false)} style={{ padding: '9px 16px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#fff', cursor: 'pointer' }}>إغلاق</button>
                                <button type="submit" disabled={processing} style={{ padding: '9px 20px', borderRadius: '8px', border: 'none', background: '#4f46e5', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>حفظ</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {isLayoutModalOpen && (
                <div style={{ position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50 }}>
                    <div style={{ background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '480px', padding: '24px' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '18px' }}>
                            <h2 style={{ margin: 0, fontSize: '18px', fontWeight: 800 }}>{editingLayout ? 'تعديل قالب الفاتورة' : 'إضافة قالب فاتورة جديد'}</h2>
                            <button type="button" onClick={() => setIsLayoutModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer' }}><X size={20} /></button>
                        </div>
                        <form onSubmit={handleLayoutSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                            <input type="text" required placeholder="اسم القالب (مثال: قالب ضريبي A4)" value={layoutForm.data.name} onChange={e => layoutForm.setData('name', e.target.value)} style={inputStyle} />
                            <textarea rows={2} placeholder="نص الترويسة (Header)" value={layoutForm.data.header_text} onChange={e => layoutForm.setData('header_text', e.target.value)} style={inputStyle} />
                            <textarea rows={2} placeholder="نص التذييل (Footer)" value={layoutForm.data.footer_text} onChange={e => layoutForm.setData('footer_text', e.target.value)} style={inputStyle} />
                            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
                                <input type="checkbox" checked={layoutForm.data.show_logo} onChange={e => layoutForm.setData('show_logo', e.target.checked)} /> إظهار شعار المنشأة
                            </label>
                            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
                                <input type="checkbox" checked={layoutForm.data.show_tax_number} onChange={e => layoutForm.setData('show_tax_number', e.target.checked)} /> إظهار الرقم الضريبي
                            </label>
                            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
                                <input type="checkbox" checked={layoutForm.data.is_default} onChange={e => layoutForm.setData('is_default', e.target.checked)} /> تعيين كقالب افتراضي
                            </label>
                            <button type="submit" disabled={layoutForm.processing} style={{ padding: '10px', borderRadius: '8px', border: 'none', background: '#4f46e5', color: '#fff', fontWeight: 700, cursor: 'pointer' }}>
                                {layoutForm.processing ? 'جاري الحفظ...' : 'حفظ القالب'}
                            </button>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
