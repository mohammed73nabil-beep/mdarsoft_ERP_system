import React, { useMemo, useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import PageHeader from '@/Components/Sales/PageHeader';
import ModalShell from '@/Components/Sales/ModalShell';
import AccountingTabs from '@/Components/Accounting/AccountingTabs';
import {
    BookOpen,
    Plus,
    ChevronDown,
    ChevronLeft,
    Search,
    Folder,
    FileText,
    Edit3,
    Trash2,
    Power,
    FileSpreadsheet,
    Printer,
    ChevronsDownUp,
    ChevronsUpDown,
    AlertCircle,
    CheckCircle2,
    TrendingUp,
    Scale,
    Landmark,
    Wallet,
    RotateCcw,
    LayoutList,
    GitFork,
} from 'lucide-react';

const TYPE_OPTIONS = [
    { id: 'all', label: 'الكل' },
    { id: 'asset', label: '1 الأصول' },
    { id: 'liability', label: '2 الخصوم' },
    { id: 'equity', label: '3 حقوق الملكية' },
    { id: 'revenue', label: '4 الإيرادات' },
    { id: 'expense', label: '5 المصروفات' },
];

const TYPE_LABELS = {
    asset: 'أصول',
    liability: 'خصوم',
    equity: 'حقوق ملكية',
    revenue: 'إيرادات',
    expense: 'مصروفات',
};

function formatAmount(val) {
    const num = Number(val || 0);
    return (
        num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 4,
        }) + ' ر.س'
    );
}

function collectAllNodeIds(nodes, out = {}) {
    (nodes || []).forEach((n) => {
        out[n.id] = true;
        if (n.children && n.children.length > 0) {
            collectAllNodeIds(n.children, out);
        }
    });
    return out;
}

function collectDefaultExpanded(nodes, out = {}) {
    (nodes || []).forEach((n) => {
        if (Number(n.level) <= 2) {
            out[n.id] = true;
            if (n.children && n.children.length > 0) {
                collectDefaultExpanded(n.children, out);
            }
        }
    });
    return out;
}

function collectDescendantSet(node, set = new Set()) {
    if (!node) return set;
    set.add(node.id);
    (node.children || []).forEach((c) => collectDescendantSet(c, set));
    return set;
}

function findNodeById(nodes, id) {
    for (const node of nodes || []) {
        if (Number(node.id) === Number(id)) return node;
        const found = findNodeById(node.children, id);
        if (found) return found;
    }
    return null;
}

export default function AccountsIndex({
    accountsTree = [],
    flatAccounts = [],
    metrics = {},
    branches = [],
    filters = {},
    ledgerRoute = null,
    can = {},
}) {
    const { errors: pageErrors = {}, flash = {} } = usePage().props;

    const [searchTerm, setSearchTerm] = useState(filters?.search || '');
    const [selectedType, setSelectedType] = useState(filters?.type || 'all');
    const [statusFilter, setStatusFilter] = useState(filters?.is_active ?? 'all');
    const [selectedBranchId, setSelectedBranchId] = useState(filters?.branch_id || '');
    const [viewMode, setViewMode] = useState('tree');
    const [expandedNodes, setExpandedNodes] = useState(() => collectDefaultExpanded(accountsTree));

    const [formModalOpen, setFormModalOpen] = useState(false);
    const [editingAccount, setEditingAccount] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);

    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        code: '',
        name_ar: '',
        name_en: '',
        parent_id: '',
        type: 'asset',
        sub_account_type: '',
        account_detail: '',
        nature: 'debit',
        is_header: false,
        is_parent: false,
        is_active: true,
        description: '',
        opening_balance: '',
        opening_balance_type: 'debit',
        as_of_date: new Date().toISOString().slice(0, 10),
        branch_id: filters?.branch_id || '',
    });

    const toggleNode = (id) => {
        setExpandedNodes((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    const expandAll = () => {
        setExpandedNodes(collectAllNodeIds(accountsTree));
    };

    const collapseAll = () => {
        setExpandedNodes({});
    };

    const handleBranchChange = (branchId) => {
        setSelectedBranchId(branchId);
        router.get(
            '/accounts',
            {
                search: searchTerm || undefined,
                type: selectedType !== 'all' ? selectedType : undefined,
                is_active: statusFilter !== 'all' ? statusFilter : undefined,
                branch_id: branchId || undefined,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const resetFilters = () => {
        setSearchTerm('');
        setSelectedType('all');
        setStatusFilter('all');
        if (selectedBranchId) {
            handleBranchChange('');
        }
    };

    const openCreateModal = (presetParent = null) => {
        clearErrors();
        setEditingAccount(null);
        const parentType = presetParent ? presetParent.type : 'asset';
        const parentNature = presetParent
            ? presetParent.nature
            : parentType === 'asset' || parentType === 'expense'
                ? 'debit'
                : 'credit';

        setData({
            code: '',
            name_ar: '',
            name_en: '',
            parent_id: presetParent ? String(presetParent.id) : '',
            type: parentType,
            sub_account_type: '',
            account_detail: '',
            nature: parentNature,
            is_header: false,
            is_parent: false,
            is_active: true,
            description: '',
            opening_balance: '',
            opening_balance_type: parentNature,
            as_of_date: new Date().toISOString().slice(0, 10),
            branch_id: selectedBranchId || '',
        });
        setFormModalOpen(true);
    };

    const openEditModal = (account) => {
        clearErrors();
        setEditingAccount(account);
        setData({
            code: account.code || '',
            name_ar: account.name_ar || account.name || '',
            name_en: account.name_en || '',
            parent_id: account.parent_id ? String(account.parent_id) : '',
            type: account.type || 'asset',
            sub_account_type: account.sub_account_type || '',
            account_detail: account.account_detail || '',
            nature: account.nature || 'debit',
            is_header: Boolean(account.is_header),
            is_parent: Boolean(account.is_header),
            is_active: Boolean(account.is_active),
            description: account.description || '',
            opening_balance: '',
            opening_balance_type: account.nature || 'debit',
            as_of_date: new Date().toISOString().slice(0, 10),
            branch_id: selectedBranchId || '',
        });
        setFormModalOpen(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingAccount) {
            put(`/accounts/${editingAccount.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setFormModalOpen(false);
                    setEditingAccount(null);
                    reset();
                },
            });
        } else {
            post('/accounts', {
                preserveScroll: true,
                onSuccess: () => {
                    setFormModalOpen(false);
                    reset();
                },
            });
        }
    };

    const handleToggleActive = (account) => {
        router.post(
            `/accounts/${account.id}/toggle-active`,
            {},
            { preserveScroll: true }
        );
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/accounts/${deleteTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteTarget(null),
            onFinish: () => setDeleteTarget(null),
        });
    };

    const buildCsvExportUrl = () => {
        const params = new URLSearchParams();
        params.set('export', 'csv');
        if (searchTerm.trim()) params.set('search', searchTerm.trim());
        if (selectedType && selectedType !== 'all') params.set('type', selectedType);
        if (statusFilter !== 'all') params.set('is_active', statusFilter);
        if (selectedBranchId) params.set('branch_id', selectedBranchId);
        return `/accounts?${params.toString()}`;
    };

    const matchesNode = (node) => {
        const q = searchTerm.trim().toLowerCase();
        const searchOk =
            !q ||
            (node.code && node.code.toLowerCase().includes(q)) ||
            (node.name_ar && node.name_ar.toLowerCase().includes(q)) ||
            (node.name_en && node.name_en.toLowerCase().includes(q)) ||
            (node.name && node.name.toLowerCase().includes(q));

        const typeOk = selectedType === 'all' || node.type === selectedType;
        const statusOk =
            statusFilter === 'all' ||
            (statusFilter === '1' && node.is_active) ||
            (statusFilter === '0' && !node.is_active);

        if (searchOk && typeOk && statusOk) return true;
        if (node.children && node.children.length > 0) {
            return node.children.some(matchesNode);
        }
        return false;
    };

    const excludedParentIds = useMemo(() => {
        if (!editingAccount) return new Set();
        const targetNode = findNodeById(accountsTree, editingAccount.id);
        return collectDescendantSet(targetNode, new Set([editingAccount.id]));
    }, [editingAccount, accountsTree]);

    const availableParents = useMemo(() => {
        return (flatAccounts || []).filter((acc) => {
            if (acc.level >= 5) return false;
            if (acc.has_journal_lines) return false;
            if (excludedParentIds.has(acc.id)) return false;
            return true;
        });
    }, [flatAccounts, excludedParentIds]);

    const hasActiveFilter = Boolean(
        searchTerm.trim() || selectedType !== 'all' || statusFilter !== 'all'
    );

    const renderRows = (nodes, depth = 0) => {
        const rows = [];
        (nodes || [])
            .filter(matchesNode)
            .forEach((node) => {
                const hasChildren = Boolean(node.children && node.children.length > 0);
                const isExpanded = hasActiveFilter ? true : Boolean(expandedNodes[node.id]);

                const deleteBlockReason = node.is_system
                    ? 'حساب نظامي لا يمكن حذفه'
                    : node.children_count > 0
                        ? 'حساب تندرج تحته حسابات فرعية'
                        : node.has_journal_lines
                            ? 'حساب مرتبط بقيود يومية'
                            : node.has_operational_links
                                ? 'حساب مرتبط بخزينة/بنك/ضريبة/منتج'
                                : '';

                const toggleBlockReason = node.is_system
                    ? 'لا يمكن تعطيل الحساب النظامي الأساسي'
                    : '';

                rows.push(
                    <tr
                        key={node.id}
                        className={`border-b border-slate-200/80 transition hover:bg-blue-50/40 ${
                            node.is_header ? 'bg-slate-50/90 font-semibold' : 'bg-white'
                        } ${!node.is_active ? 'opacity-65' : ''}`}
                    >
                        {/* الكود */}
                        <td className="px-3 py-2.5 whitespace-nowrap">
                            <span className="font-mono text-xs font-bold px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 border border-slate-200">
                                {node.code}
                            </span>
                        </td>

                        {/* اسم الحساب والشجرة */}
                        <td className="px-3 py-2.5 min-w-[260px]">
                            <div
                                className="flex items-center gap-2"
                                style={{ paddingRight: `${depth * 22}px` }}
                            >
                                {hasChildren ? (
                                    <button
                                        type="button"
                                        onClick={() => toggleNode(node.id)}
                                        className="p-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/70 transition print:hidden"
                                        title={isExpanded ? 'طي الفرع' : 'توسيع الفرع'}
                                    >
                                        {isExpanded ? <ChevronDown size={16} /> : <ChevronLeft size={16} />}
                                    </button>
                                ) : (
                                    <span className="w-6 inline-flex justify-center text-slate-300">•</span>
                                )}

                                <span
                                    className="p-1.5 rounded-lg shrink-0"
                                    style={
                                        node.is_header
                                            ? {
                                                  background: 'var(--color-action-light)',
                                                  color: 'var(--color-action)',
                                              }
                                            : {
                                                  background: '#F1F5F9',
                                                  color: '#475569',
                                              }
                                    }
                                >
                                    {node.is_header ? <Folder size={15} /> : <FileText size={15} />}
                                </span>

                                <div className="min-w-0">
                                    <div className="text-sm font-bold text-slate-900 truncate">
                                        {node.name_ar}
                                    </div>
                                    {node.name_en && (
                                        <div className="text-xs text-slate-500 truncate">
                                            {node.name_en}
                                        </div>
                                    )}
                                </div>
                            </div>
                        </td>

                        {/* المستوى */}
                        <td className="px-3 py-2.5 text-center whitespace-nowrap">
                            <span className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 font-mono">
                                L{node.level}
                            </span>
                        </td>

                        {/* النوع */}
                        <td className="px-3 py-2.5 whitespace-nowrap text-xs font-semibold text-slate-700">
                            {TYPE_LABELS[node.type] || node.type}
                        </td>

                        {/* الطبيعة */}
                        <td className="px-3 py-2.5 whitespace-nowrap">
                            <span
                                className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border"
                                style={
                                    node.nature === 'debit'
                                        ? {
                                              background: 'var(--color-badge-paid-bg)',
                                              color: 'var(--color-badge-paid-text)',
                                              borderColor: 'var(--color-badge-paid-border)',
                                          }
                                        : {
                                              background: 'var(--color-badge-sent-bg)',
                                              color: 'var(--color-badge-sent-text)',
                                              borderColor: 'var(--color-badge-sent-border)',
                                          }
                                }
                            >
                                {node.nature === 'debit' ? 'مدين' : 'دائن'}
                            </span>
                        </td>

                        {/* التصنيف */}
                        <td className="px-3 py-2.5 whitespace-nowrap">
                            <span
                                className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border"
                                style={
                                    node.is_header
                                        ? {
                                              background: 'var(--color-badge-partial-bg)',
                                              color: 'var(--color-badge-partial-text)',
                                              borderColor: 'var(--color-badge-partial-border)',
                                          }
                                        : node.is_system
                                            ? {
                                                  background: 'var(--color-badge-confirmed-bg)',
                                                  color: 'var(--color-badge-confirmed-text)',
                                                  borderColor: 'var(--color-badge-confirmed-border)',
                                              }
                                            : {
                                                  background: 'var(--color-badge-draft-bg)',
                                                  color: 'var(--color-badge-draft-text)',
                                                  borderColor: 'var(--color-badge-draft-border)',
                                              }
                                }
                            >
                                {node.is_header ? 'رئيسي تجميعي' : node.is_system ? 'فرعي نظامي' : 'فرعي'}
                            </span>
                        </td>

                        {/* إجمالي مدين */}
                        <td className="px-3 py-2.5 whitespace-nowrap font-mono text-xs text-slate-700">
                            {formatAmount(node.debit_total)}
                        </td>

                        {/* إجمالي دائن */}
                        <td className="px-3 py-2.5 whitespace-nowrap font-mono text-xs text-slate-700">
                            {formatAmount(node.credit_total)}
                        </td>

                        {/* الرصيد الفعلي */}
                        <td className="px-3 py-2.5 whitespace-nowrap font-mono text-xs font-bold">
                            <span
                                className={
                                    Number(node.natural_balance) < 0
                                        ? 'text-red-700'
                                        : Number(node.natural_balance) > 0
                                            ? 'text-emerald-700'
                                            : 'text-slate-500'
                                }
                            >
                                {formatAmount(node.natural_balance)}
                            </span>
                        </td>

                        {/* الحالة */}
                        <td className="px-3 py-2.5 whitespace-nowrap">
                            <span
                                className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold border"
                                style={
                                    node.is_active
                                        ? {
                                              background: 'var(--color-badge-paid-bg)',
                                              color: 'var(--color-badge-paid-text)',
                                              borderColor: 'var(--color-badge-paid-border)',
                                          }
                                        : {
                                              background: 'var(--color-badge-unpaid-bg)',
                                              color: 'var(--color-badge-unpaid-text)',
                                              borderColor: 'var(--color-badge-unpaid-border)',
                                          }
                                }
                            >
                                {node.is_active ? 'نشط' : 'معطل'}
                            </span>
                        </td>

                        {/* الإجراءات */}
                        <td className="px-3 py-2.5 whitespace-nowrap print:hidden">
                            <div className="flex items-center gap-1.5">
                                {can.create && node.is_header && node.level < 5 && (
                                    <button
                                        type="button"
                                        onClick={() => openCreateModal(node)}
                                        className="px-2 py-1 rounded-lg text-xs font-bold border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 transition flex items-center gap-1"
                                        title="إضافة حساب فرعي تحت هذا الحساب"
                                    >
                                        <Plus size={14} />
                                        <span>فرع</span>
                                    </button>
                                )}

                                {can.edit && (
                                    <button
                                        type="button"
                                        onClick={() => openEditModal(node)}
                                        className="p-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 transition"
                                        title="تعديل الحساب"
                                    >
                                        <Edit3 size={14} />
                                    </button>
                                )}

                                {can.toggle_active && (
                                    <button
                                        type="button"
                                        disabled={Boolean(toggleBlockReason)}
                                        onClick={() => handleToggleActive(node)}
                                        className={`p-1.5 rounded-lg border transition ${
                                            toggleBlockReason
                                                ? 'border-slate-200 bg-slate-100 text-slate-300 cursor-not-allowed'
                                                : node.is_active
                                                    ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
                                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                        }`}
                                        title={
                                            toggleBlockReason ||
                                            (node.is_active ? 'تعطيل الحساب' : 'تفعيل الحساب')
                                        }
                                    >
                                        <Power size={14} />
                                    </button>
                                )}

                                {can.delete && (
                                    <button
                                        type="button"
                                        disabled={Boolean(deleteBlockReason)}
                                        onClick={() => setDeleteTarget(node)}
                                        className={`p-1.5 rounded-lg border transition ${
                                            deleteBlockReason
                                                ? 'border-slate-200 bg-slate-100 text-slate-300 cursor-not-allowed'
                                                : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100'
                                        }`}
                                        title={deleteBlockReason || 'حذف الحساب'}
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                )}

                                {ledgerRoute ? (
                                    <Link
                                        href={`${ledgerRoute}?account_id=${node.id}`}
                                        className="px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 text-xs font-semibold transition"
                                        title="عرض كشف حركة الحساب"
                                    >
                                        كشف الحركة
                                    </Link>
                                ) : (
                                    <span
                                        className="px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-400 text-xs font-semibold cursor-not-allowed"
                                        title="كشف حركة الحساب يتوفر عند تفعيل دفعة التقارير المالية"
                                    >
                                        كشف الحركة
                                    </span>
                                )}
                            </div>
                        </td>
                    </tr>
                );

                if (hasChildren && isExpanded) {
                    rows.push(...renderRows(node.children, depth + 1));
                }
            });

        return rows;
    };

    const renderedRows = renderRows(accountsTree);

    const filteredFlatAccounts = useMemo(() => {
        const q = searchTerm.trim().toLowerCase();
        return (flatAccounts || []).filter((acc) => {
            const searchOk =
                !q ||
                (acc.code && acc.code.toLowerCase().includes(q)) ||
                (acc.name_ar && acc.name_ar.toLowerCase().includes(q)) ||
                (acc.name_en && acc.name_en.toLowerCase().includes(q)) ||
                (acc.name && acc.name.toLowerCase().includes(q));
            const typeOk = selectedType === 'all' || acc.type === selectedType;
            const statusOk =
                statusFilter === 'all' ||
                (statusFilter === '1' && acc.is_active) ||
                (statusFilter === '0' && !acc.is_active);
            return searchOk && typeOk && statusOk;
        });
    }, [flatAccounts, searchTerm, selectedType, statusFilter]);

    return (
        <AppLayout title="دليل الحسابات (شجرة الحسابات)">
            <Head title="دليل الحسابات" />

            <PageHeader
                title="دليل الحسابات المحاسبي (شجرة الحسابات)"
                icon={BookOpen}
                breadcrumb="الحسابات / دليل الحسابات"
                actions={
                    <>
                        <div className="inline-flex rounded-xl border border-slate-200 bg-white p-0.5 shadow-2xs">
                            <button
                                type="button"
                                onClick={() => setViewMode('tree')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 ${
                                    viewMode === 'tree' ? 'text-white' : 'text-slate-700 hover:bg-slate-50'
                                }`}
                                style={viewMode === 'tree' ? { background: 'var(--color-action)' } : undefined}
                            >
                                <GitFork size={14} />
                                <span>عرض شجرة</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 ${
                                    viewMode === 'table' ? 'text-white' : 'text-slate-700 hover:bg-slate-50'
                                }`}
                                style={viewMode === 'table' ? { background: 'var(--color-action)' } : undefined}
                            >
                                <LayoutList size={14} />
                                <span>عرض جدول</span>
                            </button>
                        </div>
                        {viewMode === 'tree' && (
                            <>
                                <button
                                    type="button"
                                    onClick={expandAll}
                                    className="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shadow-2xs"
                                >
                                    <ChevronsUpDown size={15} />
                                    <span>فتح الكل</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={collapseAll}
                                    className="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shadow-2xs"
                                >
                                    <ChevronsDownUp size={15} />
                                    <span>إغلاق الكل</span>
                                </button>
                            </>
                        )}
                        <a
                            href={buildCsvExportUrl()}
                            className="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shadow-2xs"
                        >
                            <FileSpreadsheet size={15} className="text-emerald-600" />
                            <span>تصدير CSV</span>
                        </a>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 shadow-2xs print:hidden"
                        >
                            <Printer size={15} />
                            <span>طباعة</span>
                        </button>
                        {can.create && (
                            <button
                                type="button"
                                onClick={() => openCreateModal(null)}
                                className="px-4 py-2 rounded-xl text-white text-xs font-bold shadow-2xs transition flex items-center gap-1.5"
                                style={{ background: 'var(--color-action)' }}
                                onMouseEnter={(e) =>
                                    (e.currentTarget.style.background = 'var(--color-action-hover)')
                                }
                                onMouseLeave={(e) =>
                                    (e.currentTarget.style.background = 'var(--color-action)')
                                }
                            >
                                <Plus size={16} />
                                <span>إضافة حساب جديد</span>
                            </button>
                        )}
                    </>
                }
            />

            <AccountingTabs active="accounts" />

            {/* تنبيهات النجاح والأخطاء */}
            {flash?.success && (
                <div className="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                    <CheckCircle2 size={18} className="text-emerald-600 shrink-0" />
                    <span>{flash.success}</span>
                </div>
            )}

            {(pageErrors?.error || Object.keys(pageErrors || {}).length > 0) && !formModalOpen && (
                <div className="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold flex items-center gap-2">
                    <AlertCircle size={18} className="text-red-600 shrink-0" />
                    <span>{pageErrors.error || Object.values(pageErrors)[0]}</span>
                </div>
            )}

            {/* بطاقات ملخص دليل الحسابات والأرصدة الفعلية */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                    <div
                        className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                        style={{
                            background: 'var(--color-action-light)',
                            color: 'var(--color-action)',
                            border: '1px solid var(--color-action-border)',
                        }}
                    >
                        <Landmark className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-xs font-semibold block">إجمالي الأصول</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {formatAmount(metrics?.assets)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                    <div className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 bg-amber-50 text-amber-700 border border-amber-200">
                        <Scale className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-xs font-semibold block">إجمالي الخصوم</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {formatAmount(metrics?.liabilities)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                    <div className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 bg-indigo-50 text-indigo-700 border border-indigo-200">
                        <Wallet className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-xs font-semibold block">حقوق الملكية</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {formatAmount(metrics?.equity)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                    <div className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <TrendingUp className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-xs font-semibold block">الإيرادات مقابل المصروفات</span>
                        <span className="text-xs font-mono font-bold text-emerald-700 block mt-0.5">
                            + {formatAmount(metrics?.revenue)}
                        </span>
                        <span className="text-xs font-mono font-bold text-red-700 block">
                            - {formatAmount(metrics?.expense)}
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center gap-3">
                    <div className="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 bg-slate-100 text-slate-700 border border-slate-200">
                        <BookOpen className="w-5 h-5" />
                    </div>
                    <div>
                        <span className="text-slate-500 text-xs font-semibold block">إجمالي الحسابات</span>
                        <span className="text-base font-mono font-bold text-slate-900 block mt-0.5">
                            {metrics?.total_accounts ?? flatAccounts.length}
                        </span>
                        <span className="text-xs text-slate-500 block">
                            تجميعي {metrics?.header_count ?? 0} | فرعي {metrics?.leaf_count ?? 0}
                        </span>
                    </div>
                </div>
            </div>

            {/* شريط البحث والفلاتر */}
            <div className="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs mb-6 space-y-4 print:hidden">
                <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div className="md:col-span-5">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">
                            بحث بالكود أو الاسم العربي أو الإنجليزي
                        </label>
                        <div className="relative">
                            <Search className="w-4 h-4 text-slate-400 absolute right-3 top-2.5" />
                            <input
                                type="text"
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                placeholder="مثال: 1111 أو الصندوق أو Cash..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl pr-9 pl-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-blue-500 focus:outline-none transition"
                            />
                        </div>
                    </div>

                    <div className="md:col-span-3">
                        <label className="text-xs font-bold text-slate-700 mb-1 block">حالة النشاط</label>
                        <select
                            value={statusFilter}
                            onChange={(e) => setStatusFilter(e.target.value)}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition"
                        >
                            <option value="all">جميع الحالات</option>
                            <option value="1">نشط فقط</option>
                            <option value="0">معطل فقط</option>
                        </select>
                    </div>

                    {can.view_all_branches && branches.length > 0 && (
                        <div className="md:col-span-3">
                            <label className="text-xs font-bold text-slate-700 mb-1 block">
                                عرض الأرصدة حسب الفرع
                            </label>
                            <select
                                value={selectedBranchId}
                                onChange={(e) => handleBranchChange(e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition"
                            >
                                <option value="">كل الفروع</option>
                                {branches.map((b) => (
                                    <option key={b.id} value={String(b.id)}>
                                        {b.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                    <div className="md:col-span-1 flex justify-end">
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="w-full md:w-auto px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-bold transition flex items-center justify-center gap-1"
                            title="إعادة ضبط الفلاتر"
                        >
                            <RotateCcw size={14} />
                            <span>إعادة</span>
                        </button>
                    </div>
                </div>

                {/* تبويبات نوع الحساب */}
                <div className="flex items-center gap-2 flex-wrap pt-1 border-t border-slate-100">
                    {TYPE_OPTIONS.map((tab) => {
                        const active = selectedType === tab.id;
                        return (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setSelectedType(tab.id)}
                                className={`px-3.5 py-1.5 rounded-xl text-xs font-bold transition border ${
                                    active
                                        ? 'text-white shadow-2xs'
                                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'
                                }`}
                                style={
                                    active
                                        ? {
                                              background: 'var(--color-action)',
                                              borderColor: 'var(--color-action)',
                                          }
                                        : undefined
                                }
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>
            </div>

            {/* جدول شجرة الحسابات الخماسية */}
            <div className="bg-white border border-slate-200/90 rounded-2xl shadow-2xs overflow-hidden">
                <div className="overflow-x-auto">
                    <table className="w-full text-right border-collapse">
                        <thead>
                            <tr
                                className="text-xs font-bold border-b border-slate-200"
                                style={{
                                    background: 'var(--color-header-bg)',
                                    color: 'var(--color-header-text)',
                                }}
                            >
                                <th className="px-3 py-3 whitespace-nowrap">الكود</th>
                                <th className="px-3 py-3 whitespace-nowrap">اسم الحساب (الشجرة)</th>
                                <th className="px-3 py-3 text-center whitespace-nowrap">المستوى</th>
                                <th className="px-3 py-3 whitespace-nowrap">النوع</th>
                                <th className="px-3 py-3 whitespace-nowrap">الطبيعة</th>
                                <th className="px-3 py-3 whitespace-nowrap">التصنيف</th>
                                <th className="px-3 py-3 whitespace-nowrap">إجمالي المدين</th>
                                <th className="px-3 py-3 whitespace-nowrap">إجمالي الدائن</th>
                                <th className="px-3 py-3 whitespace-nowrap">الرصيد الحالي</th>
                                <th className="px-3 py-3 whitespace-nowrap">الحالة</th>
                                <th className="px-3 py-3 whitespace-nowrap print:hidden">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            {viewMode === 'tree' ? (
                                renderedRows.length > 0 ? (
                                    renderedRows
                                ) : (
                                    <tr>
                                        <td colSpan={11} className="px-6 py-12 text-center text-sm text-slate-500">
                                            لا توجد حسابات مطابقة لمعايير البحث الحالية.
                                        </td>
                                    </tr>
                                )
                            ) : filteredFlatAccounts.length > 0 ? (
                                filteredFlatAccounts.map((node) => (
                                    <tr key={node.id} className="border-b border-slate-100 hover:bg-slate-50/70 transition text-xs">
                                        <td className="px-3 py-2.5 font-mono font-bold text-slate-800 whitespace-nowrap">{node.code}</td>
                                        <td className="px-3 py-2.5 font-bold text-slate-800">
                                            <div>{node.name_ar}</div>
                                            {node.parent_name && (
                                                <span className="text-[11px] font-normal text-slate-400">تابع لـ: {node.parent_name}</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2.5 text-center whitespace-nowrap">
                                            <span className="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 font-mono">
                                                L{node.level}
                                            </span>
                                        </td>
                                        <td className="px-3 py-2.5 whitespace-nowrap font-semibold text-slate-700">{TYPE_LABELS[node.type] || node.type}</td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">{node.nature === 'debit' ? 'مدين' : 'دائن'}</td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">
                                            {node.is_header ? 'رئيسي تجميعي' : node.is_system ? 'فرعي نظامي' : 'فرعي'}
                                        </td>
                                        <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{formatAmount(node.debit_total)}</td>
                                        <td className="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">{formatAmount(node.credit_total)}</td>
                                        <td className="px-3 py-2.5 font-mono font-bold text-slate-900 whitespace-nowrap">{formatAmount(node.natural_balance)}</td>
                                        <td className="px-3 py-2.5 whitespace-nowrap">{node.is_active ? 'نشط' : 'معطل'}</td>
                                        <td className="px-3 py-2.5 whitespace-nowrap print:hidden">
                                            <div className="flex items-center gap-1">
                                                {can.edit && (
                                                    <button type="button" onClick={() => openEditModal(node)} className="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50" title="تعديل">
                                                        <Edit3 size={14} />
                                                    </button>
                                                )}
                                                {can.delete && !node.is_system && !node.has_journal_lines && !node.has_operational_links && node.children_count === 0 && (
                                                    <button type="button" onClick={() => setDeleteTarget(node)} className="p-1.5 rounded-lg text-red-600 hover:bg-red-50" title="حذف">
                                                        <Trash2 size={14} />
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={11} className="px-6 py-12 text-center text-sm text-slate-500">
                                        لا توجد حسابات مطابقة لمعايير البحث الحالية.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* نافذة إنشاء / تعديل الحساب */}
            <ModalShell
                open={formModalOpen}
                onClose={() => {
                    setFormModalOpen(false);
                    setEditingAccount(null);
                }}
                title={editingAccount ? `تعديل الحساب: ${editingAccount.code}` : 'إضافة حساب محاسبي جديد'}
                maxWidth="max-w-xl"
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    {errors.error && (
                        <div className="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                            {errors.error}
                        </div>
                    )}

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">
                            الحساب الأب (اختياري — بحد أقصى 5 مستويات)
                        </label>
                        <select
                            disabled={Boolean(editingAccount?.has_subtree_journal_lines)}
                            value={data.parent_id}
                            onChange={(e) => {
                                const pId = e.target.value;
                                const parent = flatAccounts.find((a) => String(a.id) === String(pId));
                                setData({
                                    ...data,
                                    parent_id: pId,
                                    type: parent ? parent.type : data.type,
                                    nature: parent ? parent.nature : data.nature,
                                });
                            }}
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                        >
                            <option value="">-- حساب رئيسي (المستوى 1 بدون أب) --</option>
                            {availableParents.map((acc) => (
                                <option key={acc.id} value={String(acc.id)}>
                                    {acc.code} - {acc.name_ar} (L{acc.level})
                                </option>
                            ))}
                        </select>
                        {editingAccount?.has_subtree_journal_lines && (
                            <p className="text-xs text-amber-700 mt-1">
                                لا يمكن نقل الحساب أو تغيير تصنيفه لوجود قيود يومية على الحساب أو أحد أبنائه.
                            </p>
                        )}
                        {errors.parent_id && (
                            <p className="text-xs text-red-600 font-semibold mt-1">{errors.parent_id}</p>
                        )}
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                كود الحساب *
                            </label>
                            <input
                                type="text"
                                required
                                disabled={Boolean(editingAccount?.is_system)}
                                value={data.code}
                                onChange={(e) => setData('code', e.target.value)}
                                placeholder="مثال: 1112"
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 font-mono focus:bg-white focus:border-blue-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                            />
                            {editingAccount?.is_system && (
                                <p className="text-xs text-amber-700 mt-1">لا يمكن تغيير كود الحساب النظامي.</p>
                            )}
                            {errors.code && (
                                <p className="text-xs text-red-600 font-semibold mt-1">{errors.code}</p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                طبيعة الحساب *
                            </label>
                            <select
                                disabled={Boolean(editingAccount?.has_subtree_journal_lines)}
                                value={data.nature}
                                onChange={(e) => setData('nature', e.target.value)}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                            >
                                <option value="debit">مدين (Debit)</option>
                                <option value="credit">دائن (Credit)</option>
                            </select>
                            {errors.nature && (
                                <p className="text-xs text-red-600 font-semibold mt-1">{errors.nature}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                اسم الحساب بالعربية *
                            </label>
                            <input
                                type="text"
                                required
                                value={data.name_ar}
                                onChange={(e) => setData('name_ar', e.target.value)}
                                placeholder="اسم الحساب بالعربي..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            {(errors.name_ar || errors.name) && (
                                <p className="text-xs text-red-600 font-semibold mt-1">
                                    {errors.name_ar || errors.name}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                اسم الحساب بالإنجليزية (اختياري)
                            </label>
                            <input
                                type="text"
                                value={data.name_en}
                                onChange={(e) => setData('name_en', e.target.value)}
                                placeholder="Account Name..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                            {errors.name_en && (
                                <p className="text-xs text-red-600 font-semibold mt-1">{errors.name_en}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                نوع الحساب *
                            </label>
                            <select
                                disabled={Boolean(data.parent_id) || Boolean(editingAccount?.has_subtree_journal_lines)}
                                value={data.type}
                                onChange={(e) => {
                                    const nextType = e.target.value;
                                    const autoNature =
                                        nextType === 'asset' || nextType === 'expense' ? 'debit' : 'credit';
                                    setData({ ...data, type: nextType, nature: autoNature });
                                }}
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                            >
                                <option value="asset">1 - أصول (Asset)</option>
                                <option value="liability">2 - خصوم (Liability)</option>
                                <option value="equity">3 - حقوق ملكية (Equity)</option>
                                <option value="revenue">4 - إيرادات (Revenue)</option>
                                <option value="expense">5 - مصروفات (Expense)</option>
                            </select>
                            {errors.type && (
                                <p className="text-xs text-red-600 font-semibold mt-1">{errors.type}</p>
                            )}
                        </div>

                        <div className="flex flex-col justify-center gap-2 pt-4">
                            <label className="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    disabled={
                                        Boolean(editingAccount?.children_count > 0) ||
                                        Boolean(editingAccount?.has_journal_lines)
                                    }
                                    checked={data.is_header}
                                    onChange={(e) =>
                                        setData({
                                            ...data,
                                            is_header: e.target.checked,
                                            is_parent: e.target.checked,
                                        })
                                    }
                                    className="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                />
                                <span>حساب تجميعي رئيسي (يمنع الترحيل المباشر عليه)</span>
                            </label>
                            {errors.is_header && (
                                <p className="text-xs text-red-600 font-semibold">{errors.is_header}</p>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                نوع الحساب الفرعي (اختياري)
                            </label>
                            <input
                                type="text"
                                value={data.sub_account_type}
                                onChange={(e) => setData('sub_account_type', e.target.value)}
                                placeholder="مثال: أصول متداولة، مصروفات تشغيلية..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-700 mb-1">
                                تفاصيل الحساب (اختياري)
                            </label>
                            <input
                                type="text"
                                value={data.account_detail}
                                onChange={(e) => setData('account_detail', e.target.value)}
                                placeholder="مثال: النقدية، البنوك، العملاء..."
                                className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    {!editingAccount && !data.is_header && (
                        <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <p className="text-xs font-bold text-slate-700">
                                الرصيد الافتتاحي (اختياري — يُنشئ قيداً افتتاحياً متوازناً مقابل حساب 3500)
                            </p>
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label className="block text-xs font-semibold text-slate-600 mb-1">الرصيد</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.opening_balance}
                                        onChange={(e) => setData('opening_balance', e.target.value)}
                                        placeholder="0.00"
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono text-slate-900 focus:border-blue-500 focus:outline-none"
                                    />
                                    {errors.opening_balance && (
                                        <p className="text-xs text-red-600 font-semibold mt-1">{errors.opening_balance}</p>
                                    )}
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-slate-600 mb-1">طبيعة الرصيد</label>
                                    <select
                                        value={data.opening_balance_type}
                                        onChange={(e) => setData('opening_balance_type', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none"
                                    >
                                        <option value="debit">مدين</option>
                                        <option value="credit">دائن</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-slate-600 mb-1">بتاريخ (As of)</label>
                                    <input
                                        type="date"
                                        value={data.as_of_date}
                                        onChange={(e) => setData('as_of_date', e.target.value)}
                                        className="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:border-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    )}

                    <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1">الوصف (اختياري)</label>
                        <textarea
                            rows={2}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="ملاحظات أو وصف استخدام الحساب..."
                            className="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none"
                        />
                    </div>

                    <div className="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={() => {
                                setFormModalOpen(false);
                                setEditingAccount(null);
                            }}
                            className="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2 rounded-xl text-white text-xs font-bold shadow-2xs transition disabled:opacity-50"
                            style={{ background: 'var(--color-action)' }}
                        >
                            {processing ? 'جاري الحفظ...' : editingAccount ? 'حفظ التعديلات' : 'حفظ الحساب'}
                        </button>
                    </div>
                </form>
            </ModalShell>

            {/* نافذة تأكيد الحذف */}
            <ModalShell
                open={Boolean(deleteTarget)}
                onClose={() => setDeleteTarget(null)}
                title="تأكيد حذف الحساب المحاسبي"
                maxWidth="max-w-md"
            >
                {deleteTarget && (
                    <div className="space-y-4">
                        <p className="text-sm text-slate-700 leading-relaxed">
                            هل أنت متأكد من حذف الحساب{' '}
                            <span className="font-mono font-bold text-slate-900">[{deleteTarget.code}]</span>{' '}
                            <span className="font-bold text-slate-900">{deleteTarget.name_ar}</span>؟
                            هذا الإجراء لا يمكن التراجع عنه.
                        </p>
                        <div className="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                className="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition"
                            >
                                إلغاء
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition"
                            >
                                تأكيد الحذف
                            </button>
                        </div>
                    </div>
                )}
            </ModalShell>
        </AppLayout>
    );
}
