import React from 'react';

export default function DashboardSkeleton() {
    return (
        <div className="space-y-6 animate-pulse" dir="rtl">
            <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                {[1, 2, 3, 4].map((i) => (
                    <div key={i} className="bg-white border border-slate-200 rounded-2xl p-5 h-32 space-y-3">
                        <div className="h-4 bg-slate-200 rounded w-1/2" />
                        <div className="h-7 bg-slate-200 rounded w-2/3" />
                        <div className="h-3 bg-slate-100 rounded w-full" />
                    </div>
                ))}
            </div>
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div className="lg:col-span-8 bg-white border border-slate-200 rounded-2xl h-72" />
                <div className="lg:col-span-4 bg-white border border-slate-200 rounded-2xl h-72" />
            </div>
        </div>
    );
}
