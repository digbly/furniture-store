@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_favourites');
@endphp
@if (! empty($data['products']))
    <section class="container-page py-14" aria-label="{{ $title }}">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        @include('frontend.components.carousel', ['items' => $data['products'], 'partial' => 'frontend.components.product-card', 'key' => 'product', 'label' => $title])
        <p class="mt-10 text-center"><a href="{{ home_url('collections/all') }}" class="btn-outline">{{ __('frontend.view_more') }}</a></p>
    </section>
@endif
