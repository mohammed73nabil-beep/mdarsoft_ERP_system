<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes - نظام ERP المحاسبي
|--------------------------------------------------------------------------
| مسارات الوحدات الـ 23 وقوائمها الفرعية المعرفة في menu.config.js
| الوحدات المعطلة (enabled: false) تُعيد 404
*/

// دالة مساعدة لتوليد واجهة الموديول الموحدة
$renderModule = function (string $title, string $href, string $category = '', string $key = '') {
    return Inertia::render('ModuleView', [
        'title' => $title,
        'href' => $href,
        'category' => $category,
        'keyName' => $key,
    ]);
};

// ==========================================
// 0. مسارات الدخول (بدون middleware auth)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login'])->name('login.submit');
});
Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');
Route::get('/change-password', [\App\Http\Controllers\Auth\LoginController::class, 'showChangePassword'])->name('change.password')->middleware('auth');
Route::post('/change-password', [\App\Http\Controllers\Auth\LoginController::class, 'changePassword'])->name('change.password.submit')->middleware('auth');

// رابط عام موقّع للفاتورة
Route::get('/sales/public/{sale}', [\App\Http\Controllers\SaleController::class, 'publicShow'])->whereNumber('sale')->middleware('signed')->name('sales.public-show');

Route::middleware('auth')->group(function () use ($renderModule) {
// ==========================================
// 1. الرئيسية
// ==========================================
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// ==========================================
// 2. موديول المبيعات
// ==========================================
Route::get('/sales', fn () => $renderModule('موديول المبيعات', '/sales', 'المبيعات', 'sales'))->name('sales');

// مرتجعات المبيعات
Route::get('/sales/returns', [\App\Http\Controllers\SaleReturnController::class, 'index'])->name('sales.returns.index');
Route::get('/sales/returns/create', [\App\Http\Controllers\SaleReturnController::class, 'create'])->name('sales.returns.create');
Route::post('/sales/returns', [\App\Http\Controllers\SaleReturnController::class, 'store'])->name('sales.returns.store');
Route::get('/sales/returns/{saleReturn}', [\App\Http\Controllers\SaleReturnController::class, 'show'])->name('sales.returns.show');
Route::put('/sales/returns/{saleReturn}', [\App\Http\Controllers\SaleReturnController::class, 'update'])->name('sales.returns.update');
Route::delete('/sales/returns/{saleReturn}', [\App\Http\Controllers\SaleReturnController::class, 'destroy'])->name('sales.returns.destroy');
Route::post('/sales/returns/{saleReturn}/payments', [\App\Http\Controllers\SaleReturnController::class, 'storePayment'])->name('sales.returns.payments.store');
Route::get('/sales/returns/{saleReturn}/payments', [\App\Http\Controllers\SaleReturnController::class, 'getPayments'])->name('sales.returns.payments.index');
Route::delete('/sales/returns/payments/{payment}', [\App\Http\Controllers\SaleReturnController::class, 'destroyPayment'])->name('sales.returns.payments.destroy');

// عروض الأسعار (Quotations)
Route::get('/sales/quotations', [\App\Http\Controllers\QuotationController::class, 'index'])->name('sales.quotations.index');
Route::get('/sales/quotations/create', [\App\Http\Controllers\QuotationController::class, 'create'])->name('sales.quotations.create');
Route::post('/sales/quotations', [\App\Http\Controllers\QuotationController::class, 'store'])->name('sales.quotations.store');
Route::get('/sales/quotations/{quotation}', [\App\Http\Controllers\QuotationController::class, 'show'])->name('sales.quotations.show');
Route::get('/sales/quotations/{quotation}/edit', [\App\Http\Controllers\QuotationController::class, 'edit'])->name('sales.quotations.edit');
Route::put('/sales/quotations/{quotation}', [\App\Http\Controllers\QuotationController::class, 'update'])->name('sales.quotations.update');
Route::delete('/sales/quotations/{quotation}', [\App\Http\Controllers\QuotationController::class, 'destroy'])->name('sales.quotations.destroy');
Route::post('/sales/quotations/{quotation}/convert', [\App\Http\Controllers\QuotationController::class, 'convertToSale'])->name('sales.quotations.convert');
Route::post('/sales/quotations/{quotation}/status', [\App\Http\Controllers\QuotationController::class, 'updateStatus'])->name('sales.quotations.update-status');

// مسودات البيع (Drafts)
Route::get('/sales/drafts', [\App\Http\Controllers\SaleDraftController::class, 'index'])->name('sales.drafts.index');
Route::get('/sales/drafts/create', [\App\Http\Controllers\SaleDraftController::class, 'create'])->name('sales.drafts.create');
Route::post('/sales/drafts', [\App\Http\Controllers\SaleDraftController::class, 'store'])->name('sales.drafts.store');
Route::get('/sales/drafts/{draft}', [\App\Http\Controllers\SaleDraftController::class, 'show'])->name('sales.drafts.show');
Route::get('/sales/drafts/{draft}/edit', [\App\Http\Controllers\SaleDraftController::class, 'edit'])->name('sales.drafts.edit');
Route::put('/sales/drafts/{draft}', [\App\Http\Controllers\SaleDraftController::class, 'update'])->name('sales.drafts.update');
Route::delete('/sales/drafts/{draft}', [\App\Http\Controllers\SaleDraftController::class, 'destroy'])->name('sales.drafts.destroy');

// الخصومات (Discounts)
Route::get('/sales/discounts', [\App\Http\Controllers\DiscountController::class, 'index'])->name('sales.discounts.index');
Route::post('/sales/discounts', [\App\Http\Controllers\DiscountController::class, 'store'])->name('sales.discounts.store');
Route::post('/sales/discounts/deactivate-selected', [\App\Http\Controllers\DiscountController::class, 'deactivateSelected'])->name('sales.discounts.deactivate_selected');
Route::put('/sales/discounts/{discount}', [\App\Http\Controllers\DiscountController::class, 'update'])->name('sales.discounts.update');
Route::delete('/sales/discounts/{discount}', [\App\Http\Controllers\DiscountController::class, 'destroy'])->name('sales.discounts.destroy');

// نقاط البيع (POS Invoices & Sessions)
Route::get('/sales/pos-list', [\App\Http\Controllers\PosSessionController::class, 'posInvoices'])->name('sales.pos.invoices');
Route::get('/sales/pos-sessions', [\App\Http\Controllers\PosSessionController::class, 'sessionsList'])->name('sales.pos.sessions');
Route::get('/sales/pos', [\App\Http\Controllers\PosSessionController::class, 'posScreen'])->name('sales.pos.screen');
Route::post('/sales/pos/open', [\App\Http\Controllers\PosSessionController::class, 'open'])->name('sales.pos.open');
Route::post('/sales/pos/checkout', [\App\Http\Controllers\PosSessionController::class, 'checkout'])->name('sales.pos.checkout');
Route::post('/sales/pos/hold', [\App\Http\Controllers\PosSessionController::class, 'hold'])->name('sales.pos.hold');
Route::get('/sales/pos/held-drafts', [\App\Http\Controllers\PosSessionController::class, 'getHeldDrafts'])->name('sales.pos.held_drafts');
Route::post('/sales/pos/restore-held/{draft}', [\App\Http\Controllers\PosSessionController::class, 'restoreHeldDraft'])->name('sales.pos.restore_held');
Route::delete('/sales/pos/held-drafts/{draft}', [\App\Http\Controllers\PosSessionController::class, 'deleteHeldDraft'])->name('sales.pos.delete_held');
Route::post('/sales/pos/draft', [\App\Http\Controllers\PosSessionController::class, 'saveDraft'])->name('sales.pos.draft');
Route::post('/sales/pos/quotation', [\App\Http\Controllers\PosSessionController::class, 'saveQuotation'])->name('sales.pos.quotation');
Route::get('/sales/pos/recent-sales', [\App\Http\Controllers\PosSessionController::class, 'getRecentSales'])->name('sales.pos.recent_sales');
Route::post('/sales/pos/{posSession}/close', [\App\Http\Controllers\PosSessionController::class, 'close'])->name('sales.pos.close');
Route::get('/sales/pos/{posSession}', [\App\Http\Controllers\PosSessionController::class, 'show'])->name('sales.pos.show');

// الشحنات (Shipments)
Route::get('/sales/shipments', [\App\Http\Controllers\ShipmentController::class, 'index'])->name('sales.shipments.index');
Route::post('/sales/shipments', [\App\Http\Controllers\ShipmentController::class, 'store'])->name('sales.shipments.store');
Route::get('/sales/shipments/{shipment}', [\App\Http\Controllers\ShipmentController::class, 'show'])->name('sales.shipments.show');
Route::put('/sales/shipments/{shipment}', [\App\Http\Controllers\ShipmentController::class, 'update'])->name('sales.shipments.update');
// استيراد المبيعات وتقارير المبيعات
Route::get('/sales/import', [\App\Http\Controllers\SaleImportController::class, 'index'])->name('sales.import');
Route::get('/sales/import/template', [\App\Http\Controllers\SaleImportController::class, 'downloadTemplate'])->name('sales.import.template');
Route::post('/sales/import', [\App\Http\Controllers\SaleImportController::class, 'process'])->name('sales.import.process');
Route::post('/sales/import/dry-run', [\App\Http\Controllers\SaleImportController::class, 'dryRun'])->name('sales.import.dry_run');
Route::delete('/sales/import/batches/{batch}', [\App\Http\Controllers\SaleImportController::class, 'destroyBatch'])->name('sales.import.batches.destroy');

Route::get('/sales/purchases-and-sales', [\App\Http\Controllers\SalesReportController::class, 'purchasesAndSales'])->name('sales.purchases_and_sales');
Route::get('/sales/reports/sales-report', [\App\Http\Controllers\SalesReportController::class, 'salesPaymentReport'])->name('sales.reports.sales_report');
Route::get('/sales/electronic-invoice', [\App\Http\Controllers\SalesReportController::class, 'zatcaIndex'])->name('sales.electronic_invoice');
Route::get('/sales/reports/products-sales', [\App\Http\Controllers\SalesReportController::class, 'productsSales'])->name('sales.reports.products_sales');
Route::get('/sales/reports/products-returns', [\App\Http\Controllers\SalesReportController::class, 'productsReturns'])->name('sales.reports.products_returns');

// فواتير المبيعات
Route::get('/sales/all', [\App\Http\Controllers\SaleController::class, 'index'])->name('sales.index');
Route::get('/sales/create', [\App\Http\Controllers\SaleController::class, 'create'])->name('sales.create');
Route::post('/sales', [\App\Http\Controllers\SaleController::class, 'store'])->name('sales.store');
Route::get('/sales/{sale}', [\App\Http\Controllers\SaleController::class, 'show'])->whereNumber('sale')->name('sales.show');
Route::delete('/sales/{sale}', [\App\Http\Controllers\SaleController::class, 'destroy'])->whereNumber('sale')->name('sales.destroy');
Route::post('/sales/{sale}/payments', [\App\Http\Controllers\SaleController::class, 'recordPayment'])->whereNumber('sale')->name('sales.payments.store');
Route::delete('/sales/payments/{payment}', [\App\Http\Controllers\SaleController::class, 'deletePayment'])->whereNumber('payment')->name('sales.payments.destroy');

// إجراءات قائمة خيار المرجعية (الدفعة 1ب)
Route::get('/sales/{sale}/print', [\App\Http\Controllers\SaleController::class, 'print'])->whereNumber('sale')->name('sales.print');
Route::get('/sales/{sale}/print-no-prices', [\App\Http\Controllers\SaleController::class, 'printNoPrices'])->whereNumber('sale')->name('sales.print-no-prices');
Route::get('/sales/{sale}/delivery-note', [\App\Http\Controllers\SaleController::class, 'deliveryNote'])->whereNumber('sale')->name('sales.delivery-note');
Route::get('/sales/{sale}/signed-url', [\App\Http\Controllers\SaleController::class, 'signedUrl'])->whereNumber('sale')->name('sales.signed-url');
Route::get('/sales/{sale}/download-document', [\App\Http\Controllers\SaleController::class, 'downloadDocument'])->whereNumber('sale')->name('sales.download-document');

// ==========================================
// 3. موديول المشتريات
// ==========================================
Route::get('/purchases', fn () => $renderModule('موديول المشتريات', '/purchases', 'المشتريات', 'purchases'))->name('purchases');

// تقارير المشتريات (قبل المعلمات الديناميكية)
Route::get('/purchases/reports/items', [\App\Http\Controllers\PurchaseReportController::class, 'items'])->name('purchases.reports.items');
Route::get('/purchases/reports/products', [\App\Http\Controllers\PurchaseReportController::class, 'products'])->name('purchases.reports.products');
Route::get('/purchases/reports/products-returns', [\App\Http\Controllers\PurchaseReportController::class, 'productsReturns'])->name('purchases.reports.products_returns');
Route::get('/purchases/reports/summary', [\App\Http\Controllers\PurchaseReportController::class, 'summary'])->name('purchases.reports.summary');
Route::get('/purchases/reports/payments', [\App\Http\Controllers\PurchaseReportController::class, 'payments'])->name('purchases.reports.payments');

// مرتجع المشتريات (قبل المعلمات الديناميكية)
Route::get('/purchases/returns', [\App\Http\Controllers\PurchaseReturnController::class, 'index'])->name('purchases.returns.index');
Route::get('/purchases/returns/create', [\App\Http\Controllers\PurchaseReturnController::class, 'create'])->name('purchases.returns.create');
Route::post('/purchases/returns', [\App\Http\Controllers\PurchaseReturnController::class, 'store'])->name('purchases.returns.store');
Route::get('/purchases/returns/{purchaseReturn}', [\App\Http\Controllers\PurchaseReturnController::class, 'show'])->name('purchases.returns.show');

// طلبيات الشراء (ADR-33)
Route::get('/purchases/order-requests', [\App\Http\Controllers\PurchaseRequestController::class, 'index'])->name('purchases.order_requests');
Route::get('/purchases/order-requests/create', [\App\Http\Controllers\PurchaseRequestController::class, 'create'])->name('purchases.order_requests.create');
Route::post('/purchases/order-requests', [\App\Http\Controllers\PurchaseRequestController::class, 'store'])->name('purchases.order_requests.store');
Route::get('/purchases/order-requests/{purchaseRequest}', [\App\Http\Controllers\PurchaseRequestController::class, 'show'])->name('purchases.order_requests.show');
Route::get('/purchases/order-requests/{purchaseRequest}/edit', [\App\Http\Controllers\PurchaseRequestController::class, 'edit'])->name('purchases.order_requests.edit');
Route::put('/purchases/order-requests/{purchaseRequest}', [\App\Http\Controllers\PurchaseRequestController::class, 'update'])->name('purchases.order_requests.update');
Route::delete('/purchases/order-requests/{purchaseRequest}', [\App\Http\Controllers\PurchaseRequestController::class, 'destroy'])->name('purchases.order_requests.destroy');

// فواتير وأوامر الشراء
Route::get('/purchases/list', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchases.index');
Route::get('/purchases/create', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchases.create');
Route::post('/purchases', [\App\Http\Controllers\PurchaseController::class, 'store'])->name('purchases.store');
Route::get('/purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'show'])->name('purchases.show');
Route::delete('/purchases/{purchase}', [\App\Http\Controllers\PurchaseController::class, 'destroy'])->name('purchases.destroy');
Route::post('/purchases/{purchase}/receive', [\App\Http\Controllers\PurchaseController::class, 'receive'])->name('purchases.receive');
Route::post('/purchases/{purchase}/payments', [\App\Http\Controllers\PurchaseController::class, 'recordPayment'])->name('purchases.payments.store');
Route::delete('/purchases/payments/{payment}', [\App\Http\Controllers\PurchaseController::class, 'deletePayment'])->name('purchases.payments.destroy');
Route::post('/purchases/{purchase}/document', [\App\Http\Controllers\PurchaseController::class, 'uploadDocument'])->name('purchases.document.upload');
Route::delete('/purchases/{purchase}/document', [\App\Http\Controllers\PurchaseController::class, 'deleteDocument'])->name('purchases.document.destroy');

// ==========================================
// 4. المخازن
// ==========================================
// ==========================================
// 4. المخازن
// ==========================================
Route::get('/inventory', fn () => $renderModule('المخازن', '/inventory', 'المخازن', 'inventory'))->name('inventory');

// بضاعة أول المدة
Route::get('/inventory/opening-stock', [\App\Http\Controllers\OpeningStockController::class, 'index'])->name('inventory.opening_stock.index');
Route::get('/inventory/opening-stock/create', [\App\Http\Controllers\OpeningStockController::class, 'create'])->name('inventory.opening_stock.create');
Route::post('/inventory/opening-stock', [\App\Http\Controllers\OpeningStockController::class, 'store'])->name('inventory.opening_stock.store');
Route::get('/inventory/opening-stock/{openingStock}', [\App\Http\Controllers\OpeningStockController::class, 'show'])->name('inventory.opening_stock.show');
Route::post('/inventory/opening-stock/{openingStock}/post', [\App\Http\Controllers\OpeningStockController::class, 'post'])->name('inventory.opening_stock.post');

// تقارير الجرد
Route::get('/inventory/reports/stocktaking-cost', [\App\Http\Controllers\StocktakingReportController::class, 'cost'])->name('inventory.reports.stocktaking_cost');
Route::get('/inventory/reports/stocktaking-sale', [\App\Http\Controllers\StocktakingReportController::class, 'sale'])->name('inventory.reports.stocktaking_sale');
Route::get('/inventory/reports/stocktaking-no-price', [\App\Http\Controllers\StocktakingReportController::class, 'noPrice'])->name('inventory.reports.stocktaking_no_price');
Route::get('/inventory/reports/stocktaking-serials', [\App\Http\Controllers\StocktakingReportController::class, 'serials'])->name('inventory.reports.stocktaking_serials');
Route::get('/inventory/reports/stocktaking-serials/export', [\App\Http\Controllers\StocktakingReportController::class, 'exportSerials'])->name('inventory.reports.stocktaking_serials.export');
Route::get('/inventory/reports/summary', [\App\Http\Controllers\StocktakingReportController::class, 'summary'])->name('inventory.reports.summary');
Route::get('/inventory/reports/product-ledger/{product?}', [\App\Http\Controllers\StocktakingReportController::class, 'productLedger'])->name('inventory.reports.product_ledger');
Route::get('/inventory/stocktaking-session', [\App\Http\Controllers\StocktakingSessionController::class, 'index'])->name('inventory.stocktaking_session');
Route::post('/inventory/stocktaking-session', [\App\Http\Controllers\StocktakingSessionController::class, 'store'])->name('inventory.stocktaking_session.store');

// أذونات الصرف
Route::get('/inventory/vouchers/delivery', [\App\Http\Controllers\StockVoucherController::class, 'deliveryIndex'])->name('inventory.vouchers.delivery');
Route::get('/inventory/vouchers/delivery/create', [\App\Http\Controllers\StockVoucherController::class, 'deliveryCreate'])->name('inventory.vouchers.delivery.create');
Route::post('/inventory/vouchers/delivery', [\App\Http\Controllers\StockVoucherController::class, 'deliveryStore'])->name('inventory.vouchers.delivery.store');
Route::get('/inventory/vouchers/delivery/{voucher}', [\App\Http\Controllers\StockVoucherController::class, 'deliveryShow'])->name('inventory.vouchers.delivery.show');
Route::post('/inventory/vouchers/delivery/{voucher}/post', [\App\Http\Controllers\StockVoucherController::class, 'post'])->name('inventory.vouchers.delivery.post');

// أذونات الإضافة
Route::get('/inventory/vouchers/receiving', [\App\Http\Controllers\StockVoucherController::class, 'receivingIndex'])->name('inventory.vouchers.receiving');
Route::get('/inventory/vouchers/receiving/create', [\App\Http\Controllers\StockVoucherController::class, 'receivingCreate'])->name('inventory.vouchers.receiving.create');
Route::post('/inventory/vouchers/receiving', [\App\Http\Controllers\StockVoucherController::class, 'receivingStore'])->name('inventory.vouchers.receiving.store');
Route::get('/inventory/vouchers/receiving/{voucher}', [\App\Http\Controllers\StockVoucherController::class, 'receivingShow'])->name('inventory.vouchers.receiving.show');
Route::post('/inventory/vouchers/receiving/{voucher}/post', [\App\Http\Controllers\StockVoucherController::class, 'post'])->name('inventory.vouchers.receiving.post');
Route::delete('/inventory/vouchers/{voucher}', [\App\Http\Controllers\StockVoucherController::class, 'destroy'])->name('inventory.vouchers.destroy');
Route::get('/inventory/vouchers/{voucher}/attachment', [\App\Http\Controllers\StockVoucherController::class, 'downloadAttachment'])->name('inventory.vouchers.attachment');

// تحويلات المخزون
Route::get('/inventory/transfers', [\App\Http\Controllers\InventoryTransferController::class, 'index'])->name('inventory.transfers.index');
Route::get('/inventory/transfers/create', [\App\Http\Controllers\InventoryTransferController::class, 'create'])->name('inventory.transfers.create');
Route::post('/inventory/transfers', [\App\Http\Controllers\InventoryTransferController::class, 'store'])->name('inventory.transfers.store');
Route::get('/inventory/transfers/{transfer}', [\App\Http\Controllers\InventoryTransferController::class, 'show'])->name('inventory.transfers.show');
Route::post('/inventory/transfers/{transfer}/send', [\App\Http\Controllers\InventoryTransferController::class, 'send'])->name('inventory.transfers.send');
Route::post('/inventory/transfers/{transfer}/receive', [\App\Http\Controllers\InventoryTransferController::class, 'receive'])->name('inventory.transfers.receive');
Route::delete('/inventory/transfers/{transfer}', [\App\Http\Controllers\InventoryTransferController::class, 'destroy'])->name('inventory.transfers.destroy');

// المخزون التالف
Route::get('/inventory/damaged', [\App\Http\Controllers\DamagedStockController::class, 'index'])->name('inventory.damaged.index');
Route::get('/inventory/damaged/create', [\App\Http\Controllers\DamagedStockController::class, 'create'])->name('inventory.damaged.create');
Route::post('/inventory/damaged', [\App\Http\Controllers\DamagedStockController::class, 'store'])->name('inventory.damaged.store');
Route::get('/inventory/damaged/{damagedStock}', [\App\Http\Controllers\DamagedStockController::class, 'show'])->name('inventory.damaged.show');
Route::post('/inventory/damaged/{damagedStock}/post', [\App\Http\Controllers\DamagedStockController::class, 'post'])->name('inventory.damaged.post');
Route::delete('/inventory/damaged/{damagedStock}', [\App\Http\Controllers\DamagedStockController::class, 'destroy'])->name('inventory.damaged.destroy');

// ==========================================
// 5. إدارة المستخدمين
// ==========================================
Route::get('/users', [\App\Http\Controllers\UserController::class, 'index'])->name('users');
Route::get('/users/list', [\App\Http\Controllers\UserController::class, 'index'])->name('users.list');
Route::post('/users', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
Route::get('/users/roles', [\App\Http\Controllers\UserController::class, 'rolesIndex'])->name('users.roles');
Route::post('/users/roles', [\App\Http\Controllers\UserController::class, 'rolesStore'])->name('users.roles.store');
Route::delete('/users/roles/{role}', [\App\Http\Controllers\UserController::class, 'rolesDestroy'])->name('users.roles.destroy');
Route::get('/users/representatives', [\App\Http\Controllers\UserController::class, 'representativesIndex'])->name('users.representatives');
Route::post('/users/representatives', [\App\Http\Controllers\UserController::class, 'representativesStore'])->name('users.representatives.store');
Route::delete('/users/representatives/{representative}', [\App\Http\Controllers\UserController::class, 'representativesDestroy'])->name('users.representatives.destroy');
Route::get('/users/{user}', [\App\Http\Controllers\UserController::class, 'show'])->name('users.show');
Route::put('/users/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
Route::delete('/users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
Route::post('/users/{user}/toggle-active', [\App\Http\Controllers\UserController::class, 'toggleActive'])->name('users.toggle_active');
Route::post('/users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset_password');

// ==========================================
// 6. جهات الاتصال (الموردون والعملاء وكشف الحساب ومجموعات جهات التعامل)
// ==========================================
Route::get('/contacts', fn () => $renderModule('جهات الاتصال', '/contacts', 'جهات الاتصال', 'contacts'))->name('contacts');

// الموردين (Suppliers)
Route::get('/contacts/suppliers', [\App\Http\Controllers\ContactController::class, 'suppliersIndex'])->name('contacts.suppliers.index');
Route::get('/contacts/suppliers/create', [\App\Http\Controllers\ContactController::class, 'suppliersCreate'])->name('contacts.suppliers.create');
Route::post('/contacts/suppliers', [\App\Http\Controllers\ContactController::class, 'suppliersStore'])->name('contacts.suppliers.store');
Route::get('/contacts/suppliers/{contact}', [\App\Http\Controllers\ContactController::class, 'suppliersShow'])->name('contacts.suppliers.show');
Route::get('/contacts/suppliers/{contact}/edit', [\App\Http\Controllers\ContactController::class, 'suppliersEdit'])->name('contacts.suppliers.edit');
Route::put('/contacts/suppliers/{contact}', [\App\Http\Controllers\ContactController::class, 'suppliersUpdate'])->name('contacts.suppliers.update');

// العملاء (Customers)
Route::get('/contacts/customers', [\App\Http\Controllers\ContactController::class, 'customersIndex'])->name('contacts.customers.index');
Route::get('/contacts/customers/create', [\App\Http\Controllers\ContactController::class, 'customersCreate'])->name('contacts.customers.create');
Route::post('/contacts/customers', [\App\Http\Controllers\ContactController::class, 'customersStore'])->name('contacts.customers.store');
Route::get('/contacts/customers/{contact}', [\App\Http\Controllers\ContactController::class, 'customersShow'])->name('contacts.customers.show');
Route::get('/contacts/customers/{contact}/edit', [\App\Http\Controllers\ContactController::class, 'customersEdit'])->name('contacts.customers.edit');
Route::put('/contacts/customers/{contact}', [\App\Http\Controllers\ContactController::class, 'customersUpdate'])->name('contacts.customers.update');

// عمليات مشتركة (حذف، تفعيل/تعطيل، كشف حساب تفصيلي)
Route::delete('/contacts/{contact}', [\App\Http\Controllers\ContactController::class, 'destroy'])->name('contacts.destroy');
Route::post('/contacts/{contact}/toggle-active', [\App\Http\Controllers\ContactController::class, 'toggleActive'])->name('contacts.toggle_active');
Route::get('/contacts/{contact}/ledger', [\App\Http\Controllers\ContactController::class, 'ledger'])->name('contacts.ledger');

// مجموعات جهات التعامل (Customer Groups)
Route::get('/contacts/customer-groups', [\App\Http\Controllers\ContactGroupController::class, 'index'])->name('contacts.customer_groups.index');
Route::post('/contacts/customer-groups', [\App\Http\Controllers\ContactGroupController::class, 'store'])->name('contacts.customer_groups.store');
Route::put('/contacts/customer-groups/{group}', [\App\Http\Controllers\ContactGroupController::class, 'update'])->name('contacts.customer_groups.update');
Route::delete('/contacts/customer-groups/{group}', [\App\Http\Controllers\ContactGroupController::class, 'destroy'])->name('contacts.customer_groups.destroy');

// تقارير واستيراد جهات التعامل
Route::get('/contacts/reports/upcoming-visits', [\App\Http\Controllers\ContactVisitController::class, 'index'])->name('contacts.reports.upcoming_visits');
Route::post('/contacts/{contact}/visits', [\App\Http\Controllers\ContactVisitController::class, 'store'])->name('contacts.visits.store');
Route::get('/contacts/{contact}/visits', [\App\Http\Controllers\ContactVisitController::class, 'history'])->name('contacts.visits.history');

Route::get('/contacts/import', [\App\Http\Controllers\ContactImportController::class, 'index'])->name('contacts.import.index');
Route::get('/contacts/import/template', [\App\Http\Controllers\ContactImportController::class, 'downloadTemplate'])->name('contacts.import.template');
Route::post('/contacts/import/dry-run', [\App\Http\Controllers\ContactImportController::class, 'dryRun'])->name('contacts.import.dry_run');
Route::post('/contacts/import', [\App\Http\Controllers\ContactImportController::class, 'import'])->name('contacts.import.store');

// ==========================================
// 7. المنتجات
// ==========================================
Route::get('/products', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.index');
Route::get('/products/list', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.list');
Route::get('/products/create', [\App\Http\Controllers\ProductController::class, 'create'])->name('products.create');
Route::post('/products', [\App\Http\Controllers\ProductController::class, 'store'])->name('products.store');
Route::get('/products/quick-query', [\App\Http\Controllers\ProductController::class, 'quickQuery'])->name('products.quick_query');

// Serials
Route::get('/products/serials', [\App\Http\Controllers\ProductSerialController::class, 'index'])->name('products.serials.index');
Route::post('/products/serials/batch', [\App\Http\Controllers\ProductSerialController::class, 'storeBatch'])->name('products.serials.store_batch');
Route::post('/products/serials/{serial}/transition', [\App\Http\Controllers\ProductSerialController::class, 'transition'])->name('products.serials.transition');

// Auxiliary tables
Route::get('/products/categories', [\App\Http\Controllers\ProductCategoryController::class, 'index'])->name('products.categories');
Route::post('/products/categories', [\App\Http\Controllers\ProductCategoryController::class, 'store'])->name('products.categories.store');
Route::put('/products/categories/{category}', [\App\Http\Controllers\ProductCategoryController::class, 'update'])->name('products.categories.update');
Route::delete('/products/categories/{category}', [\App\Http\Controllers\ProductCategoryController::class, 'destroy'])->name('products.categories.destroy');

Route::get('/products/brands', [\App\Http\Controllers\BrandController::class, 'index'])->name('products.brands');
Route::post('/products/brands', [\App\Http\Controllers\BrandController::class, 'store'])->name('products.brands.store');
Route::put('/products/brands/{brand}', [\App\Http\Controllers\BrandController::class, 'update'])->name('products.brands.update');
Route::delete('/products/brands/{brand}', [\App\Http\Controllers\BrandController::class, 'destroy'])->name('products.brands.destroy');

Route::get('/products/units', [\App\Http\Controllers\UnitController::class, 'index'])->name('products.units');
Route::post('/products/units', [\App\Http\Controllers\UnitController::class, 'store'])->name('products.units.store');
Route::put('/products/units/{unit}', [\App\Http\Controllers\UnitController::class, 'update'])->name('products.units.update');
Route::delete('/products/units/{unit}', [\App\Http\Controllers\UnitController::class, 'destroy'])->name('products.units.destroy');

Route::get('/products/warranties', [\App\Http\Controllers\WarrantyController::class, 'index'])->name('products.warranties');
Route::post('/products/warranties', [\App\Http\Controllers\WarrantyController::class, 'store'])->name('products.warranties.store');
Route::put('/products/warranties/{warranty}', [\App\Http\Controllers\WarrantyController::class, 'update'])->name('products.warranties.update');
Route::delete('/products/warranties/{warranty}', [\App\Http\Controllers\WarrantyController::class, 'destroy'])->name('products.warranties.destroy');

// Specific product operations
Route::get('/products/{product}', [\App\Http\Controllers\ProductController::class, 'show'])->name('products.show')->whereNumber('product');
Route::get('/products/{product}/edit', [\App\Http\Controllers\ProductController::class, 'edit'])->name('products.edit')->whereNumber('product');
Route::put('/products/{product}', [\App\Http\Controllers\ProductController::class, 'update'])->name('products.update')->whereNumber('product');
Route::delete('/products/{product}', [\App\Http\Controllers\ProductController::class, 'destroy'])->name('products.destroy')->whereNumber('product');
Route::post('/products/{product}/toggle-active', [\App\Http\Controllers\ProductController::class, 'toggleActive'])->name('products.toggle_active')->whereNumber('product');
Route::post('/products/{product}/duplicate', [\App\Http\Controllers\ProductController::class, 'duplicate'])->name('products.duplicate')->whereNumber('product');

// Remaining submodules (placeholders until respective phases)
// تحديث أسعار المنتجات
Route::get('/products/update-price', [\App\Http\Controllers\ProductImportController::class, 'updatePriceIndex'])->name('products.update_price.index');
Route::get('/products/update-price/template', [\App\Http\Controllers\ProductImportController::class, 'downloadPriceTemplate'])->name('products.update_price.template');
Route::get('/products/update-price/export', [\App\Http\Controllers\ProductImportController::class, 'exportPrices'])->name('products.update_price.export');
Route::post('/products/update-price', [\App\Http\Controllers\ProductImportController::class, 'updatePrices'])->name('products.update_price.process');
Route::get('/products/print-labels', [\App\Http\Controllers\ProductController::class, 'printLabels'])->name('products.print_labels');
// قوالب التباين (Variation Templates)
Route::get('/products/variations', [\App\Http\Controllers\VariationTemplateController::class, 'index'])->name('products.variations.index');
Route::post('/products/variations', [\App\Http\Controllers\VariationTemplateController::class, 'store'])->name('products.variations.store');
Route::put('/products/variations/{variationTemplate}', [\App\Http\Controllers\VariationTemplateController::class, 'update'])->name('products.variations.update');
Route::delete('/products/variations/{variationTemplate}', [\App\Http\Controllers\VariationTemplateController::class, 'destroy'])->name('products.variations.destroy');
// استيراد المنتجات
Route::get('/products/import', [\App\Http\Controllers\ProductImportController::class, 'importIndex'])->name('products.import.index');
Route::get('/products/import/template', [\App\Http\Controllers\ProductImportController::class, 'downloadProductTemplate'])->name('products.import.template');
Route::post('/products/import', [\App\Http\Controllers\ProductImportController::class, 'importProducts'])->name('products.import.process');
Route::get('/products/import/serial-template', [\App\Http\Controllers\ProductImportController::class, 'downloadSerialTemplate'])->name('products.import.serial_template');
Route::post('/products/import/serials', [\App\Http\Controllers\ProductImportController::class, 'importSerials'])->name('products.import.serials');
// استيراد المخزون الافتتاحي
Route::get('/products/import-opening-stock', [\App\Http\Controllers\ProductImportController::class, 'importOpeningStockIndex'])->name('products.import_opening_stock.index');
Route::get('/products/import-opening-stock/template', [\App\Http\Controllers\ProductImportController::class, 'downloadOpeningStockTemplate'])->name('products.import_opening_stock.template');
Route::post('/products/import-opening-stock', [\App\Http\Controllers\ProductImportController::class, 'importOpeningStock'])->name('products.import_opening_stock.process');
Route::get('/products/add-opening-stock', [\App\Http\Controllers\OpeningStockController::class, 'create'])->name('products.add_opening_stock');
// مجموعة أسعار البيع (Selling Price Groups)
Route::get('/products/selling-price-groups', [\App\Http\Controllers\SellingPriceGroupController::class, 'index'])->name('products.selling_price_groups.index');
Route::post('/products/selling-price-groups', [\App\Http\Controllers\SellingPriceGroupController::class, 'store'])->name('products.selling_price_groups.store');
Route::put('/products/selling-price-groups/{sellingPriceGroup}', [\App\Http\Controllers\SellingPriceGroupController::class, 'update'])->name('products.selling_price_groups.update');
Route::delete('/products/selling-price-groups/{sellingPriceGroup}', [\App\Http\Controllers\SellingPriceGroupController::class, 'destroy'])->name('products.selling_price_groups.destroy');
Route::post('/products/selling-price-groups/{sellingPriceGroup}/toggle-active', [\App\Http\Controllers\SellingPriceGroupController::class, 'toggleActive'])->name('products.selling_price_groups.toggle_active');

// ==========================================
// 8. تصنيع (معطلة -> 404)
// ==========================================
Route::get('/manufacturing', fn () => abort(404));

// ==========================================
// 9. الصيانة (معطلة -> 404)
// ==========================================
Route::get('/maintenance', fn () => abort(404));

// ==========================================
// 10. المصاريف
// ==========================================
Route::get('/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses');
Route::get('/expenses/list', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
Route::get('/expenses/create', [\App\Http\Controllers\ExpenseController::class, 'create'])->name('expenses.create');
Route::post('/expenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
Route::get('/expenses/categories', [\App\Http\Controllers\ExpenseCategoryController::class, 'index'])->name('expenses.categories.index');
Route::post('/expenses/categories', [\App\Http\Controllers\ExpenseCategoryController::class, 'store'])->name('expenses.categories.store');
Route::put('/expenses/categories/{expenseCategory}', [\App\Http\Controllers\ExpenseCategoryController::class, 'update'])->whereNumber('expenseCategory')->name('expenses.categories.update');
Route::delete('/expenses/categories/{expenseCategory}', [\App\Http\Controllers\ExpenseCategoryController::class, 'destroy'])->whereNumber('expenseCategory')->name('expenses.categories.destroy');
Route::get('/expenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'show'])->whereNumber('expense')->name('expenses.show');
Route::get('/expenses/{expense}/edit', [\App\Http\Controllers\ExpenseController::class, 'edit'])->whereNumber('expense')->name('expenses.edit');
Route::put('/expenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'update'])->whereNumber('expense')->name('expenses.update');
Route::post('/expenses/{expense}/post', [\App\Http\Controllers\ExpenseController::class, 'post'])->whereNumber('expense')->name('expenses.post');
Route::get('/expenses/{expense}/print', [\App\Http\Controllers\ExpenseController::class, 'print'])->whereNumber('expense')->name('expenses.print');
Route::delete('/expenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'destroy'])->whereNumber('expense')->name('expenses.destroy');

// ==========================================
// 11. مراكز التكلفة (معطلة -> 404)
// ==========================================
Route::get('/cost-centers', fn () => abort(404));

// ==========================================
// 12. صرف بضاعة على مراكز التكلفة (معطلة -> 404)
// ==========================================
Route::get('/cost-centers/stock-issue', fn () => abort(404));
Route::get('/cost-centers/stock-issue/list', fn () => abort(404));
Route::get('/cost-centers/stock-issue/create', fn () => abort(404));
Route::get('/cost-centers/stock-issue/account-linking', fn () => abort(404));

// ==========================================
// 13. الحسابات
// ==========================================
Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
Route::post('/accounts/{account}/toggle-active', [AccountController::class, 'toggleActive'])->name('accounts.toggle_active');
Route::get('/accounts/list', [AccountController::class, 'index'])->name('accounts.list');
Route::get('/accounts/budget', [\App\Http\Controllers\BudgetController::class, 'index'])->name('accounts.budget');
Route::get('/accounts/trial-balance', [\App\Http\Controllers\FinancialReportController::class, 'trialBalance'])->name('accounts.trial_balance');
Route::get('/accounts/cash-flow', [\App\Http\Controllers\FinancialReportController::class, 'cashFlow'])->name('accounts.cash_flow');
Route::get('/accounts/collected-invoices', [AccountController::class, 'collectedInvoices'])->name('accounts.collected_invoices');

// ==========================================
// 14. المحاسبة
// ==========================================
Route::get('/accounting', [\App\Http\Controllers\AccountingOverviewController::class, 'index'])->name('accounting');

Route::get('/accounting/journals', [\App\Http\Controllers\JournalEntryController::class, 'index'])->name('accounting.journals');
Route::get('/journal', [\App\Http\Controllers\JournalEntryController::class, 'index'])->name('journal');

Route::get('/accounting/opening-balances', [\App\Http\Controllers\JournalEntryController::class, 'openingBalances'])->name('accounting.opening_balances');
Route::get('/accounting/opening-balances/create', [\App\Http\Controllers\JournalEntryController::class, 'createOpening'])->name('accounting.opening_balances.create');

Route::get('/accounting/journals/create', [\App\Http\Controllers\JournalEntryController::class, 'create'])->name('accounting.journals.create');
Route::post('/accounting/journals', [\App\Http\Controllers\JournalEntryController::class, 'store'])->name('accounting.journals.store');
Route::get('/accounting/journals/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'show'])->whereNumber('journalEntry')->name('accounting.journals.show');
Route::get('/accounting/journals/{journalEntry}/print', [\App\Http\Controllers\JournalEntryController::class, 'print'])->whereNumber('journalEntry')->name('accounting.journals.print');
Route::get('/accounting/journals/{journalEntry}/edit', [\App\Http\Controllers\JournalEntryController::class, 'edit'])->whereNumber('journalEntry')->name('accounting.journals.edit');
Route::put('/accounting/journals/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'update'])->whereNumber('journalEntry')->name('accounting.journals.update');
Route::post('/accounting/journals/{journalEntry}/post', [\App\Http\Controllers\JournalEntryController::class, 'post'])->whereNumber('journalEntry')->name('accounting.journals.post');
Route::post('/accounting/journals/{journalEntry}/reverse', [\App\Http\Controllers\JournalEntryController::class, 'reverse'])->whereNumber('journalEntry')->name('accounting.journals.reverse');
Route::delete('/accounting/journals/{journalEntry}', [\App\Http\Controllers\JournalEntryController::class, 'destroy'])->whereNumber('journalEntry')->name('accounting.journals.destroy');

Route::get('/accounting/settings', [\App\Http\Controllers\AccountingSettingsController::class, 'index'])->name('accounting.settings');
Route::post('/accounting/settings', [\App\Http\Controllers\AccountingSettingsController::class, 'update'])->name('accounting.settings.update');

Route::get('/accounting/operations', [\App\Http\Controllers\OperationalAccountingController::class, 'index'])->name('accounting.operations');
Route::post('/accounting/operations/post', [\App\Http\Controllers\OperationalAccountingController::class, 'post'])->name('accounting.operations.post');

Route::get('/accounting/reports', [\App\Http\Controllers\FinancialReportController::class, 'index'])->name('accounting.reports');
Route::get('/accounting/reports/ledger', [\App\Http\Controllers\FinancialReportController::class, 'ledger'])->name('accounting.ledger');
Route::get('/accounting/reports/trial-balance', [\App\Http\Controllers\FinancialReportController::class, 'trialBalance'])->name('accounting.trial_balance');
Route::get('/accounting/reports/income-statement', [\App\Http\Controllers\FinancialReportController::class, 'incomeStatement'])->name('accounting.income_statement');
Route::get('/accounting/reports/balance-sheet', [\App\Http\Controllers\FinancialReportController::class, 'balanceSheet'])->name('accounting.balance_sheet');
Route::get('/accounting/reports/cash-flow', [\App\Http\Controllers\FinancialReportController::class, 'cashFlow'])->name('accounting.cash_flow');
Route::get('/accounting/reports/builder', [\App\Http\Controllers\FinancialReportController::class, 'builder'])->name('accounting.reports.builder');
Route::post('/accounting/reports/builder', [\App\Http\Controllers\FinancialReportController::class, 'saveBuilder'])->name('accounting.reports.builder.save');

Route::get('/accounting/budgets', [\App\Http\Controllers\BudgetController::class, 'index'])->name('accounting.budgets');
Route::get('/accounting/budgets/create', [\App\Http\Controllers\BudgetController::class, 'create'])->name('accounting.budgets.create');
Route::post('/accounting/budgets', [\App\Http\Controllers\BudgetController::class, 'store'])->name('accounting.budgets.store');
Route::get('/accounting/budgets/{budget}', [\App\Http\Controllers\BudgetController::class, 'show'])->whereNumber('budget')->name('accounting.budgets.show');
Route::get('/accounting/budgets/{budget}/edit', [\App\Http\Controllers\BudgetController::class, 'edit'])->whereNumber('budget')->name('accounting.budgets.edit');
Route::put('/accounting/budgets/{budget}', [\App\Http\Controllers\BudgetController::class, 'update'])->whereNumber('budget')->name('accounting.budgets.update');
Route::post('/accounting/budgets/{budget}/approve', [\App\Http\Controllers\BudgetController::class, 'approve'])->whereNumber('budget')->name('accounting.budgets.approve');
Route::delete('/accounting/budgets/{budget}', [\App\Http\Controllers\BudgetController::class, 'destroy'])->whereNumber('budget')->name('accounting.budgets.destroy');

Route::get('/accounting/closing', [\App\Http\Controllers\FiscalClosingController::class, 'index'])->name('accounting.closing');
Route::post('/accounting/closing/years/{fiscalYear}/generate-periods', [\App\Http\Controllers\FiscalClosingController::class, 'generatePeriods'])->whereNumber('fiscalYear')->name('accounting.closing.generate_periods');
Route::post('/accounting/closing/periods/{fiscalPeriod}/close', [\App\Http\Controllers\FiscalClosingController::class, 'closePeriod'])->whereNumber('fiscalPeriod')->name('accounting.closing.close_period');
Route::post('/accounting/closing/periods/{fiscalPeriod}/reopen', [\App\Http\Controllers\FiscalClosingController::class, 'reopenPeriod'])->whereNumber('fiscalPeriod')->name('accounting.closing.reopen_period');
Route::post('/accounting/closing/years/{fiscalYear}/close', [\App\Http\Controllers\FiscalClosingController::class, 'closeYear'])->whereNumber('fiscalYear')->name('accounting.closing.close_year');

// ==========================================
// 15. الزكاة
// ==========================================
Route::get('/tax-zakat', [\App\Http\Controllers\ZakatController::class, 'index'])->name('zakat');
Route::post('/tax-zakat/sales/{saleOrder}/sync', [\App\Http\Controllers\ZakatController::class, 'syncInvoice'])->whereNumber('saleOrder')->name('zakat.sales.sync');
Route::post('/tax-zakat/sales/bulk-sync', [\App\Http\Controllers\ZakatController::class, 'bulkSyncInvoices'])->name('zakat.sales.bulk_sync');
Route::post('/tax-zakat/returns/{saleReturn}/sync', [\App\Http\Controllers\ZakatController::class, 'syncReturn'])->whereNumber('saleReturn')->name('zakat.returns.sync');
Route::post('/tax-zakat/documents/{zatcaDocument}/reconcile', [\App\Http\Controllers\ZakatController::class, 'reconcileUncertain'])->whereNumber('zatcaDocument')->name('zakat.documents.reconcile');
Route::get('/tax-zakat/documents/{zatcaDocument}/xml/{type}', [\App\Http\Controllers\ZakatController::class, 'downloadDocumentXml'])->whereNumber('zatcaDocument')->name('zakat.documents.xml');
Route::post('/tax-zakat/settings/compliance', [\App\Http\Controllers\ZakatController::class, 'updateCompliance'])->name('zakat.settings.compliance');
Route::post('/tax-zakat/settings/auto-sync', [\App\Http\Controllers\ZakatController::class, 'updateAutoSync'])->name('zakat.settings.auto_sync');
Route::post('/tax-zakat/simulation/cancel', [\App\Http\Controllers\ZakatController::class, 'cancelSimulationSync'])->name('zakat.simulation.cancel');
Route::post('/tax-zakat/onboarding/{branch}', [\App\Http\Controllers\ZakatController::class, 'submitOnboarding'])->whereNumber('branch')->name('zakat.onboarding.submit');

// ==========================================
// 16. التقارير
// ==========================================
Route::get('/reports', [\App\Http\Controllers\ReportsController::class, 'index'])->name('reports');
Route::get('/reports/profit-loss', [\App\Http\Controllers\ReportsController::class, 'profitLoss'])->name('reports.profit_loss');
Route::get('/reports/customer-profitability', [\App\Http\Controllers\ReportsController::class, 'customerProfitability'])->name('reports.customer_profitability');
Route::get('/reports/taxes', [\App\Http\Controllers\ReportsController::class, 'taxes'])->name('reports.taxes');
Route::get('/reports/suppliers-customers', [\App\Http\Controllers\ReportsController::class, 'suppliersCustomers'])->name('reports.suppliers_customers');
Route::get('/reports/customer-groups', [\App\Http\Controllers\ReportsController::class, 'customerGroups'])->name('reports.customer_groups');
Route::get('/reports/stock', [\App\Http\Controllers\InventoryAnalyticsReportController::class, 'stock'])->name('reports.stock');
Route::get('/reports/serial-tracking', [\App\Http\Controllers\InventoryAnalyticsReportController::class, 'serialTracking'])->name('reports.serial_tracking');
Route::get('/reports/serials-profit', [\App\Http\Controllers\ReportsController::class, 'serialsProfit'])->name('reports.serials_profit');
Route::get('/reports/damaged-stock', [\App\Http\Controllers\InventoryAnalyticsReportController::class, 'damagedStock'])->name('reports.damaged_stock');
Route::get('/reports/damaged-stock/{damagedStock}', [\App\Http\Controllers\ReportsController::class, 'damagedStockDetails'])->name('reports.damaged_stock.details');
Route::get('/reports/trending-products', [\App\Http\Controllers\InventoryAnalyticsReportController::class, 'trendingProducts'])->name('reports.trending_products');
Route::get('/reports/expenses', [\App\Http\Controllers\ReportsController::class, 'expenses'])->name('reports.expenses');
Route::get('/reports/shift-register', [\App\Http\Controllers\ReportsController::class, 'shiftRegister'])->name('reports.shift_register');
Route::get('/reports/shift-register/{session}', [\App\Http\Controllers\ReportsController::class, 'shiftRegisterDetails'])->name('reports.shift_register.details');
Route::get('/reports/delegates', [\App\Http\Controllers\ReportsController::class, 'salesRepresentative'])->name('reports.delegates');
Route::get('/reports/sales-representative', [\App\Http\Controllers\ReportsController::class, 'salesRepresentative'])->name('reports.sales_representative');
Route::get('/reports/sales-summary', [\App\Http\Controllers\ReportsController::class, 'salesSummary'])->name('reports.sales_summary');
Route::get('/reports/net-sales-returns', [\App\Http\Controllers\ReportsController::class, 'netSalesReturns'])->name('reports.net_sales_returns');
Route::get('/reports/customers-net-sales', [\App\Http\Controllers\ReportsController::class, 'customersNetSales'])->name('reports.customers_net_sales');
Route::get('/reports/price-list', [\App\Http\Controllers\ReportsController::class, 'priceList'])->name('reports.price_list');
Route::patch('/reports/price-list/{product}', [\App\Http\Controllers\ReportsController::class, 'updateProductPrice'])->name('reports.price_list.update');
Route::get('/reports/activity-log', [\App\Http\Controllers\ReportsController::class, 'activityLog'])->name('reports.activity_log');

// ==========================================
// 17. المقاولات (معطلة -> 404)
// ==========================================
Route::get('/contracting', fn () => abort(404));

// ==========================================
// 18. نماذج الإشعارات ومركز الإشعارات
// ==========================================
Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [\App\Http\Controllers\NotificationCenterController::class, 'index'])->name('index');
    Route::get('/overview', [\App\Http\Controllers\NotificationCenterController::class, 'overview'])->name('overview');
    Route::get('/settings', [\App\Http\Controllers\NotificationCenterController::class, 'settings'])->name('settings');
    Route::get('/feed', [\App\Http\Controllers\NotificationCenterController::class, 'feed'])->name('feed');
    Route::post('/read-all', [\App\Http\Controllers\NotificationCenterController::class, 'markAllAsRead'])->name('read-all');
    Route::post('/{id}/read', [\App\Http\Controllers\NotificationCenterController::class, 'markAsRead'])->name('read');
    Route::put('/preferences', [\App\Http\Controllers\NotificationCenterController::class, 'updatePreferences'])->name('preferences.update');
});

Route::prefix('email-reports')->name('email_reports.')->group(function () {
    Route::get('/', [\App\Http\Controllers\EmailReportController::class, 'index'])->name('index');
    Route::get('/scheduled', [\App\Http\Controllers\EmailReportController::class, 'scheduled'])->name('scheduled');
    Route::get('/create', [\App\Http\Controllers\EmailReportController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\EmailReportController::class, 'store'])->name('store');
    Route::get('/logs', [\App\Http\Controllers\EmailReportController::class, 'logs'])->name('logs');
    Route::get('/logs/{logId}/download', [\App\Http\Controllers\EmailReportController::class, 'downloadLog'])->whereNumber('logId')->name('logs.download');
    Route::post('/logs/{logId}/retry', [\App\Http\Controllers\EmailReportController::class, 'retryLog'])->name('logs.retry');
    Route::get('/{id}/edit', [\App\Http\Controllers\EmailReportController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::put('/{id}', [\App\Http\Controllers\EmailReportController::class, 'update'])->whereNumber('id')->name('update');
    Route::patch('/{id}/toggle', [\App\Http\Controllers\EmailReportController::class, 'toggle'])->whereNumber('id')->name('toggle');
    Route::post('/{id}/send-now', [\App\Http\Controllers\EmailReportController::class, 'sendNow'])->whereNumber('id')->name('send_now');
    Route::delete('/{id}', [\App\Http\Controllers\EmailReportController::class, 'destroy'])->whereNumber('id')->name('destroy');
    Route::get('/{id}', [\App\Http\Controllers\EmailReportController::class, 'show'])->whereNumber('id')->name('show');
});

Route::prefix('notifications/templates')->name('notifications.templates.')->group(function () {
    Route::get('/', [\App\Http\Controllers\NotificationTemplateController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\NotificationTemplateController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\NotificationTemplateController::class, 'store'])->name('store');
    Route::post('/preview', [\App\Http\Controllers\NotificationTemplateController::class, 'preview'])->name('preview');
    Route::get('/{template}/edit', [\App\Http\Controllers\NotificationTemplateController::class, 'edit'])->name('edit');
    Route::get('/{template}', [\App\Http\Controllers\NotificationTemplateController::class, 'show'])->name('show');
    Route::put('/{template}', [\App\Http\Controllers\NotificationTemplateController::class, 'update'])->name('update');
    Route::post('/{template}/toggle-active', [\App\Http\Controllers\NotificationTemplateController::class, 'toggleActive'])->name('toggle-active');
    Route::post('/{template}/duplicate', [\App\Http\Controllers\NotificationTemplateController::class, 'duplicate'])->name('duplicate');
    Route::delete('/{template}', [\App\Http\Controllers\NotificationTemplateController::class, 'destroy'])->name('destroy');
});

// ==========================================
// 19. إعدادات
// ==========================================
Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'business'])->name('settings');
Route::get('/settings/business', [\App\Http\Controllers\SettingsController::class, 'business'])->name('settings.business');
Route::post('/settings/business', [\App\Http\Controllers\SettingsController::class, 'updateBusiness'])->name('settings.business.update');
Route::put('/settings/business/group/{group}', [\App\Http\Controllers\SettingsController::class, 'updateSettingsGroup'])->name('settings.business.group.update');
Route::post('/settings/business/test-email', [\App\Http\Controllers\SettingsController::class, 'testEmailConnection'])->name('settings.business.test_email');

Route::get('/settings/branches', [\App\Http\Controllers\SettingsController::class, 'branches'])->name('settings.branches');
Route::post('/settings/branches', [\App\Http\Controllers\SettingsController::class, 'storeBranch'])->name('settings.branches.store');
Route::put('/settings/branches/{branch}', [\App\Http\Controllers\SettingsController::class, 'updateBranch'])->whereNumber('branch')->name('settings.branches.update');
Route::patch('/settings/branches/{branch}/toggle-active', [\App\Http\Controllers\SettingsController::class, 'toggleBranchActive'])->whereNumber('branch')->name('settings.branches.toggle');
Route::get('/settings/branches/{branch}/invoice-settings', [\App\Http\Controllers\SettingsController::class, 'branchInvoiceSettings'])->whereNumber('branch')->name('settings.branches.invoice_settings');
Route::put('/settings/branches/{branch}/invoice-settings', [\App\Http\Controllers\SettingsController::class, 'updateBranchInvoiceSettings'])->whereNumber('branch')->name('settings.branches.invoice_settings.update');

Route::get('/settings/invoices', [\App\Http\Controllers\SettingsController::class, 'invoices'])->name('settings.invoices');
Route::post('/settings/invoices', [\App\Http\Controllers\SettingsController::class, 'storeInvoiceSequence'])->name('settings.invoices.store');
Route::put('/settings/invoices/{sequence}', [\App\Http\Controllers\SettingsController::class, 'updateInvoiceSequence'])->whereNumber('sequence')->name('settings.invoices.update');
Route::delete('/settings/invoices/{sequence}', [\App\Http\Controllers\SettingsController::class, 'destroyInvoiceSequence'])->whereNumber('sequence')->name('settings.invoices.destroy');

Route::get('/settings/shipping-companies', [\App\Http\Controllers\SettingsController::class, 'shippingCompanies'])->name('settings.shipping_companies');
Route::post('/settings/shipping-companies', [\App\Http\Controllers\SettingsController::class, 'storeShippingCompany'])->name('settings.shipping_companies.store');

Route::get('/settings/currencies', fn () => $renderModule('العملات وأسعار الصرف', '/settings/currencies', 'إعدادات', 'settings_currencies'));
Route::get('/settings/barcodes', [\App\Http\Controllers\SettingsController::class, 'barcodes'])->name('settings.barcodes');
Route::post('/settings/barcodes', [\App\Http\Controllers\SettingsController::class, 'storeBarcode'])->name('settings.barcodes.store');
Route::put('/settings/barcodes/{barcode}', [\App\Http\Controllers\SettingsController::class, 'updateBarcode'])->whereNumber('barcode')->name('settings.barcodes.update');
Route::delete('/settings/barcodes/{barcode}', [\App\Http\Controllers\SettingsController::class, 'destroyBarcode'])->whereNumber('barcode')->name('settings.barcodes.destroy');

Route::get('/settings/receipt-printers', [\App\Http\Controllers\SettingsController::class, 'receiptPrinters'])->name('settings.receipt_printers');
Route::post('/settings/receipt-printers', [\App\Http\Controllers\SettingsController::class, 'storeReceiptPrinter'])->name('settings.receipt_printers.store');
Route::put('/settings/receipt-printers/{printer}', [\App\Http\Controllers\SettingsController::class, 'updateReceiptPrinter'])->whereNumber('printer')->name('settings.receipt_printers.update');
Route::delete('/settings/receipt-printers/{printer}', [\App\Http\Controllers\SettingsController::class, 'destroyReceiptPrinter'])->whereNumber('printer')->name('settings.receipt_printers.destroy');

Route::post('/settings/invoice-layouts', [\App\Http\Controllers\SettingsController::class, 'storeInvoiceLayout'])->name('settings.invoice_layouts.store');
Route::put('/settings/invoice-layouts/{layout}', [\App\Http\Controllers\SettingsController::class, 'updateInvoiceLayout'])->whereNumber('layout')->name('settings.invoice_layouts.update');
Route::delete('/settings/invoice-layouts/{layout}', [\App\Http\Controllers\SettingsController::class, 'destroyInvoiceLayout'])->whereNumber('layout')->name('settings.invoice_layouts.destroy');

Route::post('/settings/tax-groups', [\App\Http\Controllers\SettingsController::class, 'storeTaxGroup'])->name('settings.tax_groups.store');
Route::delete('/settings/tax-groups/{taxGroup}', [\App\Http\Controllers\SettingsController::class, 'destroyTaxGroup'])->whereNumber('taxGroup')->name('settings.tax_groups.destroy');

Route::get('/settings/tax-rates', [\App\Http\Controllers\SettingsController::class, 'taxRates'])->name('settings.tax_rates');
Route::post('/settings/tax-rates', [\App\Http\Controllers\SettingsController::class, 'storeTaxRate'])->name('settings.tax_rates.store');

Route::get('/settings/backups', [\App\Http\Controllers\SystemBackupController::class, 'index'])->name('settings.backups.index');
Route::post('/settings/backups', [\App\Http\Controllers\SystemBackupController::class, 'store'])->name('settings.backups.store');
Route::get('/settings/backups/{filename}/download', [\App\Http\Controllers\SystemBackupController::class, 'download'])->name('settings.backups.download');
Route::post('/settings/backups/{filename}/restore', [\App\Http\Controllers\SystemBackupController::class, 'restore'])->name('settings.backups.restore');
Route::delete('/settings/backups/{filename}', [\App\Http\Controllers\SystemBackupController::class, 'destroy'])->name('settings.backups.destroy');

Route::get('/settings/subscription', fn () => abort(404)); // بند اشتراك معطل

// ==========================================
// 20. الحسابات العامة
// ==========================================
Route::get('/general-ledger', [\App\Http\Controllers\GeneralLedgerController::class, 'index'])->name('general_accounts');

// إدارة الخزائن والحسابات البنكية
Route::get('/general-ledger/treasuries', [\App\Http\Controllers\TreasuryController::class, 'index'])->name('general_accounts.treasuries.index');
Route::post('/general-ledger/treasuries', [\App\Http\Controllers\TreasuryController::class, 'store'])->name('general_accounts.treasuries.store');
Route::put('/general-ledger/treasuries/{treasury}', [\App\Http\Controllers\TreasuryController::class, 'update'])->name('general_accounts.treasuries.update');
Route::post('/general-ledger/treasuries/{treasury}/toggle-active', [\App\Http\Controllers\TreasuryController::class, 'toggleActive'])->name('general_accounts.treasuries.toggle_active');
Route::delete('/general-ledger/treasuries/{treasury}', [\App\Http\Controllers\TreasuryController::class, 'destroy'])->name('general_accounts.treasuries.destroy');

Route::get('/general-ledger/bank-accounts', [\App\Http\Controllers\BankAccountController::class, 'index'])->name('general_accounts.bank_accounts.index');
Route::post('/general-ledger/bank-accounts', [\App\Http\Controllers\BankAccountController::class, 'store'])->name('general_accounts.bank_accounts.store');
Route::put('/general-ledger/bank-accounts/{bankAccount}', [\App\Http\Controllers\BankAccountController::class, 'update'])->name('general_accounts.bank_accounts.update');
Route::post('/general-ledger/bank-accounts/{bankAccount}/toggle-active', [\App\Http\Controllers\BankAccountController::class, 'toggleActive'])->name('general_accounts.bank_accounts.toggle_active');
Route::delete('/general-ledger/bank-accounts/{bankAccount}', [\App\Http\Controllers\BankAccountController::class, 'destroy'])->name('general_accounts.bank_accounts.destroy');
Route::get('/general-ledger/checks/report', [\App\Http\Controllers\CheckController::class, 'report'])->name('general_accounts_checks_report');
Route::get('/general-ledger/checks/issued/create', [\App\Http\Controllers\CheckController::class, 'createIssued'])->name('general_accounts_issued_check_create');
Route::get('/general-ledger/checks/received/create', [\App\Http\Controllers\CheckController::class, 'createReceived'])->name('general_accounts_received_check_create');
Route::post('/general-ledger/checks', [\App\Http\Controllers\CheckController::class, 'store'])->name('general_accounts.checks.store');
Route::get('/general-ledger/checks/transactions', [\App\Http\Controllers\CheckController::class, 'transactions'])->name('general_accounts_checks_transactions');
Route::get('/general-ledger/checks/transactions-report', [\App\Http\Controllers\CheckController::class, 'transactionsReport'])->name('general_accounts_checks_transactions_report');
Route::post('/general-ledger/checks/{check}/actions', [\App\Http\Controllers\CheckController::class, 'executeAction'])->whereNumber('check')->name('general_accounts.checks.execute_action');
Route::post('/general-ledger/checks/transactions/{transaction}/revert', [\App\Http\Controllers\CheckController::class, 'revertTransaction'])->whereNumber('transaction')->name('general_accounts.checks.revert_transaction');
Route::put('/general-ledger/checks/transactions/{transaction}', [\App\Http\Controllers\CheckController::class, 'editTransaction'])->whereNumber('transaction')->name('general_accounts.checks.edit_transaction');
Route::get('/general-ledger/checks/{check}', [\App\Http\Controllers\CheckController::class, 'show'])->whereNumber('check')->name('general_accounts.checks.show');
Route::get('/general-ledger/checks/{check}/print', [\App\Http\Controllers\CheckController::class, 'print'])->whereNumber('check')->name('general_accounts.checks.print');
Route::get('/general-ledger/vouchers', [\App\Http\Controllers\VoucherController::class, 'index'])->name('general_accounts_vouchers');
Route::get('/general-ledger/vouchers/payment/create', [\App\Http\Controllers\VoucherController::class, 'createPayment'])->name('general_accounts_payment_voucher_create');
Route::get('/general-ledger/vouchers/receipt/create', [\App\Http\Controllers\VoucherController::class, 'createReceipt'])->name('general_accounts_receipt_voucher_create');
Route::post('/general-ledger/vouchers', [\App\Http\Controllers\VoucherController::class, 'store'])->name('general_accounts.vouchers.store');
Route::get('/general-ledger/vouchers/{voucher}', [\App\Http\Controllers\VoucherController::class, 'show'])->whereNumber('voucher')->name('general_accounts.vouchers.show');
Route::get('/general-ledger/vouchers/{voucher}/edit', [\App\Http\Controllers\VoucherController::class, 'edit'])->whereNumber('voucher')->name('general_accounts.vouchers.edit');
Route::put('/general-ledger/vouchers/{voucher}', [\App\Http\Controllers\VoucherController::class, 'update'])->whereNumber('voucher')->name('general_accounts.vouchers.update');
Route::post('/general-ledger/vouchers/{voucher}/post', [\App\Http\Controllers\VoucherController::class, 'post'])->whereNumber('voucher')->name('general_accounts.vouchers.post');
Route::post('/general-ledger/vouchers/{voucher}/cancel', [\App\Http\Controllers\VoucherController::class, 'cancel'])->whereNumber('voucher')->name('general_accounts.vouchers.cancel');
Route::delete('/general-ledger/vouchers/{voucher}', [\App\Http\Controllers\VoucherController::class, 'destroy'])->whereNumber('voucher')->name('general_accounts.vouchers.destroy');
Route::get('/general-ledger/vouchers/{voucher}/print', [\App\Http\Controllers\VoucherController::class, 'print'])->whereNumber('voucher')->name('general_accounts.vouchers.print');
Route::get('/general-ledger/treasury/statement', [\App\Http\Controllers\FinancialStatementController::class, 'treasuryStatement'])->name('general_accounts_treasury_statement');
Route::get('/general-ledger/bank-transfers', [\App\Http\Controllers\BankTransferController::class, 'index'])->name('general_accounts_bank_transfers');
Route::get('/general-ledger/bank-transfers/transfer/create', [\App\Http\Controllers\BankTransferController::class, 'createTransfer'])->name('general_accounts.bank_transfers.create');
Route::get('/general-ledger/bank-transfers/deposit/create', [\App\Http\Controllers\BankTransferController::class, 'createDeposit'])->name('general_accounts_bank_deposit_create');
Route::get('/general-ledger/bank-transfers/withdrawal/create', [\App\Http\Controllers\BankTransferController::class, 'createWithdrawal'])->name('general_accounts_bank_withdrawal_create');
Route::post('/general-ledger/bank-transfers', [\App\Http\Controllers\BankTransferController::class, 'store'])->name('general_accounts.bank_transfers.store');
Route::get('/general-ledger/bank-transfers/{bankTransfer}', [\App\Http\Controllers\BankTransferController::class, 'show'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.show');
Route::get('/general-ledger/bank-transfers/{bankTransfer}/edit', [\App\Http\Controllers\BankTransferController::class, 'edit'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.edit');
Route::put('/general-ledger/bank-transfers/{bankTransfer}', [\App\Http\Controllers\BankTransferController::class, 'update'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.update');
Route::post('/general-ledger/bank-transfers/{bankTransfer}/post', [\App\Http\Controllers\BankTransferController::class, 'post'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.post');
Route::post('/general-ledger/bank-transfers/{bankTransfer}/cancel', [\App\Http\Controllers\BankTransferController::class, 'cancel'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.cancel');
Route::delete('/general-ledger/bank-transfers/{bankTransfer}', [\App\Http\Controllers\BankTransferController::class, 'destroy'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.destroy');
Route::get('/general-ledger/bank-transfers/{bankTransfer}/print', [\App\Http\Controllers\BankTransferController::class, 'print'])->whereNumber('bankTransfer')->name('general_accounts.bank_transfers.print');
Route::get('/general-ledger/bank/statement', [\App\Http\Controllers\FinancialStatementController::class, 'bankStatement'])->name('general_accounts_bank_statement');
Route::get('/general-ledger/reports', [\App\Http\Controllers\FinancialStatementController::class, 'reports'])->name('general_accounts.reports');

// ==========================================
// 21. Crm (معطلة -> 404)
// ==========================================
Route::get('/crm', fn () => abort(404));

// ==========================================
// 22. شئون العاملين (معطلة -> 404)
// ==========================================
Route::get('/hr', fn () => abort(404));

// ==========================================
// 23. أساسيات
// ==========================================
Route::get('/basics', fn () => $renderModule('أساسيات', '/basics', 'أساسيات', 'basics'))->name('basics');
});
