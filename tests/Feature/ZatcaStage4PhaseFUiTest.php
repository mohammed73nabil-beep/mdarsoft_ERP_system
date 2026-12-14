<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\SaleOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PhaseASeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ZatcaStage4PhaseFUiTest extends TestCase
{
    private Business $businessA;
    private Branch $branchA;
    private Warehouse $warehouseA;
    private FiscalYear $fyA;
    private Contact $customerA;
    private User $viewOnlyUser;
    private User $syncUser;
    private ZatcaEgsUnit $unitA;
    private ZatcaDocument $clearedDoc;
    private ZatcaDocument $uncertainDoc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PhaseASeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->businessA = Business::firstOrFail();
        $this->branchA = Branch::firstOrFail();
        $this->warehouseA = Warehouse::where('branch_id', $this->branchA->id)->firstOrFail();
        $this->fyA = FiscalYear::firstOrFail();
        $this->customerA = Contact::factory()->customer()->create();

        Permission::findOrCreate('zakat.view', 'web');
        Permission::findOrCreate('zakat.sync', 'web');

        $this->viewOnlyUser = User::factory()->create(['branch_id' => $this->branchA->id, 'is_active' => true]);
        $this->viewOnlyUser->givePermissionTo('zakat.view');

        $this->syncUser = User::factory()->create(['branch_id' => $this->branchA->id, 'is_active' => true]);
        $this->syncUser->givePermissionTo(['zakat.view', 'zakat.sync']);

        $this->unitA = ZatcaEgsUnit::create([
            'business_id'       => $this->businessA->id,
            'branch_id'         => $this->branchA->id,
            'name'              => 'EGS-PhaseF-A',
            'egs_serial'        => '1-Elite|2-V2|3-PF-01',
            'portal_mode'       => 'developer',
            'onboarding_status' => ZatcaEgsUnit::STATUS_ACTIVE,
            'icv_counter'       => 2,
            'is_active'         => true,
        ]);

        ZatcaEgsCertificate::create([
            'egs_unit_id'           => $this->unitA->id,
            'cert_type'             => ZatcaEgsCertificate::TYPE_PRODUCTION,
            'portal_mode'           => 'developer',
            'invoice_type_mask'     => '1100',
            'status'                => ZatcaEgsCertificate::STATUS_ACTIVE,
            'csr'                   => 'SUPER-SECRET-CSR-PEM',
            'csid'                  => 'SUPER-SECRET-CSID-VALUE',
            'secret_encrypted'      => 'SUPER-SECRET-PASSWORD',
            'private_key_encrypted' => 'SUPER-SECRET-PRIVATE-KEY',
            'request_id'            => 'REQ-PF-1',
            'expires_at'            => now()->addDays(15),
            'is_current'            => true,
        ]);

        $order1 = SaleOrder::create([
            'order_number'   => 'INV-PF-001',
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fyA->id,
            'contact_id'     => $this->customerA->id,
            'branch_id'      => $this->branchA->id,
            'warehouse_id'   => $this->warehouseA->id,
            'user_id'        => $this->syncUser->id,
            'subtotal'       => 100,
            'tax_amount'     => 15,
            'total_amount'   => 115,
            'paid_amount'    => 115,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        $order2 = SaleOrder::create([
            'order_number'   => 'INV-PF-002',
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fyA->id,
            'contact_id'     => $this->customerA->id,
            'branch_id'      => $this->branchA->id,
            'warehouse_id'   => $this->warehouseA->id,
            'user_id'        => $this->syncUser->id,
            'subtotal'       => 200,
            'tax_amount'     => 30,
            'total_amount'   => 230,
            'paid_amount'    => 230,
            'payment_status' => 'paid',
            'status'         => 'confirmed',
        ]);

        $uuid1 = (string) Str::uuid();
        $signedPath1 = "zatca/{$this->businessA->id}/{$this->branchA->id}/unit_{$this->unitA->id}/icv_1_{$uuid1}_signed.xml";
        $clearedPath1 = "zatca/{$this->businessA->id}/{$this->branchA->id}/unit_{$this->unitA->id}/icv_1_{$uuid1}_cleared.xml";
        Storage::disk('local')->put($signedPath1, '<Invoice><ID>INV-PF-001</ID><Signed>1</Signed></Invoice>');
        Storage::disk('local')->put($clearedPath1, '<Invoice><ID>INV-PF-001</ID><Cleared>1</Cleared></Invoice>');

        $this->clearedDoc = ZatcaDocument::create([
            'business_id'          => $this->businessA->id,
            'branch_id'            => $this->branchA->id,
            'egs_unit_id'          => $this->unitA->id,
            'document_type'        => ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER,
            'document_id'          => $order1->id,
            'attempt_number'       => 1,
            'invoice_type'         => 'standard',
            'invoice_type_code'    => '388',
            'invoice_type_subcode' => '0100000',
            'uuid'                 => $uuid1,
            'icv'                  => 1,
            'pih'                  => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash'         => base64_encode(hash('sha256', '1', true)),
            'signed_xml_path'      => $signedPath1,
            'cleared_xml_path'     => $clearedPath1,
            'status'               => ZatcaDocument::STATUS_CLEARED,
            'last_http_status'     => 200,
            'submitted_at'         => now(),
            'accepted_at'          => now(),
        ]);

        $uuid2 = (string) Str::uuid();
        $signedPath2 = "zatca/{$this->businessA->id}/{$this->branchA->id}/unit_{$this->unitA->id}/icv_2_{$uuid2}_signed.xml";
        Storage::disk('local')->put($signedPath2, '<Invoice><ID>INV-PF-002</ID><Signed>1</Signed></Invoice>');

        $this->uncertainDoc = ZatcaDocument::create([
            'business_id'          => $this->businessA->id,
            'branch_id'            => $this->branchA->id,
            'egs_unit_id'          => $this->unitA->id,
            'document_type'        => ZatcaDocument::DOCUMENT_TYPE_SALE_ORDER,
            'document_id'          => $order2->id,
            'attempt_number'       => 1,
            'invoice_type'         => 'simplified',
            'invoice_type_code'    => '388',
            'invoice_type_subcode' => '0200000',
            'uuid'                 => $uuid2,
            'icv'                  => 2,
            'pih'                  => $this->clearedDoc->invoice_hash,
            'invoice_hash'         => base64_encode(hash('sha256', '2', true)),
            'signed_xml_path'      => $signedPath2,
            'status'               => ZatcaDocument::STATUS_UNCERTAIN,
            'error_message'        => 'Connection timeout',
            'submitted_at'         => now(),
        ]);
    }

    public function test_index_returns_phase2_data_and_never_leaks_certificate_secrets(): void
    {
        $response = $this->actingAs($this->viewOnlyUser)
            ->get('/tax-zakat?tab=phase2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Zakat/Index')
                ->where('activeTab', 'phase2')
                ->has('egs_units', 1)
                ->where('egs_units.0.name', 'EGS-PhaseF-A')
                ->where('egs_units.0.certificate.is_expiring_soon', true)
                ->where('phase2_kpis.cleared', 1)
                ->where('phase2_kpis.uncertain', 1)
                ->has('phase2_documents.data', 2)
                ->where('can.sync', false)
            );

        $propsJson = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('SUPER-SECRET-CSR-PEM', $propsJson);
        $this->assertStringNotContainsString('SUPER-SECRET-CSID-VALUE', $propsJson);
        $this->assertStringNotContainsString('SUPER-SECRET-PASSWORD', $propsJson);
        $this->assertStringNotContainsString('SUPER-SECRET-PRIVATE-KEY', $propsJson);
        $this->assertStringNotContainsString('private_key_encrypted', $propsJson);
        $this->assertStringNotContainsString('secret_encrypted', $propsJson);
    }

    public function test_xml_preview_download_validation_and_branch_isolation(): void
    {
        // 1. Preview signed & cleared XML (200)
        $this->actingAs($this->viewOnlyUser)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/signed")
            ->assertOk()
            ->assertSee('<Signed>1</Signed>', false);

        $this->actingAs($this->viewOnlyUser)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/cleared")
            ->assertOk()
            ->assertSee('<Cleared>1</Cleared>', false);

        // 2. Download with ?download=1
        $dlRes = $this->actingAs($this->viewOnlyUser)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/signed?download=1")
            ->assertOk();
        $this->assertStringContainsString('attachment;', (string) $dlRes->headers->get('Content-Disposition'));

        // 3. Invalid XML type rejected (422)
        $this->actingAs($this->viewOnlyUser)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/unsigned")
            ->assertStatus(422);

        // 4. User without zakat.view rejected (403)
        $noPermUser = User::factory()->create(['branch_id' => $this->branchA->id, 'is_active' => true]);
        $this->actingAs($noPermUser)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/signed")
            ->assertStatus(403);

        // 5. Cross-branch / cross-business user rejected (403)
        $businessB = Business::create(['name' => 'منشأة B', 'tax_number' => '310777777700003']);
        $branchB = Branch::create(['business_id' => $businessB->id, 'name' => 'فرع B', 'code' => 'BR-FB', 'is_active' => true]);
        $userB = User::factory()->create(['branch_id' => $branchB->id, 'is_active' => true]);
        $userB->givePermissionTo('zakat.view');

        $this->actingAs($userB)
            ->get("/tax-zakat/documents/{$this->clearedDoc->id}/xml/signed")
            ->assertStatus(403);
    }

    public function test_manual_reconciliation_requires_zakat_sync_permission(): void
    {
        // View-only user cannot reconcile (403)
        $this->actingAs($this->viewOnlyUser)
            ->post("/tax-zakat/documents/{$this->uncertainDoc->id}/reconcile", [
                'action' => 'confirm_accepted',
                'note'   => 'محاولة غير مصرح بها',
            ])
            ->assertStatus(403);

        // Authorized sync user can reconcile
        $this->actingAs($this->syncUser)
            ->post("/tax-zakat/documents/{$this->uncertainDoc->id}/reconcile", [
                'action' => 'confirm_accepted',
                'note'   => 'تم التحقق من بوابة فاتورة',
            ])
            ->assertSessionHas('success');

        $this->assertSame(ZatcaDocument::STATUS_REPORTED, $this->uncertainDoc->fresh()->status);
    }
}
