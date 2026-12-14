import React from 'react';
import { Link } from '@inertiajs/react';
import { LayoutDashboard, FolderTree, BookOpenCheck, Scale, ArrowLeftRight, ShoppingBag, BarChart3, Settings } from 'lucide-react';

const TABS = [
    { key: 'overview', label: 'نظرة عامة', href: '/accounting', icon: LayoutDashboard },
    { key: 'accounts', label: 'دليل الحسابات', href: '/accounts', icon: FolderTree },
    { key: 'journals', label: 'قيود اليومية', href: '/accounting/journals', icon: BookOpenCheck },
    { key: 'opening', label: 'القيود الافتتاحية', href: '/accounting/opening-balances', icon: Scale },
    { key: 'transfers', label: 'التحويلات النقدية', href: '/general-ledger/bank-transfers', icon: ArrowLeftRight },
    { key: 'operations', label: 'عمليات المبيعات والمشتريات', href: '/accounting/operations', icon: ShoppingBag },
    { key: 'budgets', label: 'الميزانية', href: '/accounting/budgets', icon: Scale },
    { key: 'reports', label: 'التقارير المالية', href: '/accounting/reports', icon: BarChart3 },
    { key: 'closing', label: 'الفترات والإقفال', href: '/accounting/closing', icon: Scale },
    { key: 'settings', label: 'إعدادات المحاسبة', href: '/accounting/settings', icon: Settings },
];

export default function AccountingTabs({ active = 'overview' }) {
    return (
        <div className="mb-4 flex items-center gap-2 flex-wrap bg-white border border-slate-200/90 rounded-2xl p-2 shadow-2xs print:hidden">
            {TABS.map((tab) => {
                const Icon = tab.icon;
                const isActive = active === tab.key;
                return (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        className={`inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold transition ${
                            isActive
                                ? 'text-white shadow-2xs'
                                : 'text-slate-700 hover:bg-slate-100'
                        }`}
                        style={isActive ? { background: 'var(--color-action)' } : undefined}
                    >
                        <Icon size={16} />
                        <span>{tab.label}</span>
                    </Link>
                );
            })}
        </div>
    );
}
