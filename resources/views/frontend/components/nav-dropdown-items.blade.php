@foreach ($items as $child)
    <div>
        @include('frontend.components.nav-link', ['item' => $child, 'class' => $class])
        @if (! empty($child['children']))
            <div class="space-y-0.5 pl-3">
                @include('frontend.components.nav-dropdown-items', ['items' => $child['children'], 'class' => $class])
            </div>
        @endif
    </div>
@endforeach
