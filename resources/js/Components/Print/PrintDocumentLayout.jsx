import React from 'react';
import PrintHeader from './PrintHeader';

function formatPrintDate(value) {
    if (!value) return '—';
    const str = String(value);
    if (/^\d{4}-\d{2}-\d{2}/.test(str)) {
        return str.slice(0, 10);
    }
    const d = new Date(str);
    return Number.isNaN(d.getTime()) ? str : d.toISOString().slice(0, 10);
}

export default function PrintDocumentLayout({
    title = 'مستند',
    company = {},
    documentNumber = '',
    documentDate = '',
    partyLabel = 'العميل / المورد',
    partyName = '',
    partyPhone = '',
    partyTaxNumber = '',
    items = [],
    totals = {},
}) {
    return (
        <div className="hidden print:block text-black bg-white p-0">
            <PrintHeader
                companyName={company.name}
                branchName={company.branch_name}
                warehouseName={company.warehouse_name}
                taxNumber={company.tax_number}
                logoUrl={company.logo_url}
                title={title}
            />

            <div className="grid grid-cols-2 gap-4 mb-4 text-xs border border-slate-300 rounded p-2.5">
                <div className="space-y-1">
                    <div><span className="font-bold">رقم المستند: </span>{documentNumber || '—'}</div>
                    <div><span className="font-bold">التاريخ: </span>{formatPrintDate(documentDate)}</div>
                </div>
                <div className="space-y-1">
                    <div><span className="font-bold">{partyLabel}: </span>{partyName || '—'}</div>
                    {partyPhone && <div><span className="font-bold">الهاتف: </span>{partyPhone}</div>}
                    {partyTaxNumber && <div><span className="font-bold">الرقم الضريبي: </span>{partyTaxNumber}</div>}
                </div>
            </div>

            <table className="w-full border-collapse border border-slate-300 text-xs mb-4">
                <thead>
                    <tr className="bg-slate-200">
                        <th className="border border-slate-300 text-right">#</th>
                        <th className="border border-slate-300 text-right">الصنف</th>
                        <th className="border border-slate-300 text-center">الكمية</th>
                        <th className="border border-slate-300 text-center">السعر</th>
                        <th className="border border-slate-300 text-center">الضريبة</th>
                        <th className="border border-slate-300 text-center">الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                    {items.map((item, idx) => (
                        <tr key={item.id || idx}>
                            <td className="border border-slate-300 text-right">{idx + 1}</td>
                            <td className="border border-slate-300 text-right">{item.name}</td>
                            <td className="border border-slate-300 text-center">{item.quantity}</td>
                            <td className="border border-slate-300 text-center">{Number(item.unit_price || 0).toFixed(2)}</td>
                            <td className="border border-slate-300 text-center">{Number(item.tax_amount || 0).toFixed(2)}</td>
                            <td className="border border-slate-300 text-center font-bold">{Number(item.total || 0).toFixed(2)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <div className="flex justify-end mb-6">
                <div className="w-64 border border-slate-300 rounded p-2.5 text-xs space-y-1">
                    <div className="flex justify-between">
                        <span>المجموع الفرعي:</span>
                        <span>{Number(totals.subtotal || 0).toFixed(2)}</span>
                    </div>
                    <div className="flex justify-between">
                        <span>الخصم:</span>
                        <span>{Number(totals.discount || 0).toFixed(2)}</span>
                    </div>
                    <div className="flex justify-between">
                        <span>ضريبة القيمة المضافة (15%):</span>
                        <span>{Number(totals.tax || 0).toFixed(2)}</span>
                    </div>
                    <div className="flex justify-between font-bold border-t border-slate-300 pt-1 text-sm">
                        <span>الصافي النهائي:</span>
                        <span>{Number(totals.net_total || 0).toFixed(2)}</span>
                    </div>
                </div>
            </div>

            <div className="grid grid-cols-3 gap-6 pt-4 border-t border-slate-300 text-xs text-center">
                <div>
                    <div className="font-bold mb-6">إعداد</div>
                    <div className="border-b border-slate-400 mx-4"></div>
                </div>
                <div>
                    <div className="font-bold mb-6">اعتماد</div>
                    <div className="border-b border-slate-400 mx-4"></div>
                </div>
                <div>
                    <div className="font-bold mb-6">الختم</div>
                    <div className="border-b border-slate-400 mx-4"></div>
                </div>
            </div>
        </div>
    );
}
