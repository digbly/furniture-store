@php
    $data = $block['data'] ?? [];
    $posts = $data['posts'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_journal');
    $allUrl = $posts[0]['categories'][0]['url'] ?? null;
@endphp
@if ($posts !== [])
    <section class="container-page py-14" aria-label="{{ $title }}">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        @include('frontend.components.carousel', ['items' => $posts, 'partial' => 'frontend.components.post-card', 'key' => 'post', 'itemClass' => 'w-full md:w-1/2', 'label' => $title])
        @if ($allUrl)
            <p class="mt-10 text-center"><a href="{{ $allUrl }}" class="btn-outline">{{ __('frontend.view_more') }}</a></p>
        @endif
    </section>
@endif
