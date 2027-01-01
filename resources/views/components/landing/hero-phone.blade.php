@php
    $disease = __('landing.diseases.blast');
@endphp
<div data-hero-phone-loop>
    <x-landing.phone-frame :label="__('landing.hero.previewLabel')" class="h-154 lg:h-[min(616px,calc(100vh-140px))]">
        <div class="flex min-h-0 flex-1 flex-col px-3">
            <div class="relative min-h-0 flex-1 overflow-hidden rounded-2xl bg-forest">
                <x-landing.picture name="disease-blast" alt="" :priority="true" sizes="300px" class="absolute inset-0 h-full w-full object-cover object-[50%_60%]" />
                <div class="pointer-events-none absolute inset-0" data-hero-scan hidden>
                    <div class="landing-scan-line h-0.5 bg-grain"></div>
                </div>
            </div>
            <div class="relative h-65.5 shrink-0 px-2 pt-4" data-hero-phase-wrap>
                <div data-hero-phase="0">
                    <x-landing.icon name="scan-line" :size="28" class="text-leaf" />
                    <p class="mt-3 text-[20px] font-bold leading-snug text-forest">{{ __('landing.hero.analyzing') }}</p>
                </div>
                <div data-hero-phase="1" hidden>
                    <p class="text-[13px] font-semibold text-husk">{{ __('landing.app.result') }}</p>
                    <p class="mt-0.5 text-[22px] font-bold leading-tight text-forest">{{ __('health.leaf_blast') }}</p>
                    <p class="mt-3 text-[13px] font-semibold text-moss">{{ __('landing.app.signs') }}</p>
                    <ul class="mt-1.5 space-y-2 text-[14px] leading-snug">
                        @foreach ($disease['signs'] as $sign)
                            <li class="border-l-2 border-grain pl-3">{{ $sign }}</li>
                        @endforeach
                    </ul>
                </div>
                <div data-hero-phase="2" hidden>
                    <p class="text-[20px] font-bold leading-tight text-forest">{{ __('landing.guidance.now') }}</p>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($disease['now'] as $index => $step)
                            <li class="flex gap-2.5 text-[14px] leading-snug">
                                <span class="landing-check mt-px h-5 w-5 shrink-0 {{ $index < 2 ? 'is-checked' : '' }}">
                                    @if ($index < 2)<x-landing.icon name="check" :size="12" stroke="3" />@endif
                                </span>
                                {{ $step }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </x-landing.phone-frame>
</div>
