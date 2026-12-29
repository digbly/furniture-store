@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $columns = [
        'footer_customer_support' => $footerSupportNav ?? [],
        'footer_policies' => $footerPolicyNav ?? [],
    ];
    $paymentNames = $paymentNames ?? [];
    $hotline = (string) theme_setting('hotline');
    $email = (string) theme_setting('email');
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $socials = array_filter([
        'Facebook' => (string) theme_setting('social_facebook'),
        'Instagram' => (string) theme_setting('social_instagram'),
        'Pinterest' => (string) theme_setting('social_pinterest'),
        'YouTube' => (string) theme_setting('social_youtube'),
    ]);
@endphp
<footer class="mt-16 border-t border-slate-200 bg-sand">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.4fr]">
        <div>
            <p class="font-serif text-2xl">{{ $siteName }}</p>
            <p class="mt-4 max-w-sm text-sm leading-7 text-slate-600">{{ $text('footer_about') }}</p>
            @if ($socials !== [])
                <ul class="mt-5 flex flex-wrap gap-4" aria-label="{{ $messages['follow_us'] }}">
                    @foreach ($socials as $label => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noreferrer" class="link-underline">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        @foreach ($columns as $heading => $items)
            <div>
                <h2 class="text-base">{{ $messages[$heading] }}</h2>
                <ul class="mt-4 space-y-3">
                    @forelse ($items as $item)
                        <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => 'text-sm text-slate-600 hover:text-clay'])</li>
                    @empty
                        <li class="text-sm text-slate-500">{{ $messages['no_menu_items'] }}</li>
                    @endforelse
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="text-base">{{ $text('visit_title') }}</h2>
            <p class="mt-4 text-sm leading-7 text-slate-600">{{ $text('visit_text') }}</p>
            <address class="mt-3 space-y-1.5 text-sm not-italic text-slate-700">
                <p>{{ $text('address') }}</p>
                <p>{{ $text('showroom_hours') }}</p>
                @if ($hotline !== '')
                    <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="hover:text-clay">{{ $hotline }}</a></p>
                @endif
                @if ($email !== '')
                    <p><a href="mailto:{{ $email }}" class="hover:text-clay">{{ $email }}</a></p>
                @endif
            </address>
        </div>
    </div>

    <div class="border-t border-slate-300">
        <div class="container-page flex flex-col gap-3 py-5 text-xs text-slate-600 md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ $text('footer_note') }}</p>
            @if ($paymentNames !== [])
                <p>{{ $messages['payment_methods'] }}: {{ implode(' · ', $paymentNames) }}</p>
            @endif
        </div>
    </div>
</footer>
