<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\SaleOrder;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuotationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $adminUser;
    protected Contact $customer;
    protected Unit $unit;
    protected Product $product;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'الفرع الرئيسي']);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'المستودع الرئيسي']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'شركة النور']);
        $this->unit       = Unit::factory()->create(['name' => 'حبة']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
            'sales.quotations_list.view',
            'sales.quotation_create.view',
            'branches.view_all',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $role = Role::firstOrCreate(['name' => 'Admin']);
        $role->syncPermissions($permissions);

        $this->adminUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->adminUser->assignRole($role);

        $this->product = Product::factory()->create([
            'unit_id'       => $this->unit->id,
            'name'          => 'شاشة سامسونج',
            'selling_price' => 500,
            'type'          => 'single',
            'is_active'     => true,
        ]);

        $this->stockService = app(StockService::class);
        $this->stockService->recordIn(
            $this->product->id,
            null,
            $this->warehouse->id,
            100,
            300,
            'opening_stock'
        );
    }

    private function createQuotation(array $overrides = []): Quotation
    {
        $payload = array_merge([
            'branch_id'    => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id'   => $this->customer->id,
            'date'         => now()->toDateString(),
            'status'       => 'draft',
            'lines'        => [
                [
                    'product_id'      => $this->product->id,
                    'quantity'        => 2,
                    'unit_price'      => 500,
                    'discount_amount' => 50,
                    'tax_amount'      => 0,
                    'total_amount'    => 950,
                ],
            ],
        ], $overrides);

        return app(\App\Services\SaleService::class)->createQuotation($payload);
    }

    public function test_quotation_can_be_updated_with_new_lines_and_recalculates_totals(): void
    {
        $quotation = $this->createQuotation();

        $response = $this->actingAs($this->adminUser)
            ->put("/sales/quotations/{$quotation->id}", [
                'branch_id'    => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id'   => $this->customer->id,
                'date'         => now()->toDateString(),
                'lines'        => [
                    [
                        'product_id'      => $this->product->id,
                        'quantity'        => 5,
                        'unit_price'      => 400,
                        'discount_amount' => 100,
                        'tax_amount'      => 0,
                        'total_amount'    => 1900,
                    ],
                ],
            ]);

        $response->assertRedirect(route('sales.quotations.index'));

        $quotation->refresh();
        $this->assertEquals(1900.0, (float) $quotation->total_amount);
        $this->assertCount(1, $quotation->lines);
        $this->assertEquals(5, (float) $quotation->lines->first()->quantity);
    }

    public function test_accepted_quotation_cannot_be_updated(): void
    {
        $quotation = $this->createQuotation(['status' => 'accepted']);

        $response = $this->actingAs($this->adminUser)
            ->put("/sales/quotations/{$quotation->id}", [
                'branch_id'    => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id'   => $this->customer->id,
                'date'         => now()->toDateString(),
                'lines'        => [
                    [
                        'product_id'   => $this->product->id,
                        'quantity'     => 1,
                        'unit_price'   => 500,
                        'total_amount' => 500,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors();
    }

    public function test_quotation_can_be_deleted_if_not_accepted(): void
    {
        $quotation = $this->createQuotation(['status' => 'draft']);

        $response = $this->actingAs($this->adminUser)
            ->delete("/sales/quotations/{$quotation->id}");

        $response->assertRedirect(route('sales.quotations.index'));
        $this->assertDatabaseMissing('quotations', ['id' => $quotation->id]);
        $this->assertDatabaseMissing('quotation_lines', ['quotation_id' => $quotation->id]);
    }

    public function test_accepted_quotation_cannot_be_deleted(): void
    {
        $quotation = $this->createQuotation(['status' => 'accepted']);

        $response = $this->actingAs($this->adminUser)
            ->delete("/sales/quotations/{$quotation->id}");

        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('quotations', ['id' => $quotation->id]);
    }

    public function test_quotation_convert_to_sale_sets_source_and_updates_status_to_accepted(): void
    {
        $quotation = $this->createQuotation(['status' => 'sent']);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/convert");

        $saleOrder = SaleOrder::where('source_quotation_id', $quotation->id)->first();
        $this->assertNotNull($saleOrder);
        $this->assertEquals($quotation->id, $saleOrder->source_quotation_id);

        $response->assertRedirect(route('sales.show', $saleOrder->id));

        $quotation->refresh();
        $this->assertEquals('accepted', $quotation->status);
    }

    public function test_quotation_cannot_be_converted_twice(): void
    {
        $quotation = $this->createQuotation(['status' => 'accepted']);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/convert");

        $response->assertSessionHasErrors();
    }

    public function test_rejected_quotation_cannot_be_converted(): void
    {
        $quotation = $this->createQuotation(['status' => 'rejected']);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/convert");

        $response->assertSessionHasErrors();
    }

    public function test_expired_quotation_cannot_be_converted(): void
    {
        $quotation = $this->createQuotation([
            'status'      => 'expired',
            'expiry_date' => now()->subDays(5)->toDateString(),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/convert");

        $response->assertSessionHasErrors();
    }

    public function test_quotation_status_update_sent_rejected_expired(): void
    {
        $quotation = $this->createQuotation(['status' => 'draft']);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/status", [
                'status' => 'sent',
            ]);

        $response->assertSessionHasNoErrors();
        $quotation->refresh();
        $this->assertEquals('sent', $quotation->status);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/status", [
                'status' => 'rejected',
            ]);

        $response->assertSessionHasNoErrors();
        $quotation->refresh();
        $this->assertEquals('rejected', $quotation->status);
    }

    public function test_accepted_status_cannot_be_changed_after_conversion(): void
    {
        $quotation = $this->createQuotation(['status' => 'accepted']);

        $response = $this->actingAs($this->adminUser)
            ->post("/sales/quotations/{$quotation->id}/status", [
                'status' => 'draft',
            ]);

        $response->assertSessionHasErrors();
        $quotation->refresh();
        $this->assertEquals('accepted', $quotation->status);
    }

    public function test_quotation_edit_screen_renders_for_unaccepted_quotation(): void
    {
        $quotation = $this->createQuotation(['status' => 'draft']);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/quotations/{$quotation->id}/edit");

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Quotations/Edit'));
    }

    public function test_quotation_edit_screen_redirects_for_accepted_quotation(): void
    {
        $quotation = $this->createQuotation(['status' => 'accepted']);

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/quotations/{$quotation->id}/edit");

        $response->assertRedirect(route('sales.quotations.show', $quotation->id))
            ->assertSessionHasErrors(['status']);
    }
}
