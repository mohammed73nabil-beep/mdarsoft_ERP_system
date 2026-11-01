import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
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
                            <span>استيراد المبيعات (CSV)</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">استيراد جماعي لفواتير المبيعات من ملفات خارجية إكسل أو CSV</p>
                    </div>

                    <div>
                        <a
                            href="/sales/import/template"
                            download
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-[#1E6CB6] hover:bg-[#165896] text-white shadow-2xs transition"
                        >
                            <Download className="w-4 h-4" />
                            <span>تنزيل نموذج القالب التجريبي (CSV)</span>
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
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-2xs">
                    <form onSubmit={handleSubmit} className="space-y-6">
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
                                        onChange={(e) => setWarehouseId(e.target.value)}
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

                        {/* File Dropzone */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-2">ملف البيانات (CSV فقط) *</label>
                            <div className="border-2 border-dashed border-slate-300 hover:border-[#1E6CB6] rounded-2xl p-8 text-center transition bg-slate-50/50 hover:bg-slate-50">
                                <input
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(e) => setFile(e.target.files[0] || null)}
                                    className="hidden"
                                    id="import-file-input"
                                />
                                <label htmlFor="import-file-input" className="cursor-pointer flex flex-col items-center">
                                    <FileSpreadsheet className="w-12 h-12 text-slate-400 mb-2" />
                                    <span className="text-xs font-bold text-slate-800">
                                        {file ? file.name : 'انقر لاختيار ملف أو اسحب الملف وأفلته هنا'}
                                    </span>
                                    <span className="text-[11px] text-slate-500 mt-1">يدعم ملفات CSV بحجم أقصى 5 ميجابايت</span>
                                </label>
                            </div>
                        </div>

                        <div className="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button
                                type="submit"
                                disabled={isSubmitting || !file}
                                className="px-6 py-2.5 rounded-xl text-xs font-bold bg-[#F97316] hover:bg-[#EA580C] text-white disabled:opacity-50 transition flex items-center gap-2 shadow-xs"
                            >
                                <UploadCloud className="w-4 h-4" />
                                {isSubmitting ? 'جاري المعالجة...' : 'بدء فحص واستيراد البيانات'}
                            </button>
                        </div>
                    </form>
                </div>

                {/* Instructions & Columns Guide */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-6 space-y-4 shadow-2xs">
                    <div className="flex items-center gap-2 text-[#1E6CB6]">
                        <Info className="w-5 h-5" />
                        <h3 className="font-bold text-slate-900 text-sm">دليل وتعليمات أعمدة القالب</h3>
                    </div>
                    <p className="text-xs text-slate-500 leading-relaxed">
                        يجب أن يتطابق ترتيب ورؤوس الأعمدة في ملف الـ CSV تماماً مع الجدول أدناه لضمان نجاح المعالجة وقراءة البيانات:
                    </p>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-600 font-bold border-b border-slate-200/90">
                                <tr>
                                    <th className="px-4 py-3">اسم العمود بالإنجليزي</th>
                                    <th className="px-4 py-3">الوصف بالعربي</th>
                                    <th className="px-4 py-3">إلزامي؟</th>
                                    <th className="px-4 py-3">ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {columnsGuide.map((col, idx) => (
                                    <tr key={idx} className="hover:bg-slate-50/80">
                                        <td className="px-4 py-2.5 font-mono text-[#1E6CB6] font-bold">{col.name}</td>
                                        <td className="px-4 py-2.5 font-bold text-slate-800">{col.label}</td>
                                        <td className="px-4 py-2.5">
                                            {col.required ? (
                                                <span className="text-rose-600 font-bold">نعم (مطلوب)</span>
                                            ) : (
                                                <span className="text-slate-400 font-normal">اختياري</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 text-slate-600">{col.desc}</td>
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
