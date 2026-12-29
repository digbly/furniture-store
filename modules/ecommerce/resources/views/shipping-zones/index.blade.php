@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $abilities['create'] ? route('admin.ecommerce.shipping-zones.create') : null])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.shipping.countries') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.shipping.regions') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.shipping.rates') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.active') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($zones as $zone)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $zone->name }}</td>
                            <td class="px-6 py-4">{{ $zone->countries ? implode(', ', $zone->countries) : __('ecommerce.shipping.any') }}</td>
                            <td class="px-6 py-4">{{ $zone->regions ? implode(', ', $zone->regions) : __('ecommerce.shipping.any') }}</td>
                            <td class="px-6 py-4">{{ $zone->rates_count }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$zone->is_active ? 'emerald' : 'slate'" size="sm">
                                    {{ __('ecommerce.'.($zone->is_active ? 'yes' : 'no')) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('ecommerce::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.ecommerce.shipping-zones.edit', $zone) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.ecommerce.shipping-zones.destroy', $zone) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$zones" />
    </x-ui.card>
@endsection
