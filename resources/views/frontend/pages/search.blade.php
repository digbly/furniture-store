@extends('frontend.layout')

@php
    $search = trim((string) ($search ?? ''));
    $productItems = $products['data'] ?? [];
    $postItems = $posts['data'] ?? [];
    $heading = $search !== '' ? __('frontend.search_results', ['query' => $search]) : __('frontend.search_products');
@endphp

@section('title', __('frontend.search'))
@section('description', $search !== '' ? __('frontend.meta_description_search_query', ['query' => $search]) : __('frontend.meta_description_search'))

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => __('frontend.search')])
@endsection

@section('content')
    @include('frontend.components.page-header', ['title' => $heading])

    <form action="{{ home_url('search') }}" method="GET" role="search" class="mx-auto -mt-4 mb-12 flex max-w-xl gap-2">
        <label for="search-q" class="sr-only">{{ __('frontend.search') }}</label>
        <input id="search-q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('frontend.search_placeholder') }}" class="min-w-0 flex-1 border border-slate-300 bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none">
        <button type="submit" class="btn-primary">{{ __('frontend.search') }}</button>
    </form>

    @if ($productItems !== [])
        <section class="mb-16">
            @include('frontend.components.section-heading', ['title' => __('frontend.products'), 'subtitle' => trans_choice('frontend.products_found', (int) $products['total'], ['count' => $products['total']])])
            @include('frontend.components.product-grid', ['products' => $productItems])
            @include('frontend.components.pagination', ['paginator' => $products])
        </section>
    @endif

    @if ($postItems !== [])
        <section>
            @include('frontend.components.section-heading', ['title' => __('frontend.latest_posts')])
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($postItems as $post)
                    @include('frontend.components.post-card', ['post' => $post])
                @endforeach
            </div>
            @include('frontend.components.pagination', ['paginator' => $posts])
        </section>
    @endif

    @if ($search !== '' && $productItems === [] && $postItems === [])
        <p class="py-10 text-center text-slate-500">{{ __('frontend.no_results') }}</p>
    @endif
@endsection
