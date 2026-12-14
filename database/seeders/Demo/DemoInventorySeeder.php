<?php

namespace Database\Seeders\Demo;

use App\Models\Branch;
use App\Models\FiscalYear;
use App\Models\OpeningStock;
use App\Models\OpeningStockLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Warehouse;
use App\Services\OpeningStockService;
use Illuminate\Database\Seeder;

class DemoInventorySeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::where('code', 'ELITE-MAIN')->first() ?? Branch::first();
        $warehouse = Warehouse::where('code', 'WH-ELITE-MAIN')->first() ?? Warehouse::first();
        $fy = FiscalYear::where('status', 'open')->first();

        if (! $branch || ! $warehouse || ! $fy) {
            return;
        }

        // تجنب تكرار الأرصدة الافتتاحية إذا كانت قد أُنشئت مسبقاً
        if (OpeningStock::where('notes', 'رصيد افتتاحي تجريبي لبيئة Demo')->exists()) {
            return;
        }

        $adminId = \App\Models\User::where('email', 'demo.admin@elite-tech.local')->value('id') ?? \App\Models\User::value('id') ?? 1;

        $openingStock = OpeningStock::create([
            'branch_id'      => $branch->id,
            'fiscal_year_id' => $fy->id,
            'date'           => now()->toDateString(),
            'status'         => 'draft',
            'created_by'     => $adminId,
            'notes'          => 'رصيد افتتاحي تجريبي لبيئة Demo',
        ]);

        $products = Product::where('sku', 'like', 'DEMO-SKU-%')->get();
        $serialCounter = 1;

        foreach ($products as $product) {
            if ($product->tracking_type === 'serial') {
                for ($s = 1; $s <= 2; $s++) {
                    $imei = sprintf('3590000000%05d', $serialCounter++);
                    $serial = ProductSerial::firstOrCreate(
                        ['imei1' => $imei],
                        [
                            'product_id'   => $product->id,
                            'warehouse_id' => $warehouse->id,
                            'serial_number' => "SN-{$imei}",
                            'cost_price'   => $product->cost_price,
                            'status'       => 'in_stock',
                        ]
                    );

                    OpeningStockLine::create([
                        'opening_stock_id' => $openingStock->id,
                        'product_id'       => $product->id,
                        'warehouse_id'     => $warehouse->id,
                        'serial_id'        => $serial->id,
                        'quantity'         => 1,
                        'unit_cost'        => $product->cost_price,
                    ]);
                }
            } else {
                OpeningStockLine::create([
                    'opening_stock_id' => $openingStock->id,
                    'product_id'       => $product->id,
                    'warehouse_id'     => $warehouse->id,
                    'quantity'         => 20,
                    'unit_cost'        => $product->cost_price,
                ]);
            }
        }

        app(OpeningStockService::class)->post($openingStock);
    }
}
