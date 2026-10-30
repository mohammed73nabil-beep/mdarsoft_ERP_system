import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout';
import {
    TrendingUp,
    TrendingDown,
    DollarSign,
    Wallet,
    ArrowUpRight,
    ArrowDownLeft,
    Clock,
    FileText,
    Users,
    ShoppingCart,
    ShoppingBag,
    Warehouse,
    Package,
    BookOpen,
    Calculator,
    AlertCircle,
    ChevronLeft,
    PlusCircle
} from 'lucide-react';

export default function Dashboard({ stats, recentAccounts, modules }) {
    // إحصائيات فعلية من النظام (أصفار في حال انعدام الحركات)
    const kpis = stats || {
        totalRevenue: '0.00',
        totalExpenses: '0.00',
        netProfit: '0.00',
        cashBankBalance: '0.00',
        activeAccountsCount: 0,
        totalJournalsCount: 0
    };

    return (
        <AppLayout title="لوحة التحكم الرئيسية">
            <Head title="الرئيسية" />

            {/* ترويسة الصفحة مع التاريخ وأزرار الإجراءات السريعة */}
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 className="text-xl font-black text-slate-800 flex items-center gap-2">
                        <span>لوحة التحكم ومؤشرات الأداء المحاسبي</span>
                    </h2>
                    <p className="text-xs text-slate-500 mt-1">
                        نظرة شاملة ومباشرة على الوضع المالي، الحسابات، والعمليات التشغيلية للنظام
                    </p>
                </div>

                <div className="flex items-center gap-2.5 flex-wrap">
                    <Link
                        href="/accounting/journals"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-bold text-xs shadow-sm hover:shadow transition"
                    >
                        <PlusCircle size={16} />
                        <span>إضافة قيد يومي</span>
                    </Link>
                    <Link
                        href="/accounts"
                        className="flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-bold text-xs shadow-2xs transition"
                    >
                        <BookOpen size={16} className="text-[#1E6CB6]" />
                        <span>دليل الحسابات</span>
                    </Link>
                </div>
            </div>

            {/* بطاقات المؤشرات المالية الرئيسية (Financial KPI Cards) */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                {/* الإيرادات */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition group">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-xs font-bold text-slate-500">إجمالي الإيرادات</span>
                        <div className="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                            <TrendingUp size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-800 tracking-tight">
                        {kpis.totalRevenue} <span className="text-xs font-bold text-slate-400">ر.س</span>
                    </div>
                    <div className="flex items-center gap-1.5 mt-2.5 text-xs font-semibold text-emerald-600">
                        <span>إجمالي المبيعات المرحلة</span>
                    </div>
                </div>

                {/* المصروفات */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition group">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-xs font-bold text-slate-500">إجمالي المصروفات</span>
                        <div className="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-100">
                            <TrendingDown size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-800 tracking-tight">
                        {kpis.totalExpenses} <span className="text-xs font-bold text-slate-400">ر.س</span>
                    </div>
                    <div className="flex items-center gap-1.5 mt-2.5 text-xs font-semibold text-rose-600">
                        <span>إجمالي المصروفات التشغيلية</span>
                    </div>
                </div>

                {/* صافي الربح */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition group">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-xs font-bold text-slate-500">صافي الربح التقديري</span>
                        <div className="p-2.5 rounded-xl bg-blue-50 text-[#1E6CB6] border border-blue-100">
                            <DollarSign size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-800 tracking-tight">
                        {kpis.netProfit} <span className="text-xs font-bold text-slate-400">ر.س</span>
                    </div>
                    <div className="flex items-center gap-1.5 mt-2.5 text-xs font-semibold text-[#1E6CB6]">
                        <span>الإيرادات - المصروفات</span>
                    </div>
                </div>

                {/* النقدية وما في حكمها */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:shadow-md transition group">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-xs font-bold text-slate-500">رصيد النقدية والبنوك</span>
                        <div className="p-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-100">
                            <Wallet size={18} />
                        </div>
                    </div>
                    <div className="text-2xl font-black text-slate-800 tracking-tight">
                        {kpis.cashBankBalance} <span className="text-xs font-bold text-slate-400">ر.س</span>
                    </div>
                    <div className="flex items-center gap-1.5 mt-2.5 text-xs font-semibold text-amber-600">
                        <span>الخزينة + الحسابات البنكية</span>
                    </div>
                </div>
            </div>

            {/* شبكة أقسام النظام الـ 23 للوصول السريع */}
            <div className="mb-6">
                <div className="flex items-center justify-between mb-3">
                    <h3 className="text-base font-bold text-slate-800 flex items-center gap-2">
                        <div className="w-2.5 h-2.5 rounded-full bg-[#1E6CB6]"></div>
                        <span>الموديولات التشغيلية (الوصول السريع)</span>
                    </h3>
                    <span className="text-xs text-slate-500 font-semibold">23 موديول متكامل</span>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                    {[
                        { title: 'المبيعات', icon: ShoppingCart, link: '/sales', color: 'from-[#1E6CB6] to-[#15528A]' },
                        { title: 'المشتريات', icon: ShoppingBag, link: '/purchases', color: 'from-[#6366F1] to-[#4F46E5]' },
                        { title: 'المخازن', icon: Warehouse, link: '/inventory', color: 'from-[#10B981] to-[#059669]' },
                        { title: 'الحسابات والشجرة', icon: BookOpen, link: '/accounts', color: 'from-[#0284C7] to-[#0369A1]' },
                        { title: 'القيود والمحاسبة', icon: Calculator, link: '/accounting/journals', color: 'from-[#8B5CF6] to-[#7C3AED]' },
                        { title: 'المنتجات', icon: Package, link: '/products', color: 'from-[#F97316] to-[#EA580C]' },
                    ].map((mod, i) => {
                        const Icon = mod.icon;
                        return (
                            <Link
                                key={i}
                                href={mod.link}
                                className="group p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-[#1E6CB6]/50 hover:shadow-md transition flex flex-col items-center text-center shadow-2xs"
                            >
                                <div className={`w-12 h-12 rounded-xl bg-gradient-to-br ${mod.color} flex items-center justify-center text-white mb-2.5 shadow-sm group-hover:scale-105 transition duration-200`}>
                                    <Icon size={20} />
                                </div>
                                <span className="text-xs font-bold text-slate-700 group-hover:text-[#1E6CB6] transition">{mod.title}</span>
                            </Link>
                        );
                    })}
                </div>
            </div>

            {/* قسم تفاصيل الحسابات وحالة النظام */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* بطاقة الحسابات */}
                <div className="lg:col-span-2 bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs">
                    <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <h3 className="text-sm font-bold text-slate-800">دليل الحسابات النشطة</h3>
                            <p className="text-xs text-slate-500 mt-0.5">الحسابات المعرفة في شجرة الحسابات</p>
                        </div>
                        <Link href="/accounts" className="text-xs font-bold text-[#1E6CB6] hover:text-[#15528A] flex items-center gap-1 transition">
                            <span>عرض الدليل كاملاً</span>
                            <ChevronLeft size={14} />
                        </Link>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-50 text-slate-600 uppercase font-bold border-y border-slate-200">
                                <tr>
                                    <th className="py-3 px-4">كود الحساب</th>
                                    <th className="py-3 px-4">اسم الحساب</th>
                                    <th className="py-3 px-4">النوع</th>
                                    <th className="py-3 px-4">طبيعة الحساب</th>
                                    <th className="py-3 px-4 text-left">الحالة</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {(recentAccounts || []).map((acc) => (
                                    <tr key={acc.id} className="hover:bg-slate-50/80 transition">
                                        <td className="py-3 px-4 font-mono font-bold text-[#1E6CB6]">{acc.code}</td>
                                        <td className="py-3 px-4 font-bold text-slate-800">{acc.name || acc.name_ar}</td>
                                        <td className="py-3 px-4">
                                            <span className="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                {acc.type === 'asset' && 'أصول'}
                                                {acc.type === 'liability' && 'خصوم'}
                                                {acc.type === 'equity' && 'حقوق ملكية'}
                                                {acc.type === 'revenue' && 'إيرادات'}
                                                {acc.type === 'expense' && 'مصروفات'}
                                            </span>
                                        </td>
                                        <td className="py-3 px-4">
                                            <span className={`text-xs font-bold ${acc.nature === 'debit' ? 'text-emerald-600' : 'text-[#1E6CB6]'}`}>
                                                {acc.nature === 'debit' ? 'مدين' : 'دائن'}
                                            </span>
                                        </td>
                                        <td className="py-3 px-4 text-left">
                                            <span className="px-2 py-0.5 rounded-md text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-200 font-bold">نشط</span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* بطاقة التنبيهات وإرشادات العمل المحاسبي */}
                <div className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 shadow-2xs flex flex-col justify-between">
                    <div>
                        <h3 className="text-sm font-bold text-slate-800 mb-1 flex items-center gap-2">
                            <AlertCircle size={18} className="text-amber-500" />
                            <span>تنبيهات وتوجيهات محاسبية</span>
                        </h3>
                        <p className="text-xs text-slate-500 mb-4">
                            متابعة دقة البيانات وسلامة القيود المحاسبية
                        </p>

                        <div className="space-y-3">
                            <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                                <div className="w-2.5 h-2.5 rounded-full bg-emerald-500 mt-1 shrink-0"></div>
                                <div>
                                    <h4 className="text-xs font-bold text-slate-800">دليل الحسابات المعتمد</h4>
                                    <p className="text-xs text-slate-500 mt-0.5">تم تهيئة شجرة الحسابات الخماسية المعتمدة وفق وثيقة التصميم v3.</p>
                                </div>
                            </div>

                            <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                                <div className="w-2.5 h-2.5 rounded-full bg-[#1E6CB6] mt-1 shrink-0"></div>
                                <div>
                                    <h4 className="text-xs font-bold text-slate-800">الضريبة المضافة والزكاة</h4>
                                    <p className="text-xs text-slate-500 mt-0.5">تم تجهيز ضريبة القيمة المضافة 15% وحسابات المدخلات والمخرجات.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 pt-4 border-t border-slate-100">
                        <Link
                            href="/accounts"
                            className="w-full flex items-center justify-center gap-2 py-2 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition"
                        >
                            <span>استعراض شجرة الحسابات</span>
                            <ChevronLeft size={16} />
                        </Link>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
