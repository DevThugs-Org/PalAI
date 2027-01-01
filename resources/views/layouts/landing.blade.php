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
    <meta property="og:image" content="{{ asset('images/landing/hero-dawn-1376.jpg') }}">
    <meta property="og:locale" content="{{ ['en' => 'en_PH', 'fil' => 'fil_PH', 'ceb' => 'ceb_PH'][app()->getLocale()] ?? 'en_PH' }}">
    <link rel="canonical" href="{{ url('/') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <link rel="preload" href="/fonts/inter-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/inter-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/inter-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/gloock-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" as="image" type="image/webp" fetchpriority="high"
          href="/images/landing/hero-dawn-800.webp"
          imagesrcset="/images/landing/hero-dawn-640.webp 640w, /images/landing/hero-dawn-800.webp 800w, /images/landing/hero-dawn-1200.webp 1200w, /images/landing/hero-dawn-1376.webp 1376w"
          imagesizes="100vw">
    <link rel="preload" as="image" type="image/webp" fetchpriority="high" media="(max-width: 1023px)"
          href="/images/landing/disease-blast-640.webp"
          imagesrcset="/images/landing/disease-blast-360.webp 360w, /images/landing/disease-blast-640.webp 640w, /images/landing/disease-blast-800.webp 800w, /images/landing/disease-blast-1200.webp 1200w"
          imagesizes="300px">

    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing">
    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-60 focus:rounded-xl focus:bg-grain focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-night">
        {{ __('landing.skip') }}
    </a>

    @yield('navigation')

    @if (session('error') || session('status') || session('success') || $errors->any())
        <div class="landing-container landing-flash" aria-live="polite">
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

    <script type="application/json" id="landing-copy">{!! json_encode([
        'sample' => __('landing.sample'),
        'hero' => [
            'analyzing' => __('landing.hero.analyzing'),
        ],
        'app' => __('landing.app'),
        'guidance' => [
            'now' => __('landing.guidance.now'),
            'of' => __('landing.guidance.of'),
            'done' => __('landing.guidance.done'),
            'photoAlt' => __('landing.guidance.photoAlt'),
        ],
        'diseases' => __('landing.diseases'),
        'results' => [
            'healthy' => [
                'title' => __('health.healthy'),
                'signs' => [__('advisories.v1.healthy')],
            ],
            'leaf_blast' => [
                'title' => __('health.leaf_blast'),
                'signs' => __('landing.diseases.blast.signs'),
            ],
            'uncertain' => [
                'title' => __('health.uncertain'),
                'signs' => [__('health.consult')],
            ],
        ],
        'scanResults' => [
            'sheath' => 'healthy',
            'tungro' => 'uncertain',
            'blast' => 'leaf_blast',
            'blight' => 'healthy',
        ],
        'seasonStages' => collect(__('landing.season.stages'))->pluck('stage')->values(),
        'field' => [
            'areas' => __('landing.field.areas'),
            'areaName' => __('landing.field.areaName'),
            'why' => __('landing.field.why'),
            'nextAction' => __('landing.field.nextAction'),
            'reportTitle' => __('landing.field.reportTitle'),
            'prepared' => __('landing.field.prepared'),
            'reportSummary' => __('landing.field.reportSummary'),
            'backToMap' => __('landing.field.backToMap'),
            'report' => __('landing.field.report'),
            'marked' => __('landing.field.marked'),
        ],
        'images' => [
            'sheath' => '/images/landing/disease-sheath-800.webp',
            'tungro' => '/images/landing/disease-tungro-800.webp',
            'blast' => '/images/landing/disease-blast-800.webp',
            'blight' => '/images/landing/disease-blight-800.webp',
            'healthy' => '/images/landing/leaf-in-hand-640.webp',
            'leaf_blast' => '/images/landing/disease-blast-800.webp',
            'uncertain' => '/images/landing/disease-tungro-800.webp',
            'paddy' => '/images/landing/paddy-800.webp',
            'aerial' => '/images/landing/aerial-800.webp',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
</body>
</html>
