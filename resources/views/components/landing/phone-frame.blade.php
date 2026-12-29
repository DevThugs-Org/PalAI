@props(['label', 'class' => ''])
<div role="group" aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'landing-phone '.$class]) }}>
    <div class="landing-phone-screen">
        <div class="relative flex h-11 shrink-0 items-center justify-between px-6 text-[13px] font-semibold tabular-nums" aria-hidden="true">
            <span>7:40</span>
            <span class="absolute left-1/2 top-2.5 h-6 w-20 -translate-x-1/2 rounded-full bg-night"></span>
            <svg viewBox="0 0 44 12" class="h-3 w-11" fill="currentColor">
                <rect x="0" y="7" width="3" height="5" rx="0.8" />
                <rect x="4.5" y="4.5" width="3" height="7.5" rx="0.8" />
                <rect x="9" y="2" width="3" height="10" rx="0.8" />
                <rect x="19.5" y="0.5" width="21" height="11" rx="3" fill="none" stroke="currentColor" opacity="0.5" />
                <rect x="21.5" y="2.5" width="14" height="7" rx="1.5" />
                <rect x="41.5" y="4" width="1.5" height="4" rx="0.75" opacity="0.5" />
            </svg>
        </div>
        <div class="flex shrink-0 items-center justify-between px-5 pb-2.5 pt-1">
            <span class="text-[17px] font-extrabold text-forest">PalAI</span>
            <span class="text-[12px] font-medium text-moss">{{ __('landing.sample') }}</span>
        </div>
        {{ $slot }}
        <span class="pointer-events-none absolute bottom-1.5 left-1/2 h-1 w-24 -translate-x-1/2 rounded-full bg-ink/80" aria-hidden="true"></span>
    </div>
</div>
