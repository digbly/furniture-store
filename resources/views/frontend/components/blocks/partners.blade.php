@php
    $data = $block['data'] ?? [];
    $files = [1 => 'alder-yard', 2 => 'fernwood-mill', 3 => 'kiln-nine', 4 => 'loomhouse', 5 => 'north-joinery', 6 => 'pale-oak'];
    $partners = [];

    foreach ($files as $number => $file) {
        $url = (string) theme_setting('partner_url_'.$number);
        $partners[] = [
            'logo' => \App\Support\ThemeMedia::setting('partner_logo_'.$number, \App\Support\ThemeMedia::asset("partners/{$file}.svg")),
            'name' => (string) theme_setting('partner_name_'.$number),
            'url' => preg_match('#^https?://#i', $url) === 1 ? $url : null,
        ];
    }
@endphp
<section class="bg-sand py-8" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_partners') }}">
    <div tabindex="0" role="region" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_partners') }}" class="container-page scrollbar-none overflow-x-auto">
        <ul class="flex min-w-full w-max items-center gap-8 lg:justify-between">
            @foreach ($partners as $partner)
                <li class="shrink-0">
                    @if ($partner['url'])
                        <a href="{{ $partner['url'] }}" target="_blank" rel="noreferrer"><img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" loading="lazy" class="h-12 w-40 object-contain"></a>
                    @else
                        <img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" loading="lazy" class="h-12 w-40 object-contain">
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
