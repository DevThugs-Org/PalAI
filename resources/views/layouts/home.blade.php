<!doctype html>
<html lang="{{app()->getLocale()}}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PalAI | {{__('home.title')}}</title>
<meta name="description" content="{{__('home.intro')}}">
<link rel="canonical" href="{{route('home')}}">
<meta property="og:title" content="PalAI | {{__('home.title')}}">
<meta property="og:description" content="{{__('home.intro')}}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{route('home')}}">
<meta property="og:image" content="{{asset('images/home/social.jpg')}}">
<meta property="og:image:alt" content="{{__('home.tag')}}">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json">{!! json_encode(['@'.'context'=>'https://schema.org','@'.'type'=>'WebSite','name'=>'PalAI','url'=>route('home'),'inLanguage'=>['en','ceb','fil']]) !!}</script>
@vite(['resources/css/home.css','resources/js/home.js'])
</head>
<body id="home">
<a class="skip" href="#main">{{__('home.controls.7')}}</a>
@yield('content')
</body>
</html>
