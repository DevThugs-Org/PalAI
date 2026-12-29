<section id="associations" class="scroll-mt-20 bg-palai-800 py-14 text-white lg:py-20">
    <div class="landing-container grid gap-10 lg:grid-cols-2 lg:items-center lg:gap-14">
        <div data-reveal>
            <h2 class="text-[28px] font-bold leading-tight md:text-[36px]">{{ __('landing.audiences.title') }}</h2>
            <p class="mt-3 max-w-140 text-[17px] leading-relaxed text-white/85">{{ __('landing.audiences.lead') }}</p>

            <ul class="mt-7 space-y-3">
                @foreach (__('landing.audiences.associations.items') as $item)
                    <li>
                        <article class="flex gap-4 rounded-[20px] border border-white/15 bg-white/6 p-4">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-grain text-palai-900">
                                <x-landing.icon :name="$item['premium'] ? 'lock' : 'shield-check'" :size="20" />
                            </span>
                            <div>
                                <h3 class="text-[17px] font-bold">{{ $item['title'] }}</h3>
                                <p class="mt-0.5 text-[15px] leading-relaxed text-white/80">{{ $item['text'] }}</p>
                                @if ($item['premium'])
                                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-grain">{{ __('landing.audiences.associations.premium') }}</p>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <p class="mt-5 text-sm leading-relaxed text-white/70">{{ __('landing.audiences.associations.note') }}</p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <x-landing.button :href="route('login')" variant="grain">{{ __('landing.audiences.associations.cta') }}</x-landing.button>
                <x-landing.button :href="auth()->check() ? route(auth()->user()->role->name.'.dashboard') : route('register')" variant="ghost-light">
                    {{ auth()->check() ? __('landing.nav.dashboard') : __('landing.audiences.farmers.cta') }}
                </x-landing.button>
            </div>
        </div>

        <div class="relative" data-reveal style="--reveal-delay: 90ms">
            <figure class="overflow-hidden rounded-[28px] shadow-lift">
                <x-landing.picture name="rice-terraces" :alt="__('landing.audiences.farmers.title')" sizes="(min-width: 1024px) 520px, calc(100vw - 2rem)" class="aspect-4/3 w-full object-cover sm:aspect-5/4 lg:aspect-4/5" />
            </figure>
            <aside class="landing-preview-card mt-4 p-4 text-ink lg:absolute lg:inset-x-5 lg:bottom-4 lg:mt-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-palai-600">{{ __('landing.audiences.farmers.label') }}</p>
                <h3 class="mt-1 text-lg font-bold">{{ __('landing.audiences.farmers.title') }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-body">{{ __('landing.audiences.farmers.text') }}</p>
            </aside>
        </div>
    </div>
</section>
