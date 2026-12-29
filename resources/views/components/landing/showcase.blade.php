@php
    $tabs = [
        'mapping' => ['icon' => 'map', 'letter' => 'A'],
        'disease' => ['icon' => 'scan', 'letter' => 'B'],
        'weather' => ['icon' => 'cloud-sun', 'letter' => 'C'],
        'reports' => ['icon' => 'chart', 'letter' => 'D'],
    ];
@endphp
<section id="showcase" class="scroll-mt-20 border-y border-line bg-white py-14 lg:py-20">
    <div class="landing-container">
        <h2 class="text-[28px] font-bold leading-tight text-ink md:text-[36px]" data-reveal>{{ __('landing.showcase.title') }}</h2>
        <p class="mt-2 max-w-150 text-[17px] leading-relaxed text-muted" data-reveal>{{ __('landing.showcase.lead') }}</p>

        <div class="mt-8 grid min-w-0 gap-6 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
            <div class="min-w-0" data-reveal>
                <div data-showcase-tabs role="tablist" aria-label="{{ __('landing.showcase.tabs_label') }}" class="grid max-w-full min-w-0 grid-cols-2 gap-2 lg:flex lg:flex-col">
                    @foreach ($tabs as $id => $tab)
                        <button type="button" role="tab" id="tab-{{ $id }}" data-showcase-tab="{{ $id }}"
                                aria-controls="panel-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                class="landing-tab flex min-h-14 w-full items-center gap-2.5 rounded-2xl border-2 border-line px-3 py-2 text-left transition-colors duration-150">
                            <span class="landing-tab-icon grid size-8 shrink-0 place-items-center rounded-lg bg-palai-100 text-palai-600">
                                <x-landing.icon :name="$tab['icon']" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="landing-tab-kicker block text-xs font-bold text-muted">{{ $tab['letter'] }}</span>
                                <span class="landing-tab-label block text-sm font-semibold leading-tight">{{ __('landing.showcase.'.$id.'.tab') }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="min-w-0" data-reveal style="--reveal-delay: 80ms">
                @foreach ($tabs as $id => $tab)
                    <div id="panel-{{ $id }}" role="tabpanel" aria-labelledby="tab-{{ $id }}" data-showcase-panel="{{ $id }}"
                             class="{{ $loop->first ? 'is-active' : '' }}">
                        <p class="text-sm font-semibold text-palai-600">{{ __('landing.showcase.'.$id.'.kicker') }}</p>
                        <h3 class="mt-2 text-[22px] font-bold text-ink">{{ __('landing.showcase.'.$id.'.title') }}</h3>
                        <p class="mt-2 leading-relaxed text-body">{{ __('landing.showcase.'.$id.'.text') }}</p>
                        <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                            @foreach (__('landing.showcase.'.$id.'.facts') as $fact)
                                <div class="rounded-2xl bg-palai-50 px-4 py-3">
                                    <dt class="text-[13px] font-medium text-muted">{{ $fact['label'] }}</dt>
                                    <dd class="mt-0.5 text-[17px] font-bold text-ink">{{ $fact['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach

                <div class="mt-6 overflow-hidden rounded-3xl border border-line bg-palai-50">
                    <div class="relative min-h-60 sm:min-h-80">
                        <div data-showcase-preview="mapping" class="is-active absolute inset-0">
                            <x-landing.picture name="rice-paddy" :alt="__('landing.showcase.mapping.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="h-full w-full object-cover" />
                            <div class="landing-grid-lines pointer-events-none absolute inset-0"></div>
                            <svg class="absolute inset-0 h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                <polygon points="18,16 82,12 86,84 16,88" fill="rgb(231 184 68 / 0.18)" stroke="#fff" stroke-width="1.8" stroke-dasharray="7 4" vector-effect="non-scaling-stroke" />
                            </svg>
                            <div class="absolute bottom-3 left-3 right-3 flex flex-wrap gap-2">
                                <x-landing.sample-badge>{{ __('landing.showcase.mapping.legend_boundary') }}</x-landing.sample-badge>
                                <x-landing.sample-badge>{{ __('landing.showcase.mapping.legend_grid') }}</x-landing.sample-badge>
                            </div>
                        </div>
                        <div data-showcase-preview="disease" class="absolute inset-0">
                            <x-landing.picture name="rice-leaf" :alt="__('landing.showcase.disease.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="h-full w-full object-cover" />
                            <div class="absolute bottom-4 left-4 right-4 rounded-2xl bg-white/95 p-4 shadow-soft">
                                <p class="text-sm font-bold text-ink">{{ __('landing.hero.phone_result') }}</p>
                                <p class="mt-1 text-sm text-body">{{ __('landing.showcase.disease.disclaimer') }}</p>
                            </div>
                        </div>
                        <div data-showcase-preview="weather" class="absolute inset-0">
                            <x-landing.picture name="rice-plants" :alt="__('landing.showcase.weather.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="h-full w-full object-cover" />
                            <div class="absolute bottom-4 left-4 rounded-2xl bg-white/95 px-4 py-3 shadow-soft">
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('landing.showcase.weather.facts.1.label') }}</p>
                                <p class="text-2xl font-extrabold text-ink">29.4 °C</p>
                            </div>
                        </div>
                        <div data-showcase-preview="reports" class="absolute inset-0 bg-palai-50 p-5">
                            <div class="flex items-center justify-between">
                                <p class="font-bold text-ink">{{ __('landing.showcase.reports.tab') }}</p>
                                <x-landing.sample-badge>{{ __('landing.sample') }}</x-landing.sample-badge>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                @foreach (__('landing.showcase.reports.facts') as $fact)
                                    <div class="rounded-2xl bg-white p-4 shadow-soft">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $fact['label'] }}</p>
                                        <p class="mt-2 text-2xl font-extrabold text-ink">{{ $fact['value'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-palai-700">
                                <x-landing.icon name="download" :size="16" />
                                {{ __('landing.showcase.reports.export') }}
                            </p>
                        </div>
                    </div>
                    <p class="border-t border-line bg-white px-4 py-3 text-sm text-muted">{{ __('landing.showcase.note') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
