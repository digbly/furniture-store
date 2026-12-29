<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Product;

class ProductBulkService
{
    public function updateStatus(array $productIds, string $status): int
    {
        if (! in_array($status, [Product::STATUS_DRAFT, Product::STATUS_PUBLISHED], true)) {
            throw new InvalidArgumentException("Invalid status [{$status}].");
        }

        $ids = array_values(array_filter($productIds, fn ($id): bool => is_string($id) && $id !== ''));

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($ids, $status): int {
            return Product::query()
                ->whereIn('id', $ids)
                ->update(['status' => $status, 'updated_at' => now()]);
        });
    }

    public function bulkUpdateStatus(array $productIds, string $status): int
    {
        return $this->updateStatus($productIds, $status);
    }

    public function bulkDelete(array $productIds): int
    {
        $ids = array_values(array_filter($productIds, fn ($id): bool => is_string($id) && $id !== ''));

        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($ids): int {
            return Product::query()->whereIn('id', $ids)->delete();
        });
    }
}
