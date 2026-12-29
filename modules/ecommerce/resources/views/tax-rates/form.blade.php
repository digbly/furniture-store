@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $rate = old('rate', $taxRate->exists ? \Modules\Ecommerce\Http\Requests\TaxRateRequest::toPercent($taxRate->rate_basis_points) : '');
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $taxRate->exists ? route('admin.ecommerce.tax-rates.update', $taxRate) : route('admin.ecommerce.tax-rates.store') }}" class="space-y-5" autocomplete="off">
            @csrf
            @if ($taxRate->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" :label="__('ecommerce.fields.name')" :value="$taxRate->name" />

                <x-ui.input name="country" :label="__('ecommerce.tax_rates.country')" :value="$taxRate->country" maxlength="2" :hint="__('ecommerce.tax_rates.country_hint')" />

                <x-ui.input name="region" :label="__('ecommerce.tax_rates.region')" :value="$taxRate->region" :hint="__('ecommerce.tax_rates.region_hint')" />

                <x-ui.input name="rate" :label="__('ecommerce.tax_rates.rate')" :value="$rate" inputmode="decimal" :hint="__('ecommerce.tax_rates.rate_hint')" />

                <x-ui.input name="priority" type="number" :label="__('ecommerce.fields.position')" :value="$taxRate->priority ?? 0" />
            </div>

            <div class="flex flex-wrap gap-6">
                <x-ui.checkbox name="is_inclusive" :label="__('ecommerce.tax_rates.inclusive')" :checked="session()->hasOldInput() ? (bool) old('is_inclusive') : $taxRate->is_inclusive" :use-old="false" />
                <x-ui.checkbox name="is_active" :label="__('ecommerce.fields.active')" :checked="session()->hasOldInput() ? (bool) old('is_active') : $taxRate->is_active" :use-old="false" />
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.tax-rates.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
