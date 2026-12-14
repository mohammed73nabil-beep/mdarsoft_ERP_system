<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\Quotation;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SalesCommonListToolsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected Warehouse $warehouse;
    protected Contact $customer;
    protected Unit $unit;
    protected FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch = Branch::factory()->create(['name' => 'الفرع الرئيسي']);
        $this->warehouse = Warehouse::factory()->create([
            'name' => 'المستودع الرئيسي',
            'branch_id' => $this->branch->id,
        ]);
        $this->customer = Contact::factory()->customer()->create([
            'name' => 'عميل تجريبي',
        ]);
        $this->unit = Unit::factory()->create(['name' => 'حبة']);
        $this->fiscalYear = FiscalYear::factory()->create([
            'status' => 'open',
        ]);

        $this->user = User::factory()->create(['branch_id' => $this->branch->id]);

        $permissions = [
            'sales.all.view',
            'sales.drafts_list.view',
            'sales.quotations_list.view',
            'sales.returns_list.view',
            'sales.shipments.view',
            'sales.discounts.view',
            'sales.reports.view',
            'pos.view',
            'branches.view_all',
        ];

        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
        }
        $this->user->givePermissionTo($permissions);
    }

    public function test_sales_index_respects_per_page_parameter(): void
    {
        $this->actingAs($this->user);

        // Create 20 sales
        for ($i = 1; $i <= 20; $i++) {
            SaleOrder::create([
                'order_number' => 'SO-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'branch_id' => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id' => $this->customer->id,
                'user_id' => $this->user->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date' => '2026-11-01',
                'status' => 'completed',
                'payment_status' => 'paid',
                'total_amount' => 100,
                'paid_amount' => 100,
            ]);
        }

        $res10 = $this->get('/sales/all?per_page=10');
        $res10->assertStatus(200);
        $this->assertEquals(10, $res10->original->getData()['page']['props']['sales']['per_page']);
        $this->assertCount(10, $res10->original->getData()['page']['props']['sales']['data']);

        $res25 = $this->get('/sales/all?per_page=25');
        $res25->assertStatus(200);
        $this->assertEquals(25, $res25->original->getData()['page']['props']['sales']['per_page']);
        $this->assertCount(20, $res25->original->getData()['page']['props']['sales']['data']);
    }

    public function test_sales_index_supports_server_side_csv_export(): void
    {
        $this->actingAs($this->user);

        SaleOrder::create([
            'order_number' => 'SO-EXPORT-TEST',
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date' => '2026-11-04',
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 1500,
            'paid_amount' => 1500,
        ]);

        $response = $this->get('/sales/all?export=csv');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        // Must contain BOM for Arabic support
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('SO-EXPORT-TEST', $content);
        $this->assertStringContainsString('عميل تجريبي', $content);
    }

    public function test_sale_drafts_index_respects_per_page_parameter(): void
    {
        $this->actingAs($this->user);

        for ($i = 1; $i <= 15; $i++) {
            SaleDraft::create([
                'draft_number' => 'DRF-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'branch_id' => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id' => $this->customer->id,
                'user_id' => $this->user->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date' => '2026-11-01',
                'total_amount' => 50,
            ]);
        }

        $res = $this->get('/sales/drafts?per_page=10');
        $res->assertStatus(200);
        $this->assertEquals(10, $res->original->getData()['page']['props']['drafts']['per_page']);
        $this->assertCount(10, $res->original->getData()['page']['props']['drafts']['data']);
    }

    public function test_sale_quotations_index_respects_per_page_parameter(): void
    {
        $this->actingAs($this->user);

        for ($i = 1; $i <= 12; $i++) {
            Quotation::create([
                'quotation_number' => 'QUO-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'branch_id' => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id' => $this->customer->id,
                'user_id' => $this->user->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date' => '2026-11-01',
                'status' => 'draft',
                'total_amount' => 80,
            ]);
        }

        $res = $this->get('/sales/quotations?per_page=10');
        $res->assertStatus(200);
        $this->assertEquals(10, $res->original->getData()['page']['props']['quotations']['per_page']);
        $this->assertCount(10, $res->original->getData()['page']['props']['quotations']['data']);
    }

    public function test_sale_returns_index_respects_per_page_parameter(): void
    {
        $this->actingAs($this->user);

        $sale = SaleOrder::create([
            'order_number' => 'SO-RET-BASE',
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->warehouse->id,
            'contact_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date' => '2026-11-01',
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 500,
            'paid_amount' => 500,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            SaleReturn::create([
                'return_number' => 'RET-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'original_sale_id' => $sale->id,
                'branch_id' => $this->branch->id,
                'warehouse_id' => $this->warehouse->id,
                'contact_id' => $this->customer->id,
                'user_id' => $this->user->id,
                'fiscal_year_id' => $this->fiscalYear->id,
                'date' => '2026-11-01',
                'total_amount' => 60,
                'refund_method' => 'cash',
            ]);
        }

        $res = $this->get('/sales/returns?per_page=10');
        $res->assertStatus(200);
        $this->assertEquals(10, $res->original->getData()['page']['props']['returns']['per_page']);
        $this->assertCount(10, $res->original->getData()['page']['props']['returns']['data']);
    }
}
