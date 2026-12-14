/**
 * Navigation utilities: route matching, breadcrumbs, persistent sidebar state,
 * and in-app Inertia navigation history (Back / Forward / Parent).
 */

const STORAGE_KEYS = {
    SIDEBAR_OPEN: 'erp_sidebar_open',
    OPEN_SUBMENUS: 'erp_open_submenus',
    NAV_HISTORY: 'erp_nav_history_v1',
};

// Module-level store so state survives page transitions even when AppLayout remounts
let sidebarScrollTopCache = 0;
let sidebarSearchCache = '';

export function normalizePath(url = '/') {
    if (!url || typeof url !== 'string') return '/';
    const clean = url.split('#')[0].split('?')[0].trim();
    if (!clean || clean === '/') return '/';
    return clean.replace(/\/+$/, '') || '/';
}

export function getSavedSidebarOpen() {
    if (typeof window === 'undefined') return true;
    try {
        const raw = window.localStorage.getItem(STORAGE_KEYS.SIDEBAR_OPEN);
        return raw === null ? true : raw === 'true';
    } catch {
        return true;
    }
}

export function saveSidebarOpen(isOpen) {
    if (typeof window === 'undefined') return;
    try {
        window.localStorage.setItem(STORAGE_KEYS.SIDEBAR_OPEN, String(Boolean(isOpen)));
    } catch {
        // Ignore storage quota / privacy mode errors
    }
}

export function getSavedOpenSubmenus() {
    if (typeof window === 'undefined') return {};
    try {
        const raw = window.sessionStorage.getItem(STORAGE_KEYS.OPEN_SUBMENUS);
        const parsed = raw ? JSON.parse(raw) : {};
        return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
        return {};
    }
}

export function saveOpenSubmenus(submenus) {
    if (typeof window === 'undefined') return;
    try {
        window.sessionStorage.setItem(STORAGE_KEYS.OPEN_SUBMENUS, JSON.stringify(submenus || {}));
    } catch {
        // Ignore storage errors
    }
}

export function getSidebarScrollTop() {
    return sidebarScrollTopCache;
}

export function setSidebarScrollTop(val) {
    sidebarScrollTopCache = Number.isFinite(val) ? val : 0;
}

export function getSidebarSearchCache() {
    return sidebarSearchCache;
}

export function setSidebarSearchCache(val) {
    sidebarSearchCache = typeof val === 'string' ? val : '';
}

/**
 * Longest-prefix + exact-match route matcher against menuConfig items.
 * Returns { activeParent, activeChild, matchType }
 */
export function matchMenuRoute(menuItems = [], currentUrl = '/') {
    const currentPath = normalizePath(currentUrl);
    let bestParent = null;
    let bestChild = null;
    let bestScore = -1;

    const scoreMatch = (targetHref) => {
        const target = normalizePath(targetHref);
        if (currentPath === target) return 10000 + target.length;
        if (target === '/') return -1;
        if (currentPath.startsWith(`${target}/`)) {
            return target.length;
        }
        return -1;
    };

    for (const item of menuItems) {
        const parentScore = scoreMatch(item.href);
        if (parentScore > bestScore) {
            bestScore = parentScore;
            bestParent = item;
            bestChild = null;
        }

        if (Array.isArray(item.children)) {
            for (const child of item.children) {
                const childScore = scoreMatch(child.href);
                if (childScore > bestScore) {
                    bestScore = childScore;
                    bestParent = item;
                    bestChild = child;
                }
            }
        }
    }

    return {
        currentPath,
        activeParent: bestParent,
        activeChild: bestChild,
    };
}

const ACTION_SEGMENT_LABELS = {
    create: 'إضافة جديد',
    edit: 'تعديل',
    print: 'طباعة',
    import: 'استيراد',
    'delivery-note': 'إذن تسليم',
    ledger: 'كشف حساب',
    settings: 'الإعدادات',
    reports: 'التقارير',
    all: 'الكل',
    list: 'القائمة',
};

/**
 * Builds automatic clickable breadcrumbs from menuConfig + current URL + page title.
 */
export function buildBreadcrumbs(menuItems = [], currentUrl = '/', pageTitle = '') {
    const { currentPath, activeParent, activeChild } = matchMenuRoute(menuItems, currentUrl);
    const crumbs = [{ label: 'الرئيسية', href: '/', isCurrent: currentPath === '/' }];

    if (currentPath === '/') {
        return crumbs;
    }

    if (activeParent && activeParent.href !== '/') {
        const parentHref = normalizePath(activeParent.href);
        crumbs.push({
            label: activeParent.label,
            href: activeParent.href,
            isCurrent: currentPath === parentHref && !activeChild,
        });
    }

    if (activeChild) {
        const childHref = normalizePath(activeChild.href);
        crumbs.push({
            label: activeChild.label,
            href: activeChild.href,
            isCurrent: currentPath === childHref,
        });

        // Handle deeper sub-routes like /sales/returns/create or /sales/123/edit
        if (currentPath !== childHref && currentPath.startsWith(`${childHref}/`)) {
            const remainder = currentPath.slice(childHref.length + 1).split('/').filter(Boolean);
            const lastSeg = remainder[remainder.length - 1];
            const mappedLabel = ACTION_SEGMENT_LABELS[lastSeg]
                || (/^\d+$/.test(lastSeg) ? `#${lastSeg}` : null)
                || (pageTitle && pageTitle !== activeChild.label ? pageTitle : lastSeg);

            crumbs.push({
                label: mappedLabel,
                href: currentUrl,
                isCurrent: true,
            });
        }
    } else if (activeParent && currentPath !== normalizePath(activeParent.href)) {
        // Matched parent prefix directly (e.g. /sales/123)
        const parentHref = normalizePath(activeParent.href);
        const remainder = currentPath.slice(parentHref.length + 1).split('/').filter(Boolean);
        const lastSeg = remainder[remainder.length - 1];
        const fallbackLabel = pageTitle && pageTitle !== activeParent.label
            ? pageTitle
            : (ACTION_SEGMENT_LABELS[lastSeg] || (/^\d+$/.test(lastSeg) ? `تفاصيل #${lastSeg}` : lastSeg));

        crumbs.push({
            label: fallbackLabel,
            href: currentUrl,
            isCurrent: true,
        });
    } else if (!activeParent && pageTitle) {
        crumbs.push({
            label: pageTitle,
            href: currentUrl,
            isCurrent: true,
        });
    }

    return crumbs;
}

/**
 * Flatten permitted menu items into a searchable list for Quick Jump (Ctrl+K).
 */
export function flattenMenuRoutes(menuItems = []) {
    const routes = [];
    for (const item of menuItems) {
        if (item.href) {
            routes.push({
                key: item.key,
                label: item.label,
                parentLabel: null,
                href: item.href,
                icon: item.icon,
            });
        }
        if (Array.isArray(item.children)) {
            for (const child of item.children) {
                routes.push({
                    key: child.key,
                    label: child.label,
                    parentLabel: item.label,
                    href: child.href,
                    icon: item.icon,
                });
            }
        }
    }
    return routes;
}

/**
 * In-app navigation history stack persisted in sessionStorage.
 * Tracks visited Inertia URLs so Back/Forward buttons work reliably and never leave the app.
 */
function readHistoryState() {
    if (typeof window === 'undefined') return { stack: ['/'], index: 0 };
    try {
        const raw = window.sessionStorage.getItem(STORAGE_KEYS.NAV_HISTORY);
        if (!raw) return { stack: [], index: -1 };
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed?.stack) && typeof parsed?.index === 'number') {
            return parsed;
        }
    } catch {
        // ignore
    }
    return { stack: [], index: -1 };
}

function writeHistoryState(state) {
    if (typeof window === 'undefined') return;
    try {
        // Keep last 40 entries
        const trimmedStack = state.stack.slice(-40);
        const offset = state.stack.length - trimmedStack.length;
        const clampedIndex = Math.max(0, Math.min(trimmedStack.length - 1, state.index - offset));
        window.sessionStorage.setItem(
            STORAGE_KEYS.NAV_HISTORY,
            JSON.stringify({ stack: trimmedStack, index: clampedIndex })
        );
    } catch {
        // ignore
    }
}

let pendingHistoryDirection = null; // 'back' | 'forward' | null

export function markHistoryNavigation(direction) {
    pendingHistoryDirection = direction;
}

export function recordVisitedUrl(url) {
    const current = url || '/';
    const state = readHistoryState();

    if (pendingHistoryDirection === 'back') {
        pendingHistoryDirection = null;
        if (state.index > 0) {
            const nextState = { ...state, index: state.index - 1 };
            writeHistoryState(nextState);
            return nextState;
        }
    } else if (pendingHistoryDirection === 'forward') {
        pendingHistoryDirection = null;
        if (state.index < state.stack.length - 1) {
            const nextState = { ...state, index: state.index + 1 };
            writeHistoryState(nextState);
            return nextState;
        }
    }
    pendingHistoryDirection = null;

    if (state.stack.length === 0) {
        const init = { stack: [current], index: 0 };
        writeHistoryState(init);
        return init;
    }

    const activeUrl = state.stack[state.index];
    if (activeUrl === current) {
        return state;
    }

    // Check if user hit browser Back/Forward natively
    if (state.index > 0 && state.stack[state.index - 1] === current) {
        const nextState = { ...state, index: state.index - 1 };
        writeHistoryState(nextState);
        return nextState;
    }
    if (state.index < state.stack.length - 1 && state.stack[state.index + 1] === current) {
        const nextState = { ...state, index: state.index + 1 };
        writeHistoryState(nextState);
        return nextState;
    }

    const nextStack = state.stack.slice(0, state.index + 1);
    nextStack.push(current);
    const nextState = { stack: nextStack, index: nextStack.length - 1 };
    writeHistoryState(nextState);
    return nextState;
}

export function getHistoryTargets() {
    const state = readHistoryState();
    return {
        canGoBack: state.index > 0,
        canGoForward: state.index >= 0 && state.index < state.stack.length - 1,
        backUrl: state.index > 0 ? state.stack[state.index - 1] : null,
        forwardUrl: state.index >= 0 && state.index < state.stack.length - 1 ? state.stack[state.index + 1] : null,
    };
}
