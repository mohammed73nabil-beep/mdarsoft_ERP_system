import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    ChevronDown,
    ChevronLeft,
    Command,
    CornerUpRight,
    Home,
    Layers,
    Search,
    X,
} from 'lucide-react';
import {
    buildBreadcrumbs,
    flattenMenuRoutes,
    getHistoryTargets,
    markHistoryNavigation,
    normalizePath,
} from '../../utils/navigation';

/**
 * Header Back / Forward / Home / Quick-Jump buttons (RTL-aware).
 */
export function HeaderNavButtons({ currentUrl, onOpenPalette }) {
    const { canGoBack, canGoForward, backUrl, forwardUrl } = getHistoryTargets();
    const isHome = normalizePath(currentUrl) === '/';

    const handleBack = () => {
        if (!canGoBack || !backUrl) return;
        markHistoryNavigation('back');
        router.visit(backUrl);
    };

    const handleForward = () => {
        if (!canGoForward || !forwardUrl) return;
        markHistoryNavigation('forward');
        router.visit(forwardUrl);
    };

    useEffect(() => {
        const onKeyDown = (e) => {
            // Ctrl+K or Cmd+K -> Quick Route Jump
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                onOpenPalette?.();
                return;
            }
            // Ignore Alt shortcuts while typing in inputs
            const tag = document.activeElement?.tagName?.toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

            if (e.altKey && e.key === 'ArrowRight' && canGoBack && backUrl) {
                e.preventDefault();
                markHistoryNavigation('back');
                router.visit(backUrl);
            } else if (e.altKey && e.key === 'ArrowLeft' && canGoForward && forwardUrl) {
                e.preventDefault();
                markHistoryNavigation('forward');
                router.visit(forwardUrl);
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [canGoBack, canGoForward, backUrl, forwardUrl, onOpenPalette]);

    return (
        <div className="flex items-center gap-1 bg-slate-100/90 border border-slate-200/80 rounded-xl p-1">
            <button
                type="button"
                onClick={handleBack}
                disabled={!canGoBack}
                title="الصفحة السابقة (Alt + →)"
                aria-label="رجوع"
                className={`p-1.5 rounded-lg transition ${
                    canGoBack
                        ? 'text-slate-700 hover:bg-white hover:text-[#1E6CB6] hover:shadow-2xs cursor-pointer'
                        : 'text-slate-300 cursor-not-allowed'
                }`}
            >
                <ArrowRight size={16} />
            </button>

            <button
                type="button"
                onClick={handleForward}
                disabled={!canGoForward}
                title="الصفحة التالية (Alt + ←)"
                aria-label="تقدم"
                className={`p-1.5 rounded-lg transition ${
                    canGoForward
                        ? 'text-slate-700 hover:bg-white hover:text-[#1E6CB6] hover:shadow-2xs cursor-pointer'
                        : 'text-slate-300 cursor-not-allowed'
                }`}
            >
                <ArrowLeft size={16} />
            </button>

            <Link
                href="/"
                title="الرئيسية"
                aria-label="الرئيسية"
                className={`p-1.5 rounded-lg transition ${
                    isHome
                        ? 'bg-[#1E6CB6] text-white shadow-2xs'
                        : 'text-slate-700 hover:bg-white hover:text-[#1E6CB6] hover:shadow-2xs'
                }`}
            >
                <Home size={16} />
            </Link>

            <div className="w-px h-4 bg-slate-200 mx-0.5 hidden sm:block" />

            <button
                type="button"
                onClick={onOpenPalette}
                title="الانتقال السريع بين المسارات (Ctrl + K)"
                className="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 hover:bg-white hover:text-[#1E6CB6] hover:shadow-2xs transition cursor-pointer"
            >
                <Search size={13} />
                <span>انتقال سريع</span>
                <kbd className="hidden xl:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-mono bg-slate-200/70 text-slate-600 rounded">
                    Ctrl+K
                </kbd>
            </button>
        </div>
    );
}

/**
 * Smart Breadcrumb + Sibling Route Switcher bar inside <main>.
 */
export function RouteBreadcrumbBar({ menuItems, currentUrl, pageTitle, activeParent, activeChild }) {
    const currentPath = normalizePath(currentUrl);
    const [siblingsOpen, setSiblingsOpen] = useState(false);
    const [menuPos, setMenuPos] = useState({ top: 0, left: 0 });
    const dropdownRef = useRef(null);
    const buttonRef = useRef(null);
    const portalMenuRef = useRef(null);

    const updateMenuPosition = () => {
        if (!buttonRef.current) return;
        const rect = buttonRef.current.getBoundingClientRect();
        const menuWidth = 256; // w-64
        const left = Math.max(8, Math.min(rect.left, window.innerWidth - menuWidth - 8));
        const top = rect.bottom + 6;
        setMenuPos({ top, left });
    };

    useEffect(() => {
        const handleOutside = (e) => {
            const inButton = dropdownRef.current && dropdownRef.current.contains(e.target);
            const inPortal = portalMenuRef.current && portalMenuRef.current.contains(e.target);
            if (!inButton && !inPortal) {
                setSiblingsOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    useEffect(() => {
        if (!siblingsOpen) return;
        updateMenuPosition();
        const handleReposition = () => updateMenuPosition();
        window.addEventListener('resize', handleReposition);
        window.addEventListener('scroll', handleReposition, true);
        return () => {
            window.removeEventListener('resize', handleReposition);
            window.removeEventListener('scroll', handleReposition, true);
        };
    }, [siblingsOpen]);

    // Close dropdown on route change
    useEffect(() => {
        setSiblingsOpen(false);
    }, [currentUrl]);

    const breadcrumbs = useMemo(
        () => buildBreadcrumbs(menuItems, currentUrl, pageTitle),
        [menuItems, currentUrl, pageTitle]
    );

    const { canGoBack, backUrl } = getHistoryTargets();

    // Hide on Dashboard root to keep home clean
    if (currentPath === '/') {
        return null;
    }

    const siblings = activeParent?.children || [];
    const parentFallbackUrl = breadcrumbs.length > 1
        ? breadcrumbs[breadcrumbs.length - 2].href
        : '/';

    const handleSmartBack = () => {
        if (canGoBack && backUrl && normalizePath(backUrl) !== currentPath) {
            markHistoryNavigation('back');
            router.visit(backUrl);
        } else {
            router.visit(parentFallbackUrl);
        }
    };

    return (
        <div className="relative z-30 mb-4 flex flex-wrap items-center justify-between gap-2 bg-white/85 backdrop-blur-xs border border-slate-200/90 rounded-xl px-3.5 py-2 shadow-2xs">
            {/* Breadcrumb Trail */}
            <nav aria-label="مسار التنقل" className="flex items-center flex-wrap gap-1.5 text-xs font-semibold text-slate-500">
                {breadcrumbs.map((crumb, idx) => (
                    <React.Fragment key={`${crumb.href}-${idx}`}>
                        {idx > 0 && <ChevronLeft size={14} className="text-slate-400 shrink-0" />}
                        {crumb.isCurrent ? (
                            <span className="text-slate-900 font-bold px-1.5 py-0.5 rounded-md bg-slate-100">
                                {crumb.label}
                            </span>
                        ) : (
                            <Link
                                href={crumb.href}
                                className="hover:text-[#1E6CB6] hover:bg-blue-50/70 px-1.5 py-0.5 rounded-md transition flex items-center gap-1"
                            >
                                {idx === 0 && <Home size={13} className="text-[#1E6CB6]" />}
                                <span>{crumb.label}</span>
                            </Link>
                        )}
                    </React.Fragment>
                ))}
            </nav>

            {/* Flexible Section Switcher & Smart Back */}
            <div className="flex items-center gap-2">
                {siblings.length > 1 && (
                    <div className="relative" ref={dropdownRef}>
                        <button
                            ref={buttonRef}
                            type="button"
                            onClick={() => setSiblingsOpen((v) => !v)}
                            className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 transition cursor-pointer"
                        >
                            <Layers size={13} className="text-[#1E6CB6]" />
                            <span className="hidden sm:inline">صفحات {activeParent.label}</span>
                            <span className="sm:hidden">التنقل</span>
                            <ChevronDown size={13} className={`transition-transform ${siblingsOpen ? 'rotate-180' : ''}`} />
                        </button>

                        {siblingsOpen && typeof document !== 'undefined' && createPortal(
                            <div
                                ref={portalMenuRef}
                                style={{ top: `${menuPos.top}px`, left: `${menuPos.left}px` }}
                                className="fixed w-64 max-h-80 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl py-1.5 z-[9999]"
                            >
                                <div className="px-3 py-1.5 text-[11px] font-bold text-slate-400 border-b border-slate-100">
                                    {activeParent.label}
                                </div>
                                {siblings.map((sub) => {
                                    const isCurrent = activeChild?.key === sub.key || normalizePath(sub.href) === currentPath;
                                    return (
                                        <Link
                                            key={sub.key}
                                            href={sub.href}
                                            onClick={() => setSiblingsOpen(false)}
                                            className={`flex items-center justify-between px-3 py-2 text-xs font-semibold transition ${
                                                isCurrent
                                                    ? 'bg-blue-50 text-[#1E6CB6] font-bold'
                                                    : 'text-slate-700 hover:bg-slate-50 hover:text-[#1E6CB6]'
                                            }`}
                                        >
                                            <span>{sub.label}</span>
                                            {isCurrent && <span className="w-1.5 h-1.5 rounded-full bg-[#1E6CB6]" />}
                                        </Link>
                                    );
                                })}
                            </div>,
                            document.body
                        )}
                    </div>
                )}

                <button
                    type="button"
                    onClick={handleSmartBack}
                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#1E6CB6] text-slate-700 hover:text-white text-xs font-bold transition cursor-pointer"
                    title="العودة للصفحة السابقة"
                >
                    <CornerUpRight size={13} />
                    <span>رجوع</span>
                </button>
            </div>
        </div>
    );
}

/**
 * Quick Route Jump Modal (Ctrl+K) for instant keyboard & mouse navigation.
 */
export function QuickRoutePalette({ isOpen, onClose, menuItems }) {
    const [query, setQuery] = useState('');
    const [selectedIndex, setSelectedIndex] = useState(0);
    const inputRef = useRef(null);

    const allRoutes = useMemo(() => flattenMenuRoutes(menuItems), [menuItems]);

    const results = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return allRoutes.slice(0, 20);
        return allRoutes
            .filter(
                (r) =>
                    r.label.toLowerCase().includes(q) ||
                    (r.parentLabel && r.parentLabel.toLowerCase().includes(q)) ||
                    r.href.toLowerCase().includes(q)
            )
            .slice(0, 25);
    }, [allRoutes, query]);

    useEffect(() => {
        if (isOpen) {
            setQuery('');
            setSelectedIndex(0);
            setTimeout(() => inputRef.current?.focus(), 20);
        }
    }, [isOpen]);

    useEffect(() => {
        setSelectedIndex(0);
    }, [query]);

    if (!isOpen) return null;

    const navigateTo = (href) => {
        onClose();
        router.visit(href);
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            onClose();
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            setSelectedIndex((i) => (results.length ? (i + 1) % results.length : 0));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setSelectedIndex((i) => (results.length ? (i - 1 + results.length) % results.length : 0));
        } else if (e.key === 'Enter' && results[selectedIndex]) {
            e.preventDefault();
            navigateTo(results[selectedIndex].href);
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-start justify-center pt-16 sm:pt-24 px-4">
            <div
                className="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                onClick={onClose}
            />
            <div className="relative w-full max-w-xl bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-10">
                <div className="flex items-center gap-3 px-4 py-3 border-b border-slate-200 bg-slate-50/70">
                    <Search size={18} className="text-[#1E6CB6] shrink-0" />
                    <input
                        ref={inputRef}
                        type="text"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        onKeyDown={handleKeyDown}
                        placeholder="ابحث عن صفحة أو مسار (مثال: مبيعات، مرتجع، مخزون، تقارير)..."
                        className="flex-1 bg-transparent text-sm font-semibold text-slate-800 placeholder-slate-400 focus:outline-none"
                    />
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition cursor-pointer"
                    >
                        <X size={16} />
                    </button>
                </div>

                <div className="max-h-80 overflow-y-auto py-2">
                    {results.length === 0 ? (
                        <div className="px-4 py-8 text-center text-sm text-slate-500">
                            لا توجد مسارات مطابقة لبحثك
                        </div>
                    ) : (
                        results.map((item, idx) => (
                            <button
                                key={`${item.key}-${item.href}`}
                                type="button"
                                onClick={() => navigateTo(item.href)}
                                onMouseEnter={() => setSelectedIndex(idx)}
                                className={`w-full flex items-center justify-between px-4 py-2.5 text-right transition cursor-pointer ${
                                    idx === selectedIndex
                                        ? 'bg-blue-50 text-[#1E6CB6]'
                                        : 'text-slate-700 hover:bg-slate-50'
                                }`}
                            >
                                <div className="flex items-center gap-2.5 min-w-0">
                                    <Command size={14} className={idx === selectedIndex ? 'text-[#1E6CB6]' : 'text-slate-400'} />
                                    <span className="text-sm font-bold truncate">{item.label}</span>
                                    {item.parentLabel && (
                                        <span className="text-xs text-slate-400 truncate">• {item.parentLabel}</span>
                                    )}
                                </div>
                                <code className="text-[11px] font-mono text-slate-400 shrink-0 mr-2" dir="ltr">
                                    {item.href}
                                </code>
                            </button>
                        ))
                    )}
                </div>

                <div className="px-4 py-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                    <span>استخدم ↑ ↓ للتنقل و Enter للفتح</span>
                    <span>Esc للإغلاق</span>
                </div>
            </div>
        </div>
    );
}
