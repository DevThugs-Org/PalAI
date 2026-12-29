@props(['variant' => 'dropdown', 'align' => 'right', 'tone' => 'dark'])
@php
    $locales = ['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'];
    $short = ['en' => 'EN', 'fil' => 'FIL', 'ceb' => 'CEB'];
    $current = app()->getLocale();
@endphp

@if ($variant === 'list')
    {{-- Inline list (footer, mobile menu): one submit button per language, works without JavaScript. --}}
    <form action="{{ route('language') }}" method="post" {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
        @csrf
        @foreach ($locales as $code => $label)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                    @if ($current === $code) aria-current="true" @endif
                    @class([
                        'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold transition',
                        'bg-white/10 text-white ring-1 ring-white/25' => $tone === 'light' && $current === $code,
                        'text-white/70 hover:bg-white/10 hover:text-white' => $tone === 'light' && $current !== $code,
                        'bg-palai-600 text-white' => $tone === 'dark' && $current === $code,
                        'bg-white text-ink ring-1 ring-line hover:ring-palai-300' => $tone === 'dark' && $current !== $code,
                    ])>
                @if ($current === $code)<x-landing.icon name="check" :size="14" />@endif
                {{ $label }}
            </button>
        @endforeach
    </form>
@else
    {{-- Compact dropdown built on <details>, so it opens with keyboard and without JavaScript. --}}
    <details data-dropdown {{ $attributes->merge(['class' => 'group relative']) }}>
        <summary class="inline-flex h-10 cursor-pointer select-none items-center gap-1 rounded-xl px-2 text-sm font-semibold text-ink transition hover:bg-palai-100 sm:gap-1.5 sm:px-3">
            <x-landing.icon name="globe" :size="18" class="text-palai-600" />
            <span class="sr-only">{{ __('landing.nav.change_language') }}: {{ $locales[$current] ?? 'English' }} </span>
            <span>{{ $short[$current] ?? 'EN' }}</span>
            <x-landing.icon name="chevron-down" :size="16" class="text-muted transition-transform group-open:rotate-180" />
        </summary>
        <form action="{{ route('language') }}" method="post"
              class="absolute {{ $align === 'right' ? 'right-0' : 'left-0' }} top-full z-50 mt-2 w-48 rounded-2xl border border-line bg-white p-1.5 shadow-lift">
            @csrf
            <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-muted">{{ __('landing.nav.language') }}</p>
            @foreach ($locales as $code => $label)
                <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                        @if ($current === $code) aria-current="true" @endif
                        @class([
                            'flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-medium transition',
                            'bg-palai-50 text-palai-700' => $current === $code,
                            'text-ink hover:bg-palai-50' => $current !== $code,
                        ])>
                    {{ $label }}
                    @if ($current === $code)<x-landing.icon name="check" :size="16" class="text-palai-600" />@endif
                </button>
            @endforeach
        </form>
    </details>
@endif
