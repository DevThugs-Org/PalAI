<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PalAI · @yield('title')</title>
    <meta name="theme-color" content="#236B3B">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('fonts/inter-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="auth">
    <a class="auth-skip" href="#main">{{ __('landing.skip') }}</a>

    <div class="auth-page">
        <aside class="auth-panel">
            <picture>
                <source type="image/webp" srcset="{{ asset('images/landing/hero-rice-field-640.webp') }} 640w, {{ asset('images/landing/hero-rice-field-800.webp') }} 800w, {{ asset('images/landing/hero-rice-field-1200.webp') }} 1200w" sizes="(min-width: 1024px) 50vw, 100vw">
                <img src="{{ asset('images/landing/hero-rice-field-1200.jpg') }}" alt="{{ __('landing.hero.image_alt') }}" width="1200" height="792" decoding="async">
            </picture>
            <div class="auth-panel-overlay"></div>
            <div class="auth-panel-content">
                <a class="auth-brand" href="{{ url('/') }}">
                    <span class="auth-brand-mark" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </span>
                    <span class="auth-brand-name">PalAI</span>
                </a>
                <div>
                    <p class="auth-panel-kicker">{{ __('landing.tagline') }}</p>
                    <h2>{{ __('landing.hero.title') }}</h2>
                </div>
            </div>
        </aside>

        <div class="auth-stage">
            <div class="auth-toolbar">
                <a class="auth-back" href="{{ url('/') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    {{ __('auth.back_home') }}
                </a>

                <details class="auth-lang" data-auth-lang>
                    <summary>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/>
                            <path d="M2 12h20"/>
                        </svg>
                        <span class="sr-only">{{ __('landing.nav.change_language') }}</span>
                        <span>{{ ['en' => 'EN', 'fil' => 'FIL', 'ceb' => 'CEB'][app()->getLocale()] ?? 'EN' }}</span>
                    </summary>
                    <form action="{{ route('language') }}" method="post">
                        @csrf
                        <p>{{ __('landing.nav.language') }}</p>
                        @foreach (['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'] as $code => $label)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>
                                {{ $label }}
                            </button>
                        @endforeach
                    </form>
                </details>
            </div>

            <main id="main" class="auth-main">
                <div class="auth-card">
                    @if (session('status'))
                        <p class="auth-status" role="status">{{ session('status') }}</p>
                    @endif
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
