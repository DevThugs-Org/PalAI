<section id="benefits" class="relative z-10 bg-cream" data-benefits>
    <div class="mx-auto grid max-w-content gap-10 px-5 py-24 md:px-8 md:py-36 lg:grid-cols-12 lg:gap-8">
        <div class="bg-cream lg:sticky lg:top-22 lg:col-span-6 lg:self-start">
            <h2 class="max-w-[16ch] font-display text-title text-forest">{{ __('landing.benefits.title') }}</h2>
            <div class="landing-bowl mx-auto mt-2 aspect-square w-[min(88%,58vh)] bg-cream" data-bowl>
                <x-landing.picture name="bowl" :alt="__('landing.benefits.bowlAlt')" fit="contain" sizes="(min-width: 1024px) 40vw, 80vw"
                    class="landing-cutout h-full w-full object-contain" />
            </div>
        </div>
        <ul class="lg:col-span-5 lg:col-start-8 lg:pt-[12vh]">
            @foreach (__('landing.benefits.items') as $item)
                <li class="border-t border-line py-8 md:py-10 lg:py-[6.5vh]">
                    <h3 class="font-display text-head text-forest">{{ $item['title'] }}</h3>
                    <p class="mt-3 max-w-[48ch] text-body">{{ $item['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
