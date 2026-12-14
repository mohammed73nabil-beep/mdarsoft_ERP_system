import React, { useState, useMemo, useLayoutEffect, useEffect, useRef } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    ShoppingCart,
    ShoppingBag,
    Warehouse,
    Users,
    Contact,
    Package,
    Factory,
    Wrench,
    Receipt,
    Target,
    ArrowDownRight,
    BookOpen,
    Calculator,
    FileSpreadsheet,
    BarChart3,
    HardHat,
    BellRing,
    Mail,
    Settings,
    Landmark,
    HeartHandshake,
    UserCheck,
    FolderKanban,
    ChevronDown,
    ChevronLeft,
    Search,
    Menu,
    FileDown,
    Plus,
    Monitor,
    Calendar,
    Building2,
} from 'lucide-react';
import { menuConfig, filterMenuByPermissions } from '../config/menu.config';
import NotificationBell from '../Components/NotificationBell';
import {
    HeaderNavButtons,
    RouteBreadcrumbBar,
    QuickRoutePalette,
} from '../Components/Navigation/NavigationControls';
import {
    getSavedSidebarOpen,
    saveSidebarOpen,
    getSavedOpenSubmenus,
    saveOpenSubmenus,
    getSidebarScrollTop,
    setSidebarScrollTop,
    getSidebarSearchCache,
    setSidebarSearchCache,
    matchMenuRoute,
    recordVisitedUrl,
    normalizePath,
} from '../utils/navigation';

// خريطة أيقونات Lucide
const iconMap = {
    LayoutDashboard,
    ShoppingCart,
    ShoppingBag,
    Warehouse,
    Users,
    Contact,
    Package,
    Factory,
    Wrench,
    Receipt,
    Target,
    ArrowDownRight,
    BookOpen,
    Calculator,
    FileSpreadsheet,
    BarChart3,
    HardHat,
    BellRing,
    Mail,
    Settings,
    Landmark,
    HeartHandshake,
    UserCheck,
    FolderKanban
};

export default function AppLayout({ children, title = 'نظام ERP المحاسبي' }) {
    const { url, props } = usePage();
    React.useEffect(() => {
        if (props?.csrf_token) {
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) meta.setAttribute('content', props.csrf_token);
        }
        if (typeof window !== 'undefined') {
            window.__ERP_BUSINESS__ = {
                ...(props?.company || {}),
                branch_name: props?.active_branch?.name || '',
            };
        }
    }, [props?.csrf_token, props?.company, props?.active_branch]);
    const [sidebarOpen, setSidebarOpen] = useState(() => getSavedSidebarOpen());
    const [mobileOpen, setMobileOpen] = useState(false);
    const [searchTerm, setSearchTerm] = useState(() => getSidebarSearchCache());
    const [openSubmenus, setOpenSubmenus] = useState(() => getSavedOpenSubmenus());
    const [quickAddOpen, setQuickAddOpen] = useState(false);
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [dismissedMsg, setDismissedMsg] = useState(null);
    const quickAddRef = useRef(null);
    const sidebarNavRef = useRef(null);
    const mainRef = useRef(null);

    // Record visited Inertia URL for Back/Forward navigation
    useEffect(() => {
        recordVisitedUrl(url);
        setMobileOpen(false);
        if (mainRef.current) {
            mainRef.current.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }, [url]);

    // Persist sidebar open/collapse state
    useEffect(() => {
        saveSidebarOpen(sidebarOpen);
    }, [sidebarOpen]);

    // Persist open submenus state
    useEffect(() => {
        saveOpenSubmenus(openSubmenus);
    }, [openSubmenus]);

    // Persist sidebar search term across route changes
    useEffect(() => {
        setSidebarSearchCache(searchTerm);
    }, [searchTerm]);

    // Restore sidebar scroll position immediately before paint so it never jumps
    useLayoutEffect(() => {
        if (sidebarNavRef.current) {
            sidebarNavRef.current.scrollTop = getSidebarScrollTop();
        }
    }, [url]);

    const flashSuccess = props?.flash?.success || null;
    const flashError = props?.flash?.error || null;
    const firstValidationError = props?.errors && Object.keys(props.errors).length > 0
        ? Object.values(props.errors)[0]
        : null;
    const activeMessage = flashError || firstValidationError || flashSuccess;
    const isErrorMsg = Boolean(flashError || firstValidationError);

    React.useEffect(() => {
        setDismissedMsg(null);
    }, [flashSuccess, flashError, firstValidationError]);

    React.useEffect(() => {
        const handleOutside = (e) => {
            if (quickAddRef.current && !quickAddRef.current.contains(e.target)) {
                setQuickAddOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    // صلاحيات المستخدم من الجلسة
    const userPermissions = props?.auth?.user
        ? (props?.auth?.user?.permissions || props?.auth?.permissions || [])
        : [];
    const currentUser = props?.auth?.user || null;
    const isAdminUser = Boolean(
        currentUser?.roles?.includes('admin') || currentUser?.roles?.includes('مدير النظام')
    );
    const canPerm = (perm) => isAdminUser || userPermissions.includes(perm);

    const companyName = props?.company?.name || 'نظام ERP المحاسبي';
    const activeBranchName = props?.activeBranch?.name || (canPerm('branches.view_all') ? 'جميع الفروع' : 'فرع غير محدد');
    const activeFiscalYearName = props?.activeFiscalYear?.name || null;
    const todayDateStr = new Date().toISOString().slice(0, 10);

    const quickCreateItems = useMemo(() => {
        const candidates = [
            { label: 'نقطة البيع (POS)', href: '/sales/pos', perm: 'sales.pos.view' },
            { label: 'إضافة فاتورة بيع', href: '/sales/create', perm: 'sales.create.view' },
            { label: 'إضافة فاتورة شراء', href: '/purchases/create', perm: 'purchases.create.view' },
            { label: 'إضافة منتج جديد', href: '/products/create', perm: 'products.create' },
            { label: 'إضافة عميل جديد', href: '/contacts/customers/create', perm: 'contacts.customers.view' },
            { label: 'إضافة مورد جديد', href: '/contacts/suppliers/create', perm: 'contacts.suppliers.view' },
        ];
        return candidates.filter((c) => canPerm(c.perm));
    }, [userPermissions, isAdminUser]);

    // تصفية القائمة بالصلاحيات والوحدات المفعّلة
    const activeMenuItems = useMemo(() => {
        return filterMenuByPermissions(menuConfig, userPermissions);
    }, [userPermissions]);

    // مطابقة المسار النشط بدقة (تشمل المسارات الفرعية ومعاملات البحث)
    const { activeParent, activeChild } = useMemo(
        () => matchMenuRoute(activeMenuItems, url),
        [activeMenuItems, url]
    );

    // فتح القائمة الفرعية النشطة تلقائياً وإغلاق غيرها عند الانتقال لمسار فرعي
    useEffect(() => {
        if (activeParent?.key && activeParent.children?.length > 0) {
            setOpenSubmenus((prev) => {
                const keys = Object.keys(prev).filter((k) => prev[k]);
                if (keys.length === 1 && keys[0] === activeParent.key) return prev;
                return { [activeParent.key]: true };
            });
        }
    }, [activeParent?.key]);

    const toggleSubmenu = (key) => {
        setOpenSubmenus((prev) => {
            const currentlyOpen = prev[key] ?? (activeParent?.key === key);
            return currentlyOpen ? { [key]: false } : { [key]: true };
        });
    };

    const normalizedSearch = searchTerm.trim();
    const filteredMenu = useMemo(() => {
        if (!normalizedSearch) return activeMenuItems;
        return activeMenuItems
            .map((item) => {
                const parentMatches = item.label.includes(normalizedSearch);
                const matchingChildren = (item.children || []).filter((s) =>
                    s.label.includes(normalizedSearch)
                );
                if (parentMatches) {
                    return item;
                }
                if (matchingChildren.length > 0) {
                    return { ...item, children: matchingChildren };
                }
                return null;
            })
            .filter(Boolean);
    }, [activeMenuItems, normalizedSearch]);

    const renderNavItems = (isMobile = false) => (
        filteredMenu.map((item) => {
            const Icon = iconMap[item.icon] || LayoutDashboard;
            const hasChildren = item.children && item.children.length > 0;
            const isActive = activeParent?.key === item.key;
            const isOpen = normalizedSearch
                ? hasChildren
                : (openSubmenus[item.key] ?? isActive);
            const isCollapsedDesktop = !sidebarOpen && !isMobile;

            return (
                <div key={item.key} className="space-y-1">
                    <div
                        onClick={() => {
                            if (hasChildren && !isCollapsedDesktop) {
                                toggleSubmenu(item.key);
                            }
                        }}
                        title={isCollapsedDesktop ? item.label : undefined}
                        className={`group relative flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold transition-all duration-200 cursor-pointer ${
                            isActive
                                ? 'bg-[#1E6CB6] text-white shadow-md shadow-blue-900/30 border-r-4 border-[#F97316]'
                                : 'text-[#94A3B8] hover:bg-[#183256] hover:text-white'
                        }`}
                    >
                        <Link
                            href={hasChildren && !isCollapsedDesktop ? '#' : item.href}
                            onClick={(e) => {
                                if (hasChildren && !isCollapsedDesktop) {
                                    e.preventDefault();
                                } else if (isMobile) {
                                    setMobileOpen(false);
                                }
                            }}
                            className="flex items-center gap-3 flex-1 overflow-hidden"
                        >
                            <div className={`p-1.5 rounded-lg transition-colors ${
                                isActive 
                                    ? 'bg-white/15 text-white' 
                                    : 'bg-[#0c1c30] text-[#7E96B8] group-hover:bg-[#1E6CB6]/20 group-hover:text-blue-300'
                            }`}>
                                <Icon size={19} />
                            </div>
                            {(sidebarOpen || isMobile) && (
                                <span className="truncate text-sm font-bold tracking-tight">{item.label}</span>
                            )}
                        </Link>

                        {(sidebarOpen || isMobile) && hasChildren && (
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    toggleSubmenu(item.key);
                                }}
                                className="text-[#6B86AC] group-hover:text-white p-1 rounded hover:bg-white/10 transition"
                            >
                                {isOpen ? <ChevronDown size={15} /> : <ChevronLeft size={15} />}
                            </button>
                        )}
                    </div>

                    {/* القوائم الفرعية */}
                    {(sidebarOpen || isMobile) && hasChildren && isOpen && (
                        <div className="pr-7 pl-2 py-1 space-y-1 border-r-2 border-[#1E3A5F]/80 mr-4">
                            {item.children.map((sub) => {
                                const subActive = activeChild?.key === sub.key || normalizePath(url) === normalizePath(sub.href);
                                return (
                                    <Link
                                        key={sub.key}
                                        href={sub.href}
                                        onClick={() => { if (isMobile) setMobileOpen(false); }}
                                        className={`flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
                                            subActive
                                                ? 'bg-[#1E6CB6]/35 text-[#F97316] font-bold border border-[#F97316]/30'
                                                : 'text-[#8BA3C7] hover:text-white hover:bg-[#183256]/60'
                                        }`}
                                    >
                                        <span className={`w-1.5 h-1.5 rounded-full ${subActive ? 'bg-[#F97316]' : 'bg-[#4B6B94]'}`} />
                                        <span>{sub.label}</span>
                                    </Link>
                                );
                            })}
                        </div>
                    )}
                </div>
            );
        })
    );

    return (
        <div className="min-h-screen bg-[#F1F5F9] text-[#1E293B] flex flex-col font-['Cairo'] text-sm antialiased selection:bg-[#1E6CB6] selection:text-white">
            {/* الشريط العلوي Top Navigation Bar */}
            <header className="h-16 bg-white border-b border-slate-200/90 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-40 shadow-xs">
                <div className="flex items-center gap-3">
                    <button
                        onClick={() => {
                            if (window.innerWidth < 1024) {
                                setMobileOpen(!mobileOpen);
                            } else {
                                setSidebarOpen(!sidebarOpen);
                            }
                        }}
                        className="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                        title="تبديل القائمة"
                    >
                        <Menu size={20} />
                    </button>

                    <Link href="/" className="flex items-center gap-3 group">
                        <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#0B1F3A] to-[#1E6CB6] flex items-center justify-center shadow-sm font-black text-white text-base">
                            E
                        </div>
                        <div className="hidden sm:block">
                            <h1 className="text-sm font-bold text-slate-900 tracking-wide group-hover:text-[#1E6CB6] transition">
                                {companyName}
                            </h1>
                            <div className="flex items-center gap-2 text-sm text-slate-600 font-medium">
                                <span className="inline-flex items-center gap-1">
                                    <Building2 size={13} className="text-[#1E6CB6]" />
                                    {activeBranchName}
                                </span>
                                {activeFiscalYearName && (
                                    <span className="text-slate-400">• السنة {activeFiscalYearName}</span>
                                )}
                            </div>
                        </div>
                    </Link>

                    <div className="hidden md:block mr-2">
                        <HeaderNavButtons
                            currentUrl={url}
                            onOpenPalette={() => setPaletteOpen(true)}
                        />
                    </div>
                </div>

                {/* اختصارات الشريط العلوي + المستخدم */}
                <div className="flex items-center gap-2 sm:gap-3">
                    {currentUser && (
                        <div className="hidden md:flex items-center gap-2">
                            <span className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-bold border border-slate-200">
                                <Calendar size={14} className="text-[#1E6CB6]" />
                                <span className="tabular-nums">{todayDateStr}</span>
                            </span>

                            {quickCreateItems.length > 0 && (
                                <div className="relative" ref={quickAddRef}>
                                    <button
                                        type="button"
                                        onClick={() => setQuickAddOpen((v) => !v)}
                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0B1F3A] hover:bg-[#10243E] text-white text-sm font-bold transition shadow-xs cursor-pointer"
                                        title="إضافة سريعة"
                                    >
                                        <Plus size={16} />
                                        <span>إضافة سريعة</span>
                                    </button>
                                    {quickAddOpen && (
                                        <div className="absolute left-0 mt-2 w-52 bg-white rounded-xl border border-slate-200 shadow-lg py-1.5 z-50">
                                            {quickCreateItems.map((item) => (
                                                <Link
                                                    key={item.href}
                                                    href={item.href}
                                                    onClick={() => setQuickAddOpen(false)}
                                                    className="block px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#1E6CB6] transition"
                                                >
                                                    {item.label}
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {canPerm('sales.pos.view') && (
                                <Link
                                    href="/sales/pos"
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FF6A00] hover:bg-[#EA580C] text-white text-sm font-bold transition shadow-xs"
                                >
                                    <Monitor size={15} />
                                    <span>POS</span>
                                </Link>
                            )}
                        </div>
                    )}

                    <div className="flex items-center gap-3">
                        {currentUser && <NotificationBell />}
                        <div className="flex items-center gap-2.5 pr-2">
                            <div className="w-8 h-8 rounded-full bg-gradient-to-br from-[#0B1F3A] to-[#1E6CB6] flex items-center justify-center font-bold text-sm text-white shadow-2xs ring-2 ring-blue-100">
                                {(currentUser?.name || 'م').substring(0, 2)}
                            </div>
                            <div className="hidden lg:block text-right">
                                <p className="text-sm font-bold text-slate-800 leading-tight">{currentUser?.name || 'مستخدم'}</p>
                                <p className="text-sm font-semibold text-emerald-600">{currentUser?.roles?.[0] || 'مستخدم النظام'}</p>
                            </div>
                        </div>
                        {currentUser && (
                            <div className="flex items-center gap-1.5">
                                <Link
                                    href="/change-password"
                                    className="px-2.5 py-1.5 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-100 border border-slate-200 transition"
                                >
                                    كلمة المرور
                                </Link>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    className="px-2.5 py-1.5 rounded-lg text-sm font-semibold text-red-600 hover:bg-red-50 border border-red-200 transition cursor-pointer"
                                >
                                    خروج
                                </Link>
                            </div>
                        )}
                    </div>
                </div>
            </header>

            <div className="flex flex-1 overflow-hidden relative">
                {/* القائمة الجانبية للشاشات الكبيرة Desktop Sidebar */}
                <aside
                    className={`bg-[#10243E] border-l border-[#1A3558] transition-all duration-300 flex flex-col shrink-0 shadow-lg ${
                        sidebarOpen ? 'w-72' : 'w-20'
                    } hidden lg:flex`}
                >
                    {/* حقل البحث داخل القائمة */}
                    {sidebarOpen && (
                        <div className="p-3 border-b border-[#1A3558]">
                            <div className="relative">
                                <Search className="absolute right-3 top-2.5 text-[#6B86AC]" size={15} />
                                <input
                                    type="text"
                                    value={searchTerm}
                                    onChange={(e) => setSearchTerm(e.target.value)}
                                    placeholder="بحث سريع في القوائم..."
                                    className="w-full bg-[#255390] border border-[#1E3A5F] rounded-lg pr-9 pl-3 py-1.5 text-xs text-slate-200 placeholder-[#6B86AC] focus:outline-none focus:border-[#1E6CB6] transition"
                                />
                            </div>
                        </div>
                    )}

                    {/* قائمة الوحدات المفعّلة وقوائمها الفرعية */}
                    <nav
                        ref={sidebarNavRef}
                        onScroll={(e) => setSidebarScrollTop(e.currentTarget.scrollTop)}
                        className="flex-1 overflow-y-auto p-2 space-y-1.5 sidebar-scroll"
                    >
                        {renderNavItems(false)}
                    </nav>

                    {/* فوتر القائمة الجانبية */}
                    <div className="p-3 border-t border-[#4d90e8] text-center bg-[#0C1B2E]/60">
                        {sidebarOpen ? (
                            <div className="text-xs text-[#8BA3C7] space-y-0.5">
                                <div className="flex items-center justify-center gap-1.5">
                                    <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                    <p className="font-bold text-slate-200">ERP System v6.0</p>
                                </div>
                                <p className="text-[11px] text-[#6B86AC]">متوافق مع المعايير المحاسبية</p>
                            </div>
                        ) : (
                            <span className="text-xs text-[#F97316] font-black">ERP</span>
                        )}
                    </div>
                </aside>

                {/* القائمة الجانبية للشاشات الصغيرة Mobile Drawer */}
                {mobileOpen && (
                    <div className="fixed inset-0 z-50 lg:hidden flex">
                        {/* الخلفية المعتمة Backdrop */}
                        <div 
                            className="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                            onClick={() => setMobileOpen(false)}
                        />

                        {/* القائمة الجانبية المحمولة */}
                        <div className="relative w-72 bg-[#10243E] border-l border-[#1A3558] h-full flex flex-col z-10 shadow-2xl">
                            <div className="p-4 border-b border-[#1A3558] flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <div className="w-8 h-8 rounded-lg bg-[#1E6CB6] flex items-center justify-center font-black text-white text-sm">
                                        E
                                    </div>
                                    <span className="font-bold text-white text-sm">قوائم النظام</span>
                                </div>
                                <button 
                                    onClick={() => setMobileOpen(false)}
                                    className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10"
                                >
                                    ✕
                                </button>
                            </div>

                            <div className="p-3 border-b border-[#1A3558]">
                                <div className="relative">
                                    <Search className="absolute right-3 top-2.5 text-[#6B86AC]" size={15} />
                                    <input
                                        type="text"
                                        value={searchTerm}
                                        onChange={(e) => setSearchTerm(e.target.value)}
                                        placeholder="بحث في القائمة..."
                                        className="w-full bg-[#0C1B2E] border border-[#1E3A5F] rounded-lg pr-9 pl-3 py-1.5 text-xs text-slate-200 placeholder-[#6B86AC] focus:outline-none focus:border-[#1E6CB6]"
                                    />
                                </div>
                            </div>

                            <nav className="flex-1 overflow-y-auto p-2 space-y-1.5 sidebar-scroll">
                                {renderNavItems(true)}
                            </nav>
                        </div>
                    </div>
                )}

                {/* المحتوى الرئيسي Main Content Area */}
                <main ref={mainRef} className="flex-1 overflow-y-auto bg-[#F1F5F9] p-4 sm:p-6 lg:p-8">
                    <RouteBreadcrumbBar
                        menuItems={activeMenuItems}
                        currentUrl={url}
                        pageTitle={title}
                        activeParent={activeParent}
                        activeChild={activeChild}
                    />
                    {activeMessage && dismissedMsg !== activeMessage && (
                        <div
                            style={{
                                marginBottom: '16px',
                                padding: '12px 16px',
                                borderRadius: '10px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                gap: '12px',
                                fontSize: '14px',
                                fontWeight: 700,
                                background: isErrorMsg ? '#fef2f2' : '#ecfdf5',
                                color: isErrorMsg ? '#b91c1c' : '#047857',
                                border: isErrorMsg ? '1px solid #fecaca' : '1px solid #a7f3d0',
                            }}
                        >
                            <span>{activeMessage}</span>
                            <button
                                type="button"
                                onClick={() => setDismissedMsg(activeMessage)}
                                style={{
                                    border: 'none',
                                    background: 'transparent',
                                    cursor: 'pointer',
                                    color: 'inherit',
                                    fontWeight: 800,
                                    fontSize: '16px',
                                }}
                            >
                                ×
                            </button>
                        </div>
                    )}
                    <div key={normalizePath(url)} className="erp-page-enter">
                        {children}
                    </div>
                </main>
            </div>

            <QuickRoutePalette
                isOpen={paletteOpen}
                onClose={() => setPaletteOpen(false)}
                menuItems={activeMenuItems}
            />
        </div>
    );
}
