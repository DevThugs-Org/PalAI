@props(['tone' => 'light'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold '.($tone === 'dark' ? 'bg-palai-900/75 text-white' : 'border border-grain/40 bg-grain-soft text-grain-ink')]) }}>
    {{ $slot->isEmpty() ? __('landing.sample') : $slot }}
</span>
