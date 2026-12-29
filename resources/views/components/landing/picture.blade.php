@props([
    'name',
    'alt',
    'sizes' => '100vw',
    'widths' => null,
    'priority' => false,
    'eager' => false,
    'grade' => false,
    'fit' => 'cover',
])
@php
    $catalog = [
        'hero-dawn' => ['size' => [1376, 768], 'widths' => [640, 800, 1200, 1376]],
        'harvest' => ['size' => [1376, 768], 'widths' => [640, 800, 1200, 1376]],
        'aerial' => ['size' => [1376, 768], 'widths' => [640, 800, 1200, 1376]],
        'farmer' => ['size' => [928, 1152], 'widths' => [640, 800, 928]],
        'leaf-in-hand' => ['size' => [928, 1152], 'widths' => [640, 800, 928]],
        'paddy' => ['size' => [1376, 768], 'widths' => [640, 800, 1200, 1376]],
        'golden' => ['size' => [1376, 768], 'widths' => [640, 800, 1200, 1376]],
        'bowl' => ['size' => [1024, 1024], 'widths' => [640, 800, 1024]],
        'stage-seedling' => ['size' => [1024, 1024], 'widths' => [480, 640, 800, 1024]],
        'stage-tillering' => ['size' => [1024, 1024], 'widths' => [480, 640, 800, 1024]],
        'stage-reproductive' => ['size' => [1024, 1024], 'widths' => [480, 640, 800, 1024]],
        'stage-ripening' => ['size' => [1024, 1024], 'widths' => [480, 640, 800, 1024]],
        'stage-harvested' => ['size' => [1024, 1024], 'widths' => [480, 640, 800, 1024]],
        'disease-sheath' => ['size' => [1200, 896], 'widths' => [360, 640, 800, 1200]],
        'disease-tungro' => ['size' => [1200, 896], 'widths' => [360, 640, 800, 1200]],
        'disease-blast' => ['size' => [1200, 896], 'widths' => [360, 640, 800, 1200]],
        'disease-blight' => ['size' => [1200, 896], 'widths' => [360, 640, 800, 1200]],
        'hero-rice-field' => ['size' => [1600, 1056], 'widths' => [640, 800, 1200, 1600]],
        'rice-leaf' => ['size' => [1600, 1064], 'widths' => [640, 800, 1200]],
        'rice-paddy' => ['size' => [1600, 2134], 'widths' => [640, 800, 1200]],
        'rice-plants' => ['size' => [1600, 900], 'widths' => [640, 800, 1200]],
        'rice-terraces' => ['size' => [1600, 2132], 'widths' => [640, 800, 1200]],
    ];
    $meta = $catalog[$name] ?? ['size' => [1200, 800], 'widths' => [640, 800, 1200]];
    [$width, $height] = $meta['size'];
    $widths = $widths ?? $meta['widths'];
    $webp = collect($widths)->map(fn ($item) => asset("images/landing/{$name}-{$item}.webp")." {$item}w")->implode(', ');
    $jpeg = collect($widths)->map(fn ($item) => asset("images/landing/{$name}-{$item}.jpg")." {$item}w")->implode(', ');
    $fallback = asset('images/landing/'.$name.'-'.$widths[array_key_last($widths)].'.jpg');
    $loadNow = $priority || $eager;
    $placeholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
    $fitClass = $fit === 'contain' ? 'object-contain' : 'object-cover';
    $gradeClass = $grade ? 'landing-photo' : '';
@endphp
<picture class="block h-full w-full" @if (! $loadNow) data-defer-image @endif>
    @if ($loadNow)
        <source type="image/webp" srcset="{{ $webp }}" sizes="{{ $sizes }}">
        <img src="{{ $fallback }}" srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
             width="{{ $width }}" height="{{ $height }}" decoding="async"
             @if ($priority) fetchpriority="high" @else fetchpriority="low" @endif
             {{ $attributes->merge(['class' => trim("h-full w-full {$fitClass} {$gradeClass}")]) }}>
    @else
        <source type="image/webp" data-srcset="{{ $webp }}" sizes="{{ $sizes }}">
        <img src="{{ $placeholder }}" data-src="{{ $fallback }}" data-srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
             width="{{ $width }}" height="{{ $height }}" decoding="async" loading="lazy" fetchpriority="low"
             {{ $attributes->merge(['class' => trim("h-full w-full {$fitClass} {$gradeClass}")]) }}>
        <noscript>
            <img src="{{ $fallback }}" srcset="{{ $jpeg }}" sizes="{{ $sizes }}" alt="{{ $alt }}"
                 width="{{ $width }}" height="{{ $height }}" class="h-full w-full {{ $fitClass }} {{ $gradeClass }}">
        </noscript>
    @endif
</picture>
