@php
    $plots = [
        ['points' => '535,292 668,380 480,533 380,520 362,455', 'index' => 0],
        ['points' => '568,280 650,233 808,315 735,398', 'index' => 4],
        ['points' => '482,540 680,394 748,440 715,480 525,604', 'index' => 5],
        ['points' => '535,615 765,460 812,490 590,655 550,682', 'index' => 3],
        ['points' => '552,705 825,508 888,560 880,590 690,745 562,745', 'index' => 5],
        ['points' => '660,215 710,152 870,205 822,300', 'index' => 3],
        ['points' => '775,398 845,316 1000,370 1000,400 940,425', 'index' => 4],
        ['points' => '852,300 905,214 1080,287 1010,352', 'index' => 4],
        ['points' => '912,180 960,147 1122,240 1105,282 1075,278', 'index' => 1],
        ['points' => '314,240 430,141 565,185 460,282', 'index' => 5],
        ['points' => '147,185 245,126 362,170 270,250', 'index' => 4],
        ['points' => '774,420 1040,406 1030,470 960,520 870,510', 'index' => 3],
        ['points' => '964,590 1060,476 1138,540 1000,645', 'index' => 5],
        ['points' => '1016,660 1150,556 1213,600 1075,712', 'index' => 4],
        ['points' => '272,580 375,533 490,560 505,605 332,660', 'index' => 2],
        ['points' => '1122,350 1165,286 1325,400 1290,480', 'index' => 4],
    ];
    $colors = ['#b5532e', '#d98f3b', '#e7c95a', '#8fb550', '#3e8a4a', '#1f5f38'];
    $areas = [
        ['points' => $plots[0]['points'], 'color' => '#d9542b', 'x' => 540, 'y' => 400],
        ['points' => $plots[8]['points'], 'color' => '#e7b844', 'x' => 1015, 'y' => 212],
    ];
    $markers = [['x' => 448, 'y' => 468], ['x' => 418, 'y' => 424]];
    $fieldAreas = __('landing.field.areas');
@endphp
<div role="group" aria-label="{{ __('landing.field.boardLabel') }}" data-drone-board>
    <div class="landing-device">
        <div class="overflow-hidden rounded-[14px] bg-paper text-ink">
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-line px-4 py-3 md:px-5">
                <div>
                    <p class="text-[16px] font-bold leading-tight text-forest">{{ __('landing.field.board') }}</p>
                    <p class="text-[13px] text-moss">Riverside Plot. {{ __('landing.field.survey') }}</p>
                </div>
                <div class="-mx-1 grid w-[calc(100%+0.5rem)] grid-cols-3 gap-1 rounded-xl bg-cream p-1 sm:mx-0 sm:flex sm:w-auto" role="group" aria-label="{{ __('landing.field.layerLabel') }}">
                    @foreach (__('landing.field.layers') as $index => $label)
                        <button type="button" data-drone-layer="{{ $index }}" aria-pressed="{{ $index === 2 ? 'true' : 'false' }}"
                                class="h-11 whitespace-nowrap rounded-lg px-1.5 text-[13px] font-semibold sm:px-3 md:text-[14px] {{ $index === 2 ? 'bg-forest text-cream' : 'text-forest hover:bg-line' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid md:grid-cols-[minmax(0,1fr)_264px]">
                <div>
                    <div class="relative aspect-4/3 overflow-hidden bg-forest">
                        <x-landing.picture name="aerial" :alt="__('landing.field.imageAlt')" :grade="true" sizes="(min-width: 1024px) 60vw, 100vw"
                            class="absolute inset-0 h-full w-full object-cover" data-drone-photo />
                        <svg viewBox="0 0 1376 768" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 h-full w-full" data-drone-overlay>
                            <g data-drone-index class="opacity-0 transition-opacity duration-200 ease-field">
                                @foreach ($plots as $plot)
                                    <polygon points="{{ $plot['points'] }}" fill="{{ $colors[$plot['index']] }}" />
                                @endforeach
                            </g>
                            <g data-drone-boundaries fill="none" stroke="#fbf8f0" stroke-width="3" stroke-linejoin="round" opacity="0.9">
                                @foreach ($plots as $plot)
                                    <polygon points="{{ $plot['points'] }}" />
                                @endforeach
                            </g>
                            <g data-drone-areas>
                                @foreach ($areas as $index => $area)
                                    <g role="button" tabindex="0" data-drone-area="{{ $index }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                       aria-label="{{ __('landing.field.areaName') }} {{ ['A', 'B'][$index] }}: {{ $fieldAreas[$index]['priority'] }}" class="cursor-pointer">
                                        <polygon points="{{ $area['points'] }}" fill="{{ $area['color'] }}" fill-opacity="{{ $index === 0 ? '0.55' : '0.3' }}"
                                                 stroke="{{ $area['color'] }}" stroke-width="{{ $index === 0 ? '8' : '5' }}" stroke-linejoin="round" />
                                        <circle cx="{{ $area['x'] }}" cy="{{ $area['y'] }}" r="34" fill="#0c1a12" />
                                        <text x="{{ $area['x'] }}" y="{{ $area['y'] + 12 }}" text-anchor="middle" font-size="34" font-weight="700" fill="#f4eedf">{{ ['A', 'B'][$index] }}</text>
                                    </g>
                                @endforeach
                            </g>
                            <g data-drone-markers>
                                @foreach ($markers as $marker)
                                    <circle cx="{{ $marker['x'] }}" cy="{{ $marker['y'] }}" r="13" fill="#fbf8f0" stroke="#236b3b" stroke-width="7" />
                                @endforeach
                            </g>
                        </svg>
                        <p class="absolute bottom-3 left-3 rounded-lg bg-night px-3 py-1.5 text-[12px] font-medium text-cream">{{ __('landing.sample') }}</p>
                    </div>
                    <div class="flex min-h-15 flex-wrap items-center gap-x-6 gap-y-1 border-t border-line px-4 py-2 text-[14px] md:px-5">
                        <div class="flex flex-wrap items-center gap-2 text-[13px] text-moss" data-drone-legend hidden>
                            <span class="w-full sm:w-auto">{{ __('landing.field.index') }}</span>
                            <span>{{ __('landing.field.lower') }}</span>
                            <span class="flex overflow-hidden rounded-sm" aria-hidden="true">
                                @foreach ($colors as $color)
                                    <span class="h-3 w-6" style="background: {{ $color }}"></span>
                                @endforeach
                            </span>
                            <span>{{ __('landing.field.higher') }}</span>
                        </div>
                        <div class="contents" data-drone-toggles>
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 whitespace-nowrap">
                                <input type="checkbox" data-drone-toggle="boundaries" checked class="h-5 w-5 accent-leaf">
                                {{ __('landing.field.boundaries') }}
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 whitespace-nowrap">
                                <input type="checkbox" data-drone-toggle="markers" checked class="h-5 w-5 accent-leaf">
                                {{ __('landing.field.markers') }}
                            </label>
                        </div>
                    </div>
                </div>

                <aside class="flex flex-col border-t border-line p-4 md:border-l md:border-t-0 md:p-5" aria-live="polite">
                    <div data-drone-map-panel>
                        <p class="text-[14px] font-medium text-moss">{{ __('landing.field.marked') }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach ($areas as $index => $area)
                                <button type="button" data-drone-pick="{{ $index }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                        class="h-11 whitespace-nowrap rounded-xl text-[15px] font-bold {{ $index === 0 ? 'bg-forest text-cream' : 'bg-cream text-forest hover:bg-line' }}">
                                    {{ __('landing.field.areaName') }} {{ ['A', 'B'][$index] }}
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-5 text-[20px] font-bold leading-snug text-forest" data-drone-priority>{{ $fieldAreas[0]['priority'] }}</p>
                        <p class="mt-3 text-[13px] font-medium text-moss">{{ __('landing.field.why') }}</p>
                        <p class="mt-0.5 text-[14px] leading-relaxed" data-drone-reason>{{ $fieldAreas[0]['reason'] }}</p>
                        <p class="mt-3 text-[13px] font-medium text-moss">{{ __('landing.field.nextAction') }}</p>
                        <p class="mt-0.5 text-[14px] leading-relaxed" data-drone-action>{{ $fieldAreas[0]['action'] }}</p>
                        <button type="button" data-drone-report class="mt-5 flex h-11 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-leaf px-3 text-[14px] font-bold text-white hover:bg-forest md:mt-auto">
                            <x-landing.icon name="file-text" :size="16" />
                            {{ __('landing.field.report') }}
                        </button>
                    </div>
                    <div data-drone-report-panel hidden>
                        <button type="button" data-drone-back class="-ml-1 flex h-11 items-center gap-1.5 self-start text-[14px] font-semibold text-leaf">
                            <x-landing.icon name="arrow-left" :size="16" />
                            {{ __('landing.field.backToMap') }}
                        </button>
                        <p class="mt-2 text-[20px] font-bold leading-snug text-forest">{{ __('landing.field.reportTitle') }}</p>
                        <p class="text-[13px] text-moss">{{ __('landing.field.prepared') }}</p>
                        <p class="mt-3 text-[14px] leading-relaxed">{{ __('landing.field.reportSummary') }}</p>
                        <ul class="mt-3 divide-y divide-line border-t border-line text-[14px] leading-snug">
                            @foreach ($fieldAreas as $index => $item)
                                <li class="py-3">
                                    <p class="font-bold text-forest">{{ __('landing.field.areaName') }} {{ ['A', 'B'][$index] }}. {{ $item['priority'] }}</p>
                                    <p class="mt-1">{{ $item['action'] }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</div>
