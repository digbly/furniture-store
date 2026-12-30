<nav aria-label="{{ __('frontend.breadcrumb') }}" class="border-b border-slate-200">
    <ol class="container-page flex flex-wrap items-center gap-3 py-3.5 text-xs">
        <li><a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-clay">{{ __('frontend.home') }}</a></li>
        @foreach ($crumbs ?? [] as $label => $url)
            <li aria-hidden="true" class="text-slate-400">&rsaquo;</li>
            <li><a href="{{ $url }}" class="inline-flex min-h-6 items-center hover:text-clay">{{ $label }}</a></li>
        @endforeach
        <li aria-hidden="true" class="text-slate-400">&rsaquo;</li>
        <li aria-current="page" class="min-w-0 truncate font-bold">{{ $title }}</li>
    </ol>
</nav>
