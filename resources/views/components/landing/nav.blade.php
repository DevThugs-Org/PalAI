@props(['dashboard' => null])
@php
    $links = [
        'home' => __('landing.nav.home'),
        'features' => __('landing.nav.features'),
        'how-it-works' => __('landing.nav.how'),
        'associations' => __('landing.nav.associations'),
    ];
@endphp
<header data-nav class="landing-nav sticky top-0 z-40 border-b border-line/70 bg-palai-50/90 backdrop-blur transition-[border-color,box-shadow] duration-300">
    <nav aria-label="{{ __('landing.nav.label') }}" class="landing-container flex h-16 items-center justify-between gap-3">
        <a href="#home" class="rounded-xl" aria-label="PalAI · {{ __('landing.nav.home') }}">
            <x-landing.logo />
        </a>

        <ul class="hidden items-center gap-0.5 lg:flex xl:gap-1">
            @foreach ($links as $id => $label)
                <li>
                    <a href="#{{ $id }}" data-nav-link="{{ $id }}"
                       class="landing-nav-link relative inline-flex h-10 items-center whitespace-nowrap rounded-xl px-2 text-[0.875rem] font-semibold text-muted transition-colors hover:bg-palai-100 hover:text-palai-800 xl:px-3.5 xl:text-[0.9375rem] after:absolute after:inset-x-2 after:bottom-1 after:h-0.5 after:origin-left after:scale-x-0 after:rounded-full after:bg-palai-600 after:transition-transform after:duration-300 xl:after:inset-x-3.5">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <x-landing.language-switcher />

            <div class="hidden items-center gap-2 md:flex">
                @if ($dashboard)
                    <x-landing.button :href="$dashboard" size="sm" icon="arrow-right">{{ __('landing.nav.dashboard') }}</x-landing.button>
                @else
                    <x-landing.button :href="route('login')" variant="secondary" size="sm">{{ __('landing.nav.sign_in') }}</x-landing.button>
                    <x-landing.button :href="route('register')" size="sm">{{ __('landing.nav.get_started') }}</x-landing.button>
                @endif
            </div>

            <button type="button" data-menu-toggle aria-controls="landing-mobile-menu" aria-expanded="false"
                    data-label-open="{{ __('landing.nav.open_menu') }}" data-label-close="{{ __('landing.nav.close_menu') }}"
                    class="grid size-11 place-items-center rounded-xl text-ink transition hover:bg-palai-100 lg:hidden">
                <span class="sr-only" data-menu-label>{{ __('landing.nav.open_menu') }}</span>
                <x-landing.icon name="menu" :size="22" data-menu-icon="open" />
                <x-landing.icon name="x" :size="22" data-menu-icon="close" class="hidden" />
            </button>
        </div>
    </nav>

    <div id="landing-mobile-menu" data-mobile-menu class="landing-mobile-menu border-t border-line bg-palai-50 lg:hidden">
        <div class="landing-container max-h-[calc(100dvh-4rem)] overflow-y-auto pb-6 pt-3">
            <ul class="grid gap-1">
                @foreach ($links as $id => $label)
                    <li>
                        <a href="#{{ $id }}" data-nav-link="{{ $id }}"
                           class="landing-nav-link flex h-12 items-center rounded-xl px-3 text-base font-semibold text-ink transition hover:bg-palai-100">
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 border-t border-line pt-4">
                <p class="mb-2 px-1 text-xs font-semibold uppercase tracking-wider text-muted">{{ __('landing.nav.language') }}</p>
                <x-landing.language-switcher variant="list" />
            </div>

            <div class="mt-5 grid gap-2 sm:grid-cols-2">
                @if ($dashboard)
                    <x-landing.button :href="$dashboard" icon="arrow-right" class="w-full">{{ __('landing.nav.dashboard') }}</x-landing.button>
                @else
                    <x-landing.button :href="route('register')" class="w-full">{{ __('landing.nav.get_started') }}</x-landing.button>
                    <x-landing.button :href="route('login')" variant="secondary" class="w-full">{{ __('landing.nav.sign_in') }}</x-landing.button>
                @endif
            </div>
        </div>
    </div>
</header>
