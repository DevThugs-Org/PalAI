@php
    $photos = ['rice-leaf', 'rice-paddy', 'rice-plants', 'rice-terraces'];
    $items = __('landing.products.items');
@endphp
<section id="features" class="relative z-10 bg-forest text-cream" data-features>
    <div class="lg:grid lg:grid-cols-2">
        <div class="landing-container flex flex-col justify-center py-16 lg:mr-0 lg:max-w-none lg:py-24 lg:pl-[max(2rem,calc((100vw-90rem)/2+2rem))] lg:pr-12">
            <h2 class="max-w-[28ch] text-[1.25rem] font-semibold leading-snug text-cream">{{ __('landing.products.title') }}</h2>
            <p class="mt-3 max-w-[46ch] text-[1.0625rem] leading-relaxed text-cream/85">{{ __('landing.products.lead') }}</p>
            <ul class="mt-8 border-b border-cream/20">
                @foreach ($items as $index => $item)
                    <li class="border-t border-cream/20">
                        <button type="button" class="landing-feature landing-head w-full py-4 text-left" data-feature="{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                            {{ $item['title'] }}
                        </button>
                        <p class="max-w-[46ch] pb-5 text-[1.0625rem] leading-relaxed text-cream {{ $index === 0 ? '' : 'hidden' }}" data-feature-copy="{{ $index }}">{{ $item['text'] }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 text-[0.9375rem] text-cream/80">{{ __('landing.products.hint') }}</p>
            <div class="mt-6">
                <x-landing.button href="#showcase" variant="grain" icon="arrow-right">{{ __('landing.products.health_cta') }}</x-landing.button>
            </div>
        </div>
        <div class="relative min-h-[420px] overflow-hidden bg-night lg:min-h-[720px]">
            @foreach ($photos as $index => $photo)
                <div class="landing-feature-photo absolute inset-0 {{ $index === 0 ? 'is-active' : '' }}" data-feature-photo="{{ $index }}">
                    <x-landing.picture :name="$photo" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="landing-photo h-full w-full object-cover" />
                </div>
            @endforeach
            <div class="absolute inset-0 bg-night/35" aria-hidden="true"></div>
            <div class="relative flex h-full items-center justify-center px-5 py-12">
                <x-landing.phone size="lg" />
            </div>
        </div>
    </div>
</section>
