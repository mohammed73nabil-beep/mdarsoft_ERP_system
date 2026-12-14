import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Eye, EyeOff, LogIn, Shield } from 'lucide-react';

export default function Login({ status }) {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        login_field: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <div
            dir="rtl"
            style={{
                minHeight: '100vh',
                background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontFamily: "'Tajawal', 'Cairo', sans-serif",
                padding: '24px',
            }}
        >
            <Head title="تسجيل الدخول" />

            <div style={{ width: '100%', maxWidth: '420px' }}>
                {/* Logo / Header */}
                <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                    <div style={{
                        width: '64px', height: '64px', borderRadius: '18px',
                        background: 'linear-gradient(135deg, #4f46e5, #6366f1)',
                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                        margin: '0 auto 16px',
                        boxShadow: '0 8px 32px rgba(99, 102, 241, 0.4)',
                    }}>
                        <Shield size={32} color="#fff" />
                    </div>
                    <h1 style={{ color: '#f8fafc', fontSize: '24px', fontWeight: 800, margin: 0 }}>
                        نظام ERP
                    </h1>
                    <p style={{ color: '#94a3b8', fontSize: '14px', margin: '8px 0 0' }}>
                        أدخل بيانات حسابك للمتابعة
                    </p>
                </div>

                {/* Card */}
                <div style={{
                    background: '#fff',
                    borderRadius: '20px',
                    padding: '32px',
                    boxShadow: '0 25px 50px rgba(0,0,0,0.4)',
                }}>
                    {status && (
                        <div style={{
                            background: '#f0fdf4', border: '1px solid #bbf7d0',
                            borderRadius: '8px', padding: '12px 16px',
                            marginBottom: '20px', color: '#15803d', fontSize: '14px',
                        }}>
                            {status}
                        </div>
                    )}

                    <form onSubmit={handleSubmit}>
                        {/* حقل البريد / اسم المستخدم */}
                        <div style={{ marginBottom: '18px' }}>
                            <label style={{
                                display: 'block', fontSize: '13px', fontWeight: 700,
                                color: '#334155', marginBottom: '8px',
                            }}>
                                البريد الإلكتروني أو اسم المستخدم
                            </label>
                            <input
                                type="text"
                                autoComplete="username"
                                autoFocus
                                value={data.login_field}
                                onChange={e => setData('login_field', e.target.value)}
                                placeholder="البريد الإلكتروني أو اسم المستخدم"
                                style={{
                                    width: '100%', padding: '11px 14px',
                                    borderRadius: '10px', fontSize: '14px',
                                    border: errors.login_field ? '1px solid #ef4444' : '1px solid #cbd5e1',
                                    outline: 'none', boxSizing: 'border-box',
                                    transition: 'border-color 0.2s',
                                }}
                            />
                            {errors.login_field && (
                                <p style={{ color: '#ef4444', fontSize: '12px', margin: '6px 0 0' }}>
                                    {errors.login_field}
                                </p>
                            )}
                        </div>

                        {/* كلمة المرور */}
                        <div style={{ marginBottom: '24px' }}>
                            <label style={{
                                display: 'block', fontSize: '13px', fontWeight: 700,
                                color: '#334155', marginBottom: '8px',
                            }}>
                                كلمة المرور
                            </label>
                            <div style={{ position: 'relative' }}>
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={e => setData('password', e.target.value)}
                                    placeholder="••••••••"
                                    style={{
                                        width: '100%', padding: '11px 40px 11px 14px',
                                        borderRadius: '10px', fontSize: '14px',
                                        border: errors.password ? '1px solid #ef4444' : '1px solid #cbd5e1',
                                        outline: 'none', boxSizing: 'border-box',
                                    }}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    style={{
                                        position: 'absolute', left: '12px', top: '50%',
                                        transform: 'translateY(-50%)',
                                        border: 'none', background: 'transparent',
                                        cursor: 'pointer', color: '#94a3b8', padding: 0,
                                    }}
                                >
                                    {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                                </button>
                            </div>
                            {errors.password && (
                                <p style={{ color: '#ef4444', fontSize: '12px', margin: '6px 0 0' }}>
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        {/* تذكرني */}
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '20px' }}>
                            <input
                                type="checkbox"
                                id="remember"
                                checked={data.remember}
                                onChange={e => setData('remember', e.target.checked)}
                                style={{ width: '16px', height: '16px', accentColor: '#4f46e5', cursor: 'pointer' }}
                            />
                            <label htmlFor="remember" style={{ fontSize: '13px', color: '#64748b', cursor: 'pointer' }}>
                                تذكرني
                            </label>
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            style={{
                                width: '100%', padding: '12px',
                                borderRadius: '10px', border: 'none',
                                background: processing
                                    ? '#a5b4fc'
                                    : 'linear-gradient(135deg, #4f46e5, #6366f1)',
                                color: '#fff', fontSize: '15px', fontWeight: 700,
                                cursor: processing ? 'not-allowed' : 'pointer',
                                display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px',
                                boxShadow: '0 4px 16px rgba(79, 70, 229, 0.3)',
                                transition: 'opacity 0.2s',
                            }}
                        >
                            <LogIn size={18} />
                            {processing ? 'جاري الدخول...' : 'تسجيل الدخول'}
                        </button>
                    </form>
                </div>

                <p style={{ textAlign: 'center', color: '#475569', fontSize: '12px', marginTop: '20px' }}>
                    نظام إدارة موارد المؤسسة © {new Date().getFullYear()}
                </p>
            </div>
        </div>
    );
}
