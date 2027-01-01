@props(['tab' => 0])
@php
    $tabs = __('landing.app.tabs');
    $icons = ['scan-line', 'sprout', 'clipboard', 'bell'];
    $codes = ['sheath', 'tungro', 'blast', 'blight'];
    $fields = [
        ['name' => 'Riverside Plot', 'place' => 'Telaje, Tandag City', 'area' => '1.2', 'variety' => 'NSIC Rc 222', 'month' => 'sep', 'day' => 8, 'stage' => 'Tillering', 'photo' => 'paddy'],
        ['name' => 'North Plot', 'place' => 'Mabua, Tandag City', 'area' => '0.8', 'variety' => 'NSIC Rc 160', 'month' => 'aug', 'day' => 10, 'stage' => 'Heading', 'photo' => 'aerial'],
    ];
    $seed = [
        ['id' => 'r1', 'code' => 'leaf_blast', 'photo' => 'disease-blast-360.webp', 'field' => 'Riverside Plot', 'day' => 6, 'status' => 'saved'],
        ['id' => 'r2', 'code' => 'uncertain', 'photo' => 'disease-tungro-360.webp', 'field' => 'North Plot', 'day' => 5, 'status' => 'followup'],
        ['id' => 'r3', 'code' => 'healthy', 'photo' => 'leaf-in-hand-640.webp', 'field' => 'Riverside Plot', 'day' => 4, 'status' => 'saved'],
    ];
    $resultTitles = [
        'healthy' => __('health.healthy'),
        'leaf_blast' => __('health.leaf_blast'),
        'uncertain' => __('health.uncertain'),
    ];
@endphp
<x-landing.phone-frame :label="__('landing.app.previewLabel')" {{ $attributes->class('h-[620px]') }} data-app-phone data-tab="{{ $tab }}">
    <div class="relative min-h-0 flex-1 overflow-y-auto overscroll-auto px-4 pb-4 scrollbar-none">
        <div data-app-screen="0" @if ((int) $tab !== 0) hidden @endif>
            <div data-scan-step="pick">
                <h3 class="text-[20px] font-bold leading-tight text-forest">{{ __('landing.app.scanTitle') }}</h3>
                <p class="mt-1 text-[14px] text-moss">{{ __('landing.app.scanText') }}</p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach ($codes as $index => $code)
                        <button type="button" data-scan-pick="{{ $code }}" aria-label="{{ __('landing.app.scanText') }} {{ $index + 1 }}"
                                class="group overflow-hidden rounded-2xl bg-forest transition-[scale] duration-150 ease-field active:scale-[0.97]">
                            <x-landing.picture :name="'disease-'.$code" alt="" sizes="140px" class="aspect-square w-full object-cover transition-transform duration-200 ease-field group-hover:scale-105" />
                        </button>
                    @endforeach
                </div>
            </div>
            <div data-scan-step="review" hidden>
                <div class="relative overflow-hidden rounded-2xl bg-forest">
                    <img data-scan-photo src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="" class="aspect-4/3 w-full object-cover">
                    <div class="landing-app-scan-line absolute inset-x-0 top-0 h-0.5 bg-grain" data-scan-line hidden></div>
                </div>
                <div class="mt-4 grid gap-2" data-scan-actions="review">
                    <button type="button" data-scan-analyze class="h-11 whitespace-nowrap rounded-xl bg-leaf px-3 text-[14px] font-bold text-white hover:bg-forest">{{ __('landing.app.analyze') }}</button>
                    <button type="button" data-scan-reset class="h-11 whitespace-nowrap rounded-xl bg-cream px-3 text-[14px] font-bold text-forest hover:bg-line">{{ __('landing.app.chooseAnother') }}</button>
                </div>
                <div aria-live="polite">
                    <p class="mt-4 text-[17px] font-bold text-forest" data-scan-analyzing hidden>{{ __('landing.app.analyzing') }}</p>
                    <div class="mt-3" data-scan-result hidden>
                        <p class="text-[13px] font-semibold text-husk">{{ __('landing.app.result') }}</p>
                        <p class="mt-0.5 text-[20px] font-bold leading-tight text-forest" data-scan-title>{{ __('health.leaf_blast') }}</p>
                        <p class="mt-3 text-[13px] font-semibold text-moss">{{ __('landing.app.signs') }}</p>
                        <ul class="mt-1 space-y-1.5 text-[14px] leading-snug" data-scan-signs></ul>
                        <p class="mt-3 text-[13px] leading-snug text-moss">{{ __('landing.app.confirm') }}</p>
                    </div>
                </div>
                <div class="mt-4 grid gap-2" data-scan-actions="result" hidden>
                    <button type="button" data-scan-save class="h-11 whitespace-nowrap rounded-xl bg-leaf px-3 text-[14px] font-bold text-white hover:bg-forest">{{ __('landing.app.save') }}</button>
                    <p class="flex h-11 items-center justify-center gap-2 rounded-xl bg-sprout text-[14px] font-bold text-forest" data-scan-saved hidden>
                        <x-landing.icon name="check" :size="16" />
                        {{ __('landing.app.saved') }}
                    </p>
                    <button type="button" data-scan-reset class="h-11 whitespace-nowrap rounded-xl bg-cream px-3 text-[14px] font-bold text-forest hover:bg-line">{{ __('landing.app.newScan') }}</button>
                </div>
            </div>
        </div>

        <div data-app-screen="1" @if ((int) $tab !== 1) hidden @endif>
            <div data-fields-list>
                <h3 class="text-[20px] font-bold leading-tight text-forest">{{ __('landing.app.fieldsTitle') }}</h3>
                <p class="mt-1 text-[14px] text-moss">{{ __('landing.app.fieldsSummary') }}</p>
                <ul class="mt-4 space-y-4">
                    @foreach ($fields as $index => $field)
                        <li>
                            <button type="button" data-field-open="{{ $index }}" class="group w-full text-left">
                                <span class="block overflow-hidden rounded-2xl">
                                    <x-landing.picture :name="$field['photo']" alt="" :grade="true" sizes="260px" class="aspect-2/1 w-full object-cover transition-transform duration-200 ease-field group-hover:scale-105" />
                                </span>
                                <span class="mt-2 flex items-center justify-between gap-2">
                                    <span>
                                        <span class="block text-[16px] font-bold text-forest">{{ $field['name'] }}</span>
                                        <span class="block text-[13px] text-moss">{{ $field['area'] }} {{ __('landing.app.hectares') }}, {{ __('farming.'.$field['stage']) }}</span>
                                    </span>
                                    <x-landing.icon name="chevron-right" :size="20" class="text-leaf" />
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
            @foreach ($fields as $index => $field)
                <div data-field-detail="{{ $index }}" hidden>
                    <button type="button" data-field-back class="-ml-1 flex h-11 items-center gap-1 text-[14px] font-semibold text-leaf">
                        <x-landing.icon name="chevron-left" :size="16" />
                        {{ __('landing.app.back') }}
                    </button>
                    <x-landing.picture :name="$field['photo']" alt="" :grade="true" sizes="260px" class="aspect-16/10 w-full rounded-2xl object-cover" />
                    <h3 class="mt-3 text-[21px] font-bold text-forest">{{ $field['name'] }}</h3>
                    <p class="text-[13px] text-moss">{{ $field['place'] }}</p>
                    <dl class="mt-3 divide-y divide-line">
                        <div class="flex justify-between gap-3 py-2.5 text-[14px]"><dt class="text-moss">{{ __('landing.app.area') }}</dt><dd class="text-right font-semibold">{{ $field['area'] }} {{ __('landing.app.hectares') }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5 text-[14px]"><dt class="text-moss">{{ __('landing.app.variety') }}</dt><dd class="text-right font-semibold">{{ $field['variety'] }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5 text-[14px]"><dt class="text-moss">{{ __('landing.app.planted') }}</dt><dd class="text-right font-semibold">{{ __('landing.app.'.$field['month']) }} {{ $field['day'] }}, 2026</dd></div>
                        <div class="flex justify-between gap-3 py-2.5 text-[14px]"><dt class="text-moss">{{ __('landing.app.stage') }}</dt><dd class="text-right font-semibold">{{ __('farming.'.$field['stage']) }}</dd></div>
                    </dl>
                </div>
            @endforeach
        </div>

        <div data-app-screen="2" @if ((int) $tab !== 2) hidden @endif>
            <h3 class="text-[20px] font-bold leading-tight text-forest">{{ __('landing.app.recordsTitle') }}</h3>
            <div class="mt-3 flex gap-1.5">
                @foreach (['all' => __('landing.app.all'), 'followup' => __('landing.app.followup'), 'saved' => __('landing.app.savedStatus')] as $value => $label)
                    <button type="button" data-record-filter="{{ $value }}" aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}"
                            class="h-11 min-w-11 whitespace-nowrap rounded-xl px-3 text-[13px] font-semibold {{ $value === 'all' ? 'bg-forest text-cream' : 'bg-cream text-forest hover:bg-line' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <ul class="mt-3 divide-y divide-line" data-records>
                @foreach ($seed as $record)
                    <li class="flex gap-3 py-3" data-record-status="{{ $record['status'] }}">
                        <img src="/images/landing/{{ $record['photo'] }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                        <div class="min-w-0">
                            <p class="text-[14px] font-bold leading-snug text-forest">{{ $resultTitles[$record['code']] }}</p>
                            <p class="mt-0.5 text-[12px] text-moss">{{ $record['field'] }}, {{ __('landing.app.oct') }} {{ $record['day'] }}</p>
                            <p class="mt-1 text-[12px] font-semibold {{ $record['status'] === 'followup' ? 'text-husk' : 'text-leaf' }}">
                                {{ $record['status'] === 'followup' ? __('landing.app.followup') : __('landing.app.savedStatus') }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div data-app-screen="3" @if ((int) $tab !== 3) hidden @endif>
            <p class="text-[13px] font-semibold text-husk">{{ __('landing.app.reminder') }}, {{ __('landing.app.oct') }} 7</p>
            <h3 class="mt-0.5 text-[20px] font-bold leading-tight text-forest">{{ __('landing.app.recheck') }}</h3>
            <ul class="mt-3 space-y-1">
                @foreach (__('landing.app.recheckSteps') as $index => $step)
                    <li>
                        <label class="group flex cursor-pointer gap-3 py-1.5 text-[14px] leading-snug">
                            <input type="checkbox" class="peer sr-only" data-follow-check @checked($index === 0)>
                            <span class="landing-check mt-px h-5 w-5 shrink-0 {{ $index === 0 ? 'is-checked' : '' }}" aria-hidden="true">
                                <x-landing.icon name="check" :size="12" stroke="3" />
                            </span>
                            <span data-follow-label class="{{ $index === 0 ? 'text-moss line-through decoration-moss/50' : '' }}">{{ $step }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
            <form class="mt-4 border-t border-line pt-4" data-notes-form>
                <label class="text-[15px] font-bold text-forest">
                    {{ __('landing.app.notesTitle') }}
                    <input maxlength="120" placeholder="{{ __('landing.app.notesPlaceholder') }}"
                           class="mt-2 h-11 w-full rounded-xl border border-moss/50 bg-white px-3 text-[14px] font-normal text-ink placeholder:text-moss">
                </label>
                <div class="mt-2 grid">
                    <button type="submit" class="h-11 whitespace-nowrap rounded-xl bg-leaf px-3 text-[14px] font-bold text-white hover:bg-forest">{{ __('landing.app.addNote') }}</button>
                </div>
            </form>
            <ul class="mt-3 divide-y divide-line text-[14px] leading-snug" data-notes aria-live="polite">
                <li class="py-2.5">
                    {{ __('landing.app.firstNote') }}
                    <span class="mt-0.5 block text-[12px] text-moss">{{ __('landing.app.oct') }} 5</span>
                </li>
            </ul>
        </div>
    </div>
    <div class="grid shrink-0 grid-cols-4 border-t border-line bg-paper px-1 pb-4 pt-1">
        @foreach ($tabs as $index => $label)
            <button type="button" data-app-tab="{{ $index }}" aria-pressed="{{ (int) $tab === $index ? 'true' : 'false' }}"
                    class="flex h-12 flex-col items-center justify-center gap-1 whitespace-nowrap rounded-xl text-[12px] {{ (int) $tab === $index ? 'font-bold text-leaf' : 'font-medium text-moss hover:text-forest' }}">
                <x-landing.icon :name="$icons[$index]" :size="20" />
                {{ $label }}
            </button>
        @endforeach
    </div>
</x-landing.phone-frame>
