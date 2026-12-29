@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
@endphp
<section aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_services') }}">
    @if (! empty($data['title']))
        @include('frontend.components.section-heading', ['title' => $data['title'], 'subtitle' => $data['description'] ?? null])
    @endif
    <ul class="grid gap-x-8 gap-y-6 border-y border-slate-300 py-10 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (range(1, 4) as $number)
            <li>
                <p class="font-serif text-sm text-clay" aria-hidden="true">0{{ $number }}</p>
                <h3 class="mt-2 font-serif text-lg text-ink">{{ $text("service_{$number}_title") }}</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">{{ $text("service_{$number}_text") }}</p>
            </li>
        @endforeach
    </ul>
</section>
