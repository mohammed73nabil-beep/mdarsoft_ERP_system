<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Warehouse;
use App\Services\Reports\CommercialReportService;
use App\Services\Reports\FinancialAnalyticsReportService;
use App\Services\Reports\OperationsReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function __construct(
        private FinancialAnalyticsReportService $financialService,
        private CommercialReportService $commercialService,
        private OperationsReportService $operationsService,
    ) {
    }

    private function allowedBranchIds(Request $request): array
    {
        $user = $request->user();
        if ($user && $user->can('branches.view_all')) {
            return Branch::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        return $user && $user->branch_id ? [(int) $user->branch_id] : [];
    }

    private function branchesForFilter(array $allowedBranchIds)
    {
        return Branch::query()->whereIn('id', $allowedBranchIds)->select('id', 'name')->get();
    }

    private function canViewCost(Request $request): bool
    {
        $user = $request->user();
        return $user ? ($user->can('reports.view_cost') || $user->can('branches.view_all')) : false;
    }

    private function canViewProfit(Request $request): bool
    {
        $user = $request->user();
        return $user ? ($user->can('reports.view_profit') || $user->can('branches.view_all')) : false;
    }

    public function index(): Response
    {
        return Inertia::render('Reports/Index');
    }

    public function profitLoss(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->financialService->getProfitAndLoss(
            $filters,
            $allowedBranchIds,
            $this->canViewCost($request),
            $this->canViewProfit($request),
        );

        return Inertia::render('Reports/ProfitLossReport', [
            'summary'  => $data['summary'],
            'tabs'     => $data['tabs'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function customerProfitability(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->financialService->getCustomerProfitability(
            $filters,
            $allowedBranchIds,
            $this->canViewProfit($request),
        );

        return Inertia::render('Reports/CustomerProfitabilityReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function taxes(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->financialService->getTaxReport($filters, $allowedBranchIds);

        return Inertia::render('Reports/TaxesReport', [
            'summary'  => $data['summary'],
            'tabs'     => $data['tabs'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function suppliersCustomers(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['branch_id', 'contact_type']);

        $data = $this->commercialService->getSuppliersAndCustomers($filters, $allowedBranchIds);

        return Inertia::render('Reports/SuppliersCustomersReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function customerGroups(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->commercialService->getCustomerGroups($filters, $allowedBranchIds);

        return Inertia::render('Reports/CustomerGroupsReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function serialsProfit(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id', 'warehouse_id', 'search']);

        $data = $this->operationsService->getSerialsProfit(
            $filters,
            $allowedBranchIds,
            $this->canViewCost($request),
            $this->canViewProfit($request),
        );

        $warehouses = Warehouse::query()
            ->whereIn('branch_id', $allowedBranchIds)
            ->select('id', 'name', 'branch_id')
            ->get();

        return Inertia::render('Reports/SerialsProfitReport', [
            'rows'          => $data['rows'],
            'daily_summary' => $data['daily_summary'],
            'summary'       => $data['summary'],
            'filters'       => $filters,
            'branches'      => $this->branchesForFilter($allowedBranchIds),
            'warehouses'    => $warehouses,
        ]);
    }

    public function expenses(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->operationsService->getExpensesReport($filters, $allowedBranchIds);

        return Inertia::render('Reports/ExpensesReport', [
            'summary'  => $data['summary'],
            'chart'    => $data['chart'],
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function shiftRegister(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['branch_id']);

        $data = $this->operationsService->getShiftRegisterReport($filters, $allowedBranchIds);

        return Inertia::render('Reports/ShiftRegisterReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function shiftRegisterDetails(Request $request, int $session)
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $details = $this->operationsService->getShiftRegisterDetails($session, $allowedBranchIds);
        if (!$details) {
            abort(403, 'غير مصرح بعرض تفاصيل هذه المناوبة.');
        }

        return response()->json($details);
    }

    public function damagedStockDetails(Request $request, int $damagedStock)
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $details = $this->operationsService->getDamagedStockDetails($damagedStock, $allowedBranchIds);
        if (!$details) {
            abort(403, 'غير مصرح بعرض تفاصيل هذه التسوية.');
        }

        return response()->json($details);
    }

    public function updateProductPrice(Request $request, int $product)
    {
        $user = $request->user();
        if (!$user || (!$user->can('products.edit') && !$user->can('branches.view_all'))) {
            abort(403, 'غير مصرح بتعديل أسعار المنتجات.');
        }

        $validated = $request->validate([
            'selling_price'          => ['required', 'numeric', 'min:0'],
            'selling_price_group_id' => ['nullable', 'integer'],
        ]);

        if (!empty($validated['selling_price_group_id'])) {
            if (!$user->can('selling_price_groups.edit') && !$user->can('branches.view_all')) {
                abort(403, 'غير مصرح بتعديل أسعار مجموعات البيع.');
            }
        }

        $updated = $this->operationsService->updateProductPrice(
            $product,
            (string) $validated['selling_price'],
            isset($validated['selling_price_group_id']) ? (int) $validated['selling_price_group_id'] : null
        );

        return response()->json($updated);
    }

    public function salesRepresentative(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id', 'representative_id']);

        $data = $this->commercialService->getSalesRepresentativeReport($filters, $allowedBranchIds);

        return Inertia::render('Reports/SalesRepresentativeReport', [
            'representatives' => $data['representatives'],
            'summary'         => $data['summary'],
            'tabs'            => $data['tabs'],
            'filters'         => $filters,
            'branches'        => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function salesSummary(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->commercialService->getSalesSummary($filters, $allowedBranchIds);

        return Inertia::render('Reports/SalesSummaryReport', [
            'summary'  => $data['summary'],
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function netSalesReturns(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->commercialService->getNetSalesAndReturnsByProduct($filters, $allowedBranchIds);

        return Inertia::render('Reports/NetSalesReturnsReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function customersNetSales(Request $request): Response
    {
        $allowedBranchIds = $this->allowedBranchIds($request);
        $filters = $request->only(['date_from', 'date_to', 'branch_id']);

        $data = $this->commercialService->getCustomersNetSales($filters, $allowedBranchIds);

        return Inertia::render('Reports/CustomersNetSalesReport', [
            'rows'     => $data['rows'],
            'filters'  => $filters,
            'branches' => $this->branchesForFilter($allowedBranchIds),
        ]);
    }

    public function priceList(Request $request): Response
    {
        $filters = $request->only(['search']);
        $data = $this->operationsService->getPriceListReport($filters);

        return Inertia::render('Reports/PriceListReport', [
            'groups'  => $data['groups'],
            'rows'    => $data['rows'],
            'filters' => $filters,
        ]);
    }

    public function activityLog(Request $request): Response
    {
        $user = $request->user();
        $onlyUserId = ($user && ($user->can('branches.view_all') || $user->can('reports.view_activity_log')))
            ? null
            : ($user?->id ?? 0);

        $filters = $request->only(['search', 'action']);
        $data = $this->operationsService->getActivityLogReport($filters, $onlyUserId);

        return Inertia::render('Reports/ActivityLogReport', [
            'available' => $data['available'],
            'rows'      => $data['rows'],
            'filters'   => $filters,
        ]);
    }
}
