@extends('frontend.layout')

@php
    $messages = $messages ?? trans('frontend');
    $product = $product ?? [];
    $reviews = $reviews ?? [];
    $reviewStatus = $reviewStatus ?? null;
    $productName = $product['name'] ?? ($heading ?? '');
    $heading = $heading ?? $productName;
    $locale = app()->getLocale();
    $variants = $product['variants'] ?? [];
    $options = $product['options'] ?? [];
    $gallery = $product['gallery'] ?? [];
    if (count($gallery) === 0 && ! empty($product['image'])) {
        $gallery = [$product['image']];
    }
    $gallery = array_values($gallery);
    $defaultVariant = collect($variants)->first(fn ($variant) => ! empty($variant['in_stock'])) ?? ($variants[0] ?? null);
    $defaultId = $defaultVariant['id'] ?? null;
    $defaultCanBuy = (bool) ($defaultVariant['in_stock'] ?? false);
    $defaultSku = $defaultVariant['sku'] ?? null;
    $defaultStock = (int) ($defaultVariant['stock'] ?? 0);
    $defaultBackorder = (bool) ($defaultVariant['allow_backorder'] ?? false);
    $defaultMaxQty = ($defaultStock > 0 && ! $defaultBackorder) ? $defaultStock : 99;
    $defaultStockLabel = ! $defaultCanBuy
        ? ($messages['out_of_stock'] ?? 'Out of stock')
        : (($defaultStock > 0 && $defaultStock <= 5 && ! $defaultBackorder)
            ? str_replace(':count', $defaultStock, $messages['only_left'] ?? 'Only :count left')
            : ($messages['in_stock'] ?? 'In stock'));
    $labels = [
        'out_of_stock' => $messages['out_of_stock'] ?? 'Out of stock',
        'in_stock' => $messages['in_stock'] ?? 'In stock',
        'only_left' => $messages['only_left'] ?? 'Only :count left',
    ];
    $firstGalleryUrl = $gallery[0]['url'] ?? '';
    $firstGalleryAlt = $gallery[0]['alt'] ?? $productName;
    $shortDescription = $product['short_description'] ?? ($product['description'] ?? null);
    $metaTitle = $product['meta_title'] ?: $productName;
    $metaDescriptionSource = $product['meta_description'] ?: ($shortDescription ?: ($product['description'] ?? ''));
    $metaDescription = $metaDescriptionSource
        ? \Illuminate\Support\Str::limit(trim(strip_tags((string) $metaDescriptionSource)), 160)
        : __('frontend.meta_description_product', ['name' => $productName]);
    $related = $product['related'] ?? [];
    $upsells = $product['upsells'] ?? [];
    $reviewCount = (int) ($product['rating_count'] ?? 0);
    $reviewAvg = (float) ($product['rating_avg'] ?? 0);
    $ratingLabel = $messages['rating'] ?? 'Rating';
    $inputClass = 'w-full border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15';
    $variantJson = \Illuminate\Support\Js::from($variants);
    $defaultIdJson = \Illuminate\Support\Js::from($defaultId);
    $labelsJson = \Illuminate\Support\Js::from($labels);
    $fallbackPriceJson = \Illuminate\Support\Js::from($product['price_formatted'] ?? '');
    $fallbackCompareJson = \Illuminate\Support\Js::from($product['compare_price_formatted'] ?? '');
    $defaultVariantJson = \Illuminate\Support\Js::from($defaultCanBuy);
@endphp

@section('title', $metaTitle)
@section('description', $metaDescription)
@section('og_type', 'product')
@if ($firstGalleryUrl !== '')
    @section('og_image', $firstGalleryUrl)
@endif

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', [
        'title' => $productName,
        'crumbs' => ! empty($product['category_url']) && ! empty($product['category_name']) ? [$product['category_name'] => $product['category_url']] : [],
    ])
@endsection

@section('content')
    <div class="grid gap-10 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <div
        x-data="{
            variants: {{ $variantJson }},
            selectedId: {{ $defaultIdJson }},
            qty: 1,
            labels: {{ $labelsJson }},
            get selected() {
                return this.variants.find((v) => String(v.id) === String(this.selectedId)) || this.variants[0] || null;
            },
            get price() {
                return this.selected ? this.selected.price_formatted : {{ $fallbackPriceJson }};
            },
            get comparePrice() {
                return this.selected && this.selected.compare_price_formatted ? this.selected.compare_price_formatted : {{ $fallbackCompareJson }};
            },
            get hasDiscount() {
                return !!(this.selected && this.selected.compare_price && this.selected.compare_price > this.selected.price);
            },
            get discountPercent() {
                return this.hasDiscount ? Math.round(((this.selected.compare_price - this.selected.price) / this.selected.compare_price) * 100) : 0;
            },
            get maxQty() {
                if (!this.selected) return 99;
                return this.selected.stock > 0 && !this.selected.allow_backorder ? this.selected.stock : 99;
            },
            get canBuy() {
                return !!(this.selected && this.selected.in_stock);
            },
            get stockLabel() {
                if (!this.selected || !this.selected.in_stock) return this.labels.out_of_stock;
                if (this.selected.stock > 0 && this.selected.stock <= 5 && !this.selected.allow_backorder) {
                    return this.labels.only_left.replace(':count', this.selected.stock);
                }
                return this.labels.in_stock;
            },
            selectVariant(id) {
                this.selectedId = id;
                this.qty = 1;
            }
        }"
        class="min-w-0 space-y-10"
    >
        <section class="grid gap-8 md:grid-cols-2">
            {{-- Gallery --}}
            <div
                x-data="{ active: 0, images: {{ \Illuminate\Support\Js::from($gallery) }} }"
                class="min-w-0"
            >
                <div class="relative aspect-square overflow-hidden border border-slate-200/70 bg-white">
                    <img
                        :src="images[active]?.url ?? {{ \Illuminate\Support\Js::from($firstGalleryUrl) }}"
                        :alt="images[active]?.alt ?? {{ \Illuminate\Support\Js::from($firstGalleryAlt) }}"
                        src="{{ $firstGalleryUrl }}"
                        alt="{{ $firstGalleryAlt }}"
                        width="800"
                        height="800"
                        class="h-full w-full object-cover"
                    >
                    @if (empty($product['in_stock']))
                        <span class="absolute left-3 top-3 inline-flex items-center bg-slate-700/90 px-2.5 py-1 text-xs font-semibold text-white">
                            {{ $messages['out_of_stock'] ?? 'Out of stock' }}
                        </span>
                    @else
                        <span x-show="hasDiscount" x-cloak class="absolute left-3 top-3 inline-flex items-center bg-brand px-2.5 py-1 text-xs font-bold text-white" x-text="'-' + discountPercent + '%'">
                            -{{ (int) ($product['discount_percent'] ?? 0) }}%
                        </span>
                    @endif
                </div>

                @if (count($gallery) > 1)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($gallery as $index => $image)
                            <button
                                type="button"
                                @click="active = {{ $index }}"
                                :aria-pressed="active === {{ $index }} ? 'true' : 'false'"
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                aria-label="{{ str_replace(':number', (string) ($index + 1), $messages['gallery_thumbnail'] ?? 'Product image :number') }}"
                                class="h-16 w-16 shrink-0 overflow-hidden border bg-white p-1 transition sm:h-20 sm:w-20"
                                :class="active === {{ $index }} ? 'border-brand ring-2 ring-brand/20' : 'border-slate-200 hover:border-slate-300'"
                            >
                                <img
                                    src="{{ $image['thumb'] ?? ($image['url'] ?? '') }}"
                                    alt="{{ $image['alt'] ?? $productName }}"
                                    width="160"
                                    height="160"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                >
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Product info --}}
            <div class="min-w-0">
                @if (! empty($product['brand']) || ! empty($product['category_name']))
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide">
                        @if (! empty($product['brand']))
                            <span class="rounded-md bg-ink/5 px-2 py-1 text-ink">{{ $product['brand'] }}</span>
                        @endif
                        @if (! empty($product['category_name']))
                            @if (! empty($product['category_url']))
                                <a href="{{ $product['category_url'] }}" class="inline-flex min-h-6 items-center rounded-md bg-slate-100 px-2 py-1 text-slate-600 transition-colors hover:text-brand">{{ $product['category_name'] }}</a>
                            @else
                                <span class="rounded-md bg-slate-100 px-2 py-1 text-slate-600">{{ $product['category_name'] }}</span>
                            @endif
                        @endif
                    </div>
                @endif

                <h1 class="text-2xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">{{ $productName }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                    @if ($reviewCount > 0)
                        @include('frontend.components.rating', [
                            'rating' => $reviewAvg,
                            'count' => $reviewCount,
                            'starClass' => 'h-4 w-4',
                        ])
                        <span class="font-semibold text-slate-700">{{ number_format($reviewAvg, 1) }}</span>
                        <a href="#panel-reviews" class="inline-flex min-h-6 items-center text-slate-500 transition-colors hover:text-brand">
                            {{ str_replace(':count', (string) $reviewCount, $messages['reviews_count'] ?? ':count reviews') }}
                        </a>
                    @else
                        <a href="#panel-reviews" class="inline-flex min-h-6 items-center text-slate-500 transition-colors hover:text-brand">{{ $messages['no_reviews'] ?? 'No reviews yet.' }}</a>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1 bg-brand/5 px-4 py-3">
                    <span class="text-2xl font-semibold text-brand sm:text-3xl" x-text="price">{{ $product['price_formatted'] ?? '' }}</span>
                    @if (! empty($product['compare_price_formatted']))
                        <span class="text-base font-medium text-slate-400 line-through" x-show="hasDiscount" x-text="comparePrice">{{ $product['compare_price_formatted'] }}</span>
                    @endif
                    <span class="inline-flex items-center bg-brand px-2 py-0.5 text-xs font-bold text-white" x-show="hasDiscount" x-cloak x-text="'-' + discountPercent + '%'">
                        -{{ (int) ($product['discount_percent'] ?? 0) }}%
                    </span>
                </div>

                @if (! empty($shortDescription))
                    <p class="mt-4 text-sm leading-6 text-slate-600">{{ $shortDescription }}</p>
                @endif

                {{-- Variants --}}
                @if (count($variants) > 1)
                    <div class="mt-5">
                        <p id="variant-label" class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            {{ $messages['select_variant'] ?? 'Choose an option' }}
                        </p>
                        <div role="group" aria-labelledby="variant-label" class="grid gap-2 sm:grid-cols-2">
                            @foreach ($variants as $variant)
                                @php
                                    $variantLabel = $variant['label'] ?: ($variant['sku'] ?: ($messages['product'] ?? 'Product'));
                                    $isSelected = $defaultVariant !== null && (string) $defaultVariant['id'] === (string) $variant['id'];
                                    $variantIdJs = \Illuminate\Support\Js::from($variant['id']);
                                    $compare = $variant['compare_price_formatted'] ?? null;
                                @endphp
                                <button
                                    type="button"
                                    @click="selectVariant({{ $variantIdJs }})"
                                    :aria-pressed="String(selectedId) === String({{ $variantIdJs }}) ? 'true' : 'false'"
                                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                    @if (empty($variant['in_stock'])) disabled @endif
                                    :disabled="{{ \Illuminate\Support\Js::from(empty($variant['in_stock'])) }}"
                                    class="flex flex-col gap-0.5 border px-3 py-2 text-left text-sm transition disabled:cursor-not-allowed disabled:opacity-50"
                                    :class="String(selectedId) === String({{ $variantIdJs }}) ? 'border-brand bg-brand/5 ring-2 ring-brand/15' : 'border-slate-200 bg-white hover:border-slate-300'"
                                >
                                    <span class="font-semibold text-slate-800">{{ $variantLabel }}</span>
                                    <span class="flex flex-wrap items-baseline gap-2">
                                        <span class="font-bold text-brand">{{ $variant['price_formatted'] ?? '' }}</span>
                                        @if ($compare)
                                            <span class="text-xs text-slate-400 line-through">{{ $compare }}</span>
                                        @endif
                                    </span>
                                    <span class="text-xs {{ empty($variant['in_stock']) ? 'text-slate-400' : 'text-emerald-600' }}">
                                        {{ empty($variant['in_stock'])
                                            ? ($messages['out_of_stock'] ?? 'Out of stock')
                                            : (($variant['stock'] > 0 && $variant['stock'] <= 5 && empty($variant['allow_backorder']))
                                                ? str_replace(':count', (string) $variant['stock'], $messages['only_left'] ?? 'Only :count left')
                                                : ($messages['in_stock'] ?? 'In stock')) }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @elseif (count($variants) === 1)
                    <p class="mt-5 text-sm text-slate-600">
                        <span class="font-semibold text-slate-700">{{ $messages['select_variant'] ?? 'Choose an option' }}:</span>
                        {{ $variants[0]['label'] ?: ($variants[0]['sku'] ?: ($messages['product'] ?? 'Product')) }}
                    </p>
                @endif

                <p class="mt-4 flex items-center gap-2 text-sm font-medium" :class="canBuy ? 'text-emerald-600' : 'text-slate-400'">
                    <span class="inline-block h-2 w-2 rounded-full" :class="canBuy ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                    <span x-text="stockLabel">{{ $defaultStockLabel }}</span>
                </p>

                <form action="{{ home_url('cart/items', $locale) }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $defaultId }}" :value="selected ? selected.id : ''">

                    <div class="flex flex-wrap items-center gap-3">
                        <label for="product-quantity" class="text-sm font-semibold text-slate-700">{{ $messages['quantity'] ?? 'Quantity' }}</label>
                        <div class="inline-flex items-stretch overflow-hidden border border-slate-200 bg-white">
                            <button type="button" class="px-3 py-2 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800" @click="if (qty > 1) qty--" aria-label="{{ $messages['quantity'] ?? 'Quantity' }} -">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
                            </button>
                            <input
                                id="product-quantity"
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                max="{{ $defaultMaxQty }}"
                                x-model.number="qty"
                                :max="maxQty"
                                inputmode="numeric"
                                class="w-16 border-x border-slate-200 px-2 py-2 text-center text-sm text-slate-700 focus:outline-none"
                            >
                            <button type="button" class="px-3 py-2 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800" @click="if (qty < maxQty) qty++" aria-label="{{ $messages['quantity'] ?? 'Quantity' }} +">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button
                            type="submit"
                            name="buy_now"
                            value="1"
                            :disabled="!canBuy"
                            @if (! $defaultCanBuy) disabled @endif
                            class="inline-flex flex-1 items-center justify-center bg-ink px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-ink/90 disabled:cursor-not-allowed disabled:bg-slate-300"
                        >
                            {{ $messages['buy_now'] ?? 'Buy now' }}
                        </button>
                        <button
                            type="submit"
                            :disabled="!canBuy"
                            @if (! $defaultCanBuy) disabled @endif
                            class="inline-flex flex-1 items-center justify-center gap-2 bg-brand px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-brand-dark disabled:cursor-not-allowed disabled:bg-slate-300"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.7a1 1 0 0 0 1-.8L20 7H6.2"/>
                                <circle cx="9.5" cy="19.5" r="1.2"/>
                                <circle cx="17" cy="19.5" r="1.2"/>
                            </svg>
                            {{ $messages['add_to_cart'] ?? 'Add to cart' }}
                        </button>
                    </div>
                </form>

                <dl class="mt-5 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                    @if ($defaultSku)
                        <div class="flex gap-3 py-2">
                            <dt class="w-28 shrink-0 font-semibold text-slate-500">{{ $messages['sku'] ?? 'SKU' }}</dt>
                            <dd class="text-slate-800">
                                <span x-text="selected?.sku ?? {{ \Illuminate\Support\Js::from($defaultSku) }}">{{ $defaultSku }}</span>
                            </dd>
                        </div>
                    @endif
                    <div class="flex gap-3 py-2">
                        <dt class="w-28 shrink-0 font-semibold text-slate-500">{{ $messages['availability'] ?? 'Availability' }}</dt>
                        <dd class="text-slate-800">{{ $defaultStockLabel }}</dd>
                    </div>
                    @if (! empty($product['brand']))
                        <div class="flex gap-3 py-2">
                            <dt class="w-28 shrink-0 font-semibold text-slate-500">{{ $messages['brand_label'] ?? 'Brand' }}</dt>
                            <dd class="text-slate-800">{{ $product['brand'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($product['category_name']))
                        <div class="flex gap-3 py-2">
                            <dt class="w-28 shrink-0 font-semibold text-slate-500">{{ $messages['category_label'] ?? 'Category' }}</dt>
                            <dd class="text-slate-800">
                                @if (! empty($product['category_url']))
                                    <a href="{{ $product['category_url'] }}" class="inline-flex min-h-6 items-center text-brand hover:underline">{{ $product['category_name'] }}</a>
                                @else
                                    {{ $product['category_name'] }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if (count($options) > 0)
                        <div class="flex gap-3 py-2">
                            <dt class="w-28 shrink-0 font-semibold text-slate-500">{{ $messages['options'] ?? 'Options' }}</dt>
                            <dd class="space-y-1 text-slate-800">
                                @foreach ($options as $option)
                                    <div>
                                        <span class="font-medium">{{ $option['label'] ?? ($option['name'] ?? '') }}:</span>
                                        {{ implode(', ', array_column($option['values'] ?? [], 'label')) }}
                                    </div>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>

        {{-- Description --}}
        <div
            x-data="{
                tabs: ['description', 'details', 'reviews'],
                tab: ['#reviews', '#panel-reviews'].includes(window.location.hash) ? 'reviews' : 'description',
                select(key, focus = true) {
                    this.tab = key;
                    if (focus) {
                        this.$nextTick(() => this.$refs['tab-' + key]?.focus());
                    }
                },
                onTabKey(event) {
                    const index = this.tabs.indexOf(this.tab);
                    let next = null;
                    if (event.key === 'ArrowRight') next = (index + 1) % this.tabs.length;
                    if (event.key === 'ArrowLeft') next = (index - 1 + this.tabs.length) % this.tabs.length;
                    if (event.key === 'Home') next = 0;
                    if (event.key === 'End') next = this.tabs.length - 1;
                    if (next === null) return;
                    event.preventDefault();
                    this.select(this.tabs[next]);
                }
            }"
            @hashchange.window="if (['#reviews', '#panel-reviews'].includes(window.location.hash)) tab = 'reviews'"
        >
        <div class="mb-6 flex flex-wrap border-b border-slate-200" role="tablist" aria-label="{{ __('frontend.product_information') }}">
            @foreach (['description' => __('frontend.description'), 'details' => __('frontend.additional_info'), 'reviews' => __('frontend.reviews')] as $tabKey => $tabLabel)
                <button
                    type="button"
                    role="tab"
                    id="tab-{{ $tabKey }}"
                    x-ref="tab-{{ $tabKey }}"
                    aria-controls="panel-{{ $tabKey }}"
                    aria-selected="{{ $tabKey === 'description' ? 'true' : 'false' }}"
                    :aria-selected="(tab === '{{ $tabKey }}').toString()"
                    tabindex="{{ $tabKey === 'description' ? '0' : '-1' }}"
                    :tabindex="tab === '{{ $tabKey }}' ? '0' : '-1'"
                    @click="select('{{ $tabKey }}', false)"
                    @keydown="onTabKey($event)"
                    class="px-6 py-3 text-sm font-medium"
                    :class="tab === '{{ $tabKey }}' ? 'bg-teal text-white' : 'text-slate-600 hover:text-clay'"
                >{{ $tabLabel }}</button>
            @endforeach
        </div>

        <section id="panel-description" role="tabpanel" aria-labelledby="tab-description" x-show="tab === 'description'">
            @if (! empty($product['content']))
                <div class="article-content">{!! $product['content'] !!}</div>
            @else
                <p class="text-sm text-slate-500">{{ $messages['no_description'] ?? 'No description available.' }}</p>
            @endif
        </section>

        {{-- Additional information --}}
        <section id="panel-details" role="tabpanel" aria-labelledby="tab-details" x-show="tab === 'details'" x-cloak>
            <dl class="grid gap-x-8 gap-y-0 text-sm sm:grid-cols-2">
                @if ($defaultSku)
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['sku'] ?? 'SKU' }}</dt>
                        <dd class="text-slate-800">{{ $defaultSku }}</dd>
                    </div>
                @endif
                @if (! empty($product['brand']))
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['brand_label'] ?? 'Brand' }}</dt>
                        <dd class="text-slate-800">{{ $product['brand'] }}</dd>
                    </div>
                @endif
                @if (! empty($product['category_name']))
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['category_label'] ?? 'Category' }}</dt>
                        <dd class="text-slate-800">{{ $product['category_name'] }}</dd>
                    </div>
                @endif
                @foreach ($options as $option)
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $option['label'] ?? ($option['name'] ?? '') }}</dt>
                        <dd class="text-slate-800">{{ implode(', ', array_column($option['values'] ?? [], 'label')) }}</dd>
                    </div>
                @endforeach
                @if (count($variants) > 0)
                    <div class="flex gap-3 border-b border-slate-100 py-2 sm:col-span-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['select_variant'] ?? 'Choose an option' }}</dt>
                        <dd class="flex flex-wrap gap-1.5">
                            @foreach ($variants as $variant)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $variant['label'] ?: ($variant['sku'] ?: ($messages['product'] ?? 'Product')) }} — {{ $variant['price_formatted'] ?? '' }}
                                </span>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>
        </section>

        {{-- Reviews --}}
        <section id="panel-reviews" class="scroll-mt-24" x-show="tab === 'reviews'" x-cloak role="tabpanel" aria-labelledby="tab-reviews">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold tracking-tight text-ink">{{ $messages['customer_reviews'] ?? 'Customer reviews' }}</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $reviewCount }}</span>
            </div>

            @if ($reviewStatus)
                <div role="status" class="mb-4 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ $reviewStatus }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0 space-y-4">
                    @if ($reviewCount > 0)
                        <div class="flex flex-wrap items-center gap-3 bg-slate-50 px-4 py-3">
                            @include('frontend.components.rating', [
                                'rating' => $reviewAvg,
                                'count' => $reviewCount,
                                'starClass' => 'h-5 w-5',
                            ])
                            <span class="text-xl font-semibold text-ink">{{ number_format($reviewAvg, 1) }}</span>
                            <span class="text-sm text-slate-500">/ 5</span>
                            <span class="text-sm text-slate-500">{{ str_replace(':count', (string) $reviewCount, $messages['reviews_count'] ?? ':count reviews') }}</span>
                        </div>
                    @endif

                    @if (count($reviews) === 0)
                        <p class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                            {{ $messages['no_reviews'] ?? 'No reviews yet. Be the first to review this product.' }}
                        </p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($reviews as $review)
                                @php
                                    $reviewDate = ! empty($review['created_at'])
                                        ? \Illuminate\Support\Carbon::parse($review['created_at'])->locale(app()->getLocale())->isoFormat('L')
                                        : '';
                                @endphp
                                <li class="rounded-lg border border-slate-200/80 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            @include('frontend.components.rating', [
                                                'rating' => $review['rating'] ?? 0,
                                                'starClass' => 'h-3.5 w-3.5',
                                            ])
                                            <span class="text-sm font-semibold text-slate-800">{{ $review['author'] ?? ($messages['verified_customer'] ?? 'Verified customer') }}</span>
                                        </div>
                                        @if ($reviewDate !== '')
                                            <time class="text-xs text-slate-400" datetime="{{ $review['created_at'] }}">{{ $reviewDate }}</time>
                                        @endif
                                    </div>
                                    @if (! empty($review['title']))
                                        <h3 class="mt-2 text-sm font-bold text-slate-800">{{ $review['title'] }}</h3>
                                    @endif
                                    @if (! empty($review['body']))
                                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $review['body'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="min-w-0">
                    <form action="{{ home_url('products/'.$product['id'].'/reviews', $locale) }}" method="POST" class="space-y-4 border border-slate-200/80 bg-slate-50/60 p-4">
                        @csrf
                        <h3 class="text-base font-bold text-ink">{{ $messages['write_review'] ?? 'Write a review' }}</h3>

                        <fieldset>
                            <legend class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['rating'] ?? 'Rating' }} <span class="text-brand" aria-hidden="true">*</span>
                            </legend>
                            <div class="flex flex-wrap gap-1.5">
                                @for ($star = 5; $star >= 1; $star--)
                                    <label class="inline-flex cursor-pointer items-center gap-1 border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-semibold text-slate-600 transition-colors has-[:checked]:border-brand has-[:checked]:bg-brand/5 has-[:checked]:text-brand has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand/30">
                                        <input
                                            type="radio"
                                            name="rating"
                                            value="{{ $star }}"
                                            class="sr-only"
                                            @checked((int) old('rating', 5) === $star)
                                            required
                                        >
                                        <svg class="h-4 w-4 text-clay" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M10 1.6l2.47 5.01 5.53.8-4 3.9.94 5.51L10 14.22 5.06 16.82 6 11.31l-4-3.9 5.53-.8L10 1.6z"/>
                                        </svg>
                                        <span>{{ $star }}</span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating')
                                <p class="mt-1.5 text-xs font-medium text-brand" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div>
                            <label for="review-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['review_title'] ?? 'Review title' }}
                            </label>
                            <input
                                id="review-title"
                                type="text"
                                name="title"
                                value="{{ old('title') }}"
                                maxlength="180"
                                class="{{ $inputClass }} @error('title') border-brand @enderror"
                            >
                            @error('title')
                                <p class="mt-1.5 text-xs font-medium text-brand" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="review-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['review_body'] ?? 'Your review' }}
                            </label>
                            <textarea
                                id="review-body"
                                name="body"
                                rows="4"
                                maxlength="2000"
                                class="{{ $inputClass }} @error('body') border-brand @enderror"
                            >{{ old('body') }}</textarea>
                            @error('body')
                                <p class="mt-1.5 text-xs font-medium text-brand" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center bg-brand px-4 py-2.5 text-sm font-bold text-white transition-colors hover:bg-brand-dark">
                            {{ $messages['submit_review'] ?? 'Submit review' }}
                        </button>

                        <p class="text-xs leading-5 text-slate-500">{{ __('frontend.review_moderation_note') }}</p>
                    </form>
                </div>
            </div>
        </section>

        </div>

        @if (count($upsells) > 0)
            <section>
                @include('frontend.components.title', ['title' => __('frontend.upsell_products')])
                @include('frontend.components.carousel', ['items' => $upsells, 'partial' => 'frontend.components.product-card', 'key' => 'product', 'itemClass' => 'w-1/2 md:w-1/3', 'label' => __('frontend.upsell_products')])
            </section>
        @endif

        @if (count($related) > 0)
            <section>
                @include('frontend.components.title', ['title' => __('frontend.related_products')])
                @include('frontend.components.carousel', ['items' => $related, 'partial' => 'frontend.components.product-card', 'key' => 'product', 'itemClass' => 'w-1/2 md:w-1/3', 'label' => __('frontend.related_products')])
            </section>
        @endif
    </div>
        <div class="order-last lg:order-first">
            @include('frontend.components.shop-sidebar')
        </div>
    </div>
@endsection
