@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $asset = fn (string $file): string => \App\Support\ThemeMedia::asset($file);
    $slides = [];

    foreach ([1, 2, 3] as $number) {
        $suffix = $number === 1 ? '' : '_'.$number;
        $slides[] = [
            'image' => \App\Support\ThemeMedia::setting('hero_image'.$suffix, $asset("slide-{$number}.jpg")),
            'title' => ($number === 1 ? ($data['title'] ?? null) : null) ?: $text('hero_title'.$suffix),
            'subtitle' => ($number === 1 ? ($data['description'] ?? null) : null) ?: $text('hero_subtitle'.$suffix),
        ];
    }

    $url = \App\Support\StoreContent::link('hero_cta_url', '/collections/all');
@endphp
<section
    class="relative overflow-hidden bg-sand"
    aria-roledescription="carousel"
    aria-label="{{ __('frontend.page_block_hero') }}"
    x-data="{ active: 0, total: {{ count($slides) }}, paused: false, go(step) { this.active = (this.active + step + this.total) % this.total } }"
    x-init="if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => { if (! paused) go(1) }, 6000)"
    @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
>
    <div class="relative h-64 sm:h-96 lg:h-[32rem]">
        @foreach ($slides as $index => $slide)
            <div class="absolute inset-0 transition-opacity duration-700" :class="active === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" :aria-hidden="(active !== {{ $index }}).toString()" :inert="active !== {{ $index }}" @if ($index > 0) x-cloak @endif>
                <img src="{{ $slide['image'] }}" alt="" width="1920" height="800" class="h-full w-full object-cover" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                <div class="absolute inset-x-0 top-[12%] flex justify-center px-4">
                    <a href="{{ $url }}" class="block max-w-2xl border border-white/80 bg-night/55 px-6 py-3 text-center text-white sm:px-10 sm:py-5">
                        @if ($index === 0)
                            <h1 class="block text-lg font-bold uppercase tracking-wide sm:text-3xl">{{ $slide['title'] }}</h1>
                        @else
                            <span class="block text-lg font-bold uppercase tracking-wide sm:text-3xl">{{ $slide['title'] }}</span>
                        @endif
                        <span class="mt-1 hidden text-base font-light sm:block sm:text-xl">{{ $slide['subtitle'] }}</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
    <div class="absolute inset-x-0 bottom-2 flex justify-center gap-1">
        @foreach ($slides as $index => $slide)
            <button type="button" @click="active = {{ $index }}" class="flex h-7 w-7 items-center justify-center rounded-full" aria-label="{{ __('frontend.slide_number', ['number' => $index + 1]) }}" :aria-current="(active === {{ $index }}).toString()">
                <span class="block h-2.5 w-2.5 rounded-full border border-white" :class="active === {{ $index }} ? 'bg-white' : 'bg-night/40'" aria-hidden="true"></span>
            </button>
        @endforeach
    </div>
</section>
