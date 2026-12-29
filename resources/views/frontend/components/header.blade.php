@php
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $secondaryNav = $secondaryNav ?? [];
    $cartCount = (int) ($cart['count'] ?? 0);
    $announcement = \App\Support\StoreContent::text('announcement');
    $navLink = 'inline-block py-4 text-sm font-medium tracking-wide text-slate-700 transition-colors hover:text-clay';
    $mobileLink = 'block border-b border-slate-100 py-3 text-base text-slate-800';
@endphp
<div x-data="{ menu: false }" @keydown.escape.window="menu = false" class="contents">
    <div class="bg-brand text-white">
        <div class="container-page flex min-h-9 items-center justify-between gap-4 py-1.5 text-xs">
            <p class="min-w-0 flex-1 tracking-wide">{{ $announcement }}</p>
            <div class="flex shrink-0 items-center gap-5">
                @if (count($secondaryNav) > 0)
                    <nav class="hidden items-center gap-5 lg:flex" aria-label="{{ $messages['nav_secondary'] }}">
                        @foreach ($secondaryNav as $item)
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => 'opacity-80 hover:opacity-100'])
                        @endforeach
                    </nav>
                @endif
                @include('frontend.components.language-switcher')
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-paper/95 backdrop-blur">
        <div class="container-page grid grid-cols-[1fr_auto_1fr] items-center gap-3 pt-4 pb-3 lg:pb-1">
            <div class="flex items-center gap-4">
                <button type="button" class="-ml-2 p-2 lg:hidden" @click="menu = true" :aria-expanded="menu.toString()" aria-controls="mobile-menu" aria-label="{{ $messages['toggle_menu'] }}">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 7h18M3 12h18M3 17h12" /></svg>
                </button>
                <form action="{{ home_url('search') }}" method="get" role="search" class="hidden w-full max-w-60 items-center gap-2 border-b border-slate-300 focus-within:border-ink lg:flex">
                    <label for="header-search" class="sr-only">{{ $messages['search'] }}</label>
                    <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input id="header-search" type="search" name="q" value="{{ request()->query('q', '') }}" placeholder="{{ $messages['search_placeholder'] }}" class="w-full bg-transparent py-2 text-sm focus:outline-none">
                </form>
            </div>

            <a href="{{ home_url() }}" class="flex items-center justify-center gap-2.5">
                @if ($siteLogo)
                    <img src="{{ $siteLogo }}" alt="" class="h-9 w-auto">
                @endif
                <span class="font-serif text-xl tracking-wide text-ink sm:text-2xl">{{ $siteName }}</span>
            </a>

            <div class="flex items-center justify-end gap-2 sm:gap-5">
                <a href="{{ home_url('search') }}" class="p-2 lg:hidden" aria-label="{{ $messages['search'] }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                </a>
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="hidden text-sm font-medium hover:text-clay sm:inline">{{ $messages['login'] }}</a>
                @endif
                <button type="button" @click="$dispatch('open-cart')" class="inline-flex items-center gap-2 text-sm font-medium hover:text-clay" aria-label="{{ $messages['cart_title'] }} ({{ str_replace(':count', (string) $cartCount, $messages['cart_count']) }})">
                    <span class="hidden sm:inline">{{ $messages['cart'] }}</span>
                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full border border-ink px-2 text-xs">{{ $cartCount }}</span>
                </button>
            </div>
        </div>

        <nav class="container-page hidden flex-wrap items-center justify-center gap-x-9 lg:flex" aria-label="{{ $messages['nav_primary'] }}">
            @foreach ($navMenu as $item)
                @if (! empty($item['children']))
                    <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true" @focusout="if (! $el.contains($event.relatedTarget)) open = false" @keydown.escape="open = false">
                        @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                        <span class="text-[10px] text-slate-400" aria-hidden="true">&#9662;</span>
                        <div x-show="open" x-cloak class="absolute left-1/2 top-full z-50 min-w-56 -translate-x-1/2 border border-slate-200 bg-white px-6 py-4 shadow-lg">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => 'block whitespace-nowrap py-1.5 text-sm text-slate-600 hover:text-clay'])
                        </div>
                    </div>
                @else
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                @endif
            @endforeach
        </nav>
    </header>

    <div id="mobile-menu" x-show="menu" x-cloak class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="{{ $messages['menu'] }}">
        <div class="absolute inset-0 bg-ink/40" @click="menu = false" aria-hidden="true"></div>
        <div class="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col overflow-y-auto bg-paper px-6 py-5">
            <div class="flex items-center justify-between">
                <span class="font-serif text-xl">{{ $messages['menu'] }}</span>
                <button type="button" class="p-2 text-2xl leading-none" @click="menu = false" aria-label="{{ $messages['close'] }}">&times;</button>
            </div>
            <form action="{{ home_url('search') }}" method="get" role="search" class="mt-4">
                <label for="mobile-search" class="sr-only">{{ $messages['search'] }}</label>
                <input id="mobile-search" type="search" name="q" placeholder="{{ $messages['search_placeholder'] }}" class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </form>
            <nav class="mt-3" aria-label="{{ $messages['menu'] }}">
                @forelse ($navMenu as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => $mobileLink])
                    @if (! empty($item['children']))
                        <div class="pl-4">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $mobileLink])
                        </div>
                    @endif
                @empty
                    <p class="py-3 text-sm text-slate-500">{{ $messages['no_menu_items'] }}</p>
                @endforelse
                @foreach ($secondaryNav as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => 'block py-2 text-sm text-slate-500'])
                @endforeach
            </nav>
        </div>
    </div>
</div>
