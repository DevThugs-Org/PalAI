<section class="landing-below pt-14 lg:pt-16">
    <div class="landing-container">
        <div class="rounded-3xl border border-line bg-white p-6 text-center shadow-soft md:p-10" data-reveal>
            <h2 class="text-[26px] font-bold leading-tight text-ink md:text-[32px]">{{ __('landing.cta.title') }}</h2>
            <p class="mx-auto mt-2 max-w-120 text-base leading-relaxed text-muted">{{ __('landing.cta.lead') }}</p>
            <div class="mx-auto mt-6 flex max-w-120 flex-col gap-2 sm:flex-row sm:justify-center">
                @auth
                    <x-landing.button :href="route(auth()->user()->role->name.'.dashboard')" size="lg" icon="arrow-right">{{ __('landing.nav.dashboard') }}</x-landing.button>
                @else
                    <x-landing.button :href="route('register')" size="lg">{{ __('landing.cta.create') }}</x-landing.button>
                    <x-landing.button :href="route('login')" variant="secondary" size="lg">{{ __('landing.cta.sign_in') }}</x-landing.button>
                @endauth
            </div>
        </div>
    </div>
</section>
