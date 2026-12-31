@php
    $languages = setting('multiple_language', 'none') === 'prefix'
        ? \Digbly\Core\Models\Language::languages()
        : collect();
    $resolver = app(\App\Support\LocalizedUrlResolver::class);
@endphp
@if ($languages->count() > 1)
    <nav class="flex items-center gap-1" aria-label="{{ __('frontend.language') }}">
        @foreach ($languages as $code => $language)
            <a
                href="{{ $resolver->switchUrl(request(), $code) }}"
                hreflang="{{ $code }}"
                lang="{{ $code }}"
                title="{{ $language->name }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                class="inline-flex h-7 min-w-7 items-center justify-center px-1 text-xs uppercase tracking-widest {{ app()->getLocale() === $code ? 'font-bold underline underline-offset-4' : 'opacity-70 hover:opacity-100' }}"
            >{{ $code }}</a>
        @endforeach
    </nav>
@endif
