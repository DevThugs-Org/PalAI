@props(['size' => 'md', 'eager' => false])
@php
    $sizes = [
        'sm' => 'w-[140px] text-[10.5px] min-[390px]:w-[148px] sm:w-[158px] sm:text-[11.5px] lg:w-[172px] lg:text-[12px]',
        'md' => 'w-[138px] text-[10.5px] md:w-[150px] md:text-[11px]',
        'lg' => 'w-[210px] text-[13px] sm:w-[240px] sm:text-[14px] lg:w-[270px]',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'landing-phone '.$sizes[$size], 'role' => 'img', 'aria-label' => __('landing.hero.phone_label')]) }}>
    <div class="flex items-center justify-between px-[0.85em] pt-[0.65em]">
        <span class="text-[1.05em] font-extrabold tracking-tight text-ink">PalAI</span>
        <span class="h-[0.42em] w-[2.1em] rounded-full bg-line"></span>
    </div>
    <div class="px-[0.65em] pb-[0.75em] pt-[0.5em]">
        <div class="overflow-hidden rounded-[0.85em]">
            <x-landing.picture name="rice-leaf" alt="" sizes="180px" :widths="[360, 640]" :eager="$eager" class="aspect-4/3 w-full object-cover" />
        </div>
        <span class="mt-[0.5em] inline-block rounded-full bg-grain-soft px-[0.55em] py-[0.12em] text-[0.76em] font-semibold text-grain-ink">{{ __('landing.sample_short') }}</span>
        <p class="mt-[0.32em] text-balance text-[1.18em] font-bold leading-[1.15] text-ink">{{ __('landing.hero.phone_result') }}</p>
        <p class="mt-[0.12em] text-[0.82em] leading-snug text-muted">{{ __('landing.hero.phone_farm') }}</p>
        <p class="mt-[0.35em] text-[0.8em] font-semibold leading-snug text-palai-700">
            <span class="block">{{ __('landing.hero.phone_confidence') }}</span>
            <span>86.4%</span>
        </p>
        <p class="mt-[0.35em] text-[0.74em] leading-snug text-muted">{{ __('landing.hero.phone_guidance') }}</p>
    </div>
</div>
