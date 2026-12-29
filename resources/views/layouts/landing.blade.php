<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('landing.meta.title') }}</title>
    <meta name="description" content="{{ __('landing.meta.description') }}">
    <meta name="theme-color" content="#236B3B">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('landing.meta.title') }}">
    <meta property="og:description" content="{{ __('landing.meta.description') }}">
    <meta property="og:image" content="{{ asset('images/landing/hero-rice-field-1600.jpg') }}">
    <meta property="og:locale" content="{{ ['en' => 'en_PH', 'fil' => 'fil_PH', 'ceb' => 'ceb_PH'][app()->getLocale()] ?? 'en_PH' }}">
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <link rel="preload" href="{{ asset('fonts/inter-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" as="image" type="image/webp" fetchpriority="high"
          href="{{ asset('images/landing/hero-rice-field-720.webp') }}"
          imagesrcset="{{ asset('images/landing/hero-rice-field-640.webp') }} 640w, {{ asset('images/landing/hero-rice-field-720.webp') }} 720w, {{ asset('images/landing/hero-rice-field-800.webp') }} 800w, {{ asset('images/landing/hero-rice-field-1200.webp') }} 1200w, {{ asset('images/landing/hero-rice-field-1600.webp') }} 1600w"
          imagesizes="(min-width: 1024px) 540px, calc(100vw - 2rem)">

    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing">
    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-60 focus:rounded-xl focus:bg-palai-800 focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-white">
        {{ __('landing.skip') }}
    </a>

    @yield('navigation')

    @if (session('error') || session('status') || session('success') || $errors->any())
        <div class="landing-container pt-4" aria-live="polite">
            @if (session('error'))
                <p role="alert" class="rounded-xl border border-alert/20 bg-alert-soft px-4 py-3 text-sm font-medium text-alert">{{ session('error') }}</p>
            @endif
            @foreach (['status', 'success'] as $key)
                @if (session($key))
                    <p role="status" class="rounded-xl border border-palai-200 bg-white px-4 py-3 text-sm font-medium text-palai-700">{{ session($key) }}</p>
                @endif
            @endforeach
            @foreach ($errors->all() as $error)
                <p role="alert" class="mt-2 rounded-xl border border-alert/20 bg-alert-soft px-4 py-3 text-sm font-medium text-alert">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <main id="main" tabindex="-1" class="outline-none">
        @yield('content')
    </main>

    @yield('footer')
</body>
</html>
