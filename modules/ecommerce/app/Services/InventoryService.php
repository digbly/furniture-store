<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Models\StockMovement;
use Modules\Ecommerce\Models\StockReservation;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\CommerceException;

class InventoryService
{
    /**
     * Change stock by a signed delta and record the movement in the ledger.
     * Stock may only go negative when the variant allows backorders.
     */
    public function adjust(Variant $variant, int $delta, string $type, ?string $note = null, ?Model $reference = null): Variant
    {
        return DB::transaction(function () use ($variant, $delta, $type, $note, $reference): Variant {
            $locked = $this->lockVariant($variant);
            $stock = $locked->stock + $delta;

            if ($stock < 0 && ! $locked->allow_backorder) {
                throw CommerceException::make('out_of_stock', ['name' => $this->variantName($locked)]);
            }

            $locked->stock = $stock;
            $locked->save();

            StockMovement::query()->create([
                'variant_id' => $locked->id,
                'type' => $type,
                'quantity' => $delta,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference ? (string) $reference->getKey() : null,
                'note' => $note,
            ]);

            return $locked->refresh();
        });
    }

    public function recordSale(Variant $variant, int $quantity, ?Model $reference = null, ?string $note = null): Variant
    {
        return $this->adjust($variant, -$this->positiveQuantity($quantity), StockMovement::TYPE_SALE, $note, $reference);
    }

    public function recordCancel(Variant $variant, int $quantity, ?Model $reference = null, ?string $note = null): Variant
    {
        return $this->adjust($variant, $this->positiveQuantity($quantity), StockMovement::TYPE_CANCEL, $note, $reference);
    }

    /**
     * Reserve stock for a holder. The stock column is untouched; availability
     * is derived from the active reservations. Expired reservations for the
     * variant are released first.
     */
    public function reserve(
        Variant $variant,
        int $quantity,
        string $holderType,
        string $holderId,
        int $ttlMinutes = 30
    ): StockReservation {
        $quantity = $this->positiveQuantity($quantity);

        if ($ttlMinutes < 1) {
            throw CommerceException::make('quantity_invalid');
        }

        return DB::transaction(function () use ($variant, $quantity, $holderType, $holderId, $ttlMinutes): StockReservation {
            $locked = $this->lockVariant($variant);

            StockReservation::query()
                ->where('variant_id', $locked->id)
                ->whereNull('converted_at')
                ->whereNull('released_at')
                ->where('expires_at', '<=', now())
                ->update(['released_at' => now()]);

            $available = $locked->stock - $this->activeReservedQuantity($locked);

            if ($quantity > $available && ! $locked->allow_backorder) {
                throw CommerceException::make('out_of_stock', ['name' => $this->variantName($locked)]);
            }

            return StockReservation::query()->create([
                'variant_id' => $locked->id,
                'holder_type' => $holderType,
                'holder_id' => $holderId,
                'quantity' => $quantity,
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]);
        });
    }

    public function release(StockReservation $reservation): StockReservation
    {
        return DB::transaction(function () use ($reservation): StockReservation {
            $locked = StockReservation::query()->lockForUpdate()->findOrFail($reservation->getKey());

            if ($locked->released_at === null && $locked->converted_at === null) {
                $locked->released_at = now();
                $locked->save();
            }

            return $locked;
        });
    }

    /**
     * Stock minus active, unexpired reservations.
     */
    public function availableStock(Variant $variant): int
    {
        $variant = $variant->fresh() ?? $variant;

        return $variant->stock - $this->activeReservedQuantity($variant);
    }

    /**
     * Variants at or below their threshold. A per-variant threshold wins over
     * the passed/default threshold.
     */
    public function lowStock(?int $threshold = null): Builder
    {
        $fallback = $threshold ?? 0;

        return Variant::query()
            ->where(function (Builder $query) use ($fallback): void {
                $query->where(function (Builder $query): void {
                    $query->whereNotNull('low_stock_threshold')
                        ->whereColumn('stock', '<=', 'low_stock_threshold');
                })->orWhere(function (Builder $query) use ($fallback): void {
                    $query->whereNull('low_stock_threshold')
                        ->where('stock', '<=', $fallback);
                });
            });
    }

    /**
     * @return Collection<int, StockMovement>
     */
    public function history(Variant $variant): Collection
    {
        return $variant->stockMovements()->orderBy('id')->get();
    }

    protected function lockVariant(Variant $variant): Variant
    {
        return Variant::query()
            ->with('product.translations')
            ->lockForUpdate()
            ->findOrFail($variant->getKey());
    }

    protected function activeReservedQuantity(Variant $variant): int
    {
        return (int) StockReservation::query()
            ->where('variant_id', $variant->id)
            ->active()
            ->sum('quantity');
    }

    protected function positiveQuantity(int $quantity): int
    {
        if ($quantity < 1) {
            throw CommerceException::make('quantity_invalid');
        }

        return $quantity;
    }

    protected function variantName(Variant $variant): string
    {
        return $variant->product?->displayName() ?: ($variant->sku ?: (string) $variant->id);
    }
}
