<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h2 class="text-2xl text-ink sm:text-4xl">{{ $title }}</h2>
        @if (! empty($subtitle))
            <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if (! empty($viewAllUrl))
        <a href="{{ $viewAllUrl }}" class="link-underline">{{ $viewAllLabel ?? __('frontend.view_all') }}</a>
    @endif
</div>
