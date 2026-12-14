import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    UploadCloud,
    Download,
    FileSpreadsheet,
    AlertCircle,
    CheckCircle2,
    Building2,
    Warehouse,
    Info,
    FileText,
    Clock,
    User,
    Hash,
    Eye,
    ShieldAlert,
    CheckCircle,
    XCircle,
} from 'lucide-react';

export default function ImportSales({
    branches = [],
    warehouses = [],
    columnsGuide = [],
    importBatches = { data: [] },
    maxRowsLimit = 500,
}) {
    const [branchId, setBranchId] = useState(branches[0]?.id || '');
    const [warehouseId, setWarehouseId] = useState('');
    const [file, setFile] = useState(null);
    const [isRunningDryRun, setIsRunningDryRun] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [feedback, setFeedback] = useState(null);
    const [dryRunResult, setDryRunResult] = useState(null);

    const filteredWarehouses = warehouses.filter(
        (w) => !branchId || String(w.branch_id) === String(branchId)
    );

    // 1. تشغيل الفحص والمراجعة (Dry-Run)
    const handleDryRun = async (e) => {
        if (e) e.preventDefault();
        if (!file) {
            alert('يرجى اختيار ملف CSV أولاً.');
            return;
        }

        setIsRunningDryRun(true);
        setFeedback(null);
        setDryRunResult(null);

        const formData = new FormData();
        formData.append('branch_id', branchId);
        formData.append('warehouse_id', warehouseId || filteredWarehouses[0]?.id || '');
        formData.append('file', file);

        try {
            const response = await fetch('/sales/import/dry-run', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: formData,
            });

            const data = await response.json();
            setIsRunningDryRun(false);

            if (!response.ok) {
                setFeedback({
                    type: 'error',
                    message: data.message || 'فشل فحص ملف الاستيراد.',
                });
                if (data.errors) {
                    setDryRunResult({
                        success: false,
                        errors: data.errors,
                        invoices: [],
                    });
                }
                return;
            }

            setDryRunResult(data);
            if (data.success) {
                setFeedback({
                    type: 'success',
                    message: `تم فحص الملف بنجاح! جاهز للاستيراد (${data.valid_invoices} فاتورة صالحة بإجمالي ${formatCurrency(data.total_amount)}). لم يتم حفظ أي شيء بعد.`,
                });
            } else {
                setFeedback({
                    type: 'error',
                    message: `الملف يحتوي على أخطاء تمنع الاستيراد. تم رصد ${data.errors?.length || 0} خطأ.`,
                });
            }
        } catch (err) {
            setIsRunningDryRun(false);
            setFeedback({
                type: 'error',
                message: 'حدث خطأ في الاتصال أثناء فحص الملف.',
            });
        }
    };

    // 2. تأكيد الاستيراد الفعلي النهائي
    const handleConfirmImport = (e) => {
        if (e) e.preventDefault();
        if (!file) {
            alert('يرجى اختيار ملف CSV أولاً.');
            return;
        }

        if (dryRunResult && !dryRunResult.success) {
            if (!confirm('الملف يحتوي على أخطاء مسجلة بالفحص المبدئي. الاستيراد سيفشل ذرياً إن لم تُصحح. هل تود المتابعة على أية حال؟')) {
                return;
            }
        }

        setIsSubmitting(true);
        setFeedback(null);

        const formData = new FormData();
        formData.append('branch_id', branchId);
        formData.append('warehouse_id', warehouseId || filteredWarehouses[0]?.id || '');
        formData.append('file', file);

        router.post('/sales/import', formData, {
            forceFormData: true,
            onSuccess: (page) => {
                setIsSubmitting(false);
                setFile(null);
                setDryRunResult(null);
                const fileInput = document.getElementById('import-file-input');
                if (fileInput) fileInput.value = '';
                setFeedback({
                    type: 'success',
                    message: page.props.flash?.success || 'تم استيراد مبيعات الملف بنجاح وحفظها بدفعة جديدة.',
                });
            },
            onError: (errors) => {
                setIsSubmitting(false);
                setFeedback({
                    type: 'error',
                    message: Object.values(errors).join(' | ') || 'حدث خطأ أثناء استيراد الملف.',
                });
            },
        });
    };

    return (
        <AppLayout title="استيراد المبيعات">
            <Head title="استيراد المبيعات" />

            <div className="space-y-6 max-w-6xl mx-auto">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">استيراد المبيعات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <UploadCloud className="w-5 h-5" />
                            </div>
                            <span>استيراد المبيعات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">
                            رفع واستيراد فواتير المبيعات جماعياً بدفعات ذرية آمنة (الحد الأقصى {maxRowsLimit} صف)
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        {/* زر تنزيل ملف القالب (أخضر حسب المرجع) */}
                        <a
                            href="/sales/import/template"
                            download
                            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition"
                        >
                            <Download className="w-4 h-4" />
                            <span>تنزيل ملف القالب</span>
                        </a>
                    </div>
                </div>

                {/* Feedback Notification */}
                {feedback && (
                    <div className={`p-4 rounded-2xl border flex items-start gap-3 shadow-2xs ${
                        feedback.type === 'success'
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                            : 'bg-rose-50 border-rose-200 text-rose-800'
                    }`}>
                        {feedback.type === 'success' ? (
                            <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                        ) : (
                            <AlertCircle className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                        )}
                        <div className="text-xs font-bold">{feedback.message}</div>
                    </div>
                )}

                {/* Form & Upload Card */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs space-y-6">
                    <form className="space-y-6">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-2">الفرع المستهدف *</label>
                                <div className="relative">
                                    <Building2 className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={branchId}
                                        onChange={(e) => {
                                            setBranchId(e.target.value);
                                            setWarehouseId('');
                                            setDryRunResult(null);
                                        }}
                                        required
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                    >
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>{b.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 mb-2">المستودع المستهدف *</label>
                                <div className="relative">
                                    <Warehouse className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={warehouseId || filteredWarehouses[0]?.id || ''}
                                        onChange={(e) => {
                                            setWarehouseId(e.target.value);
                                            setDryRunResult(null);
                                        }}
                                        required
                                        className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] outline-none transition"
                                    >
                                        {filteredWarehouses.map((w) => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        </div>

                        {/* File Input Row */}
                        <div className="bg-slate-50/70 border border-slate-200/90 rounded-xl p-4 flex flex-col md:flex-row items-center justify-between gap-4">
                            <div className="flex items-center gap-3 w-full md:w-auto">
                                <span className="text-xs font-bold text-slate-700 whitespace-nowrap">ملف للاستيراد:</span>
                                <input
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(e) => {
                                        setFile(e.target.files[0] || null);
                                        setDryRunResult(null);
                                    }}
                                    className="hidden"
                                    id="import-file-input"
                                />
                                <label
                                    htmlFor="import-file-input"
                                    className="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 hover:bg-slate-300 text-slate-700 cursor-pointer transition shadow-2xs whitespace-nowrap"
                                >
                                    اختيار ملف
                                </label>
                                <span className="text-xs text-slate-500 font-medium truncate max-w-xs">
                                    {file ? file.name : 'لم يتم اختيار أي ملف'}
                                </span>
                            </div>

                            {/* أزرار الإجراء: تحميل ومراجعة (Dry-run) + تأكيد الاستيراد الفعلي */}
                            <div className="flex items-center gap-2 w-full md:w-auto justify-end">
                                <button
                                    type="button"
                                    onClick={handleDryRun}
                                    disabled={isRunningDryRun || isSubmitting || !file}
                                    className="px-5 py-2.5 rounded-xl text-xs font-bold bg-[#1E6CB6] hover:bg-[#165896] text-white disabled:opacity-50 transition flex items-center justify-center gap-2 shadow-2xs whitespace-nowrap"
                                >
                                    <Eye className="w-4 h-4" />
                                    {isRunningDryRun ? 'جاري الفحص والمراجعة...' : 'تحميل ومراجعة (Dry-Run)'}
                                </button>

                                <button
                                    type="button"
                                    onClick={handleConfirmImport}
                                    disabled={isSubmitting || isRunningDryRun || !file}
                                    className="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white disabled:opacity-50 transition flex items-center justify-center gap-2 shadow-2xs whitespace-nowrap"
                                >
                                    <UploadCloud className="w-4 h-4" />
                                    {isSubmitting ? 'جاري الترحيل الفعلي...' : 'تأكيد الاستيراد'}
                                </button>
                            </div>
                        </div>
                    </form>

                    {/* نتيجة المراجعة المسبقة (Dry-run Results Card) */}
                    {dryRunResult && (
                        <div className="mt-4 border border-blue-200 bg-blue-50/40 rounded-2xl p-5 space-y-4">
                            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-blue-200/60 pb-3">
                                <div className="flex items-center gap-2">
                                    <Eye className="w-5 h-5 text-[#1E6CB6]" />
                                    <h4 className="text-xs font-bold text-slate-900">
                                        نتائج المراجعة المسبقة (Dry-Run Preview) — لم يُحفظ شيء في قاعدة البيانات
                                    </h4>
                                </div>
                                <div className="flex items-center gap-3 text-xs font-mono">
                                    <span className="text-emerald-700 font-bold">صالحة: {dryRunResult.valid_invoices || 0}</span>
                                    <span className="text-rose-700 font-bold">معيبة: {dryRunResult.invalid_invoices || 0}</span>
                                    <span className="text-slate-700 font-bold">الإجمالي: {formatCurrency(dryRunResult.total_amount || 0)}</span>
                                </div>
                            </div>

                            {/* سجل الأخطاء إن وجدت */}
                            {dryRunResult.errors && dryRunResult.errors.length > 0 && (
                                <div className="space-y-2">
                                    <div className="flex items-center gap-1.5 text-rose-700 text-xs font-bold">
                                        <XCircle className="w-4 h-4 shrink-0" />
                                        <span>الأخطاء المرصودة (يجب معالجتها لضمان نجاح الاستيراد الذري):</span>
                                    </div>
                                    <div className="bg-white border border-rose-200 rounded-xl p-3 max-h-40 overflow-y-auto space-y-1.5">
                                        {dryRunResult.errors.map((err, idx) => (
                                            <div key={idx} className="text-xs text-rose-800 flex items-start gap-2">
                                                <span className="font-bold text-rose-600 min-w-16">صف {err.line}:</span>
                                                <span>{err.message}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* جدول معاينة الفواتير الناتجة */}
                            {dryRunResult.invoices && dryRunResult.invoices.length > 0 && (
                                <div className="overflow-x-auto rounded-xl border border-blue-200/80 bg-white">
                                    <table className="w-full text-right text-xs">
                                        <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                            <tr>
                                                <th className="px-3 py-2.5">رقم الفاتورة</th>
                                                <th className="px-3 py-2.5">العميل</th>
                                                <th className="px-3 py-2.5">التاريخ</th>
                                                <th className="px-3 py-2.5 text-center">الأسطر</th>
                                                <th className="px-3 py-2.5 text-left">المجموع</th>
                                                <th className="px-3 py-2.5 text-center">الحالة</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {dryRunResult.invoices.slice(0, 10).map((inv, i) => (
                                                <tr key={i} className="hover:bg-slate-50">
                                                    <td className="px-3 py-2 font-mono font-bold text-[#1E6CB6]">{inv.order_number}</td>
                                                    <td className="px-3 py-2 text-slate-800">{inv.customer_name}</td>
                                                    <td className="px-3 py-2 font-mono text-slate-600">{inv.sale_date}</td>
                                                    <td className="px-3 py-2 text-center font-mono">{inv.lines_count}</td>
                                                    <td className="px-3 py-2 text-left font-mono font-bold text-slate-900">{formatCurrency(inv.total_amount)}</td>
                                                    <td className="px-3 py-2 text-center">
                                                        {inv.status === 'valid' ? (
                                                            <span className="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                                                <CheckCircle className="w-3 h-3" />
                                                                <span>صالحة</span>
                                                            </span>
                                                        ) : (
                                                            <span className="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">
                                                                <XCircle className="w-3 h-3" />
                                                                <span>خطأ</span>
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* Instructions & Columns Guide Table */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 space-y-4 shadow-2xs">
                    <div className="flex items-center gap-2 text-[#1E6CB6]">
                        <Info className="w-5 h-5" />
                        <h3 className="font-bold text-slate-900 text-sm">الحقول القابلة للاستيراد والتعليمات</h3>
                    </div>
                    <p className="text-xs text-slate-500 leading-relaxed">
                        دليل ربط الحقول عند تجهيز ملف الإكسل/CSV لاستيراد فواتير المبيعات:
                    </p>

                    <div className="overflow-x-auto rounded-xl border border-slate-200">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-4 py-3">الحقول القابلة للاستيراد</th>
                                    <th className="px-4 py-3">الرمز البرمجي</th>
                                    <th className="px-4 py-3 text-center">النوع</th>
                                    <th className="px-4 py-3">تعليمات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {columnsGuide.map((col, idx) => (
                                    <tr key={idx} className="hover:bg-slate-50/70 transition">
                                        <td className="px-4 py-2.5 font-bold text-slate-900">{col.label}</td>
                                        <td className="px-4 py-2.5 font-mono text-[#1E6CB6] text-[11px]">{col.name}</td>
                                        <td className="px-4 py-2.5 text-center">
                                            {col.required ? (
                                                <span className="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">مطلوب</span>
                                            ) : (
                                                <span className="inline-block px-2 py-0.5 rounded text-[10px] font-normal bg-slate-100 text-slate-600">اختياري</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 text-slate-600">{col.desc}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Section: الواردات السابقة (الجدول السفلي المرجعي - الحذف محجوب طبقاً لـ ADR-46) */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 space-y-4 shadow-2xs">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2 text-slate-800">
                            <FileSpreadsheet className="w-5 h-5 text-[#1E6CB6]" />
                            <h3 className="font-bold text-slate-900 text-sm">سجل الواردات السابقة</h3>
                        </div>
                        <span className="text-xs text-slate-500 font-mono">
                            إجمالي الدفعات: {importBatches?.total || importBatches?.data?.length || 0}
                        </span>
                    </div>

                    <div className="overflow-x-auto rounded-xl border border-slate-200">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-4 py-3">دفعة الاستيراد</th>
                                    <th className="px-4 py-3">الفرع</th>
                                    <th className="px-4 py-3">المستودع</th>
                                    <th className="px-4 py-3">وقت الاستيراد</th>
                                    <th className="px-4 py-3">أنشئ من قبل</th>
                                    <th className="px-4 py-3 text-center">الفواتير</th>
                                    <th className="px-4 py-3 text-center">حالة الدفعة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {(!importBatches?.data || importBatches.data.length === 0) ? (
                                    <tr>
                                        <td colSpan="7" className="px-4 py-8 text-center text-slate-400">
                                            لا توجد دفعات استيراد سابقة مسجلة.
                                        </td>
                                    </tr>
                                ) : (
                                    importBatches.data.map((batch) => (
                                        <tr key={batch.id} className="hover:bg-slate-50/70 transition">
                                            <td className="px-4 py-3 font-mono font-bold text-[#1E6CB6]">
                                                {batch.batch_number}
                                            </td>
                                            <td className="px-4 py-3 text-slate-700">
                                                {batch.branch?.name || '—'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-700">
                                                {batch.warehouse?.name || '—'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-600 font-mono text-[11px]" dir="ltr">
                                                {batch.imported_at ? new Date(batch.imported_at).toLocaleString('en-CA') : '—'}
                                            </td>
                                            <td className="px-4 py-3 text-slate-800 font-medium">
                                                {batch.user?.name || '—'}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                                    {batch.invoices_count || 0} فاتورة
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <CheckCircle2 className="w-3 h-3" />
                                                    <span>مرحّلة نهائياً (ADR-46)</span>
                                                </span>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
