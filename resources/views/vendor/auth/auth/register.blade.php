@extends('auth::layouts.auth')

@section('title', __('frontend.auth_register_title'))

@section('auth_content')
    @php
        $fieldClass = 'w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600';
    @endphp

    <h1 id="auth-heading" class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ __('frontend.auth_register_title') }}</h1>
    <p class="mt-3 text-sm leading-6 text-slate-600">{{ __('frontend.auth_register_subtitle') }}</p>

    <form
        method="POST"
        action="{{ home_url('register') }}"
        class="mt-6 space-y-5"
        x-data="{ showPassword: false }"
        novalidate
    >
        @csrf

        <div>
            <label for="register-name" class="{{ $labelClass }}">{{ __('frontend.auth_full_name_label') }}</label>
            <input
                id="register-name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                autocomplete="name"
                required
                @class([$fieldClass, 'border-clay' => $errors->has('name')])
                @if ($errors->has('name')) aria-invalid="true" aria-describedby="register-name-error" @endif
            >
            @error('name')
                <p id="register-name-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-email" class="{{ $labelClass }}">{{ __('frontend.auth_email_label') }}</label>
            <input
                id="register-email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                @class([$fieldClass, 'border-clay' => $errors->has('email')])
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="register-email-error" @endif
            >
            @error('email')
                <p id="register-email-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-password" class="{{ $labelClass }}">{{ __('frontend.auth_password_label') }}</label>
            <div class="relative">
                <input
                    id="register-password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    required
                    minlength="8"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    @class([$fieldClass, 'pr-24' => true, 'border-clay' => $errors->has('password')])
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="register-password-error" @endif
                >
                <button
                    type="button"
                    @click="showPassword = ! showPassword"
                    :aria-label="showPassword ? '{{ __('frontend.auth_hide_password') }}' : '{{ __('frontend.auth_show_password') }}'"
                    :aria-pressed="showPassword.toString()"
                    aria-controls="register-password"
                    class="absolute right-3 top-1/2 inline-flex min-h-6 -translate-y-1/2 items-center text-xs font-semibold uppercase tracking-wide text-clay hover:underline"
                >
                    <span x-show="! showPassword">{{ __('frontend.auth_show_password') }}</span>
                    <span x-show="showPassword" x-cloak>{{ __('frontend.auth_hide_password') }}</span>
                </button>
            </div>
            @if ($errors->has('password'))
                <p id="register-password-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $errors->first('password') }}</p>
            @else
                <p class="mt-1 text-xs text-slate-500">{{ __('frontend.auth_password_hint') }}</p>
            @endif
        </div>

        <div>
            <label for="register-password-confirmation" class="{{ $labelClass }}">{{ __('frontend.auth_confirm_password_label') }}</label>
            <input
                id="register-password-confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                required
                x-bind:type="showPassword ? 'text' : 'password'"
                class="{{ $fieldClass }}"
            >
        </div>

        @do_action('auth.register.form')

        <button type="submit" class="btn-primary w-full">
            {{ __('frontend.auth_register_submit') }}
        </button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
        {{ __('frontend.auth_have_account') }}
        <a href="{{ home_url('login') }}" class="font-semibold text-clay hover:underline">
            {{ __('frontend.auth_login_title') }}
        </a>
    </p>
@endsection
