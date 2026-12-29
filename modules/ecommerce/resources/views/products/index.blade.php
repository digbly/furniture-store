@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $abilities['create'] ? route('admin.ecommerce.products.create') : null])

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$search" icon="search" :placeholder="__('ecommerce.actions.search')" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('ecommerce.actions.search') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.price') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.stock') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($products as $product)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $product->displayName() }}</td>
                            <td class="px-6 py-4">{{ $product->variants->isEmpty() ? '—' : \Modules\Ecommerce\Support\Money::format((int) $product->variants->min('price'), \Modules\Ecommerce\Support\Currency::base()) }}</td>
                            <td class="px-6 py-4">{{ $product->variants->sum('stock') }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$product->status === 'published' ? 'emerald' : 'slate'" size="sm">
                                    {{ __('ecommerce.product_status.'.$product->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('ecommerce::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.ecommerce.products.edit', $product) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.ecommerce.products.destroy', $product) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$products" />
    </x-ui.card>
@endsection
