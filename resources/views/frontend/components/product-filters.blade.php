@php
    $filters = $filters ?? [];
    $categories = $categories ?? [];
    $brands = $brands ?? [];
    $field = 'w-full min-w-0 border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-ink focus:outline-none';
    $label = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500';
    $fieldWrap = 'flex-[1_1_11rem]';
    $active = collect(['q', 'brand', 'min_price', 'max_price', 'sale', 'in_stock'])->contains(fn ($key) => ($filters[$key] ?? '') !== '');
@endphp
<div x-data="{ open: {{ $active ? 'true' : 'false' }} }" class="mb-10">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <button type="button" class="inline-flex min-h-6 items-center gap-2 text-sm font-semibold" @click="open = !open" :aria-expanded="open.toString()" aria-controls="product-filters-panel">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4" /></svg>
            {{ __('frontend.filter_products') }}
        </button>
        <p class="text-sm text-slate-500">{{ trans_choice('frontend.products_found', $total, ['count' => $total]) }}</p>
        <form action="{{ $sortAction }}" method="GET" class="flex items-center gap-2">
            <label for="sort-select" class="text-xs uppercase tracking-wider text-slate-500">{{ __('frontend.sort_by') }}</label>
            @foreach (['q', 'category', 'brand', 'min_price', 'max_price', 'sale', 'in_stock'] as $key)
                @if (($filters[$key] ?? '') !== '')
                    <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                @endif
            @endforeach
            <select id="sort-select" name="sort" onchange="this.form.submit()" class="border-0 border-b border-slate-300 bg-transparent py-1 text-sm">
                @foreach ($sorts ?? [] as $key => $sortLabel)
                    <option value="{{ $key }}" @selected(($filters['sort'] ?? 'newest') === $key)>{{ $sortLabel }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="link-underline">{{ __('frontend.apply') }}</button></noscript>
        </form>
    </div>

    <form id="product-filters-panel" x-show="open" x-cloak action="{{ home_url('collections/all') }}" method="GET" class="flex flex-wrap items-end gap-4 border-b border-slate-200 py-6">
        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'newest' }}">
        <div class="{{ $fieldWrap }}">
            <label for="filter-q" class="{{ $label }}">{{ __('frontend.search') }}</label>
            <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="{{ $field }}">
        </div>
        <div class="{{ $fieldWrap }}">
            <label for="filter-category" class="{{ $label }}">{{ __('frontend.category') }}</label>
            <select id="filter-category" name="category" class="{{ $field }}">
                <option value="">{{ __('frontend.all_categories') }}</option>
                @foreach ($categories as $item)
                    <option value="{{ $item['slug'] }}" @selected(($filters['category'] ?? '') === $item['slug'])>{{ $item['name'] }} ({{ $item['products_count'] }})</option>
                @endforeach
            </select>
        </div>
        @if ($brands !== [])
            <div class="{{ $fieldWrap }}">
                <label for="filter-brand" class="{{ $label }}">{{ __('frontend.brand') }}</label>
                <select id="filter-brand" name="brand" class="{{ $field }}">
                    <option value="">{{ __('frontend.all_brands') }}</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand }}" @selected(($filters['brand'] ?? '') === $brand)>{{ $brand }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <fieldset class="min-w-0 flex-[2_1_16rem]">
            <legend class="{{ $label }}">{{ __('frontend.price_range') }}</legend>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ __('frontend.min_price_placeholder') }}" aria-label="{{ __('frontend.min_price') }}" class="{{ $field }}">
                <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ __('frontend.max_price_placeholder') }}" aria-label="{{ __('frontend.max_price') }}" class="{{ $field }}">
            </div>
        </fieldset>
        <div class="flex basis-full flex-wrap items-center gap-5">
            <label class="flex min-h-6 items-center gap-2 text-sm"><input type="checkbox" name="sale" value="1" @checked(($filters['sale'] ?? '') === '1') class="accent-brand"> {{ __('frontend.on_sale_filter') }}</label>
            <label class="flex min-h-6 items-center gap-2 text-sm"><input type="checkbox" name="in_stock" value="1" @checked(($filters['in_stock'] ?? '') === '1') class="accent-brand"> {{ __('frontend.in_stock_filter') }}</label>
            <button type="submit" class="btn-primary ml-auto">{{ __('frontend.apply') }}</button>
            <a href="{{ $baseUrl }}" class="link-underline">{{ __('frontend.clear_filters') }}</a>
        </div>
    </form>
</div>
