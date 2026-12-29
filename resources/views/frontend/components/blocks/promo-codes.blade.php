@php
    $data = $block['data'] ?? [];
    $coupons = $data['coupons'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_promo_codes');
@endphp
@if ($coupons !== [])
    <section class="container-page py-14" aria-label="{{ $title }}">
        @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($coupons as $coupon)
                <li class="border border-dashed border-slate-300 bg-white p-6" x-data="{ copied: false }">
                    <p class="font-serif text-2xl text-clay">
                        @if ($coupon['free_shipping'])
                            {{ __('frontend.promo_free_shipping') }}
                        @elseif ($coupon['type'] === 'percent')
                            {{ __('frontend.promo_percent', ['value' => $coupon['value']]) }}
                        @else
                            {{ __('frontend.promo_fixed', ['amount' => \App\Support\Price::format($coupon['value'])]) }}
                        @endif
                    </p>
                    @if ($coupon['min_subtotal_formatted'])
                        <p class="mt-1 text-sm text-slate-500">{{ __('frontend.promo_min_order', ['amount' => $coupon['min_subtotal_formatted']]) }}</p>
                    @endif
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-200 pt-4">
                        <code class="text-sm font-semibold tracking-widest">{{ $coupon['code'] }}</code>
                        <button type="button" class="link-underline" @click="navigator.clipboard?.writeText(@js($coupon['code'])); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-show="! copied">{{ __('frontend.promo_copy') }}</span>
                            <span x-show="copied" x-cloak role="status">{{ __('frontend.promo_copied') }}</span>
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
