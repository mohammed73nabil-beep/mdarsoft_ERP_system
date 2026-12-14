<?php

namespace Tests\Feature;

use App\Models\AccountingSetting;
use App\Models\Business;
use App\Models\ZatcaSetting;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private SettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SettingsService::class);
    }

    public function test_can_set_and_get_string_setting(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 1']);

        $this->service->set($business->id, 'system', 'theme_color', 'blue');

        $this->assertSame('blue', $this->service->get($business->id, 'system', 'theme_color'));
    }

    public function test_can_set_and_get_numeric_and_boolean_values(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 2']);

        $this->service->set($business->id, 'sales', 'default_discount', 12.5);
        $this->service->set($business->id, 'sales', 'allow_negative_stock', false);
        $this->service->set($business->id, 'sales', 'auto_print', true);
        $this->service->set($business->id, 'sales', 'max_items', 100);

        $this->assertSame(12.5, $this->service->get($business->id, 'sales', 'default_discount'));
        $this->assertFalse($this->service->get($business->id, 'sales', 'allow_negative_stock'));
        $this->assertTrue($this->service->get($business->id, 'sales', 'auto_print'));
        $this->assertSame(100, $this->service->get($business->id, 'sales', 'max_items'));
    }

    public function test_can_set_and_get_array_values(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 3']);
        $payload = ['channels' => ['pos', 'web'], 'limits' => ['min' => 1, 'max' => 50]];

        $this->service->set($business->id, 'pos', 'shortcuts', $payload);

        $this->assertSame($payload, $this->service->get($business->id, 'pos', 'shortcuts'));
    }

    public function test_distinguishes_between_null_false_and_zero(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 4']);

        $this->service->set($business->id, 'product', 'nullable_val', null);
        $this->service->set($business->id, 'product', 'false_val', false);
        $this->service->set($business->id, 'product', 'zero_val', 0);

        $this->assertNull($this->service->get($business->id, 'product', 'nullable_val', 'fallback'));
        $this->assertFalse($this->service->get($business->id, 'product', 'false_val', 'fallback'));
        $this->assertSame(0, $this->service->get($business->id, 'product', 'zero_val', 'fallback'));
    }

    public function test_returns_default_when_key_is_missing(): void
    {
        $business = Business::create(['name' => 'منشأة اختبار 5']);

        $this->assertSame('default-val', $this->service->get($business->id, 'system', 'non_existent', 'default-val'));
        $this->assertNull($this->service->get($business->id, 'system', 'non_existent'));
    }

    public function test_isolates_settings_between_two_businesses(): void
    {
        $b1 = Business::create(['name' => 'منشأة أ']);
        $b2 = Business::create(['name' => 'منشأة ب']);

        $this->service->set($b1->id, 'system', 'locale', 'ar');
        $this->service->set($b2->id, 'system', 'locale', 'en');

        $this->assertSame('ar', $this->service->get($b1->id, 'system', 'locale'));
        $this->assertSame('en', $this->service->get($b2->id, 'system', 'locale'));
    }

    public function test_cache_does_not_leak_between_businesses(): void
    {
        $b1 = Business::create(['name' => 'منشأة كاش 1']);
        $b2 = Business::create(['name' => 'منشأة كاش 2']);

        $this->service->set($b1->id, 'general', 'page_size', 25);
        $this->service->set($b2->id, 'general', 'page_size', 50);

        // Warm both caches
        $this->assertSame(25, $this->service->get($b1->id, 'general', 'page_size'));
        $this->assertSame(50, $this->service->get($b2->id, 'general', 'page_size'));

        $this->assertTrue(Cache::has("settings:business:{$b1->id}:group:general"));
        $this->assertTrue(Cache::has("settings:business:{$b2->id}:group:general"));

        // Clear b1 cache only
        $this->service->clearCache($b1->id, 'general');
        $this->assertFalse(Cache::has("settings:business:{$b1->id}:group:general"));
        $this->assertTrue(Cache::has("settings:business:{$b2->id}:group:general"));
    }

    public function test_cache_is_invalidated_and_updated_after_modification(): void
    {
        $business = Business::create(['name' => 'منشأة تحديث الكاش']);

        $this->service->set($business->id, 'system', 'items_per_page', 15);
        $this->assertSame(15, $this->service->get($business->id, 'system', 'items_per_page'));

        $this->service->set($business->id, 'system', 'items_per_page', 30);
        $this->assertSame(30, $this->service->get($business->id, 'system', 'items_per_page'));
    }

    public function test_forget_deletes_setting_and_invalidates_cache(): void
    {
        $business = Business::create(['name' => 'منشأة حذف']);

        $this->service->set($business->id, 'system', 'temp_flag', true);
        $this->assertTrue($this->service->get($business->id, 'system', 'temp_flag'));

        $this->service->forget($business->id, 'system', 'temp_flag');

        $this->assertSame('missing', $this->service->get($business->id, 'system', 'temp_flag', 'missing'));
        $this->assertDatabaseMissing('settings', [
            'business_id' => $business->id,
            'group'       => 'system',
            'key'         => 'temp_flag',
        ]);
    }

    public function test_set_group_persists_all_values_atomically_inside_transaction(): void
    {
        $business = Business::create(['name' => 'منشأة معاملة']);

        $this->service->setGroup($business->id, 'purchases', [
            'enable_lot' => true,
            'default_status' => 'received',
        ]);

        $this->assertSame(
            ['enable_lot' => true, 'default_status' => 'received'],
            $this->service->getGroup($business->id, 'purchases')
        );

        // Passing an invalid key (non-string) must roll back the entire batch
        try {
            $this->service->setGroup($business->id, 'purchases', [
                'default_status' => 'pending',
                0 => 'invalid_key',
            ]);
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException) {
            // Expected
        }

        $this->assertSame('received', $this->service->get($business->id, 'purchases', 'default_status'));
    }

    public function test_throws_exception_for_non_existent_business(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->get(999999, 'system', 'theme');
    }

    public function test_does_not_affect_accounting_settings_or_zatca_settings(): void
    {
        $business = Business::create(['name' => 'منشأة مستقلة']);
        $beforeAccounting = AccountingSetting::query()->count();
        $beforeZatca = ZatcaSetting::query()->count();

        $this->service->set($business->id, 'accounting', 'custom_note', 'hello');

        $this->assertSame($beforeAccounting, AccountingSetting::query()->count());
        $this->assertSame($beforeZatca, ZatcaSetting::query()->count());
    }
}
