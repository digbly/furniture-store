@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $title = ($data['title'] ?? null) ?: $text('craft_title');
    $image = \App\Support\ThemeMedia::setting('craft_image', \App\Support\ThemeMedia::asset('craft.jpg'));
    $video = (string) theme_setting('craft_video_url');
    // Accept a full URL or a path on this site; anything else is ignored.
    $video = preg_match('#^(https?://|/(?!/))#i', $video) === 1 ? $video : '';
@endphp
<section class="container-page grid gap-10 py-14 md:grid-cols-[5fr_6fr] md:items-center" aria-label="{{ $title }}">
    <div class="relative">
        <img src="{{ $image }}" alt="" loading="lazy" width="1400" height="900" class="aspect-[4/3] w-full object-cover">
        @if ($video !== '')
            <a href="{{ $video }}" target="_blank" rel="noreferrer" class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-clay text-white hover:bg-ink" aria-label="{{ __('frontend.play_video') }}">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
            </a>
        @endif
    </div>
    <div>
        <h2 class="text-2xl font-bold text-ink">{{ $title }}</h2>
        <span class="mt-4 block h-0.5 w-6 bg-ink" aria-hidden="true"></span>
        <p class="mt-6 text-sm leading-7 text-slate-600">{{ ($data['description'] ?? null) ?: $text('craft_text') }}</p>
        <p class="mt-8"><a href="{{ \App\Support\StoreContent::link('craft_cta_url', '/') }}" class="btn-outline">{{ $text('craft_cta_label') }}</a></p>
    </div>
</section>
