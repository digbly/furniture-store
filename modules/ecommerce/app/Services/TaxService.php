<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Modules\Ecommerce\Models\TaxRate;

class TaxService
{
    /**
     * Active tax rates matching the destination, ordered by priority.
     *
     * @return Collection<int, TaxRate>
     */
    public function ratesFor(?string $country, ?string $region = null): Collection
    {
        $country = $this->normalize($country);
        $region = $this->normalize($region);

        return TaxRate::query()
            ->where('is_active', true)
            ->orderBy('priority')
            ->orderBy('name')
            ->get()
            ->filter(fn (TaxRate $rate) => $this->rateMatches($rate, $country, $region))
            ->values();
    }

    public function rateMatches(TaxRate $rate, ?string $country, ?string $region = null): bool
    {
        $country = $this->normalize($country);
        $region = $this->normalize($region);

        return $this->valueMatches($rate->country, $country)
            && $this->valueMatches($rate->region, $region);
    }

    /**
     * Calculate tax for a subtotal at a destination.
     *
     * @return array{total: int, lines: array<int, array{name: string, rate_basis_points: int, taxable_amount: int, amount: int}>}
     */
    public function calculate(int $subtotal, ?string $country, ?string $region, bool $pricesIncludeTax = false): array
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Subtotal must be non-negative.');
        }

        $rates = $this->ratesFor($country, $region);

        if ($rates->isEmpty()) {
            return ['total' => 0, 'lines' => []];
        }

        foreach ($rates as $rate) {
            if ($rate->rate_basis_points < 0) {
                throw new InvalidArgumentException('Tax rate basis points must be non-negative.');
            }
        }

        if ($pricesIncludeTax) {
            return $this->calculateInclusive($subtotal, $rates);
        }

        $lines = [];
        $total = 0;

        foreach ($rates as $rate) {
            $amount = $this->roundRatio($subtotal * $rate->rate_basis_points, 10000);

            $lines[] = [
                'name' => $rate->name,
                'rate_basis_points' => $rate->rate_basis_points,
                'taxable_amount' => $subtotal,
                'amount' => $amount,
            ];

            $total += $amount;
        }

        return ['total' => $total, 'lines' => $lines];
    }

    /**
     * @param  Collection<int, TaxRate>  $rates
     * @return array{total: int, lines: array<int, array{name: string, rate_basis_points: int, taxable_amount: int, amount: int}>}
     */
    private function calculateInclusive(int $gross, Collection $rates): array
    {
        $totalBasisPoints = $rates->sum(fn (TaxRate $rate) => $rate->rate_basis_points);

        $net = $totalBasisPoints > 0
            ? $this->roundRatio($gross * 10000, 10000 + $totalBasisPoints)
            : $gross;

        $total = $gross - $net;

        $lines = [];
        $allocated = 0;

        foreach ($rates as $index => $rate) {
            $amount = $this->roundRatio($net * $rate->rate_basis_points, 10000);
            $allocated += $amount;

            $lines[] = [
                'name' => $rate->name,
                'rate_basis_points' => $rate->rate_basis_points,
                'taxable_amount' => $net,
                'amount' => $amount,
            ];
        }

        $remainder = $total - $allocated;

        if ($remainder !== 0 && $lines !== []) {
            $last = count($lines) - 1;
            $lines[$last]['amount'] += $remainder;
        }

        return ['total' => $total, 'lines' => $lines];
    }

    /**
     * Integer half-up rounding of numerator / denominator.
     */
    private function roundRatio(int $numerator, int $denominator): int
    {
        return intdiv($numerator * 2 + $denominator, $denominator * 2);
    }

    private function valueMatches(?string $rule, ?string $value): bool
    {
        $rule = $this->normalize($rule);

        if ($rule === null || $rule === '*') {
            return true;
        }

        return $value !== null && $rule === $value;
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
