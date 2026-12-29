@props(['variant' => 'dropdown', 'align' => 'right', 'tone' => 'dark'])
@php
    $locales = ['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'];
    $short = ['en' => 'EN', 'fil' => 'FIL', 'ceb' => 'CEB'];
    $current = app()->getLocale();
@endphp

@if ($variant === 'list')
    <form action="{{ route('language') }}" method="post" {{ $attributes->merge(['class' => 'grid grid-cols-3 gap-2']) }}>
        @csrf
        @foreach ($locales as $code => $label)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                    @if ($current === $code) aria-current="true" @endif
                    @class([
                        'h-11 rounded-full text-[15px] font-semibold',
                        'bg-forest text-cream' => $tone !== 'light' && $current === $code,
                        'bg-cream text-forest' => $tone !== 'light' && $current !== $code,
                        'bg-grain text-night' => $tone === 'light' && $current === $code,
                        'text-cream/90 hover:text-cream' => $tone === 'light' && $current !== $code,
                    ])>
                {{ $label }}
            </button>
        @endforeach
    </form>
@else
    <details data-dropdown {{ $attributes->merge(['class' => 'group relative']) }}>
        <summary class="flex h-11 cursor-pointer select-none items-center gap-1 rounded-full px-3 text-[15px] font-semibold">
            <span class="sr-only">{{ __('landing.nav.change_language') }}: {{ $locales[$current] ?? 'English' }} </span>
            <span>{{ $short[$current] ?? 'EN' }}</span>
            <x-landing.icon name="chevron-down" :size="16" class="transition-transform duration-150 ease-field group-open:rotate-180" />
        </summary>
        <form action="{{ route('language') }}" method="post"
              class="absolute {{ $align === 'right' ? 'right-0' : 'left-0' }} top-full z-50 mt-1 w-44 origin-top-right rounded-2xl bg-paper p-1.5 text-forest shadow-float">
            @csrf
            @foreach ($locales as $code => $label)
                <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                        @if ($current === $code) aria-current="true" @endif
                        class="flex h-11 w-full items-center justify-between rounded-xl px-3 text-left text-[15px] font-medium transition-colors duration-150 ease-field hover:bg-cream">
                    {{ $label }}
                    @if ($current === $code)<x-landing.icon name="check" :size="16" />@endif
                </button>
            @endforeach
        </form>
    </details>
@endif
