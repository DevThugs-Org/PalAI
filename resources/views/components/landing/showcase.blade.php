@php
    $tabs = [
        'mapping' => ['icon' => 'map', 'letter' => 'A'],
        'disease' => ['icon' => 'scan', 'letter' => 'B'],
        'weather' => ['icon' => 'cloud-sun', 'letter' => 'C'],
        'reports' => ['icon' => 'chart', 'letter' => 'D'],
    ];
@endphp
<section id="showcase" class="relative z-10 bg-night py-20 text-cream lg:py-28">
    <div class="landing-container">
        <h2 class="landing-title max-w-[16ch]" data-reveal>{{ __('landing.showcase.title') }}</h2>
        <p class="mt-4 max-w-[48ch] text-[1.0625rem] leading-relaxed text-cream/85" data-reveal>{{ __('landing.showcase.lead') }}</p>

        <div class="mt-10 grid min-w-0 gap-8 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-12">
            <div class="min-w-0" data-reveal>
                <div data-showcase-tabs role="tablist" aria-label="{{ __('landing.showcase.tabs_label') }}" class="grid max-w-full min-w-0 grid-cols-2 gap-2 lg:flex lg:flex-col">
                    @foreach ($tabs as $id => $tab)
                        <button type="button" role="tab" id="tab-{{ $id }}" data-showcase-tab="{{ $id }}"
                                aria-controls="panel-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                class="landing-tab flex min-h-14 w-full items-center gap-2.5 rounded-2xl border px-3 py-2 text-left transition-colors duration-150">
                            <span class="landing-tab-icon grid size-8 shrink-0 place-items-center rounded-lg bg-white/10 text-grain">
                                <x-landing.icon :name="$tab['icon']" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="landing-tab-kicker block text-xs font-bold text-cream/60">{{ $tab['letter'] }}</span>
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
                        <p class="text-sm font-semibold text-grain">{{ __('landing.showcase.'.$id.'.kicker') }}</p>
                        <h3 class="landing-head mt-2">{{ __('landing.showcase.'.$id.'.title') }}</h3>
                        <p class="mt-2 leading-relaxed text-cream/85">{{ __('landing.showcase.'.$id.'.text') }}</p>
                        <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                            @foreach (__('landing.showcase.'.$id.'.facts') as $fact)
                                <div class="rounded-2xl bg-white/8 px-4 py-3">
                                    <dt class="text-[13px] font-medium text-cream/65">{{ $fact['label'] }}</dt>
                                    <dd class="mt-0.5 text-[17px] font-bold">{{ $fact['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach

                <div class="mt-6 overflow-hidden rounded-3xl border border-cream/15 bg-forest">
                    <div class="relative min-h-60 sm:min-h-80">
                        <div data-showcase-preview="mapping" class="is-active absolute inset-0">
                            <x-landing.picture name="rice-paddy" :alt="__('landing.showcase.mapping.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="landing-photo h-full w-full object-cover" />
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
                            <x-landing.picture name="rice-leaf" :alt="__('landing.showcase.disease.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="landing-photo h-full w-full object-cover" />
                            <div class="absolute bottom-4 left-4 right-4 rounded-2xl bg-paper/95 p-4 text-ink shadow-soft">
                                <p class="text-sm font-bold">{{ __('landing.hero.phone_result') }}</p>
                                <p class="mt-1 text-sm text-body">{{ __('landing.showcase.disease.disclaimer') }}</p>
                            </div>
                        </div>
                        <div data-showcase-preview="weather" class="absolute inset-0">
                            <x-landing.picture name="rice-plants" :alt="__('landing.showcase.weather.title')" sizes="(min-width: 1024px) 640px, calc(100vw - 2rem)" class="landing-photo h-full w-full object-cover" />
                            <div class="absolute bottom-4 left-4 rounded-2xl bg-paper/95 px-4 py-3 text-ink shadow-soft">
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('landing.showcase.weather.facts.1.label') }}</p>
                                <p class="text-2xl font-extrabold">29.4 °C</p>
                            </div>
                        </div>
                        <div data-showcase-preview="reports" class="absolute inset-0 bg-paper p-5 text-ink">
                            <div class="flex items-center justify-between">
                                <p class="font-bold">{{ __('landing.showcase.reports.tab') }}</p>
                                <x-landing.sample-badge>{{ __('landing.sample') }}</x-landing.sample-badge>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                @foreach (__('landing.showcase.reports.facts') as $fact)
                                    <div class="rounded-2xl bg-white p-4 shadow-soft">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $fact['label'] }}</p>
                                        <p class="mt-2 text-2xl font-extrabold">{{ $fact['value'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-leaf">
                                <x-landing.icon name="download" :size="16" />
                                {{ __('landing.showcase.reports.export') }}
                            </p>
                        </div>
                    </div>
                    <p class="border-t border-cream/15 bg-night px-4 py-3 text-sm text-cream/75">{{ __('landing.showcase.note') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
