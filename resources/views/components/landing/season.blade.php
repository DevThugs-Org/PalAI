@php
    $stages = __('landing.season.stages');
    $photos = ['stage-seedling', 'stage-tillering', 'stage-reproductive', 'stage-ripening', 'stage-harvested'];
@endphp
<section id="how" class="landing-season -scroll-mt-18" data-season>
    <div class="landing-season-stage">
        <div class="absolute inset-x-0 top-16 mx-auto aspect-square w-[min(100vw,46svh)] bg-cream md:w-[min(86vw,56svh)] lg:inset-y-0 lg:left-auto lg:right-[2vw] lg:my-auto lg:w-[min(58vw,96vh)]">
            @foreach ($photos as $index => $name)
                <div data-season-photo="{{ $index }}" @class(['landing-season-photo', 'is-active' => $index === 0])>
                    <x-landing.picture :name="$name" :alt="$stages[$index]['stage']" fit="contain" sizes="(min-width: 1024px) 58vw, 86vw"
                        class="landing-cutout h-full w-full object-contain" />
                </div>
            @endforeach
        </div>

        <div class="relative mx-auto flex h-full max-w-content flex-col justify-end px-5 pb-6 md:px-8 lg:pb-10 lg:pt-26">
            <h2 class="landing-season-kicker hidden max-w-[30ch] text-[19px] font-semibold leading-snug text-forest lg:block lg:text-[20px]">{{ __('landing.season.title') }}</h2>
            <div class="lg:my-auto">
                <h2 class="landing-season-kicker mb-3 text-[15px] font-semibold text-moss lg:hidden">{{ __('landing.season.title') }}</h2>
                <ol class="grid max-w-155 lg:max-w-[42vw]">
                    @foreach ($stages as $index => $stage)
                        <li data-season-step="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                            @class(['landing-season-copy col-start-1 row-start-1', 'is-active' => $index === 0])>
                            <p class="text-[17px] font-semibold text-husk">{{ $stage['stage'] }}</p>
                            <h3 class="mt-2 font-display text-[clamp(2.25rem,min(5.6vw,9vh),5.25rem)] leading-[1.04] text-forest">{{ $stage['title'] }}</h3>
                            <p class="mt-4 max-w-[44ch] text-lead">{{ $stage['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="mt-5 lg:max-w-[42vw]">
                <div class="h-0.5 bg-line">
                    <div class="landing-season-progress h-full bg-leaf" data-season-progress></div>
                </div>
                <div class="flex justify-between" role="group" aria-label="{{ __('landing.season.label') }}">
                    @foreach ($stages as $index => $stage)
                        <button type="button" data-season-jump="{{ $index }}" aria-label="{{ $stage['stage'] }}"
                                @if ($index === 0) aria-current="step" @endif
                                class="flex h-11 min-w-11 items-center whitespace-nowrap text-[14px] first:justify-start last:justify-end md:text-[15px] {{ $index === 0 ? 'font-bold text-forest' : 'font-medium text-moss hover:text-forest' }}">
                            <span class="hidden sm:inline">{{ $stage['stage'] }}</span>
                            <span class="mx-auto sm:hidden">{{ $index + 1 }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
