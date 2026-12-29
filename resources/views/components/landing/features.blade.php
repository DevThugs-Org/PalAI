@php
    $backdrops = ['leaf-in-hand', 'paddy', 'aerial', 'golden'];
    $items = __('landing.features.items');
@endphp
<section id="features" class="landing-features lg:-scroll-mt-[72px]" data-features>
    <div class="landing-features-stage">
        <div class="mx-auto flex w-full max-w-[720px] flex-col justify-center px-5 pb-12 pt-24 md:px-8 lg:mr-0 lg:pb-8 lg:pt-[88px]">
            <h2 class="max-w-[30ch] text-[20px] font-semibold leading-snug text-cream">{{ __('landing.features.title') }}</h2>
            <ul class="mt-8 border-b border-cream/20 lg:mt-10">
                @foreach ($items as $index => $item)
                    <li class="border-t border-cream/20">
                        <button type="button" data-feature="{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                class="landing-feature w-full py-4 text-left font-display text-[clamp(1.75rem,min(3.2vw,5.2vh),2.875rem)] leading-[1.12] transition-colors duration-200 ease-field hover:text-cream">
                            {{ $item['title'] }}
                        </button>
                        <p data-feature-copy="{{ $index }}" @class(['max-w-[46ch] pb-5 text-body text-cream', 'hidden' => $index !== 0])>{{ $item['text'] }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 text-note text-cream/80">{{ __('landing.features.hint') }}</p>
        </div>
        <div class="relative flex items-center justify-center overflow-hidden bg-night py-14 lg:py-0">
            @foreach ($backdrops as $index => $name)
                <div data-feature-photo="{{ $index }}" @class(['landing-feature-photo absolute inset-0', 'is-active' => $index === 0])>
                    <x-landing.picture :name="$name" alt="" :grade="true" sizes="(min-width: 1024px) 50vw, 100vw" class="h-full w-full object-cover" />
                </div>
            @endforeach
            <x-landing.app-phone :tab="0" class="relative z-10 h-[640px] lg:h-[min(660px,calc(100vh-136px))] lg:translate-y-6" data-feature-phone />
        </div>
    </div>
</section>
