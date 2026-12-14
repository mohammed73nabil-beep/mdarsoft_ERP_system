import React from 'react';
import { Link } from '@inertiajs/react';
import {
    TrendingUp,
    ShoppingBag,
    Wallet,
    DollarSign,
    Monitor,
    Package,
    AlertTriangle,
    ArrowLeftRight,
    FileClock,
} from 'lucide-react';

export default function KpiCardsGrid({ stats = null, operationalStats = null, abilities = {} }) {
    // 1. بطاقات المدير والمحاسب (4 بطاقات مركزة)
    if (abilities?.view_finance && stats) {
        const profitPositive = Number(stats.grossProfitRaw || 0) >= 0;

        return (
            <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6" dir="rtl">
                {/* 1. صافي المبيعات */}
                <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-sm font-bold text-slate-600">صافي المبيعات (بدون ضريبة)</span>
                        <div className="p-2.5 rounded-xl bg-blue-50 text-[#1E6CB6] border border-blue-100">
                            <TrendingUp size={20} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-900 tabular-nums">
                        {stats.netSales} <span className="text-sm font-bold text-slate-500">ر.س</span>
                    </div>
                    <div className="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-sm">
                        <span className="text-slate-600 font-semibold">مبيعات اليوم:</span>
                        <span className="font-bold text-[#1E6CB6] tabular-nums">
                            {stats.todaySales} ر.س ({stats.todaySalesCount})
                        </span>
                    </div>
                </div>

                {/* 2. صافي المشتريات المستلمة */}
                <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-sm font-bold text-slate-600">صافي المشتريات المستلمة</span>
                        <div className="p-2.5 rounded-xl bg-amber-50 text-[#FF6A00] border border-amber-200">
                            <ShoppingBag size={20} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-900 tabular-nums">
                        {stats.netPurchases} <span className="text-sm font-bold text-slate-500">ر.س</span>
                    </div>
                    <div className="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-sm">
                        <span className="text-slate-600 font-semibold">أوامر بانتظار الاستلام:</span>
                        <span className="font-bold text-[#D97706] tabular-nums">
                            {stats.pendingReceiptCount} فاتورة
                        </span>
                    </div>
                </div>

                {/* 3. السيولة والتدفق النقدي */}
                <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-sm font-bold text-slate-600">رصيد النقدية والبنوك</span>
                        <div className="p-2.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <Wallet size={20} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-900 tabular-nums">
                        {stats.cashBankBalance} <span className="text-sm font-bold text-slate-500">ر.س</span>
                    </div>
                    <div className="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-sm gap-2">
                        <span className="text-emerald-700 font-bold tabular-nums">قبض: {stats.periodReceipts}</span>
                        <span className="text-rose-700 font-bold tabular-nums">صرف: {stats.periodPayments}</span>
                    </div>
                </div>

                {/* 4. مجمل ربح المبيعات (4100 - 5100) */}
                <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs hover:shadow-md transition">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-sm font-bold text-slate-600">مجمل ربح المبيعات</span>
                        <div className="p-2.5 rounded-xl bg-[#0B1F3A] text-white">
                            <DollarSign size={20} />
                        </div>
                    </div>
                    <div className={`text-2xl font-black tabular-nums ${profitPositive ? 'text-emerald-700' : 'text-rose-700'}`}>
                        {stats.grossProfit} <span className="text-sm font-bold text-slate-500">ر.س</span>
                    </div>
                    <div className="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-sm">
                        <span className="text-slate-600 font-semibold">قبل المصاريف (4100 − 5100)</span>
                        <span className="font-bold text-[#0B1F3A] tabular-nums">{stats.grossMargin}%</span>
                    </div>
                </div>
            </div>
        );
    }

    // 2. بطاقات تشغيلية غير مالية للكاشير / أمين المخزن
    if (!abilities?.view_finance && operationalStats) {
        const cashier = operationalStats?.cashier;
        const storekeeper = operationalStats?.storekeeper;

        return (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6" dir="rtl">
                {cashier && (
                    <>
                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">حالة وردية نقطة البيع</span>
                                <Monitor size={20} className="text-[#FF6A00]" />
                            </div>
                            <div className="text-xl font-black text-slate-900">
                                {cashier.openSessionNumber ? `مفتوحة (${cashier.openSessionNumber})` : 'لا توجد وردية مفتوحة'}
                            </div>
                            <div className="mt-3">
                                <Link href="/sales/pos" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                                    الانتقال إلى نقطة البيع ←
                                </Link>
                            </div>
                        </div>

                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">فواتير مبيعاتي اليوم</span>
                                <TrendingUp size={20} className="text-[#1E6CB6]" />
                            </div>
                            <div className="text-2xl font-black text-slate-900 tabular-nums">
                                {cashier.myTodayCount} <span className="text-sm font-bold text-slate-500">فاتورة</span>
                            </div>
                            <p className="text-sm text-slate-500 mt-2 font-medium">
                                الفواتير المعلقة: <strong className="tabular-nums">{cashier.heldDraftsCount}</strong>
                            </p>
                        </div>
                    </>
                )}

                {storekeeper && (
                    <>
                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">أصناف تحت حد إعادة الطلب</span>
                                <AlertTriangle size={20} className="text-[#FF6A00]" />
                            </div>
                            <div className="text-2xl font-black text-slate-900 tabular-nums">
                                {storekeeper.lowStockCount} <span className="text-sm font-bold text-slate-500">صنف</span>
                            </div>
                            <div className="mt-2">
                                <Link href="/inventory/reports/summary" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                                    استعراض ملخص المخزون ←
                                </Link>
                            </div>
                        </div>

                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">تحويلات واردة قيد الاستلام</span>
                                <ArrowLeftRight size={20} className="text-emerald-600" />
                            </div>
                            <div className="text-2xl font-black text-slate-900 tabular-nums">
                                {storekeeper.incomingTransfersCount} <span className="text-sm font-bold text-slate-500">تحويل</span>
                            </div>
                            <div className="mt-2">
                                <Link href="/inventory/transfers" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                                    إدارة التحويلات المخزنية ←
                                </Link>
                            </div>
                        </div>

                        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm font-bold text-slate-600">سندات مخزنية بحالة مسودة</span>
                                <FileClock size={20} className="text-[#1E6CB6]" />
                            </div>
                            <div className="text-2xl font-black text-slate-900 tabular-nums">
                                {storekeeper.draftVouchersCount} <span className="text-sm font-bold text-slate-500">سند</span>
                            </div>
                            <div className="mt-2">
                                <Link href="/inventory/opening-stock" className="text-sm font-bold text-[#1E6CB6] hover:underline">
                                    مراجعة السندات ←
                                </Link>
                            </div>
                        </div>
                    </>
                )}
            </div>
        );
    }

    return null;
}
