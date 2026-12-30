@extends('auth::layouts.auth')

@section('title', session('success') ? __('frontend.auth_forgot_success_title') : __('frontend.auth_forgot_title'))

@section('auth_content')
    @php
        $fieldClass = 'w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600';
    @endphp

    @if (session('success'))
        <div class="space-y-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-sand text-clay">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <path d="m9 11 3 3L22 4" />
                </svg>
            </div>

            <h1 id="auth-heading" class="text-2xl font-bold text-ink sm:text-3xl">{{ __('frontend.auth_forgot_success_title') }}</h1>

            <div class="space-y-3">
                <a href="{{ home_url('forgot-password') }}" class="btn-primary w-full">
                    {{ __('frontend.auth_forgot_send_another') }}
                </a>

                <a href="{{ home_url('login') }}" class="link-underline inline-flex items-center gap-2 text-slate-600">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M19 12H5" />
                        <path d="m11 18-6-6 6-6" />
                    </svg>
                    {{ __('frontend.auth_back_to_login') }}
                </a>
            </div>
        </div>
    @else
        <h1 id="auth-heading" class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ __('frontend.auth_forgot_title') }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">{{ __('frontend.auth_forgot_subtitle') }}</p>

        <form method="POST" action="{{ home_url('forgot-password') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div>
                <label for="forgot-email" class="{{ $labelClass }}">{{ __('frontend.auth_email_label') }}</label>
                <input
                    id="forgot-email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    @class([$fieldClass, 'border-clay' => $errors->has('email')])
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="forgot-email-error" @endif
                >
                @error('email')
                    <p id="forgot-email-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full">
                {{ __('frontend.auth_forgot_submit') }}
            </button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-5 text-center">
            <a href="{{ home_url('login') }}" class="link-underline inline-flex items-center gap-2 text-slate-600">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m11 18-6-6 6-6" />
                </svg>
                {{ __('frontend.auth_back_to_login') }}
            </a>
        </p>
    @endif
@endsection
