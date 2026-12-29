@props(['light' => false, 'tagline' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span @class(['flex h-9 w-9 items-center justify-center rounded-xl', 'bg-cream' => $light, 'bg-leaf' => ! $light]) aria-hidden="true">
        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none">
            <path d="M5 20.5C5.5 12.5 10.5 5.5 19.5 3.5C19 12 13.5 18.5 5 20.5Z" fill="{{ $light ? '#236b3b' : '#ffffff' }}" />
            <path d="M5.5 20L15.5 8" stroke="{{ $light ? '#f4eedf' : '#236b3b' }}" stroke-width="1.5" stroke-linecap="round" />
            <circle cx="18.5" cy="18" r="2" fill="#e7b844" />
        </svg>
    </span>
    <span class="flex flex-col leading-none">
        <span class="landing-logo-name text-[21px] font-extrabold leading-none tracking-tight">PalAI</span>
        @if ($tagline)
            <span class="mt-1 text-xs font-medium opacity-80">{{ __('landing.tagline') }}</span>
        @endif
    </span>
</span>
