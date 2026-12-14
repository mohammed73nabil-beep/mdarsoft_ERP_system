<?php

namespace Database\Seeders\Demo;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Warranty;
use Illuminate\Database\Seeder;

class DemoProductsSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::first() ?? Unit::create(['name' => 'حبة / قطعة', 'allow_decimal' => false]);
        $warranty = Warranty::first();
        $tax = Tax::first();

        $brands = collect(['Apple', 'Samsung', 'Anker', 'Xiaomi', 'Belkin'])->map(function ($name) {
            return Brand::firstOrCreate(['name' => $name]);
        });

        $categories = collect([
            'الهواتف الذكية',
            'الأجهزة اللوحية',
            'الشواحن',
            'السماعات',
            'الكابلات',
            'حافظات الهواتف',
            'واقيات الشاشة',
            'الساعات الذكية',
            'قطع الغيار',
        ])->map(function ($name) {
            return ProductCategory::firstOrCreate(['name' => $name]);
        });

        for ($i = 1; $i <= 40; $i++) {
            $category = $categories[($i - 1) % $categories->count()];
            $brand = $brands[($i - 1) % $brands->count()];
            $isSerial = $i <= 12; // أول 12 صنفاً تتبع السيريال/IMEI
            $cost = $isSerial ? (1200 + ($i * 150)) : (25 + ($i * 10));
            $sell = round($cost * 1.25, 2);

            Product::firstOrCreate(
                ['sku' => sprintf('DEMO-SKU-%03d', $i)],
                [
                    'type'              => 'single',
                    'name'              => "{$category->name} - {$brand->name} موديل {$i}",
                    'barcode'           => sprintf('628000000%04d', $i),
                    'barcode_type'      => 'C128',
                    'category_id'       => $category->id,
                    'brand_id'          => $brand->id,
                    'unit_id'           => $unit->id,
                    'warranty_id'       => $isSerial ? $warranty?->id : null,
                    'tracking_type'     => $isSerial ? 'serial' : 'none',
                    'cost_price'        => $cost,
                    'selling_price'     => $sell,
                    'min_selling_price' => round($cost * 1.1, 2),
                    'reorder_level'     => $isSerial ? 3 : 10,
                    'tax_id'            => $tax?->id,
                    'is_active'         => true,
                ]
            );
        }
    }
}
