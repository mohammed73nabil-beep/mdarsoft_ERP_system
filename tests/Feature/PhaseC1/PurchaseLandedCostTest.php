<?php

namespace Tests\Feature\PhaseC1;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات ADR-30:
 * توزيع الشحن والخصم العام على تكلفة الأصناف المخزنية (landed_unit_cost)
 * 1. شحن فقط
 * 2. خصم عام فقط
 * 3. الاثنان معاً (شحن + خصم عام) مع ترحيل فرق الكسر للسطر الأخير (ADR-26)
 * 4. منتج بسيريال (تكلفة السيريال تأخذ landed_unit_cost)
 * 5. متوسط مرجح (avg_cost) بعد شراءين
 * 6. مرتجع بالتكلفة الموزعة (landed_unit_cost)
 * 7. حالات بلا شحن وبلا خصم لم تتغير (unit_cost مطابق)
 */
class PurchaseLandedCostTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $supplier;
    protected PurchaseService $purchaseService;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create();
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit = Unit::factory()->create();
        $this->supplier = Contact::factory()->supplier()->create();

        $this->actingAs($this->user);
        $this->purchaseService = app(PurchaseService::class);
        $this->stockService = app(StockService::class);
    }

    // ── 1. شحن فقط: يوزع على الأسطر ويزيد landed_unit_cost ───────
    public function test_shipping_only_allocated_to_lines(): void
    {
        $p1 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);
        $p2 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);

        // السطر 1: 10 حبات @ 100 = 1000 (نسبة 50%)
        // السطر 2: 10 حبات @ 100 = 1000 (نسبة 50%)
        // الشحن = 100 -> نصيب كل سطر 50 -> لكل حبة +5 -> landed_unit_cost = 105
        $order = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'shipping_charges' => 100,
            'lines' => [
                [
                    'product_id'   => $p1->id,
                    'quantity'     => 10,
                    'unit_cost'    => 100,
                    'total_amount' => 1000,
                ],
                [
                    'product_id'   => $p2->id,
                    'quantity'     => 10,
                    'unit_cost'    => 100,
                    'total_amount' => 1000,
                ],
            ],
        ]);

        $this->purchaseService->receive($order);

        $order->refresh();
        $line1 = $order->lines[0];
        $line2 = $order->lines[1];

        $this->assertEquals(105.00, (float) $line1->landed_unit_cost);
        $this->assertEquals(105.00, (float) $line2->landed_unit_cost);

        // المخزون تحرك بـ 105
        $movement1 = StockMovement::where('product_id', $p1->id)->where('type', 'purchase_in')->first();
        $this->assertEquals(105.00, (float) $movement1->unit_cost);

        $balance1 = StockBalance::where('product_id', $p1->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(105.00, (float) $balance1->avg_cost);
    }

    // ── 2. خصم عام فقط: يوزع على الأسطر ويخفض landed_unit_cost ───
    public function test_invoice_discount_only_allocated_to_lines(): void
    {
        $p1 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);

        // 10 حبات @ 200 = 2000
        // خصم الفاتورة = 200 -> netOverhead = -200 -> لكل حبة -20 -> landed_unit_cost = 180
        $order = $this->purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'discount_type'  => 'fixed',
            'discount_rate'  => 200,
            'lines' => [
                [
                    'product_id'   => $p1->id,
                    'quantity'     => 10,
                    'unit_cost'    => 200,
                    'total_amount' => 2000,
                ],
            ],
        ]);

        $this->purchaseService->receive($order);

        $line = $order->lines->first();
        $this->assertEquals(180.00, (float) $line->landed_unit_cost);

        $balance = StockBalance::where('product_id', $p1->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(180.00, (float) $balance->avg_cost);
    }

    // ── 3. شحن + خصم عام مع ترحيل فرق الكسر للسطر الأخير (ADR-26) ─
    public function test_combined_shipping_and_discount_with_rounding_carry(): void
    {
        $p1 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);
        $p2 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);
        $p3 = Product::factory()->create(['tracking_type' => 'none', 'unit_id' => $this->unit->id]);

        // 3 أسطر متساوية: كل سطر حبة واحدة بـ 100. المجموع = 300
        // الشحن = 10، خصم الفاتورة = 0. صافي الإضافات = 10.
        // 10 / 3 = 3.3333...
        // السطر 1: round(10 * 1/3) = 3.33 -> landed = 103.33
        // السطر 2: round(10 * 1/3) = 3.33 -> landed = 103.33
        // السطر 3 (الأخير ADR-26): 10 - (3.33 + 3.33) = 3.34 -> landed = 103.34
        $order = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'shipping_charges' => 10,
            'lines' => [
                ['product_id' => $p1->id, 'quantity' => 1, 'unit_cost' => 100, 'total_amount' => 100],
                ['product_id' => $p2->id, 'quantity' => 1, 'unit_cost' => 100, 'total_amount' => 100],
                ['product_id' => $p3->id, 'quantity' => 1, 'unit_cost' => 100, 'total_amount' => 100],
            ],
        ]);

        $this->purchaseService->receive($order);
        $order->refresh();

        $this->assertEquals(103.33, (float) $order->lines[0]->landed_unit_cost);
        $this->assertEquals(103.33, (float) $order->lines[1]->landed_unit_cost);
        $this->assertEquals(103.34, (float) $order->lines[2]->landed_unit_cost);
    }

    // ── 4. منتج بسيريال: تكلفة السيريال تأخذ landed_unit_cost ─────
    public function test_serial_product_cost_price_uses_landed_unit_cost(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'serial',
            'unit_id'       => $this->unit->id,
        ]);

        $serial = ProductSerial::create([
            'product_id'    => $product->id,
            'serial_number' => 'SN-LANDED-001',
            'status'        => 'in_stock', // أو حالة سابقة
            'warehouse_id'  => $this->warehouse->id,
        ]);

        // حبة واحدة بـ 1000 + شحن 50 = landed 1050
        $order = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'shipping_charges' => 50,
            'lines' => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 1,
                    'unit_cost'    => 1000,
                    'total_amount' => 1000,
                ],
            ],
        ]);

        $this->purchaseService->receive($order, [
            $order->lines->first()->id => ['serial_ids' => [$serial->id]],
        ]);

        $serial->refresh();
        $this->assertEquals(1050.00, (float) $serial->cost_price);

        $movement = StockMovement::where('serial_id', $serial->id)->where('type', 'purchase_in')->first();
        $this->assertEquals(1050.00, (float) $movement->unit_cost);
    }

    // ── 5. متوسط مرجح بعد شراءين (weighted average cost) ──────────
    public function test_weighted_average_cost_after_two_purchases_with_landed_cost(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        // الشراء الأول: 10 حبات @ 100 + شحن 100 -> landed = 110. (الإجمالي 1100، الكمية 10)
        $order1 = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'shipping_charges' => 100,
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 100, 'total_amount' => 1000],
            ],
        ]);
        $this->purchaseService->receive($order1);

        $balance = StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(110.00, (float) $balance->avg_cost);

        // الشراء الثاني: 10 حبات @ 200 مع خصم عام 200 -> landed = 180.
        // المخزون الحالي: 10 @ 110 = 1100
        // الإضافة: 10 @ 180 = 1800
        // المتوسط الجديد: (1100 + 1800) / 20 = 2900 / 20 = 145.00
        $order2 = $this->purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'discount_type'  => 'fixed',
            'discount_rate'  => 200,
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 200, 'total_amount' => 2000],
            ],
        ]);
        $this->purchaseService->receive($order2);

        $balance->refresh();
        $this->assertEquals(20, (int) $balance->quantity);
        $this->assertEquals(145.00, (float) $balance->avg_cost);
    }

    // ── 6. مرتجع بالتكلفة الموزعة (landed_unit_cost) ──────────────
    public function test_purchase_return_uses_landed_unit_cost(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        // شراء 10 حبات @ 100 + شحن 200 -> landed_unit_cost = 120
        $order = $this->purchaseService->create([
            'contact_id'       => $this->supplier->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'shipping_charges' => 200,
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 100, 'total_amount' => 1000],
            ],
        ]);
        $this->purchaseService->receive($order);

        $line = $order->lines->first();
        $this->assertEquals(120.00, (float) $line->landed_unit_cost);

        // إرجاع 3 حبات
        $return = $this->purchaseService->createReturn([
            'original_purchase_id' => $order->id,
            'contact_id'           => $this->supplier->id,
            'branch_id'            => $this->branch->id,
            'warehouse_id'         => $this->warehouse->id,
            'date'                 => now()->toDateString(),
            'fiscal_year_id'       => $this->fiscalYear->id,
            'lines' => [
                [
                    'original_line_id' => $line->id,
                    'product_id'       => $product->id,
                    'quantity'         => 3,
                    'unit_cost'        => 100, // السعر الاسمي
                    'tax_amount'       => 0,
                    'total_amount'     => 300,
                ],
            ],
        ]);

        // حركة المخزون purchase_return_out يجب أن تخرج بالتكلفة الموزعة 120 (ADR-30)
        $outMovement = StockMovement::where('type', 'purchase_return_out')
            ->where('reference_id', $return->id)
            ->where('product_id', $product->id)
            ->first();

        $this->assertNotNull($outMovement);
        $this->assertEquals(120.00, (float) $outMovement->unit_cost);
    }

    // ── 7. الحالات بلا شحن ولا خصم لم تتغير (unit_cost مطابق) ─────
    public function test_purchase_without_shipping_or_discount_keeps_unit_cost(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        // شراء 5 حبات @ 50 بدون شحن وبدون خصم
        $order = $this->purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'lines' => [
                ['product_id' => $product->id, 'quantity' => 5, 'unit_cost' => 50, 'total_amount' => 250],
            ],
        ]);
        $this->purchaseService->receive($order);

        $line = $order->lines->first();
        $this->assertEquals(50.00, (float) $line->landed_unit_cost);

        $movement = StockMovement::where('product_id', $product->id)->where('type', 'purchase_in')->first();
        $this->assertEquals(50.00, (float) $movement->unit_cost);

        $balance = StockBalance::where('product_id', $product->id)->where('warehouse_id', $this->warehouse->id)->first();
        $this->assertEquals(50.00, (float) $balance->avg_cost);
    }
}
