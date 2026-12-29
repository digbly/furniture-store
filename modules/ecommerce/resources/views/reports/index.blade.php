@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $currency = \Modules\Ecommerce\Support\Currency::base();
        $money = fn (int $cents) => \Modules\Ecommerce\Support\Money::format($cents, $currency);
    @endphp

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-44">
            <x-ui.input type="date" name="from" :label="__('ecommerce.reports.from')" :value="$from" />
        </div>
        <div class="w-44">
            <x-ui.input type="date" name="to" :label="__('ecommerce.reports.to')" :value="$to" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('ecommerce.reports.apply') }}</x-ui.button>
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('ecommerce.reports.revenue_paid') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['revenue_paid']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('ecommerce.reports.paid_orders_count') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ (int) $summary['paid_orders_count'] }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('ecommerce.reports.average_order_value') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['average_order_value']) }}</p>
        </x-ui.card>
    </div>

    <p class="mb-2 text-xs text-slate-500">{{ __('ecommerce.reports.range') }}: {{ $summary['from'] }} &rarr; {{ $summary['to'] }}</p>
    <p class="mb-6 text-xs text-slate-500">{{ __('ecommerce.reports.base_currency', ['currency' => $currency]) }}</p>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.reports.orders_count') }}</h2>
            </div>
            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($summary['orders_count'] as $status => $count)
                        <tr>
                            <td class="px-5 py-3">{{ __('ecommerce.order_status.'.$status) }}</td>
                            <td class="px-5 py-3 text-right font-medium">{{ (int) $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.reports.payment_counts') }}</h2>
            </div>
            <table class="w-full text-left text-sm">
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($summary['payment_counts'] as $status => $count)
                        <tr>
                            <td class="px-5 py-3">{{ __('ecommerce.payment_status.'.$status) }}</td>
                            <td class="px-5 py-3 text-right font-medium">{{ (int) $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.reports.top_products') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('ecommerce.fields.name') }}</th>
                            <th class="px-5 py-3">{{ __('ecommerce.fields.sku') }}</th>
                            <th class="px-5 py-3">{{ __('ecommerce.fields.quantity') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('ecommerce.fields.total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($summary['top_products'] as $product)
                            <tr>
                                <td class="px-5 py-3">{{ $product['product_name'] }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $product['sku'] }}</td>
                                <td class="px-5 py-3">{{ (int) $product['quantity'] }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $product['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.reports.daily_revenue') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('ecommerce.reports.date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('ecommerce.reports.revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($summary['daily_revenue'] as $day)
                            <tr>
                                <td class="px-5 py-3">{{ $day['date'] }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $day['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-10 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
@endsection
