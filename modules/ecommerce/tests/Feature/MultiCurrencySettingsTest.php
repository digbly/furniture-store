<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Support\Currency;

class MultiCurrencySettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_settings_page_renders_base_currency_select_and_all_supported_currencies(): void
    {
        $response = $this->get(route('admin.ecommerce.settings.edit'))->assertOk();

        $response->assertSee('ecommerce_base_currency', false);
        $response->assertSee('currencies[VND][rate]', false);
        $response->assertSee('currencies[JPY][is_active]', false);

        foreach (array_keys(Currency::supported()) as $code) {
            $response->assertSee($code);
        }

        $this->assertCount(15, Currency::supported());
    }

    public function test_base_currency_and_enabled_currencies_are_saved(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'USD',
            'currencies' => [
                'USD' => ['rate' => ''],
                'VND' => ['is_active' => '1', 'rate' => '25000'],
                'JPY' => ['is_active' => '1', 'rate' => '150'],
                'EUR' => ['rate' => ''],
            ],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('USD', Setting::get('ecommerce_base_currency'));
        $this->assertSame('USD', Currency::base());
        $this->assertDatabaseHas('ecommerce_currencies', ['code' => 'VND', 'is_active' => 1]);
        $this->assertDatabaseHas('ecommerce_currencies', ['code' => 'JPY', 'is_active' => 1]);
        $this->assertDatabaseHas('ecommerce_currencies', ['code' => 'EUR', 'is_active' => 0]);
        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'USD']);

        $this->assertSame(25000.0, (float) Currency::rate('VND'));
        $this->assertSame(150.0, (float) Currency::rate('JPY'));
        $this->assertSame('1', Currency::rate('USD'));

        $active = Currency::active();
        $this->assertContains('USD', $active);
        $this->assertContains('VND', $active);
        $this->assertContains('JPY', $active);
        $this->assertNotContains('EUR', $active);

        // Legacy payloads without currency fields still succeed and keep currency settings.
        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '6',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(48, (int) Setting::get('ecommerce_unpaid_expiry_hours'));
        $this->assertSame(6, (int) Setting::get('ecommerce_offline_expiry_hours'));
        $this->assertTrue(Currency::isActive('VND'));
        $this->assertTrue(Currency::isActive('JPY'));
    }

    public function test_currency_rows_accept_up_to_eight_decimals_and_base_is_forced_active(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'currencies' => [
                'USD' => ['is_active' => '1', 'rate' => '-9'],
                'VND' => ['is_active' => '1', 'rate' => '1.12345678'],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1.12345678, (float) Currency::rate('VND'));
        $this->assertTrue(Currency::isActive('USD'));
        $this->assertSame('1', Currency::rate('USD'));
        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'USD']);
    }

    public function test_unknown_currency_codes_and_invalid_rates_are_rejected(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'currencies' => [
                'XYZ' => ['is_active' => '1', 'rate' => '5'],
            ],
        ]))->assertSessionHasErrors(['currencies', 'currencies.XYZ']);

        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'XYZ']);

        foreach (['', '0', '-1', 'NaN', 'INF', '1e5', '1.123456789'] as $rate) {
            $this->put(route('admin.ecommerce.settings.update'), $this->payload([
                'currencies' => [
                    'VND' => ['is_active' => '1', 'rate' => $rate],
                ],
            ]))->assertSessionHasErrors('currencies.VND.rate');
        }

        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'VND']);
    }

    public function test_base_currency_can_change_only_when_no_base_bound_data_exists(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'EUR',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('EUR', Setting::get('ecommerce_base_currency'));
        $this->assertSame('EUR', Currency::base());
        $this->assertTrue(Currency::isActive('EUR'));
        $this->assertSame('1', Currency::rate('EUR'));
        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'EUR']);

        DB::table('ecommerce_currencies')->insert([
            'code' => 'EUR',
            'rate' => '1',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'EUR',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'EUR']);

        Product::query()->create(['status' => Product::STATUS_PUBLISHED]);

        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'USD',
        ]))->assertSessionHasErrors('ecommerce_base_currency');

        $this->assertSame('EUR', Currency::base());
        $this->assertSame('EUR', Setting::get('ecommerce_base_currency'));

        $this->get(route('admin.ecommerce.settings.edit'))
            ->assertOk()
            ->assertSee(__('ecommerce.settings.base_currency_locked'));
    }

    public function test_changing_base_currency_clears_stale_exchange_rates(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'USD',
            'currencies' => [
                'VND' => ['is_active' => '1', 'rate' => '25000'],
            ],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(25000.0, (float) Currency::rate('VND'));
        $this->assertDatabaseHas('ecommerce_currencies', ['code' => 'VND', 'is_active' => 1]);

        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'EUR',
            'currencies' => [
                'VND' => ['is_active' => '1', 'rate' => '25000'],
                'USD' => ['is_active' => '1', 'rate' => '1'],
                'EUR' => ['rate' => '1'],
            ],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('EUR', Currency::base());
        $this->assertSame('EUR', Setting::get('ecommerce_base_currency'));
        $this->assertSame(0, DB::table('ecommerce_currencies')->count());
        $this->assertSame(['EUR'], Currency::active());
        $this->assertFalse(Currency::isActive('USD'));
        $this->assertFalse(Currency::isActive('VND'));
        $this->assertDatabaseMissing('ecommerce_currencies', ['code' => 'EUR']);
    }

    public function test_changing_base_currency_ignores_submitted_stale_rates_during_validation(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_base_currency' => 'EUR',
            'currencies' => [
                'VND' => ['is_active' => '1', 'rate' => ''],
            ],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('EUR', Currency::base());
        $this->assertSame(0, DB::table('ecommerce_currencies')->count());
        $this->assertSame(['EUR'], Currency::active());
    }

    public function test_settings_view_keeps_old_rate_input_after_validation_failure(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), $this->payload([
            'ecommerce_unpaid_expiry_hours' => '1',
            'currencies' => [
                'VND' => ['is_active' => '1', 'rate' => '123.45'],
            ],
        ]))->assertSessionHasErrors('ecommerce_unpaid_expiry_hours');

        $this->get(route('admin.ecommerce.settings.edit'))
            ->assertOk()
            ->assertSee('value="123.45"', false);
    }

    public function test_zero_decimal_base_creates_fixed_coupon_and_shipping_zone(): void
    {
        Setting::set('ecommerce_base_currency', 'VND');
        $this->assertSame('VND', Currency::base());

        $this->post(route('admin.ecommerce.coupons.store'), [
            'code' => 'VNDFIXED',
            'type' => Coupon::TYPE_FIXED,
            'value' => '50000',
            'min_subtotal' => '100000',
            'max_discount' => '25000',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $coupon = Coupon::query()->sole();
        $this->assertSame([50000, 100000, 25000], [$coupon->value, $coupon->min_subtotal, $coupon->max_discount]);

        $this->get(route('admin.ecommerce.shipping-zones.create'))
            ->assertOk()
            ->assertSee('\\u0022price\\u0022:\\u00220\\u0022', false)
            ->assertDontSee('\\u0022price\\u0022:\\u00220.00\\u0022', false);

        $this->post(route('admin.ecommerce.shipping-zones.store'), [
            'name' => 'Vietnam',
            'countries' => 'VN',
            'is_active' => '1',
            'rates' => [
                [
                    'name' => 'Standard',
                    'type' => ShippingRate::TYPE_FLAT,
                    'price' => '0',
                    'min_subtotal' => '500000',
                    'is_active' => '1',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $zone = ShippingZone::query()->sole();
        $rate = $zone->rates()->sole();
        $this->assertSame([0, 500000], [$rate->price, $rate->min_subtotal]);
    }

    public function test_zero_decimal_base_rejects_fractional_admin_money_input(): void
    {
        Setting::set('ecommerce_base_currency', 'JPY');
        $this->assertSame('JPY', Currency::base());

        $this->post(route('admin.ecommerce.coupons.store'), [
            'code' => 'FRACTION',
            'type' => Coupon::TYPE_FIXED,
            'value' => '10.5',
        ])->assertSessionHasErrors('value');

        $this->post(route('admin.ecommerce.coupons.store'), [
            'code' => 'FRACTION2',
            'type' => Coupon::TYPE_FIXED,
            'value' => '10',
            'min_subtotal' => '10.5',
            'max_discount' => '5.5',
        ])->assertSessionHasErrors(['min_subtotal', 'max_discount']);

        $this->assertSame(0, Coupon::query()->count());

        $this->post(route('admin.ecommerce.shipping-zones.store'), [
            'name' => 'Japan',
            'rates' => [
                [
                    'name' => 'Standard',
                    'type' => ShippingRate::TYPE_FLAT,
                    'price' => '10.5',
                    'max_subtotal' => '100.5',
                ],
            ],
        ])->assertSessionHasErrors(['rates.0.price', 'rates.0.max_subtotal']);

        $this->assertSame(0, ShippingZone::query()->count());
    }

    public function test_expiry_hours_validation_is_unchanged(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '24',
            'ecommerce_offline_expiry_hours' => '0',
        ])->assertSessionHasErrors('ecommerce_unpaid_expiry_hours');

        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '721',
        ])->assertSessionHasErrors('ecommerce_offline_expiry_hours');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '0',
        ], $overrides);
    }
}
