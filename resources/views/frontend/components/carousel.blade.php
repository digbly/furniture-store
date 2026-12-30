{{-- Scroll-snap carousel. Expects $items, $partial, $key and optionally $itemClass. --}}
<div class="relative" x-data="{ move(direction) { this.$refs.track.scrollBy({ left: direction * this.$refs.track.clientWidth, behavior: 'smooth' }) } }">
    <div x-ref="track" tabindex="0" role="region" aria-label="{{ $label ?? __('frontend.products') }}" class="scrollbar-none -mx-3 snap-x snap-mandatory overflow-x-auto">
        <ul role="list" class="flex">
            @foreach ($items as $item)
                <li class="shrink-0 snap-start px-3 {{ $itemClass ?? 'w-1/2 md:w-1/3 lg:w-1/4' }}">
                    @include($partial, [$key => $item])
                </li>
            @endforeach
        </ul>
    </div>
    <button type="button" @click="move(-1)" class="absolute -left-2 top-[38%] hidden h-10 w-10 items-center justify-center text-4xl font-light leading-none hover:text-clay sm:flex xl:-left-12" aria-label="{{ __('frontend.previous') }}">&lsaquo;</button>
    <button type="button" @click="move(1)" class="absolute -right-2 top-[38%] hidden h-10 w-10 items-center justify-center text-4xl font-light leading-none hover:text-clay sm:flex xl:-right-12" aria-label="{{ __('frontend.next') }}">&rsaquo;</button>
</div>
