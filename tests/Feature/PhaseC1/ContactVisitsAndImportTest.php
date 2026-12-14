<?php

namespace Tests\Feature\PhaseC1;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactLedgerEntry;
use App\Models\ContactVisit;
use App\Models\FiscalYear;
use App\Models\Representative;
use App\Models\SaleOrder;
use App\Models\SellingPriceGroup;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Database\Seeders\PhaseASeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tests\Traits\CreatesAdminUser;

class ContactVisitsAndImportTest extends TestCase
{
    use RefreshDatabase, CreatesAdminUser;

    private FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PhaseASeeder::class);
        $this->seed(\Database\Seeders\ChartOfAccountsSeeder::class);

        $this->fiscalYear = FiscalYear::first() ?? FiscalYear::create([
            'name'       => '2026',
            'start_date' => '2026-01-01',
            'end_date'   => '2026-12-31',
            'status'     => 'open',
        ]);
    }

    public function test_upcoming_visits_report_permissions_kpis_filtering_and_csv_export(): void
    {
        $admin = $this->createAdminUser();

        $noPermUser = User::factory()->create();
        $supplierOnlyUser = User::factory()->create();
        $supplierOnlyUser->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.suppliers.view']));

        $visitsViewer = User::factory()->create();
        $visitsViewer->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.upcoming_visits_report.view']));

        $this->actingAs($noPermUser)->get('/contacts/reports/upcoming-visits')->assertForbidden();
        $this->actingAs($supplierOnlyUser)->get('/contacts/reports/upcoming-visits')->assertForbidden();

        $today = Carbon::today()->toDateString();
        $yesterday = Carbon::today()->subDays(2)->toDateString();
        $in3Days = Carbon::today()->addDays(3)->toDateString();

        $rep = Representative::create(['name' => 'مندوب الميدان', 'commission_rate' => 0, 'is_active' => true]);
        $group = ContactGroup::create(['name' => 'عملاء التجزئة', 'type' => 'customer', 'discount_percent' => 0]);

        $overdueCustomer = Contact::factory()->customer()->create([
            'name'              => '=SUM(1+1) عميل متأخر',
            'next_visit_date'   => $yesterday,
            'next_visit_notes'  => 'تحصيل دفعة',
            'representative_id' => $rep->id,
            'contact_group_id'  => $group->id,
        ]);

        Contact::factory()->customer()->create([
            'name'            => 'عميل اليوم',
            'next_visit_date' => $today,
        ]);

        Contact::factory()->customer()->create([
            'name'            => 'عميل خلال أسبوع',
            'next_visit_date' => $in3Days,
        ]);

        Contact::factory()->customer()->create([
            'name'            => 'عميل بلا موعد',
            'next_visit_date' => null,
        ]);

        // Inactive customer and supplier-only must NOT appear
        Contact::factory()->customer()->create(['is_active' => false, 'next_visit_date' => $yesterday]);
        Contact::factory()->supplier()->create(['next_visit_date' => $yesterday]);

        $branch = Branch::first() ?? Branch::factory()->create();
        $warehouse = Warehouse::first() ?? Warehouse::factory()->create(['branch_id' => $branch->id]);
        SaleOrder::factory()->create([
            'contact_id'     => $overdueCustomer->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'date'           => '2026-01-10',
        ]);

        $response = $this->actingAs($visitsViewer)->get('/contacts/reports/upcoming-visits');
        $response->assertOk()->assertInertia(fn ($page) => $page->component('Contacts/Reports/UpcomingVisits'));

        $props = $response->viewData('page')['props'];
        $this->assertEquals(1, $props['kpis']['overdue_count']);
        $this->assertEquals(1, $props['kpis']['today_count']);
        $this->assertEquals(1, $props['kpis']['upcoming_7_days_count']);
        $this->assertEquals(1, $props['kpis']['no_appointment_count']);
        $this->assertCount(4, $props['visits']['data']);

        // Overdue filter + representative filter
        $filtered = $this->actingAs($admin)->get("/contacts/reports/upcoming-visits?visit_status=overdue&representative_id={$rep->id}");
        $filtered->assertOk();
        $filteredRows = $filtered->viewData('page')['props']['visits']['data'];
        $this->assertCount(1, $filteredRows);
        $this->assertEquals($overdueCustomer->id, $filteredRows[0]['id']);
        $this->assertEquals('2026-01-10', $filteredRows[0]['last_sale_date']);
        $this->assertEquals('overdue', $filteredRows[0]['visit_status_key']);

        // CSV Export & Formula Injection sanitization
        $csvRes = $this->actingAs($admin)->get('/contacts/reports/upcoming-visits?export=csv&visit_status=overdue');
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString("'=SUM(1+1) عميل متأخر", $csvContent);
    }

    public function test_log_visit_updates_contact_and_returns_history_with_branch_and_type_guards(): void
    {
        $branch1 = Branch::factory()->create(['name' => 'الفرع الرئيسي']);
        $branch2 = Branch::factory()->create(['name' => 'الفرع الثاني']);

        $viewOnlyUser = User::factory()->create(['branch_id' => $branch1->id]);
        $viewOnlyUser->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.view']));

        $branch1User = User::factory()->create(['branch_id' => $branch1->id]);
        $branch1User->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.upcoming_visits_report.view']));

        $customer = Contact::factory()->customer()->create();
        $supplier = Contact::factory()->supplier()->create();

        // View-only user cannot log a visit
        $this->actingAs($viewOnlyUser)->post("/contacts/{$customer->id}/visits", [
            'visited'         => true,
            'visit_date'      => '2026-05-01',
            'next_visit_date' => '2026-05-08',
        ])->assertForbidden();

        // Branch-restricted user cannot log visit on branch2
        $this->actingAs($branch1User)->post("/contacts/{$customer->id}/visits", [
            'visited'         => true,
            'visit_date'      => '2026-05-01',
            'next_visit_date' => '2026-05-08',
            'branch_id'       => $branch2->id,
        ])->assertForbidden();

        // Cannot log customer visit for supplier-only contact
        $this->actingAs($branch1User)->post("/contacts/{$supplier->id}/visits", [
            'visited'         => true,
            'visit_date'      => '2026-05-01',
            'next_visit_date' => '2026-05-08',
        ])->assertStatus(422);

        // Authorized visit log succeeds & updates both contact_visits and contacts summary fields
        $this->actingAs($branch1User)->post("/contacts/{$customer->id}/visits", [
            'visited'            => true,
            'visit_date'         => '2026-05-01',
            'visit_notes'        => 'تم استعراض الأجهزة الجديدة',
            'follow_up_interval' => 7,
            'follow_up_unit'     => 'day',
            'next_visit_date'    => '2026-05-08',
            'next_visit_notes'   => 'متابعة عرض السعر',
            'branch_id'          => $branch1->id,
        ])->assertSessionHas('success');

        $customer->refresh();
        $this->assertEquals('2026-05-01', $customer->last_visit_date?->toDateString());
        $this->assertEquals('2026-05-08', $customer->next_visit_date?->toDateString());
        $this->assertEquals('متابعة عرض السعر', $customer->next_visit_notes);
        $this->assertEquals($branch1->id, $customer->last_visit_branch_id);

        $this->assertDatabaseHas('contact_visits', [
            'contact_id'         => $customer->id,
            'branch_id'          => $branch1->id,
            'visited'            => 1,
            'visit_notes'        => 'تم استعراض الأجهزة الجديدة',
            'follow_up_interval' => 7,
            'follow_up_unit'     => 'day',
        ]);

        // Visit history JSON endpoint
        $this->actingAs($branch1User)
            ->getJson("/contacts/{$customer->id}/visits")
            ->assertOk()
            ->assertJsonCount(1, 'visits')
            ->assertJsonPath('visits.0.visit_notes', 'تم استعراض الأجهزة الجديدة');
    }

    public function test_contact_import_permissions_template_dry_run_and_atomic_rollback(): void
    {
        $noPermUser = User::factory()->create();
        $viewOnlyUser = User::factory()->create();
        $viewOnlyUser->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.view']));

        $importUser = User::factory()->create();
        $importUser->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.import.view']));

        $this->actingAs($noPermUser)->get('/contacts/import')->assertForbidden();
        $this->actingAs($viewOnlyUser)->get('/contacts/import')->assertForbidden();
        $this->actingAs($viewOnlyUser)->get('/contacts/import/template')->assertForbidden();

        // Index & Template download succeed for authorized user
        $this->actingAs($importUser)
            ->get('/contacts/import')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Contacts/Import'));

        $tplResponse = $this->actingAs($importUser)->get('/contacts/import/template');
        $tplResponse->assertOk();
        $tplCsv = $tplResponse->streamedContent();
        $this->assertStringContainsString('نوع جهة الاتصال', $tplCsv);
        $this->assertStringContainsString('مجموعة أسعار البيع', $tplCsv);

        // Invalid CSV (row 1 ok, row 2 missing phone) fails dry-run and commits zero records atomically
        $header = implode(',', array_fill(0, 29, 'col'));
        $badCsvContent = implode("\n", [
            $header,
            '1,السيد,سالم,,الحربي,,CUS-IMP-1,,0,,,2000,salem@test.sa,0550001111,,,,,,,,,,,,,,',
            '2,,مورد بدون هاتف,,,,,,,,,,,,,,,,,,,,,,,,,,',
        ]);
        $badFile = UploadedFile::fake()->createWithContent('bad_contacts.csv', $badCsvContent);

        $this->actingAs($importUser)
            ->postJson('/contacts/import/dry-run', ['file' => $badFile])
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('valid_rows', 1)
            ->assertJsonPath('error_count', 1);

        $badFileForImport = UploadedFile::fake()->createWithContent('bad_contacts.csv', $badCsvContent);
        $this->actingAs($importUser)
            ->postJson('/contacts/import', ['file' => $badFileForImport])
            ->assertStatus(422);

        $this->assertDatabaseMissing('contacts', ['code' => 'CUS-IMP-1']);
    }

    public function test_contact_import_creates_all_29_fields_reps_and_opening_balance_ledger(): void
    {
        $importUser = User::factory()->create();
        $importUser->givePermissionTo(Permission::firstOrCreate(['name' => 'contacts.import.view']));

        $priceGroup = SellingPriceGroup::create(['name' => 'جملة VIP', 'is_active' => true]);

        $header = implode(',', array_fill(0, 29, 'col'));
        $row1 = '1,السيد,خالد,سعيد,المالكي,,,300111222333444,750,,,10000,khaled@test.sa,0557778889,0557778880,0114445556,الرياض,الرياض,السعودية,حي الملز,بجوار المسجد,11564,1990-01-15,ملاحظة1,ملاحظة2,ملاحظة3,ملاحظة4,جملة VIP,مندوب استيراد جديد';
        $row2 = '2,شركة,شركة النور,,,النور للتقنية,SUP-IMP-01,310555666777888,1200,30,days,0,info@noor.sa,0509998887,,,جدة,مكة,السعودية,شارع التحلية,,,,,,,,,,';
        $row3 = '3,,شريك مزدوج,,,مؤسسة الشريك,,310000111222333,0,,,5000,,0531112223,,,,,,,,,,,,,,,';

        $csv = "\xEF\xBB\xBF" . implode("\r\n", [$header, $row1, $row2, $row3]);
        $file = UploadedFile::fake()->createWithContent('contacts_valid.csv', $csv);

        $this->actingAs($importUser)
            ->postJson('/contacts/import', ['file' => $file])
            ->assertOk()
            ->assertJsonPath('imported_count', 3);

        // Customer check
        $customer = Contact::where('name', 'خالد')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('customer', $customer->type);
        $this->assertEquals('السيد', $customer->title);
        $this->assertEquals('سعيد', $customer->middle_name);
        $this->assertEquals('المالكي', $customer->last_name);
        $this->assertEquals('0114445556', $customer->landline);
        $this->assertEquals('الرياض', $customer->city);
        $this->assertEquals('1990-01-15', $customer->dob?->toDateString());
        $this->assertEquals('ملاحظة1', $customer->custom_field1);
        $this->assertEquals('ملاحظة4', $customer->custom_field4);
        $this->assertEquals($priceGroup->id, $customer->selling_price_group_id);
        $this->assertStringStartsWith('CUS-', $customer->code);

        // Auto-created representative with 0% commission
        $newRep = Representative::where('name', 'مندوب استيراد جديد')->first();
        $this->assertNotNull($newRep);
        $this->assertEquals('0.00', $newRep->commission_rate);
        $this->assertEquals($newRep->id, $customer->representative_id);

        // Customer opening balance ledger entry (debit 750) + GL entry
        $this->assertDatabaseHas('contact_ledger_entries', [
            'contact_id'     => $customer->id,
            'reference_type' => 'opening_balance',
            'debit'          => '750.0000',
            'credit'         => '0.0000',
        ]);
        $custLedger = ContactLedgerEntry::where('contact_id', $customer->id)
            ->where('reference_type', 'opening_balance')
            ->firstOrFail();
        $this->assertNotNull($custLedger->journal_entry_id);
        $this->assertDatabaseHas('journal_entries', [
            'id'               => $custLedger->journal_entry_id,
            'journalable_type' => 'Contact',
            'journalable_id'   => $customer->id,
            'entry_subtype'    => 'contact_opening_balance',
            'status'           => 'posted',
        ]);

        // Supplier check
        $supplier = Contact::where('code', 'SUP-IMP-01')->first();
        $this->assertNotNull($supplier);
        $this->assertEquals('supplier', $supplier->type);
        $this->assertEquals('النور للتقنية', $supplier->business_name);
        $this->assertEquals(30, $supplier->pay_term_number);
        $this->assertEquals('days', $supplier->pay_term_type);
        $this->assertDatabaseHas('contact_ledger_entries', [
            'contact_id'     => $supplier->id,
            'reference_type' => 'opening_balance',
            'debit'          => '0.0000',
            'credit'         => '1200.0000',
        ]);
        $supLedger = ContactLedgerEntry::where('contact_id', $supplier->id)
            ->where('reference_type', 'opening_balance')
            ->firstOrFail();
        $this->assertNotNull($supLedger->journal_entry_id);
        $this->assertDatabaseHas('journal_entries', [
            'id'               => $supLedger->journal_entry_id,
            'journalable_type' => 'Contact',
            'journalable_id'   => $supplier->id,
            'entry_subtype'    => 'contact_opening_balance',
            'status'           => 'posted',
        ]);

        // Both check
        $both = Contact::where('name', 'شريك مزدوج')->first();
        $this->assertNotNull($both);
        $this->assertEquals('both', $both->type);
        $this->assertStringStartsWith('CON-', $both->code);
    }
}
