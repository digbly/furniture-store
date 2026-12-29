@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header', ['createUrl' => $abilities['create'] ? route('admin.ecommerce.categories.create') : null])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.parent') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.nav.products') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $category->displayName() }}</td>
                            <td class="px-6 py-4">{{ $category->parent?->displayName() ?? '—' }}</td>
                            <td class="px-6 py-4">{{ $category->products_count }}</td>
                            <td class="px-6 py-4">
                                @include('ecommerce::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.ecommerce.categories.edit', $category) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.ecommerce.categories.destroy', $category) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$categories" />
    </x-ui.card>
@endsection
