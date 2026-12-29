@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $slides = [];

    foreach ([1, 2] as $number) {
        $slides[] = [
            'image' => \App\Support\ThemeMedia::setting('collection_image_'.$number, \App\Support\ThemeMedia::asset("collection-{$number}.jpg")),
            'title' => $text('collection_title_'.$number),
            'text' => $text('collection_text_'.$number),
            'url' => \App\Support\StoreContent::link('collection_url_'.$number, '/collections/all'),
        ];
    }
@endphp
<section class="relative" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_collection') }}" x-data="{ active: 0, total: {{ count($slides) }}, go(step) { this.active = (this.active + step + this.total) % this.total } }">
    @foreach ($slides as $index => $slide)
        <div x-show="active === {{ $index }}" @if ($index > 0) x-cloak @endif class="bg-cover bg-center lg:bg-fixed" style="background-image: url('{{ $slide['image'] }}')">
            <div class="flex min-h-80 flex-col items-center justify-center bg-night/55 px-14 py-16 text-center text-white">
                <h2 class="text-lg font-bold uppercase tracking-[0.3em] sm:text-xl">{{ $slide['title'] }}</h2>
                <a href="{{ $slide['url'] }}" class="mt-5 max-w-4xl border border-white px-6 py-3 text-base font-light leading-8 tracking-[0.12em] hover:bg-white hover:text-ink sm:text-lg">{{ $slide['text'] }}</a>
            </div>
        </div>
    @endforeach
    <button type="button" @click="go(-1)" class="absolute left-3 top-1/2 -translate-y-1/2 px-2 text-5xl font-light text-white" aria-label="{{ __('frontend.previous') }}">&lsaquo;</button>
    <button type="button" @click="go(1)" class="absolute right-3 top-1/2 -translate-y-1/2 px-2 text-5xl font-light text-white" aria-label="{{ __('frontend.next') }}">&rsaquo;</button>
</section>
