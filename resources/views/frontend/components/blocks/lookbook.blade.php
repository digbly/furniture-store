@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $title = ($data['title'] ?? null) ?: $text('lookbook_title');
    $image = \App\Support\ThemeMedia::setting('lookbook_image', \App\Support\ThemeMedia::asset('lookbook.jpg'));
@endphp
<section class="container-page py-14 grid gap-8 lg:grid-cols-[7fr_4fr] lg:gap-12" aria-label="{{ $title }}">
    <img src="{{ $image }}" alt="{{ $title }}" loading="lazy" width="1600" height="1100" class="h-full min-h-72 w-full bg-sand object-cover">
    <div class="flex flex-col justify-center">
        <p class="eyebrow">{{ __('frontend.page_block_lookbook') }}</p>
        <h2 class="mt-3 text-3xl text-ink sm:text-4xl">{{ $title }}</h2>
        <p class="mt-4 text-sm leading-7 text-slate-600">{{ ($data['description'] ?? null) ?: $text('lookbook_text') }}</p>
        <ul class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
            @foreach ($data['products'] ?? [] as $product)
                <li>
                    <a href="{{ $product['url'] }}" class="group flex items-center gap-4 py-3">
                        <img src="{{ $product['image']['url'] ?? '' }}" alt="" width="80" height="80" loading="lazy" class="h-20 w-20 shrink-0 object-cover">
                        <span class="min-w-0 flex-1">
                            <span class="block font-serif text-lg group-hover:text-clay">{{ $product['name'] }}</span>
                            <span class="text-sm text-slate-500">{{ $product['price_formatted'] }}</span>
                        </span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
