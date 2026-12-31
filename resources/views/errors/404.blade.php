@extends('frontend.layout')

@section('title', __('frontend.not_found'))
@section('description', __('frontend.not_found_description'))

@section('content')
    <div class="py-16 text-center sm:py-24">
        <p class="font-serif text-7xl text-clay sm:text-9xl">404</p>
        <h1 class="mt-4 text-3xl text-ink">{{ __('frontend.not_found') }}</h1>
        <p class="mx-auto mt-3 max-w-md text-slate-500">{{ __('frontend.not_found_description') }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-4">
            <a href="{{ home_url() }}" class="btn-primary">{{ __('frontend.back_home') }}</a>
            <a href="{{ home_url('collections/all') }}" class="btn-outline">{{ __('frontend.all_products') }}</a>
        </div>
    </div>
@endsection
