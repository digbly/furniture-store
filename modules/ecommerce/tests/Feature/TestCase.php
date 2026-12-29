<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Auth\Models\User;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{

    protected function variant(int $price = 1000, int $stock = 5): Variant
    {
        $product = Product::query()->create(['status' => Product::STATUS_PUBLISHED]);
        $product->translations()->create(['locale' => 'en', 'name' => 'Boot', 'slug' => 'boot-'.$product->id]);

        return $product->variants()->create(['price' => $price, 'stock' => $stock]);
    }

    protected function customer(bool $admin = false): User
    {
        return User::factory()->create(['is_super_admin' => $admin]);
    }

    protected function enable(string ...$drivers): void
    {
        foreach ($drivers as $driver) {
            $this->method($driver);
        }
    }

    /** The id of a ready payment method of this type, created on first use. */
    protected function method(string $driver): string
    {
        $existing = PaymentMethod::query()->where('driver', $driver)->value('id');

        if ($existing) {
            return $existing;
        }

        $method = PaymentMethod::query()->create(['driver' => $driver, 'config' => match ($driver) {
            'stripe' => ['secret' => 'sk_test', 'webhook_secret' => 'whsec'],
            'paypal' => ['client_id' => 'id', 'secret' => 'secret', 'webhook_id' => 'wh', 'mode' => 'sandbox'],
            default => [],
        }]);
        $method->translations()->create(['locale' => 'en', 'name' => ucfirst($driver), 'instructions' => $driver === 'bank_transfer' ? 'Bank 123' : null]);

        return $method->id;
    }

    /**
     * @return array<string, string>
     */
    protected function contact(): array
    {
        return ['customer_name' => 'Jane', 'customer_email' => 'jane@example.com'];
    }
}
