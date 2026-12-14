<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SaleOrder;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnRelationshipsCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_return_purchase_order_alias_matches_original_purchase(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع 1', 'code' => 'BR-1', 'is_active' => true]);
        $warehouse = Warehouse::create(['branch_id' => $branch->id, 'name' => 'مخزن 1', 'code' => 'WH-1', 'is_default' => true, 'is_active' => true]);
        $fy = FiscalYear::create(['business_id' => $business->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'open']);
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $supplier = Contact::create(['type' => 'supplier', 'name' => 'مورد 1', 'code' => 'SUP-1', 'is_active' => true]);

        $purchaseOrder = PurchaseOrder::create([
            'order_number'   => 'PUR-0001',
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $fy->id,
            'contact_id'     => $supplier->id,
            'user_id'        => $user->id,
            'date'           => '2026-01-10',
            'status'         => 'received',
            'total_amount'   => 100,
        ]);

        $purchaseReturn = PurchaseReturn::create([
            'return_number'        => 'PRT-0001',
            'original_purchase_id' => $purchaseOrder->id,
            'branch_id'            => $branch->id,
            'warehouse_id'         => $warehouse->id,
            'fiscal_year_id'       => $fy->id,
            'contact_id'           => $supplier->id,
            'user_id'              => $user->id,
            'date'                 => '2026-01-11',
            'status'               => 'draft',
            'total_amount'         => 50,
            'tax_amount'           => 0,
        ]);

        $loaded = PurchaseReturn::with(['originalPurchase', 'purchaseOrder'])->findOrFail($purchaseReturn->id);
        $this->assertSame($purchaseOrder->id, $loaded->originalPurchase->id);
        $this->assertSame($purchaseOrder->id, $loaded->purchaseOrder->id);
    }

    public function test_sale_return_sale_order_alias_matches_original_sale(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 2']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع 2', 'code' => 'BR-2', 'is_active' => true]);
        $warehouse = Warehouse::create(['branch_id' => $branch->id, 'name' => 'مخزن 2', 'code' => 'WH-2', 'is_default' => true, 'is_active' => true]);
        $fy = FiscalYear::create(['business_id' => $business->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'open']);
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $customer = Contact::create(['type' => 'customer', 'name' => 'عميل 1', 'code' => 'CUS-1', 'is_active' => true]);

        $saleOrder = SaleOrder::create([
            'order_number'   => 'INV-0001',
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $fy->id,
            'contact_id'     => $customer->id,
            'user_id'        => $user->id,
            'date'           => '2026-01-10',
            'status'         => 'completed',
            'total_amount'   => 200,
        ]);

        $saleReturn = SaleReturn::create([
            'return_number'    => 'SRT-0001',
            'original_sale_id' => $saleOrder->id,
            'branch_id'        => $branch->id,
            'warehouse_id'     => $warehouse->id,
            'fiscal_year_id'   => $fy->id,
            'contact_id'       => $customer->id,
            'user_id'          => $user->id,
            'date'             => '2026-01-12',
            'status'           => 'draft',
            'total_amount'     => 100,
            'tax_amount'       => 0,
        ]);

        $loaded = SaleReturn::with(['originalSale', 'saleOrder'])->findOrFail($saleReturn->id);
        $this->assertSame($saleOrder->id, $loaded->originalSale->id);
        $this->assertSame($saleOrder->id, $loaded->saleOrder->id);
    }
}
