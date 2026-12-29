@props([
    'name',
    'alt',
    'sizes' => '100vw',
    'widths' => [640, 800, 1200],
    'priority' => false,
    'eager' => false,
])
@php
    $dimensions = [
        'hero-rice-field' => [1600, 1056],
        'rice-leaf' => [1600, 1064],
        'rice-paddy' => [1600, 2134],
        'rice-plants' => [1600, 900],
        'rice-terraces' => [1600, 2132],
    ];
    [$width, $height] = $dimensions[$name] ?? [1200, 800];
    $webp = collect($widths)->map(fn ($width) => asset("images/landing/{$name}-{$width}.webp")." {$width}w")->implode(', ');
    $jpeg = collect($widths)->map(fn ($width) => asset("images/landing/{$name}-{$width}.jpg")." {$width}w")->implode(', ');
    $fallback = asset('images/landing/'.$name.'-'.$widths[array_key_last($widths)].'.jpg');
    $loadNow = $priority || $eager;
    $placeholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
@endphp
<picture class="block h-full w-full" @if (! $loadNow) data-defer-image @endif>
    @if ($loadNow)
        <source type="image/webp" srcset="{{ $webp }}" sizes="{{ $sizes }}">
        <img src="{{ $fallback }}" srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
             width="{{ $width }}" height="{{ $height }}" decoding="async"
             @if ($priority) fetchpriority="high" @else fetchpriority="low" @endif
             {{ $attributes->merge(['class' => 'h-full w-full object-cover']) }}>
    @else
        <source type="image/webp" data-srcset="{{ $webp }}" sizes="{{ $sizes }}">
        <img src="{{ $placeholder }}" data-src="{{ $fallback }}" data-srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
             width="{{ $width }}" height="{{ $height }}" decoding="async" loading="lazy" fetchpriority="low"
             {{ $attributes->merge(['class' => 'h-full w-full object-cover']) }}>
        <noscript>
            <img src="{{ $fallback }}" srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
                 width="{{ $width }}" height="{{ $height }}" class="h-full w-full object-cover">
        </noscript>
    @endif
</picture>
