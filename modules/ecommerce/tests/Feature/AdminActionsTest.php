<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Product;

class AdminActionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_categories_can_be_managed_but_not_nested_in_themselves(): void
    {
        $this->post(route('admin.ecommerce.categories.store'), $this->category('Shoes'))->assertSessionHasNoErrors();
        $parent = Category::query()->sole();
        $this->post(route('admin.ecommerce.categories.store'), $this->category('Boots') + ['parent_id' => $parent->id])
            ->assertSessionHasNoErrors();
        $child = Category::query()->where('parent_id', $parent->id)->sole();

        $this->put(route('admin.ecommerce.categories.update', $parent), $this->category('Shoes') + ['parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');

        $this->delete(route('admin.ecommerce.categories.destroy', $parent))->assertSessionHas('success');
        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_a_repeated_name_gets_its_own_slug_and_errors_keep_their_tab(): void
    {
        $this->post(route('admin.ecommerce.categories.store'), $this->category('Shoes'));
        $this->post(route('admin.ecommerce.categories.store'), $this->category('Shoes'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ecommerce_category_translations', ['slug' => 'shoes-2']);

        $this->post(route('admin.ecommerce.categories.store'), ['translations' => [
            ['locale' => 'en', 'name' => ''],
            ['locale' => 'vi', 'name' => 'Giày', 'slug' => 'not a slug'],
        ]])->assertSessionHasErrors('translations.1.slug');
    }

    public function test_coupons_can_be_created_updated_and_deleted(): void
    {
        $data = ['code' => ' summer ', 'type' => 'fixed', 'value' => '5.50', 'min_subtotal' => '', 'max_discount' => '', 'is_active' => '1'];

        $this->post(route('admin.ecommerce.coupons.store'), $data)->assertSessionHasNoErrors();
        $coupon = Coupon::query()->sole();
        $this->assertSame(['SUMMER', 550, 0, true], [$coupon->code, $coupon->value, $coupon->min_subtotal, $coupon->is_active]);

        $this->post(route('admin.ecommerce.coupons.store'), $data)->assertSessionHasErrors('code');

        $this->put(route('admin.ecommerce.coupons.update', $coupon), ['code' => 'SUMMER', 'type' => 'percent', 'value' => '101'])
            ->assertSessionHasErrors('value');
        $this->put(route('admin.ecommerce.coupons.update', $coupon), ['code' => 'SUMMER', 'type' => 'percent', 'value' => '20'])
            ->assertSessionHasNoErrors();
        $this->assertSame([20, false], [$coupon->fresh()->value, $coupon->fresh()->is_active]);

        $this->delete(route('admin.ecommerce.coupons.destroy', $coupon));
        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_settings_are_saved_and_validated(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), ['ecommerce_unpaid_expiry_hours' => '1'])
            ->assertSessionHasErrors('ecommerce_unpaid_expiry_hours');
        $this->put(route('admin.ecommerce.settings.update'), ['ecommerce_unpaid_expiry_hours' => '48'])
            ->assertSessionHasNoErrors();

        $this->assertSame(48, (int) setting('ecommerce_unpaid_expiry_hours'));
    }

    public function test_an_order_is_created_confirmed_paid_refunded_and_completed(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);

        $this->post(route('admin.ecommerce.orders.store'), $this->orderForm([
            ['variant_id' => $variant->id, 'quantity' => 1],
            ['variant_id' => $variant->id, 'quantity' => 2],
            ['variant_id' => '', 'quantity' => 1],
        ]))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(3000, $order->total);
        $this->assertSame(2, $variant->fresh()->stock);

        $this->put(route('admin.ecommerce.orders.status', $order), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->put(route('admin.ecommerce.orders.payment', $order), ['payment_status' => 'paid'])->assertSessionHas('success');
        $this->put(route('admin.ecommerce.orders.payment', $order), ['payment_status' => 'refunded'])->assertSessionHas('success');
        $this->put(route('admin.ecommerce.orders.payment', $order), ['payment_status' => 'paid'])->assertSessionHas('error');
        $this->put(route('admin.ecommerce.orders.status', $order), ['status' => 'completed'])->assertSessionHas('success');
        $this->put(route('admin.ecommerce.orders.status', $order), ['status' => 'cancelled'])->assertSessionHas('error');
        $this->put(route('admin.ecommerce.orders.status', $order), ['status' => 'nonsense'])->assertSessionHas('error');

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_order_errors_return_to_the_form(): void
    {
        $this->enable('cod');
        $variant = $this->variant(stock: 1);
        $deleted = $this->customer();
        $deleted->delete();

        $this->post(route('admin.ecommerce.orders.store'), $this->orderForm([['variant_id' => $variant->id, 'quantity' => 9]]))
            ->assertSessionHas('error');
        $this->post(route('admin.ecommerce.orders.store'), ['user_id' => $deleted->id] + $this->orderForm([]))
            ->assertSessionHasErrors(['user_id', 'lines']);
        $this->get(route('admin.ecommerce.orders.create'))->assertOk()->assertSee('variant_id', false);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_payment_link_shows_instructions_or_the_gateway_error(): void
    {
        $this->enable('bank_transfer', 'stripe');
        $place = fn (string $driver) => app(PlaceOrder::class)
            ->handle($this->customer()->id, [$this->variant()->id => 1], $this->method($driver), $this->contact());

        $bank = $place('bank_transfer');
        $this->post(route('admin.ecommerce.orders.payment-link', $bank))->assertSessionHas('payment_instructions');

        Http::fake(fn () => throw new ConnectionException('offline'));
        $this->post(route('admin.ecommerce.orders.payment-link', $place('stripe')))->assertSessionHas('error');
    }

    public function test_an_expired_payment_session_is_replaced(): void
    {
        $this->enable('stripe');
        Http::fakeSequence()
            ->push(['id' => 'cs_1', 'url' => 'https://stripe.test/1'])
            ->push(['id' => 'cs_2', 'url' => 'https://stripe.test/2']);
        $order = app(PlaceOrder::class)->handle($this->customer()->id, [$this->variant()->id => 1], $this->method('stripe'), $this->contact());

        $this->post(route('admin.ecommerce.orders.payment-link', $order))->assertSessionHas('payment_link', 'https://stripe.test/1');
        $this->travel(20)->hours();
        $this->post(route('admin.ecommerce.orders.payment-link', $order))->assertSessionHas('payment_link', 'https://stripe.test/1');
        $this->travel(5)->hours();
        $this->post(route('admin.ecommerce.orders.payment-link', $order))->assertSessionHas('payment_link', 'https://stripe.test/2');

        // Older than the window, but the new session can still be paid.
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_deleting_a_product_keeps_the_order_and_allows_cancelling_it(): void
    {
        $this->enable('cod');
        $variant = $this->variant();
        $order = app(PlaceOrder::class)->handle($this->customer()->id, [$variant->id => 1], $this->method('cod'), $this->contact());

        $this->delete(route('admin.ecommerce.products.destroy', Product::query()->sole()))->assertSessionHas('success');

        $this->assertNull($order->items()->sole()->variant_id);
        $this->get(route('admin.ecommerce.orders.show', $order))->assertOk()->assertSee('Boot');
        $this->put(route('admin.ecommerce.orders.status', $order), ['status' => 'cancelled'])->assertSessionHas('success');
    }

    /**
     * @return array<string, mixed>
     */
    private function category(string $name): array
    {
        return ['translations' => [['locale' => 'en', 'name' => $name, 'slug' => '']]];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function orderForm(array $lines): array
    {
        return ['user_id' => $this->customer()->id, 'lines' => $lines, 'payment_method_id' => $this->method('cod')] + $this->contact();
    }
}
