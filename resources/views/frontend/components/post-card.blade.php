@php
    $categories = $post['categories'] ?? [];
    $date = ! empty($post['created_at']) ? \Illuminate\Support\Carbon::parse($post['created_at'])->locale(app()->getLocale())->isoFormat('LL') : '';
    $cover = $post['thumbnail'] ?? null;
@endphp
<article class="group flex h-full flex-col">
    @if ($cover)
        <a href="{{ $post['url'] ?? '#' }}" class="block aspect-[14/9] overflow-hidden bg-sand" tabindex="-1" aria-hidden="true">
            <img src="{{ $cover }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
        </a>
    @endif
    <div class="flex flex-1 flex-col pt-5 {{ $cover ? '' : 'border-t border-ink' }}">
        <p class="flex flex-wrap gap-x-3 text-[11px] uppercase tracking-[0.2em] text-slate-500">
            @foreach ($categories as $category)
                <a href="{{ $category['url'] ?? '#' }}" class="text-clay">{{ $category['name'] }}</a>
            @endforeach
            <time datetime="{{ $post['created_at'] ?? '' }}">{{ $date }}</time>
        </p>
        <h3 class="mt-2 font-serif text-xl leading-snug text-ink">
            <a href="{{ $post['url'] ?? '#' }}" class="hover:text-clay">{{ $post['title'] }}</a>
        </h3>
        @if (! empty($post['description']))
            <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-500">{{ $post['description'] }}</p>
        @endif
    </div>
</article>
