@extends('frontend.layout')

@php
    $category = $category ?? null;
    $items = $products['data'] ?? [];
    $total = (int) ($products['total'] ?? count($items));
    $allUrl = home_url('collections/all');
    $baseUrl = $baseUrl ?? $allUrl;
@endphp

@section('title'){{ $heading }}@endsection

@section('content')
    @include('frontend.components.page-header', [
        'title' => $heading,
        'subtitle' => $subheading ?? null,
        'crumbs' => $category ? [__('frontend.all_products') => $allUrl] : [],
    ])

    @if (($categories ?? []) !== [])
        <nav class="-mt-4 mb-8 flex gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:justify-center" aria-label="{{ __('frontend.categories') }}">
            <a href="{{ $allUrl }}" class="shrink-0 rounded-full border px-4 py-2 text-sm {{ $category ? 'border-slate-300 hover:border-ink' : 'border-ink bg-ink text-white' }}">{{ __('frontend.all_products') }}</a>
            @foreach ($categories as $item)
                @php $isActive = ($filters['category'] ?? '') === $item['slug']; @endphp
                <a href="{{ $item['url'] }}" @if ($isActive) aria-current="page" @endif class="shrink-0 rounded-full border px-4 py-2 text-sm {{ $isActive ? 'border-ink bg-ink text-white' : 'border-slate-300 hover:border-ink' }}">{{ $item['name'] }}</a>
            @endforeach
        </nav>
    @endif

    @include('frontend.components.product-filters', ['sortAction' => $category['url'] ?? $allUrl, 'total' => $total])

    @if ($items !== [])
        @include('frontend.components.product-grid', ['products' => $items])
        @include('frontend.components.pagination', ['paginator' => $products])
    @else
        <div class="border border-dashed border-slate-300 px-6 py-16 text-center">
            <p class="font-serif text-xl">{{ __('frontend.no_products_found') }}</p>
            <a href="{{ $baseUrl }}" class="btn-primary mt-6">{{ __('frontend.clear_filters') }}</a>
        </div>
    @endif
@endsection
