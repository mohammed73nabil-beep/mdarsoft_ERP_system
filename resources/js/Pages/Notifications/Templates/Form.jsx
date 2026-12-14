import React, { useMemo, useRef, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import NotificationsTabs from '@/Components/Notifications/NotificationsTabs';
import {
    BellRing,
    Mail,
    MessageSquare,
    MessageCircle,
    Tag,
    Sparkles,
    AlertTriangle,
    ArrowRight,
    Save,
} from 'lucide-react';

const CHANNEL_META = {
    whatsapp: {
        label: 'WhatsApp',
        arLabel: 'واتساب',
        icon: MessageCircle,
    },
    sms: {
        label: 'SMS',
        arLabel: 'رسالة نصية SMS',
        icon: MessageSquare,
    },
    email: {
        label: 'Email',
        arLabel: 'بريد إلكتروني',
        icon: Mail,
    },
};

function extractPlaceholders(text) {
    if (!text) return [];
    const matches = [...text.matchAll(/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/g)];
    return [...new Set(matches.map((m) => m[1]))];
}

function renderSampleText(text, variablesMap) {
    if (!text) return '';
    return text.replace(/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/g, (full, key) => {
        if (variablesMap && variablesMap[key] && variablesMap[key].sample !== undefined) {
            return variablesMap[key].sample;
        }
        return full;
    });
}

export default function NotificationTemplateForm({ template = null, events = {} }) {
    const isEdit = Boolean(template?.id);
    const eventList = useMemo(() => Object.values(events), [events]);
    const defaultEventKey = eventList[0]?.key || 'sale_order.created';

    const form = useForm({
        name: template?.name || '',
        event: template?.event || defaultEventKey,
        channel: template?.channel || 'whatsapp',
        subject: template?.subject || '',
        body: template?.body || '',
        is_active: template ? Boolean(template.is_active) : true,
    });

    const [focusedField, setFocusedField] = useState('body');
    const bodyRef = useRef(null);
    const subjectRef = useRef(null);

    const currentEventMeta = events[form.data.event] || eventList[0] || { variables: {} };
    const availableVariables = currentEventMeta.variables || {};
    const availableVarKeys = Object.keys(availableVariables);

    const unsupportedVars = useMemo(() => {
        const used = [
            ...extractPlaceholders(form.data.channel === 'email' ? form.data.subject : ''),
            ...extractPlaceholders(form.data.body),
        ];
        return [...new Set(used)].filter((v) => !availableVarKeys.includes(v));
    }, [form.data.subject, form.data.body, form.data.channel, availableVarKeys]);

    const previewSubject = useMemo(
        () => (form.data.channel === 'email' ? renderSampleText(form.data.subject, availableVariables) : ''),
        [form.data.channel, form.data.subject, availableVariables]
    );

    const previewBody = useMemo(
        () => renderSampleText(form.data.body, availableVariables),
        [form.data.body, availableVariables]
    );

    const insertVariable = (varKey) => {
        const token = `{{${varKey}}}`;
        const targetField = focusedField === 'subject' && form.data.channel === 'email' ? 'subject' : 'body';
        const el = targetField === 'subject' ? subjectRef.current : bodyRef.current;
        const currentVal = form.data[targetField] || '';

        if (el && typeof el.selectionStart === 'number') {
            const start = el.selectionStart;
            const end = el.selectionEnd;
            const nextVal = currentVal.slice(0, start) + token + currentVal.slice(end);
            form.setData(targetField, nextVal);
            requestAnimationFrame(() => {
                el.focus();
                el.setSelectionRange(start + token.length, start + token.length);
            });
        } else {
            form.setData(targetField, currentVal + (currentVal ? ' ' : '') + token);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (unsupportedVars.length > 0) return;

        if (isEdit) {
            form.put(`/notifications/templates/${template.id}`);
        } else {
            form.post('/notifications/templates');
        }
    };

    const smsSegments = Math.max(1, Math.ceil((previewBody.length || 1) / 70));

    return (
        <AppLayout title={isEdit ? `تعديل نموذج: ${template.name}` : 'إضافة نموذج إشعار جديد'}>
            <Head title={isEdit ? `تعديل نموذج: ${template.name}` : 'إضافة نموذج إشعار جديد'} />

            <PageHeader
                title={isEdit ? `تعديل نموذج: ${template.name}` : 'إضافة نموذج إشعار جديد'}
                icon={BellRing}
                breadcrumb={isEdit ? 'تعديل نموذج' : 'نموذج جديد'}
                actions={
                    <Link
                        href="/notifications/templates"
                        className="inline-flex items-center gap-2 h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-sm font-bold transition"
                    >
                        <ArrowRight size={16} />
                        <span>العودة للنماذج</span>
                    </Link>
                }
            />

            <NotificationsTabs active="templates" />

            <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {/* العمود الرئيسي: بيانات النموذج والمحرر */}
                <div className="lg:col-span-7 space-y-5">
                    {/* القسم 1: معلومات النموذج */}
                    <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs space-y-4">
                        <div className="border-b border-slate-100 dark:border-slate-800 pb-3">
                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">معلومات النموذج الأساسية</h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                حدد اسم النموذج والحدث المرتبط وقناة الإرسال المناسبة.
                            </p>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                اسم النموذج <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                placeholder="مثال: إشعار إصدار فاتورة مبيعات للعميل"
                                className="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                            />
                            {form.errors.name && <p className="mt-1 text-xs text-red-600 font-semibold">{form.errors.name}</p>}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                    الحدث المرتبط <span className="text-red-500">*</span>
                                </label>
                                <select
                                    value={form.data.event}
                                    onChange={(e) => form.setData('event', e.target.value)}
                                    className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                                >
                                    {eventList.map((ev) => (
                                        <option key={ev.key} value={ev.key}>
                                            {ev.label} — {ev.department_label}
                                        </option>
                                    ))}
                                </select>
                                {form.errors.event && <p className="mt-1 text-xs text-red-600 font-semibold">{form.errors.event}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                    قناة الإرسال <span className="text-red-500">*</span>
                                </label>
                                <div className="grid grid-cols-3 gap-2">
                                    {Object.entries(CHANNEL_META).map(([chKey, chMeta]) => {
                                        const ChIcon = chMeta.icon;
                                        const active = form.data.channel === chKey;
                                        return (
                                            <button
                                                key={chKey}
                                                type="button"
                                                onClick={() => form.setData('channel', chKey)}
                                                className={`h-10 flex items-center justify-center gap-1.5 px-2 rounded-xl border text-xs font-bold transition cursor-pointer ${
                                                    active
                                                        ? 'bg-[#1E6CB6] text-white border-[#1E6CB6] shadow-xs'
                                                        : 'bg-white dark:bg-slate-950 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'
                                                }`}
                                            >
                                                <ChIcon size={14} />
                                                <span>{chMeta.label}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                                {form.errors.channel && <p className="mt-1 text-xs text-red-600 font-semibold">{form.errors.channel}</p>}
                            </div>
                        </div>

                        <label className="inline-flex items-center gap-2.5 cursor-pointer select-none pt-1">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="w-4 h-4 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                            <span className="text-sm font-bold text-slate-700 dark:text-slate-200">
                                تفعيل النموذج واستخدامه في إشعارات الحدث
                            </span>
                        </label>
                    </div>

                    {/* القسم 2: محرر الرسالة والمتغيرات */}
                    <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs space-y-4">
                        <div className="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center justify-between gap-2">
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">محرر محتوى الرسالة</h2>
                                <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    اكتب نص الإشعار وأدرج المتغيرات الديناميكية عند موضع المؤشر.
                                </p>
                            </div>
                            <span className="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold tabular-nums">
                                {form.data.body.length} حرف
                                {form.data.channel === 'sms' && ` • ${smsSegments} رسالة SMS`}
                            </span>
                        </div>

                        {form.data.channel === 'email' ? (
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                    عنوان الرسالة (Subject) <span className="text-red-500">*</span>
                                </label>
                                <input
                                    ref={subjectRef}
                                    type="text"
                                    value={form.data.subject}
                                    onFocus={() => setFocusedField('subject')}
                                    onChange={(e) => form.setData('subject', e.target.value)}
                                    placeholder="مثال: فاتورتك رقم {{invoice_number}} من {{company_name}}"
                                    className="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                                />
                                {form.errors.subject && <p className="mt-1 text-xs text-red-600 font-semibold">{form.errors.subject}</p>}
                            </div>
                        ) : (
                            <div className="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300">
                                قناة <span className="font-bold">{CHANNEL_META[form.data.channel]?.label}</span> ترسل نص الرسالة مباشرة دون عنوان بريد إلكتروني.
                            </div>
                        )}

                        {/* شريط المتغيرات المتاحة */}
                        <div className="bg-slate-50 dark:bg-slate-950/60 rounded-xl border border-slate-200 dark:border-slate-800 p-3.5">
                            <div className="flex items-center gap-2 mb-2">
                                <Tag size={14} className="text-[#1E6CB6]" />
                                <span className="text-xs font-bold text-slate-800 dark:text-slate-200">
                                    المتغيرات المتاحة لحدث «{currentEventMeta.label}» (اضغط للإدراج):
                                </span>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {Object.entries(availableVariables).map(([varKey, meta]) => (
                                    <button
                                        key={varKey}
                                        type="button"
                                        onClick={() => insertVariable(varKey)}
                                        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-[#1E6CB6] hover:bg-blue-50/50 dark:hover:bg-blue-950/30 transition text-xs cursor-pointer"
                                    >
                                        <span className="font-bold text-[#1E6CB6] font-mono" dir="ltr">
                                            {`{{${varKey}}}`}
                                        </span>
                                        <span className="text-slate-500 dark:text-slate-400">({meta.label})</span>
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                نص الرسالة <span className="text-red-500">*</span>
                            </label>
                            <textarea
                                ref={bodyRef}
                                rows={8}
                                value={form.data.body}
                                onFocus={() => setFocusedField('body')}
                                onChange={(e) => form.setData('body', e.target.value)}
                                placeholder="اكتب نص الإشعار هنا..."
                                className="w-full p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm leading-relaxed focus:outline-none focus:border-[#1E6CB6]"
                            />
                            {form.errors.body && <p className="mt-1 text-xs text-red-600 font-semibold">{form.errors.body}</p>}
                        </div>

                        {unsupportedVars.length > 0 && (
                            <div className="flex items-start gap-2.5 p-3.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-300 text-xs">
                                <AlertTriangle size={16} className="text-red-600 shrink-0 mt-0.5" />
                                <div>
                                    <p className="font-bold">تم رصد متغيرات غير مدعومة لهذا الحدث:</p>
                                    <p className="mt-1 font-mono" dir="ltr">
                                        {unsupportedVars.map((v) => `{{${v}}}`).join(' , ')}
                                    </p>
                                </div>
                            </div>
                        )}

                        <div className="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <Link
                                href="/notifications/templates"
                                className="inline-flex items-center justify-center h-10 px-5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                            >
                                إلغاء
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing || unsupportedVars.length > 0}
                                className="inline-flex items-center gap-2 h-10 px-6 rounded-xl text-white text-sm font-bold disabled:opacity-50 cursor-pointer shadow-xs transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Save size={16} />
                                <span>{form.processing ? 'جاري الحفظ...' : isEdit ? 'حفظ التعديلات' : 'حفظ النموذج'}</span>
                            </button>
                        </div>
                    </div>
                </div>

                {/* العمود الجانبي: المعاينة الحية كما ستظهر للمستلم */}
                <div className="lg:col-span-5 lg:sticky lg:top-20 space-y-4">
                    <div className="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs">
                        <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-4">
                            <div className="flex items-center gap-2">
                                <Sparkles size={16} className="text-[#F97316]" />
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">معاينة حية للمستلم</h2>
                            </div>
                            <span className="px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">
                                {CHANNEL_META[form.data.channel]?.label}
                            </span>
                        </div>

                        {form.data.channel === 'email' && (
                            <div className="bg-white dark:bg-slate-950 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-2xs">
                                <div className="px-4 py-3 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 space-y-1">
                                    <div className="text-[11px] text-slate-500">الموضوع:</div>
                                    <div className="text-sm font-bold text-slate-900 dark:text-white">
                                        {previewSubject || '— بدون عنوان —'}
                                    </div>
                                </div>
                                <div className="p-4 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-wrap leading-relaxed min-h-[160px]">
                                    {previewBody || 'سيظهر نص رسالة البريد الإلكتروني هنا...'}
                                </div>
                            </div>
                        )}

                        {form.data.channel === 'whatsapp' && (
                            <div className="bg-[#EFEAE2] dark:bg-slate-800 rounded-2xl p-4 border border-slate-200 dark:border-slate-700">
                                <div className="bg-[#D9FDD3] dark:bg-emerald-900/70 rounded-2xl rounded-tr-none p-3.5 shadow-2xs text-sm text-slate-800 dark:text-slate-100 whitespace-pre-wrap leading-relaxed min-h-[140px]">
                                    {previewBody || 'ستظهر معاينة رسالة واتساب هنا...'}
                                    <div className="text-left text-[11px] text-slate-500 dark:text-slate-300 mt-2">
                                        12:00 م ✓✓
                                    </div>
                                </div>
                            </div>
                        )}

                        {form.data.channel === 'sms' && (
                            <div className="bg-slate-50 dark:bg-slate-950 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 space-y-3">
                                <div className="bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-900 rounded-2xl p-3.5 text-sm text-slate-800 dark:text-slate-100 whitespace-pre-wrap leading-relaxed min-h-[130px]">
                                    {previewBody || 'ستظهر معاينة الرسالة النصية SMS هنا...'}
                                </div>
                                <div className="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                                    <span>طول النص بعد التعويض: {previewBody.length} حرف</span>
                                    <span>عدد الرسائل: {smsSegments}</span>
                                </div>
                            </div>
                        )}

                        <p className="text-xs text-slate-500 dark:text-slate-400 mt-3 leading-relaxed">
                            ملاحظة: تعرض هذه المعاينة بيانات افتراضية توضيحية؛ عند وقوع الحدث الفعلي يتم تعويض القيم من المستند مباشرة.
                        </p>
                    </div>
                </div>
            </form>
        </AppLayout>
    );
}
