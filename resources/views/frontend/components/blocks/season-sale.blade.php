@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_season_sale');
    $endsAt = $data['ends_at'] ?? null;
@endphp
@if (! empty($data['products']))
    <section class="container-page py-14 bg-sand px-4 py-10 sm:px-10" aria-label="{{ $title }}">
        @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'viewAllUrl' => home_url('collections/all').'?sale=1'])

        @if ($endsAt)
            <p class="-mt-4 mb-8 text-sm text-clay" x-data="{
                ends: Date.parse(@js($endsAt)) || 0,
                now: Date.now(),
                get left() { return Math.max(0, this.ends - this.now); },
                init() { setInterval(() => this.now = Date.now(), 60000); }
            }" x-show="left > 0" x-cloak>
                {{ __('frontend.ends_in') }}
                <strong x-text="Math.floor(left / 86400000)"></strong> {{ __('frontend.days') }}
                <strong x-text="Math.floor(left / 3600000) % 24"></strong> {{ __('frontend.hours') }}
                <strong x-text="Math.floor(left / 60000) % 60"></strong> {{ __('frontend.minutes') }}
            </p>
        @endif

        @include('frontend.components.product-grid', ['products' => $data['products']])
    </section>
@endif
