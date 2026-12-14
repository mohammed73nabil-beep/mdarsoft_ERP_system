import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import ModalShell from '@/Components/Sales/ModalShell';
import {
    CheckCircle2,
    AlertTriangle,
    XCircle,
    Clock,
    HelpCircle,
    RefreshCw,
    Eye,
    FileCode2,
    Download,
    ShieldAlert,
    Search,
    Filter,
} from 'lucide-react';

const STATUS_META = {
    cleared: {
        label: 'معتمد (Clearance)',
        cls: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    reported: {
        label: 'مبلّغ (Reporting)',
        cls: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    accepted_with_warnings: {
        label: 'مقبول بتحذيرات',
        cls: 'bg-amber-50 text-amber-800 border-amber-200',
    },
    rejected: {
        label: 'مرفوض',
        cls: 'bg-red-50 text-red-700 border-red-200',
    },
    technical_failed: {
        label: 'فشل تقني',
        cls: 'bg-orange-50 text-orange-800 border-orange-200',
    },
    uncertain: {
        label: 'غير مؤكد (يتطلب مصالحة)',
        cls: 'bg-purple-50 text-purple-800 border-purple-200',
    },
    signed: {
        label: 'موقّع بانتظار الإرسال',
        cls: 'bg-blue-50 text-blue-700 border-blue-200',
    },
    pending: {
        label: 'قيد الانتظار',
        cls: 'bg-slate-100 text-slate-700 border-slate-200',
    },
    submitting: {
        label: 'قيد الإرسال',
        cls: 'bg-cyan-50 text-cyan-700 border-cyan-200',
    },
};

function Phase2StatusBadge({ status }) {
    const meta = STATUS_META[status] || STATUS_META.pending;
    return (
        <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border ${meta.cls}`}>
            {meta.label}
        </span>
    );
}

export default function Phase2Tab({
    phase2Kpis = {},
    phase2Documents = { data: [] },
    branches = [],
    filters = {},
    can = {},
}) {
    const [statusFilter, setStatusFilter] = useState(filters.p2_status || '');
    const [typeFilter, setTypeFilter] = useState(filters.p2_invoice_type || '');
    const [branchFilter, setBranchFilter] = useState(filters.p2_branch_id || '');
    const [searchVal, setSearchVal] = useState(filters.p2_search || '');

    const [detailsDoc, setDetailsDoc] = useState(null);
    const [xmlModal, setXmlModal] = useState({ open: false, doc: null, type: 'signed', content: '', loading: false, error: '' });
    const [reconcileDoc, setReconcileDoc] = useState(null);
    const [reconcileAction, setReconcileAction] = useState('confirm_accepted');
    const [reconcileNote, setReconcileNote] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const applyFilters = (overrides = {}) => {
        router.get(
            '/tax-zakat',
            {
                tab: 'phase2',
                p2_status: overrides.p2_status ?? statusFilter,
                p2_invoice_type: overrides.p2_invoice_type ?? typeFilter,
                p2_branch_id: overrides.p2_branch_id ?? branchFilter,
                p2_search: overrides.p2_search ?? searchVal,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const resetFilters = () => {
        setStatusFilter('');
        setTypeFilter('');
        setBranchFilter('');
        setSearchVal('');
        router.get('/tax-zakat', { tab: 'phase2' }, { preserveState: true, preserveScroll: true });
    };

    const handleRetry = (doc) => {
        if (!can.sync) return;
        const url =
            doc.document_type === 'SaleReturn'
                ? `/tax-zakat/returns/${doc.document_id}/sync`
                : `/tax-zakat/sales/${doc.document_id}/sync`;

        router.post(
            url,
            { egs_unit_id: doc.egs_unit_id },
            { preserveScroll: true }
        );
    };

    const openXmlPreview = async (doc, type) => {
        setXmlModal({ open: true, doc, type, content: '', loading: true, error: '' });
        try {
            const res = await fetch(`/tax-zakat/documents/${doc.id}/xml/${type}`, {
                headers: { Accept: 'application/xml, text/plain' },
            });
            if (!res.ok) {
                throw new Error(`تعذر تحميل ملف XML (HTTP ${res.status})`);
            }
            const text = await res.text();
            setXmlModal({ open: true, doc, type, content: text, loading: false, error: '' });
        } catch (err) {
            setXmlModal({
                open: true,
                doc,
                type,
                content: '',
                loading: false,
                error: err?.message || 'حدث خطأ أثناء تحميل ملف XML.',
            });
        }
    };

    const submitReconciliation = (e) => {
        e.preventDefault();
        if (!reconcileDoc || !can.sync) return;
        setSubmitting(true);
        router.post(
            `/tax-zakat/documents/${reconcileDoc.id}/reconcile`,
            {
                action: reconcileAction,
                note: reconcileNote,
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
                onSuccess: () => {
                    setReconcileDoc(null);
                    setReconcileNote('');
                },
            }
        );
    };

    const kpiItems = [
        {
            title: 'معتمد / مبلّغ',
            value: Number(phase2Kpis.cleared || 0) + Number(phase2Kpis.reported || 0),
            icon: CheckCircle2,
            cls: 'text-emerald-700 bg-emerald-50 border-emerald-200',
        },
        {
            title: 'مقبول بتحذيرات',
            value: phase2Kpis.accepted_with_warnings || 0,
            icon: AlertTriangle,
            cls: 'text-amber-700 bg-amber-50 border-amber-200',
        },
        {
            title: 'غير مؤكد (Uncertain)',
            value: phase2Kpis.uncertain || 0,
            icon: HelpCircle,
            cls: 'text-purple-700 bg-purple-50 border-purple-200',
        },
        {
            title: 'فشل تقني',
            value: phase2Kpis.technical_failed || 0,
            icon: ShieldAlert,
            cls: 'text-orange-700 bg-orange-50 border-orange-200',
        },
        {
            title: 'مرفوض',
            value: phase2Kpis.rejected || 0,
            icon: XCircle,
            cls: 'text-red-700 bg-red-50 border-red-200',
        },
        {
            title: 'قيد الانتظار / موقّع',
            value: phase2Kpis.pending_or_signed || 0,
            icon: Clock,
            cls: 'text-blue-700 bg-blue-50 border-blue-200',
        },
    ];

    const rows = phase2Documents?.data || [];

    return (
        <div className="space-y-4 text-sm">
            {/* بطاقات مؤشرات المرحلة الثانية */}
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                {kpiItems.map((item) => {
                    const Icon = item.icon;
                    return (
                        <div
                            key={item.title}
                            className="bg-white rounded-2xl border border-slate-200 shadow-2xs px-4 py-3 flex items-center justify-between gap-2"
                        >
                            <div>
                                <div className="text-xs font-bold text-slate-600">{item.title}</div>
                                <div className="text-xl font-extrabold text-slate-900 font-mono mt-1">
                                    {Number(item.value).toLocaleString('en-US')}
                                </div>
                            </div>
                            <div className={`w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 ${item.cls}`}>
                                <Icon className="w-4 h-4" />
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* شريط الفلاتر والبحث */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs p-4">
                <div className="flex flex-wrap items-end gap-3">
                    <div className="flex-1 min-w-[200px]">
                        <label className="block text-xs font-bold text-slate-600 mb-1">
                            بحث برقم المستند / UUID / ICV
                        </label>
                        <div className="relative">
                            <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={searchVal}
                                onChange={(e) => setSearchVal(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                placeholder="مثال: INV-0001 أو رقم ICV أو UUID"
                                className="w-full rounded-xl border border-slate-200 pr-9 pl-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="w-44">
                        <label className="block text-xs font-bold text-slate-600 mb-1">الحالة</label>
                        <select
                            value={statusFilter}
                            onChange={(e) => {
                                setStatusFilter(e.target.value);
                                applyFilters({ p2_status: e.target.value });
                            }}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">كل الحالات</option>
                            <option value="cleared">معتمد (Clearance)</option>
                            <option value="reported">مبلّغ (Reporting)</option>
                            <option value="accepted_with_warnings">مقبول بتحذيرات</option>
                            <option value="uncertain">غير مؤكد (Uncertain)</option>
                            <option value="technical_failed">فشل تقني</option>
                            <option value="rejected">مرفوض</option>
                            <option value="pending_or_signed">قيد الانتظار / موقّع</option>
                        </select>
                    </div>

                    <div className="w-40">
                        <label className="block text-xs font-bold text-slate-600 mb-1">النوع</label>
                        <select
                            value={typeFilter}
                            onChange={(e) => {
                                setTypeFilter(e.target.value);
                                applyFilters({ p2_invoice_type: e.target.value });
                            }}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">الكل</option>
                            <option value="standard">قياسية (B2B)</option>
                            <option value="simplified">مبسطة (B2C)</option>
                        </select>
                    </div>

                    <div className="w-44">
                        <label className="block text-xs font-bold text-slate-600 mb-1">الفرع</label>
                        <select
                            value={branchFilter}
                            onChange={(e) => {
                                setBranchFilter(e.target.value);
                                applyFilters({ p2_branch_id: e.target.value });
                            }}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">كل الفروع</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <button
                        type="button"
                        onClick={() => applyFilters()}
                        className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-bold text-white"
                        style={{ background: 'var(--color-action)' }}
                    >
                        <Filter className="w-4 h-4" />
                        تصفية
                    </button>

                    <button
                        type="button"
                        onClick={resetFilters}
                        className="px-3 py-2 rounded-xl text-sm font-bold border border-slate-200 text-slate-600 hover:bg-slate-50"
                    >
                        إعادة ضبط
                    </button>
                </div>
            </div>

            {/* جدول مستندات المرحلة الثانية */}
            <div className="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse text-sm">
                        <thead>
                            <tr className="bg-slate-50 border-b border-slate-200 text-slate-700 text-xs font-extrabold">
                                <th className="py-3 px-3">ICV</th>
                                <th className="py-3 px-3">المستند التجاري</th>
                                <th className="py-3 px-3">الفرع</th>
                                <th className="py-3 px-3">التصنيف</th>
                                <th className="py-3 px-3">المحاولة</th>
                                <th className="py-3 px-3">الحالة</th>
                                <th className="py-3 px-3">HTTP / الإعادة</th>
                                <th className="py-3 px-3">تاريخ الإرسال</th>
                                <th className="py-3 px-3 text-center">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={9} className="py-8 text-center text-slate-500">
                                        لا توجد مستندات مرحلة ثانية مطابقة لمعايير البحث الحالية.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((doc) => {
                                    const canRetry =
                                        can.sync && ['signed', 'technical_failed', 'rejected'].includes(doc.status);
                                    const canReconcile = can.sync && doc.status === 'uncertain';

                                    return (
                                        <tr key={doc.id} className="hover:bg-slate-50/70">
                                            <td className="py-2.5 px-3 font-mono font-bold text-slate-900">
                                                #{doc.icv}
                                            </td>
                                            <td className="py-2.5 px-3">
                                                <div className="font-bold text-slate-900 font-mono">
                                                    {doc.document_number}
                                                </div>
                                                <div className="text-xs text-slate-500">
                                                    {doc.document_type === 'SaleReturn' ? 'إشعار مرتجع (381)' : `فاتورة (${doc.invoice_type_code})`}
                                                </div>
                                            </td>
                                            <td className="py-2.5 px-3 text-slate-700">{doc.branch_name}</td>
                                            <td className="py-2.5 px-3">
                                                <span className="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">
                                                    {doc.invoice_type === 'standard' ? 'قياسية B2B' : 'مبسطة B2C'}
                                                </span>
                                            </td>
                                            <td className="py-2.5 px-3 font-mono text-slate-700">
                                                {doc.attempt_number}
                                            </td>
                                            <td className="py-2.5 px-3">
                                                <Phase2StatusBadge status={doc.status} />
                                            </td>
                                            <td className="py-2.5 px-3 font-mono text-xs text-slate-600">
                                                {doc.last_http_status ? `HTTP ${doc.last_http_status}` : '—'}
                                                {doc.send_retries > 0 ? ` (${doc.send_retries})` : ''}
                                            </td>
                                            <td className="py-2.5 px-3 font-mono text-xs text-slate-600">
                                                {doc.submitted_at || '—'}
                                            </td>
                                            <td className="py-2.5 px-3">
                                                <div className="flex flex-wrap items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => setDetailsDoc(doc)}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-100"
                                                        title="عرض التفاصيل والأخطاء"
                                                    >
                                                        <Eye className="w-3.5 h-3.5" />
                                                        تفاصيل
                                                    </button>

                                                    {doc.has_signed_xml && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openXmlPreview(doc, 'signed')}
                                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-blue-200 bg-blue-50 text-xs font-bold text-blue-700 hover:bg-blue-100"
                                                        >
                                                            <FileCode2 className="w-3.5 h-3.5" />
                                                            XML الموقّع
                                                        </button>
                                                    )}

                                                    {doc.has_cleared_xml && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openXmlPreview(doc, 'cleared')}
                                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-xs font-bold text-emerald-700 hover:bg-emerald-100"
                                                        >
                                                            <FileCode2 className="w-3.5 h-3.5" />
                                                            XML المعتمد
                                                        </button>
                                                    )}

                                                    {canRetry && (
                                                        <button
                                                            type="button"
                                                            onClick={() => handleRetry(doc)}
                                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-white"
                                                            style={{ background: 'var(--color-action)' }}
                                                        >
                                                            <RefreshCw className="w-3.5 h-3.5" />
                                                            إعادة محاولة آمنة
                                                        </button>
                                                    )}

                                                    {canReconcile && (
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setReconcileDoc(doc);
                                                                setReconcileAction('confirm_accepted');
                                                                setReconcileNote('');
                                                            }}
                                                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-xs font-bold text-white"
                                                        >
                                                            <HelpCircle className="w-3.5 h-3.5" />
                                                            مصالحة يدوية
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })
                            )}
                        </tbody>
                    </table>
                </div>

                {/* ترقيم الصفحات */}
                {phase2Documents?.links && phase2Documents.links.length > 3 && (
                    <div className="px-4 py-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div className="text-slate-600 font-mono">
                            عرض {phase2Documents.from || 0} - {phase2Documents.to || 0} من {phase2Documents.total || 0}
                        </div>
                        <div className="flex flex-wrap gap-1">
                            {phase2Documents.links.map((link, idx) => (
                                <button
                                    key={idx}
                                    type="button"
                                    disabled={!link.url || link.active}
                                    onClick={() => link.url && router.visit(link.url, { preserveState: true, preserveScroll: true })}
                                    className={`px-2.5 py-1 rounded-lg border text-xs font-bold ${
                                        link.active
                                            ? 'bg-blue-600 text-white border-blue-600'
                                            : link.url
                                            ? 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                            : 'bg-slate-50 text-slate-400 border-slate-200 cursor-not-allowed'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>

            {/* مودال تفاصيل المستند والتحذيرات والأخطاء */}
            <ModalShell
                open={Boolean(detailsDoc)}
                onClose={() => setDetailsDoc(null)}
                title={detailsDoc ? `تفاصيل مستند ZATCA — ICV #${detailsDoc.icv}` : ''}
                maxWidth="max-w-2xl"
            >
                {detailsDoc && (
                    <div className="space-y-4 text-sm">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                            <div>
                                <div className="text-xs font-bold text-slate-500">UUID</div>
                                <div className="font-mono text-xs text-slate-900 break-all mt-0.5">{detailsDoc.uuid}</div>
                            </div>
                            <div>
                                <div className="text-xs font-bold text-slate-500">رقم المستند / الحالة</div>
                                <div className="mt-0.5 flex items-center gap-2">
                                    <span className="font-mono font-bold">{detailsDoc.document_number}</span>
                                    <Phase2StatusBadge status={detailsDoc.status} />
                                </div>
                            </div>
                            <div>
                                <div className="text-xs font-bold text-slate-500">ICV / آخر كود HTTP</div>
                                <div className="font-mono text-xs text-slate-900 mt-0.5">
                                    ICV: {detailsDoc.icv} | HTTP: {detailsDoc.last_http_status || '—'}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs font-bold text-slate-500">Invoice Hash</div>
                                <div className="font-mono text-xs text-slate-900 break-all mt-0.5">{detailsDoc.invoice_hash}</div>
                            </div>
                            <div className="sm:col-span-2">
                                <div className="text-xs font-bold text-slate-500">Previous Invoice Hash (PIH)</div>
                                <div className="font-mono text-xs text-slate-900 break-all mt-0.5">{detailsDoc.pih}</div>
                            </div>
                        </div>

                        {detailsDoc.error_message && (
                            <div className="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
                                <div className="mb-1">رسالة الخطأ:</div>
                                <div className="font-normal">{detailsDoc.error_message}</div>
                            </div>
                        )}

                        {Array.isArray(detailsDoc.zatca_warnings) && detailsDoc.zatca_warnings.length > 0 && (
                            <div className="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
                                <div className="font-bold mb-1">تحذيرات الهيئة:</div>
                                <ul className="list-disc pr-4 space-y-1">
                                    {detailsDoc.zatca_warnings.map((w, i) => (
                                        <li key={i}>{typeof w === 'string' ? w : JSON.stringify(w)}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {detailsDoc.zatca_response && (
                            <div>
                                <div className="text-xs font-bold text-slate-600 mb-1">استجابة البوابة (منقّحة):</div>
                                <pre
                                    dir="ltr"
                                    className="bg-slate-900 text-slate-100 rounded-xl p-3 text-xs font-mono overflow-x-auto max-h-56"
                                >
                                    {JSON.stringify(detailsDoc.zatca_response, null, 2)}
                                </pre>
                            </div>
                        )}
                    </div>
                )}
            </ModalShell>

            {/* مودال معاينة وتنزيل XML */}
            <ModalShell
                open={xmlModal.open}
                onClose={() => setXmlModal({ open: false, doc: null, type: 'signed', content: '', loading: false, error: '' })}
                title={
                    xmlModal.doc
                        ? `معاينة ${xmlModal.type === 'cleared' ? 'XML المعتمد' : 'XML الموقّع'} — ${xmlModal.doc.document_number}`
                        : 'معاينة XML'
                }
                maxWidth="max-w-3xl"
            >
                <div className="space-y-3 text-sm">
                    {xmlModal.doc && (
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-mono text-slate-600">{xmlModal.doc.uuid}</span>
                            <a
                                href={`/tax-zakat/documents/${xmlModal.doc.id}/xml/${xmlModal.type}?download=1`}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white"
                                style={{ background: 'var(--color-action)' }}
                            >
                                <Download className="w-3.5 h-3.5" />
                                تنزيل ملف XML
                            </a>
                        </div>
                    )}

                    {xmlModal.loading && <div className="py-8 text-center text-slate-500">جاري تحميل محتوى XML...</div>}
                    {xmlModal.error && (
                        <div className="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                            {xmlModal.error}
                        </div>
                    )}
                    {!xmlModal.loading && !xmlModal.error && (
                        <pre
                            dir="ltr"
                            className="bg-slate-900 text-emerald-200 rounded-xl p-3 text-xs font-mono overflow-x-auto max-h-[55vh]"
                        >
                            {xmlModal.content}
                        </pre>
                    )}
                </div>
            </ModalShell>

            {/* مودال المصالحة اليدوية لحالة uncertain */}
            <ModalShell
                open={Boolean(reconcileDoc)}
                onClose={() => setReconcileDoc(null)}
                title={reconcileDoc ? `مصالحة يدوية لمستند غير مؤكد — ${reconcileDoc.document_number}` : ''}
                maxWidth="max-w-lg"
            >
                {reconcileDoc && (
                    <form onSubmit={submitReconciliation} className="space-y-4 text-sm">
                        <div className="p-3 rounded-xl bg-purple-50 border border-purple-200 text-purple-900 text-xs leading-relaxed">
                            انقطع الاتصال أثناء إرسال هذا المستند، لذلك يُمنع الإرسال الأعمى أو توليد رقم ICV جديد.
                            يرجى التحقق أولاً من بوابة فاتورة باستخدام UUID:
                            <div className="font-mono font-bold mt-1 break-all">{reconcileDoc.uuid}</div>
                        </div>

                        <div className="space-y-2">
                            <label className="flex items-start gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                                <input
                                    type="radio"
                                    name="reconcile_action"
                                    value="confirm_accepted"
                                    checked={reconcileAction === 'confirm_accepted'}
                                    onChange={() => setReconcileAction('confirm_accepted')}
                                    className="mt-1"
                                />
                                <div>
                                    <div className="font-bold text-slate-900">تأكيد القبول من بوابة فاتورة (confirm_accepted)</div>
                                    <div className="text-xs text-slate-600">
                                        المستند مقبول بالفعل في البوابة؛ تحديث الحالة محلياً دون إرسال HTTP جديد.
                                    </div>
                                </div>
                            </label>

                            <label className="flex items-start gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50">
                                <input
                                    type="radio"
                                    name="reconcile_action"
                                    value="retry_same_xml"
                                    checked={reconcileAction === 'retry_same_xml'}
                                    onChange={() => setReconcileAction('retry_same_xml')}
                                    className="mt-1"
                                />
                                <div>
                                    <div className="font-bold text-slate-900">إعادة إرسال نفس XML الموقّع (retry_same_xml)</div>
                                    <div className="text-xs text-slate-600">
                                        المستند غير موجود في البوابة؛ إعادة إرسال نفس UUID وICV وXML الموقّع بالضبط.
                                    </div>
                                </div>
                            </label>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-600 mb-1">ملاحظة المراجعة (اختياري)</label>
                            <textarea
                                value={reconcileNote}
                                onChange={(e) => setReconcileNote(e.target.value)}
                                rows={2}
                                placeholder="مثال: تم التحقق من بوابة فاتورة والمستند معتمد..."
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>

                        <div className="flex items-center justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={() => setReconcileDoc(null)}
                                className="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50"
                            >
                                إلغاء
                            </button>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-xs font-bold text-white disabled:opacity-60"
                            >
                                {submitting ? 'جاري التنفيذ...' : 'تنفيذ المصالحة'}
                            </button>
                        </div>
                    </form>
                )}
            </ModalShell>
        </div>
    );
}
