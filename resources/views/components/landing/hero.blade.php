@php
    $dashboard = auth()->check() ? route(auth()->user()->role->name.'.dashboard') : null;
    $words = preg_split('/\s+/', __('landing.hero.display_title')) ?: [];
@endphp
<section id="top" class="landing-hero" data-hero>
    <div class="landing-hero-media" data-hero-media>
        <x-landing.picture name="hero-dawn" alt="" :priority="true" :grade="true" sizes="100vw" class="h-full w-full object-cover object-[58%_50%] lg:object-center" />
    </div>
    <div class="absolute inset-0 bg-night/45 lg:bg-night/20" aria-hidden="true"></div>

    <div class="relative mx-auto flex h-full max-w-360 flex-col gap-8 px-5 pt-25 md:px-8 md:pt-34 lg:grid lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end lg:gap-12 lg:pb-[max(40px,8vh)] lg:pt-18">
        <div class="landing-hero-copy" data-hero-copy>
            <h1 class="max-w-[13ch] text-hero text-cream">
                <span class="sr-only">{{ __('landing.hero.display_title') }}</span>
                <span aria-hidden="true">
                    @foreach ($words as $index => $word)
                        <span class="landing-hero-word" style="--word-index: {{ $index }}">{{ $word }}</span>@if (! $loop->last) {{ ' ' }}@endif
                    @endforeach
                </span>
            </h1>
            <p class="mt-5 max-w-[46ch] text-lead text-cream md:mt-7">{{ __('landing.hero.text') }}</p>
            <div class="mt-6 flex flex-col gap-1.5 sm:flex-row sm:items-center sm:gap-7 md:mt-9">
                @if ($dashboard)
                    <x-landing.button :href="$dashboard" variant="grain" size="lg" icon="arrow-right">{{ __('landing.nav.dashboard') }}</x-landing.button>
                @else
                    <x-landing.button :href="route('register')" variant="grain" size="lg" icon="arrow-right">{{ __('landing.hero.start') }}</x-landing.button>
                @endif
                <a href="#how" class="group/button inline-flex h-12 items-center justify-center gap-2 whitespace-nowrap text-[17px] font-semibold text-cream underline decoration-cream/40 decoration-2 underline-offset-8 hover:decoration-grain">
                    {{ __('landing.hero.how') }}
                    <x-landing.icon name="arrow-down" :size="20" class="transition-transform duration-150 ease-field group-hover/button:translate-y-0.5" />
                </a>
            </div>
        </div>
        <div class="landing-hero-phone flex min-h-0 justify-center lg:justify-end xl:pr-8" data-hero-phone>
            <x-landing.hero-phone />
        </div>
    </div>
</section>
