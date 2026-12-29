<section id="features" class="scroll-mt-20 pb-14 lg:pb-20">
    <div class="landing-container">
        <h2 class="max-w-160 text-[28px] font-bold leading-tight text-ink md:text-[36px]" data-reveal>
            {{ __('landing.products.title') }}
        </h2>
        <p class="mt-2 max-w-160 text-[17px] leading-relaxed text-muted" data-reveal>
            {{ __('landing.products.lead') }}
        </p>

        <div class="mt-7 grid gap-5 md:grid-cols-2 lg:gap-6">
            <article class="landing-preview-card flex h-full flex-col overflow-hidden" data-reveal>
                <div class="relative h-80 overflow-hidden bg-palai-100 sm:h-90 md:h-85">
                    <x-landing.picture name="rice-leaf" :alt="__('landing.hero.leaf_alt')" sizes="(min-width: 1024px) 540px, (min-width: 768px) 45vw, calc(100vw - 2rem)" class="h-full w-full object-cover" />
                    <span class="absolute left-3 top-3 max-w-[calc(100%-1.5rem)] rounded-full bg-white/95 px-2.5 py-1 text-[13px] font-semibold text-grain-ink ring-1 ring-line">{{ __('landing.sample_short') }}</span>
                    <div class="absolute bottom-4 right-4">
                        <x-landing.phone size="md" />
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-5 md:p-6">
                    <p class="text-sm font-semibold text-palai-600">{{ __('landing.products.health_eyebrow') }}</p>
                    <h3 class="mt-2 text-[22px] font-bold text-ink">{{ __('landing.products.health_title') }}</h3>
                    <p class="mt-2 leading-relaxed text-body">{{ __('landing.products.health_text') }}</p>
                    <ul class="mt-4 grid gap-2.5">
                        @foreach (__('landing.products.health_points') as $index => $point)
                            <li class="flex items-center gap-3 text-[15px] font-medium text-ink">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-palai-100 text-palai-600">
                                    <x-landing.icon :name="['camera', 'scan', 'info', 'clipboard'][$index]" :size="16" />
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-6">
                        <x-landing.button href="#showcase" class="w-full" icon="arrow-right">{{ __('landing.products.health_cta') }}</x-landing.button>
                    </div>
                </div>
            </article>

            <article class="landing-preview-card flex h-full flex-col overflow-hidden" data-reveal style="--reveal-delay: 80ms">
                <div class="relative h-80 overflow-hidden bg-palai-800 sm:h-90 md:h-85">
                    <x-landing.picture name="rice-plants" :alt="__('landing.hero.records_alt')" sizes="(min-width: 1024px) 540px, (min-width: 768px) 45vw, calc(100vw - 2rem)" class="h-full w-full object-cover" />
                    <div class="landing-grid-lines pointer-events-none absolute inset-0"></div>
                    <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        <polygon points="16,18 84,14 88,82 14,86" fill="rgb(255 255 255 / 0.12)" stroke="#fff" stroke-width="1.6" stroke-dasharray="6 4" vector-effect="non-scaling-stroke" />
                    </svg>
                    <span class="absolute left-3 top-3 max-w-[calc(100%-1.5rem)] rounded-full bg-palai-900/75 px-2.5 py-1 text-[13px] font-semibold text-white">{{ __('landing.hero.phone_boundary') }} · {{ __('landing.sample_short') }}</span>
                    <div class="absolute bottom-4 left-4 rounded-2xl bg-white/95 px-3 py-2 shadow-soft">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">{{ __('landing.hero.phone_area') }}</p>
                        <p class="text-sm font-bold text-ink">1.24 ha · {{ __('landing.hero.phone_verified') }}</p>
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-5 md:p-6">
                    <p class="text-sm font-semibold text-palai-600">{{ __('landing.products.records_eyebrow') }}</p>
                    <h3 class="mt-2 text-[22px] font-bold text-ink">{{ __('landing.products.records_title') }}</h3>
                    <p class="mt-2 leading-relaxed text-body">{{ __('landing.products.records_text') }}</p>
                    <ul class="mt-4 grid gap-2.5">
                        @foreach (__('landing.products.records_points') as $index => $point)
                            <li class="flex items-center gap-3 text-[15px] font-medium text-ink">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-palai-100 text-palai-600">
                                    <x-landing.icon :name="['map', 'calendar', 'receipt', 'cloud-sun'][$index]" :size="16" />
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-6">
                        <x-landing.button href="#showcase" variant="secondary" class="w-full" icon="arrow-right">{{ __('landing.products.records_cta') }}</x-landing.button>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>
