@php
    $data = $block['data'] ?? [];
    $categories = $data['categories'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.shop_by_room');
@endphp
<section aria-label="{{ $title }}">
    @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'viewAllUrl' => home_url('collections/all')])

    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6 lg:gap-6">
        @foreach ($categories as $index => $category)
            @php
                $image = \App\Support\ThemeMedia::setting('room_image_'.($index + 1), $category['image']);
                $wide = $index < 2;
            @endphp
            <li class="{{ $wide ? 'lg:col-span-3' : 'lg:col-span-2' }} {{ $index === 0 && count($categories) % 2 === 1 ? 'sm:col-span-2' : '' }}">
                <a href="{{ $category['url'] }}" class="group block">
                    <div class="overflow-hidden bg-sand {{ $wide ? 'aspect-[4/3]' : 'aspect-[4/3] lg:aspect-square' }}">
                        <img src="{{ $image }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
                    </div>
                    <div class="flex items-baseline justify-between gap-3 border-b border-slate-300 py-4 group-hover:border-ink">
                        <h3 class="font-serif text-xl text-ink">{{ $category['name'] }}</h3>
                        <span class="text-xs text-slate-500">{{ trans_choice('frontend.product_count', $category['products_count'], ['count' => $category['products_count']]) }}</span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
</section>
