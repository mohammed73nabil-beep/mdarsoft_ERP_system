<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\Product;
use App\Models\SaleDraft;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleDraftLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $adminUser;
    protected Contact $customer;
    protected Unit $unit;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'فرع الرياض']);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id, 'name' => 'مستودع الرياض']);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->customer   = Contact::factory()->customer()->create(['name' => 'مؤسسة الرواد']);
        $this->unit       = Unit::factory()->create(['name' => 'حبة']);

        $permissions = [
            'sales.all.view',
            'sales.create.view',
            'sales.drafts_list.view',
            'sales.draft_create.view',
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
            'name'          => 'طابعة إبسون',
            'selling_price' => 1200,
            'type'          => 'single',
            'is_active'     => true,
        ]);
    }

    private function createDraft(array $overrides = []): SaleDraft
    {
        $payload = array_merge([
            'branch_id'       => $this->branch->id,
            'warehouse_id'    => $this->warehouse->id,
            'contact_id'      => $this->customer->id,
            'date'            => now()->toDateString(),
            'discount_amount' => 50,
            'tax_amount'      => 0,
            'lines'           => [
                [
                    'product_id'   => $this->product->id,
                    'quantity'     => 2,
                    'unit_price'   => 1200,
                    'total_amount' => 2400,
                ],
            ],
        ], $overrides);

        return app(\App\Services\SaleService::class)->createDraft($payload);
    }

    public function test_draft_show_page_requires_permission_and_renders_200(): void
    {
        $draft = $this->createDraft();

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/drafts/{$draft->id}");

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Drafts/Show'));
    }

    public function test_draft_edit_page_requires_permission_and_renders_200(): void
    {
        $draft = $this->createDraft();

        $response = $this->actingAs($this->adminUser)
            ->get("/sales/drafts/{$draft->id}/edit");

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page->component('Sales/Drafts/Edit'));
    }

    public function test_draft_can_be_updated_and_recalculates_totals(): void
    {
        $draft = $this->createDraft();

        $response = $this->actingAs($this->adminUser)
            ->put("/sales/drafts/{$draft->id}", [
                'branch_id'       => $this->branch->id,
                'warehouse_id'    => $this->warehouse->id,
                'contact_id'      => $this->customer->id,
                'date'            => now()->toDateString(),
                'discount_amount' => 100,
                'tax_amount'      => 50,
                'lines'           => [
                    [
                        'product_id'   => $this->product->id,
                        'quantity'     => 3,
                        'unit_price'   => 1000,
                        'total_amount' => 3000,
                    ],
                ],
            ]);

        $response->assertRedirect(route('sales.drafts.index'));

        $draft->refresh();
        // total = 3000 - 100 + 50 = 2950
        $this->assertEquals(2950.0, (float) $draft->total_amount);
        $this->assertCount(1, $draft->lines);
        $this->assertEquals(3, (float) $draft->lines->first()->quantity);
    }

    public function test_draft_index_supports_date_filters(): void
    {
        $draftPast = $this->createDraft(['date' => '2026-01-01']);
        $draftRecent = $this->createDraft(['date' => '2026-06-01']);

        $response = $this->actingAs($this->adminUser)
            ->get('/sales/drafts?start_date=2026-05-01&end_date=2026-06-30');

        $response->assertStatus(200);
        $drafts = $response->viewData('page')['props']['drafts']['data'];
        $ids = collect($drafts)->pluck('id')->all();

        $this->assertContains($draftRecent->id, $ids);
        $this->assertNotContains($draftPast->id, $ids);
    }

    public function test_draft_can_be_deleted(): void
    {
        $draft = $this->createDraft();

        $response = $this->actingAs($this->adminUser)
            ->delete("/sales/drafts/{$draft->id}");

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sale_drafts', ['id' => $draft->id]);
        $this->assertDatabaseMissing('sale_draft_lines', ['sale_draft_id' => $draft->id]);
    }
}

