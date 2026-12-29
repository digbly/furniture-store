{{-- Language tabs. A tab with an empty name is ignored by the server. --}}
@php
    $byLocale = old('translations')
        ? collect(old('translations'))->keyBy('locale')
        : $model->translations->keyBy('locale')->map->toArray();
@endphp

<div x-data="{ locale: @js($locales[0]) }" class="space-y-5">
    @if (count($locales) > 1)
        <div class="flex w-fit gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1 dark:border-white/[0.06] dark:bg-white/[0.04]">
            @foreach ($locales as $code)
                <button
                    type="button"
                    x-on:click="locale = @js($code)"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-medium uppercase transition-colors"
                    :class="locale === @js($code) ? 'bg-white text-indigo-600 shadow-sm dark:bg-[#0F1626] dark:text-indigo-400' : 'text-slate-500 dark:text-slate-400'"
                >{{ $code }}</button>
            @endforeach
        </div>
    @endif

    @foreach ($locales as $index => $code)
        @php $row = $byLocale->get($code, []); @endphp
        <div data-locale-panel="{{ $code }}" x-show="locale === @js($code)" @if ($index > 0) x-cloak @endif class="space-y-5">
            <input type="hidden" name="translations[{{ $index }}][locale]" value="{{ $code }}">

            <x-ui.input name="translations[{{ $index }}][name]" :label="__('ecommerce.fields.name')" :value="$row['name'] ?? ''" data-slug-source />
            <x-ui.input name="translations[{{ $index }}][slug]" :label="__('ecommerce.fields.slug')" :value="$row['slug'] ?? ''" maxlength="190" data-slug-target />

            @include('ecommerce::partials.textarea', [
                'name' => "translations[$index][description]",
                'label' => __('ecommerce.fields.description'),
                'value' => $row['description'] ?? '',
            ])

            @if (! empty($withSeo))
                <x-ui.input name="translations[{{ $index }}][meta_title]" :label="__('ecommerce.products.meta_title')" :value="$row['meta_title'] ?? ''" maxlength="255" />
                @include('ecommerce::partials.textarea', [
                    'name' => "translations[$index][meta_description]",
                    'label' => __('ecommerce.products.meta_description'),
                    'value' => $row['meta_description'] ?? '',
                ])
            @endif

            @if (! empty($withContent))
                <div>
                    <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.fields.content') }}</p>
                    <x-ui.rich-text-editor name="translations[{{ $index }}][content]" :value="$row['content'] ?? ''" media />
                </div>
            @endif
        </div>
    @endforeach
</div>
