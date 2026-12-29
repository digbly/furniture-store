<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;

class GuestCheckoutTest extends TestCase
{
    private function cartService(): CartService
    {
        return app(CartService::class);
    }

    public function test_schema_allows_guest_carts_without_a_user(): void
    {
        $this->assertTrue(Schema::hasColumn('ecommerce_carts', 'guest_token'));
        $this->assertTrue(Schema::hasColumn('ecommerce_orders', 'guest_token'));

        $token = '11111111-1111-4111-8111-111111111111';
        $cart = Cart::query()->create(['guest_token' => $token]);

        $this->assertNull($cart->user_id);
        $this->assertDatabaseHas('ecommerce_carts', ['id' => $cart->id, 'guest_token' => $token, 'user_id' => null]);

        $another = Cart::query()->create(['guest_token' => '22222222-2222-4222-8222-222222222222']);
        $this->assertNotSame($cart->id, $another->id);

        // Multiple guest carts are allowed even though user_id has a unique index.
        $this->assertSame(2, Cart::query()->whereNull('user_id')->count());
    }

    public function test_guest_token_is_unique(): void
    {
        Cart::query()->create(['guest_token' => 'same-token']);

        $this->expectException(QueryException::class);
        Cart::query()->create(['guest_token' => 'same-token']);
    }

    public function test_signed_in_cart_still_has_a_unique_user_index(): void
    {
        $user = $this->customer();
        Cart::query()->create(['user_id' => $user->id]);

        $this->expectException(QueryException::class);
        Cart::query()->create(['user_id' => $user->id]);
    }

    public function test_deleting_a_user_cascades_to_their_cart_but_not_guest_carts(): void
    {
        $user = $this->customer();
        $guest = Cart::query()->create(['guest_token' => 'guest-token']);
        $userCart = Cart::query()->create(['user_id' => $user->id]);

        $user->forceDelete();

        $this->assertDatabaseMissing('ecommerce_carts', ['id' => $userCart->id]);
        $this->assertDatabaseHas('ecommerce_carts', ['id' => $guest->id]);
    }

    public function test_guest_cart_persists_across_calls_and_computes_totals(): void
    {
        $token = 'guest-persist-token';
        $variant = $this->variant(price: 1500, stock: 5);
        $service = $this->cartService();

        $service->addGuest($token, $variant->id, 2);
        $service->addGuest($token, $variant->id, 1);

        $cart = $service->guestCart($token);
        $this->assertSame(1, Cart::query()->where('guest_token', $token)->count());
        $this->assertSame(3, (int) $cart->items()->where('variant_id', $variant->id)->value('quantity'));
        $this->assertSame([
            'subtotal' => 4500,
            'discount' => 0,
            'total' => 4500,
            'coupon_error' => null,
        ], $service->totalsGuest($token));

        $service->updateGuest($token, $variant->id, 1);
        $this->assertSame(1500, $service->totalsGuest($token)['subtotal']);

        $service->updateGuest($token, $variant->id, 0);
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame(0, $service->totalsGuest($token)['subtotal']);
    }

    public function test_guest_cart_enforces_stock_and_availability(): void
    {
        $token = 'guest-stock-token';
        $scarce = $this->variant(stock: 1);
        $service = $this->cartService();

        $service->addGuest($token, $scarce->id, 1);

        try {
            $service->addGuest($token, $scarce->id, 1);
            $this->fail('Expected out of stock.');
        } catch (CommerceException) {
        }

        try {
            $service->updateGuest($token, $scarce->id, 2);
            $this->fail('Expected out of stock.');
        } catch (CommerceException) {
        }

        $this->assertSame(1, (int) $service->guestCart($token)->items()->value('quantity'));

        try {
            $service->addGuest($token, '00000000-0000-4000-8000-000000000000');
            $this->fail('Expected unavailable variant.');
        } catch (CommerceException) {
        }
    }

    public function test_guest_coupon_application_and_totals(): void
    {
        $token = 'guest-coupon-token';
        $variant = $this->variant(price: 1000, stock: 5);
        Coupon::query()->create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);
        $service = $this->cartService();

        $service->addGuest($token, $variant->id, 2);
        $service->applyCouponGuest($token, 'save10');

        $this->assertSame('SAVE10', $service->guestCart($token)->coupon_code);
        $this->assertSame([
            'subtotal' => 2000,
            'discount' => 200,
            'total' => 1800,
            'coupon_error' => null,
        ], $service->totalsGuest($token));

        try {
            $service->applyCouponGuest($token, 'NOPE');
            $this->fail('Expected invalid coupon.');
        } catch (CommerceException) {
        }

        $service->applyCouponGuest($token, null);
        $this->assertNull($service->guestCart($token)->coupon_code);
    }

    public function test_guest_coupon_with_per_user_limit_does_not_crash(): void
    {
        $token = 'guest-per-user-token';
        $variant = $this->variant(price: 1000, stock: 5);
        Coupon::query()->create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 100, 'per_user_limit' => 1]);
        $service = $this->cartService();

        $service->addGuest($token, $variant->id, 1);
        $service->applyCouponGuest($token, 'ONCE');

        $this->assertSame(100, $service->totalsGuest($token)['discount']);
    }

    public function test_coupon_that_stopped_applying_is_reported_in_guest_totals(): void
    {
        $token = 'guest-coupon-expired';
        $variant = $this->variant(price: 1000, stock: 5);
        $coupon = Coupon::query()->create(['code' => 'OLD', 'type' => 'fixed', 'value' => 100]);
        $service = $this->cartService();

        $service->addGuest($token, $variant->id, 1);
        $service->applyCouponGuest($token, 'OLD');
        $coupon->update(['expires_at' => now()->subMinute()]);

        $totals = $service->totalsGuest($token);
        $this->assertSame(1000, $totals['subtotal']);
        $this->assertSame(0, $totals['discount']);
        $this->assertSame(1000, $totals['total']);
        $this->assertNotNull($totals['coupon_error']);

        $service->clearGuest($token);
        $this->assertNull($service->guestCart($token)->coupon_code);
    }

    public function test_prepare_and_clear_guest_checkout(): void
    {
        $token = 'guest-checkout-token';
        $variant = $this->variant(price: 1000, stock: 5);
        $coupon = Coupon::query()->create(['code' => 'TEN', 'type' => 'fixed', 'value' => 100]);
        $service = $this->cartService();

        $service->addGuest($token, $variant->id, 2);
        $service->applyCouponGuest($token, 'TEN');

        $prepared = $service->prepareGuestCheckout($token);

        $this->assertInstanceOf(Cart::class, $prepared['cart']);
        $this->assertSame($variant->id, array_key_first($prepared['lines']));
        $this->assertSame(2, array_values($prepared['lines'])[0]);
        $this->assertSame('TEN', $prepared['coupon_code']);
        $this->assertSame(1900, $prepared['totals']['total']);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);

        $service->clearGuestAfterCheckout($prepared['cart']);

        $this->assertSame(0, $prepared['cart']->items()->count());
        $this->assertNull($prepared['cart']->fresh()->coupon_code);
    }

    public function test_remove_guest_removes_only_that_variant(): void
    {
        $token = 'guest-remove-token';
        $first = $this->variant();
        $second = $this->variant();
        $service = $this->cartService();

        $service->addGuest($token, $first->id, 1);
        $service->addGuest($token, $second->id, 1);
        $service->removeGuest($token, $first->id);

        $lines = $service->guestCart($token)->items()->pluck('variant_id')->all();
        $this->assertSame([$second->id], $lines);
    }

    public function test_prune_removes_only_stale_guest_carts(): void
    {
        $variant = $this->variant();
        $stale = $this->cartService()->guestCart('stale-token');
        $this->cartService()->addGuest('stale-token', $variant->id, 1);

        $fresh = $this->cartService()->guestCart('fresh-token');
        $user = $this->customer();
        $userCart = Cart::query()->create(['user_id' => $user->id]);

        DB::table('ecommerce_carts')->where('id', $stale->id)->update(['updated_at' => now()->subHours(80)]);
        DB::table('ecommerce_carts')->where('id', $userCart->id)->update(['updated_at' => now()->subHours(80)]);

        $deleted = $this->cartService()->pruneGuestCarts(72);

        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('ecommerce_carts', ['id' => $stale->id]);
        $this->assertDatabaseMissing('ecommerce_cart_items', ['cart_id' => $stale->id]);
        $this->assertDatabaseHas('ecommerce_carts', ['id' => $fresh->id]);
        $this->assertDatabaseHas('ecommerce_carts', ['id' => $userCart->id]);
    }

    public function test_signed_in_cart_behavior_is_unchanged(): void
    {
        $user = $this->customer();
        $variant = $this->variant(price: 1000, stock: 5);
        $service = $this->cartService();

        Coupon::query()->create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);

        $service->add($user, $variant->id, 2);
        $service->applyCoupon($user, 'save10');

        $this->assertSame([
            'subtotal' => 2000,
            'discount' => 200,
            'total' => 1800,
            'coupon_error' => null,
        ], $service->totals($user));
        $this->assertNotNull($service->cart($user)->user_id);
        $this->assertNull($service->cart($user)->guest_token);
    }
}
