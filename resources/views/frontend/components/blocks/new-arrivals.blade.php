@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_new_arrivals');
@endphp
@if (! empty($data['products']))
    <section aria-label="{{ $title }}">
        @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'viewAllUrl' => home_url('collections/all')])
        @include('frontend.components.product-grid', ['products' => $data['products']])
    </section>
@endif
