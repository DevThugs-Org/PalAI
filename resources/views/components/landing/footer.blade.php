@php
    $links = [
        '#about' => __('landing.nav.about'),
        '#features' => __('landing.nav.features'),
        '#how' => __('landing.nav.how'),
        '#guides' => __('landing.nav.guides'),
        '#field-view' => __('landing.nav.field'),
    ];
    $locales = ['en' => 'EN', 'fil' => 'FIL', 'ceb' => 'CEB'];
    $current = app()->getLocale();
    $linkClass = 'inline-flex min-h-11 items-center text-[15px] text-cream/85 underline decoration-transparent underline-offset-4 transition-colors duration-150 ease-field hover:text-cream hover:decoration-grain';
@endphp
<footer class="relative z-10 bg-night text-cream">
    <div class="h-px bg-grain/70" aria-hidden="true"></div>
    <div class="mx-auto max-w-360 px-5 py-12 md:px-8 md:py-14">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <x-landing.logo :light="true" />
                <p class="mt-4 max-w-xs font-display text-head text-cream">{{ __('landing.tagline') }}</p>
            </div>
            <nav class="flex flex-wrap gap-x-6 gap-y-1" aria-label="{{ __('landing.nav.label') }}">
                @foreach ($links as $href => $label)
                    <a href="{{ $href }}" class="{{ $linkClass }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div class="mt-10 flex flex-col gap-5 border-t border-cream/15 pt-6 md:flex-row md:items-center md:justify-between">
            <p class="text-note text-cream/70">PalAI · {{ now()->year }}</p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <form action="{{ route('language') }}" method="post" class="flex items-center gap-1" aria-label="{{ __('landing.nav.language') }}">
                    @csrf
                    @foreach ($locales as $code => $label)
                        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                                @if ($current === $code) aria-current="true" @endif
                                class="inline-flex h-11 min-w-11 items-center justify-center px-2 text-[13px] font-semibold tracking-wide {{ $current === $code ? 'text-grain' : 'text-cream/75 hover:text-cream' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </form>
                @auth
                    <a href="{{ route(auth()->user()->role->name.'.dashboard') }}" class="{{ $linkClass }}">{{ __('landing.nav.dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="{{ $linkClass }}">{{ __('landing.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="{{ $linkClass }}">{{ __('landing.nav.start') }}</a>
                @endauth
                <a href="#top" class="{{ $linkClass }}">{{ __('landing.footer.top') }}</a>
            </div>
        </div>
    </div>
</footer>
