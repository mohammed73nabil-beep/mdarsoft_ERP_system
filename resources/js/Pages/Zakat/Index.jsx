import React from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import SalesTab from './SalesTab';
import ReturnsTab from './ReturnsTab';
import Phase2Tab from './Phase2Tab';
import OnboardingTab from './OnboardingTab';
import {
    ShieldCheck,
    FileText,
    UploadCloud,
    ClipboardCheck,
    CheckCircle2,
    XCircle,
    AlertCircle,
    Cpu,
    AlertTriangle,
} from 'lucide-react';

export default function ZakatIndex({
    activeTab = 'sales',
    kpi = {},
    sales = { data: [] },
    returns = { data: [] },
    returnsSummary = {},
    branches = [],
    settings = {},
    branchConfigs = {},
    egs_units = [],
    phase2_kpis = {},
    phase2_documents = { data: [] },
    portalCounts = {},
    filters = {},
    can = {},
}) {
    const { props } = usePage();
    const flashSuccess = props?.flash?.success;
    const flashError = props?.errors?.error || props?.flash?.error;

    const switchTab = (tab) => {
        router.get('/tax-zakat', { tab }, { preserveState: true, preserveScroll: true });
    };

    const kpiCards = [
        { title: 'إجمالي الفواتير', value: kpi.total_invoices ?? 0, icon: FileText },
        { title: 'إجمالي غير المتزامنين', value: kpi.unsynced_invoices ?? 0, icon: UploadCloud },
        { title: 'إجمالي المتزامنين', value: kpi.synced_invoices ?? 0, icon: ClipboardCheck },
        { title: 'إجمالي المتزامنين بنجاح', value: kpi.synced_success ?? 0, icon: CheckCircle2 },
        { title: 'إجمالي المتزامنين بالفشل', value: kpi.synced_failed ?? 0, icon: XCircle },
    ];

    return (
        <AppLayout>
            <Head title="الزكاة — التكامل مع ZATCA" />

            <div className="p-4 sm:p-6 space-y-4 text-sm" dir="rtl">
                {/* شريط التبويبات الرئيسي لموديل الزكاة */}
                <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs px-4 py-2 flex flex-wrap items-center gap-6">
                    <div className="flex items-center gap-2 font-extrabold text-slate-900 py-2">
                        <ShieldCheck className="w-5 h-5" style={{ color: 'var(--color-action)' }} />
                        <span>الزكاة</span>
                    </div>

                    <div className="flex items-center gap-4 text-xs font-bold">
                        <button
                            type="button"
                            onClick={() => switchTab('sales')}
                            className={`py-2.5 border-b-2 transition ${
                                activeTab === 'sales'
                                    ? 'border-blue-600 text-blue-700'
                                    : 'border-transparent text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            المبيعات
                        </button>
                        <button
                            type="button"
                            onClick={() => switchTab('returns')}
                            className={`py-2.5 border-b-2 transition ${
                                activeTab === 'returns'
                                    ? 'border-blue-600 text-blue-700'
                                    : 'border-transparent text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            مرتجع المبيعات
                        </button>
                        <button
                            type="button"
                            onClick={() => switchTab('phase2')}
                            className={`py-2.5 border-b-2 transition ${
                                activeTab === 'phase2'
                                    ? 'border-blue-600 text-blue-700'
                                    : 'border-transparent text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            مستندات المرحلة الثانية (Phase 2)
                        </button>
                        <button
                            type="button"
                            onClick={() => switchTab('onboarding')}
                            className={`py-2.5 border-b-2 transition ${
                                activeTab === 'onboarding'
                                    ? 'border-blue-600 text-blue-700'
                                    : 'border-transparent text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            التسجيل المبدئي
                        </button>
                    </div>
                </div>

                {/* لوحة المؤشرات الخمس KPI */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    {kpiCards.map((card) => {
                        const Icon = card.icon;
                        return (
                            <div
                                key={card.title}
                                className="bg-white rounded-2xl border border-slate-200 shadow-2xs px-4 py-3.5 flex items-center justify-between"
                            >
                                <div>
                                    <div className="text-xs font-bold text-slate-500">{card.title}</div>
                                    <div className="text-xl font-extrabold text-slate-900 font-mono mt-1">
                                        {Number(card.value).toLocaleString('en-US')}
                                    </div>
                                </div>
                                <div
                                    className="w-10 h-10 rounded-xl flex items-center justify-center text-white shrink-0"
                                    style={{ background: 'var(--color-header-bg)' }}
                                >
                                    <Icon className="w-5 h-5" />
                                </div>
                            </div>
                        );
                    })}
                </div>

                {flashSuccess && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                        <CheckCircle2 className="w-4 h-4 shrink-0" />
                        <span>{flashSuccess}</span>
                    </div>
                )}

                {flashError && (
                    <div className="flex items-center gap-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
                        <AlertCircle className="w-4 h-4 shrink-0" />
                        <span>{flashError}</span>
                    </div>
                )}

                {/* شريط حالة وحدات EGS والشهادات (المرحلة الثانية) */}
                {egs_units.length > 0 && (
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-4 space-y-2.5">
                        <div className="flex items-center gap-2 text-xs font-extrabold text-slate-800">
                            <Cpu className="w-4 h-4 text-blue-600" />
                            <span>حالة وحدات EGS والشهادات (Phase 2)</span>
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            {egs_units.map((u) => {
                                const modeBadge =
                                    u.portal_mode === 'core'
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : u.portal_mode === 'simulation'
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : 'bg-slate-100 text-slate-700 border-slate-200';
                                return (
                                    <div
                                        key={u.id}
                                        className="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 flex flex-col gap-1.5 text-xs"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-bold text-slate-900 truncate">
                                                {u.name} — {u.branch_name}
                                            </span>
                                            <span className={`px-2 py-0.5 rounded-full border font-mono font-bold ${modeBadge}`}>
                                                {u.portal_mode}
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between text-slate-600 font-mono">
                                            <span className="truncate" title={u.egs_serial}>{u.egs_serial}</span>
                                            <span className="font-bold text-slate-900">ICV: {u.icv_counter}</span>
                                        </div>
                                        <div className="flex items-center justify-between">
                                            {u.certificate ? (
                                                <span className="text-slate-700">
                                                    الشهادة: <strong className="font-mono">{u.certificate.cert_type}</strong> ({u.certificate.status})
                                                    {u.certificate.expires_at ? ` • تنتهي: ${u.certificate.expires_at}` : ''}
                                                </span>
                                            ) : (
                                                <span className="text-red-700 font-bold">لا توجد شهادة نشطة</span>
                                            )}
                                            {(u.certificate?.is_expiring_soon || u.certificate?.is_expired) && (
                                                <span className="inline-flex items-center gap-1 text-amber-700 font-bold">
                                                    <AlertTriangle className="w-3.5 h-3.5" />
                                                    {u.certificate.is_expired ? 'منتهية' : 'تنتهي قريباً'}
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                )}

                {activeTab === 'sales' && (
                    <SalesTab sales={sales} branches={branches} filters={filters} can={can} />
                )}

                {activeTab === 'returns' && (
                    <ReturnsTab
                        returns={returns}
                        returnsSummary={returnsSummary}
                        branches={branches}
                        filters={filters}
                        can={can}
                    />
                )}

                {activeTab === 'phase2' && (
                    <Phase2Tab
                        phase2Kpis={phase2_kpis}
                        phase2Documents={phase2_documents}
                        branches={branches}
                        filters={filters}
                        can={can}
                    />
                )}

                {activeTab === 'onboarding' && (
                    <OnboardingTab
                        settings={settings}
                        branches={branches}
                        branchConfigs={branchConfigs}
                        portalCounts={portalCounts}
                        can={can}
                    />
                )}

                <div className="text-left text-[11px] text-slate-500 pt-2">
                    إصدار وحدة التكامل مع ZATCA في السعودية - <span className="font-mono font-bold text-red-600">0.6</span>
                </div>
            </div>
        </AppLayout>
    );
}
