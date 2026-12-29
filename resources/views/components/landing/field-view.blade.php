<section id="field-view" class="relative z-10 overflow-x-clip bg-forest text-cream">
    <div class="mx-auto max-w-content px-5 py-24 md:px-8 md:py-36">
        <h2 class="max-w-[18ch] text-scene">{{ __('landing.field.title') }}</h2>
        <p class="mt-6 max-w-[54ch] text-lead text-cream">{{ __('landing.field.text') }}</p>

        <div class="mt-12 grid items-end gap-10 md:mt-16 md:grid-cols-[auto_minmax(0,1fr)] md:gap-x-12 lg:grid-cols-[minmax(0,1fr)_auto] lg:gap-x-6" data-showcase>
            <div class="landing-showcase-board origin-bottom md:col-span-2 lg:col-span-1 lg:origin-bottom-left" data-showcase-board>
                <x-landing.drone-board />
            </div>
            <div class="landing-showcase-phone flex justify-center" data-showcase-phone>
                <x-landing.app-phone :tab="2" class="h-155" />
            </div>
            <p class="max-w-[78ch] text-note text-cream/85 md:self-center lg:col-span-2">{{ __('landing.field.note') }}</p>
        </div>
    </div>
</section>
