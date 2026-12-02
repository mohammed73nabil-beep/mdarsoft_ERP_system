import React, { useState, useMemo } from 'react';
import { BarChart3, Download } from 'lucide-react';
import { formatCurrency } from '@/Components/Sales/formatCurrency';

function sanitizeCsvCell(val) {
    const str = String(val ?? '');
    return str && ['=', '+', '-', '@', '\t', '\r'].includes(str[0]) ? `'${str}` : str;
}

export default function SalesPurchasesChart({ dailySeries = [], monthlySeries = [], abilities = {} }) {
    const [mode, setMode] = useState('daily'); // 'daily' | 'monthly'
    const [hoverIdx, setHoverIdx] = useState(null);

    const series = mode === 'daily' ? dailySeries : monthlySeries;
    const hasData = series.some((d) => Number(d.sales || 0) !== 0 || Number(d.purchases || 0) !== 0);

    const chartMetrics = useMemo(() => {
        const width = 760;
        const height = 260;
        const pad = { top: 20, right: 20, bottom: 36, left: 68 };
        const plotW = width - pad.left - pad.right;
        const plotH = height - pad.top - pad.bottom;

        const maxRaw = Math.max(
            1,
            ...series.map((d) => Math.max(Number(d.sales || 0), Number(d.purchases || 0), 0))
        );
        const niceMax = Math.ceil(maxRaw / 100) * 100 || 100;

        const n = Math.max(1, series.length);
        const getX = (i) => (n === 1 ? pad.left + plotW / 2 : pad.left + (i / (n - 1)) * plotW);
        const getY = (val) => pad.top + plotH - (Math.max(0, Number(val || 0)) / niceMax) * plotH;

        const salesPoints = series.map((d, i) => `${getX(i).toFixed(1)},${getY(d.sales).toFixed(1)}`).join(' ');
        const purchasesPoints = series.map((d, i) => `${getX(i).toFixed(1)},${getY(d.purchases).toFixed(1)}`).join(' ');

        const firstX = getX(0).toFixed(1);
        const lastX = getX(n - 1).toFixed(1);
        const baseY = (pad.top + plotH).toFixed(1);
        const salesArea = `${firstX},${baseY} ${salesPoints} ${lastX},${baseY}`;

        const yTicks = [0, 0.25, 0.5, 0.75, 1].map((t) => ({
            val: Math.round(niceMax * t),
            y: getY(niceMax * t),
        }));

        return { width, height, pad, plotW, plotH, niceMax, getX, getY, salesPoints, purchasesPoints, salesArea, yTicks };
    }, [series]);

    const handleDownloadCsv = () => {
        const headers = ['التاريخ / الشهر', 'صافي المبيعات (ر.س)', 'صافي المشتريات المستلمة (ر.س)'];
        const rows = series.map((d) => [d.date, Number(d.sales || 0).toFixed(2), Number(d.purchases || 0).toFixed(2)]);
        const csvLines = [headers, ...rows]
            .map((r) => r.map((c) => `"${sanitizeCsvCell(c).replace(/"/g, '""')}"`).join(','))
            .join('\r\n');
        const blob = new Blob([`\uFEFF${csvLines}`], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = mode === 'daily' ? 'sales-purchases-30days.csv' : 'sales-purchases-fiscal-year.csv';
        link.click();
        URL.revokeObjectURL(url);
    };

    const hoveredItem = hoverIdx !== null && series[hoverIdx] ? series[hoverIdx] : null;

    return (
        <div className="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col justify-between" dir="rtl">
            <div className="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 className="text-base font-extrabold text-slate-900 flex items-center gap-2">
                        <BarChart3 size={18} className="text-[#1E6CB6]" />
                        <span>أداء المبيعات مقابل المشتريات المستلمة</span>
                    </h3>
                    <div className="flex flex-wrap items-center gap-4 mt-1.5 text-sm font-bold">
                        {abilities?.view_sales && (
                            <span className="inline-flex items-center gap-1.5 text-[#1E6CB6]">
                                <span className="w-3 h-3 rounded-full bg-[#1E6CB6]" />
                                صافي المبيعات
                            </span>
                        )}
                        {abilities?.view_purchases && (
                            <span className="inline-flex items-center gap-1.5 text-[#FF6A00]">
                                <span className="w-3 h-3 rounded-full bg-[#FF6A00]" />
                                المشتريات المستلمة
                            </span>
                        )}
                    </div>
                </div>

                <div className="flex items-center gap-2">
                    <div className="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                        <button
                            type="button"
                            onClick={() => { setMode('daily'); setHoverIdx(null); }}
                            className={`px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                mode === 'daily' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            آخر 30 يوماً
                        </button>
                        <button
                            type="button"
                            onClick={() => { setMode('monthly'); setHoverIdx(null); }}
                            className={`px-3 py-1.5 rounded-lg text-sm font-bold transition cursor-pointer ${
                                mode === 'monthly' ? 'bg-white text-[#0B1F3A] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            السنة المالية
                        </button>
                    </div>

                    {hasData && (
                        <button
                            type="button"
                            onClick={handleDownloadCsv}
                            className="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-[#1E6CB6] transition cursor-pointer"
                            title="تصدير بيانات الرسم CSV"
                        >
                            <Download size={16} />
                        </button>
                    )}
                </div>
            </div>

            {!hasData ? (
                <div className="py-16 text-center space-y-2">
                    <BarChart3 size={36} className="mx-auto text-slate-300" />
                    <p className="text-sm font-bold text-slate-500">لا توجد عمليات بيع أو شراء مسجلة في هذا النطاق الزمني.</p>
                </div>
            ) : (
                <div className="relative">
                    {hoveredItem && (
                        <div className="mb-3 px-3.5 py-2 rounded-xl bg-[#0B1F3A] text-white text-sm font-bold flex flex-wrap items-center justify-between gap-4">
                            <span className="tabular-nums">الفترة: {hoveredItem.date}</span>
                            <div className="flex flex-wrap items-center gap-4 tabular-nums">
                                {abilities?.view_sales && (
                                    <span className="text-blue-200">المبيعات: {formatCurrency(hoveredItem.sales)}</span>
                                )}
                                {abilities?.view_purchases && (
                                    <span className="text-orange-300">المشتريات: {formatCurrency(hoveredItem.purchases)}</span>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="w-full overflow-x-auto" dir="ltr">
                        <svg
                            viewBox={`0 0 ${chartMetrics.width} ${chartMetrics.height}`}
                            className="w-full h-64 min-w-[540px]"
                            role="img"
                            aria-label="رسم بياني للمبيعات والمشتريات"
                        >
                            <defs>
                                <linearGradient id="dashSalesGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stopColor="#1E6CB6" stopOpacity="0.22" />
                                    <stop offset="100%" stopColor="#1E6CB6" stopOpacity="0.01" />
                                </linearGradient>
                            </defs>

                            {chartMetrics.yTicks.map((t, idx) => (
                                <g key={idx}>
                                    <line
                                        x1={chartMetrics.pad.left}
                                        y1={t.y}
                                        x2={chartMetrics.width - chartMetrics.pad.right}
                                        y2={t.y}
                                        stroke="#E2E8F0"
                                        strokeDasharray="4 4"
                                    />
                                    <text
                                        x={chartMetrics.pad.left - 8}
                                        y={t.y + 4}
                                        textAnchor="end"
                                        fontSize="12"
                                        fill="#64748B"
                                        fontWeight="600"
                                    >
                                        {t.val >= 1000 ? `${(t.val / 1000).toFixed(t.val % 1000 === 0 ? 0 : 1)}k` : t.val}
                                    </text>
                                </g>
                            ))}

                            {abilities?.view_sales && series.length > 1 && (
                                <>
                                    <polygon points={chartMetrics.salesArea} fill="url(#dashSalesGrad)" />
                                    <polyline
                                        fill="none"
                                        stroke="#1E6CB6"
                                        strokeWidth="2.8"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        points={chartMetrics.salesPoints}
                                    />
                                </>
                            )}

                            {abilities?.view_purchases && series.length > 1 && (
                                <polyline
                                    fill="none"
                                    stroke="#FF6A00"
                                    strokeWidth="2.4"
                                    strokeDasharray="5 3"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    points={chartMetrics.purchasesPoints}
                                />
                            )}

                            {series.map((d, i) => {
                                const cx = chartMetrics.getX(i);
                                const showLabel = series.length <= 12 || i % 5 === 0 || i === series.length - 1;
                                const isHovered = hoverIdx === i;
                                return (
                                    <g
                                        key={d.date}
                                        onMouseEnter={() => setHoverIdx(i)}
                                        onMouseLeave={() => setHoverIdx(null)}
                                        className="cursor-pointer"
                                    >
                                        <rect
                                            x={cx - 10}
                                            y={chartMetrics.pad.top}
                                            width="20"
                                            height={chartMetrics.plotH}
                                            fill="transparent"
                                        />
                                        {isHovered && (
                                            <line
                                                x1={cx}
                                                y1={chartMetrics.pad.top}
                                                x2={cx}
                                                y2={chartMetrics.pad.top + chartMetrics.plotH}
                                                stroke="#94A3B8"
                                                strokeWidth="1"
                                            />
                                        )}
                                        {abilities?.view_sales && (
                                            <circle
                                                cx={cx}
                                                cy={chartMetrics.getY(d.sales)}
                                                r={isHovered ? 5 : 3}
                                                fill="#1E6CB6"
                                                stroke="#FFFFFF"
                                                strokeWidth="1.5"
                                            />
                                        )}
                                        {abilities?.view_purchases && (
                                            <circle
                                                cx={cx}
                                                cy={chartMetrics.getY(d.purchases)}
                                                r={isHovered ? 5 : 2.8}
                                                fill="#FF6A00"
                                                stroke="#FFFFFF"
                                                strokeWidth="1.5"
                                            />
                                        )}
                                        {showLabel && (
                                            <text
                                                x={cx}
                                                y={chartMetrics.height - 10}
                                                textAnchor="middle"
                                                fontSize="12"
                                                fill="#475569"
                                                fontWeight="600"
                                            >
                                                {d.label}
                                            </text>
                                        )}
                                    </g>
                                );
                            })}
                        </svg>
                    </div>
                </div>
            )}
        </div>
    );
}
