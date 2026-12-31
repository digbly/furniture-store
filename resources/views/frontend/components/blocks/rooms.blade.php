@php
    $data = $block['data'] ?? [];
    $categories = $data['categories'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_rooms');
    // Four columns by two rows on desktop: wide, single, tall / single, wide.
    // Below lg the tall tile is not spanned so DOM order stays the visual order.
    $spans = count($categories) === 5
        ? ['col-span-2', '', 'lg:row-span-2', '', 'col-span-2 lg:col-span-2']
        : array_fill(0, count($categories), '');
@endphp
<section aria-label="{{ $title }}">
    <div class="bg-teal pb-1 pt-10">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'class' => 'text-white'])
    </div>
    <ul class="grid auto-rows-[10rem] grid-cols-2 sm:auto-rows-[14rem] lg:auto-rows-[18rem] lg:grid-cols-4">
        @foreach ($categories as $index => $category)
            <li class="{{ $spans[$index] ?? '' }}">
                <a href="{{ $category['url'] }}" class="group relative block h-full overflow-hidden">
                    <img src="{{ \App\Support\ThemeMedia::setting('room_image_'.($index + 1), $category['image']) }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                    <span class="absolute inset-x-0 bottom-0 bg-night/65 px-4 py-3 text-center text-sm font-bold uppercase tracking-wide text-white group-hover:bg-clay">{{ $category['name'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
