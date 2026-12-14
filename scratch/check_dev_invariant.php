<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$js = app(App\Services\JournalService::class);
$invAcc = App\Models\Account::where('code', '1140')->first();
$glInv = $invAcc ? $js->accountBalance($invAcc) : null;
$stockVal = (float) App\Models\StockBalance::all()->sum(fn($b) => round((float)$b->quantity * (float)$b->avg_cost, 4));
$tb = $js->trialBalance();
$tbDebit = round(collect($tb)->sum('debit'), 4);
$tbCredit = round(collect($tb)->sum('credit'), 4);

echo json_encode([
    'db' => config('database.connections.mysql.database'),
    'journal_entries_count' => App\Models\JournalEntry::count(),
    'journal_entries_null_subtype' => App\Models\JournalEntry::whereNull('entry_subtype')->count(),
    'sale_orders_count' => App\Models\SaleOrder::count(),
    'purchase_orders_count' => App\Models\PurchaseOrder::count(),
    'account_1140_exists' => (bool)$invAcc,
    'gl_inventory_1140' => $glInv,
    'stock_balance_value' => round($stockVal, 4),
    'inventory_diff' => $glInv !== null ? round($stockVal - $glInv, 4) : null,
    'trial_balance_debit' => $tbDebit,
    'trial_balance_credit' => $tbCredit,
    'trial_balance_diff' => round($tbDebit - $tbCredit, 4),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
