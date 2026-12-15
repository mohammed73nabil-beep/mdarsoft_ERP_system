import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import EmailReportsTabs from '@/Components/EmailReports/EmailReportsTabs';
import {
    PlusCircle,
    Save,
    ArrowRight,
    Mail,
    Plus,
    Trash2,
    FileSpreadsheet,
    FileText,
    AlertCircle,
} from 'lucide-react';

const WEEKDAYS = [
    { value: 'saturday', label: 'السبت' },
    { value: 'sunday', label: 'الأحد' },
    { value: 'monday', label: 'الإثنين' },
    { value: 'tuesday', label: 'الثلاثاء' },
    { value: 'wednesday', label: 'الأربعاء' },
    { value: 'thursday', label: 'الخميس' },
    { value: 'friday', label: 'الجمعة' },
];

const DATA_SCOPE_OPTIONS = {
    all_reports_summary: [
        { value: 'summary', label: 'ملخص كامل التقارير السبعة (موصى به)' },
    ],
    sales: [
        { value: 'summary', label: 'ملخص المبيعات' },
        { value: 'detailed', label: 'تفصيلي بالفواتير' },
        { value: 'by_branch', label: 'مقارنة الفروع' },
    ],
    purchases: [
        { value: 'summary', label: 'ملخص المشتريات' },
        { value: 'detailed', label: 'تفصيلي بالفواتير' },
    ],
    expenses: [
        { value: 'by_category', label: 'حسب بند المصروف' },
        { value: 'detailed', label: 'تفصيلي بالعمليات' },
    ],
    profit_loss: [
        { value: 'summary', label: 'ملخص الأرباح والخسائر' },
    ],
    stock_balances: [
        { value: 'all_warehouses', label: 'جميع المستودعات' },
        { value: 'low_stock', label: 'الأصناف منخفضة المخزون' },
    ],
    treasury_bank_movements: [
        { value: 'all_accounts', label: 'جميع الخزائن والبنوك' },
        { value: 'treasuries_only', label: 'الخزائن فقط' },
        { value: 'banks_only', label: 'البنوك فقط' },
    ],
    daily_financial_summary: [
        { value: 'daily_snapshot', label: 'ملخص اليوم المالي' },
    ],
};

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function EmailReportForm({
    report = null,
    reportId = null,
    reportTypes = [],
    branches = [],
    smtpStatus = {},
    backendReady = false,
}) {
    const isEdit = Boolean(report || reportId);
    const { props } = usePage();
    const flashError = props?.flash?.error;

    const form = useForm({
        name: report?.name || '',
        report_type: report?.report_type || 'sales',
        description: report?.description || '',
        branch_id: report?.branch_id || '',
        date_from: report?.date_from || '',
        date_to: report?.date_to || '',
        data_scope: report?.data_scope || 'summary',
        frequency: report?.frequency || 'daily',
        send_time: report?.send_time || '08:00',
        day_of_week: report?.day_of_week || 'sunday',
        day_of_month: report?.day_of_month || 1,
        is_active: report?.is_active ?? true,
        recipients: report?.recipients || [],
        file_format: report?.file_format || 'pdf',
    });

    const [emailInput, setEmailInput] = useState('');
    const [emailError, setEmailError] = useState('');
    const [clientErrors, setClientErrors] = useState({});

    const handleReportTypeChange = (newType) => {
        const scopes = DATA_SCOPE_OPTIONS[newType] || [{ value: 'summary', label: 'ملخص' }];
        form.setData((prev) => ({
            ...prev,
            report_type: newType,
            data_scope: scopes[0]?.value || 'summary',
        }));
    };

    const addRecipient = () => {
        const trimmed = emailInput.trim().toLowerCase();
        if (!trimmed) {
            setEmailError('يرجى إدخال البريد الإلكتروني.');
            return;
        }
        if (!EMAIL_REGEX.test(trimmed)) {
            setEmailError('صيغة البريد الإلكتروني غير صحيحة.');
            return;
        }
        if (form.data.recipients.includes(trimmed)) {
            setEmailError('هذا البريد مضاف مسبقاً في القائمة.');
            return;
        }
        setEmailError('');
        form.setData('recipients', [...form.data.recipients, trimmed]);
        setEmailInput('');
    };

    const removeRecipient = (emailToRemove) => {
        form.setData(
            'recipients',
            form.data.recipients.filter((e) => e !== emailToRemove)
        );
    };

    const validateForm = () => {
        const errs = {};
        if (!form.data.name.trim()) errs.name = 'اسم التقرير مطلوب.';
        if (!form.data.report_type) errs.report_type = 'نوع التقرير مطلوب.';
        if (!form.data.send_time) errs.send_time = 'وقت الإرسال مطلوب.';
        if (form.data.recipients.length === 0) errs.recipients = 'يجب إضافة مستلم واحد على الأقل.';
        if (form.data.date_from && form.data.date_to && form.data.date_from > form.data.date_to) {
            errs.date_to = 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية.';
        }
        setClientErrors(errs);
        return Object.keys(errs).length === 0;
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        if (isEdit) {
            form.put(`/email-reports/${report?.id || reportId}`, { preserveScroll: true });
        } else {
            form.post('/email-reports', { preserveScroll: true });
        }
    };

    const scopeOptions = DATA_SCOPE_OPTIONS[form.data.report_type] || [{ value: 'summary', label: 'ملخص' }];

    return (
        <AppLayout title={isEdit ? 'تعديل تقرير مجدول' : 'إنشاء تقرير مجدول'}>
            <Head title={isEdit ? 'تعديل تقرير مجدول' : 'إنشاء تقرير مجدول'} />

            <PageHeader
                title={isEdit ? 'تعديل التقرير المجدول' : 'إنشاء تقرير مجدول'}
                icon={PlusCircle}
                breadcrumb={isEdit ? 'تعديل تقرير' : 'إنشاء تقرير'}
                homeHref="/email-reports"
                actions={
                    <Link
                        href="/email-reports/scheduled"
                        className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition"
                    >
                        <ArrowRight size={15} />
                        <span>الرجوع للقائمة</span>
                    </Link>
                }
            />

            <EmailReportsTabs active="create" />

            {flashError && (
                <div className="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold">
                    <AlertCircle size={18} className="shrink-0" />
                    <span>{flashError}</span>
                </div>
            )}

            {!smtpStatus.configured && (
                <div className="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold">
                    <span>تنبيه: إعدادات خادم البريد (SMTP) غير مكتملة في إعدادات الشركة.</span>
                    <Link href="/settings/business" className="underline font-bold">
                        مراجعة إعدادات البريد
                    </Link>
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-6">
                {/* أ. المعلومات الأساسية */}
                <section className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-4">
                    <h2 className="text-base font-bold text-[#0B1F3A] dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">
                        أ. المعلومات الأساسية
                    </h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                اسم التقرير <span className="text-rose-600">*</span>
                            </label>
                            <input
                                type="text"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                placeholder="مثال: تقرير المبيعات اليومي للفرع الرئيسي"
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                            {(clientErrors.name || form.errors.name) && (
                                <p className="mt-1 text-xs font-semibold text-rose-600">
                                    {clientErrors.name || form.errors.name}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                نوع التقرير <span className="text-rose-600">*</span>
                            </label>
                            <select
                                value={form.data.report_type}
                                onChange={(e) => handleReportTypeChange(e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            >
                                {reportTypes.map((rt) => (
                                    <option
                                        key={rt.key}
                                        value={rt.key}
                                        disabled={!rt.data_source_ready}
                                    >
                                        {rt.label}
                                        {!rt.data_source_ready ? ` (غير متاح: ${rt.reason})` : ''}
                                    </option>
                                ))}
                            </select>
                            {(clientErrors.report_type || form.errors.report_type) && (
                                <p className="mt-1 text-xs font-semibold text-rose-600">
                                    {clientErrors.report_type || form.errors.report_type}
                                </p>
                            )}
                            {form.data.report_type === 'all_reports_summary' && (
                                <div className="mt-2.5 p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-slate-700 leading-relaxed">
                                    <span className="font-bold text-[#1E6CB6] block mb-0.5">
                                        التقرير الشامل الموحد:
                                    </span>
                                    سيقوم النظام بتجميع كافة التقارير السبعة (المبيعات، المشتريات، المصروفات، الأرباح والخسائر، أرصدة المخزون، الخزائن والبنوك، والملخص المالي اليومي) في رسالة بريدية واحدة ومرفق واحد منظم.
                                </div>
                            )}
                        </div>

                        <div className="md:col-span-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                وصف اختياري
                            </label>
                            <textarea
                                rows={2}
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                placeholder="ملاحظات أو وصف مختصر لمحتوى التقرير..."
                                className="w-full p-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                        </div>
                    </div>
                </section>

                {/* ب. نطاق التقرير */}
                <section className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-4">
                    <h2 className="text-base font-bold text-[#0B1F3A] dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">
                        ب. نطاق التقرير
                    </h2>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                الفرع
                            </label>
                            <select
                                value={form.data.branch_id}
                                onChange={(e) => form.setData('branch_id', e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            >
                                <option value="">جميع الفروع المصرح بها</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                نطاق البيانات
                            </label>
                            <select
                                value={form.data.data_scope}
                                onChange={(e) => form.setData('data_scope', e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            >
                                {scopeOptions.map((opt) => (
                                    <option key={opt.value} value={opt.value}>
                                        {opt.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                تاريخ بداية التقرير
                            </label>
                            <input
                                type="date"
                                value={form.data.date_from}
                                onChange={(e) => form.setData('date_from', e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                تاريخ نهاية التقرير
                            </label>
                            <input
                                type="date"
                                value={form.data.date_to}
                                onChange={(e) => form.setData('date_to', e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                            {clientErrors.date_to && (
                                <p className="mt-1 text-xs font-semibold text-rose-600">{clientErrors.date_to}</p>
                            )}
                        </div>
                    </div>
                </section>

                {/* ج. جدولة الإرسال */}
                <section className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-4">
                    <h2 className="text-base font-bold text-[#0B1F3A] dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">
                        ج. جدولة الإرسال
                    </h2>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                دورية الإرسال
                            </label>
                            <select
                                value={form.data.frequency}
                                onChange={(e) => form.setData('frequency', e.target.value)}
                                className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            >
                                <option value="daily">يومي</option>
                                <option value="weekly">أسبوعي</option>
                                <option value="monthly">شهري</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                وقت الإرسال (نظام 24 ساعة) <span className="text-rose-600">*</span>
                            </label>
                            <div className="flex items-center gap-2" dir="ltr">
                                <select
                                    aria-label="الساعة"
                                    value={(form.data.send_time || '08:00').split(':')[0] || '08'}
                                    onChange={(e) => {
                                        const mm = (form.data.send_time || '08:00').split(':')[1] || '00';
                                        form.setData('send_time', `${e.target.value}:${mm}`);
                                    }}
                                    className="flex-1 h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                                >
                                    {Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0')).map((hh) => (
                                        <option key={hh} value={hh}>{hh}</option>
                                    ))}
                                </select>
                                <span className="font-mono font-black text-slate-500">:</span>
                                <select
                                    aria-label="الدقيقة"
                                    value={(form.data.send_time || '08:00').split(':')[1] || '00'}
                                    onChange={(e) => {
                                        const hh = (form.data.send_time || '08:00').split(':')[0] || '08';
                                        form.setData('send_time', `${hh}:${e.target.value}`);
                                    }}
                                    className="flex-1 h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                                >
                                    {Array.from({ length: 60 }, (_, i) => String(i).padStart(2, '0')).map((mm) => (
                                        <option key={mm} value={mm}>{mm}</option>
                                    ))}
                                </select>
                            </div>
                            {clientErrors.send_time && (
                                <p className="mt-1 text-xs font-semibold text-rose-600">{clientErrors.send_time}</p>
                            )}
                        </div>

                        {form.data.frequency === 'weekly' && (
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    يوم الأسبوع
                                </label>
                                <select
                                    value={form.data.day_of_week}
                                    onChange={(e) => form.setData('day_of_week', e.target.value)}
                                    className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                                >
                                    {WEEKDAYS.map((d) => (
                                        <option key={d.value} value={d.value}>
                                            {d.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        {form.data.frequency === 'monthly' && (
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    يوم الشهر (1 - 28)
                                </label>
                                <input
                                    type="number"
                                    min={1}
                                    max={28}
                                    value={form.data.day_of_month}
                                    onChange={(e) => form.setData('day_of_month', Number(e.target.value))}
                                    className="w-full h-10 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                                />
                            </div>
                        )}

                        <label className="flex items-center justify-between h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 cursor-pointer">
                            <span className="text-xs font-bold text-slate-800 dark:text-slate-200">
                                تفعيل الجدولة
                            </span>
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="w-4 h-4 accent-[#FF6A00]"
                            />
                        </label>
                    </div>
                </section>

                {/* د. المستلمون */}
                <section className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-4">
                    <h2 className="text-base font-bold text-[#0B1F3A] dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">
                        د. المستلمون <span className="text-rose-600">*</span>
                    </h2>

                    <div className="flex flex-col sm:flex-row gap-2">
                        <div className="flex-1 relative">
                            <Mail size={15} className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input
                                type="email"
                                value={emailInput}
                                onChange={(e) => {
                                    setEmailInput(e.target.value);
                                    if (emailError) setEmailError('');
                                }}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        e.preventDefault();
                                        addRecipient();
                                    }
                                }}
                                placeholder="أدخل البريد الإلكتروني للمستلم واضغط إضافة..."
                                className="w-full h-10 pr-9 pl-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3A]"
                            />
                        </div>
                        <button
                            type="button"
                            onClick={addRecipient}
                            className="inline-flex items-center justify-center gap-1.5 h-10 px-4 rounded-xl bg-[#0B1F3A] hover:bg-[#132f54] text-white text-xs font-bold transition cursor-pointer"
                        >
                            <Plus size={15} />
                            <span>إضافة مستلم</span>
                        </button>
                    </div>

                    {emailError && <p className="text-xs font-semibold text-rose-600">{emailError}</p>}
                    {(clientErrors.recipients || form.errors.recipients) && (
                        <p className="text-xs font-semibold text-rose-600">
                            {clientErrors.recipients || form.errors.recipients}
                        </p>
                    )}

                    {form.data.recipients.length > 0 && (
                        <div className="flex flex-wrap gap-2 pt-1">
                            {form.data.recipients.map((email) => (
                                <span
                                    key={email}
                                    className="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    <span>{email}</span>
                                    <button
                                        type="button"
                                        onClick={() => removeRecipient(email)}
                                        className="text-rose-600 hover:text-rose-700 cursor-pointer"
                                        title="حذف المستلم"
                                    >
                                        <Trash2 size={13} />
                                    </button>
                                </span>
                            ))}
                        </div>
                    )}
                </section>

                {/* هـ. إعدادات الملف */}
                <section className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-4">
                    <h2 className="text-base font-bold text-[#0B1F3A] dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3">
                        هـ. إعدادات الملف
                    </h2>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-xl">
                        <label
                            className={`flex items-center gap-3 p-4 rounded-xl border cursor-pointer transition ${
                                form.data.file_format === 'pdf'
                                    ? 'border-[#0B1F3A] bg-slate-50 dark:bg-slate-800/80'
                                    : 'border-slate-200 dark:border-slate-700'
                            }`}
                        >
                            <input
                                type="radio"
                                name="file_format"
                                value="pdf"
                                checked={form.data.file_format === 'pdf'}
                                onChange={(e) => form.setData('file_format', e.target.value)}
                                className="accent-[#FF6A00]"
                            />
                            <FileText size={20} className="text-rose-600" />
                            <div>
                                <div className="text-sm font-bold text-slate-900 dark:text-white">PDF</div>
                                <div className="text-xs text-slate-600 dark:text-slate-400">مستند جاهز للطباعة والعرض</div>
                            </div>
                        </label>

                        <label
                            className={`flex items-center gap-3 p-4 rounded-xl border cursor-pointer transition ${
                                form.data.file_format === 'excel'
                                    ? 'border-[#0B1F3A] bg-slate-50 dark:bg-slate-800/80'
                                    : 'border-slate-200 dark:border-slate-700'
                            }`}
                        >
                            <input
                                type="radio"
                                name="file_format"
                                value="excel"
                                checked={form.data.file_format === 'excel'}
                                onChange={(e) => form.setData('file_format', e.target.value)}
                                className="accent-[#FF6A00]"
                            />
                            <FileSpreadsheet size={20} className="text-emerald-600" />
                            <div>
                                <div className="text-sm font-bold text-slate-900 dark:text-white">Excel</div>
                                <div className="text-xs text-slate-600 dark:text-slate-400">جدول بيانات قابل للتحليل</div>
                            </div>
                        </label>
                    </div>
                </section>

                {/* Actions */}
                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Link
                        href="/email-reports/scheduled"
                        className="inline-flex items-center justify-center h-10 px-5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition"
                    >
                        إلغاء
                    </Link>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="inline-flex items-center justify-center gap-2 h-10 px-6 rounded-xl bg-[#FF6A00] hover:bg-[#e55f00] text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-60"
                    >
                        <Save size={16} />
                        <span>{form.processing ? 'جاري الحفظ...' : 'حفظ التقرير'}</span>
                    </button>
                </div>
            </form>
        </AppLayout>
    );
}
