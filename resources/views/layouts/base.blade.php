<!doctype html>
<html lang="{{app()->getLocale()}}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>PalAI · {{__('common.welcome')}}</title>
@vite(['resources/css/app.css','resources/js/app.js'])
@stack('styles')
</head>
<body class="@yield('body-class')">
<header>
<a href="{{auth()->check()?route(auth()->user()->role->name.'.dashboard'):url('/')}}"><strong>PalAI</strong></a>
@yield('header-context')
<form class="inline" action="{{route('language')}}" method="post">@csrf
<select aria-label="Language" name="locale" onchange="this.form.submit()">
@foreach(['en'=>'English','fil'=>'Filipino','ceb'=>'Cebuano'] as $code=>$label)
<option value="{{$code}}" @selected(app()->getLocale()===$code)>{{$label}}</option>
@endforeach
</select><noscript><button>{{__('common.save')}}</button></noscript></form>
@auth
<a href="{{route('notifications.index')}}">{{__('common.notifications')}} ({{auth()->user()->unreadNotifications()->count()}})</a>
<form class="inline" action="{{route('logout')}}" method="post">@csrf<button>{{__('auth.logout')}}</button></form>
@endauth
</header>
<main>
@if(session('error'))<p role="alert">{{session('error')}}</p>@endif
@yield('navigation')
@if(session('status'))<p role="status">{{session('status')}}</p>@endif
@if(session('success'))<p role="status">{{session('success')}}</p>@endif
@foreach($errors->all() as $error)<p role="alert">{{$error}}</p>@endforeach
@yield('content')
</main>
@stack('scripts')
</body></html>
