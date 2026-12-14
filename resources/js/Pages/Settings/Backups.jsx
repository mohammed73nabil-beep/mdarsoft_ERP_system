import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

function ModalShell({ open, onClose, title, children }) {
    if (!open) return null;
    return (
        <div
            onClick={onClose}
            style={{
                position: 'fixed', inset: 0, zIndex: 1000,
                background: 'rgba(15, 23, 42, 0.5)',
                display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '16px',
            }}
        >
            <div
                onClick={(e) => e.stopPropagation()}
                dir="rtl"
                style={{
                    width: '100%', maxWidth: '480px', background: '#fff',
                    borderRadius: '14px', border: '1px solid #e2e8f0',
                    boxShadow: '0 20px 40px rgba(15, 23, 42, 0.2)', overflow: 'hidden',
                }}
            >
                <div style={{ padding: '16px 20px', borderBottom: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                    <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: '#0f172a' }}>{title}</h3>
                    <button type="button" onClick={onClose} style={{ border: 'none', background: 'transparent', fontSize: '18px', cursor: 'pointer', color: '#64748b' }}>×</button>
                </div>
                <div style={{ padding: '18px 20px' }}>{children}</div>
            </div>
        </div>
    );
}
import {
    HardDrive, Database, ShieldCheck, AlertTriangle, RefreshCw,
    Download, RotateCcw, Trash2, PlusCircle, Clock, Server, CheckCircle2, XCircle,
} from 'lucide-react';

function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 2)} ${units[i]}`;
}

function formatDateTime(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString('en-GB', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    } catch {
        return iso;
    }
}

const TRIGGER_LABELS = {
    manual: { label: 'يدوي', bg: '#eff6ff', color: '#1d4ed8', border: '#bfdbfe' },
    scheduled: { label: 'مجدول', bg: '#ecfdf5', color: '#047857', border: '#a7f3d0' },
    pre_restore: { label: 'وقائي قبل الاستعادة', bg: '#fffbeb', color: '#b45309', border: '#fde68a' },
};

export default function Backups({ health, backups = [], retentionCount = 14, canManage = false }) {
    const { flash, errors } = usePage().props;
    const [creating, setCreating] = useState(false);
    const [refreshing, setRefreshing] = useState(false);

    const [restoreTarget, setRestoreTarget] = useState(null);
    const [restoreConfirmText, setRestoreConfirmText] = useState('');
    const [restoring, setRestoring] = useState(false);

    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);

    const handleRefreshHealth = () => {
        setRefreshing(true);
        router.reload({
            only: ['health', 'backups'],
            onFinish: () => setRefreshing(false),
        });
    };

    const handleCreateBackup = () => {
        setCreating(true);
        router.post('/settings/backups', {}, {
            preserveScroll: true,
            onFinish: () => setCreating(false),
        });
    };

    const handleRestoreSubmit = (e) => {
        e.preventDefault();
        if (!restoreTarget) return;
        setRestoring(true);
        router.post(`/settings/backups/${encodeURIComponent(restoreTarget.filename)}/restore`, {
            confirmation: restoreConfirmText,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                setRestoreTarget(null);
                setRestoreConfirmText('');
            },
            onFinish: () => setRestoring(false),
        });
    };

    const handleDeleteConfirm = () => {
        if (!deleteTarget) return;
        setDeleting(true);
        router.delete(`/settings/backups/${encodeURIComponent(deleteTarget.filename)}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleting(false),
        });
    };

    const diskStatus = health?.disk?.status || 'healthy';
    const diskColor = diskStatus === 'critical' ? '#dc2626' : diskStatus === 'warning' ? '#d97706' : '#16a34a';
    const usedPercent = Number(health?.disk?.used_percent ?? 0);

    return (
        <AppLayout>
            <Head title="النسخ الاحتياطي وصحة النظام" />
            <div dir="rtl" style={{ padding: '24px', maxWidth: '1280px', margin: '0 auto', fontSize: '14px', color: '#0f172a' }}>
                {/* Header */}
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '16px', marginBottom: '24px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                        <div style={{
                            width: '48px', height: '48px', borderRadius: '14px',
                            background: 'linear-gradient(135deg, #0f766e, #0d9488)',
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            boxShadow: '0 6px 16px rgba(13, 148, 136, 0.25)',
                        }}>
                            <ShieldCheck size={24} color="#fff" />
                        </div>
                        <div>
                            <h1 style={{ margin: 0, fontSize: '22px', fontWeight: 800, color: '#0f172a' }}>النسخ الاحتياطي وصحة النظام</h1>
                            <p style={{ margin: '4px 0 0', fontSize: '14px', color: '#64748b' }}>
                                مراقبة سلامة السيرفر والبيانات وإدارة النسخ الاحتياطية الآمنة (الاحتفاظ بآخر {retentionCount} نسخة)
                            </p>
                        </div>
                    </div>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                        <button
                            type="button"
                            onClick={handleRefreshHealth}
                            disabled={refreshing}
                            style={{
                                display: 'inline-flex', alignItems: 'center', gap: '8px',
                                padding: '10px 16px', borderRadius: '10px', border: '1px solid #cbd5e1',
                                background: '#fff', color: '#334155', fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                            }}
                        >
                            <RefreshCw size={16} />
                            <span>{refreshing ? 'جاري التحديث...' : 'تحديث الفحص'}</span>
                        </button>

                        {canManage && (
                            <button
                                type="button"
                                onClick={handleCreateBackup}
                                disabled={creating}
                                style={{
                                    display: 'inline-flex', alignItems: 'center', gap: '8px',
                                    padding: '10px 18px', borderRadius: '10px', border: 'none',
                                    background: '#0f766e', color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer',
                                    opacity: creating ? 0.7 : 1,
                                }}
                            >
                                <PlusCircle size={17} />
                                <span>{creating ? 'جاري إنشاء النسخة...' : 'إنشاء نسخة احتياطية الآن'}</span>
                            </button>
                        )}
                    </div>
                </div>

                {flash?.success && (
                    <div style={{ marginBottom: '18px', padding: '12px 16px', borderRadius: '10px', background: '#ecfdf5', border: '1px solid #a7f3d0', color: '#065f46', fontSize: '14px', fontWeight: 600 }}>
                        {flash.success}
                    </div>
                )}

                {errors?.confirmation && (
                    <div style={{ marginBottom: '18px', padding: '12px 16px', borderRadius: '10px', background: '#fef2f2', border: '1px solid #fecaca', color: '#991b1b', fontSize: '14px', fontWeight: 600 }}>
                        {errors.confirmation}
                    </div>
                )}

                {/* Health Cards */}
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(230px, 1fr))', gap: '16px', marginBottom: '24px' }}>
                    {/* Disk */}
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '18px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px' }}>
                            <span style={{ fontSize: '14px', fontWeight: 700, color: '#334155' }}>مساحة القرص</span>
                            <HardDrive size={18} color={diskColor} />
                        </div>
                        <div style={{ fontSize: '20px', fontWeight: 800, color: '#0f172a', marginBottom: '8px' }}>
                            {health?.disk?.free_percent ?? 0}% متاح
                        </div>
                        <div style={{ width: '100%', height: '8px', background: '#f1f5f9', borderRadius: '999px', overflow: 'hidden', marginBottom: '8px' }}>
                            <div style={{ width: `${Math.min(100, usedPercent)}%`, height: '100%', background: diskColor, borderRadius: '999px' }} />
                        </div>
                        <div style={{ fontSize: '14px', color: '#64748b' }}>
                            الحر: {formatBytes(health?.disk?.free_bytes)} / {formatBytes(health?.disk?.total_bytes)}
                        </div>
                    </div>

                    {/* Database */}
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '18px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px' }}>
                            <span style={{ fontSize: '14px', fontWeight: 700, color: '#334155' }}>قاعدة البيانات</span>
                            <Database size={18} color={health?.database?.connected ? '#16a34a' : '#dc2626'} />
                        </div>
                        <div style={{ fontSize: '18px', fontWeight: 800, color: health?.database?.connected ? '#166534' : '#991b1b', marginBottom: '6px' }}>
                            {health?.database?.connected ? 'متصلة وسليمة' : 'غير متصلة'}
                        </div>
                        <div style={{ fontSize: '14px', color: '#64748b' }}>
                            الجداول: {health?.database?.tables_count ?? 0} | الحجم: {health?.database?.size_mb ?? 0} MB
                        </div>
                    </div>

                    {/* Integrity */}
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '18px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px' }}>
                            <span style={{ fontSize: '14px', fontWeight: 700, color: '#334155' }}>سلامة المحاسبة والمخزون</span>
                            {health?.integrity?.is_clean
                                ? <CheckCircle2 size={18} color="#16a34a" />
                                : <XCircle size={18} color="#dc2626" />}
                        </div>
                        <div style={{ fontSize: '18px', fontWeight: 800, color: health?.integrity?.is_clean ? '#166534' : '#991b1b', marginBottom: '6px' }}>
                            {health?.integrity?.is_clean ? 'متطابق 100%' : 'توجد فروقات'}
                        </div>
                        <div style={{ fontSize: '14px', color: '#64748b' }}>
                            قيود غير متوازنة: {health?.integrity?.unbalanced_journals_count ?? 0} | فروقات مخزون: {health?.integrity?.stock?.discrepancies_count ?? 0}
                        </div>
                    </div>

                    {/* Queue & Backups */}
                    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '18px' }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px' }}>
                            <span style={{ fontSize: '14px', fontWeight: 700, color: '#334155' }}>الطابور والنسخ</span>
                            <Server size={18} color={health?.backups?.overdue ? '#d97706' : '#0f766e'} />
                        </div>
                        <div style={{ fontSize: '18px', fontWeight: 800, color: '#0f172a', marginBottom: '6px' }}>
                            {health?.backups?.count ?? 0} نسخة متوفرة
                        </div>
                        <div style={{ fontSize: '14px', color: '#64748b' }}>
                            مهام فاشلة: {health?.queue?.failed_jobs_count ?? 0} ({health?.queue?.driver || 'sync'})
                        </div>
                        {health?.backups?.overdue && (
                            <div style={{ marginTop: '6px', fontSize: '14px', fontWeight: 700, color: '#b45309' }}>
                                تنبيه: مضى أكثر من 24 ساعة دون نسخة
                            </div>
                        )}
                    </div>
                </div>

                {/* Backups Table */}
                <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', overflow: 'hidden', marginBottom: '24px' }}>
                    <div style={{ padding: '16px 20px', borderBottom: '1px solid #e2e8f0', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                        <h2 style={{ margin: 0, fontSize: '17px', fontWeight: 800, color: '#0f172a' }}>النسخ الاحتياطية المتاحة</h2>
                        <span style={{ fontSize: '14px', color: '#64748b' }}>
                            إجمالي المساحة: {formatBytes(health?.backups?.total_size_bytes)}
                        </span>
                    </div>

                    <div style={{ overflowX: 'auto' }}>
                        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '14px' }}>
                            <thead>
                                <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0', textAlign: 'right' }}>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>اسم الملف</th>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>التاريخ</th>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>النوع</th>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>الحجم</th>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>SHA-256</th>
                                    <th style={{ padding: '12px 16px', fontWeight: 700, color: '#334155' }}>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                {backups.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} style={{ padding: '32px', textAlign: 'center', color: '#64748b', fontSize: '14px' }}>
                                            لا توجد نسخ احتياطية حتى الآن. اضغط «إنشاء نسخة احتياطية الآن» لإنشاء أول نسخة.
                                        </td>
                                    </tr>
                                ) : (
                                    backups.map((b) => {
                                        const badge = TRIGGER_LABELS[b.trigger] || TRIGGER_LABELS.manual;
                                        return (
                                            <tr key={b.filename} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                                <td style={{ padding: '12px 16px', fontWeight: 600, color: '#0f172a', direction: 'ltr', textAlign: 'right' }}>
                                                    {b.filename}
                                                </td>
                                                <td style={{ padding: '12px 16px', color: '#475569' }}>
                                                    {formatDateTime(b.created_at)}
                                                </td>
                                                <td style={{ padding: '12px 16px' }}>
                                                    <span style={{
                                                        display: 'inline-block', padding: '4px 10px', borderRadius: '999px',
                                                        fontSize: '14px', fontWeight: 700,
                                                        background: badge.bg, color: badge.color, border: `1px solid ${badge.border}`,
                                                    }}>
                                                        {badge.label}
                                                    </span>
                                                </td>
                                                <td style={{ padding: '12px 16px', color: '#475569' }}>
                                                    {formatBytes(b.file_size)}
                                                </td>
                                                <td style={{ padding: '12px 16px', color: '#64748b', fontFamily: 'monospace', fontSize: '14px' }}>
                                                    {b.sha256 ? `${b.sha256.slice(0, 12)}...` : '—'}
                                                </td>
                                                <td style={{ padding: '12px 16px' }}>
                                                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                                        <a
                                                            href={`/settings/backups/${encodeURIComponent(b.filename)}/download`}
                                                            style={{
                                                                display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                                padding: '6px 10px', borderRadius: '8px', border: '1px solid #cbd5e1',
                                                                background: '#fff', color: '#334155', textDecoration: 'none', fontSize: '14px', fontWeight: 600,
                                                            }}
                                                        >
                                                            <Download size={14} />
                                                            <span>تنزيل</span>
                                                        </a>

                                                        {canManage && (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => { setRestoreTarget(b); setRestoreConfirmText(''); }}
                                                                    style={{
                                                                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                                        padding: '6px 10px', borderRadius: '8px', border: '1px solid #fde68a',
                                                                        background: '#fffbeb', color: '#b45309', cursor: 'pointer', fontSize: '14px', fontWeight: 600,
                                                                    }}
                                                                >
                                                                    <RotateCcw size={14} />
                                                                    <span>استعادة</span>
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setDeleteTarget(b)}
                                                                    style={{
                                                                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                                                                        padding: '6px 10px', borderRadius: '8px', border: '1px solid #fecaca',
                                                                        background: '#fef2f2', color: '#dc2626', cursor: 'pointer', fontSize: '14px', fontWeight: 600,
                                                                    }}
                                                                >
                                                                    <Trash2 size={14} />
                                                                    <span>حذف</span>
                                                                </button>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Scheduled Operations Guide */}
                <div style={{ background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '18px 20px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '10px' }}>
                        <Clock size={18} color="#0f766e" />
                        <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: '#0f172a' }}>دليل التشغيل المجدول في الإنتاج</h3>
                    </div>
                    <p style={{ margin: '0 0 10px', fontSize: '14px', color: '#475569' }}>
                        يعمل النسخ الاحتياطي التلقائي يومياً الساعة 02:00 صباحاً وفحص الصحة الساعة 02:30 صباحاً عبر مجدول Laravel. تأكد من تفعيل الأوامر التالية في Cron (Linux) أو Task Scheduler (Windows):
                    </p>
                    <pre dir="ltr" style={{ margin: 0, padding: '12px 14px', borderRadius: '10px', background: '#0f172a', color: '#e2e8f0', fontSize: '14px', overflowX: 'auto' }}>
{`* * * * * php artisan schedule:run >> /dev/null 2>&1
php artisan queue:work --tries=3 --sleep=3`}
                    </pre>
                </div>

                {/* Restore Modal */}
                <ModalShell
                    open={Boolean(restoreTarget)}
                    onClose={() => setRestoreTarget(null)}
                    title="تحذير: استعادة نسخة احتياطية"
                >
                    <form onSubmit={handleRestoreSubmit}>
                        <div style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', padding: '12px', borderRadius: '10px', background: '#fffbeb', border: '1px solid #fde68a', color: '#92400e', marginBottom: '14px', fontSize: '14px' }}>
                            <AlertTriangle size={20} style={{ flexShrink: 0, marginTop: '2px' }} />
                            <div>
                                سيتم استبدال بيانات قاعدة البيانات الحالية بمحتوى النسخة <strong>{restoreTarget?.filename}</strong>.
                                سيقوم النظام تلقائياً بأخذ نسخة وقائية (<code>pre_restore</code>) قبل بدء الاستعادة.
                            </div>
                        </div>

                        <label style={{ display: 'block', fontSize: '14px', fontWeight: 700, color: '#334155', marginBottom: '8px' }}>
                            اكتب كلمة <code style={{ color: '#dc2626' }}>RESTORE</code> بالأحرف الكبيرة للتأكيد:
                        </label>
                        <input
                            type="text"
                            value={restoreConfirmText}
                            onChange={(e) => setRestoreConfirmText(e.target.value)}
                            placeholder="RESTORE"
                            dir="ltr"
                            style={{
                                width: '100%', padding: '10px 12px', borderRadius: '8px',
                                border: '1px solid #cbd5e1', fontSize: '14px', marginBottom: '16px', boxSizing: 'border-box',
                            }}
                        />

                        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                            <button
                                type="button"
                                onClick={() => setRestoreTarget(null)}
                                style={{ padding: '9px 16px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#fff', color: '#334155', fontSize: '14px', fontWeight: 600, cursor: 'pointer' }}
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={restoring || restoreConfirmText !== 'RESTORE'}
                                style={{
                                    padding: '9px 16px', borderRadius: '8px', border: 'none',
                                    background: '#dc2626', color: '#fff', fontSize: '14px', fontWeight: 700,
                                    cursor: restoreConfirmText === 'RESTORE' ? 'pointer' : 'not-allowed',
                                    opacity: restoreConfirmText === 'RESTORE' && !restoring ? 1 : 0.5,
                                }}
                            >
                                {restoring ? 'جاري الاستعادة...' : 'تأكيد الاستعادة'}
                            </button>
                        </div>
                    </form>
                </ModalShell>

                {/* Delete Modal */}
                <ModalShell
                    open={Boolean(deleteTarget)}
                    onClose={() => setDeleteTarget(null)}
                    title="تأكيد حذف النسخة الاحتياطية"
                >
                    <p style={{ margin: '0 0 18px', fontSize: '14px', color: '#334155' }}>
                        هل أنت متأكد من حذف الملف <strong>{deleteTarget?.filename}</strong>؟ لا يمكن التراجع عن هذا الإجراء.
                    </p>
                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                        <button
                            type="button"
                            onClick={() => setDeleteTarget(null)}
                            style={{ padding: '9px 16px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#fff', color: '#334155', fontSize: '14px', fontWeight: 600, cursor: 'pointer' }}
                        >
                            إلغاء
                        </button>
                        <button
                            type="button"
                            onClick={handleDeleteConfirm}
                            disabled={deleting}
                            style={{ padding: '9px 16px', borderRadius: '8px', border: 'none', background: '#dc2626', color: '#fff', fontSize: '14px', fontWeight: 700, cursor: 'pointer' }}
                        >
                            {deleting ? 'جاري الحذف...' : 'حذف نهائي'}
                        </button>
                    </div>
                </ModalShell>
            </div>
        </AppLayout>
    );
}
