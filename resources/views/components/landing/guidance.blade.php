@php
    $codes = ['sheath', 'tungro', 'blast', 'blight'];
    $guides = __('landing.guides.items');
    $sources = [
        'sheath' => [
            ['guide' => 0, 'pages' => '1'],
            ['guide' => 1, 'pages' => '20–24'],
        ],
        'tungro' => [
            ['guide' => 2, 'pages' => '13–16'],
        ],
        'blast' => [
            ['guide' => 0, 'pages' => '1'],
            ['guide' => 1, 'pages' => '20–24'],
        ],
        'blight' => [
            ['guide' => 2, 'pages' => '10–12'],
        ],
    ];
@endphp
<section id="guidance" class="relative z-10 bg-paper lg:grid lg:grid-cols-2" data-guidance>
    <div class="relative h-[62vw] max-h-140 overflow-hidden bg-forest lg:sticky lg:top-0 lg:h-screen lg:max-h-none">
        @foreach ($codes as $code)
            <div data-disease-photo="{{ $code }}" @class(['landing-guidance-photo absolute inset-0', 'is-active' => $code === 'sheath'])>
                <x-landing.picture :name="'disease-'.$code" :alt="$code === 'sheath' ? __('landing.guidance.photoAlt').' '.__('landing.diseases.sheath.name') : ''" sizes="(min-width: 1024px) 50vw, 100vw" class="h-full w-full object-cover" />
            </div>
        @endforeach
    </div>

    <div class="px-5 py-20 md:px-8 md:py-24 lg:max-w-180 lg:py-36 lg:pl-16 xl:pl-20">
        <h2 class="text-title text-forest">{{ __('landing.guidance.title') }}</h2>
        <p class="mt-5 max-w-[52ch] text-lead">{{ __('landing.guidance.text') }}</p>

        <fieldset class="mt-10">
            <legend class="text-[15px] font-semibold text-moss">{{ __('landing.guidance.choose') }}</legend>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($codes as $code)
                    <button type="button" data-disease="{{ $code }}" aria-pressed="{{ $code === 'sheath' ? 'true' : 'false' }}"
                            class="h-11 whitespace-nowrap rounded-full px-4 text-[15px] font-semibold transition-[background-color,color,scale] duration-150 ease-field active:scale-[0.97] {{ $code === 'sheath' ? 'bg-forest text-cream' : 'bg-cream text-forest hover:bg-sprout' }}">
                        {{ __('landing.diseases.'.$code.'.name') }}
                    </button>
                @endforeach
            </div>
        </fieldset>

        @foreach ($codes as $code)
            @php
                $disease = __('landing.diseases.'.$code);
                $steps = array_merge($disease['now'], $disease['next']);
            @endphp
            <div data-disease-panel="{{ $code }}" @class(['hidden' => $code !== 'sheath'])>
                <div class="mt-10 border-t border-line pt-8">
                    <h3 class="text-head text-forest">{{ $disease['title'] }}</h3>
                    <p class="mt-2 text-body">{{ $disease['label'] }}</p>
                    <dl class="mt-6 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        @foreach (['cause' => 'cause', 'part' => 'part', 'when' => 'when', 'risk' => 'risk'] as $label => $field)
                            <div>
                                <dt class="text-[14px] font-medium text-moss">{{ __('landing.guidance.'.$label) }}</dt>
                                <dd class="mt-0.5 text-[16px] font-semibold leading-snug">{{ $disease[$field] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <h4 class="mt-7 text-[14px] font-medium text-moss">{{ __('landing.guidance.signs') }}</h4>
                    <ul class="mt-1 space-y-1 text-[16px] font-semibold leading-snug">
                        @foreach ($disease['signs'] as $sign)
                            <li>{{ $sign }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-9">
                    <div class="flex items-baseline justify-between gap-4">
                        <h4 class="text-[20px] font-bold text-forest">{{ __('landing.guidance.now') }}</h4>
                        <p class="whitespace-nowrap text-[14px] font-medium tabular-nums text-moss" data-guidance-count aria-live="polite">
                            1 {{ __('landing.guidance.of') }} {{ count($steps) }} {{ __('landing.guidance.done') }}
                        </p>
                    </div>
                    <ul class="mt-1 divide-y divide-line">
                        @foreach ($disease['now'] as $index => $step)
                            <li>
                                <label class="group flex cursor-pointer gap-3 py-3 text-[17px] leading-snug">
                                    <input type="checkbox" class="peer sr-only" data-guidance-check="{{ $code }}-{{ $index }}" @checked($code === 'sheath' && $index === 0)>
                                    <span class="landing-check mt-px h-6 w-6 shrink-0 {{ $code === 'sheath' && $index === 0 ? 'is-checked' : '' }}" aria-hidden="true">
                                        <x-landing.icon name="check" :size="14" stroke="3" />
                                    </span>
                                    <span data-guidance-label>{{ $step }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <h4 class="mt-6 text-[20px] font-bold text-forest">{{ __('landing.guidance.next') }}</h4>
                    <ul class="mt-1 divide-y divide-line">
                        @foreach ($disease['next'] as $index => $step)
                            @php $stepIndex = count($disease['now']) + $index; @endphp
                            <li>
                                <label class="group flex cursor-pointer gap-3 py-3 text-[17px] leading-snug">
                                    <input type="checkbox" class="peer sr-only" data-guidance-check="{{ $code }}-{{ $stepIndex }}">
                                    <span class="landing-check mt-px h-6 w-6 shrink-0" aria-hidden="true">
                                        <x-landing.icon name="check" :size="14" stroke="3" />
                                    </span>
                                    <span data-guidance-label>{{ $step }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <h4 class="mt-8 text-[14px] font-medium text-moss">{{ __('landing.guidance.source') }}</h4>
                <ul class="mt-1">
                    @foreach ($sources[$code] as $source)
                        <li class="flex min-h-11 items-center text-[16px] font-semibold text-leaf">
                            {{ $guides[$source['guide']]['title'] }}, {{ mb_strtolower(__('landing.guidance.page')) }} {{ $source['pages'] }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <p class="mt-8 max-w-[56ch] border-t border-line pt-5 text-note text-moss">{{ __('landing.guidance.illustrative') }}</p>
    </div>
</section>
