@props(['tone' => 'dark', 'tagline' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid size-10 place-items-center rounded-xl bg-palai-600 text-white shadow-[inset_0_-2px_0_rgb(0_0_0/0.12)]">
        <x-landing.icon name="leaf" :size="20" />
    </span>
    <span class="flex flex-col leading-none">
        <span @class(['text-[1.375rem] font-extrabold tracking-tight', 'text-ink' => $tone === 'dark', 'text-white' => $tone === 'light'])>PalAI</span>
        @if ($tagline)
            <span @class(['mt-1 text-xs font-medium', 'text-muted' => $tone === 'dark', 'text-white/70' => $tone === 'light'])>{{ __('landing.tagline') }}</span>
        @endif
    </span>
</span>
