@php
    $messages = $messages ?? trans('frontend');
    $categories = $widget['data']['categories'] ?? [];
@endphp
<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <h3 class="flex items-center gap-2 border-b border-slate-100 px-5 py-3.5 text-sm font-bold uppercase tracking-wider text-ink">
        <svg class="h-4 w-4 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M3 7h18M3 12h18M3 17h18" />
        </svg>
        {{ $widget['label'] ?? '' }}
    </h3>

    <div class="p-3">
        @if (count($categories) === 0)
            <p class="px-2 py-2 text-sm text-slate-500">{{ $messages['no_categories'] ?? 'No categories yet.' }}</p>
        @else
            <ul class="space-y-1">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ $category['url'] ?? '#' }}" class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-sm text-slate-600 transition-colors hover:bg-paper hover:text-clay">
                            <span>{{ $category['name'] }}</span>
                            @if (is_numeric($category['posts_count'] ?? null))
                                <span class="rounded-full bg-brand/10 px-2 py-0.5 text-xs font-semibold text-ink">{{ $category['posts_count'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
