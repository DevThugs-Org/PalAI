@props(['dashboard' => null])
@php
    $links = [
        'about' => __('landing.nav.about'),
        'features' => __('landing.nav.features'),
        'how' => __('landing.nav.how'),
        'guides' => __('landing.nav.guides'),
        'field-view' => __('landing.nav.field'),
    ];
    $startHref = $dashboard ?: route('register');
    $startLabel = $dashboard ? __('landing.nav.dashboard') : __('landing.nav.start');
@endphp
<header data-nav data-solid="false" data-menu="false" class="landing-nav fixed inset-x-0 top-0 z-50 transition-[background-color,color] duration-200 ease-field">
    <div class="mx-auto flex h-18 max-w-360 items-center justify-between gap-4 px-5 md:px-8">
        <a href="#top" class="flex h-11 items-center" aria-label="PalAI">
            <x-landing.logo />
        </a>

        <nav class="hidden items-center gap-5 lg:flex xl:gap-8" aria-label="{{ __('landing.nav.label') }}">
            @foreach ($links as $id => $label)
                <a href="#{{ $id }}" data-nav-link="{{ $id }}"
                   class="landing-nav-link flex h-11 items-center whitespace-nowrap text-[15px] font-medium">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 md:gap-2">
            <x-landing.language-switcher />

            @unless ($dashboard)
                <a href="{{ route('login') }}" class="landing-login-link hidden h-11 items-center whitespace-nowrap rounded-full px-3 text-[15px] font-semibold underline decoration-transparent decoration-2 underline-offset-8 hover:decoration-grain md:inline-flex">
                    {{ __('landing.nav.login') }}
                </a>
            @endunless

            <span class="hidden sm:block">
                <x-landing.button :href="$startHref" variant="grain" data-nav-start>{{ $startLabel }}</x-landing.button>
            </span>

            <button type="button" data-menu-toggle aria-controls="landing-mobile-menu" aria-expanded="false"
                    data-label-open="{{ __('landing.nav.menu') }}" data-label-close="{{ __('landing.nav.close') }}"
                    class="flex h-11 w-11 items-center justify-center rounded-full lg:hidden"
                    aria-label="{{ __('landing.nav.menu') }}">
                <span class="sr-only" data-menu-label>{{ __('landing.nav.menu') }}</span>
                <x-landing.icon name="menu" :size="24" data-menu-icon="open" />
                <x-landing.icon name="x" :size="24" data-menu-icon="close" class="hidden" />
            </button>
        </div>
    </div>

    <div id="landing-mobile-menu" data-mobile-menu data-open="false" class="landing-mobile-menu absolute inset-x-0 top-full h-[calc(100dvh-72px)] overflow-y-auto bg-paper px-5 pb-8 text-forest md:px-8 lg:hidden">
        <nav class="flex flex-col border-t border-line" aria-label="{{ __('landing.nav.menu') }}">
            @foreach ($links as $id => $label)
                <a href="#{{ $id }}" data-nav-link="{{ $id }}"
                   class="border-b border-line py-4 font-display text-[30px] leading-tight text-forest">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <fieldset class="mt-6">
            <legend class="text-[14px] font-medium text-moss">{{ __('landing.nav.language') }}</legend>
            <div class="mt-2">
                <x-landing.language-switcher variant="list" />
            </div>
        </fieldset>

        <div class="mt-auto grid gap-3 pt-8 sm:grid-cols-2">
            @if ($dashboard)
                <x-landing.button :href="$dashboard" variant="forest" size="lg" class="w-full sm:col-span-2">{{ __('landing.nav.dashboard') }}</x-landing.button>
            @else
                <x-landing.button :href="route('login')" variant="outline-dark" size="lg" class="w-full">{{ __('landing.nav.login') }}</x-landing.button>
                <x-landing.button :href="route('register')" variant="forest" size="lg" class="w-full">{{ __('landing.nav.start') }}</x-landing.button>
            @endif
        </div>
    </div>
</header>
