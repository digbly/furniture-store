@php
    $data = $block['data'] ?? [];
    $posts = $data['posts'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_journal');
@endphp
@if ($posts !== [])
    <section aria-label="{{ $title }}">
        @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'viewAllUrl' => $posts[0]['categories'][0]['url'] ?? null])
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    </section>
@endif
