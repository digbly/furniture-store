@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $hasOld = session()->hasOldInput();
        $currenciesSubmittedOld = $hasOld && is_array(old('currencies'));
        $selectedBase = $hasOld ? old('ecommerce_base_currency', $baseCurrency) : $baseCurrency;
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ route('admin.ecommerce.settings.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-ui.input name="ecommerce_unpaid_expiry_hours" type="number" min="25" :label="__('ecommerce.settings.expiry_hours')" :value="$expiryHours" />

            <div>
                <x-ui.input name="ecommerce_offline_expiry_hours" type="number" min="0" max="720" :label="__('ecommerce.settings.offline_expiry_hours')" :value="$offlineExpiryHours" />
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('ecommerce.settings.offline_expiry_hint') }}</p>
            </div>

            <div class="border-t border-slate-200 pt-5 dark:border-white/[0.08]">
                <div class="space-y-3">
                    <x-ui.select name="ecommerce_base_currency" :label="__('ecommerce.settings.base_currency')" :hint="__('ecommerce.settings.base_currency_hint')" :disabled="$baseLocked">
                        @foreach ($supportedCurrencies as $code => $meta)
                            <option value="{{ $code }}" @selected($selectedBase === $code)>{{ $code }} — {{ $meta['name'] ?? $code }}</option>
                        @endforeach
                    </x-ui.select>

                    @if ($baseLocked)
                        <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ __('ecommerce.settings.base_currency_locked') }}</p>
                    @endif
                </div>

                <div class="mt-6 space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.settings.currencies') }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('ecommerce.settings.currency_rate_hint', ['base' => $baseCurrency]) }}</p>

                    @if ($errors->has('currencies'))
                        <p class="text-xs text-rose-500">{{ $errors->first('currencies') }}</p>
                    @endif

                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-white/[0.08]">
                        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-white/[0.08]">
                            <thead class="bg-slate-50/80 dark:bg-slate-900/60">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.fields.currency') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('ecommerce.settings.currency_active') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-white/[0.08]">
                                @foreach ($supportedCurrencies as $code => $meta)
                                    @php
                                        $code = strtoupper((string) $code);
                                        $isBase = $code === $baseCurrency;
                                        $row = $currencyRows[$code] ?? null;
                                        $rawRate = $row?->rate;
                                        $displayRate = '';

                                        if ($rawRate !== null) {
                                            $displayRate = (string) $rawRate;

                                            if (str_contains($displayRate, '.')) {
                                                $displayRate = rtrim(rtrim($displayRate, '0'), '.');
                                            }
                                        }

                                        $checked = $isBase
                                            ? true
                                            : ($currenciesSubmittedOld
                                                ? (bool) old("currencies.{$code}.is_active")
                                                : (bool) ($row?->is_active ?? false));
                                        $rateValue = old("currencies.{$code}.rate", $displayRate);
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ $code }}</span>
                                            <span class="ml-2 text-slate-500 dark:text-slate-400">{{ $meta['name'] ?? $code }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <x-ui.checkbox
                                                name="currencies[{{ $code }}][is_active]"
                                                :label="__('ecommerce.settings.currency_active')"
                                                :checked="$checked"
                                                :use-old="false"
                                                :disabled="$isBase"
                                            />
                                        </td>
                                        <td class="min-w-[280px] px-4 py-3">
                                            @if ($isBase)
                                                <x-ui.input
                                                    name="currencies[{{ $code }}][rate]"
                                                    :label="__('ecommerce.settings.currency_rate', ['base' => $baseCurrency, 'currency' => $code])"
                                                    value="1"
                                                    inputmode="decimal"
                                                    disabled
                                                />
                                            @else
                                                <x-ui.input
                                                    name="currencies[{{ $code }}][rate]"
                                                    :label="__('ecommerce.settings.currency_rate', ['base' => $baseCurrency, 'currency' => $code])"
                                                    :value="$rateValue"
                                                    inputmode="decimal"
                                                />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
