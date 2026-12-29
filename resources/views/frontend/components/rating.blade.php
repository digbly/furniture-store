@php
    $messages = $messages ?? trans('frontend');
    $rating = (float) ($rating ?? 0);
    $count = (int) ($count ?? 0);
    $showCount = $showCount ?? false;
    $starClass = $starClass ?? 'h-3.5 w-3.5';
    $rounded = (int) round(max(0, min(5, $rating)));
    $label = ($messages['rating'] ?? 'Rating').': '.number_format($rating, 1).'/5';
@endphp
<span class="inline-flex items-center gap-1.5" role="img" aria-label="{{ $label }}">
    <span class="inline-flex items-center gap-0.5 text-clay" aria-hidden="true">
        @for ($star = 1; $star <= 5; $star++)
            @if ($star <= $rounded)
                <svg class="{{ $starClass }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10 1.6l2.47 5.01 5.53.8-4 3.9.94 5.51L10 14.22 5.06 16.82 6 11.31l-4-3.9 5.53-.8L10 1.6z"/>
                </svg>
            @else
                <svg class="{{ $starClass }} text-slate-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10 1.6l2.47 5.01 5.53.8-4 3.9.94 5.51L10 14.22 5.06 16.82 6 11.31l-4-3.9 5.53-.8L10 1.6z"/>
                </svg>
            @endif
        @endfor
    </span>
    @if ($showCount)
        <span class="text-xs text-slate-500">({{ $count }})</span>
    @endif
</span>
