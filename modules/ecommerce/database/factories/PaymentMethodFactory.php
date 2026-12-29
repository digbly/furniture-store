<?php

namespace Modules\Ecommerce\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Ecommerce\Models\PaymentMethod;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'driver' => 'cod',
            'config' => [],
            'is_active' => true,
            'position' => 0,
        ];
    }

    public function driver(string $driver, array $config = []): static
    {
        return $this->state(fn () => [
            'driver' => $driver,
            'config' => $config,
            'position' => match ($driver) {
                'cod' => 0,
                'bank_transfer' => 1,
                default => 2,
            },
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (PaymentMethod $method): void {
            $method->translations()->createMany([
                [
                    'locale' => 'en',
                    'name' => $method->driver === 'cod'
                        ? 'Cash on delivery'
                        : ucfirst(str_replace('_', ' ', $method->driver)),
                    'instructions' => $method->driver === 'bank_transfer'
                        ? 'Transfer to account 000000 and include the order number.'
                        : null,
                ],
                [
                    'locale' => 'vi',
                    'name' => $method->driver === 'cod'
                        ? 'Thanh toán khi nhận hàng'
                        : ucfirst(str_replace('_', ' ', $method->driver)),
                    'instructions' => $method->driver === 'bank_transfer'
                        ? 'Chuyển khoản tới tài khoản 000000 và ghi mã đơn hàng.'
                        : null,
                ],
            ]);
        });
    }
}
