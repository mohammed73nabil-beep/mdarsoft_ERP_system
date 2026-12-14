import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import ReportsLayout from '@/Components/Reports/ReportsLayout';
import { BarChart3, FileSpreadsheet, Mail, Package, Receipt, TrendingUp, Users } from 'lucide-react';

const REPORT_GROUPS = [
    {
        title: 'التقارير المالية والربحية والضرائب',
        icon: TrendingUp,
        items: [
            { label: 'تقرير الربح / الخسارة', href: '/reports/profit-loss' },
            { label: 'الربحية بالعملاء', href: '/reports/customer-profitability' },
            { label: 'تقرير الضرائب', href: '/reports/taxes' },
        ],
    },
    {
        title: 'تقارير العملاء والموردين',
        icon: Users,
        items: [
            { label: 'تقرير العملاء والموردين الشامل', href: '/reports/suppliers-customers' },
            { label: 'تقرير مجموعات العملاء', href: '/reports/customer-groups' },
        ],
    },
    {
        title: 'تقارير المخزون والسريالات',
        icon: Package,
        items: [
            { label: 'تقرير المخزون العام', href: '/reports/stock' },
            { label: 'تتبع السريال', href: '/reports/serial-tracking' },
            { label: 'تقرير أرباح السريالات', href: '/reports/serials-profit' },
            { label: 'تقرير المخزون التالف', href: '/reports/damaged-stock' },
        ],
    },
    {
        title: 'التحليلات والمصاريف والمناوبات',
        icon: BarChart3,
        items: [
            { label: 'المنتجات الشائعة', href: '/reports/trending-products' },
            { label: 'تقرير المصاريف', href: '/reports/expenses' },
            { label: 'تقرير المناوبة والورديات', href: '/reports/shift-register' },
        ],
    },
    {
        title: 'المبيعات والمندوبون',
        icon: Receipt,
        items: [
            { label: 'تقرير مندوب المبيعات', href: '/reports/sales-representative' },
            { label: 'ملخص تقرير المبيعات', href: '/reports/sales-summary' },
            { label: 'صافي المبيعات والمرتجعات للمنتجات', href: '/reports/net-sales-returns' },
            { label: 'صافي مبيعات العملاء', href: '/reports/customers-net-sales' },
        ],
    },
    {
        title: 'التسعير وسجل النشاطات',
        icon: FileSpreadsheet,
        items: [
            { label: 'تقرير قوائم الأسعار', href: '/reports/price-list' },
            { label: 'سجل النشاطات', href: '/reports/activity-log' },
        ],
    },
];

export default function Index() {
    const { auth } = usePage().props;
    const permissions = auth?.permissions || [];
    const canViewEmailReports = auth?.is_admin || permissions.includes('email_reports.view');

    return (
        <ReportsLayout title="مركز التقارير" subtitle="استعراض كافة التقارير المالية والتشغيلية والتحليلية">
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {canViewEmailReports && (
                    <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 space-y-3">
                        <div className="flex items-center gap-2 text-[#0B1F3A] font-bold text-sm border-b border-[#E2E8F0] pb-2">
                            <Mail className="w-4 h-4 text-[#FF6A00]" />
                            <span>التقارير البريدية المجدولة</span>
                        </div>
                        <ul className="space-y-1.5">
                            <li>
                                <Link href="/email-reports" className="block px-3 py-2 rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100 hover:text-[#FF6A00] transition">
                                    لوحة متابعة التقارير البريدية
                                </Link>
                            </li>
                            <li>
                                <Link href="/email-reports/scheduled" className="block px-3 py-2 rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100 hover:text-[#FF6A00] transition">
                                    التقارير المجدولة
                                </Link>
                            </li>
                            <li>
                                <Link href="/email-reports/logs" className="block px-3 py-2 rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100 hover:text-[#FF6A00] transition">
                                    سجل الإرسال
                                </Link>
                            </li>
                        </ul>
                    </div>
                )}
                {REPORT_GROUPS.map((group) => {
                    const Icon = group.icon;
                    return (
                        <div key={group.title} className="bg-white border border-[#D5DEE8] rounded-xl p-4 space-y-3">
                            <div className="flex items-center gap-2 text-[#0B1F3A] font-bold text-sm border-b border-[#E2E8F0] pb-2">
                                <Icon className="w-4 h-4 text-[#FF6A00]" />
                                <span>{group.title}</span>
                            </div>
                            <ul className="space-y-1.5">
                                {group.items.map((item) => (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            className="block px-3 py-2 rounded-lg text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100 hover:text-[#FF6A00] transition"
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    );
                })}
            </div>
        </ReportsLayout>
    );
}
