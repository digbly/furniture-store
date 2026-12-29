@php
    $messages = $messages ?? trans('frontend');
    $product = $product ?? [];
    $imageUrl = $product['image']['url'] ?? '';
    $imageAlt = ($product['image']['alt'] ?? null) ?: ($product['name'] ?? '');
    $inStock = (bool) ($product['in_stock'] ?? false);
    $singleVariant = $inStock
        && (int) ($product['variants_count'] ?? 0) === 1
        && ! empty($product['default_variant_id'])
        && ($product['default_variant_in_stock'] ?? true);
    $productName = $product['name'] ?? '';
    $productUrl = $product['url'] ?? '#';
    $label = $product['category_name'] ?? null;
@endphp
<article class="group flex h-full flex-col">
    <div class="relative overflow-hidden bg-sand">
        <a href="{{ $productUrl }}" class="block aspect-square" aria-label="{{ $productName }}">
            @if ($imageUrl !== '')
                <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" width="600" height="600" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]">
            @endif
        </a>

        <div class="pointer-events-none absolute left-3 top-3 flex flex-col items-start gap-1.5 text-[11px] font-semibold uppercase tracking-wider">
            @if (! empty($product['on_sale']) && (int) ($product['discount_percent'] ?? 0) > 0)
                <span class="bg-clay px-2 py-1 text-white">-{{ (int) $product['discount_percent'] }}%</span>
            @endif
            @if (! $inStock)
                <span class="bg-ink px-2 py-1 text-white">{{ $messages['out_of_stock'] }}</span>
            @endif
        </div>

        @if ($singleVariant)
            <form action="{{ home_url('cart/items') }}" method="POST" class="absolute inset-x-3 bottom-3 transition duration-300 lg:translate-y-2 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100 lg:focus-within:translate-y-0 lg:focus-within:opacity-100">
                @csrf
                <input type="hidden" name="variant_id" value="{{ $product['default_variant_id'] }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" aria-label="{{ $messages['add_to_cart'].' - '.$productName }}" class="w-full bg-white/95 py-2.5 text-xs font-semibold tracking-wide text-ink hover:bg-brand hover:text-white">
                    {{ $messages['add_to_cart'] }}
                </button>
            </form>
        @endif
    </div>

    <div class="pt-4">
        @if ($label)
            <p class="text-[11px] uppercase tracking-[0.2em] text-slate-500">{{ $label }}</p>
        @endif
        <h3 class="mt-1 font-serif text-base leading-6 text-ink sm:text-lg">
            <a href="{{ $productUrl }}" class="hover:text-clay">{{ $productName }}</a>
        </h3>
        @if ((int) ($product['rating_count'] ?? 0) > 0)
            <div class="mt-1">
                @include('frontend.components.rating', ['rating' => $product['rating_avg'] ?? 0, 'count' => $product['rating_count'], 'showCount' => true, 'starClass' => 'h-3 w-3'])
            </div>
        @endif
        <p class="mt-1.5 flex flex-wrap items-baseline gap-x-2 text-sm">
            <span class="font-semibold text-ink">{{ $product['price_formatted'] ?? '' }}</span>
            @if (! empty($product['compare_price_formatted']))
                <s class="text-slate-400">{{ $product['compare_price_formatted'] }}</s>
            @endif
        </p>
    </div>
</article>
