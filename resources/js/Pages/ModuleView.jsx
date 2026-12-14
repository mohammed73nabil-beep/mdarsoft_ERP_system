import React, { useMemo, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import { menuConfig, filterMenuByPermissions } from '../config/menu.config';
import { normalizePath } from '../utils/navigation';
import {
    BarChart3,
    ChevronLeft,
    FileText,
    FolderKanban,
    Layers,
    ListChecks,
    PlusCircle,
    Search,
    Sparkles,
} from 'lucide-react';

function getChildCardStyle(sub) {
    const href = (sub.href || '').toLowerCase();
    const label = sub.label || '';

    if (href.includes('/create') || label.includes('إضافة') || label.includes('أضف')) {
        return {
            Icon: PlusCircle,
            badgeClass: 'bg-emerald-50 text-emerald-600 border-emerald-200',
            tag: 'إجراء سريع',
        };
    }
    if (href.includes('/reports') || label.includes('تقرير') || label.includes('ملخص')) {
        return {
            Icon: BarChart3,
            badgeClass: 'bg-amber-50 text-amber-600 border-amber-200',
            tag: 'تقرير',
        };
    }
    return {
        Icon: FileText,
        badgeClass: 'bg-blue-50 text-[#1E6CB6] border-blue-200',
        tag: 'شاشة إدارة',
    };
}

export default function ModuleView({ title, href, keyName, category, description }) {
    const { url, props } = usePage();
    const currentPath = normalizePath(href || url);
    const [filterQuery, setFilterQuery] = useState('');

    const userPermissions = useMemo(() => {
        const user = props?.auth?.user;
        if (!user) return [];
        const isAdmin = Boolean(
            user?.roles?.includes('admin') || user?.roles?.includes('مدير النظام')
        );
        if (isAdmin) return null;
        return user?.permissions || props?.auth?.permissions || [];
    }, [props?.auth]);

    const permittedMenu = useMemo(
        () => filterMenuByPermissions(menuConfig, userPermissions),
        [userPermissions]
    );

    const activeModule = useMemo(() => {
        return (
            permittedMenu.find((m) => keyName && m.key === keyName) ||
            permittedMenu.find((m) => normalizePath(m.href) === currentPath) ||
            null
        );
    }, [permittedMenu, keyName, currentPath]);

    const children = activeModule?.children || [];
    const filteredChildren = useMemo(() => {
        const q = filterQuery.trim();
        if (!q) return children;
        return children.filter(
            (c) => c.label.includes(q) || (c.href && c.href.toLowerCase().includes(q.toLowerCase()))
        );
    }, [children, filterQuery]);

    const displayTitle = activeModule?.label || title;

    return (
        <AppLayout title={displayTitle}>
            <Head title={displayTitle} />

            <div className="space-y-5">
                {/* رأس بوابة الموديول */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div className="flex items-center gap-3.5">
                        <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#0B1F3A] to-[#1E6CB6] text-white flex items-center justify-center shadow-sm shrink-0">
                            <FolderKanban size={22} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2 flex-wrap">
                                <h1 className="text-xl font-black text-slate-900">{displayTitle}</h1>
                                {children.length > 0 && (
                                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-[#1E6CB6] border border-blue-200">
                                        <ListChecks size={13} />
                                        <span>{children.length} شاشة متاحة</span>
                                    </span>
                                )}
                            </div>
                            <p className="text-sm text-slate-500 mt-0.5">
                                {description || (children.length > 0
                                    ? `اختر الشاشة المطلوبة للانتقال المباشر داخل ${displayTitle}`
                                    : `إدارة قسم ${displayTitle}`)}
                            </p>
                        </div>
                    </div>

                    {children.length > 5 && (
                        <div className="relative w-full md:w-72">
                            <Search size={15} className="absolute right-3 top-2.5 text-slate-400" />
                            <input
                                type="text"
                                value={filterQuery}
                                onChange={(e) => setFilterQuery(e.target.value)}
                                placeholder={`بحث في شاشات ${displayTitle}...`}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#1E6CB6] focus:bg-white transition"
                            />
                        </div>
                    )}
                </div>

                {/* شبكة بطاقات الشاشات الفرعية */}
                {children.length > 0 ? (
                    filteredChildren.length > 0 ? (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                            {filteredChildren.map((sub) => {
                                const { Icon, badgeClass, tag } = getChildCardStyle(sub);
                                return (
                                    <Link
                                        key={sub.key}
                                        href={sub.href}
                                        className="group bg-white border border-slate-200/90 hover:border-[#1E6CB6]/60 rounded-2xl p-4 shadow-2xs hover:shadow-md transition-all duration-200 flex flex-col justify-between gap-3"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className={`w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-transform group-hover:scale-105 ${badgeClass}`}>
                                                <Icon size={19} />
                                            </div>
                                            <span className="text-[11px] font-bold text-slate-400 bg-slate-50 border border-slate-200/70 px-2 py-0.5 rounded-md">
                                                {tag}
                                            </span>
                                        </div>

                                        <div className="flex items-center justify-between gap-2 pt-1">
                                            <h2 className="text-sm font-bold text-slate-800 group-hover:text-[#1E6CB6] transition line-clamp-1">
                                                {sub.label}
                                            </h2>
                                            <ChevronLeft
                                                size={16}
                                                className="text-slate-400 group-hover:text-[#1E6CB6] group-hover:-translate-x-0.5 transition shrink-0"
                                            />
                                        </div>
                                    </Link>
                                );
                            })}
                        </div>
                    ) : (
                        <div className="bg-white border border-slate-200 rounded-2xl p-10 text-center">
                            <p className="text-sm font-bold text-slate-600">لا توجد شاشات مطابقة لبحثك "{filterQuery}"</p>
                        </div>
                    )
                ) : (
                    /* للمسارات الفردية التي لا تملك قوائم فرعية بعد */
                    <div className="bg-white border border-slate-200 rounded-2xl p-8 text-center shadow-2xs">
                        <div className="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-100 text-[#1E6CB6] flex items-center justify-center mx-auto mb-4">
                            <Layers size={26} />
                        </div>
                        <h3 className="text-base font-bold text-slate-900 mb-1.5">{displayTitle}</h3>
                        <p className="text-sm text-slate-500 max-w-md mx-auto mb-5">
                            {category ? `قسم ${category} — ` : ''}هذه الشاشة قيد التجهيز والتفعيل. يمكنك الانتقال لأي قسم آخر من القائمة أو العودة للرئيسية.
                        </p>
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E6CB6] hover:bg-[#15528A] text-white font-bold text-xs shadow-xs transition"
                        >
                            <Sparkles size={15} />
                            <span>العودة للرئيسية</span>
                        </Link>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
