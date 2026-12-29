@php
    $messages = $messages ?? trans('frontend');
    $posts = $widget['data']['posts'] ?? [];
@endphp
<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <h3 class="flex items-center gap-2 border-b border-slate-100 px-5 py-3.5 text-sm font-bold uppercase tracking-wider text-ink">
        <svg class="h-4 w-4 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        {{ $widget['label'] ?? '' }}
    </h3>

    <div class="p-3">
        @if (count($posts) === 0)
            <p class="px-2 py-2 text-sm text-slate-500">{{ $messages['widget_no_posts'] ?? 'No posts yet.' }}</p>
        @else
            <ul class="space-y-1">
                @foreach ($posts as $post)
                    <li>
                        <a href="{{ $post['url'] ?? '#' }}" class="group flex gap-3 rounded-lg px-2.5 py-2 transition-colors hover:bg-paper">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-clay" aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold leading-5 text-slate-700 transition-colors group-hover:text-clay">{{ $post['title'] }}</span>
                                <span class="mt-0.5 block text-xs text-slate-400">{{ $post['views'] ?? 0 }} {{ $messages['views'] ?? 'views' }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
