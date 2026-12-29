@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    @php
        $driver = old('driver', $method->driver);
        $rows = old('translations')
            ? collect(old('translations'))->keyBy('locale')
            : $method->translations->keyBy('locale')->map->toArray();
    @endphp

    <x-ui.card class="p-5">
        <form
            method="POST"
            action="{{ $method->exists ? route('admin.ecommerce.payment-methods.update', $method) : route('admin.ecommerce.payment-methods.store') }}"
            x-data="{ driver: @js($driver), locale: @js($locales[0]) }"
            class="space-y-5"
            autocomplete="off"
        >
            @csrf
            @if ($method->exists)
                @method('PUT')
            @endif

            <x-ui.select name="driver" :label="__('ecommerce.fields.driver')" x-model="driver" :disabled="$method->exists">
                @foreach ($gateways as $key => $gateway)
                    <option value="{{ $key }}" @selected($driver === $key)>{{ $gateway->label() }}</option>
                @endforeach
            </x-ui.select>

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
                <div x-show="locale === @js($code)" @if ($index > 0) x-cloak @endif class="space-y-5">
                    <input type="hidden" name="translations[{{ $index }}][locale]" value="{{ $code }}">
                    <x-ui.input name="translations[{{ $index }}][name]" :label="__('ecommerce.fields.name')" :value="$rows->get($code)['name'] ?? ''" />
                    @include('ecommerce::partials.textarea', [
                        'name' => "translations[$index][instructions]",
                        'label' => __('ecommerce.payment_methods.instructions'),
                        'value' => $rows->get($code)['instructions'] ?? '',
                        'rows' => 4,
                    ])
                </div>
            @endforeach

            @foreach ($gateways as $key => $gateway)
                @if ($gateway->fields() !== [])
                    {{-- Disabled fields are not submitted, so only the chosen type sends credentials. --}}
                    <fieldset x-show="driver === @js($key)" :disabled="driver !== @js($key)" class="space-y-5" @if ($driver !== $key) x-cloak @endif>
                        @foreach ($gateway->fields() as $name => $field)
                            @if (isset($field['options']))
                                <x-ui.select name="config[{{ $name }}]" id="{{ $key }}-{{ $name }}" :label="$field['label']">
                                    @foreach ($field['options'] as $option)
                                        <option value="{{ $option }}" @selected(old("config.$name", $method->setting($name)) === $option)>{{ $option }}</option>
                                    @endforeach
                                </x-ui.select>
                            @elseif (! empty($field['secret']))
                                @php $saved = $method->setting($name) !== null; @endphp
                                <x-ui.input
                                    name="config[{{ $name }}]"
                                    id="{{ $key }}-{{ $name }}"
                                    type="password"
                                    autocomplete="new-password"
                                    :label="$field['label'].($saved ? ' ('.__('ecommerce.payment_methods.saved').')' : '')"
                                    :hint="$saved ? __('ecommerce.payment_methods.keep_secret') : null"
                                />
                            @else
                                <x-ui.input name="config[{{ $name }}]" id="{{ $key }}-{{ $name }}" :label="$field['label']" :value="$method->setting($name)" />
                            @endif
                        @endforeach

                        @if ($method->exists && $gateway->isOnline())
                            <p class="break-all text-xs text-slate-500">
                                {{ __('ecommerce.payment_methods.webhook') }}: {{ route('ecommerce.webhooks.'.$key, $method) }}
                            </p>
                        @endif
                    </fieldset>
                @endif
            @endforeach

            <x-ui.input name="position" type="number" min="0" :label="__('ecommerce.fields.position')" :value="$method->position ?? 0" />
            <x-ui.checkbox name="is_active" :label="__('ecommerce.fields.active')" :checked="session()->hasOldInput() ? (bool) old('is_active') : $method->is_active" :use-old="false" />

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.payment-methods.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
