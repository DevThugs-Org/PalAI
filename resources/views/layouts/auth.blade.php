<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PalAI · @yield('title')</title>
    <meta name="theme-color" content="#173d27">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('fonts/inter-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-500-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/gloock-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" as="image" type="image/webp" href="{{ asset('images/auth/farmer.webp') }}" media="(min-width: 768px)" fetchpriority="high">
    @vite(['resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="auth">
    <a class="auth-skip" href="#main">{{ __('landing.skip') }}</a>

    <div class="auth-page">
        <div class="auth-photo">
            <picture>
                <source media="(min-width: 768px)" type="image/webp" srcset="{{ asset('images/auth/farmer.webp') }}">
                <source media="(min-width: 768px)" srcset="{{ asset('images/auth/farmer.jpg') }}">
                <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="{{ __('auth.photo_alt') }}" width="928" height="1152" decoding="async">
            </picture>
        </div>

        <div class="auth-stage">
            <header class="auth-header">
                <a class="auth-home" href="{{ url('/') }}" aria-label="{{ __('auth.home') }}">
                    <span class="auth-logo">
                        <span class="auth-logo-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M5 20.5C5.5 12.5 10.5 5.5 19.5 3.5C19 12 13.5 18.5 5 20.5Z" fill="#ffffff" />
                                <path d="M5.5 20L15.5 8" stroke="#236b3b" stroke-width="1.5" stroke-linecap="round" />
                                <circle cx="18.5" cy="18" r="2" fill="#e7b844" />
                            </svg>
                        </span>
                        <span class="auth-logo-name">PalAI</span>
                    </span>
                </a>

                <details class="auth-lang" data-auth-lang>
                    <summary>
                        <span class="sr-only">{{ __('landing.nav.change_language') }}: {{ ['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'][app()->getLocale()] ?? 'English' }}</span>
                        <span>{{ ['en' => 'EN', 'fil' => 'FIL', 'ceb' => 'CEB'][app()->getLocale()] ?? 'EN' }}</span>
                        <svg class="auth-lang-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>
                    <form action="{{ route('language') }}" method="post">
                        @csrf
                        @foreach (['en' => 'English', 'fil' => 'Filipino', 'ceb' => 'Cebuano'] as $code => $label)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>
                                {{ $label }}
                                @if (app()->getLocale() === $code)
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5"/>
                                    </svg>
                                @endif
                            </button>
                        @endforeach
                    </form>
                </details>
            </header>

            <main id="main" class="auth-main">
                <div class="auth-enter">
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
