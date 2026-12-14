import React from 'react';
import { Link } from '@inertiajs/react';
import {
    Monitor,
    FilePlus2,
    ReceiptText,
    ShoppingBag,
    PackagePlus,
    Users,
    CalendarClock,
    Warehouse,
    BookOpen,
} from 'lucide-react';

const ICON_MAP = {
    pos: Monitor,
    sale_create: FilePlus2,
    sales_list: ReceiptText,
    purchase_create: ShoppingBag,
    product_create: PackagePlus,
    customers: Users,
    visits: CalendarClock,
    stock_summary: Warehouse,
    accounts_tree: BookOpen,
};

const TONE_MAP = {
    orange: { bg: '#FFF7ED', border: '#FDBA74', iconBg: '#FF6A00', iconColor: '#FFFFFF', text: '#9A3412' },
    blue: { bg: '#EFF6FF', border: '#BFDBFE', iconBg: '#1E6CB6', iconColor: '#FFFFFF', text: '#1E40AF' },
    slate: { bg: '#F8FAFC', border: '#E2E8F0', iconBg: '#0B1F3A', iconColor: '#FFFFFF', text: '#1E293B' },
    amber: { bg: '#FFFBEB', border: '#FDE68A', iconBg: '#D97706', iconColor: '#FFFFFF', text: '#92400E' },
    emerald: { bg: '#ECFDF5', border: '#A7F3D0', iconBg: '#059669', iconColor: '#FFFFFF', text: '#065F46' },
    cyan: { bg: '#ECFEFF', border: '#A5F3FC', iconBg: '#0891B2', iconColor: '#FFFFFF', text: '#155E75' },
    indigo: { bg: '#EEF2FF', border: '#C7D2FE', iconBg: '#4F46E5', iconColor: '#FFFFFF', text: '#3730A3' },
    teal: { bg: '#F0FDFA', border: '#99F6E4', iconBg: '#0D9488', iconColor: '#FFFFFF', text: '#115E59' },
    navy: { bg: '#F1F5F9', border: '#CBD5E1', iconBg: '#0B1F3A', iconColor: '#FFFFFF', text: '#0B1F3A' },
};

export default function QuickActionsStrip({ actions = [] }) {
    if (!actions || actions.length === 0) return null;

    return (
        <div className="mb-6" dir="rtl">
            <div className="flex items-center justify-between mb-3">
                <h3 className="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <span className="w-2.5 h-2.5 rounded-full bg-[#FF6A00]" />
                    <span>الوصول السريع للعمليات</span>
                </h3>
                <span className="text-sm font-semibold text-slate-500">{actions.length} اختصارات متاحة</span>
            </div>

            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-8 gap-3">
                {actions.map((item) => {
                    const Icon = ICON_MAP[item.key] || ReceiptText;
                    const tone = TONE_MAP[item.tone] || TONE_MAP.slate;
                    return (
                        <Link
                            key={item.key}
                            href={item.href}
                            className="group rounded-2xl p-3.5 bg-white border border-slate-200 hover:border-[#1E6CB6] hover:shadow-md transition-all flex items-center gap-3 shadow-2xs"
                        >
                            <div
                                className="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105 shadow-xs"
                                style={{ background: tone.iconBg, color: tone.iconColor }}
                            >
                                <Icon size={18} />
                            </div>
                            <span className="text-sm font-bold text-slate-800 group-hover:text-[#1E6CB6] leading-snug">
                                {item.label}
                            </span>
                        </Link>
                    );
                })}
            </div>
        </div>
    );
}
