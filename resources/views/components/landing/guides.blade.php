@php
    $items = __('landing.guides.items');
    $scopes = __('landing.guides.scopes');
    $tips = __('landing.guides.tips');
@endphp
<section id="guides" class="relative z-10 overflow-x-clip bg-cream">
    <div class="mx-auto max-w-content px-5 pt-24 md:px-8 md:pt-36">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
            <h2 class="text-title text-forest lg:col-span-7">{{ __('landing.guides.title') }}</h2>
            <p class="max-w-[48ch] text-body lg:col-span-4 lg:col-start-9">{{ __('landing.guides.text') }}</p>
        </div>

        <ul class="mt-12 border-b border-line md:mt-16">
            @foreach ($items as $index => $guide)
                <li class="border-t border-line">
                    <div class="grid gap-x-8 gap-y-2 py-6 md:grid-cols-[1.3fr_1fr] md:items-center md:py-8">
                        <span lang="ceb" class="font-display text-head text-forest">{{ $guide['title'] }}</span>
                        <span class="text-[16px] leading-snug text-moss">{{ $scopes[$index] }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-note text-moss">{{ __('landing.guides.languageNote') }}</p>
    </div>

    <div class="mx-auto mt-20 grid max-w-content lg:mt-28 lg:grid-cols-12 lg:gap-8">
        <div class="flex flex-col justify-center px-5 pb-14 md:px-8 lg:col-span-5 lg:py-20">
            <h3 class="text-title text-forest">{{ __('landing.guides.tipsTitle') }}</h3>
            <dl class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-1">
                @foreach ($tips as $tip)
                    <div>
                        <dt class="text-[20px] font-bold leading-snug text-forest">{{ $tip['title'] }}</dt>
                        <dd class="mt-1 text-body">{{ $tip['text'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <div class="overflow-hidden lg:col-span-7 lg:mr-[min(0px,calc((1440px-100vw)/2))]" data-parallax>
            <x-landing.picture name="leaf-in-hand" :alt="__('landing.guides.tipsAlt')" :grade="true" sizes="(min-width: 1024px) 58vw, 100vw"
                class="landing-guides-photo aspect-5/4 h-full w-full object-cover object-[50%_48%] lg:aspect-auto lg:min-h-180" />
        </div>
    </div>
</section>

