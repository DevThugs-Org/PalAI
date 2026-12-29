@props(['href' => null, 'variant' => 'primary', 'size' => 'md', 'icon' => null, 'type' => 'button'])
@php
    $base = 'group inline-flex items-center justify-center gap-2 rounded-2xl text-center font-bold tracking-[-0.01em] transition duration-200 ease-out disabled:opacity-60';
    $sizes = [
        'sm' => 'min-h-10 whitespace-nowrap px-4 py-2 text-sm',
        'md' => 'min-h-12 px-5 py-2.5 text-[0.9375rem]',
        'lg' => 'min-h-14 px-5 py-3 text-[16px] sm:px-6 sm:text-[17px]',
    ];
    $variants = [
        'primary' => 'bg-palai-600 text-white shadow-[0_8px_20px_-10px_rgb(35_107_59/0.7)] hover:bg-palai-700 hover:-translate-y-px active:translate-y-0',
        'secondary' => 'border border-line bg-white text-palai-700 hover:border-palai-300 hover:bg-palai-50',
        'outline' => 'border-2 border-palai-600 bg-transparent text-palai-700 hover:bg-palai-600 hover:text-white',
        'grain' => 'bg-grain text-palai-900 hover:bg-[#efc65a] hover:-translate-y-px active:translate-y-0',
        'ghost-light' => 'border border-white/25 bg-transparent text-white hover:bg-white/10 hover:border-white/40',
        'link' => 'h-auto px-0 text-palai-600 hover:text-palai-800',
    ];
    $classes = $base.' '.($variant === 'link' ? '' : $sizes[$size]).' '.$variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if ($icon)<x-landing.icon :name="$icon" :size="18" class="transition-transform duration-200 group-hover:translate-x-0.5" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if ($icon)<x-landing.icon :name="$icon" :size="18" class="transition-transform duration-200 group-hover:translate-x-0.5" />@endif
    </button>
@endif
