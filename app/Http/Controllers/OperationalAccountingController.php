<?php

namespace App\Http\Controllers;

use App\Exceptions\ClosedFiscalYearException;
use App\Exceptions\MissingAccountException;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\SaleOrder;
use App\Models\SalePayment;
use App\Services\AccountingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OperationalAccountingController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.operations.view') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بعرض عمليات المبيعات والمشتريات.'
        );

        $tab = (string) $request->input('tab', 'sales');
        if (!in_array($tab, ['sales', 'sale_payments', 'purchases', 'purchase_payments'], true)) {
            $tab = 'sales';
        }

        $canViewAllBranches = (bool) ($user && $user->can('branches.view_all'));
        $selectedBranchId = $canViewAllBranches
            ? ($request->filled('branch_id') ? (int) $request->input('branch_id') : null)
            : ($user?->branch_id ? (int) $user->branch_id : -1);

        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $rows = match ($tab) {
            'sales'             => $this->querySales($selectedBranchId, $search, $perPage),
            'sale_payments'     => $this->querySalePayments($selectedBranchId, $search, $perPage),
            'purchases'         => $this->queryPurchases($selectedBranchId, $search, $perPage),
            'purchase_payments' => $this->queryPurchasePayments($selectedBranchId, $search, $perPage),
        };

        return Inertia::render('Accounting/Operations/Index', [
            'tab'      => $tab,
            'rows'     => $rows,
            'branches' => $canViewAllBranches
                ? Branch::query()->where('is_active', true)->orderBy('id')->get(['id', 'name'])
                : [],
            'filters'  => [
                'search'    => $search,
                'branch_id' => $selectedBranchId && $selectedBranchId > 0 ? (string) $selectedBranchId : '',
                'per_page'  => $perPage,
            ],
            'can'      => [
                'post'              => (bool) ($user?->can('accounting.operations.post') || $user?->can('accounting.view')),
                'view_all_branches' => $canViewAllBranches,
            ],
        ]);
    }

    public function post(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('accounting.operations.post') || $user?->can('accounting.view'),
            403,
            'غير مصرح لك بترحيل العمليات المحاسبية.'
        );

        $validated = $request->validate([
            'type' => ['required', 'in:sales,sale_payments,purchases,purchase_payments'],
            'id'   => ['required', 'integer'],
        ]);

        try {
            DB::transaction(function () use ($validated, $user) {
                if ($validated['type'] === 'sales') {
                    $doc = SaleOrder::findOrFail($validated['id']);
                    $this->assertBranch($user, $doc->branch_id);
                    $this->accountingService->postSaleInvoice($doc);
                } elseif ($validated['type'] === 'sale_payments') {
                    $doc = SalePayment::with('saleOrder')->findOrFail($validated['id']);
                    $this->assertBranch($user, $doc->saleOrder?->branch_id);
                    $this->accountingService->postCustomerPayment($doc);
                } elseif ($validated['type'] === 'purchases') {
                    $doc = PurchaseOrder::findOrFail($validated['id']);
                    $this->assertBranch($user, $doc->branch_id);
                    $this->accountingService->postPurchaseInvoice($doc);
                } elseif ($validated['type'] === 'purchase_payments') {
                    $doc = PurchasePayment::with('purchaseOrder')->findOrFail($validated['id']);
                    $this->assertBranch($user, $doc->purchaseOrder?->branch_id);
                    $this->accountingService->postSupplierPayment($doc);
                }
            });
        } catch (ClosedFiscalYearException|MissingAccountException|DomainException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'تم ترحيل العملية محاسبياً بنجاح.');
    }

    private function assertBranch($user, ?int $branchId): void
    {
        if ($user && !$user->can('branches.view_all')) {
            if (!$user->branch_id || (int) $branchId !== (int) $user->branch_id) {
                abort(403, 'غير مصرح لك بالوصول لعملية فرع آخر.');
            }
        }
    }

    private function querySales(?int $branchId, string $search, int $perPage)
    {
        $query = SaleOrder::query()->with(['contact:id,name', 'branch:id,name']);
        $this->applyBranchFilter($query, $branchId);
        if ($search !== '') {
            $query->where('order_number', 'like', "%{$search}%");
        }
        $paginated = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        $ids = $paginated->getCollection()->pluck('id')->all();
        $journals = $this->loadJournalsMap('SaleOrder', $ids);

        $paginated->getCollection()->transform(function (SaleOrder $o) use ($journals) {
            $je = $journals[$o->id] ?? null;
            return [
                'id'               => $o->id,
                'document_number'  => $o->order_number,
                'date'             => $o->date?->format('Y-m-d') ?? (string) $o->date,
                'branch_name'      => $o->branch?->name ?? '—',
                'party_name'       => $o->contact?->name ?? 'عميل نقدي',
                'payment_status'   => $o->payment_status,
                'amount'           => (float) $o->total_amount,
                'journal_entry_id' => $je?->id,
                'journal_number'   => $je?->entry_number,
                'journal_status'   => $je?->status,
                'document_url'     => "/sales/{$o->id}",
            ];
        });

        return $paginated;
    }

    private function querySalePayments(?int $branchId, string $search, int $perPage)
    {
        $query = SalePayment::query()->with(['saleOrder.contact:id,name', 'saleOrder.branch:id,name']);
        if ($branchId === -1) {
            $query->whereRaw('1 = 0');
        } elseif ($branchId !== null && $branchId > 0) {
            $query->whereHas('saleOrder', fn ($q) => $q->where('branch_id', $branchId));
        }
        if ($search !== '') {
            $query->where('payment_number', 'like', "%{$search}%");
        }
        $paginated = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        $ids = $paginated->getCollection()->pluck('id')->all();
        $journals = $this->loadJournalsMap('SalePayment', $ids);

        $paginated->getCollection()->transform(function (SalePayment $p) use ($journals) {
            $je = $journals[$p->id] ?? null;
            return [
                'id'               => $p->id,
                'document_number'  => $p->payment_number ?? "SP-{$p->id}",
                'date'             => $p->payment_date?->format('Y-m-d') ?? (string) $p->payment_date,
                'branch_name'      => $p->saleOrder?->branch?->name ?? '—',
                'party_name'       => $p->saleOrder?->contact?->name ?? 'عميل نقدي',
                'payment_status'   => 'paid',
                'amount'           => (float) $p->amount,
                'journal_entry_id' => $je?->id,
                'journal_number'   => $je?->entry_number,
                'journal_status'   => $je?->status,
                'document_url'     => $p->sale_order_id ? "/sales/{$p->sale_order_id}" : null,
            ];
        });

        return $paginated;
    }

    private function queryPurchases(?int $branchId, string $search, int $perPage)
    {
        $query = PurchaseOrder::query()->with(['contact:id,name', 'branch:id,name']);
        $this->applyBranchFilter($query, $branchId);
        if ($search !== '') {
            $query->where('order_number', 'like', "%{$search}%");
        }
        $paginated = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        $ids = $paginated->getCollection()->pluck('id')->all();
        $journals = $this->loadJournalsMap('PurchaseOrder', $ids);

        $paginated->getCollection()->transform(function (PurchaseOrder $o) use ($journals) {
            $je = $journals[$o->id] ?? null;
            return [
                'id'               => $o->id,
                'document_number'  => $o->order_number,
                'date'             => $o->date?->format('Y-m-d') ?? (string) $o->date,
                'branch_name'      => $o->branch?->name ?? '—',
                'party_name'       => $o->contact?->name ?? '—',
                'payment_status'   => $o->payment_status,
                'amount'           => (float) $o->total_amount,
                'journal_entry_id' => $je?->id,
                'journal_number'   => $je?->entry_number,
                'journal_status'   => $je?->status,
                'document_url'     => "/purchases/{$o->id}",
            ];
        });

        return $paginated;
    }

    private function queryPurchasePayments(?int $branchId, string $search, int $perPage)
    {
        $query = PurchasePayment::query()->with(['purchaseOrder.contact:id,name', 'purchaseOrder.branch:id,name']);
        if ($branchId === -1) {
            $query->whereRaw('1 = 0');
        } elseif ($branchId !== null && $branchId > 0) {
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('branch_id', $branchId));
        }
        if ($search !== '') {
            $query->where('payment_number', 'like', "%{$search}%");
        }
        $paginated = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        $ids = $paginated->getCollection()->pluck('id')->all();
        $journals = $this->loadJournalsMap('PurchasePayment', $ids);

        $paginated->getCollection()->transform(function (PurchasePayment $p) use ($journals) {
            $je = $journals[$p->id] ?? null;
            return [
                'id'               => $p->id,
                'document_number'  => $p->payment_number ?? "PP-{$p->id}",
                'date'             => $p->payment_date?->format('Y-m-d') ?? (string) $p->payment_date,
                'branch_name'      => $p->purchaseOrder?->branch?->name ?? '—',
                'party_name'       => $p->purchaseOrder?->contact?->name ?? '—',
                'payment_status'   => 'paid',
                'amount'           => (float) $p->amount,
                'journal_entry_id' => $je?->id,
                'journal_number'   => $je?->entry_number,
                'journal_status'   => $je?->status,
                'document_url'     => $p->purchase_order_id ? "/purchases/{$p->purchase_order_id}" : null,
            ];
        });

        return $paginated;
    }

    private function applyBranchFilter($query, ?int $branchId): void
    {
        if ($branchId === -1) {
            $query->whereRaw('1 = 0');
        } elseif ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }
    }

    private function loadJournalsMap(string $morphType, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return JournalEntry::query()
            ->where('journalable_type', $morphType)
            ->whereIn('journalable_id', $ids)
            ->orderByDesc('id')
            ->get(['id', 'entry_number', 'status', 'journalable_id'])
            ->keyBy('journalable_id')
            ->all();
    }
}
