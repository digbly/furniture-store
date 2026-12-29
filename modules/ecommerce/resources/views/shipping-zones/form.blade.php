@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $baseCurrency = \Modules\Ecommerce\Support\Currency::base();
        $money = fn (?int $cents) => \Modules\Ecommerce\Support\Money::toDecimal($cents, $baseCurrency);
        $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white';

        $defaultRate = [
            'id' => '',
            'name' => '',
            'type' => \Modules\Ecommerce\Models\ShippingRate::TYPE_FLAT,
            'price' => \Modules\Ecommerce\Support\Money::toDecimal(0, $baseCurrency),
            'min_subtotal' => '',
            'max_subtotal' => '',
            'position' => 0,
            'is_active' => true,
        ];

        if (session()->hasOldInput()) {
            $rates = array_values((array) old('rates', []));
            $rates = array_map(function (array $rate) use ($defaultRate): array {
                return [
                    'id' => (string) ($rate['id'] ?? ''),
                    'name' => (string) ($rate['name'] ?? ''),
                    'type' => (string) ($rate['type'] ?? \Modules\Ecommerce\Models\ShippingRate::TYPE_FLAT),
                    'price' => (string) ($rate['price'] ?? ''),
                    'min_subtotal' => (string) ($rate['min_subtotal'] ?? ''),
                    'max_subtotal' => (string) ($rate['max_subtotal'] ?? ''),
                    'position' => (int) ($rate['position'] ?? 0),
                    'is_active' => (bool) ($rate['is_active'] ?? false),
                ];
            }, $rates);
        } else {
            $rates = $zone->exists
                ? $zone->rates->sortBy([['position', 'asc'], ['name', 'asc']])->map(fn ($rate) => [
                    'id' => $rate->id,
                    'name' => $rate->name,
                    'type' => $rate->type,
                    'price' => $money($rate->price),
                    'min_subtotal' => $money($rate->min_subtotal),
                    'max_subtotal' => $money($rate->max_subtotal),
                    'position' => $rate->position,
                    'is_active' => $rate->is_active,
                ])->values()->all()
                : [];
        }

        $listValue = function (mixed $old, ?array $saved): string {
            $value = $old ?? $saved;

            return is_array($value) ? implode(', ', $value) : (string) ($value ?? '');
        };

        $countriesValue = $listValue(old('countries'), $zone->countries);
        $regionsValue = $listValue(old('regions'), $zone->regions);
    @endphp

    <x-ui.card class="p-5">
        <form
            method="POST"
            action="{{ $zone->exists ? route('admin.ecommerce.shipping-zones.update', $zone) : route('admin.ecommerce.shipping-zones.store') }}"
            x-data="{ rates: @js($rates), blank: @js($defaultRate) }"
            class="space-y-5"
            autocomplete="off"
        >
            @csrf
            @if ($zone->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" :label="__('ecommerce.fields.name')" :value="$zone->name" />

                <x-ui.input
                    name="countries"
                    :label="__('ecommerce.shipping.countries')"
                    :value="$countriesValue"
                    :hint="__('ecommerce.shipping.countries_hint')"
                />

                <x-ui.input
                    name="regions"
                    :label="__('ecommerce.shipping.regions')"
                    :value="$regionsValue"
                    :hint="__('ecommerce.shipping.regions_hint')"
                />

                <x-ui.input name="position" type="number" min="0" :label="__('ecommerce.fields.position')" :value="$zone->position ?? 0" />
            </div>

            <x-ui.checkbox name="is_active" :label="__('ecommerce.fields.active')" :checked="session()->hasOldInput() ? (bool) old('is_active') : $zone->is_active" :use-old="false" />

            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('ecommerce.shipping.rates') }}</h2>
                    <x-ui.button type="button" variant="outline" icon="plus" x-on:click="rates.push({ ...blank })">{{ __('ecommerce.shipping.add_rate') }}</x-ui.button>
                </div>

                <template x-for="(rate, index) in rates" :key="rate.id || index">
                    <div class="rounded-xl border border-slate-200/70 p-4 dark:border-white/[0.08]">
                        <input type="hidden" :name="`rates[${index}][id]`" :value="rate.id">

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <x-ui.input name="rates[__INDEX__][name]" x-bind:name="`rates[${index}][name]`" :label="__('ecommerce.fields.name')" x-model="rate.name" />

                            <x-ui.select name="rates[__INDEX__][type]" x-bind:name="`rates[${index}][type]`" :label="__('ecommerce.fields.type')" x-model="rate.type">
                                @foreach ([\Modules\Ecommerce\Models\ShippingRate::TYPE_FLAT, \Modules\Ecommerce\Models\ShippingRate::TYPE_FREE, \Modules\Ecommerce\Models\ShippingRate::TYPE_PER_ITEM] as $type)
                                    <option value="{{ $type }}">{{ __('ecommerce.shipping.rate_type.'.$type) }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.input name="rates[__INDEX__][price]" x-bind:name="`rates[${index}][price]`" :label="__('ecommerce.fields.price')" x-model="rate.price" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />

                            <x-ui.input name="rates[__INDEX__][min_subtotal]" x-bind:name="`rates[${index}][min_subtotal]`" :label="__('ecommerce.fields.min_subtotal')" x-model="rate.min_subtotal" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />

                            <x-ui.input name="rates[__INDEX__][max_subtotal]" x-bind:name="`rates[${index}][max_subtotal]`" :label="__('ecommerce.shipping.max_subtotal')" x-model="rate.max_subtotal" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />

                            <x-ui.input name="rates[__INDEX__][position]" x-bind:name="`rates[${index}][position]`" type="number" min="0" :label="__('ecommerce.fields.position')" x-model="rate.position" />
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3">
                            <div>
                                <input type="hidden" x-bind:name="`rates[${index}][is_active]`" value="0">
                                <label class="flex cursor-pointer items-center gap-3 text-sm text-slate-700 dark:text-slate-200">
                                    <input type="checkbox" x-bind:name="`rates[${index}][is_active]`" value="1" x-model="rate.is_active" class="h-4.5 w-4.5 rounded-md border-slate-300 text-indigo-600 transition focus:ring-2 focus:ring-indigo-500/30 dark:border-white/15 dark:bg-slate-900">
                                    <span>{{ __('ecommerce.fields.active') }}</span>
                                </label>
                            </div>
                            <x-ui.button type="button" variant="ghost" icon="trash-2" x-on:click="rates.splice(index, 1)">{{ __('ecommerce.actions.delete') }}</x-ui.button>
                        </div>
                    </div>
                </template>

                <p x-show="rates.length === 0" class="text-sm text-slate-500 dark:text-slate-400">{{ __('ecommerce.shipping.no_rates') }}</p>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.shipping-zones.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
