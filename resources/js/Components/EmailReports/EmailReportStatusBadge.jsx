import React from 'react';
import { CheckCircle2, XCircle, Loader2, Clock, PauseCircle, PlayCircle } from 'lucide-react';

const DELIVERY_STATUS_MAP = {
    sent: {
        label: 'تم الإرسال',
        classes: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
        icon: CheckCircle2,
    },
    failed: {
        label: 'فشل الإرسال',
        classes: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
        icon: XCircle,
    },
    processing: {
        label: 'قيد المعالجة',
        classes: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
        icon: Loader2,
        spin: true,
    },
    not_sent: {
        label: 'لم يتم الإرسال',
        classes: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        icon: Clock,
    },
};

const SCHEDULE_STATUS_MAP = {
    active: {
        label: 'مفعّل',
        classes: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
        icon: PlayCircle,
    },
    paused: {
        label: 'متوقف',
        classes: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        icon: PauseCircle,
    },
};

export function DeliveryStatusBadge({ status }) {
    const cfg = DELIVERY_STATUS_MAP[status] || DELIVERY_STATUS_MAP.not_sent;
    const Icon = cfg.icon;
    return (
        <span className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold whitespace-nowrap ${cfg.classes}`}>
            <Icon size={13} className={cfg.spin ? 'animate-spin' : ''} />
            <span>{cfg.label}</span>
        </span>
    );
}

export function ScheduleStatusBadge({ status }) {
    const cfg = SCHEDULE_STATUS_MAP[status] || SCHEDULE_STATUS_MAP.paused;
    const Icon = cfg.icon;
    return (
        <span className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold whitespace-nowrap ${cfg.classes}`}>
            <Icon size={13} />
            <span>{cfg.label}</span>
        </span>
    );
}
