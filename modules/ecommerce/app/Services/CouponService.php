<?php

namespace Modules\Ecommerce\Services;

use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\CouponUsage;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class CouponService
{
    /**
     * Resolve a code for a subtotal and return the coupon with its discount.
     *
     * When `$lines` is provided and the coupon is scoped to products and/or
     * categories, only eligible lines count: the discount and the
     * `min_subtotal` check use the eligible subtotal. A scoped coupon with no
     * eligible lines is invalid. Without `$lines` (legacy callers) scoping is
     * not evaluated and the passed subtotal is used as-is.
     *
     * @param  array<int, array{variant_id?: string, product_id?: ?string, category_ids?: array<int, string>, unit_price?: int, quantity?: int}>|null  $lines
     * @return array{0: Coupon, 1: int}
     */
    public function resolve(string $code, int $subtotal, ?string $userId, bool $lock = false, ?array $lines = null, ?string $currency = null): array
    {
        $currencyCode = $this->currencyCode($currency);

        $coupon = Coupon::query()
            ->where('code', mb_strtoupper(trim($code)))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if (! $coupon || ! $coupon->is_active) {
            throw CommerceException::make('coupon_invalid');
        }

        $this->assertStartedAndAvailable($coupon);

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw CommerceException::make('coupon_exhausted');
        }

        $base = $this->applicableSubtotal($coupon, $subtotal, $lines);

        if ($base === null) {
            throw CommerceException::make('coupon_invalid');
        }

        $minSubtotal = Currency::convertFromBase((int) $coupon->min_subtotal, $currencyCode);

        if ($base < $minSubtotal) {
            throw CommerceException::make('coupon_min_subtotal', ['amount' => Money::format($minSubtotal, $currencyCode)]);
        }

        if ($coupon->per_user_limit !== null && $userId !== null && $this->userUsageCount($coupon, $userId) >= $coupon->per_user_limit) {
            throw CommerceException::make('coupon_user_limit');
        }

        return [$coupon, $this->discount($coupon, $base, $currencyCode)];
    }

    public function discount(Coupon $coupon, int $subtotal, ?string $currency = null): int
    {
        if ($coupon->free_shipping) {
            return 0;
        }

        $currencyCode = $this->currencyCode($currency);

        $discount = $coupon->type === Coupon::TYPE_PERCENT
            ? intdiv($subtotal * $coupon->value, 100)
            : Currency::convertFromBase((int) $coupon->value, $currencyCode);

        if ($coupon->max_discount !== null) {
            $discount = min($discount, Currency::convertFromBase((int) $coupon->max_discount, $currencyCode));
        }

        return min($discount, $subtotal);
    }

    /**
     * Auto-apply coupons that currently satisfy all limits and scoping rules.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return list<Coupon>
     */
    public function autoCoupons(?string $userId, int $subtotal, array $lines, ?string $currency = null): array
    {
        $currencyCode = $this->currencyCode($currency);

        $coupons = Coupon::query()
            ->where('auto_apply', true)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $eligible = [];

        foreach ($coupons as $coupon) {
            if (! $coupon->is_active) {
                continue;
            }

            if ($coupon->starts_at?->isFuture() || $coupon->expires_at?->isPast()) {
                continue;
            }

            if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
                continue;
            }

            if ($coupon->per_user_limit !== null && $userId !== null && $this->userUsageCount($coupon, $userId) >= $coupon->per_user_limit) {
                continue;
            }

            $base = $this->applicableSubtotal($coupon, $subtotal, $lines);
            $minSubtotal = Currency::convertFromBase((int) $coupon->min_subtotal, $currencyCode);

            if ($base === null || $base < $minSubtotal) {
                continue;
            }

            $eligible[] = $coupon;
        }

        return $eligible;
    }

    public function recordUsage(Coupon $coupon, ?string $userId, ?string $orderId, int $discount): void
    {
        CouponUsage::query()->create([
            'coupon_id' => $coupon->id,
            'user_id' => $userId,
            'order_id' => $orderId,
            'discount' => max(0, $discount),
        ]);
    }

    public function isFreeShipping(Coupon $coupon): bool
    {
        return (bool) $coupon->free_shipping;
    }

    protected function assertStartedAndAvailable(Coupon $coupon): void
    {
        if ($coupon->starts_at?->isFuture()) {
            throw CommerceException::make('coupon_not_started');
        }

        if ($coupon->expires_at?->isPast()) {
            throw CommerceException::make('coupon_expired');
        }
    }

    protected function currencyCode(?string $currency): string
    {
        if ($currency === null || trim($currency) === '') {
            return Currency::base();
        }

        return Currency::assertActive($currency);
    }

    protected function userUsageCount(Coupon $coupon, string $userId): int
    {
        return Order::query()
            ->where('user_id', $userId)
            ->where('coupon_id', $coupon->id)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->count();
    }

    /**
     * The subtotal a coupon applies to, or null when none of the lines qualify.
     */
    protected function applicableSubtotal(Coupon $coupon, int $subtotal, ?array $lines): ?int
    {
        if ($lines === null) {
            return $subtotal;
        }

        $productIds = $coupon->products()->pluck('ecommerce_products.id')->map(fn ($id) => (string) $id)->all();
        $categoryIds = $coupon->categories()->pluck('ecommerce_categories.id')->map(fn ($id) => (string) $id)->all();

        if ($productIds === [] && $categoryIds === []) {
            return $subtotal;
        }

        $eligibleSubtotal = 0;
        $matched = false;
        $lines = $this->normalizeLines($lines);

        foreach ($lines as $line) {
            $productId = isset($line['product_id']) ? (string) $line['product_id'] : null;
            $lineCategories = array_map('strval', $line['category_ids'] ?? []);

            $matchesProduct = $productId !== null && in_array($productId, $productIds, true);
            $matchesCategory = $categoryIds !== [] && array_intersect($lineCategories, $categoryIds) !== [];

            if (! $matchesProduct && ! $matchesCategory) {
                continue;
            }

            $matched = true;
            $eligibleSubtotal += (int) ($line['unit_price'] ?? 0) * (int) ($line['quantity'] ?? 0);
        }

        return $matched ? $eligibleSubtotal : null;
    }

    /**
     * Fill in missing product/category context from the variant when a line
     * only carries a variant id.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeLines(array $lines): array
    {
        $missing = [];

        foreach ($lines as $index => $line) {
            if (isset($line['variant_id']) && (! isset($line['product_id']) || ! isset($line['category_ids']))) {
                $missing[$index] = (string) $line['variant_id'];
            }
        }

        if ($missing === []) {
            return $lines;
        }

        $variants = Variant::query()
            ->with('product.categories')
            ->whereIn('id', array_values(array_unique($missing)))
            ->get()
            ->keyBy('id');

        foreach ($missing as $index => $variantId) {
            $variant = $variants->get($variantId);

            if (! $variant) {
                continue;
            }

            $lines[$index]['product_id'] ??= $variant->product_id;
            $lines[$index]['category_ids'] ??= $variant->product?->categories->pluck('id')->all() ?? [];
        }

        return $lines;
    }
}
