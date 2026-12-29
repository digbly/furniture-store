<div class="{{ $gridClass ?? 'grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4' }}">
    @foreach ($products ?? [] as $product)
        @include('frontend.components.product-card', ['product' => $product])
    @endforeach
</div>
