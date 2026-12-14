<?php

namespace App\Services\Reports;

use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Expense;
use App\Models\Representative;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Voucher;
use App\Services\JournalService;
use Illuminate\Support\Facades\DB;

class CommercialReportService
{
    public function __construct(private JournalService $journalService)
    {
    }

    private function toUnits(mixed $value): int
    {
        return $this->journalService->decimalToScaledUnits((string) ($value ?? '0'));
    }

    private function fromUnits(int $units): string
    {
        return $this->journalService->scaledUnitsToDecimal($units);
    }

    public function getSuppliersAndCustomers(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $type = $filters['contact_type'] ?? null; // customer | supplier | both

        $q = Contact::query();
        if ($type && in_array($type, ['customer', 'supplier', 'both'], true)) {
            $q->where('type', $type);
        }

        $contacts = $q->orderBy('name')->get();

        $salesByContact = SaleOrder::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereNotNull('contact_id')
            ->groupBy('contact_id')
            ->selectRaw('contact_id, COALESCE(SUM(total_amount), 0) as total_sales')
            ->pluck('total_sales', 'contact_id');

        $saleReturnsByContact = SaleReturn::query()
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereNotNull('contact_id')
            ->groupBy('contact_id')
            ->selectRaw('contact_id, COALESCE(SUM(total_amount), 0) as total_returns')
            ->pluck('total_returns', 'contact_id');

        $purchasesByContact = DB::table('purchase_orders')
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereNotNull('contact_id')
            ->groupBy('contact_id')
            ->selectRaw('contact_id, COALESCE(SUM(total_amount), 0) as total_purchases')
            ->pluck('total_purchases', 'contact_id');

        $rows = $contacts->map(function ($c) use ($salesByContact, $saleReturnsByContact, $purchasesByContact) {
            $openingUnits = $this->toUnits($c->opening_balance ?? 0);
            $salesUnits = $this->toUnits($salesByContact[$c->id] ?? 0);
            $saleReturnUnits = $this->toUnits($saleReturnsByContact[$c->id] ?? 0);
            $purchaseUnits = $this->toUnits($purchasesByContact[$c->id] ?? 0);
            $netDueUnits = $openingUnits + ($salesUnits - $saleReturnUnits) - $purchaseUnits;

            return [
                'id'              => $c->id,
                'name'            => $c->name,
                'type'            => $c->type,
                'phone'           => $c->phone ?? $c->mobile ?? '—',
                'opening_balance' => $this->fromUnits($openingUnits),
                'total_purchase'  => $this->fromUnits($purchaseUnits),
                'total_sale'      => $this->fromUnits($salesUnits),
                'sale_return'     => $this->fromUnits($saleReturnUnits),
                'net_due'         => $this->fromUnits($netDueUnits),
            ];
        })->values();

        return ['rows' => $rows];
    }

    public function getCustomerGroups(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $q = DB::table('contact_groups as cg')
            ->leftJoin('contacts as c', 'c.contact_group_id', '=', 'cg.id')
            ->leftJoin('sale_orders as so', function ($join) use ($branchIds, $dateFrom, $dateTo) {
                $join->on('so.contact_id', '=', 'c.id')
                     ->whereIn('so.branch_id', $branchIds)
                     ->whereNotIn('so.status', ['draft', 'cancelled']);
                if ($dateFrom) $join->whereDate('so.date', '>=', $dateFrom);
                if ($dateTo) $join->whereDate('so.date', '<=', $dateTo);
            })
            ->groupBy('cg.id', 'cg.name')
            ->selectRaw('
                cg.id,
                cg.name as group_name,
                COUNT(DISTINCT c.id) as customers_count,
                COUNT(DISTINCT so.id) as invoices_count,
                COALESCE(SUM(so.total_amount), 0) as total_sales
            ')
            ->orderByDesc('total_sales')
            ->get()
            ->map(fn ($r) => [
                'id'              => $r->id,
                'group_name'      => $r->group_name,
                'customers_count' => (int) $r->customers_count,
                'invoices_count'  => (int) $r->invoices_count,
                'total_sales'     => $this->fromUnits($this->toUnits($r->total_sales)),
            ]);

        return ['rows' => $q];
    }

    public function getSalesSummary(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $q = SaleOrder::query()
            ->with(['contact:id,name', 'branch:id,name'])
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled']);

        if ($dateFrom) $q->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $q->whereDate('date', '<=', $dateTo);

        $orders = $q->orderByDesc('date')->limit(500)->get();

        $rows = $orders->map(fn ($so) => [
            'id'             => $so->id,
            'date'     => (string) $so->date,
            'order_number'   => $so->order_number,
            'customer_name'  => $so->contact?->name ?? 'عميل نقدي',
            'branch_name'    => $so->branch?->name ?? '—',
            'subtotal'       => $this->fromUnits($this->toUnits($so->subtotal)),
            'discount'       => $this->fromUnits($this->toUnits($so->discount_amount)),
            'tax'            => $this->fromUnits($this->toUnits($so->tax_amount)),
            'total_amount'   => $this->fromUnits($this->toUnits($so->total_amount)),
            'paid_amount'    => $this->fromUnits($this->toUnits($so->paid_amount ?? 0)),
            'payment_status' => $so->payment_status ?? '—',
        ]);

        $totalSalesUnits = $orders->reduce(fn ($c, $o) => $c + $this->toUnits($o->total_amount), 0);
        $totalPaidUnits = $orders->reduce(fn ($c, $o) => $c + $this->toUnits($o->paid_amount ?? 0), 0);

        return [
            'summary' => [
                'invoices_count' => $orders->count(),
                'total_sales'    => $this->fromUnits($totalSalesUnits),
                'total_paid'     => $this->fromUnits($totalPaidUnits),
                'total_due'      => $this->fromUnits($totalSalesUnits - $totalPaidUnits),
            ],
            'rows' => $rows->values(),
        ];
    }

    public function getNetSalesAndReturnsByProduct(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $salesQ = DB::table('sale_order_lines as sol')
            ->join('sale_orders as so', 'so.id', '=', 'sol.sale_order_id')
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->whereIn('so.branch_id', $branchIds)
            ->whereNotIn('so.status', ['draft', 'cancelled']);

        if ($dateFrom) $salesQ->whereDate('so.date', '>=', $dateFrom);
        if ($dateTo) $salesQ->whereDate('so.date', '<=', $dateTo);

        $sales = $salesQ->groupBy('p.id', 'p.name', 'p.sku')
            ->selectRaw('p.id, p.name, p.sku, COALESCE(SUM(sol.quantity), 0) as sold_qty, COALESCE(SUM(sol.total_amount), 0) as sold_total')
            ->get()
            ->keyBy('id');

        $returnsQ = DB::table('sale_return_lines as srl')
            ->join('sale_returns as sr', 'sr.id', '=', 'srl.sale_return_id')
            ->whereIn('sr.branch_id', $branchIds)
            ->whereNotIn('sr.status', ['draft', 'cancelled']);

        if ($dateFrom) $returnsQ->whereDate('sr.date', '>=', $dateFrom);
        if ($dateTo) $returnsQ->whereDate('sr.date', '<=', $dateTo);

        $returns = $returnsQ->groupBy('srl.product_id')
            ->selectRaw('srl.product_id, COALESCE(SUM(srl.quantity), 0) as ret_qty, COALESCE(SUM(srl.total_amount), 0) as ret_total')
            ->get()
            ->keyBy('product_id');

        $rows = $sales->map(function ($s) use ($returns) {
            $ret = $returns->get($s->id);
            $soldUnits = $this->toUnits($s->sold_total);
            $retUnits = $this->toUnits($ret->ret_total ?? 0);
            return [
                'id'           => $s->id,
                'product_name' => $s->name,
                'sku'          => $s->sku ?? '—',
                'sold_qty'     => (float) $s->sold_qty,
                'sold_total'   => $this->fromUnits($soldUnits),
                'return_qty'   => (float) ($ret->ret_qty ?? 0),
                'return_total' => $this->fromUnits($retUnits),
                'net_qty'      => (float) $s->sold_qty - (float) ($ret->ret_qty ?? 0),
                'net_total'    => $this->fromUnits($soldUnits - $retUnits),
            ];
        })->values();

        return ['rows' => $rows];
    }

    public function getCustomersNetSales(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $salesQ = DB::table('sale_orders as so')
            ->leftJoin('contacts as c', 'c.id', '=', 'so.contact_id')
            ->whereIn('so.branch_id', $branchIds)
            ->whereNotIn('so.status', ['draft', 'cancelled']);
        if ($dateFrom) $salesQ->whereDate('so.date', '>=', $dateFrom);
        if ($dateTo) $salesQ->whereDate('so.date', '<=', $dateTo);

        $sales = $salesQ->groupBy('c.id', 'c.name')
            ->selectRaw("COALESCE(c.id, 0) as id, COALESCE(c.name, 'عميل نقدي') as customer_name, COUNT(so.id) as invoices_count, COALESCE(SUM(so.total_amount), 0) as gross_sales")
            ->get();

        $returnsQ = DB::table('sale_returns as sr')
            ->whereIn('sr.branch_id', $branchIds)
            ->whereNotIn('sr.status', ['draft', 'cancelled']);
        if ($dateFrom) $returnsQ->whereDate('sr.date', '>=', $dateFrom);
        if ($dateTo) $returnsQ->whereDate('sr.date', '<=', $dateTo);

        $returns = $returnsQ->groupBy(DB::raw('COALESCE(sr.contact_id, 0)'))
            ->selectRaw('COALESCE(sr.contact_id, 0) as cid, COALESCE(SUM(sr.total_amount), 0) as total_returns')
            ->pluck('total_returns', 'cid');

        $rows = $sales->map(function ($s) use ($returns) {
            $grossUnits = $this->toUnits($s->gross_sales);
            $retUnits = $this->toUnits($returns[$s->id] ?? 0);
            return [
                'id'             => $s->id,
                'customer_name'  => $s->customer_name,
                'invoices_count' => (int) $s->invoices_count,
                'gross_sales'    => $this->fromUnits($grossUnits),
                'total_returns'  => $this->fromUnits($retUnits),
                'net_sales'      => $this->fromUnits($grossUnits - $retUnits),
            ];
        })->values();

        return ['rows' => $rows];
    }

    public function getSalesRepresentativeReport(array $filters, array $allowedBranchIds): array
    {
        $branchIds = !empty($filters['branch_id']) && in_array((int) $filters['branch_id'], $allowedBranchIds, true)
            ? [(int) $filters['branch_id']]
            : $allowedBranchIds;

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $repId = $filters['representative_id'] ?? null;

        $representatives = Representative::query()
            ->select('id', 'user_id', 'name', 'commission_rate')
            ->get();

        $repRates = $representatives->keyBy('id');

        $salesQ = SaleOrder::query()
            ->with(['contact:id,name', 'representative:id,name,commission_rate'])
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereNotNull('representative_id');
        if ($repId) $salesQ->where('representative_id', $repId);
        if ($dateFrom) $salesQ->whereDate('date', '>=', $dateFrom);
        if ($dateTo) $salesQ->whereDate('date', '<=', $dateTo);

        $salesOrders = $salesQ->orderByDesc('date')->get();

        $salesRows = $salesOrders->map(fn ($so) => [
            'id'           => $so->id,
            'date'         => (string) $so->date,
            'ref_no'       => $so->order_number,
            'rep_name'     => $so->representative?->name ?? '—',
            'customer'     => $so->contact?->name ?? 'عميل نقدي',
            'total_amount' => $this->fromUnits($this->toUnits($so->total_amount)),
        ]);

        $commissionRows = $salesOrders->map(function ($so) use ($repRates) {
            $rep = $repRates->get($so->representative_id);
            $rateBp = (int) round(((float) ($rep?->commission_rate ?? 0)) * 100);
            $orderUnits = $this->toUnits($so->total_amount);
            $commUnits = $rateBp > 0 ? intdiv($orderUnits * $rateBp, 10000) : 0;

            return [
                'id'           => $so->id,
                'date'         => (string) $so->date,
                'ref_no'       => $so->order_number,
                'rep_name'     => $so->representative?->name ?? '—',
                'customer'     => $so->contact?->name ?? 'عميل نقدي',
                'total_amount' => $this->fromUnits($commUnits),
            ];
        });

        $linkedUserIds = $repId
            ? array_filter([$repRates->get((int) $repId)?->user_id])
            : $representatives->pluck('user_id')->filter()->unique()->values()->all();

        $expenseRows = collect();
        $collectionRows = collect();

        if (!empty($linkedUserIds)) {
            $expQ = Expense::query()
                ->with(['category:id,name', 'creator:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->whereIn('created_by', $linkedUserIds);
            if ($dateFrom) $expQ->whereDate('date', '>=', $dateFrom);
            if ($dateTo) $expQ->whereDate('date', '<=', $dateTo);

            $expenseRows = $expQ->orderByDesc('date')->get()->map(fn ($e) => [
                'id'           => $e->id,
                'date'         => (string) $e->date,
                'ref_no'       => $e->expense_number ?? ('EXP-' . $e->id),
                'rep_name'     => $e->creator?->name ?? '—',
                'customer'     => $e->category?->name ?? 'مصروف',
                'total_amount' => $this->fromUnits($this->toUnits($e->total_amount)),
            ]);

            $vouQ = Voucher::query()
                ->with(['contact:id,name', 'creator:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->where('type', 'receipt')
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->whereIn('created_by', $linkedUserIds);
            if ($dateFrom) $vouQ->whereDate('date', '>=', $dateFrom);
            if ($dateTo) $vouQ->whereDate('date', '<=', $dateTo);

            $collectionRows = $vouQ->orderByDesc('date')->get()->map(fn ($v) => [
                'id'           => $v->id,
                'date'         => (string) $v->date,
                'ref_no'       => $v->voucher_number,
                'rep_name'     => $v->creator?->name ?? '—',
                'customer'     => $v->contact?->name ?? '—',
                'total_amount' => $this->fromUnits($this->toUnits($v->amount)),
            ]);
        }

        $totalSalesUnits = $salesRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['total_amount']), 0);
        $totalExpenseUnits = $expenseRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['total_amount']), 0);
        $totalCommissionUnits = $commissionRows->reduce(fn ($c, $r) => $c + $this->toUnits($r['total_amount']), 0);

        return [
            'representatives' => $representatives,
            'summary' => [
                'total_sales'      => $this->fromUnits($totalSalesUnits),
                'invoices_count'   => $salesRows->count(),
                'total_expenses'   => $this->fromUnits($totalExpenseUnits),
                'total_commission' => $this->fromUnits($totalCommissionUnits),
            ],
            'tabs' => [
                'sales'       => $salesRows->values(),
                'expenses'    => $expenseRows->values(),
                'collections' => $collectionRows->values(),
                'commissions' => $commissionRows->values(),
            ],
        ];
    }
}
