<?php

namespace Modules\Ecommerce\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Ecommerce\Models\Coupon;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => 'CPN-'.Str::upper(Str::random(8)),
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'min_subtotal' => 0,
            'max_discount' => null,
            'usage_limit' => null,
            'per_user_limit' => null,
            'starts_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ];
    }

    public function percent(int $value = 10): static
    {
        return $this->state(fn () => ['type' => Coupon::TYPE_PERCENT, 'value' => $value]);
    }

    public function fixed(int $cents = 500): static
    {
        return $this->state(fn () => ['type' => Coupon::TYPE_FIXED, 'value' => $cents]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }
}
