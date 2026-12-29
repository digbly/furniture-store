@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $abilities['create'] ? route('admin.ecommerce.payment-methods.create') : null])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.driver') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.active') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($methods as $method)
                        @php $ready = $payments->isUsable($method); @endphp
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $method->displayName() }}</td>
                            <td class="px-6 py-4">{{ $payments->label($method->driver) }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$ready ? 'emerald' : 'slate'" size="sm">{{ __('ecommerce.payment_methods.'.($ready ? 'ready' : 'missing')) }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4">{{ __('ecommerce.'.($method->is_active ? 'yes' : 'no')) }}</td>
                            <td class="px-6 py-4">
                                @include('ecommerce::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.ecommerce.payment-methods.edit', $method) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.ecommerce.payment-methods.destroy', $method) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$methods" />
    </x-ui.card>
@endsection
