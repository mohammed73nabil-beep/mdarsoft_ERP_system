<?php

namespace Tests\Feature\PhaseD2;

use App\Exceptions\MissingAccountException;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\PurchaseService;
use App\Support\AccountCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseInvoiceJournalTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $supplier;
    protected PurchaseService $purchaseService;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch     = Branch::factory()->create();
        $this->warehouse  = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['status' => 'open']);
        $this->user       = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit       = Unit::factory()->create();
        $this->supplier   = Contact::factory()->supplier()->create();

        $this->actingAs($this->user);
        $this->purchaseService = app(PurchaseService::class);
    }

    public function test_purchase_creates_balanced_journal_on_receive_not_before(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $order = $this->purchaseService->create([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => now()->toDateString(),
            'lines'          => [
                [
                    'product_id'   => $product->id,
                    'quantity'     => 10,
                    'unit_id'      => $this->unit->id,
                    'unit_cost'    => 100,
                    'tax_amount'   => 150,
                    'total_amount' => 1150,
                ],
            ],
        ]);

        // Before receive: no journal entry
        $this->assertEquals(0, JournalEntry::where('journalable_type', 'PurchaseOrder')->where('journalable_id', $order->id)->count());

        $this->purchaseService->receive($order);

        $entry = JournalEntry::where('journalable_type', 'PurchaseOrder')
            ->where('journalable_id', $order->id)
            ->where('entry_subtype', 'purchase_inventory')
            ->with('lines')
            ->firstOrFail();

        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(1150.0, round((float) $entry->lines->sum('debit'), 4));
        $this->assertEquals(1150.0, round((float) $entry->lines->sum('credit'), 4));
    }

    public function test_purchase_journal_idempotent(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $order = $this->purchaseService->create([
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
                    'unit_cost'    => 200,
                    'tax_amount'   => 0,
                    'total_amount' => 1000,
                ],
            ],
        ]);

        $this->purchaseService->receive($order);
        app(AccountingService::class)->postPurchaseInvoice($order->fresh(['lines']));

        $this->assertEquals(
            1,
            JournalEntry::where('journalable_type', 'PurchaseOrder')->where('journalable_id', $order->id)->count()
        );
    }

    public function test_purchase_missing_ap_account_throws_and_rolls_back(): void
    {
        $product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
        ]);

        $order = $this->purchaseService->create([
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
                    'unit_cost'    => 200,
                    'tax_amount'   => 0,
                    'total_amount' => 1000,
                ],
            ],
        ]);

        Account::where('code', AccountCodes::AP)->delete();

        try {
            $this->purchaseService->receive($order);
            $this->fail('Expected MissingAccountException was not thrown.');
        } catch (MissingAccountException $e) {
            $this->assertStringContainsString('2100', $e->getMessage());
        }

        $this->assertNotEquals('received', $order->fresh()->status);
    }
}
