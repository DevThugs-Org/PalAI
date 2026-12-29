@php
    $dashboard = auth()->check() ? route(auth()->user()->role->name.'.dashboard') : null;
@endphp
<section id="home" class="scroll-mt-20">
    <div class="landing-container grid items-center gap-6 pb-10 pt-5 sm:gap-8 sm:pb-12 sm:pt-7 lg:grid-cols-[minmax(0,1.02fr)_minmax(0,1fr)] lg:gap-10 lg:pb-16 lg:pt-12">
        <div class="min-w-0">
            <h1 class="text-[32px] font-extrabold leading-[1.08] tracking-tight text-ink min-[360px]:text-[34px] min-[390px]:text-[38px] md:text-[48px] lg:text-[54px]">
                {{ __('landing.hero.title') }}
            </h1>
            <p class="mt-3 max-w-140 text-[16px] leading-relaxed text-body min-[390px]:text-[17px] md:mt-4 md:text-[19px]">
                {{ __('landing.hero.lead') }}
            </p>
            <div class="mt-5 flex flex-col gap-2.5 sm:mt-7 sm:flex-row sm:gap-3">
                @if ($dashboard)
                    <x-landing.button :href="$dashboard" size="lg" icon="arrow-right" class="w-full sm:w-auto">{{ __('landing.nav.dashboard') }}</x-landing.button>
                @else
                    <x-landing.button :href="route('register')" size="lg" icon="arrow-right" class="w-full sm:w-auto">{{ __('landing.hero.primary') }}</x-landing.button>
                @endif
                <x-landing.button href="#features" variant="secondary" size="lg" class="w-full sm:w-auto">{{ __('landing.hero.secondary') }}</x-landing.button>
            </div>
            <ul class="mt-5 flex flex-col gap-2.5 text-sm font-medium text-body sm:mt-6 sm:flex-row sm:gap-6">
                <li class="inline-flex items-center gap-2">
                    <x-landing.icon name="leaf" :size="18" class="text-palai-600" />
                    {{ __('landing.hero.point_languages') }}
                </li>
                <li class="inline-flex items-center gap-2">
                    <x-landing.icon name="users" :size="18" class="text-palai-600" />
                    {{ __('landing.hero.point_associations') }}
                </li>
            </ul>
        </div>

        <div class="relative h-85 w-full min-[390px]:h-95 sm:h-115 lg:h-140">
            <figure class="absolute inset-0 overflow-hidden rounded-3xl bg-palai-800 shadow-soft sm:rounded-[28px]">
                <x-landing.picture name="hero-rice-field" :alt="__('landing.hero.image_alt')" :widths="[640, 720, 800, 1200, 1600]" sizes="(min-width: 1024px) 540px, calc(100vw - 2rem)" :priority="true" class="h-full w-full object-cover object-[center_42%]" />
                <figcaption class="absolute right-3 top-3 sm:right-4 sm:top-4">
                    <x-landing.sample-badge>{{ __('landing.photo_note') }}</x-landing.sample-badge>
                </figcaption>
                <div class="landing-float absolute bottom-3 left-3 sm:bottom-4 sm:left-4">
                    <x-landing.phone size="sm" :eager="true" />
                </div>
            </figure>
        </div>
    </div>
</section>
