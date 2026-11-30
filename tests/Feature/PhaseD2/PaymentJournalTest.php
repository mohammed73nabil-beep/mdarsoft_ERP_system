<?php

namespace Tests\Feature\PhaseD2;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $customer;
    protected Contact $supplier;
    protected PaymentMethod $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch        = Branch::factory()->create();
        $this->warehouse     = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear    = FiscalYear::factory()->create(['status' => 'open']);
        $this->user          = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit          = Unit::factory()->create();
        $this->customer      = Contact::factory()->customer()->create();
        $this->supplier      = Contact::factory()->supplier()->create();
        $this->paymentMethod = PaymentMethod::factory()->create();

        $this->actingAs($this->user);
    }

    public function test_customer_payment_creates_balanced_entry_and_deletion_reverses_it(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        app(StockService::class)->recordIn(
            productId:     $product->id,
            variationId:   null,
            warehouseId:   $this->warehouse->id,
            quantity:      5,
            unitCost:      50,
            movementType:  'opening_stock',
            referenceType: 'OpeningStock',
            referenceId:   1,
            fiscalYearId:  $this->fiscalYear->id,
            createdBy:     $this->user->id,
        );

        $saleService = app(SaleService::class);
        $sale = $saleService->create([
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 2,
                    'unit_id'      => $this->unit->id,
                    'unit_price'   => 100,
                    'tax_amount'   => 0,
                    'total_amount' => 200,
                ],
            ],
        ]);

        $payment = $saleService->recordPayment($sale, [
            'date'              => now()->toDateString(),
            'amount'            => 150,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        $entry = JournalEntry::where('journalable_type', 'SalePayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'customer_payment')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(150.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(150.0, round((float) $entry->lines->sum('credit'), 4));

        // Delete payment -> must REVERSE via JournalService::reverse(), NEVER delete
        $saleService->deletePayment($payment);

        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_entry_id);

        $reversal = JournalEntry::findOrFail($entry->reversed_entry_id);
        $this->assertEquals('posted', $reversal->status);
        $this->assertEquals(150.0, round((float) $reversal->lines->sum('debit'), 4));
    }

    public function test_supplier_payment_creates_balanced_entry_and_deletion_reverses_it(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $purchaseService = app(PurchaseService::class);
        $po = $purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 5,
                    'unit_id'      => $this->unit->id,
                    'unit_cost'    => 100,
                    'tax_amount'   => 0,
                    'total_amount' => 500,
                ],
            ],
        ]);
        $purchaseService->receive($po);

        $payment = $purchaseService->recordPayment($po, [
            'date'              => now()->toDateString(),
            'amount'            => 300,
            'payment_method_id' => $this->paymentMethod->id,
        ]);

        $entry = JournalEntry::where('journalable_type', 'PurchasePayment')
            ->where('journalable_id', $payment->id)
            ->where('entry_subtype', 'supplier_payment')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(300.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(300.0, round((float) $entry->lines->sum('credit'), 4));

        // Delete payment -> must reverse
        $purchaseService->deletePayment($payment);

        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_entry_id);
    }
}
