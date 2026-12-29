@php
    $messages = $messages ?? trans('frontend');
    $widgets = $widgets ?? [];
@endphp
@if (count($widgets) === 0)
    <aside class="hidden lg:block" aria-hidden="true"></aside>
@else
    <aside class="space-y-6 lg:sticky lg:top-24" aria-label="{{ $messages['sidebar_main'] ?? 'Sidebar' }}">
        @foreach ($widgets as $widget)
            @include('frontend.components.widget-renderer', ['widget' => $widget])
        @endforeach
    </aside>
@endif
