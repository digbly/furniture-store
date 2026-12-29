@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $icons = [1 => ['truck', 'text-clay'], 2 => ['returns', 'text-teal'], 3 => ['team', 'text-amber-accent']];
@endphp
<section class="bg-sand" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_services') }}">
    <div class="container-page py-14">
        @if (! empty($data['title']))
            @include('frontend.components.title', ['title' => $data['title'], 'subtitle' => $data['description'] ?? null])
        @endif
        <ul class="grid gap-10 text-center md:grid-cols-3">
            @foreach ($icons as $number => [$icon, $color])
                <li class="mx-auto max-w-xs">
                    <span class="inline-block {{ $color }}">@include('frontend.components.icon', ['name' => $icon, 'class' => 'h-10 w-10', 'stroke' => 2])</span>
                    <h3 class="mt-5 text-sm font-bold uppercase text-ink">{{ $text("service_{$number}_title") }}</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $text("service_{$number}_text") }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
