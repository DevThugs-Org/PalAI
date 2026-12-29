@php
    $photos = ['rice-leaf', 'rice-paddy', 'rice-plants', 'rice-terraces'];
    $steps = __('landing.how.steps');
@endphp
<section id="how-it-works" class="landing-how relative z-10" data-how>
    <div class="landing-how-stage">
        <div class="landing-container grid gap-8 py-16 lg:h-full lg:grid-cols-2 lg:items-center lg:py-20">
            <div>
                <h2 class="landing-title max-w-[16ch] text-forest">{{ __('landing.how.title') }}</h2>
                <p class="mt-4 max-w-[42ch] text-[1.0625rem] leading-relaxed text-body">{{ __('landing.how.lead') }}</p>

                <ol class="relative mt-8">
                    @foreach ($steps as $index => $step)
                        <li class="landing-how-step {{ $index === 0 ? 'is-active' : '' }} border-t border-line py-5" data-how-step="{{ $index }}">
                            <p class="text-[15px] font-semibold text-husk">{{ __('landing.how.step') }} {{ $index + 1 }}</p>
                            <h3 class="landing-head mt-2 text-forest">{{ $step['title'] }}</h3>
                            <p class="mt-3 max-w-[44ch] text-[1.0625rem] leading-relaxed text-body">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-6 hidden lg:block">
                    <div class="h-0.5 bg-line">
                        <div class="landing-how-progress h-full bg-leaf" data-how-progress></div>
                    </div>
                    <div class="mt-2 flex justify-between" role="group" aria-label="{{ __('landing.how.title') }}">
                        @foreach ($steps as $index => $step)
                            <button type="button" class="min-h-11 min-w-11 text-sm font-semibold text-moss" data-how-jump="{{ $index }}" aria-label="{{ __('landing.how.step') }} {{ $index + 1 }}">
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="relative hidden min-h-[420px] overflow-hidden lg:block">
                @foreach ($photos as $index => $photo)
                    <div class="landing-feature-photo absolute inset-0 {{ $index === 0 ? 'is-active' : '' }}" data-how-photo="{{ $index }}">
                        <x-landing.picture :name="$photo" :alt="$steps[$index]['title']" sizes="(min-width: 1024px) 46vw, 100vw" class="landing-photo h-full w-full object-cover" />
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
