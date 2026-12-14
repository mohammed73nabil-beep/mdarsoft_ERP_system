<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Tax;
use App\Models\ZatcaDocument;
use App\Models\ZatcaEgsCertificate;
use App\Models\ZatcaEgsUnit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ZatcaPhase2SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_independent_egs_unit_with_official_initial_pih(): void
    {
        $business = Business::create(['name' => 'شركة الزكاة 1']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع 1', 'code' => 'Z-BR1', 'is_active' => true]);

        $unit = ZatcaEgsUnit::create([
            'business_id' => $business->id,
            'branch_id'   => $branch->id,
            'name'        => 'POS Terminal 1',
            'egs_serial'  => '1-TST|2-TST|3-0001',
            'portal_mode' => 'developer',
        ]);

        $this->assertSame(base64_encode(hash('sha256', '0')), $unit->last_invoice_hash);
        $this->assertSame(0, $unit->icv_counter);
        $this->assertTrue($unit->is_active);
    }

    public function test_certificate_encrypts_secrets_and_enforces_single_current_lock(): void
    {
        $business = Business::create(['name' => 'شركة الشهادات']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع', 'code' => 'Z-BR2', 'is_active' => true]);
        $unit = ZatcaEgsUnit::create([
            'business_id' => $business->id,
            'branch_id'   => $branch->id,
            'name'        => 'EGS 1',
            'egs_serial'  => '1-TST|2-TST|3-0002',
        ]);

        $cert1 = ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => 'production',
            'csr'                   => 'CSR-DATA-1',
            'private_key_encrypted' => 'SECRET-PRIVATE-KEY',
            'csid'                  => 'CSID-1',
            'secret_encrypted'      => 'SECRET-CSID-PASS',
            'is_current'            => true,
        ]);

        // Secrets must be hidden from array/JSON serialization and encrypted in DB
        $array = $cert1->toArray();
        $this->assertArrayNotHasKey('private_key_encrypted', $array);
        $this->assertArrayNotHasKey('secret_encrypted', $array);
        $rawKey = DB::table('zatca_egs_certificates')->where('id', $cert1->id)->value('private_key_encrypted');
        $this->assertNotSame('SECRET-PRIVATE-KEY', $rawKey);
        $this->assertSame('SECRET-PRIVATE-KEY', $cert1->private_key_encrypted);

        // Second current certificate for same (egs_unit_id, cert_type) must fail
        $this->expectException(QueryException::class);
        ZatcaEgsCertificate::create([
            'egs_unit_id'           => $unit->id,
            'cert_type'             => 'production',
            'csr'                   => 'CSR-DATA-2',
            'private_key_encrypted' => 'SECRET-2',
            'is_current'            => true,
        ]);
    }

    public function test_independent_icv_and_pih_across_two_egs_units_and_prevents_duplicates(): void
    {
        $business = Business::create(['name' => 'شركة وحدتين']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع', 'code' => 'Z-BR3', 'is_active' => true]);

        $unit1 = ZatcaEgsUnit::create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'EGS-A', 'egs_serial' => 'EGS-A-01']);
        $unit2 = ZatcaEgsUnit::create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'EGS-B', 'egs_serial' => 'EGS-B-01']);

        // Both units can independently start at ICV = 1
        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit1->id,
            'document_type' => 'SaleOrder', 'document_id' => 101, 'attempt_number' => 1,
            'invoice_type' => 'simplified', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0200000',
            'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash' => 'HASH-A1', 'status' => 'reported',
        ]);

        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit2->id,
            'document_type' => 'SaleOrder', 'document_id' => 102, 'attempt_number' => 1,
            'invoice_type' => 'simplified', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0200000',
            'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash' => 'HASH-B1', 'status' => 'reported',
        ]);

        // Duplicate ICV on same unit1 must fail
        $this->expectException(QueryException::class);
        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit1->id,
            'document_type' => 'SaleOrder', 'document_id' => 103, 'attempt_number' => 1,
            'invoice_type' => 'simplified', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0200000',
            'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => 'HASH-A1',
            'invoice_hash' => 'HASH-A2', 'status' => 'signed',
        ]);
    }

    public function test_active_lock_prevents_concurrent_active_documents_but_allows_reissue_after_rejection(): void
    {
        $business = Business::create(['name' => 'شركة إعادة الإصدار']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع', 'code' => 'Z-BR4', 'is_active' => true]);
        $unit = ZatcaEgsUnit::create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'EGS', 'egs_serial' => 'EGS-REISSUE']);

        // Doc 1 accepted (ICV 1)
        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit->id,
            'document_type' => 'SaleOrder', 'document_id' => 201, 'attempt_number' => 1,
            'invoice_type' => 'standard', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0100000',
            'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash' => 'HASH-1', 'status' => 'cleared',
        ]);

        // Doc 2 rejected (ICV 2)
        $doc2Rejected = ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit->id,
            'document_type' => 'SaleOrder', 'document_id' => 202, 'attempt_number' => 1,
            'invoice_type' => 'standard', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0100000',
            'uuid' => (string) Str::uuid(), 'icv' => 2, 'pih' => 'HASH-1',
            'invoice_hash' => 'HASH-2', 'status' => 'rejected',
        ]);

        // Doc 3 generated (ICV 3, PIH = HASH-2)
        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit->id,
            'document_type' => 'SaleOrder', 'document_id' => 203, 'attempt_number' => 1,
            'invoice_type' => 'standard', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0100000',
            'uuid' => (string) Str::uuid(), 'icv' => 3, 'pih' => 'HASH-2',
            'invoice_hash' => 'HASH-3', 'status' => 'cleared',
        ]);

        // Re-issue invoice 202 as attempt 2 (ICV 4, PIH = HASH-3 per V3)
        $reissued = ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit->id,
            'document_type' => 'SaleOrder', 'document_id' => 202, 'attempt_number' => 2,
            'supersedes_document_id' => $doc2Rejected->id,
            'invoice_type' => 'standard', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0100000',
            'uuid' => (string) Str::uuid(), 'icv' => 4, 'pih' => 'HASH-3',
            'invoice_hash' => 'HASH-4', 'status' => 'uncertain',
        ]);

        $this->assertSame('HASH-3', $reissued->pih);
        $this->assertSame($doc2Rejected->id, $reissued->supersededDocument->id);

        // Concurrent active attempt on invoice 202 (already 'uncertain') must fail via active_lock
        $this->expectException(QueryException::class);
        ZatcaDocument::create([
            'business_id' => $business->id, 'branch_id' => $branch->id, 'egs_unit_id' => $unit->id,
            'document_type' => 'SaleOrder', 'document_id' => 202, 'attempt_number' => 3,
            'invoice_type' => 'standard', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0100000',
            'uuid' => (string) Str::uuid(), 'icv' => 5, 'pih' => 'HASH-4',
            'invoice_hash' => 'HASH-5', 'status' => 'signed',
        ]);
    }

    public function test_enforces_composite_branch_isolation_and_prevents_deleting_used_egs_unit(): void
    {
        $b1 = Business::create(['name' => 'منشأة 1']);
        $b2 = Business::create(['name' => 'منشأة 2']);
        $br1 = Branch::create(['business_id' => $b1->id, 'name' => 'فرع 1', 'code' => 'ISO-1', 'is_active' => true]);
        $br2 = Branch::create(['business_id' => $b2->id, 'name' => 'فرع 2', 'code' => 'ISO-2', 'is_active' => true]);

        $unit1 = ZatcaEgsUnit::create(['business_id' => $b1->id, 'branch_id' => $br1->id, 'name' => 'U1', 'egs_serial' => 'ISO-EGS-1']);

        // Cross-business/branch mismatch must fail at DB foreign key level
        try {
            ZatcaDocument::create([
                'business_id' => $b2->id, 'branch_id' => $br2->id, 'egs_unit_id' => $unit1->id,
                'document_type' => 'SaleOrder', 'document_id' => 301, 'attempt_number' => 1,
                'invoice_type' => 'simplified', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0200000',
                'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => ZatcaEgsUnit::INITIAL_PIH,
                'invoice_hash' => 'HASH-ISO', 'status' => 'signed',
            ]);
            $this->fail('Expected QueryException for cross-business EGS unit linkage.');
        } catch (QueryException) {
            // Expected
        }

        // Valid document blocks deleting EGS unit (RESTRICT)
        ZatcaDocument::create([
            'business_id' => $b1->id, 'branch_id' => $br1->id, 'egs_unit_id' => $unit1->id,
            'document_type' => 'SaleOrder', 'document_id' => 302, 'attempt_number' => 1,
            'invoice_type' => 'simplified', 'invoice_type_code' => '388', 'invoice_type_subcode' => '0200000',
            'uuid' => (string) Str::uuid(), 'icv' => 1, 'pih' => ZatcaEgsUnit::INITIAL_PIH,
            'invoice_hash' => 'HASH-VALID', 'status' => 'reported',
        ]);

        $this->expectException(QueryException::class);
        $unit1->delete();
    }

    public function test_icv_is_not_consumed_on_transaction_rollback_and_taxes_support_zatca_categories(): void
    {
        $business = Business::create(['name' => 'شركة التراجع']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع', 'code' => 'Z-BR5', 'is_active' => true]);
        $unit = ZatcaEgsUnit::create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'EGS-RB', 'egs_serial' => 'EGS-RB-01']);

        try {
            DB::transaction(function () use ($unit): void {
                $locked = ZatcaEgsUnit::where('id', $unit->id)->lockForUpdate()->firstOrFail();
                $locked->update(['icv_counter' => 1]);
                throw new RuntimeException('Simulated pre-commit failure');
            });
        } catch (RuntimeException) {
            // Expected
        }

        $this->assertSame(0, $unit->fresh()->icv_counter);

        $tax = Tax::create([
            'name'                        => 'ضريبة معفاة',
            'rate'                        => 0,
            'type'                        => 'percentage',
            'tax_type'                    => 'vat_output',
            'zatca_category_code'         => 'E',
            'zatca_exemption_reason_code' => 'VATEX-SA-29',
            'zatca_exemption_reason'      => 'Financial services',
            'is_active'                   => true,
        ]);

        $this->assertSame('E', $tax->zatca_category_code);
        $this->assertSame('VATEX-SA-29', $tax->zatca_exemption_reason_code);
    }
}
