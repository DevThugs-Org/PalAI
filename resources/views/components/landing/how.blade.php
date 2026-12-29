@php
    $icons = ['user-plus', 'map-pin', 'clipboard', 'chart'];
@endphp
<section id="how-it-works" class="scroll-mt-20 py-14 lg:py-20">
    <div class="landing-container">
        <h2 class="max-w-170 text-[28px] font-bold leading-tight text-ink md:text-[36px]" data-reveal>
            {{ __('landing.how.title') }}
        </h2>
        <p class="mt-2 max-w-160 text-[17px] leading-relaxed text-muted" data-reveal>
            {{ __('landing.how.lead') }}
        </p>

        <ol class="mt-8 grid gap-3 md:grid-cols-2 lg:grid-cols-4 lg:gap-4">
            @foreach (__('landing.how.steps') as $index => $step)
                <li class="relative" data-reveal style="--reveal-delay: {{ $index * 70 }}ms">
                    <div class="landing-preview-card flex h-full gap-4 p-4 lg:flex-col lg:p-5">
                        <div class="flex flex-col items-center lg:flex-row lg:gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-palai-600 text-white">
                                <x-landing.icon :name="$icons[$index]" :size="20" />
                            </span>
                            <span class="mt-2 text-[13px] font-bold text-muted lg:mt-0">{{ __('landing.how.step') }} {{ $index + 1 }}</span>
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <h3 class="text-[18px] font-bold text-ink">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-[15px] leading-relaxed text-body">{{ $step['text'] }}</p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
