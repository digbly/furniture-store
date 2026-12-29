@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $orderCurrency = $order->currency ?: \Modules\Ecommerce\Support\Currency::base();
        $money = fn (int $cents) => \Modules\Ecommerce\Support\Money::format($cents, $orderCurrency);
    @endphp

    @if (session('payment_link'))
        <div class="mb-6">
            <x-ui.alert variant="success">
                {{ __('ecommerce.orders.payment_link') }}:
                <a href="{{ session('payment_link') }}" target="_blank" rel="noopener" class="break-all font-semibold">{{ session('payment_link') }}</a>
            </x-ui.alert>
        </div>
    @endif
    @if (session('payment_instructions'))
        <div class="mb-6"><x-ui.alert variant="success">{!! nl2br(e(session('payment_instructions'))) !!}</x-ui.alert></div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <x-ui.button :href="route('admin.ecommerce.orders.invoice', $order)" target="_blank" rel="noopener" variant="secondary" size="sm" icon="file-text">{{ __('ecommerce.orders.invoice') }}</x-ui.button>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem] xl:grid-cols-[minmax(0,1fr)_20rem]">
        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('ecommerce.fields.variant') }}</th>
                            <th class="px-6 py-3">{{ __('ecommerce.fields.price') }}</th>
                            <th class="px-6 py-3">{{ __('ecommerce.fields.quantity') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('ecommerce.fields.total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $item->product_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->variant_label }} {{ $item->sku }}</p>
                                </td>
                                <td class="px-6 py-4">{{ $money($item->unit_price) }}</td>
                                <td class="px-6 py-4">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-right">{{ $money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="space-y-1 p-5 text-right text-sm">
                <p>{{ __('ecommerce.fields.subtotal') }}: {{ $money($order->subtotal) }}</p>
                <p>{{ __('ecommerce.fields.discount') }} {{ $order->coupon_code }}: -{{ $money($order->discount) }}</p>
                @if ($order->shipping_method || $order->shipping_total)
                    <p>{{ __('ecommerce.orders.shipping_total') }}@if ($order->shipping_method) ({{ $order->shipping_method }})@endif: {{ $money((int) $order->shipping_total) }}</p>
                @endif
                @if ($order->tax_total || $order->taxLines->isNotEmpty())
                    <p>{{ __('ecommerce.orders.tax_total') }}: {{ $money((int) $order->tax_total) }}</p>
                    @foreach ($order->taxLines as $taxLine)
                        <p class="text-xs text-slate-500">{{ $taxLine->name }} ({{ number_format($taxLine->rate_basis_points / 100, 2) }}%): {{ $money($taxLine->amount) }}</p>
                    @endforeach
                @endif
                <p class="text-lg font-semibold">{{ __('ecommerce.fields.total') }}: {{ $money($order->total) }} {{ $orderCurrency }}</p>
                @if ($order->base_currency && strtoupper($order->base_currency) !== strtoupper($orderCurrency) && $order->base_total !== null)
                    <p class="text-xs text-slate-500">{{ __('ecommerce.fields.base_total') }} ({{ __('ecommerce.fields.currency') }} {{ $order->base_currency }}): {{ \Modules\Ecommerce\Support\Money::format((int) $order->base_total, $order->base_currency) }}</p>
                @endif
            </div>
        </x-ui.card>

        <aside class="space-y-5">
            <x-ui.card class="space-y-1 p-5 text-sm">
                <p class="font-semibold text-slate-900 dark:text-white">{{ $order->customer_name }}</p>
                <p>{{ $order->customer_email }}</p>
                <p>{{ $order->customer_phone }}</p>
                <p>{{ $order->customer_address }}</p>
                <p class="text-slate-500">{!! nl2br(e($order->note)) !!}</p>
            </x-ui.card>

            <x-ui.card class="space-y-1 p-5 text-sm">
                <p class="font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.orders.shipping_address') }}</p>
                @if ($order->shipping_country || $order->shipping_region || $order->shipping_city || $order->shipping_postcode)
                    @if ($order->shipping_region || $order->shipping_city)
                        <p>{{ trim($order->shipping_region.' '.$order->shipping_city) }}</p>
                    @endif
                    @if ($order->shipping_postcode)
                        <p>{{ $order->shipping_postcode }}</p>
                    @endif
                    @if ($order->shipping_country)
                        <p>{{ $order->shipping_country }}</p>
                    @endif
                @elseif ($order->customer_address)
                    <p>{{ $order->customer_address }}</p>
                @else
                    <p class="text-slate-500">{{ __('ecommerce.empty') }}</p>
                @endif
            </x-ui.card>

            <x-ui.card class="space-y-3 p-5 text-sm">
                <p>{{ __('ecommerce.fields.status') }}: <strong>{{ $order->status->label() }}</strong></p>
                <p>{{ __('ecommerce.fields.payment_status') }}: <strong>{{ $order->payment_status->label() }}</strong></p>
                <p>{{ __('ecommerce.fields.payment_method') }}: {{ $order->paymentLabel() }}</p>
                @foreach ($order->payments as $payment)
                    <p class="break-all text-xs text-slate-500">{{ $payment->reference }} ({{ $payment->status }})</p>
                @endforeach

                @if ($canUpdate)
                    <div class="flex flex-wrap gap-2">
                        @foreach ($order->status->transitions() as $status)
                            <form method="POST" action="{{ route('admin.ecommerce.orders.status', $order) }}" onsubmit="return confirm(@js(__('ecommerce.actions.confirm')))">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="{{ $status->value }}">
                                <x-ui.button type="submit" size="sm" :variant="$status->value === 'cancelled' ? 'danger' : 'primary'">{{ __('ecommerce.order_actions.'.$status->value) }}</x-ui.button>
                            </form>
                        @endforeach

                        @php
                            $unpaid = $order->payment_status->value === 'unpaid' && $order->status->value !== 'cancelled';
                            $next = $unpaid ? 'paid' : ($order->payment_status->value === 'paid' ? 'refunded' : null);
                        @endphp

                        @if ($next)
                            <form method="POST" action="{{ route('admin.ecommerce.orders.payment', $order) }}" onsubmit="return confirm(@js(__('ecommerce.actions.confirm')))">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="payment_status" value="{{ $next }}">
                                <x-ui.button type="submit" size="sm" variant="secondary">{{ __('ecommerce.order_actions.'.$next) }}</x-ui.button>
                            </form>
                        @endif

                        @if ($unpaid && $order->payment_method !== 'cod')
                            <form method="POST" action="{{ route('admin.ecommerce.orders.payment-link', $order) }}">
                                @csrf
                                <x-ui.button type="submit" size="sm" variant="outline">{{ __('ecommerce.orders.get_payment') }}</x-ui.button>
                            </form>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        </aside>
    </div>

    <x-ui.card class="mt-6 overflow-hidden">
        <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.orders.status_history') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('ecommerce.orders.date') }}</th>
                        <th class="px-5 py-3">{{ __('ecommerce.fields.status') }}</th>
                        <th class="px-5 py-3">{{ __('ecommerce.fields.payment_status') }}</th>
                        <th class="px-5 py-3">{{ __('ecommerce.orders.actor') }}</th>
                        <th class="px-5 py-3">{{ __('ecommerce.fields.note') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($order->statusHistory as $entry)
                        <tr>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-500">{{ optional($entry->created_at)->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3">
                                {{ $entry->from_status ? __('ecommerce.order_status.'.$entry->from_status) : '—' }}
                                &rarr;
                                {{ $entry->to_status ? __('ecommerce.order_status.'.$entry->to_status) : '—' }}
                            </td>
                            <td class="px-5 py-3">
                                {{ $entry->from_payment_status ? __('ecommerce.payment_status.'.$entry->from_payment_status) : '—' }}
                                &rarr;
                                {{ $entry->to_payment_status ? __('ecommerce.payment_status.'.$entry->to_payment_status) : '—' }}
                            </td>
                            <td class="px-5 py-3">
                                @if ($entry->actor_id || $entry->actor_type)
                                    {{ $entry->actor_type ? class_basename($entry->actor_type) : '' }}{{ $entry->actor_id ? ' #'.$entry->actor_id : '' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3">{{ $entry->note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
@endsection
