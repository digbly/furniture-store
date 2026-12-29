@extends('frontend.layout')

@section('title'){{ $heading }}@endsection

@section('content')
    @php
        $messages = $messages ?? trans('frontend');
        $cartSummary = $cartSummary ?? ['count' => 0, 'items' => []];
        $items = $cartSummary['items'] ?? [];
        $count = (int) ($cartSummary['count'] ?? 0);
        $discount = (int) ($cartSummary['discount'] ?? 0);
        $locale = app()->getLocale();
        $cartUrl = home_url('cart', $locale);
    @endphp

    <nav aria-label="{{ $messages['breadcrumb'] ?? 'Breadcrumb' }}" class="mb-4 text-sm text-slate-500">
        <ol class="flex flex-wrap items-center gap-2">
            <li>
                <a href="{{ home_url() }}" class="transition hover:text-clay">{{ $messages['home'] ?? 'Home' }}</a>
            </li>
            <li aria-hidden="true" class="text-slate-300">/</li>
            <li aria-current="page" class="font-medium text-slate-900">{{ $messages['cart'] ?? 'Cart' }}</li>
        </ol>
    </nav>

    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $heading }}</h1>
        <span class="inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-sm font-medium text-ink shadow-sm ring-1 ring-slate-200">
            <svg class="h-4 w-4 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="9" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
                <path d="M2 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 2-1.6L21 7H6" />
            </svg>
            {{ trans_choice('frontend.items_count', $count, ['count' => $count]) }}
        </span>
    </header>

    @if ($count === 0)
        <section class="rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200 sm:p-12">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand text-clay">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="9" cy="20" r="1" />
                    <circle cx="18" cy="20" r="1" />
                    <path d="M2 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 2-1.6L21 7H6" />
                </svg>
            </div>
            <h2 class="mt-5 text-xl font-bold text-slate-900">{{ $messages['cart_empty'] ?? 'Your cart is empty.' }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">{{ $messages['cart_empty_description'] ?? 'Explore our products and add your favourites to the cart.' }}</p>
            <a href="{{ home_url('collections/all', $locale) }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-dark">
                {{ $messages['continue_shopping'] ?? 'Continue shopping' }}
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14" />
                    <path d="m13 6 6 6-6 6" />
                </svg>
            </a>
        </section>
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section aria-label="{{ $messages['cart'] ?? 'Cart' }}" class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                <div class="hidden border-b border-slate-100 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 md:grid md:grid-cols-[minmax(0,1fr)_9rem_8rem_5rem] md:gap-4">
                    <span>{{ $messages['product'] ?? 'Product' }}</span>
                    <span class="text-center">{{ $messages['quantity'] ?? 'Quantity' }}</span>
                    <span class="text-right">{{ $messages['total'] ?? 'Total' }}</span>
                    <span class="sr-only">{{ $messages['remove'] ?? 'Remove' }}</span>
                </div>

                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        @php
                            $variantId = $item['variant_id'];
                            $itemUrl = home_url('cart/items/'.$variantId, $locale);
                            $image = $item['image'] ?? null;
                            $lineTotal = $item['line_total_formatted'] ?? '';
                            $unitPrice = $item['unit_price_formatted'] ?? '';
                            $comparePrice = $item['compare_price_formatted'] ?? null;
                            $inStock = (bool) ($item['in_stock'] ?? true);
                            $stock = (int) ($item['stock'] ?? 0);
                            $lowStock = $inStock && $stock > 0 && $stock <= 5;
                        @endphp
                        <li class="p-4 sm:p-5">
                            <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_9rem_8rem_5rem] md:items-center">
                                <div class="flex gap-4">
                                    <a href="{{ $item['url'] ?? '#' }}" class="block h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-slate-100 ring-1 ring-slate-200 sm:h-24 sm:w-24">
                                        @if (! empty($image['thumb']) || ! empty($image['url']))
                                            <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="{{ $image['alt'] ?? $item['name'] }}" class="h-full w-full object-cover" loading="lazy" width="96" height="96">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-slate-300" aria-hidden="true">
                                                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                                    <circle cx="9" cy="9" r="1.5" />
                                                    <path d="m21 15-5-5-9 9" />
                                                </svg>
                                            </span>
                                        @endif
                                    </a>

                                    <div class="min-w-0 flex-1">
                                        <a href="{{ $item['url'] ?? '#' }}" class="line-clamp-2 text-sm font-semibold text-slate-900 transition hover:text-clay sm:text-base">
                                            {{ $item['name'] }}
                                        </a>
                                        @if (! empty($item['variant_label']))
                                            <p class="mt-1 text-xs text-slate-500 sm:text-sm">{{ $item['variant_label'] }}</p>
                                        @endif

                                        <div class="mt-2 flex flex-wrap items-baseline gap-2">
                                            <span class="text-sm font-medium text-ink">{{ $unitPrice }}</span>
                                            @if (! empty($comparePrice))
                                                <span class="text-xs text-slate-400 line-through">{{ $comparePrice }}</span>
                                            @endif
                                        </div>

                                        @if (! $inStock)
                                            <p class="mt-1.5 inline-flex items-center gap-1 rounded-md bg-sand px-2 py-0.5 text-xs font-medium text-clay">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path d="M12 8v4M12 16h.01" />
                                                </svg>
                                                {{ $messages['out_of_stock'] ?? 'Out of stock' }}
                                            </p>
                                        @elseif ($lowStock)
                                            <p class="mt-1.5 inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">
                                                {{ str_replace(':count', (string) $stock, $messages['only_left'] ?? 'Only :count left') }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 md:justify-center">
                                    <form action="{{ $itemUrl }}" method="post" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="quantity-{{ $variantId }}" class="sr-only">{{ $messages['quantity'] ?? 'Quantity' }}</label>
                                        <input
                                            id="quantity-{{ $variantId }}"
                                            type="number"
                                            name="quantity"
                                            min="0"
                                            max="99"
                                            value="{{ (int) $item['quantity'] }}"
                                            inputmode="numeric"
                                            class="w-16 rounded-lg border border-slate-200 bg-white px-2 py-2 text-center text-sm font-medium text-slate-800 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20"
                                        >
                                        <button type="submit" aria-label="{{ $messages['update_cart'] ?? 'Update cart' }} {{ $item['name'] }}" title="{{ $messages['update_cart'] ?? 'Update cart' }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-ink transition hover:border-clay hover:text-clay">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="M21 12a9 9 0 0 1-9 9 9 9 0 0 1-6.4-2.6L3 16" />
                                                <path d="M3 21v-5h5" />
                                                <path d="M3 12a9 9 0 0 1 9-9 9 9 0 0 1 6.4 2.6L21 8" />
                                                <path d="M21 3v5h-5" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>

                                <div class="text-right md:text-right">
                                    <span class="text-base font-bold text-clay sm:text-lg">{{ $lineTotal }}</span>
                                </div>

                                <div class="flex justify-end md:justify-center">
                                    <form action="{{ $itemUrl }}" method="post">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="{{ $messages['remove'] ?? 'Remove' }} {{ $item['name'] }}" title="{{ $messages['remove'] ?? 'Remove' }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-sand hover:text-clay">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2" />
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                                <path d="M10 11v6M14 11v6" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-lg font-bold text-slate-900">{{ $messages['order_summary'] ?? 'Order summary' }}</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-slate-500">{{ $messages['subtotal'] ?? 'Subtotal' }}</dt>
                            <dd class="font-medium text-slate-900">{{ $cartSummary['subtotal_formatted'] ?? '0₫' }}</dd>
                        </div>

                        @if ($discount > 0)
                            <div class="flex items-center justify-between gap-4 text-clay">
                                <dt class="flex flex-wrap items-center gap-1.5">
                                    <span>{{ $messages['discount'] ?? 'Discount' }}</span>
                                    @if (! empty($cartSummary['coupon_code']))
                                        <span class="rounded bg-sand px-1.5 py-0.5 font-mono text-xs font-semibold uppercase">{{ $cartSummary['coupon_code'] }}</span>
                                    @endif
                                </dt>
                                <dd class="font-semibold">-{{ $cartSummary['discount_formatted'] ?? '0₫' }}</dd>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-4 border-t border-dashed border-slate-200 pt-3">
                            <dt class="text-base font-bold text-slate-900">{{ $messages['total'] ?? 'Total' }}</dt>
                            <dd class="text-lg font-bold text-clay">{{ $cartSummary['total_formatted'] ?? '0₫' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-slate-100 pt-5">
                        @if (! empty($cartSummary['coupon_code']))
                            <div class="mb-3 flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm">
                                <span class="flex items-center gap-2 font-medium text-emerald-800">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M20 12a2 2 0 0 1-2-2V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v16l4-3 3 3 3-3 3 3V12a2 2 0 0 1 2-2Z" />
                                        <path d="M8 7h6M8 11h8" />
                                    </svg>
                                    <span class="font-mono uppercase">{{ $cartSummary['coupon_code'] }}</span>
                                </span>
                                <form action="{{ home_url('cart/coupon', $locale) }}" method="post">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-emerald-700 underline transition hover:text-clay">
                                        {{ $messages['remove'] ?? 'Remove' }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <form action="{{ home_url('cart/coupon', $locale) }}" method="post" class="space-y-2">
                            @csrf
                            <label for="coupon_code" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $messages['coupon_code'] ?? 'Promo code' }}</label>
                            <div class="flex gap-2">
                                <input
                                    id="coupon_code"
                                    type="text"
                                    name="coupon_code"
                                    value="{{ old('coupon_code', $cartSummary['coupon_code'] ?? '') }}"
                                    placeholder="{{ $messages['coupon_placeholder'] ?? 'Enter promo code' }}"
                                    class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20"
                                >
                                <button type="submit" class="shrink-0 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-dark">
                                    {{ $messages['apply_coupon'] ?? 'Apply' }}
                                </button>
                            </div>
                            @if (! empty($cartSummary['coupon_error']))
                                <p class="text-xs font-medium text-clay" role="alert">{{ $cartSummary['coupon_error'] }}</p>
                            @endif
                        </form>
                    </div>

                    <a href="{{ home_url('checkout', $locale) }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-dark">
                        {{ $messages['proceed_to_checkout'] ?? 'Proceed to checkout' }}
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m13 6 6 6-6 6" />
                        </svg>
                    </a>

                    <a href="{{ home_url('collections/all', $locale) }}" class="mt-3 inline-flex w-full items-center justify-center rounded-xl px-4 py-2.5 text-sm font-medium text-ink transition hover:bg-slate-50">
                        {{ $messages['continue_shopping'] ?? 'Continue shopping' }}
                    </a>
                </section>

                <div class="flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-xs text-slate-500 shadow-sm ring-1 ring-slate-200">
                    <svg class="h-4 w-4 shrink-0 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    {{ $messages['secure_checkout'] ?? 'Secure checkout' }}
                </div>
            </aside>
        </div>
    @endif
@endsection
