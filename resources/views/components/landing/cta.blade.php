@php
    $dashboard = auth()->check() ? route(auth()->user()->role->name.'.dashboard') : null;
    $sentences = preg_split('/(?<=\.)\s+/', __('landing.cta.title')) ?: [__('landing.cta.title')];
@endphp
<section id="start" class="relative z-10 h-[max(940px,115svh)] overflow-hidden bg-cream text-forest sm:h-[clamp(880px,115svh,1180px)]" data-cta>
    <div class="absolute inset-x-0 bottom-0 h-[78%] w-full sm:h-full">
        <x-landing.picture name="harvest" alt="" :grade="true" sizes="100vw"
            class="landing-cta-photo h-full w-full object-cover object-[80%_100%]" />
    </div>
    <div class="relative mx-auto flex max-w-360 flex-col items-center px-5 pt-20 text-center md:px-8 md:pt-28">
        <h2 class="text-scene">
            <span class="sr-only">{{ __('landing.cta.title') }}</span>
            <span aria-hidden="true">
                @foreach ($sentences as $sentence)
                    <span class="block text-balance">{{ $sentence }}</span>
                @endforeach
            </span>
        </h2>
        <p class="mt-5 text-lead font-medium">{{ __('landing.cta.text') }}</p>
        <div class="mt-7 flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row">
            @if ($dashboard)
                <x-landing.button :href="$dashboard" variant="forest" size="lg" icon="arrow-right">{{ __('landing.nav.dashboard') }}</x-landing.button>
            @else
                <x-landing.button :href="route('register')" variant="forest" size="lg" icon="arrow-right">{{ __('landing.cta.start') }}</x-landing.button>
                <x-landing.button :href="route('login')" variant="outline-dark" size="lg">
                    {{ __('landing.cta.demo') }}
                    <x-landing.icon name="arrow-up-right" :size="20" class="transition-transform duration-150 ease-field group-hover/button:-translate-y-0.5 group-hover/button:translate-x-0.5" />
                </x-landing.button>
            @endif
        </div>
    </div>
</section>
