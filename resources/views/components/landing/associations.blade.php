<section id="associations" class="relative z-10 bg-forest py-20 text-cream lg:py-28">
    <div class="landing-container grid gap-12 lg:grid-cols-2 lg:items-center lg:gap-16">
        <div data-reveal>
            <h2 class="landing-title">{{ __('landing.audiences.title') }}</h2>
            <p class="mt-4 max-w-[46ch] text-[1.0625rem] leading-relaxed text-cream/85">{{ __('landing.audiences.lead') }}</p>

            <ul class="mt-8 space-y-3">
                @foreach (__('landing.audiences.associations.items') as $item)
                    <li>
                        <article class="flex gap-4 rounded-[20px] border border-cream/15 bg-white/6 p-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-grain text-night">
                                <x-landing.icon :name="$item['premium'] ? 'lock' : 'shield-check'" :size="20" />
                            </span>
                            <div>
                                <h3 class="text-[17px] font-bold">{{ $item['title'] }}</h3>
                                <p class="mt-0.5 text-[15px] leading-relaxed text-cream/80">{{ $item['text'] }}</p>
                                @if ($item['premium'])
                                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-grain">{{ __('landing.audiences.associations.premium') }}</p>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <p class="mt-5 text-sm leading-relaxed text-cream/70">{{ __('landing.audiences.associations.note') }}</p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <x-landing.button :href="route('login')" variant="grain">{{ __('landing.audiences.associations.cta') }}</x-landing.button>
                <x-landing.button :href="auth()->check() ? route(auth()->user()->role->name.'.dashboard') : route('register')" variant="ghost-light">
                    {{ auth()->check() ? __('landing.nav.dashboard') : __('landing.audiences.farmers.cta') }}
                </x-landing.button>
            </div>
        </div>

        <div class="relative" data-reveal style="--reveal-delay: 90ms">
            <figure class="overflow-hidden rounded-[28px]">
                <x-landing.picture name="rice-terraces" :alt="__('landing.audiences.farmers.title')" sizes="(min-width: 1024px) 520px, calc(100vw - 2rem)" class="landing-photo aspect-4/3 w-full object-cover sm:aspect-5/4 lg:aspect-4/5" />
            </figure>
            <aside class="mt-4 rounded-[20px] bg-paper p-4 text-ink lg:absolute lg:inset-x-5 lg:bottom-4 lg:mt-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-leaf">{{ __('landing.audiences.farmers.label') }}</p>
                <h3 class="mt-1 text-lg font-bold">{{ __('landing.audiences.farmers.title') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-body">{{ __('landing.audiences.farmers.text') }}</p>
            </aside>
        </div>
    </div>
</section>
