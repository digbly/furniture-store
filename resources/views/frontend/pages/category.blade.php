@extends('frontend.layout')

@section('title', $heading)
@section('description', $subheading ?: __('frontend.meta_description_category', ['heading' => $heading]))

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $heading])
@endsection

@section('content')
    @include('frontend.components.page-header', ['title' => $heading, 'subtitle' => $subheading ?? null])

    @if (empty($posts['data']))
        <p class="py-14 text-center text-slate-500">{{ __('frontend.no_posts') }}</p>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts['data'] as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif

    @include('frontend.components.pagination', ['paginator' => $posts])
@endsection
