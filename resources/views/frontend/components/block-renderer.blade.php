@if (! empty($block['view']) && view()->exists($block['view']))
    @include($block['view'], ['block' => $block, 'data' => $block['data'] ?? []])
@endif
