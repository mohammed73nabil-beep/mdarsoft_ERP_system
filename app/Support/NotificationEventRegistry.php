<?php

namespace App\Support;

class NotificationEventRegistry
{
    /**
     * السجل المركزي لأحداث الإشعارات الفعلية والمتغيرات المدعومة لكل حدث.
     * كل متغير هنا مرتبط بمصدر بيانات فعلي في الموديل المقابل.
     */
    public static function events(): array
    {
        return [
            'sale_order.created' => [
                'key' => 'sale_order.created',
                'label' => 'إنشاء فاتورة بيع',
                'department' => 'sales',
                'department_label' => 'المبيعات',
                'icon' => 'ShoppingCart',
                'variables' => [
                    'customer_name' => ['label' => 'اسم العميل', 'sample' => 'مؤسسة النور للتجارة'],
                    'invoice_number' => ['label' => 'رقم الفاتورة', 'sample' => 'INV-2026-00125'],
                    'total_amount' => ['label' => 'إجمالي الفاتورة', 'sample' => '2,450.00 ر.س'],
                    'invoice_date' => ['label' => 'تاريخ الفاتورة', 'sample' => '2026-12-07'],
                    'branch_name' => ['label' => 'اسم الفرع', 'sample' => 'الفرع الرئيسي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'sale_payment.recorded' => [
                'key' => 'sale_payment.recorded',
                'label' => 'تسجيل دفعة مبيعات',
                'department' => 'sales',
                'department_label' => 'المبيعات',
                'icon' => 'CreditCard',
                'variables' => [
                    'customer_name' => ['label' => 'اسم العميل', 'sample' => 'مؤسسة النور للتجارة'],
                    'invoice_number' => ['label' => 'رقم الفاتورة', 'sample' => 'INV-2026-00125'],
                    'paid_amount' => ['label' => 'المبلغ المدفوع', 'sample' => '1,000.00 ر.س'],
                    'payment_date' => ['label' => 'تاريخ الدفعة', 'sample' => '2026-12-07'],
                    'payment_method' => ['label' => 'طريقة الدفع', 'sample' => 'شبكة'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'sale_return.created' => [
                'key' => 'sale_return.created',
                'label' => 'إنشاء مرتجع مبيعات',
                'department' => 'sales',
                'department_label' => 'مرتجعات المبيعات',
                'icon' => 'RotateCcw',
                'variables' => [
                    'customer_name' => ['label' => 'اسم العميل', 'sample' => 'مؤسسة النور للتجارة'],
                    'return_number' => ['label' => 'رقم المرتجع', 'sample' => 'SR-2026-00018'],
                    'invoice_number' => ['label' => 'رقم الفاتورة الأصلية', 'sample' => 'INV-2026-00125'],
                    'total_amount' => ['label' => 'إجمالي المرتجع', 'sample' => '550.00 ر.س'],
                    'return_date' => ['label' => 'تاريخ المرتجع', 'sample' => '2026-12-07'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'purchase_order.created' => [
                'key' => 'purchase_order.created',
                'label' => 'إنشاء فاتورة شراء',
                'department' => 'purchases',
                'department_label' => 'المشتريات',
                'icon' => 'ShoppingBag',
                'variables' => [
                    'supplier_name' => ['label' => 'اسم المورد', 'sample' => 'شركة التقنية الحديثة'],
                    'purchase_number' => ['label' => 'رقم فاتورة الشراء', 'sample' => 'PUR-2026-00084'],
                    'total_amount' => ['label' => 'إجمالي الشراء', 'sample' => '15,800.00 ر.س'],
                    'purchase_date' => ['label' => 'تاريخ الشراء', 'sample' => '2026-12-07'],
                    'branch_name' => ['label' => 'اسم الفرع', 'sample' => 'الفرع الرئيسي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'purchase_order.received' => [
                'key' => 'purchase_order.received',
                'label' => 'استلام بضاعة فاتورة شراء',
                'department' => 'purchases',
                'department_label' => 'المشتريات',
                'icon' => 'PackageCheck',
                'variables' => [
                    'supplier_name' => ['label' => 'اسم المورد', 'sample' => 'شركة التقنية الحديثة'],
                    'purchase_number' => ['label' => 'رقم فاتورة الشراء', 'sample' => 'PUR-2026-00084'],
                    'total_amount' => ['label' => 'إجمالي الفاتورة', 'sample' => '15,800.00 ر.س'],
                    'received_date' => ['label' => 'تاريخ الاستلام', 'sample' => '2026-12-07'],
                    'warehouse_name' => ['label' => 'اسم المستودع', 'sample' => 'المستودع الرئيسي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'purchase_return.created' => [
                'key' => 'purchase_return.created',
                'label' => 'إنشاء مرتجع مشتريات',
                'department' => 'purchases',
                'department_label' => 'مرتجعات المشتريات',
                'icon' => 'Undo2',
                'variables' => [
                    'supplier_name' => ['label' => 'اسم المورد', 'sample' => 'شركة التقنية الحديثة'],
                    'return_number' => ['label' => 'رقم مرتجع المشتريات', 'sample' => 'PR-2026-00009'],
                    'purchase_number' => ['label' => 'رقم فاتورة الشراء', 'sample' => 'PUR-2026-00084'],
                    'total_amount' => ['label' => 'إجمالي المرتجع', 'sample' => '1,200.00 ر.س'],
                    'return_date' => ['label' => 'تاريخ المرتجع', 'sample' => '2026-12-07'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'inventory.low_stock' => [
                'key' => 'inventory.low_stock',
                'label' => 'انخفاض مخزون صنف',
                'department' => 'inventory',
                'department_label' => 'المخزون',
                'icon' => 'AlertTriangle',
                'variables' => [
                    'product_name' => ['label' => 'اسم الصنف', 'sample' => 'آيفون 16 برو 256 جيجا'],
                    'sku' => ['label' => 'رمز الصنف SKU', 'sample' => 'IP16P-256-BLK'],
                    'warehouse_name' => ['label' => 'اسم المستودع', 'sample' => 'المستودع الرئيسي'],
                    'current_qty' => ['label' => 'الكمية الحالية', 'sample' => '2'],
                    'reorder_level' => ['label' => 'حد إعادة الطلب', 'sample' => '5'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'voucher.receipt_posted' => [
                'key' => 'voucher.receipt_posted',
                'label' => 'ترحيل سند قبض',
                'department' => 'accounting',
                'department_label' => 'السندات والحسابات',
                'icon' => 'ArrowDownLeft',
                'variables' => [
                    'voucher_number' => ['label' => 'رقم السند', 'sample' => 'VR-2026-00042'],
                    'contact_name' => ['label' => 'الجهة / الحساب', 'sample' => 'مؤسسة النور للتجارة'],
                    'amount' => ['label' => 'المبلغ', 'sample' => '3,500.00 ر.س'],
                    'voucher_date' => ['label' => 'تاريخ السند', 'sample' => '2026-12-07'],
                    'payment_method' => ['label' => 'طريقة الدفع', 'sample' => 'نقدي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'voucher.payment_posted' => [
                'key' => 'voucher.payment_posted',
                'label' => 'ترحيل سند صرف',
                'department' => 'accounting',
                'department_label' => 'السندات والحسابات',
                'icon' => 'ArrowUpRight',
                'variables' => [
                    'voucher_number' => ['label' => 'رقم السند', 'sample' => 'VP-2026-00031'],
                    'contact_name' => ['label' => 'الجهة / الحساب', 'sample' => 'شركة التقنية الحديثة'],
                    'amount' => ['label' => 'المبلغ', 'sample' => '5,000.00 ر.س'],
                    'voucher_date' => ['label' => 'تاريخ السند', 'sample' => '2026-12-07'],
                    'payment_method' => ['label' => 'طريقة الدفع', 'sample' => 'تحويل بنكي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'bank_transfer.posted' => [
                'key' => 'bank_transfer.posted',
                'label' => 'ترحيل تحويل أو إيداع بنكي',
                'department' => 'accounting',
                'department_label' => 'التحويلات البنكية',
                'icon' => 'ArrowLeftRight',
                'variables' => [
                    'transfer_number' => ['label' => 'رقم التحويل', 'sample' => 'TRF-2026-00014'],
                    'transfer_type' => ['label' => 'نوع العملية', 'sample' => 'إيداع بنكي'],
                    'amount' => ['label' => 'المبلغ', 'sample' => '10,000.00 ر.س'],
                    'transfer_date' => ['label' => 'تاريخ العملية', 'sample' => '2026-12-07'],
                    'branch_name' => ['label' => 'اسم الفرع', 'sample' => 'الفرع الرئيسي'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'check.collected' => [
                'key' => 'check.collected',
                'label' => 'تحصيل أو صرف شيك',
                'department' => 'accounting',
                'department_label' => 'الشيكات',
                'icon' => 'FileCheck',
                'variables' => [
                    'check_number' => ['label' => 'رقم الشيك', 'sample' => 'CHK-88421'],
                    'check_type' => ['label' => 'نوع الشيك', 'sample' => 'شيك وارد'],
                    'amount' => ['label' => 'مبلغ الشيك', 'sample' => '12,000.00 ر.س'],
                    'due_date' => ['label' => 'تاريخ الاستحقاق', 'sample' => '2026-12-10'],
                    'contact_name' => ['label' => 'الجهة المرتبطة', 'sample' => 'مؤسسة النور للتجارة'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'check.bounced' => [
                'key' => 'check.bounced',
                'label' => 'ارتداد شيك',
                'department' => 'accounting',
                'department_label' => 'الشيكات',
                'icon' => 'FileWarning',
                'variables' => [
                    'check_number' => ['label' => 'رقم الشيك', 'sample' => 'CHK-88421'],
                    'check_type' => ['label' => 'نوع الشيك', 'sample' => 'شيك وارد'],
                    'amount' => ['label' => 'مبلغ الشيك', 'sample' => '12,000.00 ر.س'],
                    'contact_name' => ['label' => 'الجهة المرتبطة', 'sample' => 'مؤسسة النور للتجارة'],
                    'bounce_date' => ['label' => 'تاريخ الارتداد', 'sample' => '2026-12-07'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'contact.created' => [
                'key' => 'contact.created',
                'label' => 'إضافة جهة تعامل جديدة',
                'department' => 'contacts',
                'department_label' => 'جهات التعامل',
                'icon' => 'Contact',
                'variables' => [
                    'contact_name' => ['label' => 'اسم جهة التعامل', 'sample' => 'شركة الأفق للإلكترونيات'],
                    'contact_type' => ['label' => 'النوع', 'sample' => 'عميل'],
                    'phone' => ['label' => 'رقم الجوال', 'sample' => '0501234567'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
            'admin.sensitive_action' => [
                'key' => 'admin.sensitive_action',
                'label' => 'عملية إدارية حساسة',
                'department' => 'admin',
                'department_label' => 'الإدارة والأمان',
                'icon' => 'ShieldAlert',
                'variables' => [
                    'action_name' => ['label' => 'وصف العملية', 'sample' => 'إقفال سنة مالية'],
                    'actor_name' => ['label' => 'المنفذ', 'sample' => 'مدير النظام'],
                    'target_name' => ['label' => 'العنصر المستهدف', 'sample' => 'السنة المالية 2026'],
                    'action_date' => ['label' => 'تاريخ التنفيذ', 'sample' => '2026-12-07'],
                    'company_name' => ['label' => 'اسم المنشأة', 'sample' => 'مؤسسة الحلول الذكية للإلكترونيات'],
                ],
            ],
        ];
    }

    public static function eventKeys(): array
    {
        return array_keys(self::events());
    }

    public static function getEvent(string $event): ?array
    {
        return self::events()[$event] ?? null;
    }

    public static function variablesForEvent(string $event): array
    {
        return self::events()[$event]['variables'] ?? [];
    }

    /**
     * استخراج المتغيرات غير المدعومة من النص مقارنةً بالمتغيرات المتاحة للحدث.
     *
     * @return array<int, string>
     */
    public static function findUnsupportedVariables(string $event, string ...$texts): array
    {
        $allowed = array_keys(self::variablesForEvent($event));
        $unsupported = [];

        foreach ($texts as $text) {
            if ($text === '') {
                continue;
            }
            if (preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/u', $text, $matches)) {
                foreach ($matches[1] as $varName) {
                    if (! in_array($varName, $allowed, true) && ! in_array($varName, $unsupported, true)) {
                        $unsupported[] = $varName;
                    }
                }
            }
        }

        return $unsupported;
    }

    /**
     * تعويض المتغيرات بالبيانات الفعلية أو الافتراضية للمعاينة.
     */
    public static function renderText(string $event, string $text, array $values = []): string
    {
        $variables = self::variablesForEvent($event);

        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/u',
            function (array $matches) use ($variables, $values): string {
                $key = $matches[1];
                if (array_key_exists($key, $values)) {
                    return (string) $values[$key];
                }
                if (isset($variables[$key]['sample'])) {
                    return (string) $variables[$key]['sample'];
                }

                return $matches[0];
            },
            $text
        );
    }

    public static function renderPreview(string $event, string $channel, ?string $subject, string $body): array
    {
        $renderedSubject = $channel === 'email' && $subject !== null
            ? self::renderText($event, $subject)
            : null;
        $renderedBody = self::renderText($event, $body);

        return [
            'channel' => $channel,
            'subject' => $renderedSubject,
            'body' => $renderedBody,
            'character_count' => mb_strlen($renderedBody),
            'sms_segments' => $channel === 'sms' ? max(1, (int) ceil(mb_strlen($renderedBody) / 70)) : null,
            'unsupported_variables' => self::findUnsupportedVariables($event, (string) $subject, $body),
        ];
    }
}
