import React from 'react';
import { Link } from '@inertiajs/react';

/**
 * PageHeader — رأس صفحة المبيعات (ADR-45: Tokens فقط)
 * @param {string} title - عنوان الصفحة
 * @param {string} icon - مكوّن الأيقونة (Lucide)
 * @param {string} breadcrumb - المسار الفرعي النصي
 * @param {string} homeHref - رابط الرئيسية
 * @param {React.ReactNode} actions - أزرار العمليات في اليمين
 */
export default function PageHeader({ title, icon: Icon, breadcrumb, homeHref = '/', actions }) {
    return (
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                    <Link
                        href={homeHref}
                        className="transition"
                        style={{ color: 'var(--color-action)' }}
                        onMouseEnter={e => (e.currentTarget.style.color = 'var(--color-action-hover)')}
                        onMouseLeave={e => (e.currentTarget.style.color = 'var(--color-action)')}
                    >
                        الرئيسية
                    </Link>
                    <span>/</span>
                    <span className="text-slate-800 font-bold">{breadcrumb}</span>
                </div>
                <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                    {Icon && (
                        <Icon
                            className="w-6 h-6"
                            style={{ color: 'var(--color-action)' }}
                        />
                    )}
                    <span>{title}</span>
                </h1>
            </div>
            {actions && (
                <div className="flex items-center gap-2.5 flex-wrap">
                    {actions}
                </div>
            )}
        </div>
    );
}

