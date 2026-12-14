import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { ArrowRight, User, Shield, Building2, Mail, Phone, Clock, CheckCircle2, XCircle } from 'lucide-react';

export default function UsersShow({ user }) {
    return (
        <AppLayout>
            <Head title={`تفاصيل المستخدم: ${user.name}`} />
            <div dir="rtl" style={{ padding: '24px', maxWidth: '860px', margin: '0 auto' }}>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px' }}>
                    <h1 style={{ margin: 0, fontSize: '20px', fontWeight: 800, color: '#0f172a' }}>
                        تفاصيل المستخدم
                    </h1>
                    <Link
                        href="/users/list"
                        style={{
                            display: 'inline-flex', alignItems: 'center', gap: '6px',
                            padding: '8px 14px', borderRadius: '8px', border: '1px solid #cbd5e1',
                            background: '#fff', color: '#334155', fontSize: '13px', fontWeight: 600, textDecoration: 'none',
                        }}
                    >
                        <ArrowRight size={15} />
                        العودة للقائمة
                    </Link>
                </div>

                <div style={{
                    background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px',
                    padding: '24px', boxShadow: '0 4px 16px rgba(0,0,0,0.03)',
                }}>
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '16px' }}>
                        <InfoItem icon={<User size={16} />} label="الاسم الكامل" value={user.name} />
                        <InfoItem icon={<User size={16} />} label="اسم المستخدم" value={user.username || '—'} />
                        <InfoItem icon={<Mail size={16} />} label="البريد الإلكتروني" value={user.email} />
                        <InfoItem icon={<Phone size={16} />} label="الهاتف" value={user.phone || '—'} />
                        <InfoItem icon={<Shield size={16} />} label="الدور" value={user.roles?.[0]?.name || '—'} />
                        <InfoItem icon={<Building2 size={16} />} label="الفرع" value={user.branch?.name || 'بلا فرع'} />
                        <InfoItem
                            icon={user.is_active ? <CheckCircle2 size={16} color="#15803d" /> : <XCircle size={16} color="#b91c1c" />}
                            label="الحالة"
                            value={user.is_active ? 'نشط' : 'معطل'}
                        />
                        <InfoItem
                            icon={<CheckCircle2 size={16} />}
                            label="السماح بتسجيل الدخول"
                            value={user.allow_login ? 'مسموح' : 'ممنوع'}
                        />
                        <InfoItem
                            icon={<Clock size={16} />}
                            label="آخر تسجيل دخول"
                            value={user.last_login_at ? new Date(user.last_login_at).toLocaleString('ar-SA') : 'لم يسجل دخول بعد'}
                        />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

function InfoItem({ icon, label, value }) {
    return (
        <div style={{ padding: '12px 14px', borderRadius: '10px', background: '#f8fafc', border: '1px solid #f1f5f9' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', color: '#64748b', marginBottom: '4px' }}>
                {icon}
                <span>{label}</span>
            </div>
            <div style={{ fontSize: '14px', fontWeight: 700, color: '#0f172a' }}>{value}</div>
        </div>
    );
}
