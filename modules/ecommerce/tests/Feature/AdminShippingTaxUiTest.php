<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\TaxRate;

class AdminShippingTaxUiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_shipping_zone_pages_and_crud_with_rates(): void
    {
        $this->get(route('admin.ecommerce.shipping-zones.index'))->assertOk();
        $this->get(route('admin.ecommerce.shipping-zones.create'))->assertOk();

        $this->post(route('admin.ecommerce.shipping-zones.store'), [
            'name' => 'North America',
            'countries' => 'us, ca',
            'regions' => '',
            'position' => 1,
            'is_active' => '1',
            'rates' => [
                [
                    'name' => 'Standard',
                    'type' => ShippingRate::TYPE_FLAT,
                    'price' => '9.50',
                    'min_subtotal' => '',
                    'max_subtotal' => '50.00',
                    'position' => 0,
                    'is_active' => '1',
                ],
                [
                    'name' => 'Free over 100',
                    'type' => ShippingRate::TYPE_FREE,
                    'price' => '',
                    'min_subtotal' => '100',
                    'max_subtotal' => '',
                    'position' => 1,
                    'is_active' => '1',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $zone = ShippingZone::query()->sole();
        $this->assertSame(['US', 'CA'], $zone->countries);
        $this->assertNull($zone->regions);
        $this->assertTrue($zone->is_active);
        $this->assertSame(2, $zone->rates()->count());

        $standard = $zone->rates()->where('name', 'Standard')->sole();
        $this->assertSame([950, null, 5000], [$standard->price, $standard->min_subtotal, $standard->max_subtotal]);
        $free = $zone->rates()->where('name', 'Free over 100')->sole();
        $this->assertSame([0, 10000, null], [$free->price, $free->min_subtotal, $free->max_subtotal]);

        $this->get(route('admin.ecommerce.shipping-zones.edit', $zone))->assertOk();

        $this->put(route('admin.ecommerce.shipping-zones.update', $zone), [
            'name' => 'North America',
            'countries' => 'US',
            'regions' => 'California, New York',
            'position' => 2,
            'rates' => [
                [
                    'id' => $standard->id,
                    'name' => 'Express',
                    'type' => ShippingRate::TYPE_PER_ITEM,
                    'price' => '12.25',
                    'min_subtotal' => '10.00',
                    'max_subtotal' => '',
                    'position' => 3,
                    'is_active' => '1',
                ],
            ],
        ])->assertSessionHasNoErrors();

        $zone->refresh();
        $this->assertSame(['US'], $zone->countries);
        $this->assertSame(['California', 'New York'], $zone->regions);
        $this->assertFalse($zone->is_active);
        $this->assertSame(2, $zone->position);

        $this->assertSame(1, $zone->rates()->count());
        $updated = $zone->rates()->sole();
        $this->assertSame($standard->id, $updated->id);
        $this->assertSame(['Express', ShippingRate::TYPE_PER_ITEM, 1225, 1000, null, 3], [
            $updated->name, $updated->type, $updated->price, $updated->min_subtotal, $updated->max_subtotal, $updated->position,
        ]);
        $this->assertSame($zone->id, $updated->zone_id);

        $this->delete(route('admin.ecommerce.shipping-zones.destroy', $zone))->assertSessionHas('success');
        $this->assertSame(0, ShippingZone::query()->count());
        $this->assertSame(0, ShippingRate::query()->count());
    }

    public function test_shipping_zone_validation(): void
    {
        $this->post(route('admin.ecommerce.shipping-zones.store'), [
            'name' => '',
            'rates' => [['name' => '', 'type' => 'bogus', 'price' => 'abc']],
        ])->assertSessionHasErrors(['name', 'rates.0.name', 'rates.0.type', 'rates.0.price']);
    }

    public function test_tax_rate_pages_and_crud_with_basis_points(): void
    {
        $this->get(route('admin.ecommerce.tax-rates.index'))->assertOk();
        $this->get(route('admin.ecommerce.tax-rates.create'))->assertOk();

        $this->post(route('admin.ecommerce.tax-rates.store'), [
            'name' => 'VAT',
            'country' => 'gb',
            'region' => '',
            'rate' => '20',
            'is_inclusive' => '1',
            'priority' => 2,
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $tax = TaxRate::query()->sole();
        $this->assertSame(['VAT', 'GB', null, 2000, true, 2, true], [
            $tax->name, $tax->country, $tax->region, $tax->rate_basis_points, $tax->is_inclusive, $tax->priority, $tax->is_active,
        ]);

        $this->get(route('admin.ecommerce.tax-rates.edit', $tax))->assertOk();

        $this->put(route('admin.ecommerce.tax-rates.update', $tax), [
            'name' => 'Sales tax',
            'country' => '',
            'region' => 'California',
            'rate' => '8.25',
            'priority' => 0,
        ])->assertSessionHasNoErrors();

        $tax->refresh();
        $this->assertSame(['Sales tax', null, 'California', 825, false, 0, false], [
            $tax->name, $tax->country, $tax->region, $tax->rate_basis_points, $tax->is_inclusive, $tax->priority, $tax->is_active,
        ]);

        $this->put(route('admin.ecommerce.tax-rates.update', $tax), [
            'name' => 'Too high', 'rate' => '100.01',
        ])->assertSessionHasErrors('rate');
        $this->put(route('admin.ecommerce.tax-rates.update', $tax), [
            'name' => 'Too precise', 'rate' => '8.255',
        ])->assertSessionHasErrors('rate');
        $this->put(route('admin.ecommerce.tax-rates.update', $tax), [
            'name' => 'Bad country', 'country' => 'USA', 'rate' => '5',
        ])->assertSessionHasErrors('country');

        $this->delete(route('admin.ecommerce.tax-rates.destroy', $tax))->assertSessionHas('success');
        $this->assertSame(0, TaxRate::query()->count());
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs($this->customer(), 'web');

        $this->get(route('admin.ecommerce.shipping-zones.index'))->assertForbidden();
        $this->get(route('admin.ecommerce.tax-rates.index'))->assertForbidden();
    }
}
