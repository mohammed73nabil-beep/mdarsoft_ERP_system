import React, { useState } from 'react';
import { Head, router, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency } from '@/Components/Sales/formatCurrency';
import {
    ArrowUpDown,
    Calendar,
    Building2,
    DollarSign,
    TrendingUp,
    TrendingDown,
    Printer,
    Filter,
    RotateCcw,
    ShoppingCart,
    ShoppingBag,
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

    const difference = Number(metrics.difference || 0);
    const isPositive = difference >= 0;

    return (
        <AppLayout title="تقرير المشتريات والمبيعات">
            <Head title="تقرير المشتريات والمبيعات" />

            <div className="space-y-6">
                {/* Header & Breadcrumbs */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1">
                            <Link href="/" className="hover:text-[#1E6CB6] transition">الرئيسية</Link>
                            <span>/</span>
                            <Link href="/sales/all" className="hover:text-[#1E6CB6] transition">المبيعات</Link>
                            <span>/</span>
                            <span className="text-slate-800 font-bold">مقارنة المشتريات والمبيعات</span>
                        </div>
                        <h1 className="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                            <div className="w-9 h-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#1E6CB6]">
                                <ArrowUpDown className="w-5 h-5" />
                            </div>
                            <span>مقارنة المشتريات والمبيعات</span>
                        </h1>
                        <p className="text-xs text-slate-500 mt-0.5">تحليل مقارن للمبيعات والمشتريات والمرتجعات وحصيلة النشاط الفعلي</p>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition"
                        >
                            <Printer className="w-4 h-4 text-slate-500" />
                            <span>طباعة التقرير</span>
                        </button>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs print:hidden">
                    <form onSubmit={handleFilter} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">الفرع</label>
                            <div className="relative">
                                <Building2 className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <select
                                    value={branchId}
                                    onChange={(e) => setBranchId(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                >
                                    <option value="">كل الفروع</option>
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>{b.name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    dir="ltr"
                                    lang="en-CA"
                                    value={dateFrom}
                                    onChange={(e) => setDateFrom(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                            <div className="relative">
                                <Calendar className="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    type="date"
                                    dir="ltr"
                                    lang="en-CA"
                                    value={dateTo}
                                    onChange={(e) => setDateTo(e.target.value)}
                                    className="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 pr-9 focus:ring-2 focus:ring-[#1E6CB6] focus:border-transparent outline-none transition"
                                />
                            </div>
                        </div>

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                className="flex-1 flex items-center justify-center gap-1.5 px-4 py-2 bg-[#1E6CB6] hover:bg-[#165896] text-white rounded-xl text-xs font-bold shadow-xs transition"
                            >
                                <Filter className="w-3.5 h-3.5" />
                                <span>تطبيق</span>
                            </button>
                            <button
                                type="button"
                                onClick={handleReset}
                                className="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1"
                            >
                                <RotateCcw className="w-3.5 h-3.5" />
                                <span>مسح</span>
                            </button>
                        </div>
                    </form>
                </div>

                {/* Net Difference Highlight Box (قسم الحصيلة الصافية طبقاً للمرجع) */}
                <div className={`p-6 rounded-2xl border shadow-2xs ${
                    isPositive 
                        ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' 
                        : 'bg-rose-50/70 border-rose-200 text-rose-900'
                }`}>
                    <div className="flex flex-col md:flex-row items-center justify-between gap-4">
                        <div className="flex items-center gap-3.5">
                            <div className={`w-12 h-12 rounded-xl flex items-center justify-center shrink-0 ${
                                isPositive ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'
                            }`}>
                                {isPositive ? <TrendingUp className="w-6 h-6" /> : <TrendingDown className="w-6 h-6" />}
                            </div>
                            <div>
                                <span className="text-xs font-bold text-slate-600 block">
                                    شاملة ((البيع - مرتجع المبيعات) - (شراء - مرتجع مشتريات))
                                </span>
                                <div className="flex items-center gap-4 mt-1">
                                    <div>
                                        <span className="text-[11px] text-slate-500 font-semibold">بيع - شراء: </span>
                                        <span className={`text-xl font-black font-mono ${difference >= 0 ? 'text-emerald-700' : 'text-rose-700'}`}>
                                            {formatCurrency(difference)}
                                        </span>
                                    </div>
                                    <div className="border-r border-slate-300 pr-4">
                                        <span className="text-[11px] text-slate-500 font-semibold">المبلغ المستحق (صافي الذمم): </span>
                                        <span className={`text-xl font-black font-mono ${(Number(metrics.total_sales_due || 0) - Number(metrics.total_purchases_due || 0)) >= 0 ? 'text-emerald-700' : 'text-rose-700'}`}>
                                            {formatCurrency(Number(metrics.total_sales_due || 0) - Number(metrics.total_purchases_due || 0))}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div className="text-xs font-bold px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">
                            {isPositive ? (
                                <span className="text-emerald-700 flex items-center gap-1.5">
                                    <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    فائض مبيعات على المشتريات (+)
                                </span>
                            ) : (
                                <span className="text-rose-700 flex items-center gap-1.5">
                                    <span className="w-2 h-2 rounded-full bg-rose-500"></span>
                                    عجز مبيعات مقابل المشتريات (-)
                                </span>
                            )}
                        </div>
                    </div>
                </div>

                {/* Grid Comparison: Purchases vs Sales */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {/* Sales Column */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-2xs">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2 text-emerald-600">
                                <ShoppingCart className="w-5 h-5" />
                                <h3 className="font-bold text-slate-900 text-sm">جانب المبيعات</h3>
                            </div>
                            <span className="text-xs px-2.5 py-0.5 bg-emerald-50 text-emerald-700 rounded-lg font-bold border border-emerald-200">
                                إيرادات
                            </span>
                        </div>

                        <div className="space-y-3">
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-slate-500">إجمالي المبيعات (شامل الضريبة):</span>
                                <span className="font-bold text-slate-900 font-mono">{formatCurrency(metrics.total_sales)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-slate-500">ضريبة المبيعات المحصلة (VAT):</span>
                                <span className="font-semibold text-slate-700 font-mono">{formatCurrency(metrics.total_sales_tax)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-rose-600 font-medium flex items-center gap-1">
                                    <Undo2 className="w-3.5 h-3.5" /> مرتجع المبيعات:
                                </span>
                                <span className="font-semibold text-rose-600 font-mono">-{formatCurrency(metrics.total_sale_returns)}</span>
                            </div>
                            <div className="flex justify-between items-center py-2.5 bg-emerald-50/60 px-3.5 rounded-xl border border-emerald-100 text-xs">
                                <span className="font-bold text-emerald-800">صافي المبيعات:</span>
                                <span className="text-sm font-black text-emerald-800 font-mono">{formatCurrency(metrics.net_sales)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs pt-1">
                                <span className="text-slate-500">المحصل الفعلي (المدفوع):</span>
                                <span className="font-bold text-emerald-700 font-mono">{formatCurrency(metrics.total_sales_paid)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 text-xs">
                                <span className="text-amber-700 font-semibold">المستحق المتبقي لدى العملاء:</span>
                                <span className="font-bold text-amber-700 font-mono">{formatCurrency(metrics.total_sales_due)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Purchases Column */}
                    <div className="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-2xs">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div className="flex items-center gap-2 text-blue-600">
                                <ShoppingBag className="w-5 h-5" />
                                <h3 className="font-bold text-slate-900 text-sm">جانب المشتريات</h3>
                            </div>
                            <span className="text-xs px-2.5 py-0.5 bg-blue-50 text-blue-700 rounded-lg font-bold border border-blue-200">
                                مصروفات وتكاليف
                            </span>
                        </div>

                        <div className="space-y-3">
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-slate-500">إجمالي المشتريات (شامل الضريبة):</span>
                                <span className="font-bold text-slate-900 font-mono">{formatCurrency(metrics.total_purchases)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-slate-500">ضريبة المشتريات المدفوعة (Input VAT):</span>
                                <span className="font-semibold text-slate-700 font-mono">{formatCurrency(metrics.total_purchases_tax)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs">
                                <span className="text-emerald-600 font-medium flex items-center gap-1">
                                    <Undo2 className="w-3.5 h-3.5" /> مرتجع المشتريات:
                                </span>
                                <span className="font-semibold text-emerald-600 font-mono">-{formatCurrency(metrics.total_purchase_returns)}</span>
                            </div>
                            <div className="flex justify-between items-center py-2.5 bg-blue-50/60 px-3.5 rounded-xl border border-blue-100 text-xs">
                                <span className="font-bold text-blue-800">صافي المشتريات:</span>
                                <span className="text-sm font-black text-blue-800 font-mono">{formatCurrency(metrics.net_purchases)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 border-b border-slate-100 text-xs pt-1">
                                <span className="text-slate-500">المسدد الفعلي للموردين:</span>
                                <span className="font-bold text-blue-700 font-mono">{formatCurrency(metrics.total_purchases_paid)}</span>
                            </div>
                            <div className="flex justify-between items-center py-1.5 text-xs">
                                <span className="text-rose-700 font-semibold">المستحق المتبقي للموردين:</span>
                                <span className="font-bold text-rose-700 font-mono">{formatCurrency(metrics.total_purchases_due)}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
