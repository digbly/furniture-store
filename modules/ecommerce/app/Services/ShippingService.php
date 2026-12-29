<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Support\Currency;

class ShippingService
{
    /**
     * Active shipping zones in display order.
     *
     * @return Collection<int, ShippingZone>
     */
    public function zones(): Collection
    {
        return ShippingZone::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('name')
            ->get();
    }

    /**
     * Active zones that match the given destination, in priority order.
     *
     * @return Collection<int, ShippingZone>
     */
    public function matchingZones(?string $country, ?string $region = null): Collection
    {
        $country = $this->normalize($country);
        $region = $this->normalize($region);

        return $this->zones()
            ->filter(fn (ShippingZone $zone) => $this->zoneMatches($zone, $country, $region))
            ->values();
    }

    public function zoneMatches(ShippingZone $zone, ?string $country, ?string $region = null): bool
    {
        $country = $this->normalize($country);
        $region = $this->normalize($region);

        if (! $this->listMatches($zone->countries, $country)) {
            return false;
        }

        return $this->listMatches($zone->regions, $region);
    }

    /**
     * Applicable active rates for the destination and order subtotal.
     * Ordered by zone position, then rate position, then price.
     *
     * @return Collection<int, ShippingRate>
     */
    public function ratesFor(?string $country, ?string $region, int $subtotal, int $quantity = 1, ?string $currency = null): Collection
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Subtotal must be non-negative.');
        }

        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least one.');
        }

        $currencyCode = $this->currencyCode($currency);

        $zones = $this->matchingZones($country, $region);

        if ($zones->isEmpty()) {
            return collect();
        }

        $rates = collect();

        foreach ($zones as $zone) {
            $zoneRates = $zone->rates()
                ->where('is_active', true)
                ->orderBy('position')
                ->orderBy('price')
                ->orderBy('name')
                ->get();

            foreach ($zoneRates as $rate) {
                if ($rate->min_subtotal !== null && $subtotal < Currency::convertFromBase((int) $rate->min_subtotal, $currencyCode)) {
                    continue;
                }

                if ($rate->max_subtotal !== null && $subtotal > Currency::convertFromBase((int) $rate->max_subtotal, $currencyCode)) {
                    continue;
                }

                $rates->push($rate);
            }
        }

        return $rates;
    }

    /**
     * Pick the best shipping rate for the destination.
     *
     * @return array{rate_id: string, zone_id: string, name: string, type: string, amount: int}|null
     */
    public function quote(?string $country, ?string $region, int $subtotal, int $quantity = 1, ?string $currency = null): ?array
    {
        $currencyCode = $this->currencyCode($currency);
        $rate = $this->ratesFor($country, $region, $subtotal, $quantity, $currencyCode)->first();

        if (! $rate) {
            return null;
        }

        return [
            'rate_id' => $rate->id,
            'zone_id' => $rate->zone_id,
            'name' => $rate->name,
            'type' => $rate->type,
            'amount' => $this->amountFor($rate, $quantity, $currencyCode),
        ];
    }

    public function amountFor(ShippingRate $rate, int $quantity = 1, ?string $currency = null): int
    {
        $currencyCode = $this->currencyCode($currency);

        $baseAmount = match ($rate->type) {
            ShippingRate::TYPE_FREE => 0,
            ShippingRate::TYPE_PER_ITEM => max(0, $rate->price * max(1, $quantity)),
            default => max(0, $rate->price),
        };

        return Currency::convertFromBase($baseAmount, $currencyCode);
    }

    protected function currencyCode(?string $currency): string
    {
        if ($currency === null || trim($currency) === '') {
            return Currency::base();
        }

        return Currency::assertActive($currency);
    }

    /**
     * Null, empty, wildcard or missing values in a zone list mean "any".
     *
     * @param  array<int, mixed>|null  $list
     */
    private function listMatches(?array $list, ?string $value): bool
    {
        if ($list === null || $list === []) {
            return true;
        }

        $normalized = [];

        foreach ($list as $entry) {
            if (! is_string($entry) && ! is_numeric($entry)) {
                continue;
            }

            $item = $this->normalize((string) $entry);

            if ($item === null) {
                continue;
            }

            if ($item === '*') {
                return true;
            }

            $normalized[] = $item;
        }

        if ($normalized === []) {
            return true;
        }

        if ($value === null) {
            return false;
        }

        return in_array($value, $normalized, true);
    }

    private function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = mb_strtoupper(trim($value));

        return $value === '' ? null : $value;
    }
}
