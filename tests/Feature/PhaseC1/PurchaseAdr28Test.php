<?php

namespace Tests\Feature\PhaseC1;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Contact;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchasePayment;
use App\Models\Treasury;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * ADR-28 — حقول فاتورة الشراء الموسّعة
 * يختبر:
 *  - خصم السطر بالمبلغ
 *  - خصم السطر بالنسبة المئوية
 *  - خصم الفاتورة بالمبلغ (discount_type=fixed)
 *  - خصم الفاتورة بالنسبة (discount_type=percentage)
 *  - مصاريف الشحن تدخل في الإجمالي
 *  - دفعة فورية عند الحفظ (initial_payment)
 *  - حقول الرأس الجديدة تُحفظ صحيحة
 *  - حقول السطر الجديدة تُحفظ صحيحة
 */
class PurchaseAdr28Test extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected Warehouse $warehouse;
    protected FiscalYear $fiscalYear;
    protected User $user;
    protected Unit $unit;
    protected Contact $supplier;
    protected PaymentMethod $paymentMethod;
    protected PurchaseService $service;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Business::factory()->create();
        $this->branch      = Branch::factory()->create();
        $this->warehouse   = Warehouse::factory()->create(['branch_id' => $this->branch->id]);
        $this->fiscalYear  = FiscalYear::factory()->create(['status' => 'open']);
        $this->unit        = Unit::factory()->create();
        $this->user        = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->supplier    = Contact::factory()->supplier()->create();
        $this->paymentMethod = PaymentMethod::factory()->create(['type' => 'cash']);
        $this->product     = Product::factory()->create([
            'tracking_type' => 'none',
            'unit_id'       => $this->unit->id,
            'cost_price'    => 1000,
        ]);

        $this->actingAs($this->user);
        $this->service = app(PurchaseService::class);
    }

    /* ── helper ─────────────────────────────────────────────────── */
    private function basePayload(array $lineOverrides = [], array $headerOverrides = []): array
    {
        return array_merge([
            'contact_id'     => $this->supplier->id,
            'branch_id'      => $this->branch->id,
            'warehouse_id'   => $this->warehouse->id,
            'date'           => now()->toDateString(),
            'fiscal_year_id' => $this->fiscalYear->id,
            'notes'          => null,
        ], $headerOverrides, [
            'lines' => [array_merge([
                'product_id'      => $this->product->id,
                'variation_id'    => null,
                'quantity'        => 10,
                'unit_id'         => $this->unit->id,
                'unit_cost'       => 1000,
                'discount_amount' => 0,
                'discount_percent'=> 0,
                'tax_amount'      => 0,
                'total_amount'    => 10000,
                'profit_margin'   => 0,
                'selling_price_inc_tax' => 0,
            ], $lineOverrides)],
        ]);
    }

    /* ═══════════════════════════════════════════════════════════
       1. خصم السطر — مبلغ ثابت
    ══════════════════════════════════════════════════════════════ */
    public function test_line_discount_fixed_amount_reduces_total(): void
    {
        // qty=10, cost=1000, discountAmt=500 → subtotal=9500, tax=0, total=9500
        $order = $this->service->create($this->basePayload([
            'discount_amount' => 500,
            'total_amount'    => 9500,
        ]));

        $this->assertEquals(9500, (float) $order->total_amount);
        $this->assertEquals(500,  (float) $order->discount_amount);
        $line = $order->lines->first();
        $this->assertEquals(500, (float) $line->discount_amount);
        $this->assertEquals(0,   (float) $line->discount_percent); // لم تُحدَّد
    }

    /* ═══════════════════════════════════════════════════════════
       2. خصم السطر — نسبة مئوية
    ══════════════════════════════════════════════════════════════ */
    public function test_line_discount_percent_calculates_amount(): void
    {
        // qty=10, cost=1000, discountPct=10% → discountAmt=1000, subtotal=9000, total=9000
        $order = $this->service->create($this->basePayload([
            'discount_amount'  => 0,
            'discount_percent' => 10,
            'tax_amount'       => 0,
            'total_amount'     => 0, // سيُحسب
        ]));

        $this->assertEquals(1000, (float) $order->discount_amount);
        $this->assertEquals(9000, (float) $order->total_amount);
        $line = $order->lines->first();
        $this->assertEquals(10, (float) $line->discount_percent);
        $this->assertEquals(1000, (float) $line->discount_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       3. خصم الفاتورة — مبلغ ثابت (invoice-level, fixed)
    ══════════════════════════════════════════════════════════════ */
    public function test_invoice_discount_fixed_reduces_total(): void
    {
        // subtotal=10000, invoiceDiscount=1000 → total=9000
        $order = $this->service->create($this->basePayload([], [
            'discount_type' => 'fixed',
            'discount_rate' => 1000,
        ]));

        $this->assertEquals(9000, (float) $order->total_amount);
        $this->assertEquals('fixed', $order->discount_type);
        $this->assertEquals(1000, (float) $order->discount_rate);
        // discount_amount في الـ header يجمع خصم الأسطر + خصم الفاتورة
        $this->assertEquals(1000, (float) $order->discount_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       4. خصم الفاتورة — نسبة مئوية
    ══════════════════════════════════════════════════════════════ */
    public function test_invoice_discount_percentage_reduces_total(): void
    {
        // subtotal=10000, invoiceDiscount=5% → discountAmt=500, total=9500
        $order = $this->service->create($this->basePayload([], [
            'discount_type' => 'percentage',
            'discount_rate' => 5,
        ]));

        $this->assertEquals(9500, (float) $order->total_amount);
        $this->assertEquals('percentage', $order->discount_type);
        $this->assertEquals(5, (float) $order->discount_rate);
        $this->assertEquals(500, (float) $order->discount_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       5. مصاريف الشحن تُضاف للإجمالي
    ══════════════════════════════════════════════════════════════ */
    public function test_shipping_charges_added_to_total(): void
    {
        // subtotal=10000, shipping=300 → total=10300
        $order = $this->service->create($this->basePayload([], [
            'shipping_charges' => 300,
            'shipping_details' => 'DHL Express',
            'shipping_address' => 'Riyadh, SA',
        ]));

        $this->assertEquals(10300,          (float) $order->total_amount);
        $this->assertEquals(300,            (float) $order->shipping_charges);
        $this->assertEquals('DHL Express',  $order->shipping_details);
        $this->assertEquals('Riyadh, SA',   $order->shipping_address);
    }

    /* ═══════════════════════════════════════════════════════════
       6. خصم فاتورة + شحن معاً
    ══════════════════════════════════════════════════════════════ */
    public function test_invoice_discount_and_shipping_combined(): void
    {
        // subtotal=10000, invoiceDiscount=1000(fixed), shipping=200 → total=9200
        $order = $this->service->create($this->basePayload([], [
            'discount_type'    => 'fixed',
            'discount_rate'    => 1000,
            'shipping_charges' => 200,
        ]));

        $this->assertEquals(9200, (float) $order->total_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       7. حقول شروط الدفع تُحفظ صحيحة
    ══════════════════════════════════════════════════════════════ */
    public function test_payment_term_fields_are_saved(): void
    {
        $order = $this->service->create($this->basePayload([], [
            'payment_term_number' => 30,
            'payment_term_type'   => 'days',
        ]));

        $this->assertEquals(30,     $order->payment_term_number);
        $this->assertEquals('days', $order->payment_term_type);
    }

    /* ═══════════════════════════════════════════════════════════
       8. حقل الوثيقة يُحفظ صحيحاً
    ══════════════════════════════════════════════════════════════ */
    public function test_document_path_is_saved(): void
    {
        $order = $this->service->create($this->basePayload([], [
            'document' => 'purchases/documents/2025/invoice.pdf',
        ]));

        $this->assertEquals('purchases/documents/2025/invoice.pdf', $order->document);
    }

    /* ═══════════════════════════════════════════════════════════
       9. حقول سطر الفاتورة الجديدة تُحفظ
    ══════════════════════════════════════════════════════════════ */
    public function test_line_new_fields_are_saved(): void
    {
        $order = $this->service->create($this->basePayload([
            'discount_percent'      => 5,
            'profit_margin'         => 20,
            'selling_price_inc_tax' => 1380,
        ]));

        $line = $order->lines->first();
        $this->assertEquals(5,    (float) $line->discount_percent);
        $this->assertEquals(20,   (float) $line->profit_margin);
        $this->assertEquals(1380, (float) $line->selling_price_inc_tax);
    }

    /* ═══════════════════════════════════════════════════════════
       10. دفعة فورية عند الحفظ (initial_payment)
    ══════════════════════════════════════════════════════════════ */
    public function test_initial_payment_creates_payment_and_updates_paid_amount(): void
    {
        $order = $this->service->create($this->basePayload([], [
            'initial_payment' => [
                'amount'            => 3000,
                'date'              => now()->toDateString(),
                'payment_method_id' => $this->paymentMethod->id,
                'treasury_id'       => null,
                'bank_account_id'   => null,
                'reference'         => 'CHK-001',
                'notes'             => 'دفعة أولى',
            ],
        ]));

        $this->assertEquals(1, $order->payments()->count());
        $this->assertEquals(3000,      (float) $order->paid_amount);
        $this->assertEquals('partial', $order->payment_status);

        $payment = $order->payments()->first();
        $this->assertEquals(3000,    (float) $payment->amount);
        $this->assertEquals('CHK-001', $payment->reference);
    }

    /* ═══════════════════════════════════════════════════════════
       11. دفعة فورية بالكامل → payment_status = paid
    ══════════════════════════════════════════════════════════════ */
    public function test_initial_payment_full_marks_order_as_paid(): void
    {
        $order = $this->service->create($this->basePayload([], [
            'initial_payment' => [
                'amount'            => 10000, // مساوٍ للإجمالي
                'date'              => now()->toDateString(),
                'payment_method_id' => $this->paymentMethod->id,
            ],
        ]));

        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals(10000,  (float) $order->paid_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       12. بدون initial_payment لا تُنشأ دفعة
    ══════════════════════════════════════════════════════════════ */
    public function test_no_initial_payment_creates_no_payment(): void
    {
        $order = $this->service->create($this->basePayload());

        $this->assertEquals(0,       $order->payments()->count());
        $this->assertEquals(0,       (float) $order->paid_amount);
        $this->assertEquals('unpaid', $order->payment_status);
    }

    /* ═══════════════════════════════════════════════════════════
       13. خصم السطر % + خصم الفاتورة % + شحن معاً
    ══════════════════════════════════════════════════════════════ */
    public function test_combined_line_percent_invoice_percent_and_shipping(): void
    {
        // qty=10, cost=1000 → gross=10000
        // lineDiscount=10% → lineDiscAmt=1000, lineSubtotal=9000
        // invoiceDiscount=5% of lineSubtotal(9000) → 450
        // shipping=150
        // total = 9000 - 450 + 150 = 8700
        $order = $this->service->create($this->basePayload(
            ['discount_percent' => 10, 'discount_amount' => 0],
            [
                'discount_type'    => 'percentage',
                'discount_rate'    => 5,
                'shipping_charges' => 150,
            ]
        ));

        $this->assertEquals(8700, (float) $order->total_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       14. خصم السطر بالمبلغ لا يُعيد حساب النسبة
    ══════════════════════════════════════════════════════════════ */
    public function test_line_discount_amount_takes_precedence_over_percent(): void
    {
        // إذا أُعطي كلاهما → discount_amount له الأولوية (percent=0 بعد الحساب في الـ service)
        $order = $this->service->create($this->basePayload([
            'discount_amount'  => 800,  // هذا يأخذ الأولوية
            'discount_percent' => 20,   // يُتجاهل لأن discount_amount > 0
        ]));

        $line = $order->lines->first();
        // الـ service تستخدم discount_amount عندما > 0 مهما كان discount_percent
        $this->assertEquals(800, (float) $line->discount_amount);
        // الإجمالي = 10000 - 800 = 9200
        $this->assertEquals(9200, (float) $order->total_amount);
    }

    /* ═══════════════════════════════════════════════════════════
       15. HTTP: POST /purchases يقبل الحقول الجديدة
    ══════════════════════════════════════════════════════════════ */
    public function test_http_store_accepts_adr28_fields(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\HandleInertiaRequests::class);

        // منح المستخدم صلاحية إنشاء فاتورة مشتريات + تحديث cache Spatie
        $perm = Permission::firstOrCreate(['name' => 'purchases.create.view', 'guard_name' => 'web']);
        $this->user->givePermissionTo($perm);
        // إعادة تحميل المستخدم من قاعدة البيانات لتجديد cache الصلاحيات
        $this->user = $this->user->fresh();
        $this->actingAs($this->user);

        $response = $this->post('/purchases', [
            'contact_id'          => $this->supplier->id,
            'branch_id'           => $this->branch->id,
            'warehouse_id'        => $this->warehouse->id,
            'date'                => now()->toDateString(),
            'discount_type'       => 'fixed',
            'discount_rate'       => 500,
            'shipping_charges'    => 100,
            'shipping_details'    => 'SMSA',
            'payment_term_number' => 14,
            'payment_term_type'   => 'days',
            'lines' => [[
                'product_id'           => $this->product->id,
                'quantity'             => 5,
                'unit_cost'            => 1000,
                'discount_amount'      => 0,
                'discount_percent'     => 0,
                'tax_amount'           => 0,
                'profit_margin'        => 15,
                'selling_price_inc_tax'=> 1200,
                'total_amount'         => 5000,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('purchase_orders', [
            'discount_type'       => 'fixed',
            'discount_rate'       => 500,
            'shipping_charges'    => 100,
            'shipping_details'    => 'SMSA',
            'payment_term_number' => 14,
            'payment_term_type'   => 'days',
        ]);
        $this->assertDatabaseHas('purchase_order_lines', [
            'profit_margin'         => 15,
            'selling_price_inc_tax' => 1200,
        ]);
    }
}
