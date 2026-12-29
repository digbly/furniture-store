@php
    $crumbs = $crumbs ?? [];
@endphp
<header class="mb-10 border-b border-slate-200 pb-8 text-center">
    <nav aria-label="{{ __('frontend.breadcrumb') }}" class="mb-4 text-xs text-slate-500">
        <ol class="flex flex-wrap items-center justify-center gap-2">
            <li><a href="{{ home_url() }}" class="hover:text-clay">{{ __('frontend.home') }}</a></li>
            @foreach ($crumbs as $label => $url)
                <li aria-hidden="true">/</li>
                <li><a href="{{ $url }}" class="hover:text-clay">{{ $label }}</a></li>
            @endforeach
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-slate-800">{{ $title }}</li>
        </ol>
    </nav>
    <h1 class="text-3xl text-ink sm:text-5xl">{{ $title }}</h1>
    @if (! empty($subtitle))
        <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $subtitle }}</p>
    @endif
</header>
