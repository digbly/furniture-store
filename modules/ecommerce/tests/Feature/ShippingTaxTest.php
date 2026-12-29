<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\OrderTaxLine;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\TaxRate;
use Modules\Ecommerce\Services\ShippingService;
use Modules\Ecommerce\Services\TaxService;

class ShippingTaxTest extends TestCase
{
    private function order(array $attributes = []): Order
    {
        return Order::query()->create(array_merge([
            'number' => 'ORD-'.uniqid(),
            'payment_method' => 'cod',
            'currency' => 'USD',
            'subtotal' => 1000,
            'total' => 1000,
            'customer_name' => 'Jane',
            'customer_email' => 'jane@example.com',
        ], $attributes));
    }

    private function zone(array $attributes = []): ShippingZone
    {
        return ShippingZone::query()->create(array_merge([
            'name' => 'Zone',
            'is_active' => true,
            'position' => 0,
        ], $attributes));
    }

    private function rate(ShippingZone $zone, array $attributes = []): ShippingRate
    {
        return ShippingRate::query()->create(array_merge([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 500,
            'is_active' => true,
            'position' => 0,
        ], $attributes));
    }

    private function tax(array $attributes = []): TaxRate
    {
        return TaxRate::query()->create(array_merge([
            'name' => 'VAT',
            'rate_basis_points' => 1000,
            'is_inclusive' => false,
            'priority' => 0,
            'is_active' => true,
        ], $attributes));
    }

    public function test_shipping_zone_matching_by_country_region_and_wildcards(): void
    {
        $us = $this->zone(['name' => 'US', 'countries' => ['US'], 'regions' => ['CA', 'NY']]);
        $any = $this->zone(['name' => 'Rest of world', 'countries' => null, 'regions' => null, 'position' => 10]);
        $star = $this->zone(['name' => 'Star', 'countries' => ['*'], 'regions' => [], 'position' => 20]);
        $inactive = $this->zone(['name' => 'Off', 'countries' => ['US'], 'is_active' => false]);
        $service = app(ShippingService::class);

        $this->assertTrue($service->zoneMatches($us, 'us', 'ca'));
        $this->assertFalse($service->zoneMatches($us, 'US', 'TX'));
        $this->assertFalse($service->zoneMatches($us, 'DE', 'CA'));
        $this->assertTrue($service->zoneMatches($any, 'DE', 'BY'));
        $this->assertTrue($service->zoneMatches($star, 'FR', null));
        $this->assertFalse($service->zoneMatches($us, null, null));

        $matched = $service->matchingZones('US', 'CA')->pluck('name')->all();
        $this->assertSame(['US', 'Rest of world', 'Star'], $matched);
        $this->assertNotContains('Off', $service->zones()->pluck('name')->all());
        $this->assertFalse($matched === [] || $inactive->is_active);
    }

    public function test_shipping_rate_selection_respects_active_position_and_subtotal_bounds(): void
    {
        $zone = $this->zone(['countries' => ['US']]);
        $this->rate($zone, ['name' => 'Inactive cheap', 'price' => 1, 'is_active' => false]);
        $this->rate($zone, ['name' => 'Too high min', 'price' => 100, 'min_subtotal' => 5000, 'position' => 0]);
        $this->rate($zone, ['name' => 'Too low max', 'price' => 100, 'max_subtotal' => 500, 'position' => 0]);
        $standard = $this->rate($zone, ['name' => 'Standard', 'price' => 700, 'min_subtotal' => 1000, 'max_subtotal' => 2000, 'position' => 1]);
        $this->rate($zone, ['name' => 'Expensive priority', 'price' => 900, 'position' => 2]);
        $service = app(ShippingService::class);

        $rates = $service->ratesFor('US', null, 1000);
        $this->assertSame(['Standard', 'Expensive priority'], $rates->pluck('name')->all());

        $quote = $service->quote('US', null, 1000);
        $this->assertSame($standard->id, $quote['rate_id']);
        $this->assertSame('Standard', $quote['name']);
        $this->assertSame(700, $quote['amount']);

        // Boundary values are inclusive on both ends.
        $this->assertSame($standard->id, $service->quote('US', null, 2000)['rate_id']);
        $this->assertSame('Expensive priority', $service->quote('US', null, 2001)['name']);

        $this->assertCount(0, $service->ratesFor('DE', null, 1000));
        $this->assertNull($service->quote('DE', null, 1000));
        $this->assertNull($service->quote(null, null, 1000));
    }

    public function test_free_and_per_item_shipping_rates(): void
    {
        $zone = $this->zone(['countries' => ['US']]);
        $free = $this->rate($zone, ['name' => 'Free over 5000', 'type' => ShippingRate::TYPE_FREE, 'price' => 999, 'min_subtotal' => 5000, 'position' => 0]);
        $perItem = $this->rate($zone, ['name' => 'Per item', 'type' => ShippingRate::TYPE_PER_ITEM, 'price' => 250, 'position' => 1]);
        $service = app(ShippingService::class);

        $freeQuote = $service->quote('US', null, 5000);
        $this->assertSame($free->id, $freeQuote['rate_id']);
        $this->assertSame(0, $freeQuote['amount']);

        $perItemQuote = $service->quote('US', null, 1000, 3);
        $this->assertSame($perItem->id, $perItemQuote['rate_id']);
        $this->assertSame(750, $perItemQuote['amount']);
    }

    public function test_tax_exclusive_sums_multiple_rates_in_priority_order(): void
    {
        $this->tax(['name' => 'State', 'country' => 'US', 'region' => 'CA', 'rate_basis_points' => 725, 'priority' => 1]);
        $this->tax(['name' => 'County', 'country' => 'us', 'region' => 'ca', 'rate_basis_points' => 125, 'priority' => 2]);
        $this->tax(['name' => 'Inactive', 'country' => 'US', 'region' => 'CA', 'rate_basis_points' => 500, 'is_active' => false]);
        $this->tax(['name' => 'Other region', 'country' => 'US', 'region' => 'NY', 'rate_basis_points' => 400]);

        $result = app(TaxService::class)->calculate(10000, 'US', 'CA');

        $this->assertSame(850, $result['total']);
        $this->assertSame([
            ['name' => 'State', 'rate_basis_points' => 725, 'taxable_amount' => 10000, 'amount' => 725],
            ['name' => 'County', 'rate_basis_points' => 125, 'taxable_amount' => 10000, 'amount' => 125],
        ], $result['lines']);
    }

    public function test_tax_inclusive_extracts_tax_and_rounds_with_integer_math(): void
    {
        $this->tax(['name' => 'VAT', 'country' => 'DE', 'rate_basis_points' => 1900]);

        // 119.00 gross at 19% => 100.00 net, 19.00 tax.
        $result = app(TaxService::class)->calculate(11900, 'DE', null, true);

        $this->assertSame(1900, $result['total']);
        $this->assertSame(10000, $result['lines'][0]['taxable_amount']);
        $this->assertSame(1900, $result['lines'][0]['amount']);

        // 10.00 gross at 10% => 9.09 net, 0.91 tax.
        TaxRate::query()->delete();
        $this->tax(['name' => 'VAT', 'rate_basis_points' => 1000, 'is_inclusive' => true]);
        $result = app(TaxService::class)->calculate(1000, 'FR', null, true);
        $this->assertSame(91, $result['total']);
        $this->assertSame(909, $result['lines'][0]['taxable_amount']);
        $this->assertSame(91, $result['lines'][0]['amount']);
    }

    public function test_tax_inclusive_multiple_rates_sum_to_exact_gross_tax(): void
    {
        $this->tax(['name' => 'Federal', 'country' => 'CA', 'rate_basis_points' => 500, 'priority' => 1]);
        $this->tax(['name' => 'Provincial', 'country' => 'CA', 'region' => 'ON', 'rate_basis_points' => 800, 'priority' => 2]);

        $result = app(TaxService::class)->calculate(11300, 'CA', 'ON', true);

        $this->assertCount(2, $result['lines']);
        $this->assertSame(1300, $result['total']);
        $this->assertSame(10000, $result['lines'][0]['taxable_amount']);
        $this->assertSame($result['total'], array_sum(array_column($result['lines'], 'amount')));
    }

    public function test_tax_wildcard_zone_and_no_matching_tax(): void
    {
        $service = app(TaxService::class);

        // No configured rates at all.
        $this->assertSame(['total' => 0, 'lines' => []], $service->calculate(1000, 'US', null));

        $this->tax(['name' => 'Global', 'country' => null, 'region' => null, 'rate_basis_points' => 500, 'priority' => 5]);
        $this->tax(['name' => 'US only', 'country' => 'US', 'rate_basis_points' => 300, 'priority' => 1]);

        $us = $service->calculate(1000, 'US', null);
        $this->assertSame(80, $us['total']);
        $this->assertSame(['US only', 'Global'], array_column($us['lines'], 'name'));

        // Wildcard applies to a destination with no country/region as well.
        $global = $service->calculate(1000, null, null);
        $this->assertSame(50, $global['total']);

        TaxRate::query()->update(['is_active' => false]);
        $this->assertSame(['total' => 0, 'lines' => []], $service->calculate(1000, 'US', null));
    }

    public function test_tax_rejects_invalid_subtotal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TaxService::class)->calculate(-1, 'US', null);
    }

    public function test_schema_columns_and_order_casts_relations(): void
    {
        foreach ([
            'ecommerce_shipping_zones' => ['id', 'name', 'countries', 'regions', 'is_active', 'position'],
            'ecommerce_shipping_rates' => ['id', 'zone_id', 'name', 'type', 'price', 'min_subtotal', 'max_subtotal', 'is_active', 'position'],
            'ecommerce_tax_rates' => ['id', 'name', 'country', 'region', 'rate_basis_points', 'is_inclusive', 'priority', 'is_active'],
            'ecommerce_order_tax_lines' => ['id', 'order_id', 'name', 'rate_basis_points', 'taxable_amount', 'amount'],
            'ecommerce_orders' => [
                'shipping_zone_id', 'shipping_rate_id', 'shipping_method', 'shipping_total',
                'tax_total', 'shipping_country', 'shipping_region', 'shipping_city', 'shipping_postcode',
            ],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Missing {$table}.{$column}");
            }
        }

        $zone = $this->zone(['countries' => ['US']]);
        $rate = $this->rate($zone);
        $order = $this->order([
            'shipping_zone_id' => $zone->id,
            'shipping_rate_id' => $rate->id,
            'shipping_method' => 'Standard',
            'shipping_total' => '700',
            'tax_total' => '850',
            'shipping_country' => 'US',
            'shipping_region' => 'CA',
            'shipping_city' => 'Los Angeles',
            'shipping_postcode' => '90001',
        ]);
        $line = OrderTaxLine::query()->create([
            'order_id' => $order->id,
            'name' => 'State',
            'rate_basis_points' => 725,
            'taxable_amount' => 1000,
            'amount' => 73,
        ]);

        $fresh = $order->fresh();
        $this->assertSame(700, $fresh->shipping_total);
        $this->assertSame(850, $fresh->tax_total);
        $this->assertTrue($fresh->shippingZone->is($zone));
        $this->assertTrue($fresh->shippingRate->is($rate));
        $this->assertCount(1, $fresh->taxLines);
        $this->assertSame(73, $fresh->taxLines->first()->amount);
        $this->assertTrue($line->order->is($fresh));
        $this->assertTrue($rate->zone->is($zone));
        $this->assertTrue($zone->rates->first()->is($rate));
    }
}
