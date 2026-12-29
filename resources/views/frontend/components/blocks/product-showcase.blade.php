@php
    $data = $block['data'] ?? [];
    $collections = array_values($data['collections'] ?? []);
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_product_showcase');
@endphp
@if ($collections !== [])
    <section x-data="{ active: 0 }" class="container-page py-14" aria-label="{{ $title }}">
        @include('frontend.components.section-heading', ['title' => $title, 'subtitle' => $data['description'] ?? null])

        <div class="-mt-2 mb-8 flex gap-7 overflow-x-auto border-b border-slate-200" role="tablist" aria-label="{{ $title }}">
            @foreach ($collections as $index => $collection)
                <button type="button" role="tab" id="showcase-tab-{{ $index }}" aria-controls="showcase-panel-{{ $index }}" :aria-selected="(active === {{ $index }}).toString()" @click="active = {{ $index }}" class="-mb-px shrink-0 border-b-2 pb-3 text-sm font-medium" :class="active === {{ $index }} ? 'border-ink text-ink' : 'border-transparent text-slate-500 hover:text-ink'">
                    {{ $collection['category']['name'] }}
                </button>
            @endforeach
        </div>

        @foreach ($collections as $index => $collection)
            <div role="tabpanel" id="showcase-panel-{{ $index }}" aria-labelledby="showcase-tab-{{ $index }}" x-show="active === {{ $index }}" @if ($index > 0) x-cloak @endif>
                @include('frontend.components.product-grid', ['products' => array_slice($collection['products'], 0, 4)])
                <p class="mt-8 text-center"><a href="{{ $collection['category']['url'] }}" class="btn-outline">{{ __('frontend.view_room', ['name' => $collection['category']['name']]) }}</a></p>
            </div>
        @endforeach
    </section>
@endif
