<?php

namespace App\Support;

/**
 * System account codes — no magic numbers in business logic.
 * All codes match ChartOfAccountsSeeder and DB_SCHEMA.md.
 */
final class AccountCodes
{
    // Assets (الأصول)
    public const CASH             = '1111'; // الصندوق الرئيسي
    public const BANK             = '1121'; // البنك الرئيسي
    public const NETWORK          = '1131'; // شبكة الدفع
    public const AR               = '1130'; // الذمم المدينة
    public const INVENTORY        = '1140'; // المخزون
    public const INPUT_TAX        = '1150'; // ضريبة مدخلات
    public const NOTES_RECEIVABLE = '1160'; // أوراق قبض (شيكات واردة)

    // Liabilities (الخصوم)
    public const AP               = '2100'; // الذمم الدائنة
    public const NOTES_PAYABLE    = '2120'; // أوراق دفع (شيكات صادرة) - يدعم أيضاً 2300 إذا أُضيف
    public const NOTES_PAYABLE_ALT= '2300'; // أوراق دفع بديل
    public const OUTPUT_TAX       = '2200'; // ضريبة مخرجات مستحقة

    // Equity (حقوق الملكية)
    public const RETAINED_EARNINGS = '3200'; // الأرباح المبقاة
    public const OPENING_BALANCES  = '3500'; // أرصدة افتتاحية

    // Revenue (الإيرادات)
    public const SALES_REVENUE    = '4100'; // إيرادات المبيعات
    public const OTHER_REVENUE    = '4200'; // إيرادات أخرى
    public const INVENTORY_GAIN   = '4210'; // مكاسب جرد المخزون
    public const CASH_OVERAGE     = '4220'; // زيادة الصندوق

    // Expenses (المصروفات)
    public const COGS                  = '5100'; // تكلفة البضاعة المباعة
    public const PURCHASE_COST_VARIANCE= '5120'; // فروقات تكلفة المشتريات
    public const DAMAGED_LOSS          = '5300'; // خسارة مخزون تالف/جرد
    public const INVENTORY_LOSS        = '5310'; // خسائر جرد المخزون
    public const CASH_SHORTAGE         = '5320'; // عجز الصندوق
    public const BOUNCED_CHECK         = '5400'; // مصروف شيكات مرتجعة
    public const ROUNDING_DIFF         = '5500'; // فروق التقريب

    private function __construct()
    {
    }
}
