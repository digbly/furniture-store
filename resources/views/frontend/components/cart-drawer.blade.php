@php
    $messages = $messages ?? trans('frontend');
    $cart = $cart ?? ['count' => 0, 'items' => []];
    $items = $cart['items'] ?? [];
    $count = (int) ($cart['count'] ?? 0);
    $locale = app()->getLocale();
@endphp

<div
    x-data="{
        open: false,
        opener: null,
        previousOverflow: '',
        openDrawer(event) {
            this.opener = event?.detail?.trigger || document.activeElement;
            this.open = true;
        },
        closeDrawer() {
            this.open = false;
        },
        init() {
            this.$watch('open', (value) => {
                if (value) {
                    this.previousOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                    this.$nextTick(() => this.$refs.closeButton?.focus());
                } else {
                    document.body.style.overflow = this.previousOverflow;
                    const opener = this.opener;
                    this.opener = null;
                    if (opener && typeof opener.focus === 'function') {
                        this.$nextTick(() => opener.focus());
                    }
                }
            });
        },
        trapFocus(event) {
            const focusable = [...this.$refs.dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=&quot;-1&quot;])')]
                .filter((element) => element.offsetParent !== null || element.getClientRects().length > 0);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const inside = this.$refs.dialog.contains(document.activeElement);

            if (event.shiftKey && (!inside || document.activeElement === first)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (!inside || document.activeElement === last)) {
                event.preventDefault();
                first.focus();
            }
        },
    }"
    @open-cart.window="openDrawer($event)"
    @keydown.escape.window="if (open) closeDrawer()"
    class="relative"
    data-cart-drawer
>
    {{-- Overlay --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeDrawer()"
        class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm"
        aria-hidden="true"
    ></div>

    {{-- Slide-over panel --}}
    <aside
        x-show="open"
        x-cloak
        x-ref="dialog"
        tabindex="-1"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col bg-white shadow-2xl focus:outline-none"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $messages['cart_title'] ?? 'Your cart' }}"
        @keydown.tab="trapFocus($event)"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="flex items-center gap-2 text-lg font-bold text-slate-900">
                <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="9" cy="20" r="1" />
                    <circle cx="18" cy="20" r="1" />
                    <path d="M2 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 2-1.6L21 7H6" />
                </svg>
                {{ $messages['cart_title'] ?? 'Your cart' }}
                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-brand px-2 py-0.5 text-xs font-bold text-white">{{ $count }}</span>
            </h2>
            <button
                type="button"
                x-ref="closeButton"
                @click="closeDrawer()"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-clay/30"
                aria-label="{{ $messages['close'] ?? 'Close' }}"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="flex-1 overflow-y-auto px-5 py-4">
            @if ($count === 0 || count($items) === 0)
                <div class="flex h-full flex-col items-center justify-center py-10 text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-sand text-clay">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="9" cy="20" r="1" />
                            <circle cx="18" cy="20" r="1" />
                            <path d="M2 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 2-1.6L21 7H6" />
                        </svg>
                    </div>
                    <p class="mt-4 text-base font-semibold text-slate-900">{{ $messages['cart_empty'] ?? 'Your cart is empty.' }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $messages['cart_empty_description'] ?? 'Explore our products and add your favourites to the cart.' }}</p>
                    <a href="{{ home_url('collections/all', $locale) }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-dark">
                        {{ $messages['continue_shopping'] ?? 'Continue shopping' }}
                    </a>
                </div>
            @else
                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        @php
                            $image = $item['image'] ?? null;
                            $itemUrl = $item['url'] ?? '#';
                        @endphp
                        <li class="flex gap-3 py-3 first:pt-0">
                            <a href="{{ $itemUrl }}" class="block h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-slate-100 ring-1 ring-slate-200">
                                @if (! empty($image['thumb']) || ! empty($image['url']))
                                    <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="{{ $image['alt'] ?? $item['name'] }}" class="h-full w-full object-cover" width="64" height="64" loading="lazy">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-slate-300" aria-hidden="true">
                                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="18" height="18" rx="2" />
                                            <circle cx="9" cy="9" r="1.5" />
                                            <path d="m21 15-5-5-9 9" />
                                        </svg>
                                    </span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-1">
                                <a href="{{ $itemUrl }}" class="line-clamp-2 text-sm font-semibold text-slate-900 transition hover:text-clay">{{ $item['name'] }}</a>
                                @if (! empty($item['variant_label']))
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $item['variant_label'] }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">{{ $messages['quantity'] ?? 'Quantity' }}: <span class="font-medium text-slate-700">{{ (int) $item['quantity'] }}</span></p>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="text-sm font-bold text-clay">{{ $item['line_total_formatted'] ?? '' }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Footer --}}
        @if ($count > 0 && count($items) > 0)
            <div class="border-t border-slate-100 bg-paper px-5 py-4">
                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">{{ $messages['subtotal'] ?? 'Subtotal' }}</dt>
                        <dd class="font-medium text-slate-900">{{ $cart['subtotal_formatted'] ?? '0₫' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-dashed border-slate-200 pt-2">
                        <dt class="text-base font-bold text-slate-900">{{ $messages['total'] ?? 'Total' }}</dt>
                        <dd class="text-base font-bold text-clay">{{ $cart['total_formatted'] ?? '0₫' }}</dd>
                    </div>
                </dl>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <a href="{{ home_url('cart', $locale) }}" class="inline-flex items-center justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-ink ring-1 ring-slate-200 transition hover:bg-slate-50">
                        {{ $messages['view_cart'] ?? 'View cart' }}
                    </a>
                    <a href="{{ home_url('checkout', $locale) }}" class="inline-flex items-center justify-center rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-dark">
                        {{ $messages['checkout'] ?? 'Checkout' }}
                    </a>
                </div>
            </div>
        @endif
    </aside>
</div>
