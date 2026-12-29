@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_reasons');
    $icons = [
        1 => ['price', 'bg-teal'], 2 => ['install', 'bg-clay'], 3 => ['care', 'bg-amber-accent'],
        4 => ['custom', 'bg-amber-accent'], 5 => ['gift', 'bg-teal'], 6 => ['box', 'bg-clay'],
    ];
@endphp
<section aria-label="{{ $title }}">
    <div class="bg-clay pb-1 pt-10">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'class' => 'text-white'])
    </div>
    <ul class="container-page grid gap-x-12 gap-y-12 py-14 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($icons as $number => [$icon, $color])
            <li class="flex flex-col items-center text-center lg:items-end lg:text-right">
                <span class="flex h-11 w-11 items-center justify-center rounded-full text-white {{ $color }}">@include('frontend.components.icon', ['name' => $icon])</span>
                <h3 class="mt-4 text-sm font-bold text-ink">{{ $text("reason_{$number}_title") }}</h3>
                <p class="mt-2 max-w-xs text-sm leading-6 text-slate-600">{{ $text("reason_{$number}_text") }}</p>
            </li>
        @endforeach
    </ul>
</section>
