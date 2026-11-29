import React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { KeyRound, Shield } from 'lucide-react';

export default function ChangePassword() {
    const { data, setData, post, processing, errors } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/change-password');
    };

    return (
        <div
            dir="rtl"
            style={{
                minHeight: '100vh',
                background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%)',
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                fontFamily: "'Tajawal', 'Cairo', sans-serif",
                padding: '24px',
            }}
        >
            <Head title="تغيير كلمة المرور" />

            <div style={{ width: '100%', maxWidth: '420px' }}>
                <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                    <div style={{
                        width: '64px', height: '64px', borderRadius: '18px',
                        background: 'linear-gradient(135deg, #f59e0b, #d97706)',
                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                        margin: '0 auto 16px',
                        boxShadow: '0 8px 32px rgba(245, 158, 11, 0.4)',
                    }}>
                        <KeyRound size={32} color="#fff" />
                    </div>
                    <h1 style={{ color: '#f8fafc', fontSize: '22px', fontWeight: 800, margin: 0 }}>
                        يجب تغيير كلمة المرور
                    </h1>
                    <p style={{ color: '#94a3b8', fontSize: '14px', margin: '8px 0 0' }}>
                        يرجى تعيين كلمة مرور جديدة لحسابك
                    </p>
                </div>

                <div style={{
                    background: '#fff', borderRadius: '20px', padding: '32px',
                    boxShadow: '0 25px 50px rgba(0,0,0,0.4)',
                }}>
                    <form onSubmit={handleSubmit}>
                        {[
                            { key: 'current_password', label: 'كلمة المرور الحالية', placeholder: '••••••••' },
                            { key: 'password', label: 'كلمة المرور الجديدة', placeholder: '8 خانات على الأقل' },
                            { key: 'password_confirmation', label: 'تأكيد كلمة المرور', placeholder: '••••••••' },
                        ].map(({ key, label, placeholder }) => (
                            <div key={key} style={{ marginBottom: '18px' }}>
                                <label style={{
                                    display: 'block', fontSize: '13px', fontWeight: 700,
                                    color: '#334155', marginBottom: '8px',
                                }}>
                                    {label}
                                </label>
                                <input
                                    type="password"
                                    value={data[key]}
                                    onChange={e => setData(key, e.target.value)}
                                    placeholder={placeholder}
                                    style={{
                                        width: '100%', padding: '11px 14px',
                                        borderRadius: '10px', fontSize: '14px',
                                        border: errors[key] ? '1px solid #ef4444' : '1px solid #cbd5e1',
                                        outline: 'none', boxSizing: 'border-box',
                                    }}
                                />
                                {errors[key] && (
                                    <p style={{ color: '#ef4444', fontSize: '12px', margin: '6px 0 0' }}>
                                        {errors[key]}
                                    </p>
                                )}
                            </div>
                        ))}

                        <button
                            type="submit"
                            disabled={processing}
                            style={{
                                width: '100%', padding: '12px', marginTop: '8px',
                                borderRadius: '10px', border: 'none',
                                background: 'linear-gradient(135deg, #f59e0b, #d97706)',
                                color: '#fff', fontSize: '15px', fontWeight: 700,
                                cursor: processing ? 'not-allowed' : 'pointer',
                                boxShadow: '0 4px 16px rgba(245, 158, 11, 0.3)',
                            }}
                        >
                            {processing ? 'جاري الحفظ...' : 'تغيير كلمة المرور'}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    );
}
