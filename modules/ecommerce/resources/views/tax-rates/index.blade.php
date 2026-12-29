@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $abilities['create'] ? route('admin.ecommerce.tax-rates.create') : null])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.tax_rates.country') }} / {{ __('ecommerce.tax_rates.region') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.tax_rates.rate') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.tax_rates.inclusive') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.position') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.active') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($taxRates as $taxRate)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $taxRate->name }}</td>
                            <td class="px-6 py-4">
                                @if ($taxRate->country || $taxRate->region)
                                    {{ $taxRate->country ?? '' }}{{ $taxRate->country && $taxRate->region ? ' / ' : '' }}{{ $taxRate->region ?? '' }}
                                @else
                                    {{ __('ecommerce.shipping.any') }}
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ \Modules\Ecommerce\Http\Requests\TaxRateRequest::toPercent($taxRate->rate_basis_points) }}%</td>
                            <td class="px-6 py-4">{{ __('ecommerce.'.($taxRate->is_inclusive ? 'yes' : 'no')) }}</td>
                            <td class="px-6 py-4">{{ $taxRate->priority }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$taxRate->is_active ? 'emerald' : 'slate'" size="sm">
                                    {{ __('ecommerce.'.($taxRate->is_active ? 'yes' : 'no')) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('ecommerce::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.ecommerce.tax-rates.edit', $taxRate) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.ecommerce.tax-rates.destroy', $taxRate) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$taxRates" />
    </x-ui.card>
@endsection
