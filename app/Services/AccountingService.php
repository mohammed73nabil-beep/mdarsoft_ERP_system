<?php

namespace App\Services;

use App\Exceptions\MissingAccountException;
use App\Models\Account;
use App\Models\AccountingSetting;
use App\Models\BankTransfer;
use App\Models\Check;
use App\Models\CheckTransaction;
use App\Models\Contact;
use App\Models\DamagedStock;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\OpeningStock;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnPayment;
use App\Models\StockAdjustment;
use App\Models\Voucher;
use App\Support\AccountCodes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Phase D2 – Accounting service.
 *
 * Generates balanced, atomic, idempotent journal entries for every
 * operational document.  All calls MUST happen inside the caller's
 * DB::transaction().  A failure here rolls back the whole operation.
 *
 * Idempotency: each document+subtype combination has a unique DB index.
 * If the entry already exists the method returns the existing record
 * silently (re-entrant safe).
 */
class AccountingService
{
    public function __construct(
        protected JournalService $journalService
    ) {}

    // ──────────────────────────────────────────────────────────────
    // 1.  SALE INVOICE
    // ──────────────────────────────────────────────────────────────

    /**
     * Post two entries for a confirmed sale:
     *   • sale_revenue  → AR debit / Revenue credit / Output-VAT credit
     *   • sale_cogs     → COGS debit / Inventory credit
     *
     * Must be called inside SaleService::create() transaction AFTER
     * stock movements are recorded (so cost_price on lines is set).
     */
    public function postSaleInvoice(SaleOrder $order): void
    {
        $order->loadMissing(['lines.product']);

        $branchId     = $order->branch_id;
        $fiscalYearId = $order->fiscal_year_id;
        $date         = is_string($order->date) ? $order->date : $order->date->format('Y-m-d');
        $contactId    = $order->contact_id ?? null;

        // ── Entry 1: Revenue ────────────────────────────────────────
        $arAccount      = $this->resolveAccount(AccountCodes::AR);
        $revenueLines   = [];

        // AR debit = total invoice amount
        $revenueLines[] = [
            'account_id' => $arAccount->id,
            'debit'      => round((float) $order->total_amount, 4),
            'credit'     => 0,
            'description' => "مديونية عميل – {$order->order_number}",
            'contact_id' => $contactId,
        ];

        // Revenue credits per product (or fallback system account)
        $taxCredit      = round((float) $order->tax_amount, 4);
        $shippingAmount = round((float) ($order->shipping_amount ?? 0), 4);
        $headerDiscount = round((float) ($order->discount_amount ?? 0), 4);

        $lineNets      = [];
        $totalLineNets = 0.0;
        foreach ($order->lines as $line) {
            $net = round((float) $line->total_amount - (float) $line->tax_amount, 4);
            $lineNets[] = [
                'net'        => $net,
                'account_id' => $this->resolveProductAccount(
                    $line->product,
                    'income_account_id',
                    AccountCodes::SALES_REVENUE
                ),
            ];
            $totalLineNets += $net;
        }

        // Distribute header-level discount proportionally across lines so net revenue = subtotal - discount
        $allocatedDiscount = 0.0;
        $lineCount = count($lineNets);
        foreach ($lineNets as $idx => $item) {
            $discountShare = 0.0;
            if ($headerDiscount > 0 && $totalLineNets > 0) {
                if ($idx === $lineCount - 1) {
                    $discountShare = round($headerDiscount - $allocatedDiscount, 4);
                } else {
                    $discountShare = round($headerDiscount * ($item['net'] / $totalLineNets), 4);
                    $allocatedDiscount += $discountShare;
                }
            }
            $netAfterHeaderDiscount = round(max(0, $item['net'] - $discountShare), 4);
            if ($netAfterHeaderDiscount > 0) {
                $revenueLines[] = [
                    'account_id'  => $item['account_id'],
                    'debit'       => 0,
                    'credit'      => $netAfterHeaderDiscount,
                    'description' => "إيراد مبيعات – {$order->order_number}",
                ];
            }
        }

        if ($shippingAmount > 0) {
            $shippingAcc = Account::where('code', AccountCodes::OTHER_REVENUE)->first()
                ?? $this->resolveAccount(AccountCodes::SALES_REVENUE);
            $revenueLines[] = [
                'account_id'  => $shippingAcc->id,
                'debit'       => 0,
                'credit'      => $shippingAmount,
                'description' => "إيراد شحن – {$order->order_number}",
            ];
        }

        if ($taxCredit > 0) {
            $vatAccount = $this->resolveAccount(AccountCodes::OUTPUT_TAX);
            $revenueLines[] = [
                'account_id' => $vatAccount->id,
                'debit'      => 0,
                'credit'     => $taxCredit,
                'description' => "ضريبة مخرجات – {$order->order_number}",
            ];
        }

        $this->findOrCreateAndPost(
            journalableType: 'SaleOrder',
            journalableId:   $order->id,
            subtype:         'sale_revenue',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "فاتورة مبيعات – {$order->order_number}",
            lines:           $revenueLines,
        );

        // ── Entry 2: COGS ───────────────────────────────────────────
        $cogsLines = [];
        $totalCogs = 0.0;

        foreach ($order->lines as $line) {
            $cost = round((float) $line->cost_price * (float) $line->quantity, 4);
            if ($cost <= 0) {
                continue;
            }
            $cogsAccId = $this->resolveProductAccount(
                $line->product,
                'cogs_account_id',
                AccountCodes::COGS
            );
            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );

            $cogsLines[] = [
                'account_id' => $cogsAccId,
                'debit'      => $cost,
                'credit'     => 0,
                'description' => "تكلفة مبيعات – {$order->order_number}",
            ];
            $cogsLines[] = [
                'account_id' => $invAccId,
                'debit'      => 0,
                'credit'     => $cost,
                'description' => "تخفيض مخزون – {$order->order_number}",
            ];
            $totalCogs += $cost;
        }

        if ($totalCogs > 0 && !empty($cogsLines)) {
            $this->findOrCreateAndPost(
                journalableType: 'SaleOrder',
                journalableId:   $order->id,
                subtype:         'sale_cogs',
                branchId:        $branchId,
                fiscalYearId:    $fiscalYearId,
                date:            $date,
                description:     "تكلفة بضاعة مباعة – {$order->order_number}",
                lines:           $cogsLines,
            );
        }
    }

    // ──────────────────────────────────────────────────────────────
    // 2.  PURCHASE INVOICE  (at receive/posting)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post one entry for a received purchase:
     *   purchase_inventory → Inventory debit / Input-VAT debit / AP credit
     */
    public function postPurchaseInvoice(PurchaseOrder $order): void
    {
        $order->loadMissing(['lines.product']);

        $branchId     = $order->branch_id;
        $fiscalYearId = $order->fiscal_year_id;
        $date         = is_string($order->date) ? $order->date : $order->date->format('Y-m-d');
        $contactId    = $order->contact_id ?? null;

        $apAccount = $this->resolveAccount(AccountCodes::AP);
        $lines     = [];

        // Inventory debit per line (landed cost)
        $inventoryDebitTotal = 0.0;
        $lastInventoryLineIdx = null;
        foreach ($order->lines as $line) {
            $landedCost = round((float) ($line->landed_unit_cost ?? $line->unit_cost) * (float) $line->quantity, 4);
            if ($landedCost <= 0) {
                continue;
            }
            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );
            $lines[] = [
                'account_id' => $invAccId,
                'debit'      => $landedCost,
                'credit'     => 0,
                'description' => "استلام بضاعة – {$order->order_number}",
            ];
            $inventoryDebitTotal = round($inventoryDebitTotal + $landedCost, 4);
            $lastInventoryLineIdx = count($lines) - 1;
        }

        // Input VAT debit
        $taxAmount = round((float) $order->tax_amount, 4);
        if ($taxAmount > 0) {
            $inputTaxAcc = $this->resolveAccount(AccountCodes::INPUT_TAX);
            $lines[] = [
                'account_id' => $inputTaxAcc->id,
                'debit'      => $taxAmount,
                'credit'     => 0,
                'description' => "ضريبة مدخلات – {$order->order_number}",
            ];
        }

        // AP credit = total invoice amount
        $apCredit = round((float) $order->total_amount, 4);
        $lines[] = [
            'account_id' => $apAccount->id,
            'debit'      => 0,
            'credit'     => $apCredit,
            'description' => "مديونية مورد – {$order->order_number}",
            'contact_id' => $contactId,
        ];

        // Balance any small rounding residual between (inventory + VAT) and AP total
        $diff = round($apCredit - ($inventoryDebitTotal + $taxAmount), 4);
        if (abs($diff) > 0.0001) {
            try {
                $roundingAcc = $this->resolveAccount(AccountCodes::ROUNDING_DIFF);
                $lines[] = [
                    'account_id'  => $roundingAcc->id,
                    'debit'       => $diff > 0 ? $diff : 0,
                    'credit'      => $diff < 0 ? abs($diff) : 0,
                    'description' => "فروق تقريب فاتورة شراء – {$order->order_number}",
                ];
            } catch (\Throwable) {
                if ($lastInventoryLineIdx !== null) {
                    $lines[$lastInventoryLineIdx]['debit'] = round($lines[$lastInventoryLineIdx]['debit'] + $diff, 4);
                }
            }
        }

        $this->findOrCreateAndPost(
            journalableType: 'PurchaseOrder',
            journalableId:   $order->id,
            subtype:         'purchase_inventory',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "فاتورة شراء – {$order->order_number}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 3.  SALE RETURN
    // ──────────────────────────────────────────────────────────────

    /**
     * Two entries for a confirmed sale return:
     *   • sale_return_revenue → Revenue debit / VAT debit / AR credit
     *   • sale_return_cogs    → Inventory debit / COGS credit
     */
    public function postSaleReturn(SaleReturn $return): void
    {
        $return->loadMissing(['lines.product', 'lines.originalLine']);

        $branchId     = $return->branch_id;
        $fiscalYearId = $return->fiscal_year_id;
        $date         = is_string($return->date) ? $return->date : $return->date->format('Y-m-d');
        $contactId    = $return->contact_id ?? null;

        $arAccount = $this->resolveAccount(AccountCodes::AR);

        // ── Entry 1: Revenue reversal ───────────────────────────────
        $revLines = [];

        // AR credit = total return amount
        $revLines[] = [
            'account_id' => $arAccount->id,
            'debit'      => 0,
            'credit'     => round((float) $return->total_amount, 4),
            'description' => "مرتجع – {$return->return_number}",
            'contact_id' => $contactId,
        ];

        $totalTax = round((float) $return->tax_amount, 4);
        if ($totalTax > 0) {
            $vatAcc = $this->resolveAccount(AccountCodes::OUTPUT_TAX);
            $revLines[] = [
                'account_id' => $vatAcc->id,
                'debit'      => $totalTax,
                'credit'     => 0,
                'description' => "عكس ضريبة مخرجات – {$return->return_number}",
            ];
        }

        foreach ($return->lines as $line) {
            $lineNet = round((float) $line->total_amount - (float) $line->tax_amount, 4);
            $revenueAccId = $this->resolveProductAccount(
                $line->product,
                'income_account_id',
                AccountCodes::SALES_REVENUE
            );
            $revLines[] = [
                'account_id' => $revenueAccId,
                'debit'      => $lineNet,
                'credit'     => 0,
                'description' => "عكس إيراد مبيعات – {$return->return_number}",
            ];
        }

        $this->findOrCreateAndPost(
            journalableType: 'SaleReturn',
            journalableId:   $return->id,
            subtype:         'sale_return_revenue',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "مرتجع مبيعات – {$return->return_number}",
            lines:           $revLines,
        );

        // ── Entry 2: COGS reversal ──────────────────────────────────
        $cogsLines  = [];
        $totalReturnCogs = 0.0;

        foreach ($return->lines as $line) {
            // Use cost from original sale line (ADR decision)
            $originalCostPrice = (float) ($line->return_cost_price
                ?? $line->originalLine?->cost_price
                ?? 0);
            $cost = round($originalCostPrice * (float) $line->quantity, 4);

            if ($cost <= 0) {
                continue;
            }

            $cogsAccId = $this->resolveProductAccount(
                $line->product,
                'cogs_account_id',
                AccountCodes::COGS
            );
            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );

            $cogsLines[] = [
                'account_id' => $invAccId,
                'debit'      => $cost,
                'credit'     => 0,
                'description' => "عكس تخفيض مخزون – {$return->return_number}",
            ];
            $cogsLines[] = [
                'account_id' => $cogsAccId,
                'debit'      => 0,
                'credit'     => $cost,
                'description' => "عكس تكلفة مبيعات – {$return->return_number}",
            ];
            $totalReturnCogs += $cost;
        }

        if ($totalReturnCogs > 0 && !empty($cogsLines)) {
            $this->findOrCreateAndPost(
                journalableType: 'SaleReturn',
                journalableId:   $return->id,
                subtype:         'sale_return_cogs',
                branchId:        $branchId,
                fiscalYearId:    $fiscalYearId,
                date:            $date,
                description:     "عكس تكلفة مرتجع مبيعات – {$return->return_number}",
                lines:           $cogsLines,
            );
        }

        // ── Entry 3: Cash Refund (when refund_method === 'cash') ──────
        $refundAmount = round((float) $return->total_amount, 4);
        if ($return->refund_method === 'cash' && $refundAmount > 0) {
            $cashAcc = $this->resolveAccount(AccountCodes::CASH);
            $refundLines = [
                [
                    'account_id'  => $arAccount->id,
                    'debit'       => $refundAmount,
                    'credit'      => 0,
                    'description' => "استرداد نقدي لمرتجع – {$return->return_number}",
                    'contact_id'  => $contactId,
                ],
                [
                    'account_id'  => $cashAcc->id,
                    'debit'       => 0,
                    'credit'      => $refundAmount,
                    'description' => "صرف نقدي لمرتجع مبيعات – {$return->return_number}",
                    'contact_id'  => $contactId,
                ],
            ];

            $this->findOrCreateAndPost(
                journalableType: 'SaleReturn',
                journalableId:   $return->id,
                subtype:         'sale_return_refund',
                branchId:        $branchId,
                fiscalYearId:    $fiscalYearId,
                date:            $date,
                description:     "استرداد نقدي مرتجع مبيعات – {$return->return_number}",
                lines:           $refundLines,
            );
        }
    }

    // ──────────────────────────────────────────────────────────────
    // 4.  PURCHASE RETURN
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry:
     *   purchase_return → AP debit / Inventory credit / Input-VAT credit
     */
    public function postPurchaseReturn(PurchaseReturn $return): void
    {
        $return->loadMissing(['lines.product', 'lines.originalLine']);

        $branchId     = $return->branch_id;
        $fiscalYearId = $return->fiscal_year_id;
        $date         = is_string($return->date) ? $return->date : $return->date->format('Y-m-d');
        $contactId    = $return->contact_id ?? null;

        $apAccount = $this->resolveAccount(AccountCodes::AP);
        $apDebit   = round((float) $return->total_amount, 4);
        $lines     = [];

        // AP debit = total return amount
        $lines[] = [
            'account_id' => $apAccount->id,
            'debit'      => $apDebit,
            'credit'     => 0,
            'description' => "مرتجع مشتريات – {$return->return_number}",
            'contact_id' => $contactId,
        ];

        $taxAmount = round((float) $return->tax_amount, 4);
        if ($taxAmount > 0) {
            $inputTaxAcc = $this->resolveAccount(AccountCodes::INPUT_TAX);
            $lines[] = [
                'account_id' => $inputTaxAcc->id,
                'debit'      => 0,
                'credit'     => $taxAmount,
                'description' => "عكس ضريبة مدخلات – {$return->return_number}",
            ];
        }

        // Use exact stock movement cost (landed_unit_cost / serial cost) so 1140 matches stock_balances
        $movementsByProduct = \App\Models\StockMovement::where('reference_type', 'PurchaseReturn')
            ->where('reference_id', $return->id)
            ->get()
            ->groupBy('product_id');

        $totalInvCredit = 0.0;
        $seenProducts   = [];

        foreach ($return->lines as $line) {
            if (isset($movementsByProduct[$line->product_id]) && !isset($seenProducts[$line->product_id])) {
                $seenProducts[$line->product_id] = true;
                $cost = round((float) $movementsByProduct[$line->product_id]->sum(
                    fn ($m) => (float) $m->quantity * (float) $m->unit_cost
                ), 4);
            } elseif (isset($movementsByProduct[$line->product_id])) {
                $cost = 0.0; // Already summed for this product
            } else {
                $unitCost = (float) ($line->originalLine?->landed_unit_cost ?? $line->unit_cost);
                $cost = round($unitCost * (float) $line->quantity, 4);
            }

            if ($cost <= 0) {
                continue;
            }
            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );
            $lines[] = [
                'account_id' => $invAccId,
                'debit'      => 0,
                'credit'     => $cost,
                'description' => "تخفيض مخزون – مرتجع مشتريات {$return->return_number}",
            ];
            $totalInvCredit += $cost;
        }

        // If AP debit differs from (Inventory landed cost + Input VAT) due to shipping/discount allocation,
        // record the variance so the entry stays balanced and 1140 remains exact.
        $variance = round($apDebit - ($totalInvCredit + $taxAmount), 4);
        if (abs($variance) >= 0.0001) {
            if ($variance < 0) {
                // Inventory credit > AP debit (e.g. shipping absorbed into landed cost): debit COGS
                $cogsAcc = $this->resolveAccount(AccountCodes::COGS);
                $lines[] = [
                    'account_id'  => $cogsAcc->id,
                    'debit'       => abs($variance),
                    'credit'      => 0,
                    'description' => "فرق تكلفة شحن/خصم مرتجع مشتريات – {$return->return_number}",
                ];
            } else {
                // AP debit > Inventory credit: credit Other Revenue
                $otherRevAcc = $this->resolveAccount(AccountCodes::OTHER_REVENUE);
                $lines[] = [
                    'account_id'  => $otherRevAcc->id,
                    'debit'       => 0,
                    'credit'      => $variance,
                    'description' => "فرق تكلفة مرتجع مشتريات – {$return->return_number}",
                ];
            }
        }

        $this->findOrCreateAndPost(
            journalableType: 'PurchaseReturn',
            journalableId:   $return->id,
            subtype:         'purchase_return',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "مرتجع مشتريات – {$return->return_number}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 5.  STOCK ADJUSTMENT
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry per adjustment:
     *   • direction=in  → Inventory debit / Opening-Balances credit
     *   • direction=out → Damaged-Loss debit / Inventory credit
     */
    public function postStockAdjustment(StockAdjustment $adjustment): void
    {
        // Explicitly disable journal posting for receiving_voucher and delivery_voucher
        // until offsetting accounts are approved (see config/accounting.php).
        if (in_array($adjustment->type, ['receiving_voucher', 'delivery_voucher'], true)
            && !config('accounting.post_voucher_adjustments', false)) {
            return;
        }

        $adjustment->loadMissing(['lines.product']);

        $branchId     = $adjustment->branch_id;
        $fiscalYearId = $adjustment->fiscal_year_id;
        $date         = is_string($adjustment->date) ? $adjustment->date : $adjustment->date->format('Y-m-d');

        $openingAcc = $this->resolveAccount(AccountCodes::OPENING_BALANCES);
        $lossAcc    = $this->resolveAccount(AccountCodes::DAMAGED_LOSS);

        $lines = [];

        foreach ($adjustment->lines as $line) {
            $qty  = (float) $line->adjusted_quantity;
            $cost = (float) $line->unit_cost;
            $value = round($qty * $cost, 4);

            if ($value <= 0) {
                continue;
            }

            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );

            if ($line->direction === 'in') {
                $lines[] = ['account_id' => $invAccId,          'debit' => $value, 'credit' => 0];
                $lines[] = ['account_id' => $openingAcc->id,    'debit' => 0, 'credit' => $value];
            } else {
                $lines[] = ['account_id' => $lossAcc->id,       'debit' => $value, 'credit' => 0];
                $lines[] = ['account_id' => $invAccId,          'debit' => 0, 'credit' => $value];
            }
        }

        if (empty($lines)) {
            return;
        }

        $this->findOrCreateAndPost(
            journalableType: 'StockAdjustment',
            journalableId:   $adjustment->id,
            subtype:         'stock_adjustment',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "تسوية مخزون – {$adjustment->adjustment_number}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 6.  OPENING STOCK
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry:
     *   opening_stock → Inventory debit / Opening-Balances-Equity credit
     */
    public function postOpeningStock(OpeningStock $opening): void
    {
        $opening->loadMissing(['lines.product']);

        $branchId     = $opening->branch_id;
        $fiscalYearId = $opening->fiscal_year_id;
        $date         = is_string($opening->date) ? $opening->date : $opening->date->format('Y-m-d');

        $openingAcc = $this->resolveAccount(AccountCodes::OPENING_BALANCES);
        $lines      = [];

        foreach ($opening->lines as $line) {
            $qty   = (float) $line->quantity;
            $cost  = (float) $line->unit_cost;
            $value = round($qty * $cost, 4);

            if ($value <= 0) {
                continue;
            }

            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );

            $lines[] = ['account_id' => $invAccId,       'debit' => $value, 'credit' => 0, 'description' => 'رصيد افتتاحي مخزون'];
            $lines[] = ['account_id' => $openingAcc->id, 'debit' => 0, 'credit' => $value, 'description' => 'رصيد افتتاحي مخزون'];
        }

        if (empty($lines)) {
            return;
        }

        $this->findOrCreateAndPost(
            journalableType: 'OpeningStock',
            journalableId:   $opening->id,
            subtype:         'opening_stock',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "رصيد افتتاحي مخزون – #{$opening->id}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 7.  DAMAGED STOCK
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry:
     *   damaged_stock → Damaged-Loss debit / Inventory credit
     */
    public function postDamagedStock(DamagedStock $damaged): void
    {
        $damaged->loadMissing(['lines.product']);

        $branchId     = $damaged->branch_id;
        $fiscalYearId = $damaged->fiscal_year_id;
        $date         = is_string($damaged->date) ? $damaged->date : $damaged->date->format('Y-m-d');

        $lossAcc = $this->resolveAccount(AccountCodes::DAMAGED_LOSS);
        $lines   = [];

        foreach ($damaged->lines as $line) {
            $value = round((float) $line->total_cost, 4);
            if ($value <= 0) {
                continue;
            }

            $invAccId = $this->resolveProductAccount(
                $line->product,
                'inventory_account_id',
                AccountCodes::INVENTORY
            );

            $lines[] = ['account_id' => $lossAcc->id, 'debit' => $value, 'credit' => 0, 'description' => "خسارة بضاعة تالفة – {$damaged->reference_number}"];
            $lines[] = ['account_id' => $invAccId,    'debit' => 0, 'credit' => $value, 'description' => "تخفيض مخزون – {$damaged->reference_number}"];
        }

        if (empty($lines)) {
            return;
        }

        $this->findOrCreateAndPost(
            journalableType: 'DamagedStock',
            journalableId:   $damaged->id,
            subtype:         'damaged_stock',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "بضاعة تالفة – {$damaged->reference_number}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 8.  CUSTOMER PAYMENT
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry per sale payment:
     *   customer_payment → Cash/Bank/Network debit / AR credit
     */
    public function postCustomerPayment(SalePayment $payment): void
    {
        $payment->loadMissing(['paymentMethod', 'treasury', 'bankAccount', 'saleOrder']);

        $order        = $payment->saleOrder;
        $branchId     = $order->branch_id;
        $fiscalYearId = $order->fiscal_year_id;
        $date         = is_string($payment->date) ? $payment->date : $payment->date->format('Y-m-d');

        $cashBankAccId = $this->resolveSalePaymentAccount($payment);
        $arAccount     = $this->resolveAccount(AccountCodes::AR);
        $amount        = round((float) $payment->amount, 4);

        $lines = [
            [
                'account_id' => $cashBankAccId,
                'debit'      => $amount,
                'credit'     => 0,
                'description' => "دفعة عميل – {$order->order_number}",
                'contact_id' => $order->contact_id,
            ],
            [
                'account_id' => $arAccount->id,
                'debit'      => 0,
                'credit'     => $amount,
                'description' => "تسوية ذمم مدينة – {$order->order_number}",
                'contact_id' => $order->contact_id,
            ],
        ];

        $this->findOrCreateAndPost(
            journalableType: 'SalePayment',
            journalableId:   $payment->id,
            subtype:         'customer_payment',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "دفعة عميل – {$order->order_number}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 9.  SUPPLIER PAYMENT
    // ──────────────────────────────────────────────────────────────

    /**
     * One entry per purchase payment:
     *   supplier_payment → AP debit / Cash/Bank/Network credit
     */
    public function postSupplierPayment(PurchasePayment $payment): void
    {
        $payment->loadMissing(['paymentMethod', 'treasury', 'bankAccount', 'purchaseOrder']);

        $order        = $payment->purchaseOrder;
        $branchId     = $order->branch_id;
        $fiscalYearId = $order->fiscal_year_id;
        $date         = is_string($payment->date) ? $payment->date : $payment->date->format('Y-m-d');

        $cashBankAccId = $this->resolveCashBankAccount($payment);
        $apAccount     = $this->resolveAccount(AccountCodes::AP);
        $amount        = round((float) $payment->amount, 4);

        $lines = [
            [
                'account_id' => $apAccount->id,
                'debit'      => $amount,
                'credit'     => 0,
                'description' => "دفعة مورد – {$order->order_number}",
                'contact_id' => $order->contact_id,
            ],
            [
                'account_id' => $cashBankAccId,
                'debit'      => 0,
                'credit'     => $amount,
                'description' => "تسوية ذمم دائنة – {$order->order_number}",
                'contact_id' => $order->contact_id,
            ],
        ];

        $this->findOrCreateAndPost(
            journalableType: 'PurchasePayment',
            journalableId:   $payment->id,
            subtype:         'supplier_payment',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "دفعة مورد – {$order->order_number}",
            lines:           $lines,
        );
    }

    /**
     * One entry per refund installment on a sale return:
     *   sale_return_refund_payment → AR (1130) debit / Cash or Bank credit
     */
    public function postSaleReturnRefundPayment(SaleReturnPayment $payment): JournalEntry
    {
        $payment->loadMissing(['paymentMethod', 'saleReturn']);

        $return       = $payment->saleReturn;
        $branchId     = $return->branch_id;
        $fiscalYearId = $return->fiscal_year_id;
        $date         = is_string($payment->date) ? $payment->date : $payment->date->format('Y-m-d');

        $cashBankAccId = $this->resolveCashBankAccount($payment);
        $arAccount     = $this->resolveAccount(AccountCodes::AR);
        $amount        = round((float) $payment->amount, 4);

        $lines = [
            [
                'account_id'  => $arAccount->id,
                'debit'       => $amount,
                'credit'      => 0,
                'description' => "تسوية ذمم عميل (استرداد مرتجع) – {$return->return_number}",
                'contact_id'  => $return->contact_id,
            ],
            [
                'account_id'  => $cashBankAccId,
                'debit'       => 0,
                'credit'      => $amount,
                'description' => "دفع قسط استرداد مرتجع مبيعات – {$return->return_number}",
                'contact_id'  => $return->contact_id,
            ],
        ];

        return $this->findOrCreateAndPost(
            journalableType: 'SaleReturnPayment',
            journalableId:   $payment->id,
            subtype:         'sale_return_refund_payment',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     "قسط استرداد مرتجع مبيعات – {$return->return_number}",
            lines:           $lines,
        );
    }

    /**
     * ADR-18: Opening balance for a new customer or supplier contact.
     *   debit  → Control account (1130 AR / 2100 AP) debit / 3500 credit
     *   credit → 3500 debit / Control account (1130 AR / 2100 AP) credit
     */
    public function postContactOpeningBalance(
        Contact $contact,
        float $amount,
        string $balanceType,
        int $branchId,
        int $fiscalYearId,
        ?string $date = null
    ): JournalEntry {
        $amount = round($amount, 4);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('قيمة الرصيد الافتتاحي يجب أن تكون أكبر من الصفر.');
        }

        $controlCode = match ($contact->type) {
            'supplier' => AccountCodes::AP,
            'customer' => AccountCodes::AR,
            default    => $balanceType === 'credit' ? AccountCodes::AP : AccountCodes::AR,
        };

        $controlAccount        = $this->resolveAccount($controlCode);
        $openingBalancesAcc    = $this->resolveAccount(AccountCodes::OPENING_BALANCES);
        $entryDate             = $date ?? now()->toDateString();

        if ($balanceType === 'debit') {
            $lines = [
                [
                    'account_id'  => $controlAccount->id,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => "رصيد افتتاحي مدين – {$contact->name}",
                    'contact_id'  => $contact->id,
                ],
                [
                    'account_id'  => $openingBalancesAcc->id,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => "مقابل الأرصدة الافتتاحية – {$contact->name}",
                    'contact_id'  => $contact->id,
                ],
            ];
        } else {
            $lines = [
                [
                    'account_id'  => $openingBalancesAcc->id,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => "مقابل الأرصدة الافتتاحية – {$contact->name}",
                    'contact_id'  => $contact->id,
                ],
                [
                    'account_id'  => $controlAccount->id,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => "رصيد افتتاحي دائن – {$contact->name}",
                    'contact_id'  => $contact->id,
                ],
            ];
        }

        return $this->findOrCreateAndPost(
            journalableType: 'Contact',
            journalableId:   $contact->id,
            subtype:         'contact_opening_balance',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $entryDate,
            description:     "رصيد افتتاحي لجهة التعامل – {$contact->name}",
            lines:           $lines,
        );
    }

    /**
     * ADR-57: Opening balance for a newly created leaf account (SCR-03).
     *   debit  → Account debit / 3500 Opening Balances credit
     *   credit → 3500 Opening Balances debit / Account credit
     */
    public function postAccountOpeningBalance(
        Account $account,
        float $amount,
        string $balanceType,
        int $branchId,
        int $fiscalYearId,
        ?string $date = null
    ): JournalEntry {
        $amount = round($amount, 4);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('قيمة الرصيد الافتتاحي يجب أن تكون أكبر من الصفر.');
        }

        if ($account->is_header || $account->is_parent) {
            throw new \DomainException('لا يمكن تسجيل رصيد افتتاحي على حساب تجميعي.');
        }

        if (!$account->is_active) {
            throw new \DomainException('لا يمكن تسجيل رصيد افتتاحي على حساب غير نشط.');
        }

        if ($account->code === AccountCodes::OPENING_BALANCES) {
            throw new \DomainException('لا يمكن تسجيل رصيد افتتاحي على حساب الأرصدة الافتتاحية نفسه.');
        }

        $openingBalancesAcc = $this->resolveAccount(AccountCodes::OPENING_BALANCES);
        $entryDate          = $date ?? now()->toDateString();
        $accountLabel       = $account->name_ar ?: $account->name;

        if ($balanceType === 'debit') {
            $lines = [
                [
                    'account_id'  => $account->id,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => "رصيد افتتاحي مدين – {$accountLabel}",
                ],
                [
                    'account_id'  => $openingBalancesAcc->id,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => "مقابل الأرصدة الافتتاحية – {$accountLabel}",
                ],
            ];
        } else {
            $lines = [
                [
                    'account_id'  => $openingBalancesAcc->id,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => "مقابل الأرصدة الافتتاحية – {$accountLabel}",
                ],
                [
                    'account_id'  => $account->id,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => "رصيد افتتاحي دائن – {$accountLabel}",
                ],
            ];
        }

        return $this->findOrCreateAndPost(
            journalableType: 'Account',
            journalableId:   $account->id,
            subtype:         'account_opening_balance',
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $entryDate,
            description:     "رصيد افتتاحي للحساب [{$account->code}] {$accountLabel}",
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 10. CASH RECEIPT & PAYMENT VOUCHERS (ADR-54)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post a balanced journal entry for a cash/bank/network voucher:
     *   • receipt → Cash/Bank/Network debit / ContraAccount credit
     *   • payment → ContraAccount debit / Cash/Bank/Network credit
     */
    public function postVoucher(Voucher $voucher): JournalEntry
    {
        $voucher->loadMissing(['paymentMethod', 'treasury', 'bankAccount', 'contraAccount']);

        $branchId     = $voucher->branch_id;
        $fiscalYearId = $voucher->fiscal_year_id;
        $date         = is_string($voucher->date) ? $voucher->date : $voucher->date->format('Y-m-d');
        $amount       = round((float) $voucher->amount, 4);

        $cashBankAccId = $this->resolveCashBankAccount($voucher);
        $contraAccount = $voucher->contraAccount;

        if (! $contraAccount) {
            throw new MissingAccountException('الحساب المقابل للسند غير موجود في دليل الحسابات.');
        }

        $contactId = $voucher->contact_id ?: null;

        if ($voucher->type === 'receipt') {
            $subtype     = 'voucher_receipt';
            $description = "سند قبض رقم {$voucher->voucher_number}";
            $lines       = [
                [
                    'account_id'  => $cashBankAccId,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => $voucher->description ?: $description,
                    'contact_id'  => $contactId,
                ],
                [
                    'account_id'  => $contraAccount->id,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => $voucher->description ?: $description,
                    'contact_id'  => $contactId,
                ],
            ];
        } else {
            $subtype     = 'voucher_payment';
            $description = "سند صرف رقم {$voucher->voucher_number}";
            $lines       = [
                [
                    'account_id'  => $contraAccount->id,
                    'debit'       => $amount,
                    'credit'      => 0,
                    'description' => $voucher->description ?: $description,
                    'contact_id'  => $contactId,
                ],
                [
                    'account_id'  => $cashBankAccId,
                    'debit'       => 0,
                    'credit'      => $amount,
                    'description' => $voucher->description ?: $description,
                    'contact_id'  => $contactId,
                ],
            ];
        }

        return $this->findOrCreateAndPost(
            journalableType: 'Voucher',
            journalableId:   $voucher->id,
            subtype:         $subtype,
            branchId:        $branchId,
            fiscalYearId:    $fiscalYearId,
            date:            $date,
            description:     $description,
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 11. BANK TRANSFERS, DEPOSITS & WITHDRAWALS (ADR-55)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post a single balanced journal entry for a bank transfer/deposit/withdrawal:
     *   • Debit:  Destination GL Account (to_treasury / to_bank_account)
     *   • Credit: Source GL Account (from_treasury / from_bank_account)
     */
    public function postBankTransfer(BankTransfer $transfer): JournalEntry
    {
        $transfer->loadMissing(['fromTreasury', 'fromBankAccount', 'toTreasury', 'toBankAccount']);

        $fromAccountId = $transfer->resolveFromAccountId();
        $toAccountId   = $transfer->resolveToAccountId();

        if (! $fromAccountId) {
            throw new MissingAccountException('الحساب المحاسبي للطرف المصدر غير موجود.');
        }

        if (! $toAccountId) {
            throw new MissingAccountException('الحساب المحاسبي للطرف المستلم غير موجود.');
        }

        $units = $this->journalService->decimalToScaledUnits((string) $transfer->amount);
        $amountDecimal = $this->journalService->scaledUnitsToDecimal($units);

        [$subtype, $typeLabel] = match ($transfer->type) {
            BankTransfer::TYPE_DEPOSIT => ['bank_deposit', 'إيداع بنكي'],
            BankTransfer::TYPE_WITHDRAWAL => ['bank_withdrawal', 'سحب بنكي'],
            default => ['bank_transfer', 'تحويل بنكي'],
        };

        $description = "{$typeLabel} رقم {$transfer->transfer_number}";
        $lineDesc = $transfer->notes ?: $description;
        $date = is_string($transfer->date) ? $transfer->date : $transfer->date->format('Y-m-d');

        $lines = [
            [
                'account_id'  => $toAccountId,
                'debit'       => $amountDecimal,
                'credit'      => '0.0000',
                'description' => $lineDesc,
            ],
            [
                'account_id'  => $fromAccountId,
                'debit'       => '0.0000',
                'credit'      => $amountDecimal,
                'description' => $lineDesc,
            ],
        ];

        return $this->findOrCreateAndPost(
            journalableType: 'BankTransfer',
            journalableId:   $transfer->id,
            subtype:         $subtype,
            branchId:        (int) $transfer->branch_id,
            fiscalYearId:    (int) $transfer->fiscal_year_id,
            date:            $date,
            description:     $description,
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 12. CHECKS MANAGEMENT (ADR-56)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post balanced journal entry upon check creation:
     *   • received → Debit Notes Receivable (1160) / Credit ContraAccount
     *   • issued   → Debit ContraAccount / Credit Notes Payable (2120)
     */
    public function postCheckCreation(Check $check): JournalEntry
    {
        $units = $this->journalService->decimalToScaledUnits((string) $check->amount);
        $amountDecimal = $this->journalService->scaledUnitsToDecimal($units);
        $date = is_string($check->date) ? $check->date : $check->date->format('Y-m-d');
        $contactId = $check->contact_id ? (int) $check->contact_id : null;

        if ($check->type === Check::TYPE_RECEIVED) {
            $subtype = 'check_received_create';
            $description = "استلام شيك وارد رقم {$check->check_number} ({$check->document_number})";
            $lines = [
                [
                    'account_id' => (int) $check->checks_account_id,
                    'debit' => $amountDecimal,
                    'credit' => '0.0000',
                    'description' => $check->notes ?: $description,
                    'contact_id' => $contactId,
                ],
                [
                    'account_id' => (int) $check->contra_account_id,
                    'debit' => '0.0000',
                    'credit' => $amountDecimal,
                    'description' => $check->notes ?: $description,
                    'contact_id' => $contactId,
                ],
            ];
        } else {
            $subtype = 'check_issued_create';
            $description = "إصدار شيك صادر رقم {$check->check_number} ({$check->document_number})";
            $lines = [
                [
                    'account_id' => (int) $check->contra_account_id,
                    'debit' => $amountDecimal,
                    'credit' => '0.0000',
                    'description' => $check->notes ?: $description,
                    'contact_id' => $contactId,
                ],
                [
                    'account_id' => (int) $check->checks_account_id,
                    'debit' => '0.0000',
                    'credit' => $amountDecimal,
                    'description' => $check->notes ?: $description,
                    'contact_id' => $contactId,
                ],
            ];
        }

        return $this->findOrCreateAndPost(
            journalableType: 'Check',
            journalableId:   (int) $check->id,
            subtype:         $subtype,
            branchId:        (int) $check->branch_id,
            fiscalYearId:    (int) $check->fiscal_year_id,
            date:            $date,
            description:     $description,
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 13. EXPENSES (المصاريف)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post balanced journal entry for a check lifecycle transaction.
     * Note: 'deposit' has no GL impact; 'cancel' and 'return' use JournalService::reverse().
     */
    public function postCheckTransaction(Check $check, CheckTransaction $tx): ?JournalEntry
    {
        if (in_array($tx->action, [CheckTransaction::ACTION_DEPOSIT, CheckTransaction::ACTION_CANCEL, CheckTransaction::ACTION_RETURN], true)) {
            return null;
        }

        $units = $this->journalService->decimalToScaledUnits((string) $check->amount);
        $amountDecimal = $this->journalService->scaledUnitsToDecimal($units);
        $date = is_string($tx->date) ? $tx->date : $tx->date->format('Y-m-d');
        $subtype = "check_{$tx->action}_{$tx->id}";

        if ($tx->action === CheckTransaction::ACTION_COLLECT) {
            if (! $tx->target_account_id) {
                throw new MissingAccountException('الحساب المستهدف لتحصيل أو صرف الشيك غير محدد.');
            }

            if ($check->type === Check::TYPE_RECEIVED) {
                $description = "تحصيل شيك وارد رقم {$check->check_number}";
                $lines = [
                    [
                        'account_id' => (int) $tx->target_account_id,
                        'debit' => $amountDecimal,
                        'credit' => '0.0000',
                        'description' => $tx->notes ?: $description,
                    ],
                    [
                        'account_id' => (int) $check->checks_account_id,
                        'debit' => '0.0000',
                        'credit' => $amountDecimal,
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $check->contact_id ? (int) $check->contact_id : null,
                    ],
                ];
            } else {
                $description = "صرف شيك صادر رقم {$check->check_number}";
                $lines = [
                    [
                        'account_id' => (int) $check->checks_account_id,
                        'debit' => $amountDecimal,
                        'credit' => '0.0000',
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $check->contact_id ? (int) $check->contact_id : null,
                    ],
                    [
                        'account_id' => (int) $tx->target_account_id,
                        'debit' => '0.0000',
                        'credit' => $amountDecimal,
                        'description' => $tx->notes ?: $description,
                    ],
                ];
            }
        } elseif ($tx->action === CheckTransaction::ACTION_ENDORSE) {
            if (! $tx->target_account_id) {
                throw new MissingAccountException('الحساب المستفيد لتظهير الشيك غير محدد.');
            }

            $description = "تظهير شيك وارد رقم {$check->check_number}";
            $lines = [
                [
                    'account_id' => (int) $tx->target_account_id,
                    'debit' => $amountDecimal,
                    'credit' => '0.0000',
                    'description' => $tx->notes ?: $description,
                    'contact_id' => $tx->contact_id ? (int) $tx->contact_id : null,
                ],
                [
                    'account_id' => (int) $check->checks_account_id,
                    'debit' => '0.0000',
                    'credit' => $amountDecimal,
                    'description' => $tx->notes ?: $description,
                    'contact_id' => $check->contact_id ? (int) $check->contact_id : null,
                ],
            ];
        } elseif ($tx->action === CheckTransaction::ACTION_BOUNCE) {
            $contactId = $check->contact_id ? (int) $check->contact_id : null;
            if ($check->type === Check::TYPE_RECEIVED) {
                $description = "ارتداد شيك وارد رقم {$check->check_number}";
                $lines = [
                    [
                        'account_id' => (int) $check->contra_account_id,
                        'debit' => $amountDecimal,
                        'credit' => '0.0000',
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $contactId,
                    ],
                    [
                        'account_id' => (int) $check->checks_account_id,
                        'debit' => '0.0000',
                        'credit' => $amountDecimal,
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $contactId,
                    ],
                ];
            } else {
                $description = "ارتداد شيك صادر رقم {$check->check_number}";
                $lines = [
                    [
                        'account_id' => (int) $check->checks_account_id,
                        'debit' => $amountDecimal,
                        'credit' => '0.0000',
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $contactId,
                    ],
                    [
                        'account_id' => (int) $check->contra_account_id,
                        'debit' => '0.0000',
                        'credit' => $amountDecimal,
                        'description' => $tx->notes ?: $description,
                        'contact_id' => $contactId,
                    ],
                ];
            }
        } else {
            return null;
        }

        return $this->findOrCreateAndPost(
            journalableType: 'Check',
            journalableId:   (int) $check->id,
            subtype:         $subtype,
            branchId:        (int) $check->branch_id,
            fiscalYearId:    (int) $check->fiscal_year_id,
            date:            $date,
            description:     $description,
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 13. EXPENSES (المصاريف)
    // ──────────────────────────────────────────────────────────────

    /**
     * Post a single balanced journal entry for an expense:
     *   • Debit:  Expense Category GL Account (net amount)
     *   • Debit:  Input VAT Account (tax_amount, if > 0)
     *   • Credit: Cash/Bank/Network GL Account (total_amount)
     */
    public function postExpense(Expense $expense): JournalEntry
    {
        $expense->loadMissing(['category.account', 'tax.account', 'paymentMethod', 'treasury', 'bankAccount']);

        $expenseAccount = $expense->category?->account;
        if (! $expenseAccount) {
            throw new MissingAccountException('فئة المصروف غير مربوطة بحساب محاسبي في دليل الحسابات.');
        }

        if (! $expenseAccount->is_active || $expenseAccount->is_header || $expenseAccount->is_parent) {
            throw new MissingAccountException('الحساب المحاسبي لفئة المصروف معطل أو تجميعي؛ يجب ربطه بحساب فرعي نشط.');
        }

        $cashBankAccId = $this->resolveCashBankAccount($expense);

        $amountUnits = $this->journalService->decimalToScaledUnits((string) $expense->amount);
        $taxUnits    = $this->journalService->decimalToScaledUnits((string) $expense->tax_amount);
        $totalUnits  = $this->journalService->decimalToScaledUnits((string) $expense->total_amount);

        if ($amountUnits <= 0 || $totalUnits <= 0 || ($amountUnits + $taxUnits) !== $totalUnits) {
            throw new \DomainException('قيم المصروف والضريبة والإجمالي غير متوازنة.');
        }

        $amountStr = $this->journalService->scaledUnitsToDecimal($amountUnits);
        $taxStr    = $this->journalService->scaledUnitsToDecimal($taxUnits);
        $totalStr  = $this->journalService->scaledUnitsToDecimal($totalUnits);

        $desc = $expense->notes
            ? "مصروف رقم {$expense->expense_number} — {$expense->notes}"
            : "مصروف رقم {$expense->expense_number} ({$expense->category?->name})";

        $lines = [
            [
                'account_id'  => $expenseAccount->id,
                'debit'       => $amountStr,
                'credit'      => '0.0000',
                'description' => $desc,
            ],
        ];

        if ($taxUnits > 0) {
            $inputTaxAccId = $expense->tax?->account_id
                ? (int) $expense->tax->account_id
                : $this->resolveAccount(AccountCodes::INPUT_TAX)->id;

            $lines[] = [
                'account_id'  => $inputTaxAccId,
                'debit'       => $taxStr,
                'credit'      => '0.0000',
                'description' => "ضريبة مدخلات — {$expense->expense_number}",
            ];
        }

        $lines[] = [
            'account_id'  => $cashBankAccId,
            'debit'       => '0.0000',
            'credit'      => $totalStr,
            'description' => $desc,
        ];

        $date = is_string($expense->date) ? $expense->date : $expense->date->format('Y-m-d');

        return $this->findOrCreateAndPost(
            journalableType: 'Expense',
            journalableId:   (int) $expense->id,
            subtype:         'expense_payment',
            branchId:        (int) $expense->branch_id,
            fiscalYearId:    (int) $expense->fiscal_year_id,
            date:            $date,
            description:     $desc,
            lines:           $lines,
        );
    }

    // ──────────────────────────────────────────────────────────────
    // 10. REVERSAL ON DOCUMENT CANCELLATION / DELETION
    // ──────────────────────────────────────────────────────────────

    /**
     * Reverse all posted journal entries associated with a document.
     * Never deletes posted entries; creates reversing entries via JournalService::reverse().
     */
    public function reverseForDocument(string $journalableType, int $journalableId, ?string $reason = null): void
    {
        $entries = JournalEntry::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
            ->where('journalable_type', $journalableType)
            ->where('journalable_id', $journalableId)
            ->where('status', 'posted')
            ->get();

        foreach ($entries as $entry) {
            $this->journalService->reverse($entry, $reason);
        }
    }

    // ──────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────────

    /**
     * Resolve a system account by code.
     * Throws MissingAccountException if not found (stops the transaction).
     */
    private function resolveAccount(string $code): Account
    {
        $settingKey = AccountingSetting::CODE_TO_KEY_MAP[$code] ?? null;
        if ($settingKey && \Illuminate\Support\Facades\Schema::hasTable('accounting_settings')) {
            $configuredId = AccountingSetting::where('key', $settingKey)->value('account_id');
            if ($configuredId) {
                $configured = Account::find($configuredId);
                if ($configured) {
                    return $configured;
                }
            }
        }

        $account = Account::where('code', $code)->first();
        if (!$account) {
            throw new MissingAccountException(
                "الحساب المطلوب برقم ({$code}) غير موجود في دليل الحسابات. يرجى إضافته قبل ترحيل المستند."
            );
        }
        return $account;
    }

    /**
     * Resolve a per-product account with fallback to a system account by code.
     * Returns the account ID directly (int).
     */
    private function resolveProductAccount(?object $product, string $relation, string $fallbackCode): int
    {
        $accountId = $product?->$relation ?? null;
        if ($accountId) {
            return (int) $accountId;
        }
        return $this->resolveAccount($fallbackCode)->id;
    }

    /**
     * Resolve the debit GL account specifically for a SalePayment based on PaymentMethod::type.
     * Keeps resolveCashBankAccount() untouched for Vouchers, Expenses, Purchases, and Return Refunds.
     */
    private function resolveSalePaymentAccount(SalePayment $payment): int
    {
        $method = $payment->paymentMethod;
        if (! $method) {
            throw new MissingAccountException(
                'وسيلة الدفع غير موجودة أو غير مربوطة بالدفعة.'
            );
        }

        $type = $method->type;

        if ($type === 'credit' || $type === 'check') {
            throw new MissingAccountException(
                'لا يمكن ترحيل دفعة مبيعات بطريقة دفع آجل أو شيك.'
            );
        }

        if ($type === 'cash') {
            if ($payment->treasury_id && $payment->treasury?->account_id) {
                return (int) $payment->treasury->account_id;
            }
            if ($method->account_id) {
                return (int) $method->account_id;
            }
        } elseif ($type === 'bank') {
            if ($payment->bank_account_id && $payment->bankAccount?->account_id) {
                return (int) $payment->bankAccount->account_id;
            }
            if ($method->account_id) {
                return (int) $method->account_id;
            }
        } elseif (in_array($type, ['network', 'other'], true)) {
            if ($method->account_id) {
                return (int) $method->account_id;
            }
        }

        throw new MissingAccountException(
            'وسيلة الدفع / الخزينة / البنك غير مربوطة بحساب محاسبي. يرجى ربطها بحساب في دليل الحسابات قبل تسجيل الدفعة.'
        );
    }

    /**
     * Resolve the cash/bank/network account for a payment record.
     * Priority: treasury.account_id → bank_account.account_id → payment_method.account_id
     * Throws MissingAccountException if none is linked (no silent 1111 fallback).
     */
    private function resolveCashBankAccount(object $payment): int
    {
        if ($payment->treasury_id && $payment->treasury?->account_id) {
            return (int) $payment->treasury->account_id;
        }
        if ($payment->bank_account_id && $payment->bankAccount?->account_id) {
            return (int) $payment->bankAccount->account_id;
        }
        if ($payment->payment_method_id && $payment->paymentMethod?->account_id) {
            return (int) $payment->paymentMethod->account_id;
        }

        throw new MissingAccountException(
            'وسيلة الدفع / الخزينة / البنك غير مربوطة بحساب محاسبي. يرجى ربطها بحساب في دليل الحسابات قبل تسجيل الدفعة.'
        );
    }

    /**
     * Idempotency guard + create + post.
     *
     * If the entry already exists (same journalable + subtype) the method
     * returns early without touching the DB.  This makes the whole
     * operation safe to retry.
     */
    private function findOrCreateAndPost(
        string $journalableType,
        int    $journalableId,
        string $subtype,
        int    $branchId,
        int    $fiscalYearId,
        string $date,
        string $description,
        array  $lines,
    ): JournalEntry {
        // Check idempotency BEFORE inserting
        $existing = JournalEntry::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
            ->where('journalable_type', $journalableType)
            ->where('journalable_id', $journalableId)
            ->where('entry_subtype', $subtype)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Add entry_subtype to entryData so the model fills it
        $createdBy = Auth::id() ?? \App\Models\User::query()->value('id') ?? 1;

        $entry = $this->journalService->create([
            'date'             => $date,
            'fiscal_year_id'   => $fiscalYearId,
            'branch_id'        => $branchId,
            'description'      => $description,
            'journalable_type' => $journalableType,
            'journalable_id'   => $journalableId,
            'entry_subtype'    => $subtype,
            'created_by'       => $createdBy,
        ], $lines);

        return $this->journalService->post($entry);
    }
}
