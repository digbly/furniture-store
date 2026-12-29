<?php

namespace App\Http\Controllers;

use App\Support\CartManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;

class CartController extends FrontendController
{
    public function __construct(
        protected CartManager $cart,
        protected CartService $service
    ) {}

    public function index(): View
    {
        return $this->render('frontend.pages.cart', [
            'cartSummary' => $this->cart->summary(),
            'heading' => __('frontend.your_cart'),
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'string', 'max:64'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $this->cart->add($data['variant_id'], (int) ($data['quantity'] ?? 1));
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        if ($request->boolean('buy_now')) {
            return redirect(home_url('checkout', app()->getLocale()));
        }

        return back()->with('success', __('frontend.cart_item_added'));
    }

    public function update(Request $request, string $variant): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $this->cart->update($variant, (int) $data['quantity']);
        } catch (CommerceException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect(home_url('cart', app()->getLocale()))
            ->with('success', __('frontend.cart_updated'));
    }

    public function remove(string $variant): RedirectResponse
    {
        try {
            $this->cart->remove($variant);
        } catch (CommerceException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect(home_url('cart', app()->getLocale()))
            ->with('success', __('frontend.cart_item_removed'));
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $this->cart->applyCoupon($data['coupon_code'] ?? null);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('frontend.coupon_applied'));
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', __('frontend.coupon_removed'));
    }
}
