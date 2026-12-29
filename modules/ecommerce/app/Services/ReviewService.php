<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductReview;

class ReviewService
{
    public function submit(
        Product $product,
        ?string $userId,
        int $rating,
        ?string $title = null,
        ?string $body = null,
    ): ProductReview {
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating must be between 1 and 5.');
        }

        if ($userId !== null) {
            $exists = ProductReview::query()
                ->where('product_id', $product->getKey())
                ->where('user_id', $userId)
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException('You have already reviewed this product.');
            }
        }

        return ProductReview::query()->create([
            'product_id' => $product->getKey(),
            'user_id' => $userId,
            'rating' => $rating,
            'title' => $title !== null && trim($title) !== '' ? trim($title) : null,
            'body' => $body !== null && trim($body) !== '' ? trim($body) : null,
            'is_approved' => false,
        ]);
    }

    public function approve(ProductReview $review): ProductReview
    {
        $review->is_approved = true;
        $review->save();

        $this->recalculateRating($review->product()->firstOrFail());

        return $review;
    }

    public function reject(ProductReview $review): ProductReview
    {
        $review->is_approved = false;
        $review->save();

        $this->recalculateRating($review->product()->firstOrFail());

        return $review;
    }

    public function recalculateRating(Product $product): Product
    {
        $query = ProductReview::query()
            ->where('product_id', $product->getKey())
            ->where('is_approved', true);

        $count = (clone $query)->count();
        $average = $count > 0 ? (float) (clone $query)->avg('rating') : 0.0;

        $product->rating_avg = round($average, 2);
        $product->rating_count = $count;
        $product->save();

        return $product;
    }

    /**
     * @return Collection<int, ProductReview>
     */
    public function approvedFor(Product $product): Collection
    {
        return ProductReview::query()
            ->where('product_id', $product->getKey())
            ->where('is_approved', true)
            ->orderByDesc('created_at')
            ->get();
    }
}
