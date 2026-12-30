@extends('frontend.layout')

@push('head')
    @do_action('auth.head')
@endpush

@push('scripts')
    @do_action('auth.footer')
@endpush

@section('content')
    <div class="mx-auto max-w-md py-2 sm:py-6">
        <a href="{{ home_url() }}" class="link-underline mb-6 inline-flex items-center gap-2 text-slate-600">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M19 12H5" />
                <path d="m11 18-6-6 6-6" />
            </svg>
            {{ __('frontend.auth_back_to_store') }}
        </a>

        <section class="border border-slate-200 bg-white p-6 sm:p-8" aria-labelledby="auth-heading">
            <p class="eyebrow">{{ __('frontend.auth_account') }}</p>

            @yield('auth_content')
        </section>
    </div>
@endsection
