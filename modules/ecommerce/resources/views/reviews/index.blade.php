@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px]">
            <x-ui.select name="status" :label="__('ecommerce.fields.status')">
                <option value="">{{ __('ecommerce.reviews.all') }}</option>
                <option value="approved" @selected($status === 'approved')>{{ __('ecommerce.reviews.approved_status') }}</option>
                <option value="pending" @selected($status === 'pending')>{{ __('ecommerce.reviews.pending_status') }}</option>
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('ecommerce.actions.search') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('ecommerce.products.title') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.reviews.rating') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.reviews.review') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.reviews.customer') }}</th>
                        <th class="px-6 py-3">{{ __('ecommerce.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $review->product?->displayName() ?? '—' }}</td>
                            <td class="px-6 py-4">{{ $review->rating }} / 5</td>
                            <td class="px-6 py-4">
                                @if ($review->title)
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $review->title }}</p>
                                @endif
                                @if ($review->body)
                                    <p class="max-w-xs truncate text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($review->body, 100) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $review->user_id ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$review->is_approved ? 'emerald' : 'amber'" size="sm">
                                    {{ $review->is_approved ? __('ecommerce.reviews.approved_status') : __('ecommerce.reviews.pending_status') }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @if ($abilities['update'])
                                    <div class="flex items-center justify-end gap-1">
                                        @if (! $review->is_approved)
                                            <form method="POST" action="{{ route('admin.ecommerce.reviews.approve', $review) }}">
                                                @csrf
                                                @method('PUT')
                                                <x-ui.button type="submit" variant="secondary" size="sm">{{ __('ecommerce.reviews.approve') }}</x-ui.button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.ecommerce.reviews.reject', $review) }}">
                                                @csrf
                                                @method('PUT')
                                                <x-ui.button type="submit" variant="secondary" size="sm">{{ __('ecommerce.reviews.reject') }}</x-ui.button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.ecommerce.reviews.destroy', $review) }}" onsubmit="return confirm(@js(__('ecommerce.actions.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm">{{ __('ecommerce.actions.delete') }}</x-ui.button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('ecommerce.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$reviews" />
    </x-ui.card>
@endsection
