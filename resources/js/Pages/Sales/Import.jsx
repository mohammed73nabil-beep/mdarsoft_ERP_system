import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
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
} from 'lucide-react';

export default function ImportSales({
    branches = [],
    warehouses = [],
    columnsGuide = [],
}) {
    const [branchId, setBranchId] = useState(branches[0]?.id || '');
    const [warehouseId, setWarehouseId] = useState('');
    const [file, setFile] = useState(null);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [feedback, setFeedback] = useState(null);

    const filteredWarehouses = warehouses.filter(
        (w) => !branchId || String(w.branch_id) === String(branchId)
    );

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!file) {
            alert('يرجى اختيار ملف CSV أولاً.');
            return;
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
                setFeedback({
                    type: 'success',
                    message: page.props.flash?.success || 'تم رفع الملف وفحصه بنجاح.',
                });
            },
            onError: (errors) => {
                setIsSubmitting(false);
                setFeedback({
                    type: 'error',
                    message: Object.values(errors).join(' | ') || 'حدث خطأ أثناء معالجة الملف.',
                });
            },
        });
    };

    return (
        <AppLayout title="استيراد المبيعات">
            <Head title="استيراد المبيعات" />

            <div className="space-y-6 max-w-5xl mx-auto">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-blue-500/10 rounded-xl border border-blue-500/20 text-blue-400">
                            <UploadCloud className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">استيراد المبيعات (CSV)</h1>
                            <p className="text-xs text-slate-400">استيراد جماعي لفواتير المبيعات من ملفات خارجية إكسل أو CSV</p>
                        </div>
                    </div>

                    <div>
                        <a
                            href="/sales/import/template"
                            download
                            className="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition shadow-sm"
                        >
                            <Download className="w-4 h-4" />
                            تنزيل نموذج القالب التجريبي (CSV)
                        </a>
                    </div>
                </div>

                {/* Feedback Notification */}
                {feedback && (
                    <div className={`p-4 rounded-2xl border flex items-start gap-3 ${
                        feedback.type === 'success'
                            ? 'bg-emerald-950/30 border-emerald-500/30 text-emerald-300'
                            : 'bg-rose-950/30 border-rose-500/30 text-rose-300'
                    }`}>
                        {feedback.type === 'success' ? (
                            <CheckCircle2 className="w-5 h-5 text-emerald-400 shrink-0 mt-0.5" />
                        ) : (
                            <AlertCircle className="w-5 h-5 text-rose-400 shrink-0 mt-0.5" />
                        )}
                        <div className="text-sm font-medium">{feedback.message}</div>
                    </div>
                )}

                {/* Form & Upload Card */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-semibold text-slate-300 mb-2">الفرع المستهدف *</label>
                                <div className="relative">
                                    <Building2 className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={branchId}
                                        onChange={(e) => {
                                            setBranchId(e.target.value);
                                            setWarehouseId('');
                                        }}
                                        required
                                        className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-blue-500 outline-none"
                                    >
                                        {branches.map((b) => (
                                            <option key={b.id} value={b.id}>{b.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-slate-300 mb-2">المستودع المستهدف *</label>
                                <div className="relative">
                                    <Warehouse className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <select
                                        value={warehouseId || filteredWarehouses[0]?.id || ''}
                                        onChange={(e) => setWarehouseId(e.target.value)}
                                        required
                                        className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-blue-500 outline-none"
                                    >
                                        {filteredWarehouses.map((w) => (
                                            <option key={w.id} value={w.id}>{w.name}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        </div>

                        {/* File Dropzone */}
                        <div>
                            <label className="block text-xs font-semibold text-slate-300 mb-2">ملف البيانات (CSV فقط) *</label>
                            <div className="border-2 border-dashed border-slate-700 hover:border-blue-500 rounded-2xl p-8 text-center transition bg-slate-950/40">
                                <input
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(e) => setFile(e.target.files[0] || null)}
                                    className="hidden"
                                    id="import-file-input"
                                />
                                <label htmlFor="import-file-input" className="cursor-pointer flex flex-col items-center">
                                    <FileSpreadsheet className="w-12 h-12 text-slate-500 mb-3" />
                                    <span className="text-sm font-semibold text-slate-200">
                                        {file ? file.name : 'انقر لاختيار ملف أو اسحب الملف وأفلته هنا'}
                                    </span>
                                    <span className="text-xs text-slate-500 mt-1">يدعم ملفات CSV بحجم أقصى 5 ميجابايت</span>
                                </label>
                            </div>
                        </div>

                        <div className="flex justify-end gap-3 pt-4 border-t border-slate-800">
                            <button
                                type="submit"
                                disabled={isSubmitting || !file}
                                className="px-6 py-2.5 rounded-xl text-sm font-semibold bg-blue-600 hover:bg-blue-500 text-white disabled:opacity-50 transition flex items-center gap-2 shadow-sm"
                            >
                                <UploadCloud className="w-4 h-4" />
                                {isSubmitting ? 'جاري المعالجة...' : 'بدء فحص واستيراد البيانات'}
                            </button>
                        </div>
                    </form>
                </div>

                {/* Instructions & Columns Guide */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
                    <div className="flex items-center gap-2 text-amber-400">
                        <Info className="w-5 h-5" />
                        <h3 className="font-bold text-white text-base">دليل وتعليمات أعمدة القالب</h3>
                    </div>
                    <p className="text-xs text-slate-400 leading-relaxed">
                        يجب أن يتطابق ترتيب ورؤوس الأعمدة في ملف الـ CSV تماماً مع الجدول أدناه لضمان نجاح المعالجة وقراءة البيانات:
                    </p>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-950/60 text-slate-400 font-semibold border-b border-slate-800">
                                <tr>
                                    <th className="px-4 py-2.5">اسم العمود بالإنجليزي</th>
                                    <th className="px-4 py-2.5">الوصف بالعربي</th>
                                    <th className="px-4 py-2.5">إلزامي؟</th>
                                    <th className="px-4 py-2.5">ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {columnsGuide.map((col, idx) => (
                                    <tr key={idx} className="hover:bg-slate-800/30">
                                        <td className="px-4 py-2.5 font-mono text-cyan-400">{col.name}</td>
                                        <td className="px-4 py-2.5 font-medium text-white">{col.label}</td>
                                        <td className="px-4 py-2.5">
                                            {col.required ? (
                                                <span className="text-rose-400 font-bold">نعم (مطلوب)</span>
                                            ) : (
                                                <span className="text-slate-500">اختياري</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 text-slate-400">{col.desc}</td>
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
