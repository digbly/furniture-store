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
@endphp
<article class="group flex h-full flex-col text-center">
    <div class="relative overflow-hidden border border-slate-100 bg-sand">
        <a href="{{ $productUrl }}" class="block aspect-square" aria-label="{{ $productName }}">
            @if ($imageUrl !== '')
                <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" width="600" height="600" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            @endif
        </a>

        @if (! empty($product['on_sale']) && (int) ($product['discount_percent'] ?? 0) > 0)
            <span class="pointer-events-none absolute left-2 top-2 flex h-11 w-11 items-center justify-center rounded-full bg-clay text-xs font-bold text-white">-{{ (int) $product['discount_percent'] }}%</span>
        @endif
        @if (! $inStock)
            <span class="pointer-events-none absolute right-2 top-2 bg-ink px-2 py-1 text-[11px] font-bold uppercase text-white">{{ $messages['out_of_stock'] }}</span>
        @endif

        @if ($singleVariant)
            <form action="{{ home_url('cart/items') }}" method="POST" class="absolute inset-x-0 bottom-0">
                @csrf
                <input type="hidden" name="variant_id" value="{{ $product['default_variant_id'] }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" aria-label="{{ $messages['add_to_cart'].' - '.$productName }}" class="w-full bg-brand py-2.5 text-xs font-bold uppercase text-white hover:bg-clay">{{ $messages['add_to_cart'] }}</button>
            </form>
        @endif
    </div>

    <h3 class="mt-4 text-sm leading-6 text-ink"><a href="{{ $productUrl }}" class="inline-flex min-h-6 items-center justify-center hover:text-clay">{{ $productName }}</a></h3>
    <p class="mt-1 flex flex-wrap items-baseline justify-center gap-x-2">
        <span class="text-base font-bold text-ink">{{ $product['price_formatted'] ?? '' }}</span>
        @if (! empty($product['compare_price_formatted']))
            <s class="text-sm text-slate-400">{{ $product['compare_price_formatted'] }}</s>
        @endif
    </p>
</article>
