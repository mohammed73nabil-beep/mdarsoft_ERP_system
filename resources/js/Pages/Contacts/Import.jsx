import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import {
    UploadCloud,
    Download,
    FileSpreadsheet,
    CheckCircle2,
    AlertCircle,
    Info,
    Eye,
    Users,
    ShieldCheck,
} from 'lucide-react';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

export default function Import({
    columnsGuide = [],
    maxRowsLimit = 500,
    hasOpenFiscalYear = true,
}) {
    const { flash, errors } = usePage().props;

    const [file, setFile] = useState(null);
    const [dryRunLoading, setDryRunLoading] = useState(false);
    const [importLoading, setImportLoading] = useState(false);
    const [previewResult, setPreviewResult] = useState(null);
    const [clientError, setClientError] = useState(null);

    const handleFileChange = (e) => {
        const selected = e.target.files?.[0] || null;
        setFile(selected);
        setPreviewResult(null);
        setClientError(null);
    };

    const handleDryRun = async () => {
        if (!file) {
            setClientError('يرجى اختيار ملف CSV أولاً للمعاينة.');
            return;
        }

        setDryRunLoading(true);
        setClientError(null);
        setPreviewResult(null);

        const formData = new FormData();
        formData.append('file', file);

        try {
            const response = await fetch('/contacts/import/dry-run', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
            });
            const data = await response.json();
            if (!response.ok) {
                setClientError(data?.errors?.file?.[0] || data?.message || 'فشل فحص الملف.');
            } else {
                setPreviewResult(data);
            }
        } catch {
            setClientError('تعذر الاتصال بالخادم أثناء فحص الملف.');
        } finally {
            setDryRunLoading(false);
        }
    };

    const handleImportSubmit = (e) => {
        e.preventDefault();
        if (!file) {
            setClientError('يرجى اختيار ملف CSV للاستيراد.');
            return;
        }

        setImportLoading(true);
        setClientError(null);

        router.post('/contacts/import', { file }, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => setImportLoading(false),
            onSuccess: () => {
                setFile(null);
                setPreviewResult(null);
            },
        });
    };

    return (
        <AppLayout title="استيراد جهات الاتصال">
            <Head title="استيراد جهات الاتصال" />

            <div className="p-4 sm:p-6 space-y-5 max-w-[1500px] mx-auto" dir="rtl">
                <PageHeader
                    title="استيراد جهات الاتصال"
                    icon={FileSpreadsheet}
                    breadcrumb="جهات الاتصال / استيراد جهات الاتصال"
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <a
                                href="/contacts/import/template"
                                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm transition hover:opacity-90"
                                style={{ background: '#059669' }}
                            >
                                <Download className="w-4 h-4" />
                                <span>تنزيل ملف القالب (CSV)</span>
                            </a>
                            <Link
                                href="/contacts/customers"
                                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold border transition"
                                style={{
                                    background: 'var(--color-surface)',
                                    borderColor: 'var(--color-border)',
                                    color: 'var(--color-text-primary)',
                                }}
                            >
                                <Users className="w-4 h-4" />
                                <span>العملاء</span>
                            </Link>
                        </div>
                    }
                />
                <p className="text-sm font-medium -mt-3" style={{ color: 'var(--color-text-secondary)' }}>
                    أداة استيراد مجمعة للعملاء والموردين عبر ملفات CSV مع الفحص الذري وقالب الـ 29 عموداً المعتمد
                </p>

                {!hasOpenFiscalYear && (
                    <div
                        className="rounded-xl p-4 flex items-center gap-2 text-sm font-bold"
                        style={{
                            background: '#FFF7ED',
                            border: '1px solid #FED7AA',
                            color: '#9A3412',
                        }}
                    >
                        <AlertCircle className="w-5 h-5 shrink-0" />
                        <span>تنبيه: لا توجد سنة مالية مفتوحة حالياً؛ سيُقبل الاستيراد فقط إذا كانت الأرصدة الافتتاحية تساوي 0.</span>
                    </div>
                )}

                {flash?.success && (
                    <div
                        className="rounded-xl p-4 flex items-center gap-2 text-sm font-bold"
                        style={{
                            background: 'var(--color-success-light)',
                            border: '1px solid #A7F3D0',
                            color: '#065F46',
                        }}
                    >
                        <CheckCircle2 className="w-5 h-5 shrink-0" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {(clientError || errors?.file) && (
                    <div
                        className="rounded-xl p-4 flex items-center gap-2 text-sm font-bold"
                        style={{
                            background: '#FEF2F2',
                            border: '1px solid #FECACA',
                            color: '#991B1B',
                        }}
                    >
                        <AlertCircle className="w-5 h-5 shrink-0" />
                        <span>{clientError || errors?.file}</span>
                    </div>
                )}

                {/* Upload Form Card */}
                <form
                    onSubmit={handleImportSubmit}
                    className="rounded-2xl border p-6 shadow-sm space-y-5"
                    style={{
                        background: 'var(--color-surface)',
                        borderColor: 'var(--color-border)',
                    }}
                >
                    <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div className="space-y-1">
                            <h2 className="text-base font-extrabold" style={{ color: 'var(--color-text-primary)' }}>
                                رفع ملف جهات الاتصال للاستيراد
                            </h2>
                            <p className="text-sm" style={{ color: 'var(--color-text-secondary)' }}>
                                الحد الأقصى {maxRowsLimit} سجل في الدفعة الواحدة، ويُطبق الاستيراد بشكل ذري (إذا أخطأ صف واحد لا يُحفظ أي سجل).
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <label
                                htmlFor="contacts-import-file"
                                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold border cursor-pointer transition hover:bg-slate-50"
                                style={{
                                    borderColor: 'var(--color-border)',
                                    color: 'var(--color-text-primary)',
                                }}
                            >
                                <UploadCloud className="w-4 h-4" />
                                <span>{file ? file.name : 'اختيار ملف'}</span>
                                <input
                                    id="contacts-import-file"
                                    type="file"
                                    accept=".csv,.txt"
                                    onChange={handleFileChange}
                                    className="hidden"
                                />
                            </label>

                            <button
                                type="button"
                                onClick={handleDryRun}
                                disabled={!file || dryRunLoading}
                                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold border transition disabled:opacity-50"
                                style={{
                                    background: 'var(--color-surface-subtle)',
                                    borderColor: 'var(--color-border)',
                                    color: 'var(--color-text-primary)',
                                }}
                            >
                                <Eye className="w-4 h-4" />
                                <span>{dryRunLoading ? 'جاري الفحص...' : 'معاينة وفحص (Dry-Run)'}</span>
                            </button>

                            <button
                                type="submit"
                                disabled={!file || importLoading || (previewResult && !previewResult.valid)}
                                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm transition hover:opacity-90 disabled:opacity-50"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <ShieldCheck className="w-4 h-4" />
                                <span>{importLoading ? 'جاري الاستيراد...' : 'إرسال'}</span>
                            </button>
                        </div>
                    </div>
                </form>

                {/* Dry-Run Preview Results */}
                {previewResult && (
                    <div
                        className="rounded-2xl border p-5 shadow-sm space-y-4"
                        style={{
                            background: 'var(--color-surface)',
                            borderColor: previewResult.valid ? '#A7F3D0' : '#FECACA',
                        }}
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-2 text-base font-extrabold" style={{ color: previewResult.valid ? '#065F46' : '#991B1B' }}>
                                {previewResult.valid ? <CheckCircle2 className="w-5 h-5" /> : <AlertCircle className="w-5 h-5" />}
                                <span>
                                    {previewResult.valid
                                        ? `الملف سليم وجاهز للاستيراد (${previewResult.valid_rows} سجل)`
                                        : `توجد أخطاء تمنع الاستيراد (${previewResult.error_count} خطأ في ${previewResult.total_rows} صف)`}
                                </span>
                            </div>
                            <span className="text-sm font-semibold" style={{ color: 'var(--color-text-secondary)' }}>
                                الإجمالي: {previewResult.total_rows} | السليم: {previewResult.valid_rows}
                            </span>
                        </div>

                        {previewResult.errors?.length > 0 && (
                            <div className="rounded-xl p-4 bg-red-50 border border-red-200 space-y-1 text-sm text-red-800 max-h-56 overflow-y-auto">
                                {previewResult.errors.map((err, idx) => (
                                    <div key={idx} className="font-semibold">• {err.message}</div>
                                ))}
                            </div>
                        )}

                        {previewResult.rows?.length > 0 && (
                            <div className="overflow-x-auto border rounded-xl" style={{ borderColor: 'var(--color-border)' }}>
                                <table className="w-full text-right border-collapse text-sm">
                                    <thead>
                                        <tr className="border-b font-bold" style={{ background: 'var(--color-surface-subtle)', borderColor: 'var(--color-border)' }}>
                                            <th className="py-2.5 px-3">الصف</th>
                                            <th className="py-2.5 px-3">الحالة</th>
                                            <th className="py-2.5 px-3">النوع</th>
                                            <th className="py-2.5 px-3">الاسم</th>
                                            <th className="py-2.5 px-3">اسم النشاط</th>
                                            <th className="py-2.5 px-3">معرف الاتصال</th>
                                            <th className="py-2.5 px-3">الموبايل</th>
                                            <th className="py-2.5 px-3">الرصيد الافتتاحي</th>
                                            <th className="py-2.5 px-3">الحد الائتماني</th>
                                            <th className="py-2.5 px-3">المندوب</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y" style={{ borderColor: 'var(--color-border)' }}>
                                        {previewResult.rows.map((r) => (
                                            <tr key={r.row_number} className={r.valid ? '' : 'bg-red-50/70'}>
                                                <td className="py-2.5 px-3 font-mono">{r.row_number}</td>
                                                <td className="py-2.5 px-3">
                                                    {r.valid ? (
                                                        <span className="text-emerald-700 font-bold">سليم</span>
                                                    ) : (
                                                        <span className="text-red-700 font-bold" title={r.row_errors.join(' | ')}>
                                                            خطأ ({r.row_errors.length})
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="py-2.5 px-3 font-bold">{r.type_label}</td>
                                                <td className="py-2.5 px-3 font-bold">{r.name || '—'}</td>
                                                <td className="py-2.5 px-3">{r.business_name || '—'}</td>
                                                <td className="py-2.5 px-3 font-mono">{r.code || 'تلقائي'}</td>
                                                <td className="py-2.5 px-3">{r.phone || '—'}</td>
                                                <td className="py-2.5 px-3 font-bold">{Number(r.opening_balance || 0).toFixed(2)}</td>
                                                <td className="py-2.5 px-3">{Number(r.credit_limit || 0).toFixed(2)}</td>
                                                <td className="py-2.5 px-3">
                                                    {r.representative_name ? (
                                                        <span>
                                                            {r.representative_name}
                                                            {r.rep_will_be_created && (
                                                                <span className="mr-1.5 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-sm font-bold">
                                                                    جديد 0%
                                                                </span>
                                                            )}
                                                        </span>
                                                    ) : '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                )}

                {/* 29-Column Guide Table matching reference 4.9 */}
                <div
                    className="rounded-2xl border shadow-sm overflow-hidden"
                    style={{
                        background: 'var(--color-surface)',
                        borderColor: 'var(--color-border)',
                    }}
                >
                    <div className="p-4 border-b flex items-center gap-2" style={{ background: 'var(--color-surface-subtle)', borderColor: 'var(--color-border)' }}>
                        <Info className="w-5 h-5" style={{ color: 'var(--color-action)' }} />
                        <h2 className="text-base font-extrabold" style={{ color: 'var(--color-text-primary)' }}>
                            تعليمات ورسم خرائط الأعمدة (29 عموداً)
                        </h2>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right border-collapse text-sm">
                            <thead>
                                <tr className="border-b font-bold" style={{ background: 'var(--color-surface-subtle)', borderColor: 'var(--color-border)', color: 'var(--color-text-secondary)' }}>
                                    <th className="py-3 px-4 w-24">رقم العمود</th>
                                    <th className="py-3 px-4 w-56">اسم العمود</th>
                                    <th className="py-3 px-4 w-32">الحالة</th>
                                    <th className="py-3 px-4">تعليم وتفاصيل الاستخدام</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y" style={{ borderColor: 'var(--color-border)' }}>
                                {columnsGuide.map((item) => (
                                    <tr key={item.col} className="hover:bg-slate-50/70">
                                        <td className="py-3 px-4 font-mono font-bold">{item.col}</td>
                                        <td className="py-3 px-4 font-bold" style={{ color: 'var(--color-text-primary)' }}>
                                            {item.label}
                                        </td>
                                        <td className="py-3 px-4">
                                            {item.required ? (
                                                <span className="inline-flex px-2.5 py-0.5 rounded-full text-sm font-bold bg-red-50 text-red-700 border border-red-200">
                                                    إلزامي
                                                </span>
                                            ) : (
                                                <span className="inline-flex px-2.5 py-0.5 rounded-full text-sm font-bold bg-slate-100 text-slate-600">
                                                    اختياري
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-3 px-4" style={{ color: 'var(--color-text-secondary)' }}>
                                            {item.rule}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
