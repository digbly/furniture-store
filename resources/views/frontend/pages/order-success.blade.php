@extends('frontend.layout')

@section('title'){{ $heading }}@endsection

@section('content')
    @php
        $messages = $messages ?? trans('frontend');
        $order = $order ?? [];
        $items = $order['items'] ?? [];
        $taxLines = $order['tax_lines'] ?? [];
        $locale = app()->getLocale();
        $discount = (int) ($order['discount'] ?? 0);
        $shippingTotal = (int) ($order['shipping_total'] ?? 0);
        $taxTotal = (int) ($order['tax_total'] ?? 0);
        $isPending = (bool) ($order['is_pending'] ?? true);
        $createdAt = ! empty($order['created_at']) ? \Carbon\Carbon::parse($order['created_at'])->format('d/m/Y H:i') : null;
        $paidAt = ! empty($order['paid_at']) ? \Carbon\Carbon::parse($order['paid_at'])->format('d/m/Y H:i') : null;
        $metaItemClass = 'rounded-lg bg-paper px-3.5 py-3';
        $metaLabelClass = 'text-xs font-medium uppercase tracking-wider text-slate-500';
        $metaValueClass = 'mt-1 text-sm font-semibold text-slate-900';
    @endphp

    {{-- Success header --}}
    <section class="mb-6 rounded-xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200 sm:p-8">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-4 ring-emerald-50/60">
            <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="m5 13 4 4L19 7" />
            </svg>
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $heading ?: ($messages['order_success'] ?? 'Order confirmed') }}</h1>
        <p class="mt-1 text-base font-semibold text-ink">{{ $messages['thank_you_order'] ?? 'Thank you for your order!' }}</p>
        <p class="mt-1 text-sm text-slate-500">{{ $messages['order_placed'] ?? 'Your order has been placed successfully.' }}</p>

        <div class="mx-auto mt-4 max-w-2xl rounded-xl px-4 py-3 text-sm {{ $isPending ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800' }}" role="status">
            {{ $isPending
                ? ($messages['order_success_pending_message'] ?? 'We have received your order and will contact you shortly to confirm delivery.')
                : ($messages['order_success_paid_message'] ?? 'Your payment has been confirmed. We are preparing your order.') }}
        </div>

        @if (! empty($order['customer_email']))
            <p class="mt-3 text-xs text-slate-500">
                {{ str_replace(':email', $order['customer_email'], $messages['order_confirmation_email'] ?? 'A confirmation has been sent to :email.') }}
            </p>
        @endif

        <dl class="mx-auto mt-6 grid max-w-3xl gap-3 text-left sm:grid-cols-2 lg:grid-cols-3">
            <div class="{{ $metaItemClass }}">
                <dt class="{{ $metaLabelClass }}">{{ $messages['order_number'] ?? 'Order number' }}</dt>
                <dd class="{{ $metaValueClass }} font-mono text-clay">#{{ $order['number'] ?? '' }}</dd>
            </div>

            <div class="{{ $metaItemClass }}">
                <dt class="{{ $metaLabelClass }}">{{ $messages['order_date'] ?? 'Order date' }}</dt>
                <dd class="{{ $metaValueClass }}">
                    @if ($createdAt)
                        <time datetime="{{ $order['created_at'] }}">{{ $createdAt }}</time>
                    @else
                        &mdash;
                    @endif
                </dd>
            </div>

            <div class="{{ $metaItemClass }}">
                <dt class="{{ $metaLabelClass }}">{{ $messages['order_status'] ?? 'Order status' }}</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isPending ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800' }}">
                        {{ $order['status_label'] ?? '' }}
                    </span>
                </dd>
            </div>

            <div class="{{ $metaItemClass }}">
                <dt class="{{ $metaLabelClass }}">{{ $messages['payment_status'] ?? 'Payment status' }}</dt>
                <dd class="{{ $metaValueClass }}">
                    {{ $order['payment_status_label'] ?? '' }}
                    @if ($paidAt)
                        <span class="block text-xs font-normal text-slate-500">{{ $paidAt }}</span>
                    @endif
                </dd>
            </div>

            <div class="{{ $metaItemClass }}">
                <dt class="{{ $metaLabelClass }}">{{ $messages['payment_method'] ?? 'Payment method' }}</dt>
                <dd class="{{ $metaValueClass }}">{{ $order['payment_method_name'] ?? '' }}</dd>
            </div>

            @if ($shippingTotal > 0)
                <div class="{{ $metaItemClass }}">
                    <dt class="{{ $metaLabelClass }}">{{ $messages['shipping_method'] ?? 'Shipping method' }}</dt>
                    <dd class="{{ $metaValueClass }}">{{ $order['shipping_method'] ?: ($messages['shipping'] ?? 'Shipping') }}</dd>
                </div>
            @endif
        </dl>
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            @if (! empty($instructions))
                <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6" aria-labelledby="order-instructions-heading">
                    <h2 id="order-instructions-heading" class="flex items-center gap-2 text-lg font-bold text-slate-900">
                        <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 16v-4M12 8h.01" />
                        </svg>
                        {{ $messages['payment_instructions'] ?? 'Payment instructions' }}
                    </h2>
                    <div class="prose prose-sm mt-3 max-w-none text-sm leading-relaxed text-slate-700">{!! nl2br(e($instructions)) !!}</div>
                </section>
            @endif

            {{-- Order details --}}
            <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200" aria-labelledby="order-details-heading">
                <h2 id="order-details-heading" class="border-b border-slate-100 px-5 py-4 text-lg font-bold text-slate-900 sm:px-6">{{ $messages['order_details'] ?? 'Order details' }}</h2>

                <div class="hidden border-b border-slate-100 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-400 sm:grid sm:grid-cols-[minmax(0,1fr)_4rem_8rem_8rem] sm:gap-4 sm:px-6">
                    <span>{{ $messages['item'] ?? 'Item' }}</span>
                    <span class="text-center">{{ $messages['quantity'] ?? 'Quantity' }}</span>
                    <span class="text-right">{{ $messages['price'] ?? 'Price' }}</span>
                    <span class="text-right">{{ $messages['total'] ?? 'Total' }}</span>
                </div>

                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        <li class="px-5 py-4 sm:grid sm:grid-cols-[minmax(0,1fr)_4rem_8rem_8rem] sm:items-center sm:gap-4 sm:px-6">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $item['name'] ?? '' }}</p>
                                @if (! empty($item['variant_label']))
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $item['variant_label'] }}</p>
                                @endif
                                @if (! empty($item['sku']))
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $messages['sku'] ?? 'SKU' }}: {{ $item['sku'] }}</p>
                                @endif
                                <p class="mt-1 text-sm font-semibold text-clay sm:hidden">{{ $item['total_formatted'] ?? '' }}</p>
                            </div>
                            <div class="mt-1 text-sm text-slate-700 sm:mt-0 sm:text-center">
                                <span class="text-xs text-slate-400 sm:hidden">{{ $messages['quantity'] ?? 'Quantity' }}: </span>{{ (int) ($item['quantity'] ?? 0) }}
                            </div>
                            <div class="text-sm text-slate-600 sm:text-right">
                                <span class="text-xs text-slate-400 sm:hidden">{{ $messages['price'] ?? 'Price' }}: </span>{{ $item['unit_price_formatted'] ?? '' }}
                            </div>
                            <div class="hidden text-sm font-semibold text-slate-900 sm:block sm:text-right">{{ $item['total_formatted'] ?? '' }}</div>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-3 border-t border-slate-100 px-5 py-5 text-sm sm:px-6">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">{{ $messages['subtotal'] ?? 'Subtotal' }}</dt>
                        <dd class="font-medium text-slate-900">{{ $order['subtotal_formatted'] ?? '0₫' }}</dd>
                    </div>

                    @if ($discount > 0)
                        <div class="flex items-center justify-between gap-4 text-clay">
                            <dt class="flex flex-wrap items-center gap-1.5">
                                <span>{{ $messages['discount'] ?? 'Discount' }}</span>
                                @if (! empty($order['coupon_code']))
                                    <span class="rounded bg-sand px-1.5 py-0.5 font-mono text-xs font-semibold uppercase">{{ $order['coupon_code'] }}</span>
                                @endif
                            </dt>
                            <dd class="font-semibold">-{{ $order['discount_formatted'] ?? '0₫' }}</dd>
                        </div>
                    @endif

                    @if ($shippingTotal > 0)
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-slate-500">
                                {{ $messages['shipping'] ?? 'Shipping' }}
                                @if (! empty($order['shipping_method']))
                                    <span class="block text-xs text-slate-400">{{ $order['shipping_method'] }}</span>
                                @endif
                            </dt>
                            <dd class="font-medium text-slate-900">{{ $order['shipping_total_formatted'] ?? '0₫' }}</dd>
                        </div>
                    @endif

                    @if ($taxTotal > 0)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-slate-500">
                                <span>{{ $messages['tax'] ?? 'Tax' }}</span>
                                @if (count($taxLines) > 0)
                                    <span class="mt-1 block space-y-0.5 text-xs text-slate-400">
                                        @foreach ($taxLines as $line)
                                            <span class="block">{{ $line['name'] ?? '' }} ({{ $line['rate'] ?? '' }}%) — {{ $line['amount_formatted'] ?? '' }}</span>
                                        @endforeach
                                    </span>
                                @endif
                            </dt>
                            <dd class="font-medium text-slate-900">{{ $order['tax_total_formatted'] ?? '0₫' }}</dd>
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-4 border-t border-dashed border-slate-200 pt-3">
                        <dt class="text-base font-bold text-slate-900">{{ $messages['order_total'] ?? 'Order total' }}</dt>
                        <dd class="text-lg font-bold text-clay">{{ $order['total_formatted'] ?? '0₫' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <aside class="space-y-4">
            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200" aria-labelledby="order-delivery-heading">
                <h2 id="order-delivery-heading" class="flex items-center gap-2 text-lg font-bold text-slate-900">
                    <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                    {{ $messages['shipped_to'] ?? 'Delivered to' }}
                </h2>
                <dl class="mt-4 space-y-3 text-sm">
                    @if (! empty($order['customer_name']))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $messages['customer_name'] ?? 'Full name' }}</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $order['customer_name'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($order['customer_phone']))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $messages['customer_phone'] ?? 'Phone number' }}</dt>
                            <dd class="mt-0.5 text-slate-800">{{ $order['customer_phone'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($order['customer_email']))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $messages['customer_email'] ?? 'Email' }}</dt>
                            <dd class="mt-0.5 break-all text-slate-800">{{ $order['customer_email'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($order['customer_address']))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $messages['customer_address'] ?? 'Address' }}</dt>
                            <dd class="mt-0.5 text-slate-800">{{ $order['customer_address'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($order['note']))
                        <div class="rounded-lg bg-paper px-3 py-2.5">
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $messages['note'] ?? 'Order note' }}</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $order['note'] }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <div class="flex flex-col gap-2.5">
                <a href="{{ home_url('collections/all', $locale) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-dark">
                    {{ $messages['continue_shopping'] ?? 'Continue shopping' }}
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14" />
                        <path d="m13 6 6 6-6 6" />
                    </svg>
                </a>
                <a href="{{ home_url() }}" class="inline-flex items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-ink ring-1 ring-slate-200 transition hover:bg-slate-50">
                    {{ $messages['home'] ?? 'Home' }}
                </a>
            </div>
        </aside>
    </div>
@endsection
