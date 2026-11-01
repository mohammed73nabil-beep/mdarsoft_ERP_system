import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import {
    ArrowUpDown,
    Calendar,
    Building2,
    DollarSign,
    TrendingUp,
    TrendingDown,
    Printer,
    RefreshCw,
    AlertCircle,
    CheckCircle2,
    ShoppingBag,
    ShoppingCart,
    Undo2,
} from 'lucide-react';

export default function PurchasesAndSales({
    metrics = {},
    branches = [],
    filters = {},
}) {
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [dateFrom, setDateFrom] = useState(filters.date_from || '');
    const [dateTo, setDateTo] = useState(filters.date_to || '');

    const handleFilter = (e) => {
        if (e) e.preventDefault();
        router.get('/sales/purchases-and-sales', {
            branch_id: branchId,
            date_from: dateFrom,
            date_to: dateTo,
        }, { preserveState: true });
    };

    const handleReset = () => {
        setBranchId('');
        setDateFrom('');
        setDateTo('');
        router.get('/sales/purchases-and-sales', {}, { preserveState: true });
    };

    const formatCurrency = (val) => {
        return Number(val || 0).toLocaleString('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' ر.س';
    };

    const difference = Number(metrics.difference || 0);
    const isPositive = difference >= 0;

    return (
        <AppLayout title="تقرير المشتريات والمبيعات">
            <Head title="تقرير المشتريات والمبيعات" />

            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 bg-blue-500/10 rounded-xl border border-blue-500/20 text-blue-400">
                            <ArrowUpDown className="w-6 h-6" />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-white tracking-wide">مقارنة المشتريات والمبيعات</h1>
                            <p className="text-xs text-slate-400">تحليل مقارن للمبيعات والمشتريات والمرتجعات وحصيلة النشاط</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition shadow-sm"
                        >
                            <Printer className="w-4 h-4" />
                            طباعة التقرير
                        </button>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-slate-900 border border-slate-800 rounded-2xl p-4 print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">من تاريخ</label>
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-medium text-slate-400 mb-1.5">إلى تاريخ</label>
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-500 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-slate-200 pr-9 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold transition"
                            >
                                <RefreshCw className="w-4 h-4" />
                                تطبيق
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-medium border border-slate-700 transition"
                            >
                                إعادة تعيين
                            </button>
                        </div>
                    </form>
                </div>

                {/* Net Difference Highlight Box */}
                <div className={`p-6 rounded-2xl border ${isPositive ? 'bg-emerald-950/20 border-emerald-500/30 text-emerald-300' : 'bg-rose-950/20 border-rose-500/30 text-rose-300'}`}>
                    <div className="flex flex-col md:flex-row items-center justify-between gap-4">
                        <div className="flex items-center gap-3">
                            <div className={`p-3 rounded-2xl ${isPositive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400'}`}>
                                {isPositive ? <TrendingUp className="w-8 h-8" /> : <TrendingDown className="w-8 h-8" />}
                            </div>
                            <div>
                                <span className="text-xs uppercase font-bold tracking-wider text-slate-400">الحصيلة الإجمالية (صافي المبيعات - صافي المشتريات)</span>
                                <h2 className="text-2xl font-black text-white">{formatCurrency(Math.abs(difference))}</h2>
                            </div>
                        </div>
                        <div className="text-sm font-semibold px-4 py-2 rounded-xl bg-slate-900/80 border border-slate-800">
                            {isPositive ? (
                                <span className="text-emerald-400">فائض مبيعات على المشتريات (+)</span>
                            ) : (
                                <span className="text-rose-400">عجز مبيعات مقابل المشتريات (-)</span>
                            )}
                        </div>
                    </div>
                </div>

                {/* Grid Comparison: Purchases vs Sales */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {/* Sales Column */}
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 shadow-sm">
                        <div className="flex items-center justify-between border-b border-slate-800 pb-3">
                            <div className="flex items-center gap-2 text-emerald-400">
                                <ShoppingCart className="w-5 h-5" />
                                <h3 className="font-bold text-white text-base">جانب المبيعات</h3>
                            </div>
                            <span className="text-xs px-2.5 py-1 bg-emerald-500/10 text-emerald-400 rounded-lg font-medium border border-emerald-500/20">
                                إيرادات
                            </span>
                        </div>

                        <div className="space-y-3">
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-slate-400">إجمالي المبيعات (شامل الضريبة):</span>
                                <span className="font-bold text-white">{formatCurrency(metrics.total_sales)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-slate-400">ضريبة المبيعات المحصلة (VAT):</span>
                                <span className="font-semibold text-slate-300">{formatCurrency(metrics.total_sales_tax)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-rose-400 flex items-center gap-1">
                                    <Undo2 className="w-3.5 h-3.5" /> مرتجع المبيعات:
                                </span>
                                <span className="font-semibold text-rose-400">-{formatCurrency(metrics.total_sale_returns)}</span>
                            </div>
                            <div className="flex justify-between items-center py-2 bg-emerald-500/5 px-3 rounded-xl border border-emerald-500/10">
                                <span className="text-sm font-bold text-emerald-400">صافي المبيعات:</span>
                                <span className="text-base font-extrabold text-emerald-400">{formatCurrency(metrics.net_sales)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60 pt-2">
                                <span className="text-sm text-slate-400">المحصل الفعلي (المدفوع):</span>
                                <span className="font-semibold text-emerald-300">{formatCurrency(metrics.total_sales_paid)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5">
                                <span className="text-sm text-amber-400">المستحق المتبقي لدى العملاء:</span>
                                <span className="font-bold text-amber-400">{formatCurrency(metrics.total_sales_due)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Purchases Column */}
                    <div className="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 shadow-sm">
                        <div className="flex items-center justify-between border-b border-slate-800 pb-3">
                            <div className="flex items-center gap-2 text-cyan-400">
                                <ShoppingBag className="w-5 h-5" />
                                <h3 className="font-bold text-white text-base">جانب المشتريات</h3>
                            </div>
                            <span className="text-xs px-2.5 py-1 bg-cyan-500/10 text-cyan-400 rounded-lg font-medium border border-cyan-500/20">
                                مصروفات وتكاليف
                            </span>
                        </div>

                        <div className="space-y-3">
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-slate-400">إجمالي المشتريات (شامل الضريبة):</span>
                                <span className="font-bold text-white">{formatCurrency(metrics.total_purchases)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-slate-400">ضريبة المشتريات المدفوعة (Input VAT):</span>
                                <span className="font-semibold text-slate-300">{formatCurrency(metrics.total_purchases_tax)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60">
                                <span className="text-sm text-emerald-400 flex items-center gap-1">
                                    <Undo2 className="w-3.5 h-3.5" /> مرتجع المشتريات:
                                </span>
                                <span className="font-semibold text-emerald-400">-{formatCurrency(metrics.total_purchase_returns)}</span>
                            </div>
                            <div className="flex justify-between items-center py-2 bg-cyan-500/5 px-3 rounded-xl border border-cyan-500/10">
                                <span className="text-sm font-bold text-cyan-400">صافي المشتريات:</span>
                                <span className="text-base font-extrabold text-cyan-400">{formatCurrency(metrics.net_purchases)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-800/60 pt-2">
                                <span className="text-sm text-slate-400">المسدد الفعلي للموردين:</span>
                                <span className="font-semibold text-cyan-300">{formatCurrency(metrics.total_purchases_paid)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5">
                                <span className="text-sm text-rose-400">المستحق المتبقي للموردين:</span>
                                <span className="font-bold text-rose-400">{formatCurrency(metrics.total_purchases_due)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
