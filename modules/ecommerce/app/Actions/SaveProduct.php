<?php

namespace Modules\Ecommerce\Actions;

use Carbon\Carbon;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\StockMovement;
use Modules\Ecommerce\Models\Tag;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Services\PriceHistoryService;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class SaveProduct
{
    use SyncsTranslations;

    public function __construct(
        protected PriceHistoryService $priceHistory
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated product form data
     */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $options = array_map(fn (array $option): array => [
                'name' => $option['name'],
                'values' => array_values($option['values']),
                'translations' => $this->optionTranslations($option),
            ], $data['options'] ?? []);

            $product->fill([
                'status' => $data['status'],
                'brand' => $data['brand'] ?? null,
                'options' => $options,
                'images' => array_values($data['images'] ?? []),
                'publish_at' => $this->parsePublishAt($data['publish_at'] ?? null),
            ])->save();

            $this->syncTranslations($product, $data['translations']);
            $product->categories()->sync($data['categories'] ?? []);
            $this->syncTags($product, $data['tags'] ?? null);
            $product->syncRelated($data['related_ids'] ?? []);
            $product->syncUpsells($data['upsell_ids'] ?? []);
            $this->syncVariants($product, $options, $data['variants']);

            do_action('ecommerce.product.saved', $product);

            return $product;
        });
    }

    protected function parsePublishAt(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function syncTags(Product $product, mixed $tags): void
    {
        $names = is_array($tags) ? $tags : explode(',', (string) $tags);
        $unique = [];

        foreach ($names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            $unique[$key] ??= $name;
        }

        $ids = [];

        foreach ($unique as $name) {
            $tag = Tag::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first()
                ?? Tag::query()->create([
                    'name' => $name,
                    'slug' => Tag::uniqueSlug($name),
                ]);
            $ids[] = $tag->getKey();
        }

        $product->tags()->sync($ids);
    }

    /**
     * Keeps only the languages that translate something.
     *
     * @param  array<string, mixed>  $option
     * @return array<string, array{name: string, values: list<string>}>
     */
    protected function optionTranslations(array $option): array
    {
        $translations = [];

        foreach ($option['translations'] ?? [] as $locale => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $values = array_map(fn ($value) => trim((string) $value), array_values($row['values'] ?? []));

            if ($name !== '' || array_filter($values, fn (string $value) => $value !== '') !== []) {
                $translations[$locale] = ['name' => $name, 'values' => $values];
            }
        }

        return $translations;
    }

    /**
     * @param  array<int, array{name: string, values: list<string>}>  $options
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function syncVariants(Product $product, array $options, array $rows): void
    {
        $product->variants()->whereNotIn('id', array_filter(array_column($rows, 'id')))->delete();

        // Cleared first so two variants can swap SKUs within one save.
        $product->variants()->update(['sku' => null]);

        $existing = $product->variants()->lockForUpdate()->get()->keyBy('id');
        $userId = auth()->id();
        $userId = $userId !== null ? (string) $userId : null;
        $baseCurrency = Currency::base();
        $currencyCodes = Currency::activeNonBase();

        foreach (array_values($rows) as $position => $row) {
            $variant = $existing->get($row['id'] ?? '') ?? new Variant(['product_id' => $product->getKey()]);
            $exists = $variant->exists;
            $oldPrice = $exists ? (int) $variant->getOriginal('price') : null;
            $oldStock = $exists ? (int) $variant->getOriginal('stock') : null;
            $stock = (int) $row['stock'];

            // Apply the admin's change as a difference, so units sold while the
            // form was open are not put back.
            if ($exists && isset($row['original_stock'])) {
                $stock = max(0, $variant->stock + $stock - (int) $row['original_stock']);
            }

            $pricesSubmitted = array_key_exists('prices', $row) && is_array($row['prices']);
            $oldEffectivePrices = [];

            if ($exists && $pricesSubmitted) {
                foreach ($currencyCodes as $code) {
                    $oldEffectivePrices[$code] = $this->effectivePriceFor($variant, $code);
                }
            }

            $newPrice = Money::toCents((string) $row['price'], $baseCurrency);

            $variant->fill([
                'options' => array_combine(array_column($options, 'name'), array_values($row['values'])),
                'sku' => $row['sku'] ?? null ?: null,
                'price' => $newPrice,
                'compare_at_price' => filled($row['compare_at_price'] ?? null)
                    ? Money::toCents((string) $row['compare_at_price'], $baseCurrency)
                    : null,
                'stock' => $stock,
                'is_active' => (bool) ($row['is_active'] ?? false),
                'position' => $position,
            ])->save();

            if ($exists && $oldPrice !== null && $oldPrice !== $newPrice) {
                $this->priceHistory->record($variant, $oldPrice, $newPrice, $userId, $baseCurrency);
            }

            if ($pricesSubmitted) {
                foreach ($currencyCodes as $code) {
                    $input = $row['prices'][$code] ?? [];
                    $input = is_array($input) ? $input : [];
                    $priceInput = $input['price'] ?? null;
                    $compareInput = $input['compare_at_price'] ?? null;

                    if (filled($priceInput)) {
                        $explicitPrice = Money::toMinor(trim((string) $priceInput), $code);
                        $variant->prices()->updateOrCreate(
                            ['currency' => $code],
                            [
                                'price' => $explicitPrice,
                                'compare_at_price' => filled($compareInput)
                                    ? Money::toMinor(trim((string) $compareInput), $code)
                                    : null,
                            ]
                        );
                        $newEffectivePrice = $explicitPrice;
                    } else {
                        $variant->prices()->where('currency', $code)->delete();
                        $newEffectivePrice = $this->fallbackPriceFor($newPrice, $code);
                    }

                    $oldEffectivePrice = $oldEffectivePrices[$code] ?? null;

                    if ($exists
                        && $oldEffectivePrice !== null
                        && $newEffectivePrice !== null
                        && $oldEffectivePrice !== $newEffectivePrice) {
                        $this->priceHistory->record(
                            $variant,
                            $oldEffectivePrice,
                            $newEffectivePrice,
                            $userId,
                            $code
                        );
                    }
                }
            }

            if ($exists && $oldStock !== null && $oldStock !== $stock) {
                StockMovement::query()->create([
                    'variant_id' => $variant->id,
                    'type' => StockMovement::TYPE_ADJUSTMENT,
                    'quantity' => $stock - $oldStock,
                    'note' => 'Product form',
                ]);
            }
        }
    }

    protected function effectivePriceFor(Variant $variant, string $code): ?int
    {
        try {
            return $variant->priceFor($code);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function fallbackPriceFor(int $baseMinor, string $code): ?int
    {
        try {
            return Currency::convertFromBase($baseMinor, $code);
        } catch (\Throwable) {
            return null;
        }
    }
}
