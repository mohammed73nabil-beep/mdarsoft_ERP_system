import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import { Lock, Unlock, CheckCircle2, AlertCircle, Calendar, Eye } from 'lucide-react';

export default function FiscalClosingIndex({
    fiscalYears = [],
    selectedFy = null,
    preClose = null,
    closingReport = null,
    can = {},
}) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const [nextFyId, setNextFyId] = useState('');

    const openOtherYears = fiscalYears.filter(
        (fy) => fy.status === 'open' && selectedFy && fy.id !== selectedFy.id
    );

    return (
        <AppLayout title="إدارة الفترات المالية والإقفال">
            <Head title="إدارة الفترات المالية والإقفال" />

            <PageHeader
                title="إدارة الفترات المالية وإقفال السنة"
                subtitle="إقفال الفترات الشهرية، التحقق من الجاهزية، والترحيل الختامي والافتتاحي"
                icon={Calendar}
            />

            <AccountingTabs active="closing" />

            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            {/* اختيار السنة المالية */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-5 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-3">
                    <label className="text-sm font-bold text-slate-700">السنة المالية:</label>
                    <select
                        value={selectedFy?.id || ''}
                        onChange={(e) => router.get('/accounting/closing', { fiscal_year_id: e.target.value })}
                        className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold"
                    >
                        {fiscalYears.map((fy) => (
                            <option key={fy.id} value={String(fy.id)}>
                                {fy.name} ({fy.status === 'closed' ? 'مغلقة' : 'مفتوحة'})
                            </option>
                        ))}
                    </select>
                </div>

                {selectedFy && !selectedFy.periods?.length && can.manage_periods && selectedFy.status === 'open' && (
                    <button
                        type="button"
                        onClick={() => router.post(`/accounting/closing/years/${selectedFy.id}/generate-periods`)}
                        className="px-4 py-2 rounded-xl text-white text-xs font-bold cursor-pointer"
                        style={{ background: 'var(--color-action)' }}
                    >
                        توليد الفترات الشهرية
                    </button>
                )}
            </div>

            {selectedFy && (
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {/* الفترات الشهرية */}
                    <div className="lg:col-span-7 bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                        <div className="px-5 py-3.5 border-b border-slate-200 font-black text-slate-800">
                            الفترات المالية ({selectedFy.name})
                        </div>
                        <table className="w-full text-right border-collapse text-sm">
                            <thead>
                                <tr className="text-xs font-bold border-b border-slate-200" style={{ background: 'var(--color-header-bg)', color: 'var(--color-header-text)' }}>
                                    <th className="px-3 py-3">الفترة</th>
                                    <th className="px-3 py-3">من - إلى</th>
                                    <th className="px-3 py-3">الحالة</th>
                                    <th className="px-3 py-3">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                {(selectedFy.periods || []).length > 0 ? selectedFy.periods.map((p) => (
                                    <tr key={p.id} className="border-b border-slate-100">
                                        <td className="px-3 py-2.5 font-mono font-bold text-slate-800">{p.name}</td>
                                        <td className="px-3 py-2.5 font-mono text-xs text-slate-600">{String(p.start_date).slice(0, 10)} / {String(p.end_date).slice(0, 10)}</td>
                                        <td className="px-3 py-2.5">
                                            {p.status === 'closed' ? (
                                                <span className="inline-flex px-2 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">مغلقة</span>
                                            ) : (
                                                <span className="inline-flex px-2 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700">مفتوحة</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2.5">
                                            {can.manage_periods && selectedFy.status === 'open' && (
                                                p.status === 'open' ? (
                                                    <button type="button" onClick={() => router.post(`/accounting/closing/periods/${p.id}/close`)} className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 text-xs font-bold cursor-pointer">
                                                        <Lock size={12} />
                                                        <span>إقفال</span>
                                                    </button>
                                                ) : (
                                                    <button type="button" onClick={() => router.post(`/accounting/closing/periods/${p.id}/reopen`)} className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
                                                        <Unlock size={12} />
                                                        <span>إعادة فتح</span>
                                                    </button>
                                                )
                                            )}
                                        </td>
                                    </tr>
                                )) : (
                                    <tr><td colSpan={4} className="px-6 py-8 text-center text-slate-500">لم يتم توليد فترات شهرية لهذه السنة.</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* إقفال السنة المالية */}
                    <div className="lg:col-span-5 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
                        <h2 className="text-base font-black text-slate-800 border-b border-slate-100 pb-2">
                            إقفال السنة المالية
                        </h2>

                        {preClose && (
                            <div className="space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <span className="text-slate-600 font-bold">قيود المسودة غير المرحلة:</span>
                                    <span className={`font-mono font-black ${preClose.draft_entries_count > 0 ? 'text-red-600' : 'text-emerald-700'}`}>
                                        {preClose.draft_entries_count}
                                    </span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-600 font-bold">الفترات المفتوحة:</span>
                                    <span className="font-mono font-bold">{preClose.open_periods_count}</span>
                                </div>
                            </div>
                        )}

                        {selectedFy.status === 'open' && can.close_year && (
                            <div className="space-y-3 pt-2 border-t border-slate-100">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 mb-1">ترحيل الأرصدة الافتتاحية إلى السنة التالية (اختياري)</label>
                                    <select value={nextFyId} onChange={(e) => setNextFyId(e.target.value)} className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                                        <option value="">إقفال ختامي فقط</option>
                                        {openOtherYears.map((fy) => (
                                            <option key={fy.id} value={String(fy.id)}>{fy.name}</option>
                                        ))}
                                    </select>
                                </div>
                                <button
                                    type="button"
                                    disabled={!preClose?.is_ready}
                                    onClick={() => router.post(`/accounting/closing/years/${selectedFy.id}/close`, { next_fiscal_year_id: nextFyId || undefined })}
                                    className="w-full px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold disabled:opacity-40 cursor-pointer"
                                >
                                    تنفيذ إقفال السنة المالية
                                </button>
                            </div>
                        )}

                        {closingReport?.closing_entries?.length > 0 && (
                            <div className="pt-3 border-t border-slate-100 space-y-2">
                                <h3 className="text-xs font-bold text-slate-500">القيود الختامية الناتجة:</h3>
                                {closingReport.closing_entries.map((je) => (
                                    <Link key={je.id} href={`/accounting/journals/${je.id}`} className="flex items-center justify-between p-2 rounded-xl bg-slate-50 hover:bg-slate-100 text-xs font-bold">
                                        <span className="font-mono text-[#1E6CB6]">{je.entry_number}</span>
                                        <span className="inline-flex items-center gap-1 text-slate-600"><Eye size={13} /> عرض</span>
                                    </Link>
                                ))}
                            </div>
                        )}

                        {closingReport?.opening_entries?.length > 0 && (
                            <div className="pt-3 border-t border-slate-100 space-y-2">
                                <h3 className="text-xs font-bold text-slate-500">القيود الافتتاحية المرحلة للسنة التالية:</h3>
                                {closingReport.opening_entries.map((je) => (
                                    <Link key={je.id} href={`/accounting/journals/${je.id}`} className="flex items-center justify-between p-2 rounded-xl bg-emerald-50/70 hover:bg-emerald-100/70 text-xs font-bold">
                                        <span className="font-mono text-emerald-700">
                                            {je.entry_number}
                                            {je.branch?.name ? ` — ${je.branch.name}` : ''}
                                        </span>
                                        <span className="inline-flex items-center gap-1 text-emerald-700"><Eye size={13} /> عرض</span>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
