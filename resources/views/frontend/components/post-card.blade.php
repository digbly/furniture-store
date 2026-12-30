@php
    $date = ! empty($post['created_at']) ? \Illuminate\Support\Carbon::parse($post['created_at'])->locale(app()->getLocale())->isoFormat('L') : '';
    $cover = $post['thumbnail'] ?? null;
@endphp
<article class="group flex h-full flex-col border border-slate-200 bg-white text-center">
    @if ($cover)
        <a href="{{ $post['url'] ?? '#' }}" class="block aspect-[14/9] overflow-hidden bg-sand" tabindex="-1" aria-hidden="true">
            <img src="{{ $cover }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        </a>
    @endif
    <div class="flex flex-1 flex-col items-center px-5 py-5">
        <h3 class="text-sm font-bold text-ink"><a href="{{ $post['url'] ?? '#' }}" class="inline-flex min-h-6 items-center justify-center hover:text-clay">{{ $post['title'] }}</a></h3>
        @if (! empty($post['description']))
            <p class="mt-3 line-clamp-2 text-sm leading-6 text-slate-500">{{ $post['description'] }}</p>
        @endif
        <span class="mt-3 block h-0.5 w-4 bg-ink" aria-hidden="true"></span>
        <time class="mt-auto pt-4 text-xs text-slate-500" datetime="{{ $post['created_at'] ?? '' }}">{{ $date }}</time>
    </div>
</article>
