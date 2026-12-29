<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class ProductRequest extends TranslatedRequest
{
    public const MAX_OPTIONS = 3;

    public const MAX_VARIANTS = 100;

    protected function translationTable(): string
    {
        return 'ecommerce_product_translations';
    }

    protected function translationForeignKey(): string
    {
        return 'product_id';
    }

    protected function model(): ?Model
    {
        return $this->route('product');
    }

    /**
     * Options and variants arrive as one JSON field so a large matrix is not
     * silently truncated by PHP's `max_input_vars`.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $matrix = json_decode((string) $this->input('matrix'), true);

        $this->merge([
            'options' => array_values((array) ($matrix['options'] ?? [])),
            'variants' => array_values((array) ($matrix['variants'] ?? [])),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'translations' => __('ecommerce.fields.name'),
            'translations.*.name' => __('ecommerce.fields.name'),
            'translations.*.slug' => __('ecommerce.fields.slug'),
            'translations.*.description' => __('ecommerce.fields.description'),
            'variants.*.sku' => __('ecommerce.fields.sku'),
            'variants.*.price' => __('ecommerce.fields.price'),
            'variants.*.compare_at_price' => __('ecommerce.fields.compare_at_price'),
            'variants.*.stock' => __('ecommerce.fields.stock'),
            'options.*.name' => __('ecommerce.fields.option_name'),
            'options.*.values' => __('ecommerce.fields.option_values'),
            'brand' => __('ecommerce.fields.brand'),
            'status' => __('ecommerce.fields.status'),
            'images' => __('ecommerce.fields.images'),
            'publish_at' => __('ecommerce.products.publish_at'),
            'tags' => __('ecommerce.products.tags'),
            'related_ids' => __('ecommerce.products.related'),
            'related_ids.*' => __('ecommerce.products.related'),
            'upsell_ids' => __('ecommerce.products.upsells'),
            'upsell_ids.*' => __('ecommerce.products.upsells'),
            'translations.*.meta_title' => __('ecommerce.products.meta_title'),
            'translations.*.meta_description' => __('ecommerce.products.meta_description'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $base = Currency::base();
        $money = ['regex:'.Money::pattern($base)];

        $rules = $this->translationRules() + [
            'translations.*.content' => ['nullable', 'string'],
            'translations.*.meta_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([Product::STATUS_DRAFT, Product::STATUS_PUBLISHED])],
            'brand' => ['nullable', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['uuid', 'exists:ecommerce_categories,id'],
            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['uuid', 'exists:media_items,id'],
            'publish_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'related_ids' => ['nullable', 'array'],
            'related_ids.*' => ['uuid', 'exists:ecommerce_products,id'],
            'upsell_ids' => ['nullable', 'array'],
            'upsell_ids.*' => ['uuid', 'exists:ecommerce_products,id'],
            'options' => ['array', 'max:'.self::MAX_OPTIONS],
            'options.*.name' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'options.*.values' => ['required', 'array', 'min:1', 'max:30'],
            'options.*.values.*' => ['required', 'string', 'max:50'],
            'options.*.translations' => ['nullable', 'array'],
            'options.*.translations.*.name' => ['nullable', 'string', 'max:50'],
            'options.*.translations.*.values' => ['nullable', 'array', 'max:30'],
            'options.*.translations.*.values.*' => ['nullable', 'string', 'max:50'],
            'variants' => ['required', 'array', 'min:1', 'max:'.self::MAX_VARIANTS],
            'variants.*.id' => ['nullable', 'uuid', 'distinct'],
            'variants.*.values' => ['present', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:100', 'distinct:ignore_case'],
            'variants.*.price' => ['required', ...$money],
            'variants.*.compare_at_price' => ['nullable', ...$money],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.original_stock' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active' => ['boolean'],
            'variants.*.prices' => ['nullable', 'array'],
        ];

        foreach ($this->activeNonBaseCurrencies() as $code) {
            $pattern = 'regex:'.Money::pattern($code);
            $rules["variants.*.prices.$code"] = ['nullable', 'array'];
            $rules["variants.*.prices.$code.price"] = ['nullable', $pattern];
            $rules["variants.*.prices.$code.compare_at_price"] = ['nullable', $pattern];
        }

        return $rules;
    }

    /**
     * @return list<string>
     */
    protected function activeNonBaseCurrencies(): array
    {
        return Currency::activeNonBase();
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isEmpty()) {
                $this->validateMatrix($validator);
            }
        });
    }

    /**
     * Within one language two values of an option must stay distinguishable.
     *
     * @param  array<int, array<string, mixed>>  $options
     */
    protected function validateOptionLabels(Validator $validator, array $options): void
    {
        foreach ($options as $index => $option) {
            $values = array_values($option['values']);
            $locales = ['' => []] + ($option['translations'] ?? []);

            foreach ($locales as $translation) {
                $labels = array_map(
                    fn (string $value, int $position) => mb_strtolower(trim((string) ($translation['values'][$position] ?? '')) ?: $value),
                    $values,
                    array_keys($values)
                );

                if (count($labels) !== count(array_unique($labels))) {
                    $validator->errors()->add("options.$index", __('ecommerce.errors.option_duplicate', ['name' => $option['name']]));

                    break;
                }
            }
        }
    }

    protected function validateMatrix(Validator $validator): void
    {
        $options = $this->input('options');
        $productId = $this->model()?->getKey();
        $combinations = [];
        $base = Currency::base();
        $currencies = $this->activeNonBaseCurrencies();

        $this->validateOptionLabels($validator, $options);

        foreach ($this->input('variants') as $index => $variant) {
            $values = array_values($variant['values']);
            $field = "variants.$index";

            $valid = count($values) === count($options);

            foreach ($valid ? $values : [] as $position => $value) {
                $valid = $valid && in_array($value, $options[$position]['values'], true);
            }

            if (! $valid) {
                $validator->errors()->add($field, __('ecommerce.errors.variant_options'));
            }

            $combinations[] = json_encode($values);

            if (filled($variant['id'] ?? null)
                && ! Variant::query()->whereKey($variant['id'])->where('product_id', $productId)->exists()) {
                $validator->errors()->add($field, __('ecommerce.errors.variant_unavailable'));
            }

            if (filled($variant['sku'] ?? null) && Variant::query()
                ->where('sku', $variant['sku'])
                ->when($productId, fn ($query) => $query->where('product_id', '!=', $productId))
                ->exists()) {
                $validator->errors()->add("$field.sku", __('ecommerce.errors.sku_taken', ['sku' => $variant['sku']]));
            }

            if (filled($variant['compare_at_price'] ?? null)
                && Money::toCents(trim((string) $variant['compare_at_price']), $base) <= Money::toCents(trim((string) $variant['price']), $base)) {
                $validator->errors()->add("$field.compare_at_price", __('ecommerce.errors.compare_price'));
            }

            $this->validateCurrencyPrices($validator, $field, $variant, $currencies);
        }

        if (count($combinations) !== count(array_unique($combinations))) {
            $validator->errors()->add('variants', __('ecommerce.errors.variant_duplicate'));
        }
    }

    /**
     * @param  list<string>  $currencies
     * @param  array<string, mixed>  $variant
     */
    protected function validateCurrencyPrices(Validator $validator, string $field, array $variant, array $currencies): void
    {
        if (! array_key_exists('prices', $variant) || $variant['prices'] === null) {
            return;
        }

        $prices = $variant['prices'];

        if (! is_array($prices)) {
            $validator->errors()->add("$field.prices", __('ecommerce.errors.currency_invalid'));

            return;
        }

        $reportedUnknown = false;

        foreach ($prices as $code => $row) {
            $code = (string) $code;

            if (! in_array($code, $currencies, true)) {
                if (! $reportedUnknown) {
                    $validator->errors()->add("$field.prices", __('ecommerce.errors.currency_invalid'));
                    $reportedUnknown = true;
                }

                continue;
            }

            if (! is_array($row)) {
                continue;
            }

            $price = $row['price'] ?? null;
            $compareAt = $row['compare_at_price'] ?? null;
            $priceFilled = filled($price);
            $compareFilled = filled($compareAt);

            if ($compareFilled && ! $priceFilled) {
                $validator->errors()->add(
                    "$field.prices.$code.compare_at_price",
                    __('ecommerce.errors.price_compare_currency', ['currency' => $code])
                );

                continue;
            }

            if ($priceFilled && $compareFilled) {
                $pattern = Money::pattern($code);
                $priceValue = trim((string) $price);
                $compareValue = trim((string) $compareAt);

                if (preg_match($pattern, $priceValue) === 1
                    && preg_match($pattern, $compareValue) === 1
                    && Money::toMinor($compareValue, $code) <= Money::toMinor($priceValue, $code)) {
                    $validator->errors()->add("$field.prices.$code.compare_at_price", __('ecommerce.errors.compare_price'));
                }
            }
        }
    }
}
