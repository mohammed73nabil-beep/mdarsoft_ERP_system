import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import ContextFilterBar from '@/Components/Dashboard/ContextFilterBar';
import QuickActionsStrip from '@/Components/Dashboard/QuickActionsStrip';
import KpiCardsGrid from '@/Components/Dashboard/KpiCardsGrid';
import SalesPurchasesChart from '@/Components/Dashboard/SalesPurchasesChart';
import BranchSalesChart from '@/Components/Dashboard/BranchSalesChart';
import DuesTabsCard from '@/Components/Dashboard/DuesTabsCard';
import AlertsTabsCard from '@/Components/Dashboard/AlertsTabsCard';
import PendingOperationsSection from '@/Components/Dashboard/PendingOperationsSection';
import DashboardSkeleton from '@/Components/Dashboard/DashboardSkeleton';
import DashboardErrorBoundary from '@/Components/Dashboard/DashboardErrorBoundary';
import { Warehouse, Wallet } from 'lucide-react';

export default function Dashboard({
    stats = null,
    operationalStats = null,
    recentAccounts = null,
    charts = null,
    dues = {},
    alerts = {},
    pending = {},
    modules = [],
    quickActions = [],
    branches = [],
    filters = {},
    meta = {},
    abilities = {},
}) {
    const { auth, company } = usePage().props;
    const [isRefreshing, setIsRefreshing] = useState(false);

    const handleFilterChange = (patch) => {
        const nextFilters = {
            period: patch.period ?? filters?.period ?? 'month',
            branch_id: patch.branch_id !== undefined ? patch.branch_id : (filters?.branch_id ?? ''),
        };

        if (nextFilters.period === 'custom') {
            nextFilters.date_from = patch.date_from ?? filters?.date_from;
            nextFilters.date_to = patch.date_to ?? filters?.date_to;
        }

        setIsRefreshing(true);
        router.get('/', nextFilters, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setIsRefreshing(false),
        });
    };

    const handleRefresh = () => {
        setIsRefreshing(true);
        router.get(
            '/',
            { ...filters, refresh: 1 },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setIsRefreshing(false),
            }
        );
    };

    const showAnalytics = Boolean(charts && (abilities?.view_sales || abilities?.view_purchases));
    const showDuesCard = Boolean(abilities?.view_sales || abilities?.view_purchases);
    const showAlertsCard = Boolean(abilities?.view_inventory || abilities?.view_visits);

    return (
        <AppLayout title="لوحة التحكم الرئيسية">
            <Head title="الرئيسية" />

            {/* 1. شريط السياق والفلاتر التنفيذية */}
            <ContextFilterBar
                user={auth?.user}
                company={company}
                meta={meta}
                branches={branches}
                filters={filters}
                abilities={abilities}
                isRefreshing={isRefreshing}
                onFilterChange={handleFilterChange}
                onRefresh={handleRefresh}
            />

            {/* 2. الاختصارات السريعة المرشحة بالصلاحيات */}
            <QuickActionsStrip actions={quickActions} />

            {/* 3. المؤشرات والأقسام التحليلية */}
            {isRefreshing ? (
                <DashboardSkeleton />
            ) : (
                <>
                    <DashboardErrorBoundary fallbackMessage="تعذر تحميل بطاقات المؤشرات الرئيسية.">
                        <KpiCardsGrid
                            stats={stats}
                            operationalStats={operationalStats}
                            abilities={abilities}
                        />
                    </DashboardErrorBoundary>

                    {/* شريط المركز المالي للمخزون والذمم المفتوحة (للمصرح لهم بالتمويل والتكلفة فقط) */}
                    {abilities?.view_finance && stats && (
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 text-sm" dir="rtl">
                            <div className="bg-white border border-slate-200 rounded-2xl px-5 py-3.5 flex items-center justify-between shadow-2xs">
                                <span className="font-bold text-slate-600">فواتير عملاء مفتوحة (شامل الضريبة):</span>
                                <span className="font-black text-amber-700 tabular-nums">{stats.totalSalesDue} ر.س</span>
                            </div>
                            <div className="bg-white border border-slate-200 rounded-2xl px-5 py-3.5 flex items-center justify-between shadow-2xs">
                                <span className="font-bold text-slate-600">فواتير موردين مستحقة (المستلمة):</span>
                                <span className="font-black text-rose-700 tabular-nums">{stats.totalPurchasesDue} ر.س</span>
                            </div>
                            {abilities?.view_cost && stats.stockValuation !== null ? (
                                <div className="bg-white border border-slate-200 rounded-2xl px-5 py-3.5 flex items-center justify-between shadow-2xs">
                                    <span className="font-bold text-slate-600 inline-flex items-center gap-1.5">
                                        <Warehouse size={16} className="text-[#1E6CB6]" />
                                        قيمة المخزون بالتكلفة:
                                    </span>
                                    <Link href="/inventory/reports/stocktaking-cost" className="font-black text-[#0B1F3A] hover:underline tabular-nums">
                                        {stats.stockValuation} ر.س
                                    </Link>
                                </div>
                            ) : (
                                <div className="bg-white border border-slate-200 rounded-2xl px-5 py-3.5 flex items-center justify-between shadow-2xs">
                                    <span className="font-bold text-slate-600 inline-flex items-center gap-1.5">
                                        <Wallet size={16} className="text-[#1E6CB6]" />
                                        القيود المحاسبية المرحلة:
                                    </span>
                                    <span className="font-black text-[#0B1F3A] tabular-nums">{stats.totalJournalsCount} قيد</span>
                                </div>
                            )}
                        </div>
                    )}

                    {/* 4. قسم الرسوم البيانية */}
                    {showAnalytics && (
                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
                            <div className="lg:col-span-8">
                                <DashboardErrorBoundary fallbackMessage="تعذر تحميل الرسم البياني للمبيعات والمشتريات.">
                                    <SalesPurchasesChart
                                        dailySeries={charts?.dailySeries || []}
                                        monthlySeries={charts?.monthlySeries || []}
                                        abilities={abilities}
                                    />
                                </DashboardErrorBoundary>
                            </div>
                            <div className="lg:col-span-4">
                                <DashboardErrorBoundary fallbackMessage="تعذر تحميل رسم التوزيع.">
                                    <BranchSalesChart
                                        distributionType={charts?.distributionType || 'branches'}
                                        rows={charts?.distribution || []}
                                    />
                                </DashboardErrorBoundary>
                            </div>
                        </div>
                    )}

                    {/* 5. المستحقات وتنبيهات المخزون والمتابعات */}
                    {(showDuesCard || showAlertsCard) && (
                        <div className={`grid grid-cols-1 ${showDuesCard && showAlertsCard ? 'lg:grid-cols-2' : ''} gap-6 mb-6`}>
                            {showDuesCard && (
                                <DashboardErrorBoundary fallbackMessage="تعذر تحميل جدول المستحقات.">
                                    <DuesTabsCard dues={dues} abilities={abilities} />
                                </DashboardErrorBoundary>
                            )}
                            {showAlertsCard && (
                                <DashboardErrorBoundary fallbackMessage="تعذر تحميل جدول التنبيهات.">
                                    <AlertsTabsCard alerts={alerts} abilities={abilities} />
                                </DashboardErrorBoundary>
                            )}
                        </div>
                    )}

                    {/* 6. قائمة العمليات المنتظرة ودليل الحسابات للمصرح لهم */}
                    <DashboardErrorBoundary fallbackMessage="تعذر تحميل العمليات المنتظرة.">
                        <PendingOperationsSection
                            pending={pending}
                            recentAccounts={recentAccounts}
                            abilities={abilities}
                        />
                    </DashboardErrorBoundary>
                </>
            )}
        </AppLayout>
    );
}
