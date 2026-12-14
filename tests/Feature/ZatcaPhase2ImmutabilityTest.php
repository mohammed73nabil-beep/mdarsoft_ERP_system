<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\SaleOrderLine;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaBranchConfig;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsUnit;
use App\Services\SaleService;
use App\Services\ZatcaService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ZatcaPhase2ImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private Branch $branch;
    private Warehouse $warehouse;
    private FiscalYear $fiscalYear;
    private User $user;
    private Contact $customer;
    private Product $product;
    private Unit $unit;
    private PaymentMethod $paymentMethod;
    private ZatcaEgsUnit $egsUnit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::create(['name' => 'شركة الحماية الضريبية التجريبية', 'tax_number' => '310122393500003']);
        $this->branch = Branch::create(['business_id' => $this->business->id, 'name' => 'الفرع الرئيسي', 'code' => 'BR-E2', 'is_active' => true]);
        $this->warehouse = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear = FiscalYear::factory()->create(['business_id' => $this->business->id, 'status' => 'open']);
        $this->user = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->unit = Unit::factory()->create();
        $this->customer = Contact::factory()->customer()->create();
        $this->paymentMethod = PaymentMethod::factory()->create(['type' => 'cash']);
        $this->product = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 50,
            'selling_price' => 100,
        ]);

        foreach (['sales.all.view', 'sales.returns_list.view', 'zakat.onboarding', 'zakat.settings', 'branches.view_all'] as $perm) {
            Permission::findOrCreate($perm, 'web');
            $this->user->givePermissionTo($perm);
        }

        $this->egsUnit = ZatcaEgsUnit::create([
            'business_id' => $this->business->id,
            'branch_id'   => $this->branch->id,
            'name'        => 'EGS-E2',
            'egs_serial'  => '1-EliteERP|2-V2|3-E2-01',
            'portal_mode' => 'developer',
            'is_active'   => true,
        ]);

        $this->actingAs($this->user);
    }

    private function createOrderWithLine(string $status = 'confirmed'): array
    {
        $order = SaleOrder::create([
            'order_number'   => 'INV-E2-' . Str::upper(Str::random(5)),
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'contact_id'     => $this->customer->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->user->id,
            'subtotal'       => 200,
            'tax_amount'     => 30,
            'total_amount'   => 230,
            'paid_amount'    => 0,
            'payment_status' => 'unpaid',
            'status'         => $status,
        ]);

        $line = SaleOrderLine::create([
            'sale_order_id' => $order->id,
            'product_id'    => $this->product->id,
            'quantity'      => 2,
            'unit_id'       => $this->unit->id,
            'unit_price'    => 100,
            'tax_amount'    => 30,
            'total_amount'  => 230,
        ]);

        return [$order, $line];
    }

    private function createReturnWithLine(SaleOrder $order, SaleOrderLine $origLine, string $status = 'confirmed'): array
    {
        $saleReturn = SaleReturn::create([
            'return_number'    => 'SRT-E2-' . Str::upper(Str::random(5)),
            'date'             => now()->toDateString(),
            'fiscal_year_id'   => $this->fiscalYear->id,
            'original_sale_id' => $order->id,
            'contact_id'       => $this->customer->id,
            'branch_id'        => $this->branch->id,
            'warehouse_id'     => $this->warehouse->id,
            'user_id'          => $this->user->id,
            'total_amount'     => 115,
            'tax_amount'       => 15,
            'status'           => $status,
            'refund_method'    => 'cash',
        ]);

        $returnLine = SaleReturnLine::create([
            'sale_return_id'    => $saleReturn->id,
            'original_line_id'  => $origLine->id,
            'product_id'        => $this->product->id,
            'quantity'          => 1,
            'unit_id'           => $this->unit->id,
            'unit_price'        => 100,
            'return_cost_price' => 50,
            'tax_amount'        => 15,
            'total_amount'      => 115,
        ]);

        return [$saleReturn, $returnLine];
    }

    private function createZatcaDoc(string $docType, int $docId, string $status, int $icv = 1, int $attempt = 1, ?int $supersedesId = null, ?ZatcaEgsUnit $unit = null): ZatcaDocument
    {
        $u = $unit ?? $this->egsUnit;

        return ZatcaDocument::create([
            'business_id'            => $u->business_id,
            'branch_id'              => $u->branch_id,
            'egs_unit_id'            => $u->id,
            'document_type'          => $docType,
            'document_id'            => $docId,
            'attempt_number'         => $attempt,
            'supersedes_document_id' => $supersedesId,
            'invoice_type'           => 'simplified',
            'invoice_type_code'      => $docType === 'SaleReturn' ? '381' : '388',
            'invoice_type_subcode'   => '0200000',
            'uuid'                   => (string) Str::uuid(),
            'icv'                    => $icv,
            'pih'                    => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash'           => 'HASH-' . $icv . '-' . Str::random(6),
            'qr_code'                => 'QR-DATA-' . $icv,
            'unsigned_xml_path'      => "zatca/u_{$icv}.xml",
            'signed_xml_path'        => "zatca/s_{$icv}.xml",
            'status'                 => $status,
        ]);
    }

    public function test_1_sale_order_cannot_be_modified_or_deleted_across_all_locked_zatca_statuses(): void
    {
        $icv = 1;
        foreach (ZatcaDocument::LOCKED_COMMERCIAL_STATUSES as $lockedStatus) {
            [$order] = $this->createOrderWithLine();
            $this->createZatcaDoc('SaleOrder', $order->id, $lockedStatus, $icv++);

            $this->assertTrue($order->hasLockedZatcaDocument());

            // Attempt financial/structural update -> DomainException & DB unchanged
            try {
                $order->update(['total_amount' => 999.00, 'tax_amount' => 99.00]);
                $this->fail("Expected DomainException updating SaleOrder in status [{$lockedStatus}].");
            } catch (DomainException) {
                // Expected
            }
            $this->assertEquals(230.00, (float) $order->fresh()->total_amount);

            // Attempt SoftDelete -> DomainException & still in DB
            try {
                $order->delete();
                $this->fail("Expected DomainException deleting SaleOrder in status [{$lockedStatus}].");
            } catch (DomainException) {
                // Expected
            }
            $this->assertNotNull(SaleOrder::find($order->id));
        }
    }

    public function test_2_sale_return_cannot_be_modified_or_deleted_when_zatca_locked(): void
    {
        [$order, $line] = $this->createOrderWithLine();
        [$saleReturn] = $this->createReturnWithLine($order, $line);
        $this->createZatcaDoc('SaleReturn', $saleReturn->id, ZatcaDocument::STATUS_REPORTED, 1);

        $this->assertTrue($saleReturn->hasLockedZatcaDocument());

        try {
            $saleReturn->update(['total_amount' => 500, 'notes' => 'تعديل مرفوض']);
            $this->fail('Expected DomainException when updating locked SaleReturn.');
        } catch (DomainException) {
            // Expected
        }
        $this->assertEquals(115.00, (float) $saleReturn->fresh()->total_amount);

        try {
            $saleReturn->delete();
            $this->fail('Expected DomainException when deleting locked SaleReturn.');
        } catch (DomainException) {
            // Expected
        }
        $this->assertNotNull(SaleReturn::find($saleReturn->id));
    }

    public function test_3_sale_order_lines_and_return_lines_cannot_be_created_updated_or_deleted_when_locked(): void
    {
        [$order, $orderLine] = $this->createOrderWithLine();
        [$saleReturn, $returnLine] = $this->createReturnWithLine($order, $orderLine);

        $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_SIGNED, 1);
        $this->createZatcaDoc('SaleReturn', $saleReturn->id, ZatcaDocument::STATUS_CLEARED, 2);

        // SaleOrderLine: creating, updating, deleting blocked
        foreach ([
            fn () => SaleOrderLine::create(['sale_order_id' => $order->id, 'product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 50, 'total_amount' => 50]),
            fn () => $orderLine->update(['unit_price' => 999]),
            fn () => $orderLine->delete(),
        ] as $op) {
            try {
                $op();
                $this->fail('Expected DomainException on SaleOrderLine operation for locked SaleOrder.');
            } catch (DomainException) {
                // Expected
            }
        }
        $this->assertSame(1, SaleOrderLine::where('sale_order_id', $order->id)->count());
        $this->assertEquals(100.00, (float) $orderLine->fresh()->unit_price);

        // SaleReturnLine: creating, updating, deleting blocked
        foreach ([
            fn () => SaleReturnLine::create(['sale_return_id' => $saleReturn->id, 'original_line_id' => $orderLine->id, 'product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 50, 'return_cost_price' => 25, 'total_amount' => 50]),
            fn () => $returnLine->update(['total_amount' => 999]),
            fn () => $returnLine->delete(),
        ] as $op) {
            try {
                $op();
                $this->fail('Expected DomainException on SaleReturnLine operation for locked SaleReturn.');
            } catch (DomainException) {
                // Expected
            }
        }
        $this->assertSame(1, SaleReturnLine::where('sale_return_id', $saleReturn->id)->count());
        $this->assertEquals(115.00, (float) $returnLine->fresh()->total_amount);
    }

    public function test_4_zatca_document_blocks_deletion_and_crypto_mutation_while_allowing_stage4_transitions(): void
    {
        [$order] = $this->createOrderWithLine();
        $doc = $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_SIGNED, 1);
        $origUuid = $doc->uuid;
        $origHash = $doc->invoice_hash;

        // Deleting ZatcaDocument blocked
        try {
            $doc->delete();
            $this->fail('Expected DomainException when deleting ZatcaDocument.');
        } catch (DomainException) {
            // Expected
        }
        $this->assertNotNull(ZatcaDocument::find($doc->id));

        // Mutating cryptographic/identity fields blocked
        foreach ([
            ['uuid' => (string) Str::uuid()],
            ['icv' => 99],
            ['pih' => 'FAKE-PIH'],
            ['invoice_hash' => 'FAKE-HASH'],
            ['signed_xml_path' => 'zatca/tampered.xml'],
            ['qr_code' => 'TAMPERED-QR'],
        ] as $badUpdate) {
            try {
                $doc->update($badUpdate);
                $this->fail('Expected DomainException when mutating immutable ZatcaDocument field.');
            } catch (DomainException) {
                // Expected
            }
        }

        $fresh = $doc->fresh();
        $this->assertSame($origUuid, $fresh->uuid);
        $this->assertSame($origHash, $fresh->invoice_hash);
        $this->assertSame(1, $fresh->icv);

        // Stage 4 lifecycle updates MUST succeed (on fresh instance after rejected mutations)
        $fresh->update([
            'status'           => ZatcaDocument::STATUS_CLEARED,
            'cleared_xml_path' => 'zatca/cleared_1.xml',
            'last_http_status' => 200,
            'send_retries'     => 1,
            'submitted_at'     => now(),
            'accepted_at'      => now(),
        ]);
        $this->assertSame(ZatcaDocument::STATUS_CLEARED, $doc->fresh()->status);
        $this->assertSame('zatca/cleared_1.xml', $doc->fresh()->cleared_xml_path);
    }

    public function test_5_allows_credit_payment_collection_and_zatca_summary_updates_on_locked_sale_order(): void
    {
        [$order] = $this->createOrderWithLine();
        $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_CLEARED, 1);

        // Operational payment collection via SaleService::recordPayment() MUST succeed
        $payment = app(SaleService::class)->recordPayment($order, [
            'amount'            => 100,
            'payment_method_id' => $this->paymentMethod->id,
            'date'              => now()->toDateString(),
        ]);
        $this->assertNotNull($payment->id);
        $this->assertEquals(100.00, (float) $order->fresh()->paid_amount);
        $this->assertSame('partial', $order->fresh()->payment_status);

        // Updating ZATCA summary fields MUST succeed
        $order->fresh()->update([
            'zatca_status'      => 'accepted',
            'zatca_portal_mode' => 'developer',
        ]);
        $this->assertSame('accepted', $order->fresh()->zatca_status);
    }

    public function test_6_allows_editing_and_deleting_unlocked_drafts_and_unlocked_returns(): void
    {
        // SaleDraft can be created, updated, and deleted freely
        $draft = \App\Models\SaleDraft::create([
            'draft_number'   => 'DRF-E2-01',
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'user_id'        => $this->user->id,
            'total_amount'   => 100,
            'notes'          => 'مسودة أولية',
        ]);
        $draft->update(['notes' => 'تعديل مسودة مسموح']);
        $this->assertSame('تعديل مسودة مسموح', $draft->fresh()->notes);
        $draft->delete();
        $this->assertNull(\App\Models\SaleDraft::find($draft->id));

        // Unlocked SaleOrder (no ZatcaDocument) can be updated/deleted at model level
        [$unlockedOrder] = $this->createOrderWithLine('confirmed');
        $this->assertFalse($unlockedOrder->hasLockedZatcaDocument());
        $unlockedOrder->update(['notes' => 'تعديل فاتورة غير مقفلة']);
        $this->assertSame('تعديل فاتورة غير مقفلة', $unlockedOrder->fresh()->notes);

        [$confirmedOrder, $confirmedLine] = $this->createOrderWithLine('confirmed');
        [$draftReturn] = $this->createReturnWithLine($confirmedOrder, $confirmedLine, 'draft');
        $this->assertFalse($draftReturn->hasLockedZatcaDocument());

        $this->put("/sales/returns/{$draftReturn->id}", ['notes' => 'تعديل مرتجع مسودة'])->assertRedirect();
        $this->assertSame('تعديل مرتجع مسودة', $draftReturn->fresh()->notes);

        $this->delete("/sales/returns/{$draftReturn->id}")->assertRedirect();
        $this->assertNull(SaleReturn::find($draftReturn->id));
    }

    public function test_7_allows_reissue_attempt_2_after_rejected_without_touching_attempt_1(): void
    {
        [$order] = $this->createOrderWithLine();
        $attempt1 = $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_REJECTED, 1, 1);

        // Creating attempt 2 must succeed while attempt 1 stays immutable
        $attempt2 = $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_SIGNED, 2, 2, $attempt1->id);

        $this->assertSame(2, $attempt2->attempt_number);
        $this->assertSame($attempt1->id, $attempt2->supersedes_document_id);
        $this->assertSame(ZatcaDocument::STATUS_REJECTED, $attempt1->fresh()->status);
        $this->assertSame(2, $order->zatcaDocuments()->count());
        $this->assertSame($attempt2->id, $order->latestZatcaDocument->id);
    }

    public function test_8_cancel_simulation_sync_is_blocked_on_core_and_never_touches_core_or_zatca_documents(): void
    {
        [$coreOrder] = $this->createOrderWithLine();
        $coreOrder->update([
            'zatca_status'      => 'accepted',
            'zatca_portal_mode' => 'core',
            'zatca_uuid'        => (string) Str::uuid(),
        ]);

        ZatcaBranchConfig::create([
            'branch_id'   => $this->branch->id,
            'portal_mode' => 'core',
        ]);

        // Direct service call with core portal mode -> blocked
        try {
            app(ZatcaService::class)->cancelSimulationSync($this->branch->id, 'core');
            $this->fail('Expected DomainException blocking cancelSimulationSync for core.');
        } catch (DomainException) {
            // Expected
        }

        // HTTP endpoint when branch is core -> 422 and core records remain intact
        $this->post('/tax-zakat/simulation/cancel', ['portal_mode' => 'core'])->assertStatus(422);
        $this->assertSame('accepted', $coreOrder->fresh()->zatca_status);
        $this->assertSame('core', $coreOrder->fresh()->zatca_portal_mode);
    }

    public function test_9_scope_isolation_and_controller_422_responses_for_locked_documents(): void
    {
        // Create another business/branch and verify scope isolation on hasLockedZatcaDocument()
        $otherBusiness = Business::create(['name' => 'منشأة أخرى']);
        $otherBranch = Branch::create(['business_id' => $otherBusiness->id, 'name' => 'فرع آخر', 'code' => 'BR-OTH', 'is_active' => true]);
        $otherUnit = ZatcaEgsUnit::create([
            'business_id' => $otherBusiness->id,
            'branch_id'   => $otherBranch->id,
            'name'        => 'Other EGS',
            'egs_serial'  => '1-Other|2-V2|3-001',
            'portal_mode' => 'developer',
        ]);

        [$order, $line] = $this->createOrderWithLine();
        [$order2, $line2] = $this->createOrderWithLine();
        [$saleReturn] = $this->createReturnWithLine($order2, $line2, 'draft');

        // Insert a ZatcaDocument pointing to $order->id but under otherBusiness/otherBranch
        $this->createZatcaDoc('SaleOrder', $order->id, ZatcaDocument::STATUS_CLEARED, 1, 1, null, $otherUnit);
        $this->assertFalse($order->hasLockedZatcaDocument(), 'Other business/branch ZatcaDocument must NOT lock this order.');

        // Now lock $order2 & $saleReturn under their own business/branch
        $this->createZatcaDoc('SaleOrder', $order2->id, ZatcaDocument::STATUS_CLEARED, 1);
        $this->createZatcaDoc('SaleReturn', $saleReturn->id, ZatcaDocument::STATUS_REPORTED, 2);

        $this->delete("/sales/{$order2->id}")->assertStatus(422);
        $this->put("/sales/returns/{$saleReturn->id}", ['notes' => 'محاولة تعديل'])->assertStatus(422);
        $this->delete("/sales/returns/{$saleReturn->id}")->assertStatus(422);

        $this->assertNotNull(SaleOrder::find($order2->id));
        $this->assertNotNull(SaleReturn::find($saleReturn->id));
    }
}
