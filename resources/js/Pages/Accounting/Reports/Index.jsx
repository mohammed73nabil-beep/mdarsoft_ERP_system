import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { BarChart3, BookOpen, Scale, TrendingUp, Landmark, Wallet, Settings2 } from 'lucide-react';

const REPORT_CARDS = [
    {
        title: 'دفتر الأستاذ العام',
        desc: 'كشف حركة تفصيلي لأي حساب مع الرصيد الافتتاحي والمتحرك والانتقال للقيد الأصلي.',
        href: '/accounting/reports/ledger',
        icon: BookOpen,
    },
    {
        title: 'ميزان المراجعة',
        desc: 'أرصدة أول المدة وحركة الفترة وأرصدة آخر المدة والتحقق من التوازن المحاسبي.',
        href: '/accounting/reports/trial-balance',
        icon: Scale,
    },
    {
        title: 'قائمة الدخل',
        desc: 'الإيرادات وتكلفة الإيرادات ومجمل الربح والمصروفات التشغيلية وصافي الربح.',
        href: '/accounting/reports/income-statement',
        icon: TrendingUp,
    },
    {
        title: 'قائمة المركز المالي',
        desc: 'الأصول والالتزامات وحقوق الملكية مع التحقق من معادلة الميزانية العمومية.',
        href: '/accounting/reports/balance-sheet',
        icon: Landmark,
    },
    {
        title: 'قائمة التدفقات النقدية',
        desc: 'ملخص التدفقات النقدية المباشرة لحسابات النقدية والبنوك والشبكة.',
        href: '/accounting/reports/cash-flow',
        icon: Wallet,
    },
];

export default function FinancialReportsIndex({ can = {} }) {
    return (
        <AppLayout title="مركز التقارير المالية">
            <Head title="مركز التقارير المالية" />

            <PageHeader
                title="مركز التقارير والقوائم المالية"
                subtitle="تقارير مالية معتمدة على القيود المرحّلة في دفتر الأستاذ العام بدقة 4 خانات عشرية"
                icon={BarChart3}
                actions={
                    can.builder && (
                        <Link
                            href="/accounting/reports/builder"
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-sm font-bold shadow-2xs"
                            style={{ background: 'var(--color-action)' }}
                        >
                            <Settings2 size={16} />
                            <span>باني القوائم المالية</span>
                        </Link>
                    )
                }
            />

            <AccountingTabs active="reports" />

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {REPORT_CARDS.map((card) => {
                    const Icon = card.icon;
                    return (
                        <div key={card.href} className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs flex flex-col justify-between gap-4">
                            <div className="flex items-start gap-3">
                                <div className="w-11 h-11 rounded-xl bg-blue-50 text-[#1E6CB6] border border-blue-200 flex items-center justify-center shrink-0">
                                    <Icon size={20} />
                                </div>
                                <div>
                                    <h3 className="text-base font-black text-slate-800">{card.title}</h3>
                                    <p className="text-sm text-slate-600 mt-1 leading-relaxed">{card.desc}</p>
                                </div>
                            </div>
                            <div className="flex justify-end">
                                <Link
                                    href={card.href}
                                    className="px-4 py-2 rounded-xl text-white text-xs font-bold"
                                    style={{ background: 'var(--color-action)' }}
                                >
                                    عرض التقرير
                                </Link>
                            </div>
                        </div>
                    );
                })}
            </div>
        </AppLayout>
    );
}
