@php
    $links = [
        '#about' => __('landing.nav.about'),
        '#features' => __('landing.nav.features'),
        '#how' => __('landing.nav.how'),
        '#guides' => __('landing.nav.guides'),
        '#field-view' => __('landing.nav.field'),
    ];
    $linkClass = 'inline-flex min-h-11 items-center text-left text-[16px] text-cream/90 underline decoration-transparent underline-offset-4 transition-colors duration-150 ease-field hover:text-cream hover:decoration-grain';
@endphp
<footer class="relative z-10 bg-night text-cream">
    <div class="mx-auto max-w-360 px-5 pb-10 pt-20 md:px-8 md:pt-24">
        <div class="grid gap-12 sm:grid-cols-2 lg:grid-cols-12 lg:gap-8">
            <div class="sm:col-span-2 lg:col-span-4">
                <x-landing.logo :light="true" />
                <p class="mt-5 max-w-[16ch] font-display text-head">{{ __('landing.tagline') }}</p>
            </div>
            <div class="lg:col-span-2">
                <h2 class="text-[15px] font-semibold text-grain">{{ __('landing.footer.explore') }}</h2>
                <ul class="mt-2">
                    @foreach ($links as $href => $label)
                        <li><a href="{{ $href }}" class="{{ $linkClass }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="lg:col-span-3">
                <h2 class="text-[15px] font-semibold text-grain">{{ __('landing.footer.guides') }}</h2>
                <ul class="mt-2">
                    @foreach (__('landing.guides.items') as $guide)
                        <li class="min-h-11 text-[16px] text-cream/90">{{ $guide['title'] }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="lg:col-span-3">
                <h2 class="text-[15px] font-semibold text-grain">{{ __('landing.footer.help') }}</h2>
                <p class="mt-3 max-w-[38ch] text-[16px] leading-relaxed text-cream/90">{{ __('landing.footer.helpText') }}</p>
                <h2 class="mt-7 text-[15px] font-semibold text-grain">{{ __('landing.footer.account') }}</h2>
                <ul class="mt-2">
                    @auth
                        <li><a href="{{ route(auth()->user()->role->name.'.dashboard') }}" class="{{ $linkClass }}">{{ __('landing.nav.dashboard') }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="{{ $linkClass }}">{{ __('landing.nav.login') }}</a></li>
                        <li><a href="{{ route('register') }}" class="{{ $linkClass }}">{{ __('landing.nav.start') }}</a></li>
                        <li><a href="{{ route('login') }}" class="{{ $linkClass }}">{{ __('landing.footer.demo') }}</a></li>
                    @endauth
                </ul>
            </div>
        </div>
        <div class="mt-16 flex flex-col gap-6 border-t border-cream/20 pt-6 lg:flex-row lg:items-center lg:justify-between">
            <p class="max-w-[80ch] text-note text-cream/80">{{ __('landing.footer.note') }}</p>
            <div class="flex shrink-0 flex-wrap items-center gap-x-5" role="group" aria-label="{{ __('landing.nav.language') }}">
                <x-landing.language-switcher variant="list" tone="light" />
                <a href="#top" class="{{ $linkClass }}">{{ __('landing.footer.top') }}</a>
            </div>
        </div>
    </div>
</footer>
