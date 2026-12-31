@extends('frontend.layout')

@section('title', $heading)
@section('description', __('frontend.meta_description_default'))

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $heading, 'crumbs' => [__('frontend.cart') => home_url('cart')]])
@endsection

@section('content')
    @php
        $messages = $messages ?? trans('frontend');
        $cartSummary = $cartSummary ?? ['count' => 0, 'items' => []];
        $items = $cartSummary['items'] ?? [];
        $count = (int) ($cartSummary['count'] ?? 0);
        $discount = (int) ($cartSummary['discount'] ?? 0);
        $paymentMethods = $paymentMethods ?? [];
        $shippingRates = $shippingRates ?? [];
        $defaultCountry = $defaultCountry ?? 'VN';
        $locale = app()->getLocale();
        $selectedShipping = old('shipping_rate_id', $shippingRates[0]['id'] ?? null);
        $selectedPayment = old('payment_method_id', $paymentMethods[0]['id'] ?? null);
        $noPaymentMethods = count($paymentMethods) === 0;
        $inputClass = 'w-full border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
        $labelClass = 'block text-sm font-medium text-slate-700';
    @endphp

    @include('frontend.components.title', ['title' => $heading, 'tag' => 'h1', 'subtitle' => __('frontend.secure_checkout')])

    @if ($count === 0)
        <section class="rounded-xl bg-white p-8 text-center ring-1 ring-slate-200 sm:p-12">
            <h2 class="text-xl font-bold text-slate-900">{{ $messages['cart_empty'] ?? 'Your cart is empty.' }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">{{ $messages['cart_empty_description'] ?? 'Explore our products and add your favourites to the cart.' }}</p>
            <a href="{{ home_url('collections/all', $locale) }}" class="mt-6 inline-flex items-center gap-2 bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-dark">
                {{ $messages['continue_shopping'] ?? 'Continue shopping' }}
            </a>
        </section>
    @else
        <form id="checkout-form" action="{{ home_url('checkout', $locale) }}" method="post">
            @csrf

            @if ($errors->any())
                <div class="mb-5 border border-slate-200 bg-sand px-4 py-3 text-sm text-clay" role="alert">
                    <p class="font-semibold">{{ $messages['error'] ?? 'Please check the information below.' }}</p>
                    <ul class="mt-1.5 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-6">
                    {{-- Delivery details --}}
                    <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200 sm:p-6" aria-labelledby="checkout-billing-heading">
                        <h2 id="checkout-billing-heading" class="mb-4 flex items-center gap-2 text-lg font-bold text-slate-900">
                            <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            {{ $messages['billing_details'] ?? 'Delivery details' }}
                        </h2>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="customer_name" class="{{ $labelClass }}">{{ $messages['customer_name'] ?? 'Full name' }} <span class="text-clay">*</span></label>
                                <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name') }}" required autocomplete="name" class="mt-1.5 {{ $inputClass }} @error('customer_name') border-clay @enderror" @error('customer_name') aria-invalid="true" aria-describedby="customer_name-error" @enderror>
                                @error('customer_name')
                                    <p id="customer_name-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="customer_phone" class="{{ $labelClass }}">{{ $messages['customer_phone'] ?? 'Phone number' }} <span class="text-clay">*</span></label>
                                <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" required autocomplete="tel" class="mt-1.5 {{ $inputClass }} @error('customer_phone') border-clay @enderror" @error('customer_phone') aria-invalid="true" aria-describedby="customer_phone-error" @enderror>
                                @error('customer_phone')
                                    <p id="customer_phone-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="customer_email" class="{{ $labelClass }}">{{ $messages['customer_email'] ?? 'Email' }} <span class="text-clay">*</span></label>
                                <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email') }}" required autocomplete="email" class="mt-1.5 {{ $inputClass }} @error('customer_email') border-clay @enderror" @error('customer_email') aria-invalid="true" aria-describedby="customer_email-error" @enderror>
                                @error('customer_email')
                                    <p id="customer_email-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="customer_address" class="{{ $labelClass }}">{{ $messages['customer_address'] ?? 'Address' }} <span class="text-clay">*</span></label>
                                <input id="customer_address" type="text" name="customer_address" value="{{ old('customer_address') }}" required autocomplete="street-address" class="mt-1.5 {{ $inputClass }} @error('customer_address') border-clay @enderror" @error('customer_address') aria-invalid="true" aria-describedby="customer_address-error" @enderror>
                                @error('customer_address')
                                    <p id="customer_address-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="shipping_country" class="{{ $labelClass }}">{{ $messages['country'] ?? 'Country' }}</label>
                                <input id="shipping_country" type="text" name="shipping_country" value="{{ old('shipping_country', $defaultCountry) }}" maxlength="2" autocomplete="country" class="mt-1.5 uppercase {{ $inputClass }} @error('shipping_country') border-clay @enderror" @error('shipping_country') aria-invalid="true" aria-describedby="shipping_country-error" @enderror>
                                @error('shipping_country')
                                    <p id="shipping_country-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="shipping_region" class="{{ $labelClass }}">{{ $messages['region'] ?? 'Region / Province' }}</label>
                                <input id="shipping_region" type="text" name="shipping_region" value="{{ old('shipping_region') }}" autocomplete="address-level1" class="mt-1.5 {{ $inputClass }} @error('shipping_region') border-clay @enderror" @error('shipping_region') aria-invalid="true" aria-describedby="shipping_region-error" @enderror>
                                @error('shipping_region')
                                    <p id="shipping_region-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="shipping_city" class="{{ $labelClass }}">{{ $messages['city'] ?? 'City / District' }}</label>
                                <input id="shipping_city" type="text" name="shipping_city" value="{{ old('shipping_city') }}" autocomplete="address-level2" class="mt-1.5 {{ $inputClass }} @error('shipping_city') border-clay @enderror" @error('shipping_city') aria-invalid="true" aria-describedby="shipping_city-error" @enderror>
                                @error('shipping_city')
                                    <p id="shipping_city-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="shipping_postcode" class="{{ $labelClass }}">{{ $messages['postal_code'] ?? 'Postal code' }}</label>
                                <input id="shipping_postcode" type="text" name="shipping_postcode" value="{{ old('shipping_postcode') }}" autocomplete="postal-code" class="mt-1.5 {{ $inputClass }} @error('shipping_postcode') border-clay @enderror" @error('shipping_postcode') aria-invalid="true" aria-describedby="shipping_postcode-error" @enderror>
                                @error('shipping_postcode')
                                    <p id="shipping_postcode-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="note" class="{{ $labelClass }}">{{ $messages['note'] ?? 'Order note' }}</label>
                                <textarea id="note" name="note" rows="3" placeholder="{{ $messages['note_placeholder'] ?? 'Notes about your delivery (optional)' }}" class="mt-1.5 {{ $inputClass }} @error('note') border-clay @enderror" @error('note') aria-invalid="true" aria-describedby="note-error" @enderror>{{ old('note') }}</textarea>
                                @error('note')
                                    <p id="note-error" class="mt-1 text-xs text-clay" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- Shipping method --}}
                    <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200 sm:p-6" aria-labelledby="checkout-shipping-heading">
                        <h2 id="checkout-shipping-heading" class="mb-4 flex items-center gap-2 text-lg font-bold text-slate-900">
                            <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M3 7h11v9H3z" />
                                <path d="M14 10h4l3 3v3h-7z" />
                                <circle cx="7" cy="18" r="1.5" />
                                <circle cx="17" cy="18" r="1.5" />
                            </svg>
                            {{ $messages['shipping_method'] ?? 'Shipping method' }}
                        </h2>

                        @if (count($shippingRates) === 0)
                            <p class="rounded-lg bg-amber-50 px-3.5 py-3 text-sm text-amber-800">{{ $messages['no_shipping_methods'] ?? 'Shipping will be confirmed with your order.' }}</p>
                        @else
                            <fieldset class="space-y-2.5" @error('shipping_rate_id') aria-invalid="true" aria-describedby="shipping_rate_id-error" tabindex="-1" @enderror>
                                <legend class="sr-only">{{ $messages['shipping_method'] ?? 'Shipping method' }}</legend>
                                @foreach ($shippingRates as $rate)
                                    @php $rateId = (string) $rate['id']; $checked = (string) $selectedShipping === $rateId; @endphp
                                    <label class="flex cursor-pointer items-center justify-between gap-4 border px-4 py-3 transition {{ $checked ? 'border-clay bg-sand/50' : 'border-slate-200 hover:border-slate-300' }}">
                                        <span class="flex items-start gap-3">
                                            <input type="radio" name="shipping_rate_id" value="{{ $rateId }}" @checked($checked) class="mt-0.5 h-4 w-4 accent-clay" required>
                                            <span>
                                                <span class="block text-sm font-semibold text-slate-900">{{ $rate['name'] }}</span>
                                            </span>
                                        </span>
                                        <span class="shrink-0 text-sm font-semibold text-ink">{{ $rate['amount_formatted'] ?? '' }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            @error('shipping_rate_id')
                                <p id="shipping_rate_id-error" class="mt-2 text-xs text-clay" role="alert">{{ $message }}</p>
                            @enderror
                        @endif
                    </section>

                    {{-- Payment method --}}
                    <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200 sm:p-6" aria-labelledby="checkout-payment-heading">
                        <h2 id="checkout-payment-heading" class="mb-4 flex items-center gap-2 text-lg font-bold text-slate-900">
                            <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <path d="M2 10h20" />
                            </svg>
                            {{ $messages['payment_method'] ?? 'Payment method' }}
                        </h2>

                        @if ($noPaymentMethods)
                            <p class="rounded-lg bg-sand px-3.5 py-3 text-sm font-medium text-clay">{{ $messages['no_payment_methods'] ?? 'No payment methods are available right now.' }}</p>
                        @else
                            <fieldset class="space-y-2.5" @error('payment_method_id') aria-invalid="true" aria-describedby="payment_method_id-error" tabindex="-1" @enderror>
                                <legend class="sr-only">{{ $messages['payment_method'] ?? 'Payment method' }}</legend>
                                @foreach ($paymentMethods as $method)
                                    @php $methodId = (string) $method['id']; $checked = (string) $selectedPayment === $methodId; @endphp
                                    <label class="flex cursor-pointer items-start gap-3 border px-4 py-3 transition {{ $checked ? 'border-clay bg-sand/50' : 'border-slate-200 hover:border-slate-300' }}">
                                        <input type="radio" name="payment_method_id" value="{{ $methodId }}" @checked($checked) class="mt-0.5 h-4 w-4 accent-clay" required>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-slate-900">{{ $method['name'] }}</span>
                                            @if (! empty($method['instructions']))
                                                <span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $method['instructions'] }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </fieldset>
                            @error('payment_method_id')
                                <p id="payment_method_id-error" class="mt-2 text-xs text-clay" role="alert">{{ $message }}</p>
                            @enderror
                        @endif
                    </section>
                </div>

                {{-- Order summary sidebar --}}
                <aside class="space-y-4 lg:sticky lg:top-24">
                    <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200" aria-labelledby="checkout-summary-heading">
                        <h2 id="checkout-summary-heading" class="text-lg font-bold text-slate-900">{{ $messages['order_summary'] ?? 'Order summary' }}</h2>

                        <ul role="list" class="mt-4 max-h-80 divide-y divide-slate-100 overflow-y-auto pr-1">
                            @foreach ($items as $item)
                                @php
                                    $image = $item['image'] ?? null;
                                    $itemUrl = $item['url'] ?? '#';
                                @endphp
                                <li class="flex gap-3 py-3 first:pt-0">
                                    <a href="{{ $itemUrl }}" class="relative block h-14 w-14 shrink-0 overflow-hidden bg-slate-100 ring-1 ring-slate-200">
                                        @if (! empty($image['thumb']) || ! empty($image['url']))
                                            <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="{{ $image['alt'] ?? $item['name'] }}" class="h-full w-full object-cover" loading="lazy" width="56" height="56">
                                        @else
                                            <span class="flex h-full w-full items-center justify-center text-slate-300" aria-hidden="true">
                                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                                    <circle cx="9" cy="9" r="1.5" />
                                                    <path d="m21 15-5-5-9 9" />
                                                </svg>
                                            </span>
                                        @endif
                                        <span class="absolute -right-0 -top-0 inline-flex h-5 min-w-5 items-center justify-center rounded-bl-lg bg-brand px-1 text-[11px] font-bold text-white">{{ (int) $item['quantity'] }}</span>
                                    </a>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ $itemUrl }}" class="line-clamp-2 text-sm font-medium text-slate-800 transition hover:text-clay">{{ $item['name'] }}</a>
                                        @if (! empty($item['variant_label']))
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $item['variant_label'] }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-slate-500">{{ (int) $item['quantity'] }} &times; {{ $item['unit_price_formatted'] ?? '' }}</p>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold text-slate-900">{{ $item['line_total_formatted'] ?? '' }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="mt-4 space-y-3 border-t border-slate-100 pt-4 text-sm">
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

                        <button
                            type="submit"
                            @disabled($noPaymentMethods)
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 bg-brand px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14" />
                                <path d="m13 6 6 6-6 6" />
                            </svg>
                            {{ $messages['place_order'] ?? 'Place order' }}
                        </button>

                        <a href="{{ home_url('cart', $locale) }}" class="mt-3 inline-flex w-full items-center justify-center px-4 py-2 text-sm font-medium text-ink transition hover:bg-slate-50">
                            {{ $messages['view_cart'] ?? 'View cart' }}
                        </a>
                    </section>

                    <div class="flex items-center gap-2 bg-white px-4 py-3 text-xs text-slate-500 ring-1 ring-slate-200">
                        <svg class="h-4 w-4 shrink-0 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        {{ $messages['secure_checkout'] ?? 'Secure checkout' }}
                    </div>
                </aside>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            var firstInvalid = document.querySelector('#checkout-form [aria-invalid="true"]');
            if (firstInvalid instanceof HTMLElement) {
                firstInvalid.focus();
            }
        })();
    </script>
@endpush
