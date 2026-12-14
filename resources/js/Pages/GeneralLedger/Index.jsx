import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import {
    Landmark,
    Wallet,
    Building2,
    FileText,
    ArrowLeftRight,
    FileCheck,
    BookOpen,
    ChevronLeft,
} from 'lucide-react';

function formatAmount(val) {
    const num = Number(val || 0);
    return (
        num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س'
    );
}

export default function GeneralLedgerIndex({ summary = {}, can = {} }) {
    const sections = [
        {
            title: 'إدارة الخزائن',
            description: 'عرض وإضافة وتعديل الخزائن النقدية وربطها بدليل الحسابات والفروع.',
            href: '/general-ledger/treasuries',
            icon: Wallet,
            color: 'bg-blue-50 text-[#1E6CB6] border-blue-200',
            allowed: can.treasuries,
            stat: `${summary.active_treasuries_count ?? 0} نشطة من ${summary.treasuries_count ?? 0}`,
        },
        {
            title: 'إدارة الحسابات البنكية',
            description: 'إدارة الحسابات البنكية وأرقام الآيبان وربطها بالحسابات المحاسبية الفرعية.',
            href: '/general-ledger/bank-accounts',
            icon: Landmark,
            color: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            allowed: can.bank_accounts,
            stat: `${summary.active_bank_accounts_count ?? 0} نشطة من ${summary.bank_accounts_count ?? 0}`,
        },
        {
            title: 'دليل الحسابات',
            description: 'استعراض شجرة الحسابات الخماسية والأرصدة الحية.',
            href: '/accounts',
            icon: BookOpen,
            color: 'bg-slate-50 text-slate-700 border-slate-200',
            allowed: true,
            stat: 'الشجرة المحاسبية',
        },
        {
            title: 'السندات المالية',
            description: 'عرض وإدارة سندات القبض والصرف النقدية.',
            href: '/general-ledger/vouchers',
            icon: FileText,
            color: 'bg-amber-50 text-amber-700 border-amber-200',
            allowed: true,
            stat: 'مفعّل',
        },
        {
            title: 'التحويلات البنكية',
            description: 'الإيداعات والسحوبات والتحويلات بين الخزائن والبنوك.',
            href: '/general-ledger/bank-transfers',
            icon: ArrowLeftRight,
            color: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            allowed: can.bank_transfers ?? true,
            stat: 'مفعّل',
        },
        {
            title: 'إدارة الشيكات',
            description: 'متابعة الشيكات الواردة والصادرة وحركات التحصيل والارتداد.',
            href: '/general-ledger/checks/report',
            icon: FileCheck,
            color: 'bg-purple-50 text-purple-700 border-purple-200',
            allowed: can.checks ?? true,
            stat: 'مفعّل',
        },
        {
            title: 'كشوف الحركة والتقارير المالية',
            description: 'كشف حركة الخزينة والبنك وأرصدة الخزائن والبنوك وتقارير الفترة.',
            href: '/general-ledger/reports',
            icon: FileText,
            color: 'bg-sky-50 text-sky-700 border-sky-200',
            allowed: can.statements ?? true,
            stat: 'مفعّل',
        },
    ];

    return (
        <AppLayout title="الحسابات العامة">
            <Head title="الحسابات العامة" />

            <div className="space-y-6">
                <PageHeader
                    title="الحسابات العامة والخزينة والبنوك"
                    subtitle="إدارة الخزائن النقدية والحسابات البنكية والعمليات المالية المرتبطة بدليل الحسابات"
                    icon={Landmark}
                />

                {/* بطاقات الملخص */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-sm font-bold text-slate-500">إجمالي الخزائن</span>
                            <Wallet size={20} className="text-[#1E6CB6]" />
                        </div>
                        <p className="text-2xl font-black text-slate-900 tabular-nums">
                            {summary.treasuries_count ?? 0}
                        </p>
                        <p className="text-sm text-emerald-600 font-semibold mt-1">
                            {summary.active_treasuries_count ?? 0} خزينة نشطة
                        </p>
                    </div>

                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-sm font-bold text-slate-500">أرصدة حسابات الخزائن</span>
                            <Wallet size={20} className="text-blue-600" />
                        </div>
                        <p className="text-2xl font-black text-slate-900 tabular-nums">
                            {formatAmount(summary.treasuries_balance)}
                        </p>
                        <p className="text-sm text-slate-500 mt-1">محسوبة من القيود المرحّلة</p>
                    </div>

                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-sm font-bold text-slate-500">الحسابات البنكية</span>
                            <Building2 size={20} className="text-emerald-600" />
                        </div>
                        <p className="text-2xl font-black text-slate-900 tabular-nums">
                            {summary.bank_accounts_count ?? 0}
                        </p>
                        <p className="text-sm text-emerald-600 font-semibold mt-1">
                            {summary.active_bank_accounts_count ?? 0} حساب نشط
                        </p>
                    </div>

                    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <div className="flex items-center justify-between mb-2">
                            <span className="text-sm font-bold text-slate-500">أرصدة الحسابات البنكية</span>
                            <Landmark size={20} className="text-emerald-600" />
                        </div>
                        <p className="text-2xl font-black text-slate-900 tabular-nums">
                            {formatAmount(summary.bank_accounts_balance)}
                        </p>
                        <p className="text-sm text-slate-500 mt-1">محسوبة من القيود المرحّلة</p>
                    </div>
                </div>

                {/* بطاقات الوصول السريع */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    {sections
                        .filter((s) => s.allowed)
                        .map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className="group bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-[#1E6CB6] hover:shadow-md transition flex flex-col justify-between"
                                >
                                    <div>
                                        <div className="flex items-center justify-between mb-3">
                                            <div className={`w-11 h-11 rounded-xl border flex items-center justify-center ${item.color}`}>
                                                <Icon size={22} />
                                            </div>
                                            <span className="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-sm font-bold">
                                                {item.stat}
                                            </span>
                                        </div>
                                        <h3 className="text-base font-extrabold text-slate-900 group-hover:text-[#1E6CB6] transition mb-1.5">
                                            {item.title}
                                        </h3>
                                        <p className="text-sm text-slate-600 leading-relaxed">
                                            {item.description}
                                        </p>
                                    </div>
                                    <div className="mt-4 pt-3 border-t border-slate-100 flex items-center justify-end text-sm font-bold text-[#1E6CB6]">
                                        <span>فتح الشاشة</span>
                                        <ChevronLeft size={16} />
                                    </div>
                                </Link>
                            );
                        })}
                </div>
            </div>
        </AppLayout>
    );
}
