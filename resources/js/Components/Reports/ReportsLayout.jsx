import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Printer, Mail } from 'lucide-react';

export default function ReportsLayout({
    title,
    subtitle,
    actions,
    children,
}) {
    const { auth } = usePage().props;
    const canViewEmailReports = auth?.permissions?.includes('email_reports.view') || auth?.user?.is_super_admin;

    return (
        <AppLayout>
            <Head title={title} />
            <div className="space-y-4 print:space-y-2" dir="rtl">
                <div className="bg-white border border-[#D5DEE8] rounded-xl p-4 flex flex-wrap items-center justify-between gap-3 print:border-0 print:p-0">
                    <div>
                        <h1 className="text-xl font-bold text-[#0B1F3A]">{title}</h1>
                        {subtitle && <p className="text-xs text-[#64748B] mt-1">{subtitle}</p>}
                    </div>
                    <div className="flex items-center gap-2 print:hidden">
                        {actions}
                        {canViewEmailReports && (
                            <Link
                                href="/email-reports"
                                className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-[#CBD5E1] bg-white text-[#0B1F3A] text-xs font-semibold hover:bg-[#F8FAFC] transition"
                            >
                                <Mail className="w-4 h-4" />
                                <span>التقارير البريدية المجدولة</span>
                            </Link>
                        )}
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-semibold hover:bg-[#142F54] transition cursor-pointer"
                        >
                            <Printer className="w-4 h-4" />
                            <span>طباعة</span>
                        </button>
                    </div>
                </div>
                {children}
            </div>
        </AppLayout>
    );
}
