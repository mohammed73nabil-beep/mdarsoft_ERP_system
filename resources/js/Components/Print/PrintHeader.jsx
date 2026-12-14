import React from 'react';

export default function PrintHeader({
    companyName = '',
    branchName = '',
    warehouseName = '',
    taxNumber = '',
    logoUrl = null,
    title = '',
}) {
    const biz = typeof window !== 'undefined' ? (window.__ERP_BUSINESS__ || {}) : {};
    const finalCompanyName = companyName || biz.name || 'نظام ERP المحاسبي';
    const finalTaxNumber = taxNumber || biz.tax_number || '';
    const finalBranch = branchName || biz.branch_name || '';

    return (
        <div className="hidden print:flex items-center justify-between border-b-2 border-[#bfdbfe] pb-4 mb-5 pt-2">
            <div className="space-y-1 text-right">
                <div className="text-lg font-extrabold text-[#1e3a8a]">{finalCompanyName}</div>
                {biz.name_en && <div className="text-[11px] font-semibold text-slate-500">{biz.name_en}</div>}
                <div className="text-[11px] text-slate-700 flex flex-wrap gap-3 pt-0.5">
                    {finalBranch && <span>الفرع: <strong>{finalBranch}</strong></span>}
                    {warehouseName && <span>المستودع: <strong>{warehouseName}</strong></span>}
                    {finalTaxNumber && <span>الرقم الضريبي: <strong>{finalTaxNumber}</strong></span>}
                    {biz.commercial_register && <span>السجل التجاري: <strong>{biz.commercial_register}</strong></span>}
                    {biz.phone && <span>الهاتف: <strong dir="ltr">{biz.phone}</strong></span>}
                </div>
                {biz.address && <div className="text-[11px] text-slate-600">{biz.address}</div>}
            </div>
            <div className="text-center px-4">
                {title && (
                    <div className="inline-block px-4 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-sm font-extrabold text-[#1e3a8a]">
                        {title}
                    </div>
                )}
            </div>
            {logoUrl && (
                <img src={logoUrl} alt={finalCompanyName} className="h-14 w-auto object-contain" />
            )}
        </div>
    );
}
