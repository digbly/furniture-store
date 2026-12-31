@extends('frontend.layout')

@section('title', __('frontend.home'))
@section('description', ($metaDescription ?? null) ?: (setting('description') ?: __('frontend.meta_description_home')))

@if (($template ?? null) !== null && ($blocks ?? []) !== [])
    @section('full')
        @foreach ($template['blocks'] ?? [] as $container => $containerLabel)
            @foreach ($blocks[$container] ?? [] as $block)
                @include('frontend.components.block-renderer', ['block' => $block])
            @endforeach
        @endforeach
    @endsection
@else
    @section('content')
        <header class="mb-10 text-center">
            <h1 class="text-4xl">{{ $heading ?? $siteName }}</h1>
            <p class="mt-3 text-slate-500">{{ $subheading ?? '' }}</p>
        </header>

        @if (empty($posts['data']))
            <p class="py-14 text-center text-slate-500">{{ __('frontend.no_posts') }}</p>
        @else
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts['data'] as $post)
                    @include('frontend.components.post-card', ['post' => $post])
                @endforeach
            </div>
            @include('frontend.components.pagination', ['paginator' => $posts])
        @endif
        @endsection
@endif
