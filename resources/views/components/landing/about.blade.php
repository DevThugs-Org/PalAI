@php
    $words = preg_split('/\s+/', __('landing.about.statement')) ?: [];
@endphp
<section id="about" class="landing-about">
    <div class="mx-auto max-w-content px-5 py-24 md:px-8 md:py-36">
        <h2 class="sr-only">{{ __('landing.nav.about') }} PalAI</h2>
        <p class="max-w-[25ch] text-title text-forest" data-about-statement>
            <span class="sr-only">{{ __('landing.about.statement') }}</span>
            <span aria-hidden="true">
                @foreach ($words as $index => $word)
                    <span class="landing-about-word" data-about-word data-from="{{ $index / max(1, count($words)) }}">{{ $word }}</span>@if (! $loop->last) {{ ' ' }}@endif
                @endforeach
            </span>
        </p>

        <div class="mt-16 grid gap-12 md:mt-24 lg:grid-cols-12 lg:gap-8">
            <div class="-mx-5 overflow-hidden md:-mx-8 lg:col-span-7 lg:mr-0 lg:ml-[min(-2rem,calc((1440px-100vw)/2-2rem))]" data-parallax>
                <x-landing.picture name="farmer" :alt="__('landing.about.portraitAlt')" :grade="true" sizes="(min-width: 1024px) 58vw, 100vw"
                    class="landing-portrait aspect-4/5 w-full object-cover object-[50%_30%] md:aspect-5/4 lg:aspect-7/8 lg:max-h-215" />
            </div>
            <div class="flex flex-col justify-end gap-12 lg:col-span-4 lg:col-start-9">
                <div>
                    <h3 class="text-head text-forest">{{ __('landing.about.farmerTitle') }}</h3>
                    <p class="mt-3 max-w-[48ch] text-body">{{ __('landing.about.farmerText') }}</p>
                </div>
                <div>
                    <h3 class="text-head text-forest">{{ __('landing.about.orgTitle') }}</h3>
                    <p class="mt-3 max-w-[48ch] text-body">{{ __('landing.about.orgText') }}</p>
                </div>
                <p class="border-t border-line pt-5 text-note font-medium text-moss">{{ __('landing.about.note') }}</p>
            </div>
        </div>
    </div>
</section>
