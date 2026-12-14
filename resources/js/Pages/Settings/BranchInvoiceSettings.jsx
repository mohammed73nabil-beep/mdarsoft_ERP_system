import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { ArrowRight, Printer, Save } from 'lucide-react';

export default function BranchInvoiceSettings({ branch, setting }) {
    const { data, setData, put, processing, errors } = useForm({
        printer_type: setting?.printer_type || 'browser',
        auto_print: Boolean(setting?.auto_print),
        sale_invoice_layout: setting?.sale_invoice_layout || 'default',
        pos_invoice_layout: setting?.pos_invoice_layout || 'default',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        put(`/settings/branches/${branch.id}/invoice-settings`);
    };

    const inputStyle = {
        width: '100%',
        padding: '10px 12px',
        borderRadius: '8px',
        border: '1px solid #cbd5e1',
        fontSize: '14px',
        boxSizing: 'border-box',
        background: '#fff',
    };

    const labelStyle = {
        display: 'block',
        fontSize: '13px',
        fontWeight: 700,
        color: '#334155',
        marginBottom: '6px',
    };

    return (
        <AppLayout>
            <Head title={`إعدادات موقع الشركة — ${branch.name}`} />

            <div style={{ padding: '24px', maxWidth: '820px', margin: '0 auto' }}>
                <div style={{ marginBottom: '18px' }}>
                    <Link
                        href="/settings/branches"
                        style={{
                            display: 'inline-flex', alignItems: 'center', gap: '6px',
                            fontSize: '13px', fontWeight: 700, color: '#0284c7', textDecoration: 'none',
                        }}
                    >
                        <ArrowRight size={15} />
                        العودة إلى فروع النشاط
                    </Link>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '14px', marginBottom: '24px' }}>
                    <div style={{
                        width: '48px', height: '48px', borderRadius: '14px',
                        background: 'linear-gradient(135deg, #10b981, #059669)',
                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                        boxShadow: '0 6px 16px rgba(16, 185, 129, 0.25)',
                    }}>
                        <Printer size={24} color="#fff" />
                    </div>
                    <div>
                        <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>
                            إعدادات موقع الشركة — {branch.name}
                        </h1>
                        <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>
                            جميع الإعدادات المتعلقة بالفواتير لهذا الفرع
                        </p>
                    </div>
                </div>

                <div style={{
                    background: '#fff', border: '1px solid #e2e8f0',
                    borderRadius: '18px', padding: '28px',
                    boxShadow: '0 4px 20px rgba(0,0,0,0.03)',
                }}>
                    <form onSubmit={handleSubmit}>
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px', marginBottom: '24px' }}>
                            <div>
                                <label style={labelStyle}>نوع طابعة الفواتير</label>
                                <select
                                    value={data.printer_type}
                                    onChange={(e) => setData('printer_type', e.target.value)}
                                    style={inputStyle}
                                >
                                    <option value="browser">الطباعة عبر المتصفح (افتراضي)</option>
                                    <option value="network" disabled>طابعة شبكية (قريباً في مرحلة الطابعات)</option>
                                </select>
                                {errors.printer_type && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.printer_type}</p>}
                            </div>

                            <div>
                                <label style={labelStyle}>الطباعة التلقائية للفاتورة بعد الانتهاء</label>
                                <select
                                    value={data.auto_print ? '1' : '0'}
                                    onChange={(e) => setData('auto_print', e.target.value === '1')}
                                    style={inputStyle}
                                >
                                    <option value="0">لا (معطل)</option>
                                    <option value="1">نعم (مفعل)</option>
                                </select>
                                {errors.auto_print && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.auto_print}</p>}
                            </div>

                            <div>
                                <label style={labelStyle}>تصميم فاتورة المبيعات</label>
                                <select
                                    value={data.sale_invoice_layout}
                                    onChange={(e) => setData('sale_invoice_layout', e.target.value)}
                                    style={inputStyle}
                                >
                                    <option value="default">التصميم الافتراضي</option>
                                </select>
                                {errors.sale_invoice_layout && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.sale_invoice_layout}</p>}
                            </div>

                            <div>
                                <label style={labelStyle}>تصميم فاتورة نقاط البيع</label>
                                <select
                                    value={data.pos_invoice_layout}
                                    onChange={(e) => setData('pos_invoice_layout', e.target.value)}
                                    style={inputStyle}
                                >
                                    <option value="default">التصميم الافتراضي</option>
                                </select>
                                {errors.pos_invoice_layout && <p style={{ color: '#ef4444', fontSize: '12px', margin: '4px 0 0' }}>{errors.pos_invoice_layout}</p>}
                            </div>
                        </div>

                        <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
                            <button
                                type="submit"
                                disabled={processing}
                                style={{
                                    display: 'inline-flex', alignItems: 'center', gap: '8px',
                                    padding: '11px 24px', borderRadius: '10px', border: 'none',
                                    background: '#10b981', color: '#fff', fontSize: '14px', fontWeight: 700,
                                    cursor: processing ? 'not-allowed' : 'pointer',
                                }}
                            >
                                <Save size={16} />
                                <span>{processing ? 'جاري التحديث...' : 'تحديث'}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
