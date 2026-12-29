<footer class="pb-[calc(env(safe-area-inset-bottom)+24px)] pt-10">
    <div class="landing-container">
        <div class="grid gap-8 md:grid-cols-[minmax(0,1.4fr)_repeat(3,minmax(0,0.7fr))]">
            <div>
                <x-landing.logo :tagline="true" />
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-body">{{ __('landing.footer.about') }}</p>
            </div>
            <div>
                <p class="text-sm font-bold text-ink">{{ __('landing.footer.explore') }}</p>
                <ul class="mt-3 grid gap-2 text-sm">
                    <li><a href="#features" class="rounded-md font-medium text-body transition-colors hover:text-palai-700">{{ __('landing.nav.features') }}</a></li>
                    <li><a href="#how-it-works" class="rounded-md font-medium text-body transition-colors hover:text-palai-700">{{ __('landing.nav.how') }}</a></li>
                    <li><a href="#associations" class="rounded-md font-medium text-body transition-colors hover:text-palai-700">{{ __('landing.nav.associations') }}</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold text-ink">{{ __('landing.footer.account') }}</p>
                <ul class="mt-3 grid gap-2 text-sm">
                    @auth
                        <li><a href="{{ route(auth()->user()->role->name.'.dashboard') }}" class="font-medium text-body hover:text-palai-700">{{ __('landing.nav.dashboard') }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="font-medium text-body hover:text-palai-700">{{ __('landing.nav.sign_in') }}</a></li>
                        <li><a href="{{ route('register') }}" class="font-medium text-body hover:text-palai-700">{{ __('landing.nav.get_started') }}</a></li>
                    @endauth
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold text-ink">{{ __('landing.footer.language') }}</p>
                <div class="mt-3">
                    <x-landing.language-switcher variant="list" />
                </div>
            </div>
        </div>
        <div class="mt-10 flex flex-col gap-3 border-t border-line pt-6 md:flex-row md:items-start md:justify-between">
            <p class="max-w-130 text-[13px] leading-relaxed text-muted">{{ __('landing.footer.disclaimer') }}</p>
            <p class="text-[13px] leading-relaxed text-muted">{{ __('landing.footer.copyright', ['year' => now()->year]) }} · {{ __('landing.footer.credits') }}</p>
        </div>
    </div>
</footer>
