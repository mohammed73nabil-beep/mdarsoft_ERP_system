<?php

namespace Tests\Feature\PhaseC2;

use App\Models\Branch;
use App\Models\Contact;
use App\Models\Discount;
use App\Models\FiscalYear;
use App\Models\PaymentMethod;
use App\Models\PosSession;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\Representative;
use App\Models\SaleDraft;
use App\Models\SaleOrder;
use App\Models\ShippingCompany;
use App\Models\Tax;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PosCheckoutService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * اختبارات حساب الضريبة في POS — الخادم كمصدر حقيقة وحيد
 *
 * الحالات الأربع:
 *   1. منتج بضريبة 15% غير شاملة (exclusive)
 *   2. منتج بضريبة 15% شاملة (inclusive)
 *   3. منتج بلا ضريبة (tax_id=null)
 *   4. خصم + ضريبة exclusive
 */
class PosTaxCalculationTest extends TestCase
{
    use RefreshDatabase;

    private User          $cashier;
    private PosSession    $session;
    private PaymentMethod $cashMethod;
    private Tax           $tax15;

    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء الصلاحيات المطلوبة
        $requiredPermissions = [
            'sales.create.view',
            'pos.checkout',
            'pos.discount',
        ];
        $permModels = [];
        foreach ($requiredPermissions as $perm) {
            $permModels[] = Permission::findOrCreate($perm, 'web');
        }

        // بيانات أساسية
        $branch    = Branch::factory()->create();
        $warehouse = Warehouse::factory()->create(['branch_id' => $branch->id]);
        $treasury  = Treasury::factory()->create(['branch_id' => $branch->id]);
        $fy        = FiscalYear::factory()->create(['status' => 'open']);

        $this->cashier = User::factory()->create(['branch_id' => $branch->id]);
        $this->cashier->givePermissionTo($permModels);

        $this->session = PosSession::factory()->create([
            'user_id'        => $this->cashier->id,
            'branch_id'      => $branch->id,
            'warehouse_id'   => $warehouse->id,
            'treasury_id'    => $treasury->id,
            'fiscal_year_id' => $fy->id,
            'status'         => 'open',
        ]);

        $this->cashMethod = PaymentMethod::factory()->create(['type' => 'cash', 'is_active' => true]);

        // ضريبة 15%
        $this->tax15 = Tax::factory()->create(['rate' => 15.00, 'type' => 'percentage', 'is_active' => true]);
    }

    /**
     * مساعد: بناء منتج بمخزون كافٍ
     */
    private function makeProduct(array $overrides = []): Product
    {
        $product = Product::factory()->create(array_merge([
            'tracking_type' => 'none',
            'selling_price' => 100.00,
            'min_selling_price' => 0,
            'tax_id'   => null,
            'tax_type' => 'exclusive',
        ], $overrides));

        // إضافة رصيد مخزني كافٍ
        \App\Models\StockBalance::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->session->warehouse_id,
            'quantity'     => 100,
        ]);

        return $product;
    }

    /**
     * مساعد: تنفيذ checkout عبر PosCheckoutService مباشرة
     */
    private function doCheckout(Product $product, float $qty, float $unitPrice, array $lineExtra = []): SaleOrder
    {
        $service = app(PosCheckoutService::class);

        $data = [
            'pos_session_id' => $this->session->id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => $qty,
                'unit_price' => $unitPrice,
                ...$lineExtra,
            ]],
            'payments' => [[
                'payment_method_id' => $this->cashMethod->id,
                'amount'            => 9999, // كاش: نضع مبلغاً أكبر (الباقي = فكة)
            ]],
        ];

        return $service->checkout($data, $this->cashier);
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 1: ضريبة 15% غير شاملة (exclusive)
    // السعر 100، الكمية 2 → صافي = 200، ضريبة = 30، إجمالي = 230
    // ══════════════════════════════════════════════════════════════════════
    public function test_exclusive_tax_15_calculated_server_side(): void
    {
        $product = $this->makeProduct([
            'tax_id'       => $this->tax15->id,
            'tax_type'     => 'exclusive',
            'selling_price' => 100.00,
        ]);

        $order = $this->doCheckout($product, 2, 100.00);

        $order->refresh();

        $this->assertEquals(200.00, (float) $order->subtotal,       'subtotal يجب أن يكون 200');
        $this->assertEquals(30.00,  (float) $order->tax_amount,     'tax_amount يجب أن يكون 30 (200×15%)');
        $this->assertEquals(230.00, (float) $order->total_amount,   'total_amount يجب أن يكون 230');
        // paid_amount لا يتجاوز total_amount
        $this->assertLessThanOrEqual((float) $order->total_amount, (float) $order->paid_amount,
            'paid_amount يجب ألا يتجاوز total_amount');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 2: ضريبة 15% شاملة (inclusive)
    // السعر 115 (شامل)، الكمية 1 → إجمالي = 115، ضريبة = 115×15/115 = 15، صافي قبل ضريبة = 100
    // ══════════════════════════════════════════════════════════════════════
    public function test_inclusive_tax_15_calculated_server_side(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'inclusive',
            'selling_price' => 115.00,
        ]);

        $order = $this->doCheckout($product, 1, 115.00);

        $order->refresh();

        // tax = 115 × 15 / (100+15) = 15.00
        $expectedTax      = round(115.00 * 15 / (100 + 15), 4);
        $expectedSubtotal = 115.00 - $expectedTax;
        $expectedTotal    = 115.00; // inclusive: total = gross (لا تُضاف الضريبة)

        $this->assertEqualsWithDelta($expectedSubtotal, (float) $order->subtotal,   0.01, 'subtotal inclusive');
        $this->assertEqualsWithDelta($expectedTax,      (float) $order->tax_amount, 0.01, 'tax_amount inclusive');
        $this->assertEqualsWithDelta($expectedTotal,    (float) $order->total_amount, 0.01, 'total_amount inclusive');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 3: منتج بلا ضريبة (tax_id=null)
    // السعر 200، الكمية 3 → ضريبة = 0، إجمالي = 600
    // ══════════════════════════════════════════════════════════════════════
    public function test_no_tax_product_stores_zero_tax(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => null,
            'selling_price' => 200.00,
        ]);

        $order = $this->doCheckout($product, 3, 200.00);

        $order->refresh();

        $this->assertEquals(600.00, (float) $order->subtotal,     'subtotal يجب أن يكون 600');
        $this->assertEquals(0.00,   (float) $order->tax_amount,   'tax_amount يجب أن يكون صفراً');
        $this->assertEquals(600.00, (float) $order->total_amount, 'total_amount يجب أن يكون 600');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 4: خصم + ضريبة exclusive
    // السعر 200، خصم 20 (10%)، صافي = 180، ضريبة = 180×15% = 27، إجمالي = 207
    // ══════════════════════════════════════════════════════════════════════
    public function test_discount_plus_exclusive_tax(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 200.00,
        ]);

        $order = $this->doCheckout($product, 1, 200.00, [
            'discount_type'  => 'percentage',
            'discount_value' => 10, // 10%
        ]);

        $order->refresh();

        $expectedNet   = 200.00 * 0.90; // 180
        $expectedTax   = $expectedNet * 0.15; // 27
        $expectedTotal = $expectedNet + $expectedTax; // 207

        $this->assertEqualsWithDelta($expectedNet,   (float) $order->subtotal,     0.01, 'subtotal بعد خصم 10%');
        $this->assertEqualsWithDelta($expectedTax,   (float) $order->tax_amount,   0.01, 'tax_amount بعد خصم');
        $this->assertEqualsWithDelta($expectedTotal, (float) $order->total_amount, 0.01, 'total_amount بعد خصم + ضريبة');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 5: منع دفع زائد عبر غير الكاش
    // ══════════════════════════════════════════════════════════════════════
    public function test_non_cash_overpayment_rejected(): void
    {
        $networkMethod = PaymentMethod::factory()->create(['type' => 'network', 'is_active' => true]);

        $product = $this->makeProduct([
            'tax_id'   => null,
            'selling_price' => 100.00,
        ]);

        $service = app(PosCheckoutService::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/يتجاوز إجمالي الفاتورة/');

        $service->checkout([
            'pos_session_id' => $this->session->id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 100.00,
            ]],
            'payments' => [[
                'payment_method_id' => $networkMethod->id,
                'amount'            => 9999, // دفع زائد عبر شبكة → يجب رفضه
            ]],
        ], $this->cashier);
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 6: الكاش المبلغ الزائد مقبول (الباقي فكة)
    // ══════════════════════════════════════════════════════════════════════
    public function test_cash_overpayment_accepted_as_change(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 100.00,
        ]);

        // الإجمالي = 115 (100 + 15% ضريبة)، ندفع 200 كاش
        $order = $this->doCheckout($product, 1, 100.00);
        $order->refresh();

        // total_amount يجب أن يكون 115
        $this->assertEqualsWithDelta(115.00, (float) $order->total_amount, 0.01, 'total_amount');
        // paid_amount يجب ألا يتجاوز total_amount (يُحفظ فقط ما يساوي الإجمالي)
        $this->assertLessThanOrEqual((float) $order->total_amount, (float) $order->paid_amount,
            'paid_amount الكاش يجب ألا يتجاوز total_amount في السجل');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 7: حفظ شركة الشحن المحددة في فاتورة POS
    // ══════════════════════════════════════════════════════════════════════
    public function test_shipping_company_saved_to_invoice_in_pos(): void
    {
        $shipping = ShippingCompany::create([
            'name'      => 'سمسا إكسبريس',
            'phone'     => '0500000001',
            'is_active' => true,
        ]);

        $product = $this->makeProduct(['tax_id' => null, 'selling_price' => 100.00]);

        $service = app(PosCheckoutService::class);
        $order = $service->checkout([
            'pos_session_id'      => $this->session->id,
            'shipping_company_id' => $shipping->id,
            'date'                => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 100.00,
            ]],
            'payments' => [[
                'payment_method_id' => $this->cashMethod->id,
                'amount'            => 100.00,
            ]],
        ], $this->cashier);

        $order->refresh();
        $this->assertEquals($shipping->id, $order->shipping_company_id, 'يجب حفظ shipping_company_id في الفاتورة');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 8: خصم فعّال من جدول discounts يطبق في POS
    // ══════════════════════════════════════════════════════════════════════
    public function test_active_discount_from_discounts_table_applies_in_pos(): void
    {
        $discount = Discount::create([
            'name'        => 'خصم ترويجي 20 ريال',
            'type'        => 'fixed',
            'value'       => 20.00,
            'applies_to'  => 'all',
            'min_amount'  => 0,
            'is_active'   => true,
        ]);

        $product = $this->makeProduct(['tax_id' => null, 'selling_price' => 100.00]);

        $service = app(PosCheckoutService::class);
        $order = $service->checkout([
            'pos_session_id' => $this->session->id,
            'discount_id'    => $discount->id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 100.00,
            ]],
            'payments' => [[
                'payment_method_id' => $this->cashMethod->id,
                'amount'            => 80.00, // 100 - 20
            ]],
        ], $this->cashier);

        $order->refresh();
        $this->assertEquals(20.00, (float) $order->discount_amount, 'يجب احتساب قيمة الخصم 20');
        $this->assertEquals(80.00, (float) $order->total_amount, 'إجمالي الفاتورة بعد الخصم يجب أن يكون 80');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 9: تطابق حساب الضريبة بين POS و SaleService (مسار sales.store)
    // ══════════════════════════════════════════════════════════════════════
    public function test_sales_create_tax_calculation_matches_server(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 6390.00,
        ]);

        $saleService = app(SaleService::class);

        // إنشاء فاتورة عبر SaleService كما يفعل مسار sales.store دون تمرير tax_amount
        $order = $saleService->create([
            'branch_id'      => $this->session->branch_id,
            'warehouse_id'   => $this->session->warehouse_id,
            'fiscal_year_id' => $this->session->fiscal_year_id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 6390.00,
            ]],
        ]);

        $order->refresh();
        $this->assertEquals(6390.00, (float) $order->subtotal, 'المجموع الفرعي');
        $this->assertEquals(958.50,  (float) $order->tax_amount, 'الضريبة المحتسبة في الخادم 15%');
        $this->assertEquals(7348.50, (float) $order->total_amount, 'الإجمالي بعد الضريبة');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 10: كاش 8000 على فاتورة 7348.50 يسجل 7348.50 وتفاصيل الوردية تعرض 7348.50
    // ══════════════════════════════════════════════════════════════════════
    public function test_cash_8000_on_bill_7348_50_stores_payment_7348_50_and_shift_details_match(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 6390.00,
        ]);

        $service = app(PosCheckoutService::class);
        $order = $service->checkout([
            'pos_session_id' => $this->session->id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 6390.00,
            ]],
            'payments' => [[
                'payment_method_id' => $this->cashMethod->id,
                'amount'            => 8000.00, // دفع نقدي زائد 8000
            ]],
        ], $this->cashier);

        $order->refresh();
        $this->assertEquals(7348.50, (float) $order->total_amount, 'إجمالي الفاتورة 7348.50');
        $this->assertEquals(7348.50, (float) $order->paid_amount,  'المسجل في paid_amount للفاتورة هو 7348.50');

        // التحقق من جدول sale_payments
        $this->assertCount(1, $order->payments);
        $payment = $order->payments->first();
        $this->assertEquals(7348.50, (float) $payment->amount, 'المسجل في sale_payments.amount يجب أن يكون المطبق فعلياً 7348.50 لا 8000');
        $this->assertStringContainsString('8000', $payment->notes, 'الملاحظات تحتوي على المبلغ المستلم');
        $this->assertStringContainsString('651.50', $payment->notes, 'الملاحظات تحتوي على الباقي للعميل');

        // التحقق من تفاصيل الوردية (ملخص الجلسة)
        $salesIds = SaleOrder::where('pos_session_id', $this->session->id)->pluck('id');
        $cashTotalInShift = (float) \App\Models\SalePayment::whereIn('sale_order_id', $salesIds)
            ->where('payment_method_id', $this->cashMethod->id)
            ->sum('amount');

        $this->assertEquals(7348.50, $cashTotalInShift, 'تفاصيل الوردية تعرض كاشاً 7348.50 لا 8000');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 11: عروض الأسعار والمسودات تحسب الضريبة من الخادم حتى لو أُرسلت 0 يدوياً
    // ══════════════════════════════════════════════════════════════════════
    public function test_quotation_and_draft_compute_tax_server_side_ignoring_manual_zero(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 1000.00,
        ]);

        $saleService = app(SaleService::class);

        // 1. عرض السعر مع إرسال tax_amount = 0 يدوياً
        $quotation = $saleService->createQuotation([
            'branch_id'      => $this->session->branch_id,
            'warehouse_id'   => $this->session->warehouse_id,
            'fiscal_year_id' => $this->session->fiscal_year_id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 1000.00,
                'tax_amount' => 0.00, // إرسال يدوي خاطئ
            ]],
        ]);
        $quotation->refresh();
        $this->assertEquals(150.00,  (float) $quotation->tax_amount,   'عرض السعر يحسب 15% من الخادم متجاهلاً الصفر اليدوي');
        $this->assertEquals(1150.00, (float) $quotation->total_amount, 'إجمالي عرض السعر');

        // 2. المسودة مع إرسال tax_amount = 0 يدوياً
        $draft = $saleService->createDraft([
            'branch_id'      => $this->session->branch_id,
            'warehouse_id'   => $this->session->warehouse_id,
            'fiscal_year_id' => $this->session->fiscal_year_id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 1000.00,
                'tax_amount' => 0.00, // إرسال يدوي خاطئ
            ]],
        ]);
        $draft->refresh();
        $this->assertEquals(150.00,  (float) $draft->tax_amount,   'المسودة تحسب 15% من الخادم متجاهلة الصفر اليدوي');
        $this->assertEquals(1150.00, (float) $draft->total_amount, 'إجمالي المسودة');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 12: تقريب الضريبة لنصف للأعلى لخانتين (سعر 462.50 مع 15% يعطي 69.38)
    // ══════════════════════════════════════════════════════════════════════
    public function test_tax_rounds_half_up_two_decimals_for_462_50(): void
    {
        $product = $this->makeProduct([
            'tax_id'        => $this->tax15->id,
            'tax_type'      => 'exclusive',
            'selling_price' => 462.50,
        ]);

        $saleService = app(SaleService::class);
        $order = $saleService->create([
            'branch_id'      => $this->session->branch_id,
            'warehouse_id'   => $this->session->warehouse_id,
            'fiscal_year_id' => $this->session->fiscal_year_id,
            'date'           => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 462.50,
            ]],
        ]);

        $order->refresh();
        // 462.50 * 0.15 = 69.375 -> تقريب نصف للأعلى = 69.38
        $this->assertEquals(69.38,  (float) $order->tax_amount,   'ضريبة 462.50 مقربة نصف للأعلى تساوي 69.38');
        $this->assertEquals(531.88, (float) $order->total_amount, 'إجمالي الفاتورة 462.50 + 69.38 = 531.88');
    }

    // ══════════════════════════════════════════════════════════════════════
    // الحالة 13: حفظ المندوب في POS وفي Sales/Create ينجح ويشير إلى جدول representatives
    // ══════════════════════════════════════════════════════════════════════
    public function test_representative_saves_in_pos_and_sales_create(): void
    {
        $rep = Representative::create([
            'name'  => 'أحمد مندوب المبيعات',
            'phone' => '0555555555',
        ]);

        $product = $this->makeProduct(['tax_id' => null, 'selling_price' => 100.00]);

        // 1. الحفظ في POS
        $service = app(PosCheckoutService::class);
        $posOrder = $service->checkout([
            'pos_session_id'    => $this->session->id,
            'representative_id' => $rep->id,
            'date'              => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 100.00,
            ]],
            'payments' => [[
                'payment_method_id' => $this->cashMethod->id,
                'amount'            => 100.00,
            ]],
        ], $this->cashier);

        $posOrder->refresh();
        $this->assertEquals($rep->id, $posOrder->representative_id, 'تم حفظ representative_id في POS');

        // 2. الحفظ في Sales/Create عبر SaleService
        $saleService = app(SaleService::class);
        $saleOrder = $saleService->create([
            'branch_id'         => $this->session->branch_id,
            'warehouse_id'      => $this->session->warehouse_id,
            'fiscal_year_id'    => $this->session->fiscal_year_id,
            'representative_id' => $rep->id,
            'date'              => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity'   => 1,
                'unit_price' => 100.00,
            ]],
        ]);

        $saleOrder->refresh();
        $this->assertEquals($rep->id, $saleOrder->representative_id, 'تم حفظ representative_id في Sales/Create');
    }
}
