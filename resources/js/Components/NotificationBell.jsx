import React, { useState, useEffect, useRef } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import {
    Bell,
    Volume2,
    VolumeX,
    Check,
    CheckCheck,
    ShoppingCart,
    ShoppingBag,
    AlertTriangle,
    FileCheck,
    ShieldAlert,
    Contact,
    ArrowLeftRight,
    Info,
    ExternalLink,
} from 'lucide-react';
import {
    bindAudioUnlock,
    playGentleNotificationSound,
    shouldTriggerNotificationSound,
} from '@/utils/notificationSound';

function getNotificationIcon(item) {
    const iconName = item?.icon;
    const type = item?.type;

    if (iconName === 'ShoppingCart') return ShoppingCart;
    if (iconName === 'ShoppingBag') return ShoppingBag;
    if (iconName === 'AlertTriangle' || type === 'warning') return AlertTriangle;
    if (iconName === 'FileCheck' || iconName === 'FileWarning') return FileCheck;
    if (iconName === 'ShieldAlert' || type === 'danger') return ShieldAlert;
    if (iconName === 'Contact') return Contact;
    if (iconName === 'ArrowLeftRight') return ArrowLeftRight;
    return Info;
}

function getTypeStyle(type) {
    switch (type) {
        case 'success':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'warning':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'danger':
            return 'bg-red-50 text-red-700 border-red-200';
        case 'info':
        default:
            return 'bg-blue-50 text-[#1E6CB6] border-blue-200';
    }
}

export default function NotificationBell() {
    const { props } = usePage();
    const initial = props?.notifications;

    if (!initial) {
        return null;
    }

    const [open, setOpen] = useState(false);
    const [unreadCount, setUnreadCount] = useState(initial.unread_count ?? 0);
    const [items, setItems] = useState(initial.latest ?? []);
    const [preferences, setPreferences] = useState(
        initial.preferences ?? {
            sound_enabled: true,
            sound_volume: 25,
            sound_tone: 'chime',
            is_muted: false,
        }
    );

    const dropdownRef = useRef(null);
    const seenIdsRef = useRef(new Set((initial.latest ?? []).map((n) => n.id)));
    const lastPlayedAtRef = useRef(0);

    // تهيئة مستمع فتح الصوت بالمتصفح عند أول تفاعل للمستخدم
    useEffect(() => {
        bindAudioUnlock();
    }, []);

    // مزامنة الحالة عند تنقل Inertia دون إصدار صوت للإشعارات القديمة
    useEffect(() => {
        if (!props?.notifications) return;
        const incoming = props.notifications.latest ?? [];
        setUnreadCount(props.notifications.unread_count ?? 0);
        setItems(incoming);
        if (props.notifications.preferences) {
            setPreferences(props.notifications.preferences);
        }
        incoming.forEach((n) => seenIdsRef.current.add(n.id));
    }, [props?.notifications]);

    // إغلاق القائمة عند النقر خارجها
    useEffect(() => {
        const handleOutside = (e) => {
            if (dropdownRef.current && !dropdownRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    // التوصيل اللحظي عبر Polling هادئ كل 15 ثانية
    useEffect(() => {
        const pollFeed = async () => {
            if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
                return;
            }
            try {
                const { data } = await axios.get('/notifications/feed');
                const incoming = data?.latest ?? [];
                const prefs = data?.preferences ?? preferences;

                if (
                    shouldTriggerNotificationSound({
                        incomingNotifications: incoming,
                        seenIds: seenIdsRef.current,
                        preferences: prefs,
                        lastPlayedAt: lastPlayedAtRef.current,
                    })
                ) {
                    const played = playGentleNotificationSound({
                        tone: prefs.sound_tone,
                        volume: prefs.sound_volume,
                    });
                    if (played) {
                        lastPlayedAtRef.current = Date.now();
                    }
                }

                incoming.forEach((n) => seenIdsRef.current.add(n.id));
                setUnreadCount(data?.unread_count ?? 0);
                setItems(incoming);
                if (data?.preferences) {
                    setPreferences(data.preferences);
                }
            } catch {
                // تجاهل أخطاء الشبكة المؤقتة بصمت
            }
        };

        const timer = setInterval(pollFeed, 15000);
        return () => clearInterval(timer);
    }, [preferences.sound_enabled, preferences.sound_volume, preferences.sound_tone, preferences.is_muted]);

    const handleMarkAsRead = async (item, e) => {
        if (e) e.stopPropagation();
        if (item.is_read) return;

        try {
            const { data } = await axios.post(`/notifications/${item.id}/read`);
            setItems((prev) => prev.map((n) => (n.id === item.id ? { ...n, is_read: true } : n)));
            setUnreadCount(data?.unread_count ?? Math.max(0, unreadCount - 1));
        } catch {
            // ignore
        }
    };

    const handleMarkAllRead = async () => {
        try {
            await axios.post('/notifications/read-all');
            setItems((prev) => prev.map((n) => ({ ...n, is_read: true })));
            setUnreadCount(0);
        } catch {
            // ignore
        }
    };

    const handleToggleMute = async () => {
        const nextMuted = !preferences.is_muted;
        setPreferences((prev) => ({ ...prev, is_muted: nextMuted }));
        try {
            await axios.put('/notifications/preferences', {
                sound_enabled: preferences.sound_enabled,
                sound_volume: preferences.sound_volume,
                sound_tone: preferences.sound_tone,
                is_muted: nextMuted,
            });
        } catch {
            setPreferences((prev) => ({ ...prev, is_muted: !nextMuted }));
        }
    };

    const handleNavigateItem = async (item) => {
        if (!item.is_read) {
            await handleMarkAsRead(item);
        }
        setOpen(false);
        if (item.action_url) {
            router.visit(item.action_url);
        }
    };

    const isMutedOrDisabled = preferences.is_muted || !preferences.sound_enabled;

    return (
        <div className="flex items-center gap-1.5" ref={dropdownRef}>
            {/* زر كتم الصوت في الشريط العلوي */}
            <button
                type="button"
                onClick={handleToggleMute}
                title={isMutedOrDisabled ? 'تفعيل صوت الإشعارات' : 'كتم صوت الإشعارات'}
                aria-label={isMutedOrDisabled ? 'تفعيل صوت الإشعارات' : 'كتم صوت الإشعارات'}
                className={`p-2 rounded-xl border transition cursor-pointer ${
                    isMutedOrDisabled
                        ? 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200'
                        : 'bg-blue-50/70 text-[#1E6CB6] border-blue-200 hover:bg-blue-100/70'
                }`}
            >
                {isMutedOrDisabled ? <VolumeX size={17} /> : <Volume2 size={17} />}
            </button>

            {/* جرس الإشعارات */}
            <div className="relative">
                <button
                    type="button"
                    onClick={() => setOpen((v) => !v)}
                    title="مركز الإشعارات"
                    aria-label="مركز الإشعارات"
                    className="relative p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition cursor-pointer"
                >
                    <Bell size={18} />
                    {unreadCount > 0 && (
                        <span className="absolute -top-1.5 -left-1.5 min-w-[20px] h-5 px-1 rounded-full bg-[#F97316] text-white text-[11px] font-extrabold flex items-center justify-center shadow-xs tabular-nums">
                            {unreadCount > 99 ? '99+' : unreadCount}
                        </span>
                    )}
                </button>

                {open && (
                    <div className="absolute left-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden">
                        {/* الرأس */}
                        <div className="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <h3 className="text-sm font-bold text-slate-900">مركز الإشعارات</h3>
                                {unreadCount > 0 && (
                                    <span className="px-2 py-0.5 rounded-full bg-[#F97316]/15 text-[#C2410C] text-xs font-bold tabular-nums">
                                        {unreadCount} جديد
                                    </span>
                                )}
                            </div>
                            {unreadCount > 0 && (
                                <button
                                    type="button"
                                    onClick={handleMarkAllRead}
                                    className="inline-flex items-center gap-1 text-xs font-bold text-[#1E6CB6] hover:underline cursor-pointer"
                                >
                                    <CheckCheck size={14} />
                                    <span>تحديد الكل كمقروء</span>
                                </button>
                            )}
                        </div>

                        {/* القائمة */}
                        <div className="max-h-96 overflow-y-auto divide-y divide-slate-100">
                            {items.length === 0 ? (
                                <div className="py-10 px-4 text-center text-slate-500">
                                    <Bell size={28} className="mx-auto text-slate-300 mb-2" />
                                    <p className="text-sm font-bold text-slate-700">لا توجد إشعارات حالياً</p>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        ستظهر هنا تنبيهات المبيعات والمخزون والحسابات فور حدوثها.
                                    </p>
                                </div>
                            ) : (
                                items.map((item) => {
                                    const IconComp = getNotificationIcon(item);
                                    const typeCls = getTypeStyle(item.type);

                                    return (
                                        <div
                                            key={item.id}
                                            onClick={() => handleNavigateItem(item)}
                                            className={`p-3.5 flex items-start gap-3 transition ${
                                                item.action_url ? 'cursor-pointer' : ''
                                            } ${
                                                !item.is_read
                                                    ? 'bg-blue-50/45 hover:bg-blue-50/80'
                                                    : 'bg-white hover:bg-slate-50'
                                            }`}
                                        >
                                            <div className={`p-2 rounded-xl border shrink-0 ${typeCls}`}>
                                                <IconComp size={16} />
                                            </div>
                                            <div className="flex-1 min-w-0">
                                                <div className="flex items-start justify-between gap-2">
                                                    <p className="text-xs font-bold text-slate-900 leading-snug">
                                                        {!item.is_read && (
                                                            <span className="inline-block w-2 h-2 rounded-full bg-[#F97316] ml-1.5 align-middle" />
                                                        )}
                                                        {item.title}
                                                    </p>
                                                    {!item.is_read && (
                                                        <button
                                                            type="button"
                                                            onClick={(e) => handleMarkAsRead(item, e)}
                                                            title="تحديد كمقروء"
                                                            className="p-1 rounded-lg text-[#1E6CB6] hover:bg-blue-100 shrink-0 cursor-pointer"
                                                        >
                                                            <Check size={14} />
                                                        </button>
                                                    )}
                                                </div>
                                                {item.message && (
                                                    <p className="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                                                        {item.message}
                                                    </p>
                                                )}
                                                <div className="flex items-center justify-between mt-1.5 text-[11px] text-slate-400">
                                                    <span>{item.created_at_human || ''}</span>
                                                    {item.action_url && (
                                                        <span className="inline-flex items-center gap-1 text-[#1E6CB6] font-bold">
                                                            <span>عرض المستند</span>
                                                            <ExternalLink size={11} />
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>

                        {/* التذييل */}
                        <div className="p-2.5 bg-slate-50 dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex items-center gap-2">
                            <Link
                                href="/notifications"
                                onClick={() => setOpen(false)}
                                className="flex-1 text-center py-2 rounded-xl text-xs font-bold text-white transition"
                                style={{ background: 'var(--color-action)' }}
                            >
                                عرض جميع الإشعارات
                            </Link>
                            <Link
                                href="/notifications/settings"
                                onClick={() => setOpen(false)}
                                className="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                            >
                                الإعدادات
                            </Link>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
