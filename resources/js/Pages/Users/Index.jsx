import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { exportToCsv, exportToExcel, printTable } from '@/utils/exportUtils';
import {
    Users, UserPlus, Search, Edit2, Eye, X, Filter, Trash2,
    RotateCcw, Download, Printer, SlidersHorizontal, Check, ChevronDown, ChevronUp,
} from 'lucide-react';

const DEFAULT_COLUMNS = {
    username:  true,
    name:      true,
    role:      true,
    email:     true,
    branch:    true,
    phone:     false,
    status:    true,
    actions:   true,
};

const COLUMN_LABELS = {
    username: 'اسم المستخدم',
    name:     'الاسم',
    role:     'الدور',
    email:    'البريد',
    branch:   'الفرع',
    phone:    'الهاتف',
    status:   'الحالة',
    actions:  'خيار',
};

export default function UsersIndex({ users, roles = [], branches = [], filters = {} }) {
    const [search, setSearch]           = useState(filters.search || '');
    const [branchFilter, setBranchFilter] = useState(filters.branch_id || '');
    const [roleFilter, setRoleFilter]   = useState(filters.role || '');
    const [perPage, setPerPage]         = useState(Number(filters.per_page || 25));
    const [columnVis, setColumnVis]     = useState(DEFAULT_COLUMNS);
    const [colMenuOpen, setColMenuOpen] = useState(false);
    const [showFilters, setShowFilters] = useState(false);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingUser, setEditingUser] = useState(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '', username: '', email: '', password: '', password_confirmation: '',
        phone: '', branch_id: '', role: roles[0]?.name || '',
        is_active: true, allow_login: true, must_change_password: false,
    });

    // ---- فلترة ----
    const applyFilters = (extra = {}) => {
        router.get('/users/list', { search, branch_id: branchFilter, role: roleFilter, per_page: perPage, ...extra },
            { preserveState: true, preserveScroll: true });
    };

    const handlePerPage = (val) => {
        setPerPage(val);
        applyFilters({ per_page: val });
    };

    // ---- نموذج الإنشاء/التعديل ----
    const openCreate = () => {
        setEditingUser(null);
        reset();
        setData({ name: '', username: '', email: '', password: '', password_confirmation: '',
            phone: '', branch_id: branches[0]?.id || '', role: roles[0]?.name || '',
            is_active: true, allow_login: true, must_change_password: false });
        setIsModalOpen(true);
    };

    const openEdit = (u) => {
        setEditingUser(u);
        setData({ name: u.name, username: u.username || '', email: u.email, password: '',
            password_confirmation: '', phone: u.phone || '',
            branch_id: u.branch_id || '', role: u.roles?.[0]?.name || '',
            is_active: u.is_active, allow_login: u.allow_login ?? true,
            must_change_password: u.must_change_password ?? false });
        setIsModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingUser) {
            put(`/users/${editingUser.id}`, { onSuccess: () => setIsModalOpen(false) });
        } else {
            post('/users', { onSuccess: () => setIsModalOpen(false) });
        }
    };

    const handleDelete = (u) => {
        if (confirm(`هل أنت متأكد من حذف/تعطيل المستخدم "${u.name}"؟`)) {
            router.delete(`/users/${u.id}`);
        }
    };

    const handleToggle = (u) => {
        if (confirm(`هل تريد ${u.is_active ? 'تعطيل' : 'تفعيل'} المستخدم "${u.name}"؟`)) {
            router.post(`/users/${u.id}/toggle-active`);
        }
    };

    const handleResetPassword = (u) => {
        if (confirm(`إعادة تعيين كلمة مرور "${u.name}"؟ ستظهر الكلمة الجديدة في الإشعار.`)) {
            router.post(`/users/${u.id}/reset-password`);
        }
    };

    // ---- تصدير ----
    const exportRows = (users.data || []).map(u => ({
        'اسم المستخدم': u.username || '',
        'الاسم':        u.name,
        'الدور':        u.roles?.[0]?.name || '',
        'البريد':       u.email,
        'الفرع':        u.branch?.name || '',
        'الهاتف':       u.phone || '',
        'الحالة':       u.is_active ? 'نشط' : 'معطل',
    }));
    const exportCols = Object.keys(exportRows[0] || {});

    // ---- رؤية الأعمدة ----
    const toggleCol = (key) => setColumnVis(prev => ({ ...prev, [key]: !prev[key] }));

    const noBranch = !data.branch_id;

    return (
        <AppLayout>
            <Head title="إدارة المستخدمين" />
            <div dir="rtl" style={{ padding: '24px', maxWidth: '1280px', margin: '0 auto' }}>

                {/* رأس الصفحة */}
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px', flexWrap: 'wrap', gap: '12px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <div style={{ width: '48px', height: '48px', borderRadius: '14px', background: 'linear-gradient(135deg,#4f46e5,#6366f1)', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 6px 16px rgba(79,70,229,.25)' }}>
                            <Users size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '21px', fontWeight: 800, color: '#0f172a' }}>إدارة المستخدمين</h1>
                            <p style={{ margin: '3px 0 0', fontSize: '13px', color: '#64748b' }}>إجمالي {users.total} مستخدم</p>
                        </div>
                    </div>
                    <button onClick={openCreate} style={btnPrimary}>
                        <UserPlus size={16} /> إضافة مستخدم
                    </button>
                </div>

                {/* شريط أدوات */}
                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '14px 18px', marginBottom: '20px', display: 'flex', flexDirection: 'column', gap: '12px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
                        <button type="button" onClick={() => setShowFilters(!showFilters)} style={{ ...btnSecondary, background: showFilters ? '#4f46e5' : '#f8fafc', color: showFilters ? '#fff' : '#334155', borderColor: showFilters ? '#4f46e5' : '#cbd5e1' }}>
                            <Filter size={14} /> التصفية المتقدمة {showFilters ? <ChevronUp size={14} /> : <ChevronDown size={14} />}
                        </button>
                        <select value={perPage} onChange={e => handlePerPage(Number(e.target.value))} style={{ ...selectStyle, minWidth: '90px' }}>
                            {[10, 25, 50, 100].map(n => <option key={n} value={n}>عرض {n}</option>)}
                        </select>
                        <div style={{ display: 'flex', gap: '6px', marginRight: 'auto' }}>
                            <button onClick={() => exportToCsv(exportRows, exportCols, 'المستخدمون')} style={btnTool}><Download size={14} /> CSV</button>
                            <button onClick={() => exportToExcel(exportRows, exportCols, 'المستخدمون')} style={btnTool}><Download size={14} /> Excel</button>
                            <button onClick={() => printTable(exportRows, exportCols, 'المستخدمون')} style={btnTool}><Printer size={14} /></button>
                        </div>
                    </div>

                    {showFilters && (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap', paddingTop: '10px', borderTop: '1px solid #f1f5f9' }}>
                        {/* بحث */}
                        <div style={{ position: 'relative', flex: 1, minWidth: '200px' }}>
                            <input type="text" value={search} onChange={e => setSearch(e.target.value)}
                                onKeyDown={e => e.key === 'Enter' && applyFilters()}
                                placeholder="ابحث بالاسم أو البريد أو اسم المستخدم..."
                                style={{ width: '100%', padding: '8px 12px 8px 34px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '13px', boxSizing: 'border-box' }} />
                            <Search size={15} color="#94a3b8" style={{ position: 'absolute', left: '10px', top: '50%', transform: 'translateY(-50%)' }} />
                        </div>
                        <select value={branchFilter} onChange={e => setBranchFilter(e.target.value)} style={selectStyle}>
                            <option value="">جميع الفروع</option>
                            {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                        </select>
                        <select value={roleFilter} onChange={e => setRoleFilter(e.target.value)} style={selectStyle}>
                            <option value="">جميع الأدوار</option>
                            {roles.map(r => <option key={r.id} value={r.name}>{r.name}</option>)}
                        </select>
                        <button onClick={() => applyFilters()} style={btnSecondary}><Filter size={14} /> تصفية</button>
                    </div>
                    )}

                    <div style={{ display: 'none' }}>
                        {/* رؤية الأعمدة */}
                        <div style={{ position: 'relative' }}>
                            <button onClick={() => setColMenuOpen(!colMenuOpen)} style={btnTool}><SlidersHorizontal size={14} /></button>
                            {colMenuOpen && (
                                <div style={{ position: 'absolute', top: '110%', left: 0, background: '#fff', border: '1px solid #e2e8f0', borderRadius: '10px', padding: '8px', zIndex: 50, minWidth: '160px', boxShadow: '0 8px 24px rgba(0,0,0,.1)' }}>
                                    {Object.entries(COLUMN_LABELS).filter(([k]) => k !== 'actions').map(([key, label]) => (
                                        <label key={key} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '5px 8px', cursor: 'pointer', fontSize: '13px' }}>
                                            <input type="checkbox" checked={columnVis[key]} onChange={() => toggleCol(key)} />
                                            {label}
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* الجدول */}
                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '16px', overflow: 'hidden', boxShadow: '0 4px 16px rgba(0,0,0,.03)' }}>
                    <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'right', fontSize: '13px' }}>
                        <thead>
                            <tr style={{ background: '#f8fafc', borderBottom: '2px solid #e2e8f0', color: '#475569', fontWeight: 700 }}>
                                {columnVis.username  && <th style={th}>اسم المستخدم</th>}
                                {columnVis.name      && <th style={th}>الاسم</th>}
                                {columnVis.role      && <th style={th}>الدور</th>}
                                {columnVis.email     && <th style={th}>البريد</th>}
                                {columnVis.branch    && <th style={th}>الفرع</th>}
                                {columnVis.phone     && <th style={th}>الهاتف</th>}
                                {columnVis.status    && <th style={th}>الحالة</th>}
                                <th style={{ ...th, textAlign: 'left' }}>خيار</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(users.data || []).length === 0 && (
                                <tr><td colSpan={8} style={{ padding: '32px', textAlign: 'center', color: '#94a3b8' }}>لا توجد نتائج</td></tr>
                            )}
                            {(users.data || []).map((u, i) => (
                                <tr key={u.id} style={{ borderBottom: i < users.data.length - 1 ? '1px solid #f1f5f9' : 'none' }}>
                                    {columnVis.username && <td style={td}><span style={{ fontFamily: 'monospace', background: '#f1f5f9', padding: '2px 8px', borderRadius: '4px' }}>{u.username || '—'}</span></td>}
                                    {columnVis.name     && <td style={{ ...td, fontWeight: 700 }}>{u.name}</td>}
                                    {columnVis.role     && <td style={td}><span style={{ padding: '3px 10px', borderRadius: '6px', fontSize: '11px', fontWeight: 700, background: '#f0fdf4', color: '#15803d', border: '1px solid #bbf7d0' }}>{u.roles?.[0]?.name || '—'}</span></td>}
                                    {columnVis.email    && <td style={{ ...td, color: '#64748b' }}>{u.email}</td>}
                                    {columnVis.branch   && <td style={td}>{u.branch?.name || <span style={{ color: '#f59e0b', fontSize: '11px' }}>⚠️ بلا فرع</span>}</td>}
                                    {columnVis.phone    && <td style={td}>{u.phone || '—'}</td>}
                                    {columnVis.status   && <td style={td}>
                                        <span style={{ padding: '3px 8px', borderRadius: '5px', fontSize: '11px', fontWeight: 700, background: u.is_active ? '#ecfdf5' : '#fef2f2', color: u.is_active ? '#047857' : '#b91c1c' }}>
                                            {u.is_active ? 'نشط' : 'معطل'}
                                        </span>
                                    </td>}
                                    <td style={{ ...td, textAlign: 'left' }}>
                                        <div style={{ display: 'inline-flex', gap: '4px' }}>
                                            <Link href={`/users/${u.id}`} style={btnRowEdit} title="فحص / عرض"><Eye size={12} /></Link>
                                            <button onClick={() => openEdit(u)} style={btnRowEdit} title="تعديل"><Edit2 size={12} /></button>
                                            <button onClick={() => handleToggle(u)} style={{ ...btnRowEdit, background: u.is_active ? '#fee2e2' : '#dcfce7', color: u.is_active ? '#b91c1c' : '#15803d' }} title={u.is_active ? 'تعطيل' : 'تفعيل'}>
                                                {u.is_active ? '⏸' : '▶'}
                                            </button>
                                            <button onClick={() => handleResetPassword(u)} style={btnRowEdit} title="إعادة تعيين كلمة المرور"><RotateCcw size={12} /></button>
                                            <button onClick={() => handleDelete(u)} style={{ ...btnRowEdit, background: '#fef2f2', color: '#b91c1c' }} title="حذف"><Trash2 size={12} /></button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* ترقيم */}
                {users.last_page > 1 && (
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: '16px', fontSize: '13px', color: '#64748b' }}>
                        <span>عرض {users.from}–{users.to} من {users.total} إدخال</span>
                        <div style={{ display: 'flex', gap: '6px' }}>
                            {users.links?.filter(l => l.url).map((l, i) => (
                                <button key={i} onClick={() => router.get(l.url)} style={{ padding: '5px 11px', borderRadius: '6px', border: '1px solid #e2e8f0', background: l.active ? '#4f46e5' : '#fff', color: l.active ? '#fff' : '#475569', fontSize: '12px', cursor: 'pointer' }}>
                                    {l.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                </button>
                            ))}
                        </div>
                    </div>
                )}
            </div>

            {/* Modal إضافة/تعديل */}
            {isModalOpen && (
                <div style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,.65)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 50, backdropFilter: 'blur(4px)' }}>
                    <div style={{ background: '#fff', borderRadius: '18px', width: '90%', maxWidth: '580px', padding: '28px', boxShadow: '0 25px 50px rgba(0,0,0,.3)', maxHeight: '90vh', overflowY: 'auto' }} dir="rtl">
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                            <h3 style={{ margin: 0, fontSize: '17px', fontWeight: 800, color: '#0f172a' }}>
                                {editingUser ? 'تعديل بيانات المستخدم' : 'إضافة مستخدم جديد'}
                            </h3>
                            <button onClick={() => setIsModalOpen(false)} style={{ border: 'none', background: 'transparent', cursor: 'pointer', color: '#64748b' }}><X size={20} /></button>
                        </div>

                        <form onSubmit={handleSubmit}>
                            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '14px' }}>
                                {/* الاسم */}
                                <div style={{ gridColumn: '1 / -1' }}>
                                    <Field label="الاسم الكامل" required error={errors.name}>
                                        <input type="text" required value={data.name} onChange={e => setData('name', e.target.value)} style={inputStyle(!!errors.name)} />
                                    </Field>
                                </div>
                                {/* اسم المستخدم */}
                                <Field label="اسم المستخدم" hint="اتركه فارغاً للتوليد التلقائي" error={errors.username}>
                                    <input type="text" value={data.username} onChange={e => setData('username', e.target.value)} placeholder="user_name" style={inputStyle(!!errors.username)} />
                                </Field>
                                {/* الهاتف */}
                                <Field label="الهاتف" error={errors.phone}>
                                    <input type="text" value={data.phone} onChange={e => setData('phone', e.target.value)} style={inputStyle(!!errors.phone)} />
                                </Field>
                                {/* البريد */}
                                <div style={{ gridColumn: '1 / -1' }}>
                                    <Field label="البريد الإلكتروني" required error={errors.email}>
                                        <input type="email" required value={data.email} onChange={e => setData('email', e.target.value)} style={inputStyle(!!errors.email)} />
                                    </Field>
                                </div>
                                {/* كلمة المرور */}
                                <Field label={editingUser ? 'كلمة المرور (فارغة = لا تغيير)' : 'كلمة المرور'} required={!editingUser} error={errors.password}>
                                    <input type="password" required={!editingUser} value={data.password} onChange={e => setData('password', e.target.value)} style={inputStyle(!!errors.password)} />
                                </Field>
                                <Field label="تأكيد كلمة المرور" error={errors.password_confirmation}>
                                    <input type="password" value={data.password_confirmation} onChange={e => setData('password_confirmation', e.target.value)} style={inputStyle(!!errors.password_confirmation)} />
                                </Field>
                                {/* الدور */}
                                <Field label="الدور" required error={errors.role}>
                                    <select value={data.role} onChange={e => setData('role', e.target.value)} style={inputStyle(!!errors.role)}>
                                        {roles.map(r => <option key={r.id} value={r.name}>{r.name}</option>)}
                                    </select>
                                </Field>
                                {/* الفرع */}
                                <Field label="الفرع" error={errors.branch_id}>
                                    <select value={data.branch_id} onChange={e => setData('branch_id', e.target.value)} style={inputStyle(!!errors.branch_id)}>
                                        <option value="">كافة الفروع (عام)</option>
                                        {branches.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                                    </select>
                                    {noBranch && <p style={{ color: '#f59e0b', fontSize: '11px', margin: '4px 0 0' }}>⚠️ مستخدم بلا فرع لن يرى أي بيانات ما لم تُعطَ له صلاحية branches.view_all</p>}
                                </Field>
                                {/* checkboxes */}
                                <div style={{ gridColumn: '1 / -1', display: 'flex', gap: '20px', flexWrap: 'wrap' }}>
                                    {[
                                        { key: 'is_active', label: 'نشط' },
                                        { key: 'allow_login', label: 'السماح بتسجيل الدخول' },
                                        { key: 'must_change_password', label: 'إجبار تغيير كلمة المرور' },
                                    ].map(({ key, label }) => (
                                        <label key={key} style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', cursor: 'pointer' }}>
                                            <input type="checkbox" checked={data[key]} onChange={e => setData(key, e.target.checked)} style={{ accentColor: '#4f46e5' }} />
                                            {label}
                                        </label>
                                    ))}
                                </div>
                            </div>

                            <div style={{ display: 'flex', gap: '10px', marginTop: '20px' }}>
                                <button type="button" onClick={() => setIsModalOpen(false)} style={btnSecondary}>إلغاء</button>
                                <button type="submit" disabled={processing} style={{ ...btnPrimary, flex: 1 }}>
                                    {processing ? 'جاري الحفظ...' : (editingUser ? 'تحديث البيانات' : 'حفظ المستخدم')}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

// مكوّن حقل بسيط
function Field({ label, required, hint, error, children }) {
    return (
        <div>
            <label style={{ display: 'block', fontSize: '12px', fontWeight: 700, color: '#334155', marginBottom: '5px' }}>
                {label} {required && <span style={{ color: '#ef4444' }}>*</span>}
                {hint && <span style={{ fontWeight: 400, color: '#94a3b8', marginRight: '4px' }}>({hint})</span>}
            </label>
            {children}
            {error && <p style={{ color: '#ef4444', fontSize: '11px', margin: '3px 0 0' }}>{error}</p>}
        </div>
    );
}

// أنماط مشتركة
const btnPrimary = {
    display: 'flex', alignItems: 'center', gap: '6px', padding: '9px 18px',
    borderRadius: '9px', border: 'none', background: 'linear-gradient(135deg,#4f46e5,#6366f1)',
    color: '#fff', fontSize: '13px', fontWeight: 700, cursor: 'pointer',
    boxShadow: '0 3px 10px rgba(79,70,229,.25)',
};
const btnSecondary = {
    display: 'flex', alignItems: 'center', gap: '6px', padding: '8px 14px',
    borderRadius: '8px', border: '1px solid #cbd5e1', background: '#fff',
    color: '#475569', fontSize: '13px', fontWeight: 600, cursor: 'pointer',
};
const btnTool = {
    display: 'flex', alignItems: 'center', gap: '4px', padding: '7px 10px',
    borderRadius: '7px', border: '1px solid #e2e8f0', background: '#f8fafc',
    color: '#475569', fontSize: '12px', cursor: 'pointer',
};
const btnRowEdit = {
    padding: '5px 7px', borderRadius: '6px', border: '1px solid #e2e8f0',
    background: '#f8fafc', color: '#475569', cursor: 'pointer', fontSize: '12px',
    display: 'flex', alignItems: 'center',
};
const selectStyle = {
    padding: '8px 12px', borderRadius: '8px', border: '1px solid #cbd5e1',
    fontSize: '13px', background: '#fff', minWidth: '130px',
};
const th = { padding: '12px 16px', fontSize: '12px' };
const td = { padding: '12px 16px' };
const inputStyle = (hasErr) => ({
    width: '100%', padding: '9px 11px', borderRadius: '8px',
    border: `1px solid ${hasErr ? '#ef4444' : '#cbd5e1'}`, fontSize: '13px',
    boxSizing: 'border-box', outline: 'none',
});
