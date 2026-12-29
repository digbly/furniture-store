@extends('admin::layouts.app')

@section('content')
    @include('ecommerce::partials.header')

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $category->exists ? route('admin.ecommerce.categories.update', $category) : route('admin.ecommerce.categories.store') }}" class="space-y-5">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            @include('ecommerce::partials.translations', ['model' => $category])

            <x-ui.select name="parent_id" :label="__('ecommerce.fields.parent')">
                <option value="">—</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) === $parent->id)>{{ $parent->displayName() }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input name="position" type="number" min="0" :label="__('ecommerce.fields.position')" :value="$category->position ?? 0" />

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.ecommerce.categories.index')">{{ __('ecommerce.actions.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('ecommerce.actions.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
