@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $canCreate ? route('admin.ecommerce.orders.create') : null])

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('ecommerce.orders.search')" />
        </div>
        @foreach (['status' => \Modules\Ecommerce\Enums\OrderStatus::cases(), 'payment_status' => \Modules\Ecommerce\Enums\PaymentStatus::cases()] as $name => $cases)
            <div>
                <x-ui.select :name="$name">
                    <option value="">{{ __('ecommerce.fields.'.$name) }}</option>
                    @foreach ($cases as $case)
                        <option value="{{ $case->value }}" @selected($filters[$name] === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>
        @endforeach
        <x-ui.button type="submit" variant="secondary">{{ __('ecommerce.actions.search') }}</x-ui.button>
        <x-ui.button :href="route('admin.ecommerce.orders.export', request()->query())" variant="outline" icon="download">{{ __('ecommerce.orders.export') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.order') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.customer') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.total') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.payment_status') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.payment_method') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-6 py-4 font-medium">
                                <a href="{{ route('admin.ecommerce.orders.show', $order) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $order->number }}</a>
                                <p class="text-xs text-slate-500">{{ $order->created_at->format('Y-m-d H:i') }}</p>
                            </td>
                            <td class="px-6 py-4">{{ $order->customer_name }}</td>
                            <td class="px-6 py-4">{{ \Modules\Ecommerce\Support\Money::format($order->total, $order->currency ?: \Modules\Ecommerce\Support\Currency::base()) }}</td>
                            <td class="px-6 py-4">{{ $order->status->label() }}</td>
                            <td class="px-6 py-4">{{ $order->payment_status->label() }}</td>
                            <td class="px-6 py-4">{{ $order->paymentLabel() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$orders" />
    </x-ui.card>
@endsection
