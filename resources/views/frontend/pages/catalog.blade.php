@extends('frontend.layout')

@php
    $category = $category ?? null;
    $items = $products['data'] ?? [];
    $total = (int) ($products['total'] ?? count($items));
    $allUrl = home_url('collections/all');
    $baseUrl = $baseUrl ?? $allUrl;
@endphp

@section('title', $heading)
@section('description', $subheading ?: __('frontend.meta_description_catalog', ['heading' => $heading]))

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $heading, 'crumbs' => $category ? [__('frontend.all_products') => $allUrl] : []])
@endsection

@section('content')
    <div class="grid gap-10 lg:grid-cols-[15rem_minmax(0,1fr)]">
        <div class="min-w-0">
            @include('frontend.components.page-header', ['title' => $heading, 'subtitle' => $subheading ?? null])
            @include('frontend.components.product-filters', ['sortAction' => $category['url'] ?? $allUrl, 'total' => $total])

            @if ($items !== [])
                @include('frontend.components.product-grid', ['products' => $items, 'gridClass' => 'grid grid-cols-2 gap-x-6 gap-y-8 lg:grid-cols-3'])
                @include('frontend.components.pagination', ['paginator' => $products])
            @else
                <div class="border border-dashed border-slate-300 px-6 py-16 text-center">
                    <p class="text-lg">{{ __('frontend.no_products_found') }}</p>
                    <a href="{{ $baseUrl }}" class="btn-primary mt-6">{{ __('frontend.clear_filters') }}</a>
                </div>
            @endif
        </div>

        <div class="order-last lg:order-first">
            @include('frontend.components.shop-sidebar')
        </div>
    </div>
@endsection
