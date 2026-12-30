@extends('auth::layouts.auth')

@section('title', __('frontend.auth_verify_title'))

@section('auth_content')
    <div class="space-y-6 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-sand text-clay">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="2" y="4" width="20" height="16" rx="2" />
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
            </svg>
        </div>

        <h1 id="auth-heading" class="text-2xl font-bold text-ink sm:text-3xl">{{ __('frontend.auth_verify_title') }}</h1>
        <p class="text-sm leading-6 text-slate-600">
            {{ str_replace(':email', (string) ($email ?? ''), __('frontend.auth_verify_message')) }}
        </p>

        <div class="space-y-3 pt-1">
            <a href="{{ admin_url() }}" class="btn-primary w-full">
                {{ __('frontend.auth_verify_continue') }}
            </a>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn-outline w-full">
                    {{ __('frontend.auth_verify_resend') }}
                </button>
            </form>
        </div>
    </div>
@endsection
