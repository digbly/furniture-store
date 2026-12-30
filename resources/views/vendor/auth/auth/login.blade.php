@extends('auth::layouts.auth')

@section('title', __('frontend.auth_login_title'))

@section('auth_content')
    @php
        $fieldClass = 'w-full border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600';
        $rememberValue = old('remember', true);
        $rememberChecked = is_bool($rememberValue) ? $rememberValue : ! in_array((string) $rememberValue, ['0', ''], true);
    @endphp

    <h1 id="auth-heading" class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ __('frontend.auth_login_title') }}</h1>
    <p class="mt-3 text-sm leading-6 text-slate-600">{{ __('frontend.auth_login_subtitle') }}</p>

    <form
        method="POST"
        action="{{ home_url('login') }}"
        class="mt-6 space-y-5"
        x-data="{ showPassword: false }"
        novalidate
    >
        @csrf

        <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? '') }}">

        <div>
            <label for="login-email" class="{{ $labelClass }}">{{ __('frontend.auth_email_label') }}</label>
            <input
                id="login-email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                @class([$fieldClass, 'border-clay' => $errors->has('email')])
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-email-error" @endif
            >
            @error('email')
                <p id="login-email-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="login-password" class="{{ $labelClass }}">{{ __('frontend.auth_password_label') }}</label>
            <div class="relative">
                <input
                    id="login-password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    x-bind:type="showPassword ? 'text' : 'password'"
                    @class([$fieldClass, 'pr-24' => true, 'border-clay' => $errors->has('password')])
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-password-error" @endif
                >
                <button
                    type="button"
                    @click="showPassword = ! showPassword"
                    :aria-label="showPassword ? '{{ __('frontend.auth_hide_password') }}' : '{{ __('frontend.auth_show_password') }}'"
                    :aria-pressed="showPassword.toString()"
                    aria-controls="login-password"
                    class="absolute right-3 top-1/2 inline-flex min-h-6 -translate-y-1/2 items-center text-xs font-semibold uppercase tracking-wide text-clay hover:underline"
                >
                    <span x-show="! showPassword">{{ __('frontend.auth_show_password') }}</span>
                    <span x-show="showPassword" x-cloak>{{ __('frontend.auth_hide_password') }}</span>
                </button>
            </div>
            @error('password')
                <p id="login-password-error" class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="login-remember" class="flex min-h-6 cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                <input type="hidden" name="remember" value="0">
                <input
                    id="login-remember"
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked($rememberChecked)
                    class="h-4 w-4 border-slate-300 accent-clay"
                >
                {{ __('frontend.auth_remember_me') }}
            </label>

            <a href="{{ home_url('forgot-password') }}" class="inline-flex min-h-6 items-center text-xs font-semibold text-clay hover:underline">
                {{ __('frontend.auth_forgot_password') }}
            </a>
        </div>

        @do_action('auth.login.form')

        <button type="submit" class="btn-primary w-full">
            {{ __('frontend.auth_login_submit') }}
        </button>
    </form>

    @if (! empty($providers))
        <div class="mt-6">
            <p class="mb-3 text-center text-xs uppercase tracking-wide text-slate-500">
                {{ __('frontend.auth_or_continue_with') }}
            </p>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($providers as $provider)
                    @php
                        $socialUrl = home_url('auth/social/'.rawurlencode($provider['value']).'/redirect');

                        if (! empty($redirect)) {
                            $socialUrl .= '?'.http_build_query(['redirect' => $redirect]);
                        }
                    @endphp

                    <a
                        href="{{ $socialUrl }}"
                        class="inline-flex justify-center border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:border-clay hover:text-clay"
                    >
                        {{ $provider['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
        {{ __('frontend.auth_no_account') }}
        <a href="{{ home_url('register') }}" class="inline-flex min-h-6 items-center font-semibold text-clay hover:underline">
            {{ __('frontend.auth_create_account') }}
        </a>
    </p>
@endsection
