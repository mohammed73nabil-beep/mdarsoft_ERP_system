<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\DocumentSequence;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\DocumentSequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InvoiceNumberingSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        Permission::findOrCreate('business.view', 'web');
        Permission::findOrCreate('business.edit', 'web');

        $user = User::factory()->create();
        $user->givePermissionTo(['business.view', 'business.edit']);

        return $user;
    }

    public function test_unauthorized_user_cannot_access_or_modify_invoice_sequences(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/settings/invoices')->assertForbidden();
        $this->actingAs($user)->post('/settings/invoices', [])->assertForbidden();
    }

    public function test_can_create_update_and_use_document_sequence_with_service(): void
    {
        $user = $this->createAuthorizedUser();
        $business = Business::create(['name' => 'منشأة الترقيم']);
        $branch = Branch::create(['business_id' => $business->id, 'name' => 'فرع رئيسي', 'code' => 'BR-1', 'is_active' => true]);
        $fy = FiscalYear::create(['business_id' => $business->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'open']);

        $this->actingAs($user)->post('/settings/invoices', [
            'branch_id'      => $branch->id,
            'fiscal_year_id' => $fy->id,
            'doc_type'       => 'sale_invoice',
            'prefix'         => 'SINV',
            'last_number'    => 0,
            'padding'        => 4,
        ])->assertRedirect();

        $seq = DocumentSequence::firstOrFail();
        $nextNumber = app(DocumentSequenceService::class)->getNextNumber($branch->id, $fy->id, 'sale_invoice');
        $this->assertSame('SINV-0001', $nextNumber);

        // Cannot decrease last_number below 1
        $this->actingAs($user)->put("/settings/invoices/{$seq->id}", [
            'prefix'      => 'SINV',
            'last_number' => 0,
            'padding'     => 4,
        ])->assertSessionHasErrors('last_number');

        // Cannot delete used sequence
        $this->actingAs($user)->delete("/settings/invoices/{$seq->id}")->assertSessionHasErrors('sequence');
    }

    public function test_can_delete_unused_sequence_and_isolates_businesses(): void
    {
        $user = $this->createAuthorizedUser();
        $b1 = Business::create(['name' => 'منشأة 1']);
        $b2 = Business::create(['name' => 'منشأة 2']);

        $br1 = Branch::create(['business_id' => $b1->id, 'name' => 'فرع 1', 'code' => 'BR-1', 'is_active' => true]);
        $br2 = Branch::create(['business_id' => $b2->id, 'name' => 'فرع 2', 'code' => 'BR-2', 'is_active' => true]);

        $fy1 = FiscalYear::create(['business_id' => $b1->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'open']);
        $fy2 = FiscalYear::create(['business_id' => $b2->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'open']);

        $unused = DocumentSequence::create([
            'branch_id' => $br1->id, 'fiscal_year_id' => $fy1->id,
            'doc_type' => 'quotation', 'prefix' => 'QUO', 'last_number' => 0, 'padding' => 5,
        ]);

        $other = DocumentSequence::create([
            'branch_id' => $br2->id, 'fiscal_year_id' => $fy2->id,
            'doc_type' => 'quotation', 'prefix' => 'QUO', 'last_number' => 0, 'padding' => 5,
        ]);

        $this->actingAs($user)->delete("/settings/invoices/{$unused->id}")->assertRedirect();
        $this->assertDatabaseMissing('document_sequences', ['id' => $unused->id]);

        // Cross-business isolation
        $this->actingAs($user)->delete("/settings/invoices/{$other->id}")->assertForbidden();
    }
}
