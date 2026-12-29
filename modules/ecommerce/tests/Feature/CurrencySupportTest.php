<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\VariantPrice;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class CurrencySupportTest extends TestCase
{
    public function test_base_defaults_to_usd_and_only_base_is_active_on_a_fresh_database(): void
    {
        $this->assertSame('USD', Currency::base());
        $this->assertSame(['USD'], Currency::active());
        $this->assertTrue(Currency::isActive('usd'));
        $this->assertFalse(Currency::isActive('VND'));
        $this->assertSame('1', Currency::rate('USD'));
        $this->assertNull(Currency::rate('VND'));
        $this->assertSame('USD', Currency::assertActive(' usd '));
    }

    public function test_base_currency_can_be_overridden_by_setting_and_falls_back_when_unsupported(): void
    {
        Setting::set('ecommerce_base_currency', 'eur');

        $this->assertSame('EUR', Currency::base());
        $this->assertTrue(Currency::isActive('EUR'));
        $this->assertSame('1', Currency::rate('EUR'));

        Setting::set('ecommerce_base_currency', 'ZZZ');

        $this->assertSame('USD', Currency::base());
    }

    public function test_all_fifteen_currencies_expose_metadata_decimals_and_symbols(): void
    {
        $expectedDecimals = [
            'USD' => 2, 'EUR' => 2, 'GBP' => 2, 'AUD' => 2, 'CAD' => 2,
            'CNY' => 2, 'SGD' => 2, 'THB' => 2, 'IDR' => 2, 'MYR' => 2,
            'PHP' => 2, 'INR' => 2, 'JPY' => 0, 'KRW' => 0, 'VND' => 0,
        ];

        $this->assertCount(15, Currency::supported());
        $this->assertSame(array_keys($expectedDecimals), array_keys(Currency::supported()));
        $this->assertSame(
            array_keys($expectedDecimals),
            array_keys((array) config('ecommerce.currency_symbols'))
        );

        foreach ($expectedDecimals as $code => $decimals) {
            $metadata = Currency::supported()[$code];

            $this->assertNotEmpty($metadata['name']);
            $this->assertNotEmpty($metadata['symbol']);
            $this->assertSame($decimals, $metadata['decimals']);
            $this->assertSame($decimals, Currency::decimals($code));
            $this->assertSame($decimals, Currency::decimals(strtolower($code)));
            $this->assertTrue(Currency::isSupported($code));
            $this->assertTrue(Currency::isSupported(strtolower($code)));
            $this->assertSame($code, Currency::normalize(' '.strtolower($code).' '));
            $this->assertNotSame('', Currency::name($code));
            $this->assertNotSame('', Currency::symbol($code));
        }

        $this->assertSame('VND', Currency::normalize(' vnd '));
        $this->assertNull(Currency::normalize('XYZ'));
        $this->assertNull(Currency::normalize(''));
        $this->assertFalse(Currency::isSupported('XYZ'));
        $this->assertSame(2, Currency::decimals());
        $this->assertSame(2, Currency::decimals('XYZ'));
        $this->assertSame('₫', Currency::symbol('VND'));
        $this->assertSame('¥', Currency::symbol('JPY'));
        $this->assertSame('€', Currency::symbol('EUR'));
        $this->assertSame('ABC ', Currency::symbol('ABC'));
        $this->assertSame('US Dollar', Currency::name('USD'));
        $this->assertSame('ABC', Currency::name('ABC'));
    }

    public function test_currency_conversion_uses_minor_units_and_rounds_half_up(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');
        $this->currency('EUR', '0.92');

        // $19.99 at 1 USD = 25,000 VND is 499,750 VND with zero decimals.
        $this->assertSame(499750, Currency::convertFromBase(1999, 'VND'));
        $this->assertSame(1999, Currency::convertToBase(499750, 'VND'));
        $this->assertSame(499750, Currency::convert(1999, 'USD', 'VND'));
        $this->assertSame(1999, Currency::convert(499750, 'VND', 'USD'));
        $this->assertSame(1999, Currency::convert(1999, 'USD', 'USD'));

        // $19.99 * 150 = 2,998.5 JPY rounds half up to 2,999.
        $this->assertSame(2999, Currency::convertFromBase(1999, 'JPY'));
        $this->assertSame(1999, Currency::convertToBase(2999, 'JPY'));

        // Decimal rates use string arithmetic instead of floats.
        $this->assertSame(1839, Currency::convertFromBase(1999, 'EUR'));
        $this->assertSame(1999, Currency::convertToBase(1839, 'EUR'));

        // Negative amounts follow the same half-up rounding symmetrically.
        $this->assertSame(-499750, Currency::convertFromBase(-1999, 'VND'));
        $this->assertSame(-1999, Currency::convertToBase(-499750, 'VND'));
        $this->assertSame(-2999, Currency::convertFromBase(-1999, 'JPY'));

        $this->assertSame('VND', Currency::assertActive(' vnd '));
        $this->assertSame(['USD', 'EUR', 'JPY', 'VND'], Currency::active());
        $this->assertTrue(Currency::isActive('EUR'));
        $this->assertTrue(Currency::isActive('JPY'));
        $this->assertTrue(Currency::isActive('VND'));
    }

    public function test_zero_decimal_formatting_and_parsing(): void
    {
        $this->assertSame('₫100,000', Money::format(100000, 'VND'));
        $this->assertSame('-₫100,000', Money::format(-100000, 'VND'));
        $this->assertSame('¥1,000', Money::format(1000, 'JPY'));
        $this->assertSame('100000', Money::toDecimal(100000, 'VND'));
        $this->assertSame('1000', Money::toDecimal(1000, 'JPY'));
        $this->assertSame('', Money::toDecimal(null, 'JPY'));
        $this->assertSame(1000, Money::toCents('1000', 'JPY'));
        $this->assertSame(1000, Money::toMinor('1000', 'JPY'));
        $this->assertSame('/^\d{1,9}$/', Money::pattern('JPY'));
        $this->assertSame(Money::PATTERN, Money::pattern('USD'));
        $this->assertSame(Money::PATTERN, Money::pattern());
        $this->assertSame(1999, Money::toCents('19.99'));
    }

    public function test_zero_decimal_currency_rejects_fractional_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toCents('12.5', 'VND');
    }

    public function test_money_formatting_preserves_symbol_overrides_and_unknown_fallbacks(): void
    {
        $this->assertSame('$1,000.00', Money::format(100000));
        $this->assertSame('€1,000.00', Money::format(100000, 'EUR'));
        $this->assertSame('ABC 12.05', Money::format(1205, 'ABC'));

        config()->set('ecommerce.currency_symbols', ['XYZ' => '¤']);

        $this->assertSame('¤12.05', Money::format(1205, 'xyz'));
        $this->assertSame('€12.05', Money::format(1205, 'EUR'));
    }

    public function test_missing_inactive_or_unsupported_currencies_throw_currency_unavailable(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150', false);
        $this->currency('THB', null);

        $this->assertSame('VND', Currency::assertActive('VND'));
        $this->assertFalse(Currency::isActive('JPY'));
        $this->assertTrue(Currency::isActive('THB'));

        foreach (['EUR', 'JPY', 'THB', 'XYZ'] as $code) {
            $thrown = false;

            try {
                Currency::convertFromBase(100, $code);
            } catch (CommerceException) {
                $thrown = true;
            }

            $this->assertTrue($thrown, "Expected currency [{$code}] to be unavailable.");
        }

        $thrown = false;

        try {
            Currency::convertToBase(100, 'JPY');
        } catch (CommerceException) {
            $thrown = true;
        }

        $this->assertTrue($thrown);
    }

    public function test_variant_pricing_uses_explicit_rows_then_falls_back_to_conversion(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');

        $variant = $this->variant(price: 1000);

        $this->assertSame(1000, $variant->priceFor('USD'));
        $this->assertNull($variant->compareAtPriceFor('USD'));
        $this->assertSame(250000, $variant->priceFor('vnd'));

        $explicit = VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'vnd',
            'price' => 12345,
            'compare_at_price' => 20000,
        ]);

        $this->assertSame('VND', $explicit->fresh()->currency);
        $this->assertSame(12345, $variant->priceFor('VND'));
        $this->assertSame(20000, $variant->compareAtPriceFor('VND'));

        $explicit->update(['price' => 0]);
        $this->assertSame(0, $variant->priceFor('VND'));

        $variant->update(['compare_at_price' => 2000]);
        $this->assertSame(1500, $variant->priceFor('JPY'));
        $this->assertSame(3000, $variant->compareAtPriceFor('JPY'));

        $variant->load('prices');
        $this->assertSame(0, $variant->priceFor('VND'));
        $this->assertSame(20000, $variant->compareAtPriceFor('VND'));
    }

    public function test_currency_pricing_rejects_inactive_missing_rate_and_unsupported_overrides(): void
    {
        $this->currency('JPY', '150', false);
        $this->currency('THB', null);

        $variant = $this->variant(price: 1000);

        foreach (['JPY', 'THB', 'XYZ'] as $code) {
            VariantPrice::query()->create([
                'variant_id' => $variant->id,
                'currency' => $code,
                'price' => 12345,
                'compare_at_price' => 20000,
            ]);

            foreach (['priceFor', 'compareAtPriceFor'] as $method) {
                $thrown = false;

                try {
                    $variant->{$method}($code);
                } catch (CommerceException $exception) {
                    $thrown = true;
                    $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
                }

                $this->assertTrue($thrown, "Expected {$method}({$code}) to throw currency_unavailable.");
            }
        }
    }

    public function test_same_code_conversion_validates_currency_before_returning_unchanged(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150', false);
        $this->currency('THB', null);

        $this->assertSame(1234, Currency::convert(1234, 'vnd', ' VND '));

        foreach (['JPY', 'THB', 'XYZ', ''] as $code) {
            $thrown = false;

            try {
                Currency::convert(1234, $code, strtolower($code));
            } catch (CommerceException $exception) {
                $thrown = true;
                $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
            }

            $this->assertTrue($thrown, "Expected same-code conversion for [{$code}] to throw currency_unavailable.");
        }
    }

    public function test_scientific_notation_rates_are_rejected_as_unavailable(): void
    {
        $this->currency('VND', '1e-9');
        $this->currency('JPY', '150');

        $this->assertNull(Currency::rate('VND'));

        try {
            Currency::assertActive('VND');
            $this->fail('Scientific notation rates must not be treated as available.');
        } catch (CommerceException $exception) {
            $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
        }

        foreach (['1e-9', '1E-9', '1e3', '1E3'] as $rate) {
            foreach (['fromBase', 'toBase'] as $direction) {
                $thrown = false;

                try {
                    if ($direction === 'fromBase') {
                        Currency::convertFromBaseWithRate(100, 'VND', $rate);
                    } else {
                        Currency::convertToBaseWithRate(100, 'VND', $rate);
                    }
                } catch (CommerceException $exception) {
                    $thrown = true;
                    $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
                }

                $this->assertTrue($thrown, "Expected scientific rate [{$rate}] to be rejected for {$direction}.");
            }
        }

        $this->assertSame(150, Currency::convertFromBaseWithRate(100, 'JPY', '150'));
    }

    public function test_cart_totals_throw_for_inactive_currency_even_with_explicit_price_override(): void
    {
        $this->currency('VND', '25000');

        $variant = $this->variant(price: 1000, stock: 5);
        $user = $this->customer();
        $cart = app(CartService::class);

        $cart->add($user, $variant->id, 1);
        $cart->setCurrency($user, 'VND');

        VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'price' => 12345,
            'compare_at_price' => 20000,
        ]);

        $this->assertSame(12345, $cart->totals($user)['subtotal']);

        DB::table('ecommerce_currencies')->where('code', 'VND')->update(['is_active' => false]);

        try {
            $cart->totals($user);
            $this->fail('Cart totals must reject an inactive currency even with an explicit override.');
        } catch (CommerceException $exception) {
            $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
        }
    }

    public function test_cart_currency_code_falls_back_to_base_without_throwing(): void
    {
        $this->assertSame('USD', (new Cart)->currencyCode());
        $this->assertSame('EUR', (new Cart(['currency' => 'eur']))->currencyCode());
    }

    private function currency(string $code, ?string $rate, bool $active = true): void
    {
        DB::table('ecommerce_currencies')->insert([
            'code' => $code,
            'rate' => $rate,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
