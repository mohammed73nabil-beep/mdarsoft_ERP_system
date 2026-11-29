<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Account;
use App\Models\Brand;
use App\Models\Business;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPriceGroupPrice;
use App\Models\ProductRackLocation;
use App\Models\ProductSerial;
use App\Models\ProductVariation;
use App\Models\SellingPriceGroup;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\Warranty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of products with server-side search, filters, and pagination.
     */
    public function index(Request $request): Response|JsonResponse
    {
        abort_unless($request->user()?->can('products.view'), 403, 'غير مصرح لك بعرض المنتجات.');

        $user = $request->user();
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchWarehouses->where('branch_id', $user->branch_id);
        }
        $allowedWarehouseIds = $branchWarehouses->pluck('id')->toArray();

        // Selected warehouse filter
        $targetWarehouseIds = $allowedWarehouseIds;
        if ($request->filled('warehouse_id')) {
            $targetWarehouseIds = array_values(array_intersect($allowedWarehouseIds, [(int) $request->warehouse_id]));
        }

        $query = Product::query()
            ->with([
                'category:id,name',
                'brand:id,name',
                'unit:id,name,symbol',
                'tax:id,name,rate',
                'variations:id,product_id,name,sku,cost_price,selling_price'
            ]);

        // Search: Name, SKU, Barcode, Serial, IMEI
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('item_no', 'like', "%{$search}%")
                    ->orWhere('supplier_product_code', 'like', "%{$search}%")
                    ->orWhereHas('serials', function ($sq) use ($search) {
                        $sq->where('serial_number', 'like', "%{$search}%")
                            ->orWhere('imei1', 'like', "%{$search}%")
                            ->orWhere('imei2', 'like', "%{$search}%");
                    });
            });
        }

        // Filters
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('tracking_type')) {
            $query->where('tracking_type', $request->tracking_type);
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        // Subquery for current stock
        // For 'none': sum of stock_balances.quantity in target warehouses
        // For 'serial': count of product_serials where status='in_stock' in target warehouses
        $targetWarehousesSql = empty($targetWarehouseIds) ? '0' : implode(',', $targetWarehouseIds);

        $query->select('products.*')
            ->selectSub("
                CASE
                    WHEN products.tracking_type = 'serial' THEN (
                        SELECT COUNT(*)
                        FROM product_serials ps
                        WHERE ps.product_id = products.id
                          AND ps.status = 'in_stock'
                          AND ps.warehouse_id IN ({$targetWarehousesSql})
                    )
                    ELSE (
                        SELECT COALESCE(SUM(sb.quantity), 0)
                        FROM stock_balances sb
                        WHERE sb.product_id = products.id
                          AND sb.warehouse_id IN ({$targetWarehousesSql})
                    )
                END
            ", 'current_stock');

        // Filter: low_stock
        if ($request->boolean('low_stock')) {
            $query->whereRaw("
                CASE
                    WHEN products.tracking_type = 'serial' THEN (
                        SELECT COUNT(*)
                        FROM product_serials ps
                        WHERE ps.product_id = products.id
                          AND ps.status = 'in_stock'
                          AND ps.warehouse_id IN ({$targetWarehousesSql})
                    )
                    ELSE (
                        SELECT COALESCE(SUM(sb.quantity), 0)
                        FROM stock_balances sb
                        WHERE sb.product_id = products.id
                          AND sb.warehouse_id IN ({$targetWarehousesSql})
                    )
                END <= products.reorder_level
            ");
        }

        // Sorting
        $sortField = $request->input('sort_by', 'id');
        $sortDirection = $request->input('sort_direction', 'desc');
        $allowedSorts = ['id', 'name', 'sku', 'cost_price', 'selling_price', 'current_stock', 'created_at', 'type', 'item_no', 'supplier_product_code'];

        if (in_array($sortField, $allowedSorts, true)) {
            $query->orderBy($sortField, $sortDirection === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderByDesc('id');
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $products = $query->paginate($perPage)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json($products);
        }

        // Stock Report data
        $stockBalancesQuery = StockBalance::query()
            ->with([
                'product:id,name,sku,tracking_type,unit_id,reorder_level,cost_price,selling_price',
                'product.unit:id,name,symbol',
                'variation:id,name,sku',
                'warehouse:id,name,branch_id',
                'warehouse.branch:id,name'
            ])
            ->whereIn('warehouse_id', $allowedWarehouseIds);

        if ($request->filled('warehouse_id')) {
            $stockBalancesQuery->where('warehouse_id', $request->warehouse_id);
        }

        $stockBalances = $stockBalancesQuery->orderByDesc('quantity')->paginate(25, ['*'], 'stock_page')->withQueryString();

        $stockReportMetrics = [
            'total_items' => StockBalance::whereIn('warehouse_id', $allowedWarehouseIds)->where('quantity', '>', 0)->count(),
            'total_quantity' => (float) StockBalance::whereIn('warehouse_id', $allowedWarehouseIds)->sum('quantity'),
            'total_value' => (float) (StockBalance::whereIn('warehouse_id', $allowedWarehouseIds)->selectRaw('SUM(quantity * avg_cost) as val')->value('val') ?? 0),
            'low_stock_count' => DB::table('stock_balances')
                ->join('products', 'products.id', '=', 'stock_balances.product_id')
                ->whereIn('stock_balances.warehouse_id', $allowedWarehouseIds)
                ->whereRaw('stock_balances.quantity <= products.reorder_level')
                ->count(),
        ];

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'category_id', 'brand_id', 'tracking_type', 'warehouse_id', 'is_active', 'low_stock', 'sort_by', 'sort_direction', 'per_page']),
            'categories' => ProductCategory::select('id', 'name', 'parent_id')->get(),
            'brands' => Brand::select('id', 'name')->where('is_active', true)->get(),
            'units' => Unit::select('id', 'name', 'symbol')->where('is_active', true)->get(),
            'warehouses' => Warehouse::whereIn('id', $allowedWarehouseIds)->with('branch:id,name')->select('id', 'name', 'branch_id')->get(),
            'stockBalances' => $stockBalances,
            'stockReportMetrics' => $stockReportMetrics,
            'userBranch' => $user?->branch ? ['id' => $user->branch->id, 'name' => $user->branch->name] : ['id' => null, 'name' => 'الفرع الرئيسي'],
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك بإضافة منتجات.');

        $user = $request->user();
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchWarehouses->where('branch_id', $user->branch_id);
        }
        $warehouses = $branchWarehouses->select('id', 'name', 'branch_id')->get();

        $barcodeTypes = [
            ['id' => 'C128', 'name' => 'Code 128 (C128)'],
            ['id' => 'C39', 'name' => 'Code 39 (C39)'],
            ['id' => 'EAN13', 'name' => 'EAN-13'],
            ['id' => 'EAN8', 'name' => 'EAN-8'],
            ['id' => 'UPCA', 'name' => 'UPC-A'],
            ['id' => 'UPCE', 'name' => 'UPC-E'],
        ];

        return Inertia::render('Products/Create', [
            'categories' => ProductCategory::select('id', 'name', 'parent_id')->get(),
            'brands' => Brand::select('id', 'name')->where('is_active', true)->get(),
            'units' => Unit::select('id', 'name', 'symbol')->where('is_active', true)->get(),
            'warranties' => Warranty::select('id', 'name', 'duration_months')->get(),
            'taxes' => Tax::select('id', 'name', 'rate')->where('is_active', true)->get(),
            'sellingPriceGroups' => SellingPriceGroup::select('id', 'name')->where('is_active', true)->get(),
            'warehouses' => $warehouses,
            'barcodeTypes' => $barcodeTypes,
            'accounts' => [
                'income' => Account::where('code', '4100')->select('id', 'code', 'name')->first(),
                'cogs' => Account::where('code', '5100')->select('id', 'code', 'name')->first(),
                'inventory' => Account::where('code', '1140')->select('id', 'code', 'name')->first(),
            ],
            'autoSku' => 'PRD-' . strtoupper(bin2hex(random_bytes(3))),
        ]);
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(StoreProductRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($data, $request) {
            $productData = [
                'type' => $data['type'],
                'name' => $data['name'],
                'sku' => $data['sku'],
                'barcode' => $data['barcode'] ?? null,
                'barcode_type' => $data['barcode_type'] ?? 'C128',
                'egscode' => $data['egscode'] ?? null,
                'item_no' => $data['item_no'] ?? null,
                'supplier_product_code' => $data['supplier_product_code'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'sub_category_id' => $data['sub_category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'unit_id' => $data['unit_id'],
                'purchase_unit_id' => $data['purchase_unit_id'] ?? null,
                'warranty_id' => $data['warranty_id'] ?? null,
                'tracking_type' => $data['tracking_type'],
                'cost_price' => $data['cost_price'],
                'selling_price' => $data['selling_price'],
                'min_selling_price' => $data['min_selling_price'] ?? 0,
                'reorder_level' => $data['reorder_level'] ?? 0,
                'tax_id' => $data['tax_id'] ?? null,
                'tax_type' => $data['tax_type'] ?? 'exclusive',
                'income_account_id' => $data['income_account_id'] ?? Account::where('code', '4100')->value('id'),
                'cogs_account_id' => $data['cogs_account_id'] ?? Account::where('code', '5100')->value('id'),
                'inventory_account_id' => $data['inventory_account_id'] ?? Account::where('code', '1140')->value('id'),
                'description' => $data['description'] ?? null,
                'weight' => $data['weight'] ?? null,
                'preparation_time_in_minutes' => $data['preparation_time_in_minutes'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            // Image handling
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('products', 'public');
                $productData['image'] = '/storage/' . $path;
            }

            // Brochure handling
            if ($request->hasFile('brochure')) {
                $path = $request->file('brochure')->store('products/brochures', 'public');
                $productData['brochure'] = '/storage/' . $path;
            }

            /** @var Product $product */
            $product = Product::create($productData);

            // Rack locations
            if (!empty($data['rack_locations'])) {
                foreach ($data['rack_locations'] as $rl) {
                    if (!empty($rl['warehouse_id']) && !empty($rl['rack_location'])) {
                        ProductRackLocation::create([
                            'product_id' => $product->id,
                            'warehouse_id' => $rl['warehouse_id'],
                            'rack_location' => trim($rl['rack_location']),
                        ]);
                    }
                }
            }

            // Create Variations if variable
            if ($product->type === 'variable' && !empty($data['variations'])) {
                foreach ($data['variations'] as $v) {
                    ProductVariation::create([
                        'product_id' => $product->id,
                        'name' => $v['name'],
                        'sku' => $v['sku'],
                        'barcode' => $v['barcode'] ?? null,
                        'cost_price' => $v['cost_price'] ?? $product->cost_price,
                        'selling_price' => $v['selling_price'] ?? $product->selling_price,
                        'is_active' => true,
                    ]);
                }
            }

            // Price groups
            if (!empty($data['price_group_prices'])) {
                foreach ($data['price_group_prices'] as $pg) {
                    ProductPriceGroupPrice::create([
                        'product_id' => $product->id,
                        'selling_price_group_id' => $pg['selling_price_group_id'],
                        'variation_id' => null,
                        'price' => $pg['price'],
                    ]);
                }
            }

            return $product;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'تم إنشاء المنتج بنجاح.',
                'product' => $product->load(['variations', 'category', 'subCategory', 'unit', 'rackLocations.warehouse']),
            ], 201);
        }

        // Action button redirect handling
        $action = $request->input('action', 'save');
        if ($action === 'save_and_add_another') {
            return redirect()->route('products.create')->with('success', 'تم حفظ المنتج بنجاح، يمكنك الآن إضافة منتج آخر.');
        }

        if ($action === 'save_and_opening_stock') {
            return redirect()->route('products.index', ['open_stock_for' => $product->id])
                ->with('success', 'تم حفظ المنتج. يرجى إدخال بضاعة أول المدة.');
        }

        return redirect()->route('products.index')->with('success', 'تم حفظ المنتج بنجاح.');
    }

    /**
     * Show the product details.
     */
    public function show(Request $request, Product $product): Response|JsonResponse
    {
        abort_unless($request->user()?->can('products.view'), 403, 'غير مصرح لك بعرض هذا المنتج.');

        $user = $request->user();
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchWarehouses->where('branch_id', $user->branch_id);
        }
        $allowedWarehouseIds = $branchWarehouses->pluck('id')->toArray();

        $product->load([
            'category',
            'subCategory',
            'brand',
            'unit',
            'warranty',
            'tax',
            'variations',
            'priceGroupPrices.sellingPriceGroup',
            'stockBalances' => fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds)->with('warehouse'),
            'rackLocations' => fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds)->with('warehouse'),
        ]);

        if ($product->tracking_type === 'serial') {
            $product->load(['serials' => function ($q) use ($allowedWarehouseIds) {
                $q->whereIn('warehouse_id', $allowedWarehouseIds)->latest()->take(50);
            }]);
        }

        if ($request->wantsJson()) {
            return response()->json($product);
        }

        return Inertia::render('Products/Show', [
            'product' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Request $request, Product $product): Response
    {
        abort_unless($request->user()?->can('products.edit'), 403, 'غير مصرح لك بتعديل هذا المنتج.');

        $product->load(['variations', 'priceGroupPrices', 'rackLocations']);
        $hasMovements = StockMovement::where('product_id', $product->id)->exists();

        $user = $request->user();
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchWarehouses->where('branch_id', $user->branch_id);
        }
        $warehouses = $branchWarehouses->select('id', 'name', 'branch_id')->get();

        $barcodeTypes = [
            ['id' => 'C128', 'name' => 'Code 128 (C128)'],
            ['id' => 'C39', 'name' => 'Code 39 (C39)'],
            ['id' => 'EAN13', 'name' => 'EAN-13'],
            ['id' => 'EAN8', 'name' => 'EAN-8'],
            ['id' => 'UPCA', 'name' => 'UPC-A'],
            ['id' => 'UPCE', 'name' => 'UPC-E'],
        ];

        return Inertia::render('Products/Edit', [
            'product' => $product,
            'hasMovements' => $hasMovements,
            'categories' => ProductCategory::select('id', 'name', 'parent_id')->get(),
            'brands' => Brand::select('id', 'name')->where('is_active', true)->get(),
            'units' => Unit::select('id', 'name', 'symbol')->where('is_active', true)->get(),
            'warranties' => Warranty::select('id', 'name', 'duration_months')->get(),
            'taxes' => Tax::select('id', 'name', 'rate')->where('is_active', true)->get(),
            'sellingPriceGroups' => SellingPriceGroup::select('id', 'name')->where('is_active', true)->get(),
            'warehouses' => $warehouses,
            'barcodeTypes' => $barcodeTypes,
            'accounts' => [
                'income' => Account::where('code', '4100')->select('id', 'code', 'name')->first(),
                'cogs' => Account::where('code', '5100')->select('id', 'code', 'name')->first(),
                'inventory' => Account::where('code', '1140')->select('id', 'code', 'name')->first(),
            ],
        ]);
    }

    /**
     * Update the specified product in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $product) {
            $hasMovements = StockMovement::where('product_id', $product->id)->exists();

            if ($hasMovements && isset($data['tracking_type']) && $data['tracking_type'] !== $product->tracking_type) {
                abort(422, 'لا يمكن تغيير نوع التتبع بعد وجود حركات مخزون لهذا المنتج.');
            }

            $productData = [
                'type' => $data['type'],
                'name' => $data['name'],
                'sku' => $data['sku'],
                'barcode' => $data['barcode'] ?? null,
                'barcode_type' => $data['barcode_type'] ?? $product->barcode_type ?? 'C128',
                'egscode' => $data['egscode'] ?? null,
                'item_no' => $data['item_no'] ?? null,
                'supplier_product_code' => $data['supplier_product_code'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'sub_category_id' => $data['sub_category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'unit_id' => $data['unit_id'],
                'purchase_unit_id' => $data['purchase_unit_id'] ?? null,
                'warranty_id' => $data['warranty_id'] ?? null,
                'tracking_type' => $hasMovements ? $product->tracking_type : $data['tracking_type'],
                'cost_price' => $data['cost_price'],
                'selling_price' => $data['selling_price'],
                'min_selling_price' => $data['min_selling_price'] ?? 0,
                'reorder_level' => $data['reorder_level'] ?? 0,
                'tax_id' => $data['tax_id'] ?? null,
                'tax_type' => $data['tax_type'] ?? 'exclusive',
                'income_account_id' => $data['income_account_id'] ?? $product->income_account_id,
                'cogs_account_id' => $data['cogs_account_id'] ?? $product->cogs_account_id,
                'inventory_account_id' => $data['inventory_account_id'] ?? $product->inventory_account_id,
                'description' => $data['description'] ?? null,
                'weight' => $data['weight'] ?? null,
                'preparation_time_in_minutes' => $data['preparation_time_in_minutes'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            if ($request->hasFile('image')) {
                if ($product->image) {
                    $oldImagePath = str_replace('/storage/', '', $product->image);
                    Storage::disk('public')->delete($oldImagePath);
                }
                $path = $request->file('image')->store('products', 'public');
                $productData['image'] = '/storage/' . $path;
            }

            if ($request->hasFile('brochure')) {
                if ($product->brochure) {
                    $oldBrochurePath = str_replace('/storage/', '', $product->brochure);
                    Storage::disk('public')->delete($oldBrochurePath);
                }
                $path = $request->file('brochure')->store('products/brochures', 'public');
                $productData['brochure'] = '/storage/' . $path;
            }

            $product->update($productData);

            // Update rack locations
            if (isset($data['rack_locations'])) {
                $product->rackLocations()->delete();
                foreach ($data['rack_locations'] as $rl) {
                    if (!empty($rl['warehouse_id']) && !empty($rl['rack_location'])) {
                        ProductRackLocation::create([
                            'product_id' => $product->id,
                            'warehouse_id' => $rl['warehouse_id'],
                            'rack_location' => trim($rl['rack_location']),
                        ]);
                    }
                }
            }

            // Update variations
            if ($product->type === 'variable' && isset($data['variations'])) {
                $sentIds = [];
                foreach ($data['variations'] as $v) {
                    if (!empty($v['id'])) {
                        $variation = ProductVariation::where('id', $v['id'])->where('product_id', $product->id)->first();
                        if ($variation) {
                            $variation->update([
                                'name' => $v['name'],
                                'sku' => $v['sku'],
                                'barcode' => $v['barcode'] ?? null,
                                'cost_price' => $v['cost_price'] ?? $product->cost_price,
                                'selling_price' => $v['selling_price'] ?? $product->selling_price,
                            ]);
                            $sentIds[] = $variation->id;
                        }
                    } else {
                        $created = ProductVariation::create([
                            'product_id' => $product->id,
                            'name' => $v['name'],
                            'sku' => $v['sku'],
                            'barcode' => $v['barcode'] ?? null,
                            'cost_price' => $v['cost_price'] ?? $product->cost_price,
                            'selling_price' => $v['selling_price'] ?? $product->selling_price,
                            'is_active' => true,
                        ]);
                        $sentIds[] = $created->id;
                    }
                }
                // منع حذف تباين مرتبط بحركات أو أرصدة أو فواتير أو سيريالات
                $removedVariations = ProductVariation::where('product_id', $product->id)
                    ->whereNotIn('id', $sentIds)
                    ->get();
                foreach ($removedVariations as $remVar) {
                    $varLinked = StockMovement::where('variation_id', $remVar->id)->exists()
                        || StockBalance::where('variation_id', $remVar->id)->where('quantity', '!=', 0)->exists()
                        || ProductSerial::where('variation_id', $remVar->id)->exists()
                        || DB::table('sale_order_lines')->where('variation_id', $remVar->id)->exists()
                        || DB::table('purchase_order_lines')->where('variation_id', $remVar->id)->exists();

                    if ($varLinked) {
                        abort(422, "لا يمكن حذف التباين ({$remVar->name}) لارتباطه بعمليات أو مخزون مسجل.");
                    }
                    $remVar->delete();
                }
            }

            // Update price groups
            if (isset($data['price_group_prices'])) {
                ProductPriceGroupPrice::where('product_id', $product->id)->delete();
                foreach ($data['price_group_prices'] as $pg) {
                    ProductPriceGroupPrice::create([
                        'product_id' => $product->id,
                        'selling_price_group_id' => $pg['selling_price_group_id'],
                        'variation_id' => null,
                        'price' => $pg['price'],
                    ]);
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم تحديث المنتج بنجاح.', 'product' => $product]);
        }

        return redirect()->route('products.index')->with('success', 'تم تحديث بيانات المنتج بنجاح.');
    }

    /**
     * Remove the specified product from storage (soft delete).
     * Strictly forbidden if product has stock movements.
     */
    public function destroy(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403, 'غير مصرح لك بحذف المنتجات.');

        // Rule: Forbidden if product has stock movements, balances, serials, or order lines
        $isLinked = $product->stockMovements()->exists()
            || $product->stockBalances()->where('quantity', '!=', 0)->exists()
            || $product->serials()->exists()
            || DB::table('sale_order_lines')->where('product_id', $product->id)->exists()
            || DB::table('purchase_order_lines')->where('product_id', $product->id)->exists()
            || DB::table('stock_adjustment_lines')->where('product_id', $product->id)->exists();

        if ($isLinked) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'لا يمكن حذف منتج مرتبط بحركات مخزون أو فواتير أو سيريالات.'], 422);
            }
            return back()->with('error', 'لا يمكن حذف منتج مرتبط بحركات مخزون أو فواتير أو سيريالات مسجلة مسبقاً.');
        }

        $product->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم حذف المنتج بنجاح.']);
        }

        return redirect()->route('products.index')->with('success', 'تم حذف المنتج بنجاح.');
    }

    /**
     * Toggle product active status.
     */
    public function toggleActive(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403, 'غير مصرح لك بتعديل حالة المنتج.');

        $product->is_active = !$product->is_active;
        $product->save();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم تحديث حالة المنتج.', 'is_active' => $product->is_active]);
        }

        return back()->with('success', 'تم تحديث حالة المنتج بنجاح.');
    }

    /**
     * Quick query endpoint by Barcode, SKU, Serial Number, or IMEI.
     */
    public function quickQuery(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('products.view'), 403, 'غير مصرح لك بالاستعلام.');

        $query = trim($request->input('query', ''));
        if ($query === '') {
            $products = Product::where('is_active', true)
                ->select(['id', 'name', 'sku'])
                ->limit(20)
                ->get();

            return response()->json($products);
        }

        $user = $request->user();
        $branchWarehouses = Warehouse::query();
        if ($user && !$user->can('branches.view_all') && $user->branch_id) {
            $branchWarehouses->where('branch_id', $user->branch_id);
        }
        $allowedWarehouseIds = $branchWarehouses->pluck('id')->toArray();

        // 1. Check if it matches a Product Serial / IMEI directly (respecting branch isolation)
        $serial = ProductSerial::whereIn('warehouse_id', $allowedWarehouseIds)
            ->where(function ($q) use ($query) {
                $q->where('serial_number', $query)
                    ->orWhere('imei1', $query)
                    ->orWhere('imei2', $query);
            })
            ->with(['product.category', 'product.brand', 'product.unit', 'warehouse', 'events.creator'])
            ->first();

        if ($serial) {
            return response()->json([
                'found' => true,
                'type' => 'serial',
                'serial' => [
                    'id' => $serial->id,
                    'serial_number' => $serial->serial_number,
                    'imei1' => $serial->imei1,
                    'imei2' => $serial->imei2,
                    'status' => $serial->status,
                    'cost_price' => (float) $serial->cost_price,
                    'warehouse' => $serial->warehouse ? ['id' => $serial->warehouse->id, 'name' => $serial->warehouse->name] : null,
                ],
                'product' => [
                    'id' => $serial->product->id,
                    'name' => $serial->product->name,
                    'sku' => $serial->product->sku,
                    'barcode' => $serial->product->barcode,
                    'category' => $serial->product->category?->name,
                    'brand' => $serial->product->brand?->name,
                    'unit' => $serial->product->unit?->name,
                    'selling_price' => (float) $serial->product->selling_price,
                ],
                'events' => $serial->events->map(function ($event) {
                    return [
                        'id' => $event->id,
                        'event_type' => $event->event_type,
                        'from_status' => $event->from_status,
                        'to_status' => $event->to_status,
                        'created_at' => $event->created_at->format('Y-m-d H:i:s'),
                        'created_by' => $event->creator?->name,
                        'notes' => $event->notes,
                    ];
                }),
            ]);
        }

        // 2. Otherwise search product by Barcode or SKU
        $product = Product::where('barcode', $query)
            ->orWhere('sku', $query)
            ->with(['category', 'brand', 'unit', 'variations'])
            ->first();

        if ($product) {
            $balances = StockBalance::where('product_id', $product->id)
                ->whereIn('warehouse_id', $allowedWarehouseIds)
                ->with('warehouse:id,name')
                ->get()
                ->map(fn ($b) => [
                    'warehouse_name' => $b->warehouse?->name,
                    'quantity' => (float) $b->quantity,
                    'avg_cost' => (float) $b->avg_cost,
                ]);

            $totalStock = $product->tracking_type === 'serial'
                ? ProductSerial::where('product_id', $product->id)->whereIn('warehouse_id', $allowedWarehouseIds)->where('status', 'in_stock')->count()
                : StockBalance::where('product_id', $product->id)->whereIn('warehouse_id', $allowedWarehouseIds)->sum('quantity');

            return response()->json([
                'found' => true,
                'type' => 'product',
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'category' => $product->category?->name,
                    'brand' => $product->brand?->name,
                    'unit' => $product->unit?->name,
                    'tracking_type' => $product->tracking_type,
                    'cost_price' => (float) $product->cost_price,
                    'selling_price' => (float) $product->selling_price,
                    'total_stock' => (float) $totalStock,
                    'balances' => $balances,
                ],
            ]);
        }

        return response()->json(['found' => false, 'message' => 'لم يتم العثور على أي منتج أو جهاز مطابق للبيان المدخل.']);
    }

    /**
     * Duplicate an existing product with its variations, price groups, and rack locations.
     */
    public function duplicate(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()?->can('products.create'), 403, 'غير مصرح لك بتكرار أو إضافة منتجات.');

        return DB::transaction(function () use ($product) {
            $baseSku = $product->sku;
            $newSku = $baseSku . '-COPY-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

            while (Product::where('sku', $newSku)->exists()) {
                $newSku = $baseSku . '-COPY-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            }

            $newBarcode = null;
            if ($product->barcode) {
                $newBarcode = $product->barcode . '-' . rand(100, 999);
            }

            $newProduct = $product->replicate([
                'created_at',
                'updated_at',
                'deleted_at',
            ]);

            $newProduct->name = $product->name . ' (نسخة)';
            $newProduct->sku = $newSku;
            $newProduct->barcode = $newBarcode;
            if ($product->item_no) {
                $newProduct->item_no = $product->item_no . '-COPY';
            }
            $newProduct->save();

            // Duplicate variations if variable product
            foreach ($product->variations as $variation) {
                $newVar = $variation->replicate(['created_at', 'updated_at']);
                $newVar->product_id = $newProduct->id;
                $newVar->sku = $variation->sku ? $variation->sku . '-COPY-' . rand(100, 999) : null;
                $newVar->save();
            }

            // Duplicate price group prices
            foreach ($product->priceGroupPrices as $pgp) {
                $newPgp = $pgp->replicate(['created_at', 'updated_at']);
                $newPgp->product_id = $newProduct->id;
                $newPgp->save();
            }

            // Duplicate rack locations
            foreach ($product->rackLocations as $rack) {
                $newRack = $rack->replicate(['created_at', 'updated_at']);
                $newRack->product_id = $newProduct->id;
                $newRack->save();
            }

            return redirect()->route('products.index')->with('success', "تم تكرار المنتج '{$product->name}' بنجاح كمنتج جديد برمز {$newSku}.");
        });
    }

    /**
     * Show the barcode print labels screen.
     */
    public function printLabels(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403, 'غير مصرح لك بالوصول لطباعة الملصقات.');

        $initialProduct = null;
        if ($request->filled('product_id')) {
            $initialProduct = Product::with([
                'variations:id,product_id,name,sku,selling_price',
                'tax:id,name,rate',
                'unit:id,name',
                'priceGroupPrices:id,product_id,variation_id,selling_price_group_id,price'
            ])
                ->select('id', 'name', 'sku', 'barcode', 'item_no', 'supplier_product_code', 'selling_price', 'type', 'tax_id', 'tax_type', 'unit_id')
                ->find($request->product_id);
        }

        $catalog = Product::where('is_active', true)
            ->with([
                'variations:id,product_id,name,sku,selling_price',
                'tax:id,name,rate',
                'unit:id,name',
                'priceGroupPrices:id,product_id,variation_id,selling_price_group_id,price'
            ])
            ->select('id', 'name', 'sku', 'barcode', 'item_no', 'supplier_product_code', 'selling_price', 'type', 'tax_id', 'tax_type', 'unit_id')
            ->orderBy('name')
            ->get();

        $sellingPriceGroups = SellingPriceGroup::where('is_active', true)->select('id', 'name')->get();
        $business = Business::first();

        return Inertia::render('Products/PrintLabels', [
            'initialProduct' => $initialProduct,
            'catalog' => $catalog,
            'sellingPriceGroups' => $sellingPriceGroups,
            'businessName' => $business?->name ?? 'مؤسسة المستقبل للتجارة',
        ]);
    }
}
