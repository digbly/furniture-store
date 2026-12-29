<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $code }} · {{ __('frontend.error_'.$code.'_title') }}</title>
        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite(['resources/js/frontend.js'])
        @endif
    </head>
    <body class="flex min-h-screen items-center justify-center bg-paper px-6 text-center font-sans text-ink">
        <main>
            <p class="font-serif text-7xl text-clay">{{ $code }}</p>
            <h1 class="mt-4 text-3xl">{{ __('frontend.error_'.$code.'_title') }}</h1>
            <p class="mx-auto mt-3 max-w-md text-slate-500">{{ __('frontend.error_'.$code.'_text') }}</p>
            <a href="{{ url('/') }}" class="btn-primary mt-8">{{ __('frontend.back_home') }}</a>
        </main>
    </body>
</html>
