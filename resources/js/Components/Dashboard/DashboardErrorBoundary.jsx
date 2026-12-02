import React from 'react';
import { AlertCircle } from 'lucide-react';

export default class DashboardErrorBoundary extends React.Component {
    constructor(props) {
        super(props);
        this.state = { hasError: false };
    }

    static getDerivedStateFromError() {
        return { hasError: true };
    }

    render() {
        if (this.state.hasError) {
            return (
                <div className="bg-white border border-red-200 rounded-2xl p-6 text-center space-y-2" dir="rtl">
                    <AlertCircle size={28} className="mx-auto text-red-500" />
                    <p className="text-sm font-bold text-red-700">
                        {this.props.fallbackMessage || 'تعذر تحميل هذا القسم حالياً.'}
                    </p>
                    <button
                        type="button"
                        onClick={() => this.setState({ hasError: false })}
                        className="px-4 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold cursor-pointer"
                    >
                        إعادة المحاولة
                    </button>
                </div>
            );
        }

        return this.props.children;
    }
}
