<?php

namespace Modules\Ecommerce\Services;

use Carbon\CarbonInterface;
use Modules\Ecommerce\Models\Product;

class CatalogPublicationService
{
    /**
     * Publish every draft product whose scheduled time has arrived.
     */
    public function publishDue(): int
    {
        return Product::query()
            ->where('status', Product::STATUS_DRAFT)
            ->whereNotNull('publish_at')
            ->where('publish_at', '<=', now())
            ->update([
                'status' => Product::STATUS_PUBLISHED,
                'updated_at' => now(),
            ]);
    }

    /**
     * Schedule a product to be published at the given time.
     */
    public function schedule(Product $product, CarbonInterface|string $at): Product
    {
        $product->publish_at = $at;
        $product->save();

        return $product;
    }
}
