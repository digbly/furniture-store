@php
    $languages = setting('multiple_language', 'none') === 'prefix'
        ? \Digbly\Core\Models\Language::languages()
        : collect();
    $segments = request()->segments();

    if ($segments !== [] && $languages->has($segments[0])) {
        array_shift($segments);
    }

    $path = implode('/', $segments);
    $query = request()->getQueryString();
@endphp
@if ($languages->count() > 1)
    <nav class="flex items-center gap-2" aria-label="{{ __('frontend.language') }}">
        @foreach ($languages as $code => $language)
            <a
                href="{{ home_url($path, $code).($query ? '?'.$query : '') }}"
                hreflang="{{ $code }}"
                lang="{{ $code }}"
                title="{{ $language->name }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                class="text-xs uppercase tracking-widest {{ app()->getLocale() === $code ? 'font-bold underline underline-offset-4' : 'opacity-70 hover:opacity-100' }}"
            >{{ $code }}</a>
        @endforeach
    </nav>
@endif
