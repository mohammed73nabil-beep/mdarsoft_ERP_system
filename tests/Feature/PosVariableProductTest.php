<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\StockBalance;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosVariableProductTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Branch $branch;
    private Warehouse $warehouse;
    private PosSession $session;
    private PaymentMethod $cashMethod;
    private Product $singleProduct;
    private Product $variableProduct;
    private ProductVariation $varInStock;
    private ProductVariation $varOutOfStock;
    private ProductVariation $otherProductVar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhaseASeeder::class);

        $business = Business::first();
        $this->branch = Branch::where('business_id', $business->id)->first();
        $this->warehouse = Warehouse::where('branch_id', $this->branch->id)->first();

        $this->user = User::factory()->create([
            'branch_id' => $this->branch->id,
            'is_active' => true,
            'allow_login' => true,
        ]);
        $this->user->assignRole(Role::where('name', 'مدير النظام')->first());

        $fiscalYear = FiscalYear::where('business_id', $business->id)->first();
        $treasury = Treasury::where('branch_id', $this->branch->id)->first();
        $this->cashMethod = PaymentMethod::first();

        $this->session = PosSession::create([
            'session_number' => 'POS-TEST-' . uniqid(),
            'business_id' => $business->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'user_id' => $this->user->id,
            'treasury_id' => $treasury->id,
            'fiscal_year_id' => $fiscalYear->id,
            'opening_cash' => 100,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $unit = Unit::first() ?? Unit::create([
            'business_id' => $business->id,
            'name' => 'قطعة',
            'symbol' => 'قطعة',
            'is_active' => true,
        ]);

        $this->singleProduct = Product::create([
            'business_id' => $business->id,
            'unit_id' => $unit->id,
            'name' => 'شاحن سريع',
            'sku' => 'CHG-001',
            'type' => 'single',
            'tracking_type' => 'none',
            'cost_price' => 30,
            'selling_price' => 50,
            'is_active' => true,
        ]);

        StockBalance::create([
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->singleProduct->id,
            'variation_id' => null,
            'quantity' => 10,
            'avg_cost' => 30,
        ]);

        $this->variableProduct = Product::create([
            'business_id' => $business->id,
            'unit_id' => $unit->id,
            'name' => 'هاتف سامسونج جالاكسي S24',
            'sku' => 'S24-MAIN',
            'type' => 'variable',
            'tracking_type' => 'none',
            'cost_price' => 2500,
            'selling_price' => 3200,
            'is_active' => true,
        ]);

        $this->varInStock = ProductVariation::create([
            'product_id' => $this->variableProduct->id,
            'name' => 'أسود - 256 جيجا',
            'sku' => 'S24-BLK-256',
            'cost_price' => 2500,
            'selling_price' => 3300,
            'is_active' => true,
        ]);

        $this->varOutOfStock = ProductVariation::create([
            'product_id' => $this->variableProduct->id,
            'name' => 'رمادي - 512 جيجا',
            'sku' => 'S24-GRY-512',
            'cost_price' => 2800,
            'selling_price' => 3700,
            'is_active' => true,
        ]);

        StockBalance::create([
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->variableProduct->id,
            'variation_id' => $this->varInStock->id,
            'quantity' => 5,
            'avg_cost' => 2500,
        ]);

        $otherProduct = Product::create([
            'business_id' => $business->id,
            'unit_id' => $unit->id,
            'name' => 'آيفون 15',
            'sku' => 'IP15-MAIN',
            'type' => 'variable',
            'tracking_type' => 'none',
            'cost_price' => 3000,
            'selling_price' => 3900,
            'is_active' => true,
        ]);

        $this->otherProductVar = ProductVariation::create([
            'product_id' => $otherProduct->id,
            'name' => 'أزرق - 128 جيجا',
            'sku' => 'IP15-BLU-128',
            'cost_price' => 3000,
            'selling_price' => 3900,
            'is_active' => true,
        ]);
    }

    public function test_pos_screen_loads_variations_with_warehouse_stock(): void
    {
        $response = $this->actingAs($this->user)->get('/sales/pos');
        $response->assertStatus(200);

        $props = $response->original->getData()['page']['props'];
        $varProduct = collect($props['products'])->firstWhere('id', $this->variableProduct->id);

        $this->assertNotNull($varProduct);
        $this->assertEquals('variable', $varProduct['type']);
        $this->assertCount(2, $varProduct['variations']);

        $inStock = collect($varProduct['variations'])->firstWhere('id', $this->varInStock->id);
        $outStock = collect($varProduct['variations'])->firstWhere('id', $this->varOutOfStock->id);
        $this->assertEquals(5.0, (float) $inStock['stock_balance']);
        $this->assertEquals(0.0, (float) $outStock['stock_balance']);
    }

    public function test_pos_checkout_single_and_variable_with_valid_variation_id_succeeds(): void
    {
        $response = $this->actingAs($this->user)->post('/sales/pos/checkout', [
            'pos_session_id' => $this->session->id,
            'lines' => [
                [
                    'product_id' => $this->singleProduct->id,
                    'variation_id' => null,
                    'quantity' => 1,
                    'unit_price' => 50,
                ],
                [
                    'product_id' => $this->variableProduct->id,
                    'variation_id' => $this->varInStock->id,
                    'quantity' => 1,
                    'unit_price' => 3300,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 3350,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sale_order_lines', [
            'product_id' => $this->variableProduct->id,
            'variation_id' => $this->varInStock->id,
        ]);
    }

    public function test_pos_checkout_variable_without_variation_id_is_rejected(): void
    {
        $response = $this->actingAs($this->user)->post('/sales/pos/checkout', [
            'pos_session_id' => $this->session->id,
            'lines' => [
                [
                    'product_id' => $this->variableProduct->id,
                    'variation_id' => null,
                    'quantity' => 1,
                    'unit_price' => 3200,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 3200,
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_pos_checkout_with_variation_from_another_product_or_out_of_stock_is_rejected(): void
    {
        $wrongVar = $this->actingAs($this->user)->post('/sales/pos/checkout', [
            'pos_session_id' => $this->session->id,
            'lines' => [
                [
                    'product_id' => $this->variableProduct->id,
                    'variation_id' => $this->otherProductVar->id,
                    'quantity' => 1,
                    'unit_price' => 3300,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 3300,
                ],
            ],
        ]);
        $wrongVar->assertSessionHasErrors();

        $outOfStock = $this->actingAs($this->user)->post('/sales/pos/checkout', [
            'pos_session_id' => $this->session->id,
            'lines' => [
                [
                    'product_id' => $this->variableProduct->id,
                    'variation_id' => $this->varOutOfStock->id,
                    'quantity' => 1,
                    'unit_price' => 3700,
                ],
            ],
            'payments' => [
                [
                    'payment_method_id' => $this->cashMethod->id,
                    'amount' => 3700,
                ],
            ],
        ]);
        $outOfStock->assertSessionHasErrors();
    }
}
