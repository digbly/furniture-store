@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $image = \App\Support\ThemeMedia::setting('hero_image', \App\Support\ThemeMedia::asset('hero.jpg'));
    $title = ($data['title'] ?? null) ?: $text('hero_title');
    $description = ($data['description'] ?? null) ?: $text('hero_subtitle');
@endphp
<section class="grid bg-sand lg:grid-cols-[5fr_7fr]">
    <div class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:py-20">
        <p class="eyebrow">{{ $text('hero_eyebrow') }}</p>
        <h1 class="mt-5 text-4xl leading-[1.1] text-ink sm:text-5xl xl:text-6xl">{{ $title }}</h1>
        <p class="mt-6 max-w-md text-base leading-7 text-slate-600">{{ $description }}</p>
        <div class="mt-9 flex flex-wrap items-center gap-6">
            <a href="{{ \App\Support\StoreContent::link('hero_cta_url', '/collections/all') }}" class="btn-primary">{{ $text('hero_cta_label') }}</a>
            <a href="{{ \App\Support\StoreContent::link('hero_secondary_url', '/collections/all') }}" class="link-underline">{{ $text('hero_secondary_label') }}</a>
        </div>
    </div>
    <div class="order-first min-h-64 lg:order-none lg:min-h-[36rem]">
        <img src="{{ $image }}" alt="" width="1600" height="1200" class="h-full w-full object-cover" fetchpriority="high">
    </div>
</section>
