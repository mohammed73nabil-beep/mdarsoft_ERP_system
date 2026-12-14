import React from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import NotificationsTabs from '@/Components/Notifications/NotificationsTabs';
import {
    Settings,
    Volume2,
    VolumeX,
    Play,
    Save,
    CheckCircle2,
    ShieldCheck,
} from 'lucide-react';
import { SOUND_TONES, playGentleNotificationSound } from '@/utils/notificationSound';

export default function NotificationsSettings({ preferences = {} }) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;

    const form = useForm({
        sound_enabled: preferences.sound_enabled ?? true,
        sound_volume: preferences.sound_volume ?? 25,
        sound_tone: preferences.sound_tone ?? 'chime',
        is_muted: preferences.is_muted ?? false,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        form.put('/notifications/preferences', { preserveScroll: true });
    };

    const isMutedOrDisabled = form.data.is_muted || !form.data.sound_enabled;

    return (
        <AppLayout title="إعدادات الإشعارات والصوت">
            <Head title="إعدادات الإشعارات والصوت" />

            <PageHeader
                title="إعدادات الإشعارات والصوت"
                icon={Settings}
                breadcrumb="إعدادات الإشعارات"
            />

            <NotificationsTabs active="settings" />

            {flashSuccess && (
                <div className="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-200 text-sm font-semibold">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flashSuccess}</span>
                </div>
            )}

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <form
                    onSubmit={handleSubmit}
                    className="lg:col-span-8 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-6 shadow-2xs space-y-6"
                >
                    <div className="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                        <div className="flex items-center gap-2.5">
                            <div
                                className={`p-2.5 rounded-xl border ${
                                    isMutedOrDisabled
                                        ? 'bg-slate-100 dark:bg-slate-800 text-slate-500 border-slate-200 dark:border-slate-700'
                                        : 'bg-blue-50 dark:bg-blue-950/50 text-[#1E6CB6] border-blue-200 dark:border-blue-900'
                                }`}
                            >
                                {isMutedOrDisabled ? <VolumeX size={19} /> : <Volume2 size={19} />}
                            </div>
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">التنبيه الصوتي الهادئ</h2>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    تحكم في نغمة ومستوى صوت الإشعارات الواردة لحسابك.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={() =>
                                playGentleNotificationSound({
                                    tone: form.data.sound_tone,
                                    volume: form.data.sound_volume,
                                })
                            }
                            className="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-bold transition cursor-pointer"
                        >
                            <Play size={14} className="text-[#1E6CB6]" />
                            <span>اختبار الصوت</span>
                        </button>
                    </div>

                    <div className="space-y-5">
                        <label className="flex items-center justify-between p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            <div>
                                <div className="text-sm font-bold text-slate-900 dark:text-white">تفعيل صوت الإشعارات</div>
                                <div className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    إصدار نغمة قصيرة وهادئة عند وصول إشعار جديد فعلياً.
                                </div>
                            </div>
                            <input
                                type="checkbox"
                                checked={form.data.sound_enabled}
                                onChange={(e) => form.setData('sound_enabled', e.target.checked)}
                                className="w-5 h-5 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                        </label>

                        <label className="flex items-center justify-between p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            <div>
                                <div className="text-sm font-bold text-slate-900 dark:text-white">كتم الصوت مؤقتاً</div>
                                <div className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    يمكنك أيضاً التبديل السريع من زر الصوت في الشريط العلوي.
                                </div>
                            </div>
                            <input
                                type="checkbox"
                                checked={form.data.is_muted}
                                onChange={(e) => form.setData('is_muted', e.target.checked)}
                                className="w-5 h-5 rounded border-slate-300 text-[#1E6CB6] focus:ring-[#1E6CB6]"
                            />
                        </label>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <div className="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">
                                    <span>مستوى الصوت (الافتراضي 25%)</span>
                                    <span className="tabular-nums text-[#1E6CB6]">{form.data.sound_volume}%</span>
                                </div>
                                <input
                                    type="range"
                                    min={0}
                                    max={100}
                                    value={form.data.sound_volume}
                                    onChange={(e) => form.setData('sound_volume', Number(e.target.value))}
                                    className="w-full accent-[#1E6CB6] cursor-pointer"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">
                                    النغمة الهادئة
                                </label>
                                <select
                                    value={form.data.sound_tone}
                                    onChange={(e) => form.setData('sound_tone', e.target.value)}
                                    className="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-white text-sm focus:outline-none focus:border-[#1E6CB6]"
                                >
                                    {SOUND_TONES.map((t) => (
                                        <option key={t.key} value={t.key}>
                                            {t.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center justify-end pt-4 border-t border-slate-100 dark:border-slate-800">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex items-center gap-2 h-10 px-6 rounded-xl text-white text-sm font-bold cursor-pointer disabled:opacity-50 shadow-xs"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Save size={16} />
                            <span>{form.processing ? 'جاري الحفظ...' : 'حفظ الإعدادات'}</span>
                        </button>
                    </div>
                </form>

                <div className="lg:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 shadow-2xs space-y-3">
                    <div className="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                        <ShieldCheck size={17} className="text-emerald-600" />
                        <span>ضوابط الراحة ومنع الإزعاج</span>
                    </div>
                    <ul className="space-y-2.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed list-disc pr-4">
                        <li>لا يصدر أي صوت عند تحميل الصفحة أو تصفح الإشعارات القديمة.</li>
                        <li>لا يتكرر الصوت عند إعادة جلب البيانات نفسها.</li>
                        <li>يتم تجميع الإشعارات المتقاربة زمنياً في نغمة واحدة هادئة.</li>
                        <li>تعتمد النغمات على محرك الصوت المحلي في المتصفح دون روابط خارجية.</li>
                    </ul>
                </div>
            </div>
        </AppLayout>
    );
}
