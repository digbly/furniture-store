@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $baseCurrency = \Modules\Ecommerce\Support\Currency::base();
        $money = fn (?int $cents) => \Modules\Ecommerce\Support\Money::toDecimal($cents, $baseCurrency);
        $value = $coupon->value === null ? '' : ($coupon->type === 'percent' ? $coupon->value : $money($coupon->value));
        $selectedProducts = session()->hasOldInput() ? (array) old('products', []) : ($coupon->exists ? $coupon->products->pluck('id')->all() : []);
        $selectedCategories = session()->hasOldInput() ? (array) old('categories', []) : ($coupon->exists ? $coupon->categories->pluck('id')->all() : []);
        $hasOld = session()->hasOldInput();
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $coupon->exists ? route('admin.ecommerce.coupons.update', $coupon) : route('admin.ecommerce.coupons.store') }}" class="space-y-5">
            @csrf
            @if ($coupon->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="code" :label="__('ecommerce.fields.code')" :value="$coupon->code" />

                <x-ui.select name="type" :label="__('ecommerce.fields.type')">
                    @foreach (['percent', 'fixed'] as $type)
                        <option value="{{ $type }}" @selected(old('type', $coupon->type) === $type)>{{ __('ecommerce.coupon_type.'.$type) }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="value" :label="__('ecommerce.fields.value')" :value="$value" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />
                <x-ui.input name="min_subtotal" :label="__('ecommerce.fields.min_subtotal')" :value="$coupon->min_subtotal ? $money($coupon->min_subtotal) : ''" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />
                <x-ui.input name="max_discount" :label="__('ecommerce.fields.max_discount')" :value="$money($coupon->max_discount)" inputmode="decimal" :hint="__('ecommerce.fields.currency').': '.$baseCurrency" />
                <x-ui.input name="usage_limit" type="number" min="1" :label="__('ecommerce.fields.usage_limit')" :value="$coupon->usage_limit" />
                <x-ui.input name="per_user_limit" type="number" min="1" :label="__('ecommerce.fields.per_user_limit')" :value="$coupon->per_user_limit" />
                <x-ui.input name="starts_at" type="datetime-local" :label="__('ecommerce.fields.starts_at')" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
                <x-ui.input name="expires_at" type="datetime-local" :label="__('ecommerce.fields.expires_at')" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
            </div>

            <div class="flex flex-wrap gap-6">
                <x-ui.checkbox name="is_active" :label="__('ecommerce.fields.active')" :checked="$hasOld ? (bool) old('is_active') : $coupon->is_active" :use-old="false" />
                <x-ui.checkbox name="free_shipping" :label="__('ecommerce.coupons.free_shipping')" :checked="$hasOld ? (bool) old('free_shipping') : $coupon->free_shipping" :use-old="false" />
                <x-ui.checkbox name="auto_apply" :label="__('ecommerce.coupons.auto_apply')" :checked="$hasOld ? (bool) old('auto_apply') : $coupon->auto_apply" :use-old="false" />
                <x-ui.checkbox name="stackable" :label="__('ecommerce.coupons.stackable')" :checked="$hasOld ? (bool) old('stackable') : ($coupon->exists ? $coupon->stackable : true)" :use-old="false" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.coupons.products') }}</p>
                    <div class="max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                        @forelse ($products as $product)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="products[]" value="{{ $product->id }}" @checked(in_array($product->id, $selectedProducts, true))>
                                <span>{{ $product->displayName() ?: $product->id }}</span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('ecommerce.empty') }}</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.coupons.categories') }}</p>
                    <div class="max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                        @forelse ($categories as $category)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategories, true))>
                                <span>{{ $category->displayName() ?: $category->id }}</span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('ecommerce.empty') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.coupons.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
