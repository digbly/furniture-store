@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $paymentNames = $paymentNames ?? [];
    $hotline = (string) theme_setting('hotline');
    $email = (string) theme_setting('email');
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $socials = array_filter([
        'Facebook' => [(string) theme_setting('social_facebook'), 'f'],
        'Instagram' => [(string) theme_setting('social_instagram'), 'ig'],
        'Pinterest' => [(string) theme_setting('social_pinterest'), 'p'],
        'YouTube' => [(string) theme_setting('social_youtube'), 'yt'],
    ], fn (array $social) => $social[0] !== '');
    $columns = [
        'footer_customer_support' => $footerSupportNav ?? [],
        'footer_policies' => $footerPolicyNav ?? [],
    ];
    $heading = 'text-sm font-bold uppercase text-white';
@endphp
<footer class="bg-night text-sm text-slate-300">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <h2 class="{{ $heading }}">{{ $messages['footer_about'] }}</h2>
            <p class="mt-5 leading-7">{{ $text('footer_about') }}</p>
        </div>

        <div>
            <h2 class="{{ $heading }}">{{ $text('visit_title') }}</h2>
            <address class="mt-5 space-y-3 not-italic">
                <p>{{ $text('address') }}</p>
                <p>{{ $text('showroom_hours') }}</p>
                @if ($hotline !== '')
                    <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="inline-flex min-h-6 items-center hover:text-clay">{{ $hotline }}</a></p>
                @endif
                @if ($email !== '')
                    <p><a href="mailto:{{ $email }}" class="inline-flex min-h-6 items-center hover:text-clay">{{ $email }}</a></p>
                @endif
            </address>
            @if ($socials !== [])
                <ul class="mt-5 flex gap-3" aria-label="{{ $messages['follow_us'] }}">
                    @foreach ($socials as $label => [$url, $short])
                        <li><a href="{{ $url }}" target="_blank" rel="noreferrer" aria-label="{{ $label }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-teal font-bold text-white hover:bg-clay">{{ $short }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <h2 class="{{ $heading }}">{{ $messages['latest_posts'] }}</h2>
            <ul class="mt-5 space-y-4">
                @foreach ($footerPosts ?? [] as $post)
                    <li class="flex gap-3">
                        @if ($post['thumbnail'])
                            <img src="{{ $post['thumbnail'] }}" alt="" loading="lazy" width="64" height="48" class="h-12 w-16 shrink-0 object-cover">
                        @endif
                        <div class="min-w-0">
                            <a href="{{ $post['url'] }}" class="line-clamp-2 min-h-6 leading-5 hover:text-clay">{{ $post['title'] }}</a>
                            <time class="text-xs text-slate-300" datetime="{{ $post['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($post['created_at'])->locale(app()->getLocale())->isoFormat('L') }}</time>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="space-y-8">
            @foreach ($columns as $title => $items)
                <div>
                    <h2 class="{{ $heading }}">{{ $messages[$title] }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($items as $item)
                            <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => 'inline-flex min-h-6 items-center hover:text-clay'])</li>
                        @empty
                            <li class="text-slate-300">{{ $messages['no_menu_items'] }}</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white text-slate-600">
        <div class="container-page flex flex-col items-center gap-2 py-4 text-center text-xs">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ $text('footer_note') }}</p>
            @if ($paymentNames !== [])
                <p>{{ $messages['payment_methods'] }}: {{ implode(' · ', $paymentNames) }}</p>
            @endif
        </div>
    </div>
</footer>
