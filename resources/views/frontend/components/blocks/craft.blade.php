@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $title = ($data['title'] ?? null) ?: $text('craft_title');
    $image = \App\Support\ThemeMedia::setting('craft_image', \App\Support\ThemeMedia::asset('craft.jpg'));
@endphp
<section class="grid bg-brand text-white md:grid-cols-2" aria-label="{{ $title }}">
    <img src="{{ $image }}" alt="" loading="lazy" width="1400" height="900" class="h-full min-h-64 w-full object-cover">
    <div class="flex flex-col justify-center px-6 py-12 sm:px-12">
        <h2 class="text-3xl sm:text-4xl">{{ $title }}</h2>
        <p class="mt-5 max-w-md leading-7 text-white/80">{{ ($data['description'] ?? null) ?: $text('craft_text') }}</p>
        <p class="mt-8"><a href="{{ \App\Support\StoreContent::link('craft_cta_url', '/') }}" class="link-underline hover:text-sand">{{ $text('craft_cta_label') }}</a></p>
    </div>
</section>
