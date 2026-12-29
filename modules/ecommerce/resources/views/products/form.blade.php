@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $selected = session()->hasOldInput() ? (array) old('categories', []) : ($product->exists ? $product->categories->pluck('id')->all() : []);
        $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white';
    @endphp

    <form
        method="POST"
        action="{{ $product->exists ? route('admin.ecommerce.products.update', $product) : route('admin.ecommerce.products.store') }}"
        x-data="ecommerceProductForm(@js(['matrix' => $matrix, 'images' => $images, 'locales' => $locales, 'currencies' => $currencies]))"
        x-on:submit="$refs.matrix.value = payload()"
        class="space-y-6"
        novalidate
    >
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="matrix" x-ref="matrix">

        <x-ui.card class="space-y-5 p-5">
            @include('ecommerce::partials.translations', ['model' => $product, 'withContent' => true, 'withSeo' => true])
        </x-ui.card>

        <x-ui.card class="space-y-5 p-5">
            <x-ui.select name="status" :label="__('ecommerce.fields.status')">
                @foreach (['draft', 'published'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $product->status) === $status)>{{ __('ecommerce.product_status.'.$status) }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input name="brand" :label="__('ecommerce.fields.brand')" :value="$product->brand" />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="publish_at" type="datetime-local" :label="__('ecommerce.products.publish_at')" :value="$product->publish_at?->format('Y-m-d\TH:i')" />
                <x-ui.input name="tags" :label="__('ecommerce.products.tags')" :value="$tags" :hint="__('ecommerce.products.tags_hint')" maxlength="1000" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ([['name' => 'related_ids', 'label' => __('ecommerce.products.related'), 'selected' => $relatedIds], ['name' => 'upsell_ids', 'label' => __('ecommerce.products.upsells'), 'selected' => $upsellIds]] as $list)
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ $list['label'] }}</p>
                        <div class="max-h-56 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                            @forelse ($allProducts as $candidate)
                                <label class="flex cursor-pointer items-center gap-2 text-sm">
                                    <input type="checkbox" name="{{ $list['name'] }}[]" value="{{ $candidate->id }}" @checked(in_array($candidate->id, $list['selected'], true))>
                                    <span>{{ $candidate->displayName() }}</span>
                                </label>
                            @empty
                                <p class="text-sm text-slate-500">{{ __('ecommerce.empty') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.nav.categories') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                            <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selected, true))>
                            {{ $category->displayName() }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.fields.images') }}</p>
                <div class="flex flex-wrap items-center gap-3">
                    <template x-for="(image, index) in images" :key="image.id">
                        <div class="flex flex-col items-center gap-1">
                            <input type="hidden" name="images[]" :value="image.id">
                            <img :src="image.preview ? (image.preview.thumb_url || image.preview.url) : ''" alt="" class="h-16 w-24 rounded-lg border border-slate-200 object-contain dark:border-slate-700">
                            <button type="button" x-on:click="images.splice(index, 1)" class="text-xs text-rose-500 hover:underline">{{ __('ecommerce.actions.delete') }}</button>
                        </div>
                    </template>
                    <x-ui.button variant="secondary" icon="image-plus" x-on:click="addImage()">{{ __('ecommerce.actions.add_image') }}</x-ui.button>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card class="space-y-5 p-5">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.products.options') }}</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('ecommerce.products.options_hint') }}</p>
            </div>

            <template x-for="(option, index) in options" :key="index">
                <div class="space-y-3">
                <div class="grid gap-3 sm:grid-cols-3">
                    <input type="text" x-model="option.name" placeholder="{{ __('ecommerce.products.option_name') }}" class="{{ $field }}">
                    <input type="text" x-model="option.text" placeholder="{{ __('ecommerce.products.option_values') }}" class="{{ $field }}">
                    <div>
                        <x-ui.button variant="ghost" icon="trash-2" x-on:click="options.splice(index, 1)">{{ __('ecommerce.actions.delete') }}</x-ui.button>
                    </div>
                </div>

                @if (count($locales) > 1)
                    <details>
                        <summary class="cursor-pointer text-sm text-slate-500 dark:text-slate-400">{{ __('ecommerce.products.translate_option') }}</summary>
                        <div class="mt-3 space-y-3">
                            @foreach ($locales as $code)
                                <div class="space-y-1">
                                    <p class="text-xs font-semibold uppercase text-slate-500">{{ $code }}</p>
                                    <input type="text" x-model="option.translations[@js($code)].name" :placeholder="option.name" class="{{ $field }}">
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <template x-for="value in parse(option.text)" :key="value">
                                            <label class="block text-xs text-slate-500">
                                                <span x-text="value"></span>
                                                <input type="text" x-model="option.translations[@js($code)].values[value]" :placeholder="value" class="{{ $field }}">
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
                </div>
            </template>

            @if (count($currencies) > 0)
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm dark:border-white/[0.08] dark:bg-slate-900/60">
                    <p class="font-medium text-slate-900 dark:text-white">{{ __('ecommerce.products.prices') }}</p>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">
                        {{ __('ecommerce.products.auto_price', ['base' => $baseCurrency, 'currency' => implode(', ', $currencies)]) }}
                    </p>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                        @foreach ($currencies as $code)
                            <span>{{ __('ecommerce.products.price_currency', ['currency' => $code]) }} / {{ __('ecommerce.products.compare_at_price_currency', ['currency' => $code]) }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="outline" icon="plus" x-show="options.length < 3" x-on:click="options.push(option({}))">{{ __('ecommerce.products.add_option') }}</x-ui.button>
                <x-ui.button variant="secondary" icon="refresh-cw" x-on:click="generate()">{{ __('ecommerce.products.generate') }}</x-ui.button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" style="min-width: {{ 48 + count($currencies) * 12 }}rem">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('ecommerce.fields.variant') }}</th>
                            <th class="px-4 py-3">SKU</th>
                            <th class="px-4 py-3">{{ __('ecommerce.fields.price') }} ({{ $baseCurrency }})</th>
                            <th class="px-4 py-3">{{ __('ecommerce.fields.compare_at_price') }} ({{ $baseCurrency }})</th>
                            @foreach ($currencies as $code)
                                <th class="px-4 py-3">{{ __('ecommerce.products.price_currency', ['currency' => $code]) }}</th>
                                <th class="px-4 py-3">{{ __('ecommerce.products.compare_at_price_currency', ['currency' => $code]) }}</th>
                            @endforeach
                            <th class="px-4 py-3">{{ __('ecommerce.fields.stock') }}</th>
                            <th class="px-4 py-3">{{ __('ecommerce.fields.active') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(variant, index) in variants" :key="variant.key">
                            <tr>
                                <td class="px-4 py-3 font-medium" x-text="variant.values.join(' / ') || @js(__('ecommerce.products.default_variant'))"></td>
                                <td class="px-4 py-3"><input type="text" x-model="variant.sku" class="{{ $field }}"></td>
                                <td class="px-4 py-3"><input type="text" inputmode="decimal" x-model="variant.price" placeholder="{{ __('ecommerce.fields.price') }} ({{ $baseCurrency }})" aria-label="{{ __('ecommerce.fields.price') }} ({{ $baseCurrency }})" class="{{ $field }}"></td>
                                <td class="px-4 py-3"><input type="text" inputmode="decimal" x-model="variant.compare_at_price" placeholder="{{ __('ecommerce.fields.compare_at_price') }} ({{ $baseCurrency }})" aria-label="{{ __('ecommerce.fields.compare_at_price') }} ({{ $baseCurrency }})" class="{{ $field }}"></td>
                                @foreach ($currencies as $code)
                                    @php
                                        $decimals = \Modules\Ecommerce\Support\Currency::decimals($code);
                                        $decimalHint = $decimals > 0 ? ', 0.'.str_repeat('0', $decimals) : '';
                                    @endphp
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            inputmode="decimal"
                                            x-model="variant.prices[@js($code)].price"
                                            placeholder="{{ __('ecommerce.fields.price') }} ({{ $code.$decimalHint }})"
                                            aria-label="{{ __('ecommerce.products.price_currency', ['currency' => $code]) }}"
                                            title="{{ __('ecommerce.products.auto_price', ['base' => $baseCurrency, 'currency' => $code]) }}"
                                            class="{{ $field }}"
                                        >
                                    </td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="text"
                                            inputmode="decimal"
                                            x-model="variant.prices[@js($code)].compare_at_price"
                                            placeholder="{{ __('ecommerce.fields.compare_at_price') }} ({{ $code.$decimalHint }})"
                                            aria-label="{{ __('ecommerce.products.compare_at_price_currency', ['currency' => $code]) }}"
                                            title="{{ __('ecommerce.products.auto_price', ['base' => $baseCurrency, 'currency' => $code]) }}"
                                            class="{{ $field }}"
                                        >
                                    </td>
                                @endforeach
                                <td class="px-4 py-3"><input type="number" min="0" x-model="variant.stock" class="{{ $field }}"></td>
                                <td class="px-4 py-3"><input type="checkbox" x-model="variant.is_active"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        @if ($product->exists && $priceHistory->isNotEmpty())
            <x-ui.card class="space-y-4 p-5">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.products.price_history') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('ecommerce.fields.variant') }}</th>
                                <th class="px-4 py-3">{{ __('ecommerce.fields.currency') }}</th>
                                <th class="px-4 py-3">{{ __('ecommerce.products.old_price') }}</th>
                                <th class="px-4 py-3">{{ __('ecommerce.products.new_price') }}</th>
                                <th class="px-4 py-3">{{ __('ecommerce.products.changed_at') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($priceHistory as $entry)
                                @php
                                    $entryCurrency = $entry->currency ?: \Modules\Ecommerce\Support\Currency::base();
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        {{ $entry->variant?->sku ?: ($entry->variant?->options ? implode(' / ', $entry->variant->options) : '—') }}
                                    </td>
                                    <td class="px-4 py-3">{{ $entryCurrency }}</td>
                                    <td class="px-4 py-3">{{ $entry->old_price !== null ? \Modules\Ecommerce\Support\Money::format($entry->old_price, $entryCurrency) : '—' }}</td>
                                    <td class="px-4 py-3">{{ \Modules\Ecommerce\Support\Money::format($entry->new_price, $entryCurrency) }}</td>
                                    <td class="px-4 py-3">{{ $entry->created_at?->format('Y-m-d H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

        <div class="flex justify-end gap-3">
            <x-ui.button variant="outline" :href="route('admin.ecommerce.products.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
            <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
        </div>
    </form>

    <script>
        window.ecommerceProductForm = function (config) {
            var sequence = 0;
            var currencies = config.currencies || [];

            function normalizePrices(source) {
                var prices = {};

                Object.keys(source || {}).forEach(function (code) {
                    var entry = source[code] || {};
                    prices[code] = {
                        price: entry.price !== undefined && entry.price !== null ? String(entry.price) : '',
                        compare_at_price: entry.compare_at_price !== undefined && entry.compare_at_price !== null ? String(entry.compare_at_price) : ''
                    };
                });

                currencies.forEach(function (code) {
                    if (!prices[code]) {
                        prices[code] = { price: '', compare_at_price: '' };
                    }
                });

                return prices;
            }

            function row(data) {
                var source = data || {};
                var result = Object.assign(
                    { key: ++sequence, id: null, values: [], sku: '', price: '', compare_at_price: '', prices: {}, stock: 0, original_stock: null, is_active: true },
                    source
                );

                result.prices = normalizePrices(source.prices);

                return result;
            }

            function parse(text) {
                return Array.from(new Set(String(text).split(',').map(function (value) { return value.trim(); }).filter(Boolean)));
            }

            var variants = (config.matrix.variants || []).map(row);
            var locales = config.locales || [];

            // Translations are edited keyed by value, so they follow it when values
            // are reordered, and saved in the order of the values.
            function option(data) {
                var values = data.values || [];
                var translations = {};

                Array.from(new Set(locales.concat(Object.keys(data.translations || {})))).forEach(function (code) {
                    var saved = (data.translations || {})[code] || {};
                    var labels = {};

                    values.forEach(function (value, index) {
                        labels[value] = (saved.values || [])[index] || '';
                    });
                    translations[code] = { name: saved.name || '', values: labels };
                });

                return { name: data.name || '', text: values.join(', '), translations: translations };
            }

            return {
                images: config.images || [],
                options: (config.matrix.options || []).map(option),
                option: option,
                parse: parse,
                variants: variants.length ? variants : [row({})],

                addImage: function () {
                    var component = this;

                    window.openMediaPicker(function (item) {
                        if (item && !component.images.some(function (image) { return image.id === item.id; })) {
                            component.images.push({ id: item.id, preview: item });
                        }
                    });
                },

                // Rebuild the combinations, keeping what was typed for the ones that still exist.
                generate: function () {
                    var combinations = this.options.reduce(function (result, option) {
                        return result.flatMap(function (values) {
                            return parse(option.text).map(function (value) { return values.concat(value); });
                        });
                    }, [[]]);
                    var current = this.variants;
                    var template = current[0];

                    this.variants = combinations.map(function (values) {
                        var match = current.find(function (variant) {
                            return JSON.stringify(variant.values) === JSON.stringify(values);
                        });

                        return match || row({
                            values: values,
                            price: template ? template.price : '',
                            prices: template && template.prices ? template.prices : {}
                        });
                    });
                },

                payload: function () {
                    return JSON.stringify({
                        options: this.options.map(function (item) {
                            var values = parse(item.text);
                            var translations = {};

                            Object.keys(item.translations).forEach(function (code) {
                                var translation = item.translations[code];

                                translations[code] = {
                                    name: translation.name.trim(),
                                    values: values.map(function (value) { return (translation.values[value] || '').trim(); }),
                                };
                            });

                            return { name: item.name.trim(), values: values, translations: translations };
                        }),
                        variants: this.variants.map(function (variant) {
                            var data = Object.assign({}, variant);
                            delete data.key;
                            data.prices = normalizePrices(variant.prices);

                            return data;
                        }),
                    });
                },
            };
        };
    </script>
@endsection
