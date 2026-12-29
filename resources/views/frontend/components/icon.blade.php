@php
    $paths = [
        'returns' => 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2',
        'team' => 'M7 11v9H4v-9h3Zm0 0 4-8a2 2 0 0 1 3 2l-1 4h5a2 2 0 0 1 2 2.4l-1.4 7A2 2 0 0 1 16.6 20H7',
        'truck' => 'M2 6h12v10H2zM14 10h4l3 3v3h-7M6 19a2 2 0 1 0 0-.01M17 19a2 2 0 1 0 0-.01',
        'price' => 'M12 4v16m-6-6 6 6 6-6',
        'install' => 'M3 12h18M7 8l-4 4 4 4M17 8l4 4-4 4',
        'care' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2',
        'custom' => 'M20 7h-5m5 0V2m0 5a9 9 0 0 0-16 2M4 17h5m-5 0v5m0-5a9 9 0 0 0 16-2',
        'gift' => 'M9 18h6m-5 3h4M12 3a6 6 0 0 1 3.5 11c-.5.4-.5 1-.5 2H9c0-1 0-1.600-.5-2A6 6 0 0 1 12 3Z',
        'box' => 'm12 3 9 5v8l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5m-9 5v8',
    ];
@endphp
<svg class="{{ $class ?? 'h-5 w-5' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke ?? 1.8 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['box'] }}" /></svg>
