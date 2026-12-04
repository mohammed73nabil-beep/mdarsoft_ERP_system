<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactLedgerEntry;
use App\Models\FiscalYear;
use App\Models\PurchasePayment;
use App\Models\Representative;
use App\Models\SalePayment;
use App\Models\Scopes\BranchScope;
use App\Models\SellingPriceGroup;
use App\Services\AccountingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService,
    ) {}
    // ─────────────────────────────────────────────────────────────────────────
    // الموردين (Suppliers)
    // ─────────────────────────────────────────────────────────────────────────

    public function suppliersIndex(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('contacts.suppliers.view') ||
            $user?->can('contacts.view'),
            403,
            'غير مصرح لك بعرض قائمة الموردين.'
        );

        $query = Contact::query()
            ->whereIn('type', ['supplier', 'both'])
            ->with(['group:id,name', 'representative:id,name'])
            ->withSum('ledgerEntries as total_debit', 'debit')
            ->withSum('ledgerEntries as total_credit', 'credit')
            ->withSum(
                ['purchaseOrders as total_purchases_amount' => fn ($q) => $q->where('status', '!=', 'cancelled')],
                'total_amount'
            )
            ->withSum(
                ['purchaseOrders as total_purchases_paid' => fn ($q) => $q->where('status', '!=', 'cancelled')],
                'paid_amount'
            )
            ->withSum(
                ['purchaseReturns as total_returns_amount' => fn ($q) => $q->where('status', '!=', 'cancelled')],
                'total_amount'
            );

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('phone_alt', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('contact_group_id')) {
            $query->where('contact_group_id', $request->input('contact_group_id'));
        }

        if ($request->filled('representative_id')) {
            $query->where('representative_id', $request->input('representative_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->query('export') === 'csv') {
            return $this->streamContactsCsv($query, 'suppliers', 'الموردين');
        }

        // Global metrics across all filtered suppliers (not just current page)
        $metricsBase = (clone $query)->toBase();
        $matchingIdsSub = Contact::query()
            ->whereIn('type', ['supplier', 'both'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->input('search'));
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('phone_alt', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('tax_number', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('contact_group_id'), fn ($q) => $q->where('contact_group_id', $request->input('contact_group_id')))
            ->when($request->filled('representative_id'), fn ($q) => $q->where('representative_id', $request->input('representative_id')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)));

        $totalSuppliersCount = (clone $matchingIdsSub)->count();
        $totalPayable = (float) ContactLedgerEntry::whereIn('contact_id', (clone $matchingIdsSub)->select('id'))
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as net')
            ->value('net');

        $perPage = $this->resolvePerPage($request, 15);
        $suppliers = $query->orderBy('name')->paginate($perPage)->withQueryString();

        $suppliers->getCollection()->transform(function ($contact) {
            $debit = (float) ($contact->total_debit ?? 0);
            $credit = (float) ($contact->total_credit ?? 0);
            $contact->current_balance = round($credit - $debit, 4);
            $contact->unpaid_purchases = round(
                max(0, (float) ($contact->total_purchases_amount ?? 0) - (float) ($contact->total_purchases_paid ?? 0)),
                4
            );
            $contact->returns_due = round((float) ($contact->total_returns_amount ?? 0), 4);
            return $contact;
        });

        $groups = ContactGroup::whereIn('type', ['supplier', 'both'])->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Suppliers/Index', [
            'suppliers'       => $suppliers,
            'groups'          => $groups,
            'representatives' => $representatives,
            'metrics'         => [
                'total_count'   => $totalSuppliersCount,
                'total_payable' => round($totalPayable, 4),
            ],
            'filters' => $request->only(['search', 'contact_group_id', 'representative_id', 'is_active', 'per_page']),
            'can'     => $this->contactPermissions($user, 'supplier'),
        ]);
    }

    public function suppliersCreate(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('contacts.suppliers.view') ||
            $request->user()?->can('contacts.create'),
            403,
            'غير مصرح لك بإضافة مورد جديد.'
        );

        $groups = ContactGroup::whereIn('type', ['supplier', 'both'])->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Suppliers/Create', [
            'groups'          => $groups,
            'representatives' => $representatives,
        ]);
    }

    public function suppliersStore(StoreContactRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['type'] = $data['type'] ?? 'supplier';
        $data['credit_limit'] = $data['credit_limit'] ?? 0;
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        $contact = DB::transaction(function () use ($data) {
            if (empty($data['code'])) {
                $data['code'] = $this->generateUniqueCode('SUP-');
            }

            $contact = Contact::create($data);

            // Record initial ledger entry and GL entry if opening balance exists
            $openingBalance = (float) ($data['opening_balance'] ?? 0);
            if ($openingBalance > 0) {
                $balanceType = ($data['opening_balance_type'] ?? 'credit') === 'debit' ? 'debit' : 'credit';
                $this->recordOpeningBalance(
                    contact:        $contact,
                    openingBalance: $openingBalance,
                    balanceType:    $balanceType,
                    description:    'رصيد افتتاحي عند إنشاء جهة التعامل',
                );
            }

            return $contact;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إضافة المورد بنجاح.',
                'contact' => $contact,
            ], 201);
        }

        return redirect()->route('contacts.suppliers.show', $contact->id)
            ->with('success', 'تم إضافة المورد بنجاح.');
    }

    public function suppliersShow(Request $request, Contact $contact): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('contacts.suppliers.view') ||
            $user?->can('contacts.view'),
            403,
            'غير مصرح لك بعرض بيانات المورد.'
        );

        abort_unless($contact->isSupplier(), 404, 'جهة التعامل ليست مورداً.');

        $contact->load([
            'group:id,name',
            'representative:id,name',
            'sellingPriceGroup:id,name',
            'purchaseOrders' => fn ($q) => $q->with('branch:id,name')->latest('date')->latest('id')->take(15)->select(
                'id', 'order_number', 'contact_id', 'branch_id', 'date', 'total_amount', 'paid_amount', 'status', 'payment_status'
            ),
            'purchaseReturns' => fn ($q) => $q->with('originalPurchase:id,order_number')->latest('date')->latest('id')->take(10)->select(
                'id', 'return_number', 'original_purchase_id', 'contact_id', 'date', 'total_amount', 'status', 'refund_status'
            ),
            'ledgerEntries' => fn ($q) => $q->latest('date')->latest('id')->take(15),
        ]);

        if ($contact->isCustomer()) {
            $contact->load([
                'saleOrders' => fn ($q) => $q->with('branch:id,name')->latest('date')->latest('id')->take(10)->select(
                    'id', 'order_number', 'contact_id', 'branch_id', 'date', 'total_amount', 'paid_amount', 'status', 'payment_status'
                ),
                'saleReturns' => fn ($q) => $q->with('originalSale:id,order_number')->latest('date')->latest('id')->take(10)->select(
                    'id', 'return_number', 'original_sale_id', 'contact_id', 'date', 'total_amount', 'status', 'refund_method'
                ),
            ]);
        }

        $payments = PurchasePayment::query()
            ->whereHas('purchaseOrder', fn ($q) => $q->where('contact_id', $contact->id))
            ->with(['purchaseOrder:id,order_number', 'paymentMethod:id,name'])
            ->latest('date')
            ->latest('id')
            ->take(15)
            ->get();

        $totalPurchases = (float) $contact->purchaseOrders()->where('status', '!=', 'cancelled')->sum('total_amount');
        $totalPaid = (float) $contact->purchaseOrders()->where('status', '!=', 'cancelled')->sum('paid_amount');
        $totalReturns = (float) $contact->purchaseReturns()->where('status', '!=', 'cancelled')->sum('total_amount');
        $debit = (float) $contact->ledgerEntries()->sum('debit');
        $credit = (float) $contact->ledgerEntries()->sum('credit');
        $currentBalance = round($credit - $debit, 4);

        return Inertia::render('Contacts/Suppliers/Show', [
            'contact'  => $contact,
            'payments' => $payments,
            'stats'    => [
                'total_purchases' => round($totalPurchases, 4),
                'total_paid'      => round($totalPaid, 4),
                'total_returns'   => round($totalReturns, 4),
                'unpaid_amount'   => round(max(0, $totalPurchases - $totalPaid), 4),
                'current_balance' => $currentBalance,
                'credit_limit'    => (float) $contact->credit_limit,
                'orders_count'    => $contact->purchaseOrders()->where('status', '!=', 'cancelled')->count(),
            ],
            'can' => $this->contactPermissions($user, $contact->type),
        ]);
    }

    public function suppliersEdit(Request $request, Contact $contact): Response
    {
        $user = $request->user();
        $isAdmin = $user?->hasRole('مدير النظام') || $user?->hasRole('admin');
        $authorized = $isAdmin || (
            $contact->type === 'both'
                ? ($user?->can('contacts.suppliers.view') && $user?->can('contacts.customers.view'))
                : $user?->can('contacts.suppliers.view')
        );

        abort_unless($authorized, 403, 'غير مصرح لك بتعديل بيانات المورد.');
        abort_unless($contact->isSupplier(), 404, 'جهة التعامل ليست مورداً.');

        $groups = ContactGroup::whereIn('type', ['supplier', 'both'])->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Suppliers/Edit', [
            'contact'         => $contact,
            'groups'          => $groups,
            'representatives' => $representatives,
        ]);
    }

    public function suppliersUpdate(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        $data = $request->validated();
        $contact->update($data);

        return redirect()->route('contacts.suppliers.show', $contact->id)
            ->with('success', 'تم تحديث بيانات المورد بنجاح.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // العملاء (Customers)
    // ─────────────────────────────────────────────────────────────────────────

    public function customersIndex(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->can('contacts.customers.view') ||
            $user?->can('contacts.view'),
            403,
            'غير مصرح لك بعرض قائمة العملاء.'
        );

        $query = Contact::query()
            ->whereIn('type', ['customer', 'both'])
            ->with(['group:id,name', 'representative:id,name', 'sellingPriceGroup:id,name'])
            ->withSum('ledgerEntries as total_debit', 'debit')
            ->withSum('ledgerEntries as total_credit', 'credit')
            ->withSum(
                ['saleOrders as total_sales_amount' => fn ($q) => $q->whereNotIn('status', ['draft', 'cancelled'])],
                'total_amount'
            )
            ->withSum(
                ['saleOrders as total_sales_paid' => fn ($q) => $q->whereNotIn('status', ['draft', 'cancelled'])],
                'paid_amount'
            )
            ->withSum(
                ['saleReturns as total_returns_amount' => fn ($q) => $q->where('status', '!=', 'cancelled')],
                'total_amount'
            );

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('phone_alt', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('contact_group_id')) {
            $query->where('contact_group_id', $request->input('contact_group_id'));
        }

        if ($request->filled('selling_price_group_id')) {
            $query->where('selling_price_group_id', $request->input('selling_price_group_id'));
        }

        if ($request->filled('representative_id')) {
            $query->where('representative_id', $request->input('representative_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->query('export') === 'csv') {
            return $this->streamContactsCsv($query, 'customers', 'العملاء');
        }

        $matchingIdsSub = Contact::query()
            ->whereIn('type', ['customer', 'both'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->input('search'));
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('phone_alt', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('tax_number', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('contact_group_id'), fn ($q) => $q->where('contact_group_id', $request->input('contact_group_id')))
            ->when($request->filled('selling_price_group_id'), fn ($q) => $q->where('selling_price_group_id', $request->input('selling_price_group_id')))
            ->when($request->filled('representative_id'), fn ($q) => $q->where('representative_id', $request->input('representative_id')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)));

        $totalCustomersCount = (clone $matchingIdsSub)->count();
        $totalReceivables = (float) ContactLedgerEntry::whereIn('contact_id', (clone $matchingIdsSub)->select('id'))
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as net')
            ->value('net');

        $perPage = $this->resolvePerPage($request, 15);
        $customers = $query->orderBy('name')->paginate($perPage)->withQueryString();

        $customers->getCollection()->transform(function ($contact) {
            $debit = (float) ($contact->total_debit ?? 0);
            $credit = (float) ($contact->total_credit ?? 0);
            $contact->current_balance = round($debit - $credit, 4);
            $contact->unpaid_sales = round(
                max(0, (float) ($contact->total_sales_amount ?? 0) - (float) ($contact->total_sales_paid ?? 0)),
                4
            );
            $contact->returns_due = round((float) ($contact->total_returns_amount ?? 0), 4);
            return $contact;
        });

        $groups = ContactGroup::whereIn('type', ['customer', 'both'])->select('id', 'name')->orderBy('name')->get();
        $sellingPriceGroups = SellingPriceGroup::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Customers/Index', [
            'customers'          => $customers,
            'groups'             => $groups,
            'sellingPriceGroups' => $sellingPriceGroups,
            'representatives'    => $representatives,
            'metrics'            => [
                'total_count'       => $totalCustomersCount,
                'total_receivables' => round($totalReceivables, 4),
            ],
            'filters' => $request->only([
                'search', 'contact_group_id', 'selling_price_group_id', 'representative_id', 'is_active', 'per_page',
            ]),
            'can' => $this->contactPermissions($user, 'customer'),
        ]);
    }

    public function customersCreate(Request $request): Response
    {
        abort_unless(
            $request->user()?->can('contacts.customers.view') ||
            $request->user()?->can('contacts.create'),
            403,
            'غير مصرح لك بإضافة عميل جديد.'
        );

        $groups = ContactGroup::whereIn('type', ['customer', 'both'])->select('id', 'name')->orderBy('name')->get();
        $sellingPriceGroups = SellingPriceGroup::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Customers/Create', [
            'groups'             => $groups,
            'sellingPriceGroups' => $sellingPriceGroups,
            'representatives'    => $representatives,
        ]);
    }

    public function customersStore(StoreContactRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['type'] = $data['type'] ?? 'customer';
        $data['credit_limit'] = $data['credit_limit'] ?? 0;
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        $contact = DB::transaction(function () use ($data) {
            if (empty($data['code'])) {
                $data['code'] = $this->generateUniqueCode('CUS-');
            }

            $contact = Contact::create($data);

            // Record initial ledger entry and GL entry if opening balance exists
            $openingBalance = (float) ($data['opening_balance'] ?? 0);
            if ($openingBalance > 0) {
                $balanceType = ($data['opening_balance_type'] ?? 'debit') === 'credit' ? 'credit' : 'debit';
                $this->recordOpeningBalance(
                    contact:        $contact,
                    openingBalance: $openingBalance,
                    balanceType:    $balanceType,
                    description:    'رصيد افتتاحي عند إنشاء جهة التعامل',
                );
            }

            return $contact;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إضافة العميل بنجاح.',
                'contact' => $contact,
            ], 201);
        }

        return redirect()->route('contacts.customers.show', $contact->id)
            ->with('success', 'تم إضافة العميل بنجاح.');
    }

    public function customersShow(Request $request, Contact $contact): Response
    {
        $user = $request->user();
        abort_unless(
            $user?->can('contacts.customers.view') ||
            $user?->can('contacts.view'),
            403,
            'غير مصرح لك بعرض بيانات العميل.'
        );

        abort_unless($contact->isCustomer(), 404, 'جهة التعامل ليست عميلاً.');

        $contact->load([
            'group:id,name',
            'representative:id,name',
            'sellingPriceGroup:id,name',
            'saleOrders' => fn ($q) => $q->with('branch:id,name')->whereNotIn('status', ['draft', 'cancelled'])->latest('date')->latest('id')->take(15)->select(
                'id', 'order_number', 'contact_id', 'branch_id', 'date', 'total_amount', 'paid_amount', 'status', 'payment_status'
            ),
            'saleReturns' => fn ($q) => $q->with('originalSale:id,order_number')->latest('date')->latest('id')->take(10)->select(
                'id', 'return_number', 'original_sale_id', 'contact_id', 'date', 'total_amount', 'status', 'refund_method'
            ),
            'ledgerEntries' => fn ($q) => $q->latest('date')->latest('id')->take(15),
        ]);

        if ($contact->isSupplier()) {
            $contact->load([
                'purchaseOrders' => fn ($q) => $q->with('branch:id,name')->latest('date')->latest('id')->take(10)->select(
                    'id', 'order_number', 'contact_id', 'branch_id', 'date', 'total_amount', 'paid_amount', 'status', 'payment_status'
                ),
                'purchaseReturns' => fn ($q) => $q->with('originalPurchase:id,order_number')->latest('date')->latest('id')->take(10)->select(
                    'id', 'return_number', 'original_purchase_id', 'contact_id', 'date', 'total_amount', 'status', 'refund_status'
                ),
            ]);
        }

        $payments = SalePayment::query()
            ->whereHas('saleOrder', fn ($q) => $q->where('contact_id', $contact->id))
            ->with(['saleOrder:id,order_number', 'paymentMethod:id,name'])
            ->latest('date')
            ->latest('id')
            ->take(15)
            ->get();

        $totalSales = (float) $contact->saleOrders()->whereNotIn('status', ['draft', 'cancelled'])->sum('total_amount');
        $totalPaid = (float) $contact->saleOrders()->whereNotIn('status', ['draft', 'cancelled'])->sum('paid_amount');
        $totalReturns = (float) $contact->saleReturns()->where('status', '!=', 'cancelled')->sum('total_amount');
        $currentBalance = (float) $contact->balance;
        $creditLimit = (float) $contact->credit_limit;
        $isUnlimitedCredit = $creditLimit <= 0;

        return Inertia::render('Contacts/Customers/Show', [
            'contact'  => $contact,
            'payments' => $payments,
            'stats'    => [
                'current_balance'     => round($currentBalance, 4),
                'credit_limit'        => $creditLimit,
                'is_unlimited_credit' => $isUnlimitedCredit,
                'credit_balance'      => $isUnlimitedCredit ? null : round(max(0, $creditLimit - $currentBalance), 4),
                'total_sales'         => round($totalSales, 4),
                'total_paid'          => round($totalPaid, 4),
                'total_returns'       => round($totalReturns, 4),
                'unpaid_amount'       => round(max(0, $totalSales - $totalPaid), 4),
                'orders_count'        => $contact->saleOrders()->whereNotIn('status', ['draft', 'cancelled'])->count(),
            ],
            'can' => $this->contactPermissions($user, $contact->type),
        ]);
    }

    public function customersEdit(Request $request, Contact $contact): Response
    {
        $user = $request->user();
        $isAdmin = $user?->hasRole('مدير النظام') || $user?->hasRole('admin');
        $authorized = $isAdmin || (
            $contact->type === 'both'
                ? ($user?->can('contacts.suppliers.view') && $user?->can('contacts.customers.view'))
                : $user?->can('contacts.customers.view')
        );

        abort_unless($authorized, 403, 'غير مصرح لك بتعديل بيانات العميل.');
        abort_unless($contact->isCustomer(), 404, 'جهة التعامل ليست عميلاً.');

        $groups = ContactGroup::whereIn('type', ['customer', 'both'])->select('id', 'name')->orderBy('name')->get();
        $sellingPriceGroups = SellingPriceGroup::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        $representatives = Representative::where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Contacts/Customers/Edit', [
            'contact'            => $contact,
            'groups'             => $groups,
            'sellingPriceGroups' => $sellingPriceGroups,
            'representatives'    => $representatives,
        ]);
    }

    public function customersUpdate(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        $data = $request->validated();
        $contact->update($data);

        return redirect()->route('contacts.customers.show', $contact->id)
            ->with('success', 'تم تحديث بيانات العميل بنجاح.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // عمليات مشتركة (Delete, Toggle Active, Statement of Account / Ledger)
    // ─────────────────────────────────────────────────────────────────────────

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user?->hasRole('admin') ||
            $user?->hasRole('مدير النظام') ||
            $user?->can('contacts.delete'),
            403,
            'غير مصرح لك بحذف جهة التعامل.'
        );

        if ($contact->purchaseOrders()->withoutGlobalScope(BranchScope::class)->exists()) {
            return back()->withErrors([
                'contact' => 'لا يمكن حذف جهة التعامل لوجود أوامر وفواتير شراء مرتبطة بها. يمكنك تعطيلها بدلاً من ذلك.',
            ]);
        }

        if ($contact->saleOrders()->withoutGlobalScope(BranchScope::class)->exists()) {
            return back()->withErrors([
                'contact' => 'لا يمكن حذف جهة التعامل لوجود فواتير مبيعات مرتبطة بها. يمكنك تعطيلها بدلاً من ذلك.',
            ]);
        }

        if (
            $contact->purchaseReturns()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->saleReturns()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->quotations()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->saleDrafts()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->purchaseRequests()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->stockAdjustments()->withoutGlobalScope(BranchScope::class)->exists() ||
            $contact->journalLines()->exists()
        ) {
            return back()->withErrors([
                'contact' => 'لا يمكن حذف جهة التعامل لوجود مستندات أو قيود مرتبطة بها. يمكنك تعطيلها بدلاً من ذلك.',
            ]);
        }

        if ($contact->ledgerEntries()->exists()) {
            return back()->withErrors([
                'contact' => 'لا يمكن حذف جهة التعامل لوجود حركات أو رصيد افتتاحي في كشف حسابها. يمكنك تعطيلها بدلاً من ذلك.',
            ]);
        }

        $isSupplier = $contact->isSupplier();
        $contact->delete();

        $redirectRoute = $isSupplier ? 'contacts.suppliers.index' : 'contacts.customers.index';
        return redirect()->route($redirectRoute)->with('success', 'تم حذف جهة التعامل بنجاح.');
    }

    public function toggleActive(Request $request, Contact $contact): RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user?->hasRole('admin') || $user?->hasRole('مدير النظام');
        $authorized = $isAdmin || match ($contact->type) {
            'supplier' => $user?->can('contacts.suppliers.view'),
            'customer' => $user?->can('contacts.customers.view'),
            'both'     => $user?->can('contacts.suppliers.view') && $user?->can('contacts.customers.view'),
            default    => false,
        };

        abort_unless($authorized, 403, 'غير مصرح لك بتغيير حالة جهة التعامل.');

        $contact->update(['is_active' => ! $contact->is_active]);

        $statusMsg = $contact->is_active ? 'تم تفعيل جهة التعامل.' : 'تم تعطيل جهة التعامل.';
        return back()->with('success', $statusMsg);
    }

    public function ledger(Request $request, Contact $contact): Response|StreamedResponse
    {
        $user = $request->user();
        $isAdmin = $user?->hasRole('admin') || $user?->hasRole('مدير النظام');
        $authorized = $isAdmin || $user?->can('contacts.view') || match ($contact->type) {
            'supplier' => $user?->can('contacts.suppliers.view'),
            'customer' => $user?->can('contacts.customers.view'),
            'both'     => $user?->can('contacts.suppliers.view') || $user?->can('contacts.customers.view'),
            default    => false,
        };

        abort_unless($authorized, 403, 'غير مصرح لك بعرض كشف الحساب.');

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Opening balance before dateFrom
        $prevDebit = 0.0;
        $prevCredit = 0.0;
        if ($dateFrom) {
            $prevDebit = (float) $contact->ledgerEntries()->where('date', '<', $dateFrom)->sum('debit');
            $prevCredit = (float) $contact->ledgerEntries()->where('date', '<', $dateFrom)->sum('credit');
        }

        $openingBalance = ($contact->type === 'supplier')
            ? round($prevCredit - $prevDebit, 4)
            : round($prevDebit - $prevCredit, 4);

        // Query entries in range
        $entriesQuery = $contact->ledgerEntries()->orderBy('date', 'asc')->orderBy('id', 'asc');

        if ($dateFrom) {
            $entriesQuery->where('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $entriesQuery->where('date', '<=', $dateTo);
        }

        $rawEntries = $entriesQuery->get();

        // Batch-resolve parent order IDs for payments so links never cause N+1
        $salePaymentIds = $rawEntries->where('reference_type', 'SalePayment')->pluck('reference_id')->filter()->unique()->values();
        $purchasePaymentIds = $rawEntries->where('reference_type', 'PurchasePayment')->pluck('reference_id')->filter()->unique()->values();

        $salePaymentOrderMap = $salePaymentIds->isNotEmpty()
            ? SalePayment::whereIn('id', $salePaymentIds)->pluck('sale_order_id', 'id')
            : collect();
        $purchasePaymentOrderMap = $purchasePaymentIds->isNotEmpty()
            ? PurchasePayment::whereIn('id', $purchasePaymentIds)->pluck('purchase_order_id', 'id')
            : collect();

        $running = $openingBalance;
        $periodDebit = 0.0;
        $periodCredit = 0.0;

        $entries = $rawEntries->map(function ($entry) use (
            &$running,
            &$periodDebit,
            &$periodCredit,
            $contact,
            $salePaymentOrderMap,
            $purchasePaymentOrderMap
        ) {
            $deb = (float) $entry->debit;
            $crd = (float) $entry->credit;

            $periodDebit += $deb;
            $periodCredit += $crd;

            if ($contact->type === 'supplier') {
                $running += ($crd - $deb);
            } else {
                $running += ($deb - $crd);
            }

            $entry->running_balance = round($running, 4);
            $entry->reference_label = $this->resolveReferenceLabel($entry->reference_type);
            $entry->document_url = $this->resolveDocumentUrl(
                $entry->reference_type,
                $entry->reference_id,
                $salePaymentOrderMap,
                $purchasePaymentOrderMap
            );

            return $entry;
        });

        $closingBalance = $running;

        if ($request->query('export') === 'csv') {
            return $this->streamLedgerCsv($contact, $entries, [
                'opening_balance' => $openingBalance,
                'period_debit'    => round($periodDebit, 4),
                'period_credit'   => round($periodCredit, 4),
                'closing_balance' => round($closingBalance, 4),
            ]);
        }

        return Inertia::render('Contacts/Ledger/Show', [
            'contact' => $contact->load('group:id,name'),
            'entries' => $entries,
            'summary' => [
                'opening_balance' => $openingBalance,
                'period_debit'    => round($periodDebit, 4),
                'period_credit'   => round($periodCredit, 4),
                'closing_balance' => round($closingBalance, 4),
            ],
            'filters' => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // دوال مساعدة خاصة (Helpers)
    // ─────────────────────────────────────────────────────────────────────────

    private function recordOpeningBalance(
        Contact $contact,
        float $openingBalance,
        string $balanceType,
        string $description
    ): void {
        $fiscalYear = FiscalYear::where('status', 'open')->first();
        if (! $fiscalYear) {
            throw ValidationException::withMessages([
                'opening_balance' => 'لا توجد سنة مالية مفتوحة لتسجيل الرصيد الافتتاحي.',
            ]);
        }

        $branchId = Auth::user()?->branch_id ?? Branch::query()->orderBy('id')->value('id');
        if (! $branchId) {
            throw ValidationException::withMessages([
                'opening_balance' => 'يجب وجود فرع واحد على الأقل لتسجيل قيد الرصيد الافتتاحي.',
            ]);
        }

        $date = now()->toDateString();
        $journalEntry = $this->accountingService->postContactOpeningBalance(
            contact:      $contact,
            amount:       $openingBalance,
            balanceType:  $balanceType,
            branchId:     (int) $branchId,
            fiscalYearId: $fiscalYear->id,
            date:         $date,
        );

        ContactLedgerEntry::create([
            'contact_id'       => $contact->id,
            'journal_entry_id' => $journalEntry->id,
            'fiscal_year_id'   => $fiscalYear->id,
            'date'             => $date,
            'debit'            => $balanceType === 'debit' ? $openingBalance : 0,
            'credit'           => $balanceType === 'credit' ? $openingBalance : 0,
            'reference_type'   => 'opening_balance',
            'reference_id'     => $contact->id,
            'description'      => $description,
            'created_at'       => now(),
        ]);
    }

    private function generateUniqueCode(string $prefix): string
    {
        $nextNumber = ((int) (Contact::withTrashed()->max('id') ?? 0)) + 1;

        do {
            $code = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Contact::withTrashed()->where('code', $code)->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }

    private function resolvePerPage(Request $request, int $default = 15): int
    {
        $perPage = (int) $request->input('per_page', $default);
        return in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : $default;
    }

    private function contactPermissions(?\App\Models\User $user, string $type): array
    {
        $isAdmin = $user?->hasRole('admin') || $user?->hasRole('مدير النظام');

        $canEdit = $isAdmin || match ($type) {
            'supplier' => (bool) $user?->can('contacts.suppliers.view'),
            'customer' => (bool) $user?->can('contacts.customers.view'),
            'both'     => (bool) ($user?->can('contacts.suppliers.view') && $user?->can('contacts.customers.view')),
            default    => false,
        };

        $canCreate = $isAdmin || (bool) $user?->can('contacts.create') || $canEdit;
        $canDelete = $isAdmin || (bool) $user?->can('contacts.delete');

        return [
            'create'          => $canCreate,
            'edit'            => $canEdit,
            'delete'          => $canDelete,
            'toggle'          => $canEdit,
            'import'          => $isAdmin || (bool) $user?->can('contacts.import.view') || (bool) $user?->can('contacts.create'),
            'upcoming_visits' => $isAdmin || (bool) $user?->can('contacts.upcoming_visits_report.view') || (bool) $user?->can('contacts.customers.view') || (bool) $user?->can('contacts.view'),
        ];
    }

    private function resolveReferenceLabel(?string $type): string
    {
        return match ($type) {
            'opening_balance'  => 'رصيد افتتاحي',
            'SaleOrder'        => 'فاتورة مبيعات',
            'SalePayment'      => 'تحصيل مبيعات',
            'SaleReturn'       => 'مرتجع مبيعات',
            'SaleReturnRefund' => 'استرداد مرتجع مبيعات',
            'PurchaseOrder', 'purchase_order' => 'فاتورة مشتريات',
            'PurchasePayment', 'payment'      => 'سداد لمورد',
            'PurchaseReturn'   => 'مرتجع مشتريات',
            default            => $type ?: 'قيد يدوي',
        };
    }

    private function resolveDocumentUrl(
        ?string $type,
        ?int $id,
        $salePaymentOrderMap,
        $purchasePaymentOrderMap
    ): ?string {
        if (! $type || ! $id) {
            return null;
        }

        return match ($type) {
            'SaleOrder'        => "/sales/{$id}",
            'PurchaseOrder', 'purchase_order' => "/purchases/{$id}",
            'SaleReturn', 'SaleReturnRefund'  => "/sales/returns/{$id}",
            'PurchaseReturn'   => "/purchases/returns/{$id}",
            'SalePayment'      => isset($salePaymentOrderMap[$id]) ? "/sales/{$salePaymentOrderMap[$id]}" : null,
            'PurchasePayment'  => isset($purchasePaymentOrderMap[$id]) ? "/purchases/{$purchasePaymentOrderMap[$id]}" : null,
            default            => null,
        };
    }

    private function sanitizeCsvCell(mixed $val): string
    {
        if ($val === null) {
            return '';
        }
        $str = (string) $val;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    private function streamContactsCsv($query, string $mode, string $title): StreamedResponse
    {
        $filename = ($mode === 'suppliers' ? 'suppliers_' : 'customers_') . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($query, $mode) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            $headerRow = $mode === 'suppliers'
                ? ['الكود', 'الاسم', 'النوع', 'الهاتف', 'البريد الإلكتروني', 'الرقم الضريبي', 'المجموعة', 'المندوب', 'حد الائتمان', 'الرصيد الافتتاحي', 'المشتريات غير المدفوعة', 'مستحق المرتجع', 'الرصيد المستحق', 'العنوان', 'الحالة']
                : ['الكود', 'الاسم', 'النوع', 'الهاتف', 'البريد الإلكتروني', 'الرقم الضريبي', 'المجموعة', 'فئة السعر', 'المندوب', 'حد الائتمان', 'الرصيد الافتتاحي', 'المبيعات غير المدفوعة', 'مستحق المرتجع', 'الرصيد المستحق', 'العنوان', 'الحالة'];

            fputcsv($handle, $headerRow);

            (clone $query)->orderBy('id', 'desc')->lazyByIdDesc(200, 'id')->each(function (Contact $c) use ($handle, $mode) {
                $debit = (float) ($c->total_debit ?? 0);
                $credit = (float) ($c->total_credit ?? 0);
                $balance = $mode === 'suppliers' ? round($credit - $debit, 2) : round($debit - $credit, 2);

                $typeLabel = match ($c->type) {
                    'supplier' => 'مورد',
                    'customer' => 'عميل',
                    'both'     => 'عميل ومورد',
                    default    => $c->type,
                };

                if ($mode === 'suppliers') {
                    $unpaid = max(0, (float) ($c->total_purchases_amount ?? 0) - (float) ($c->total_purchases_paid ?? 0));
                    $row = [
                        $c->code ?? '',
                        $c->name,
                        $typeLabel,
                        $c->phone ?? '',
                        $c->email ?? '',
                        $c->tax_number ?? '',
                        $c->group?->name ?? '',
                        $c->representative?->name ?? '',
                        number_format((float) $c->credit_limit, 2, '.', ''),
                        number_format((float) $c->opening_balance, 2, '.', ''),
                        number_format($unpaid, 2, '.', ''),
                        number_format((float) ($c->total_returns_amount ?? 0), 2, '.', ''),
                        number_format($balance, 2, '.', ''),
                        $c->address ?? '',
                        $c->is_active ? 'نشط' : 'معطل',
                    ];
                } else {
                    $unpaid = max(0, (float) ($c->total_sales_amount ?? 0) - (float) ($c->total_sales_paid ?? 0));
                    $row = [
                        $c->code ?? '',
                        $c->name,
                        $typeLabel,
                        $c->phone ?? '',
                        $c->email ?? '',
                        $c->tax_number ?? '',
                        $c->group?->name ?? '',
                        $c->sellingPriceGroup?->name ?? 'الافتراضي',
                        $c->representative?->name ?? '',
                        number_format((float) $c->credit_limit, 2, '.', ''),
                        number_format((float) $c->opening_balance, 2, '.', ''),
                        number_format($unpaid, 2, '.', ''),
                        number_format((float) ($c->total_returns_amount ?? 0), 2, '.', ''),
                        number_format($balance, 2, '.', ''),
                        $c->address ?? '',
                        $c->is_active ? 'نشط' : 'معطل',
                    ];
                }

                fputcsv($handle, array_map(fn ($v) => $this->sanitizeCsvCell($v), $row));
            });

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function streamLedgerCsv(Contact $contact, $entries, array $summary): StreamedResponse
    {
        $filename = 'ledger_' . ($contact->code ?: $contact->id) . '_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($entries, $summary) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['#', 'التاريخ', 'نوع الحركة', 'المرجع', 'البيان', 'مدين', 'دائن', 'الرصيد التراكمي']);

            foreach ($entries as $idx => $entry) {
                $row = [
                    $idx + 1,
                    $entry->date ? $entry->date->format('Y-m-d') : '',
                    $entry->reference_label,
                    $entry->reference_type ? "{$entry->reference_type} #{$entry->reference_id}" : '-',
                    $entry->description ?? '',
                    number_format((float) $entry->debit, 2, '.', ''),
                    number_format((float) $entry->credit, 2, '.', ''),
                    number_format((float) $entry->running_balance, 2, '.', ''),
                ];
                fputcsv($handle, array_map(fn ($v) => $this->sanitizeCsvCell($v), $row));
            }

            fputcsv($handle, [
                '',
                '',
                'الإجمالي',
                '',
                '',
                number_format((float) $summary['period_debit'], 2, '.', ''),
                number_format((float) $summary['period_credit'], 2, '.', ''),
                number_format((float) $summary['closing_balance'], 2, '.', ''),
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
