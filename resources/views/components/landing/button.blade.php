@props(['href' => null, 'variant' => 'grain', 'size' => 'md', 'icon' => null, 'type' => 'button'])
@php
    $base = 'group/button inline-flex items-center justify-center gap-2.5 whitespace-nowrap rounded-full font-semibold transition-[background-color,color,scale] duration-150 ease-field active:scale-[0.97]';
    $sizes = [
        'sm' => 'h-11 px-5 text-[15px]',
        'md' => 'h-11 px-5 text-[15px]',
        'lg' => 'h-14 px-8 text-[17px]',
    ];
    $variants = [
        'grain' => 'bg-grain text-night hover:bg-grain-bright',
        'forest' => 'bg-forest text-cream hover:bg-leaf',
        'primary' => 'bg-leaf text-white hover:bg-forest',
        'secondary' => 'text-forest ring-1 ring-inset ring-forest/45 hover:bg-forest hover:text-cream',
        'outline' => 'text-forest ring-1 ring-inset ring-forest/45 hover:bg-forest hover:text-cream',
        'ghost-light' => 'text-cream ring-1 ring-inset ring-cream/50 hover:bg-cream hover:text-forest',
        'outline-dark' => 'text-forest ring-1 ring-inset ring-forest/45 hover:bg-forest hover:text-cream',
        'link' => 'h-auto px-0 text-leaf hover:text-forest',
    ];
    $classes = $base.' '.($variant === 'link' ? '' : $sizes[$size]).' '.$variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if ($icon)<x-landing.icon :name="$icon" :size="20" class="h-5 w-5 transition-transform duration-150 ease-field group-hover/button:translate-x-1" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if ($icon)<x-landing.icon :name="$icon" :size="20" class="h-5 w-5 transition-transform duration-150 ease-field group-hover/button:translate-x-1" />@endif
    </button>
@endif
