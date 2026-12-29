@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    <x-ui.card class="p-5">
        <form
            method="POST"
            action="{{ route('admin.ecommerce.orders.store') }}"
            x-data="{
                lines: @js(array_values(old('lines') ?: [['variant_id' => '', 'quantity' => 1]])),
                customers: @js($customers->keyBy('id')),
                fill(id) {
                    const user = this.customers[id];
                    if (user) {
                        this.$refs.form.elements.customer_name.value = user.name;
                        this.$refs.form.elements.customer_email.value = user.email;
                    }
                },
            }"
            x-ref="form"
            class="space-y-5"
        >
            @csrf

            <x-ui.select name="user_id" :label="__('ecommerce.fields.customer')" x-on:change="fill($event.target.value)">
                <option value="">—</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('user_id') === $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
                @endforeach
            </x-ui.select>

            <template x-for="(line, index) in lines" :key="index">
                <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_16rem]">
                    <select :name="`lines[${index}][variant_id]`" x-model="line.variant_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white">
                        <option value="">—</option>
                        @foreach ($variants as $variant)
                            <option value="{{ $variant['id'] }}">{{ $variant['label'] }}</option>
                        @endforeach
                    </select>
                    <div class="flex gap-2">
                        <input type="number" min="1" :name="`lines[${index}][quantity]`" x-model="line.quantity" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white">
                        <x-ui.button variant="ghost" icon="trash-2" x-show="lines.length > 1" x-on:click="lines.splice(index, 1)"></x-ui.button>
                    </div>
                </div>
            </template>
            <x-ui.button variant="outline" icon="plus" x-on:click="lines.push({ variant_id: '', quantity: 1 })">{{ __('ecommerce.orders.add_line') }}</x-ui.button>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.select name="payment_method_id" :label="__('ecommerce.fields.payment_method')">
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}" @selected(old('payment_method_id') === $method->id)>{{ $method->displayName() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="coupon_code" :label="__('ecommerce.fields.coupon')" />
                <x-ui.input name="customer_name" :label="__('ecommerce.fields.name')" />
                <x-ui.input name="customer_email" type="email" label="Email" />
                <x-ui.input name="customer_phone" :label="__('ecommerce.fields.phone')" />
                <x-ui.input name="customer_address" :label="__('ecommerce.fields.address')" />
            </div>

            @include('ecommerce::partials.textarea', ['name' => 'note', 'label' => __('ecommerce.fields.note'), 'value' => old('note')])

            @if ($methods->isEmpty())
                <x-ui.alert variant="warning">{{ __('ecommerce.orders.no_gateway') }}</x-ui.alert>
            @endif

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.orders.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
