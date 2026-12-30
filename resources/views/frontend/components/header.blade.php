@php
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $secondaryNav = $secondaryNav ?? [];
    $cartCount = (int) ($cart['count'] ?? 0);
    $announcement = trim((string) theme_setting('announcement'));
    $navLink = 'inline-block py-6 text-xs font-bold uppercase tracking-wide text-white transition-colors hover:text-clay';
    $dropLink = 'block whitespace-nowrap py-2 text-sm text-slate-700 hover:text-clay';
    $mobileLink = 'block border-b border-white/10 py-3 text-sm font-bold uppercase text-white';
@endphp
<div x-data="{ menu: false, search: false }" @keydown.escape.window="menu = false; search = false" class="contents">
    @if ($announcement !== '' || $secondaryNav !== [])
        <div class="bg-night text-xs text-white">
            <div class="container-page flex flex-wrap items-center justify-center gap-x-6 py-1.5 md:justify-between">
                <p>{{ $announcement }}</p>
                @if ($secondaryNav !== [])
                    <nav class="hidden gap-5 md:flex" aria-label="{{ $messages['nav_secondary'] }}">
                        @foreach ($secondaryNav as $item)
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => 'hover:text-clay'])
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 bg-brand text-white">
        <div class="container-page flex min-h-[4.25rem] items-center justify-between gap-4">
            <a href="{{ home_url() }}" class="flex shrink-0 items-center gap-2">
                @if ($siteLogo)
                    <img src="{{ $siteLogo }}" alt="" class="h-9 w-auto">
                @endif
                <span class="text-xl font-bold tracking-tight sm:text-2xl">{{ $siteName }}</span>
            </a>

            <div class="flex items-center gap-1.5 sm:gap-3">
                <nav class="mr-4 hidden items-center gap-8 lg:flex" aria-label="{{ $messages['nav_primary'] }}">
                    @foreach ($navMenu as $item)
                        @if (! empty($item['children']))
                            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true" @focusout="if (! $el.contains($event.relatedTarget)) open = false" @keydown.escape="open = false">
                                @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                                <span class="text-[10px]" aria-hidden="true">&#9662;</span>
                                <div x-show="open" x-cloak class="absolute left-0 top-full z-50 min-w-56 border-t-2 border-clay bg-white px-5 py-3 shadow-xl">
                                    @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropLink])
                                </div>
                            </div>
                        @else
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                        @endif
                    @endforeach
                </nav>

                @include('frontend.components.language-switcher')

                @if (Route::has('login'))
                    <a href="{{ home_url('login') }}" class="inline-flex h-7 w-7 items-center justify-center hover:text-clay sm:h-9 sm:w-9" aria-label="{{ $messages['login'] }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-5 0-9 2.700-9 6v2h18v-2c0-3.300-4-6-9-6Z" /></svg>
                    </a>
                @endif
                <button type="button" @click="$dispatch('open-cart', { trigger: $el })" class="relative inline-flex h-7 w-7 items-center justify-center hover:text-clay sm:h-9 sm:w-9" aria-label="{{ $messages['cart_title'] }} ({{ $cartCount }})">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="20" r="1.500" /><circle cx="18" cy="20" r="1.500" /><path d="M2 3h3l2.500 12h11.500l2-8H6" /></svg>
                    <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-clay px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                </button>
                <button type="button" class="inline-flex h-7 w-7 items-center justify-center hover:text-clay sm:h-9 sm:w-9" @click="search = ! search; if (search) $nextTick(() => $refs.query.focus())" :aria-expanded="search.toString()" aria-controls="header-search-panel" aria-label="{{ $messages['search'] }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.500-3.500" /></svg>
                </button>
                <button type="button" class="inline-flex h-7 w-7 items-center justify-center lg:hidden" @click="menu = ! menu" :aria-expanded="menu.toString()" aria-controls="mobile-menu" aria-label="{{ $messages['toggle_menu'] }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                </button>
            </div>
        </div>

        <div id="header-search-panel" x-show="search" x-cloak class="border-t border-white/10">
            <form action="{{ home_url('search') }}" method="get" role="search" class="container-page flex gap-2 py-3">
                <label for="header-search" class="sr-only">{{ $messages['search'] }}</label>
                <input x-ref="query" id="header-search" type="search" name="q" value="{{ request()->query('q', '') }}" placeholder="{{ $messages['search_placeholder'] }}" class="min-w-0 flex-1 bg-white px-4 py-2.5 text-sm text-ink">
                <button type="submit" class="bg-clay px-6 text-xs font-bold uppercase">{{ $messages['search'] }}</button>
            </form>
        </div>

        <div id="mobile-menu" x-show="menu" x-cloak class="max-h-[75vh] overflow-y-auto border-t border-white/10 lg:hidden">
            <nav class="container-page py-2" aria-label="{{ $messages['menu'] }}">
                @forelse ($navMenu as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => $mobileLink])
                    @if (! empty($item['children']))
                        <div class="pl-4">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $mobileLink])
                        </div>
                    @endif
                @empty
                    <p class="py-3 text-sm">{{ $messages['no_menu_items'] }}</p>
                @endforelse
                @foreach ($secondaryNav as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => 'block py-2 text-sm text-white/70'])
                @endforeach
            </nav>
        </div>
    </header>
</div>
