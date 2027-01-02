<!doctype html>
<html lang="{{app()->getLocale()}}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<meta name="referrer" content="no-referrer">
<title>@yield('title') · PalAI</title>
@vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body>
<a class="skip" href="#main">{{__('home.controls.7')}}</a>
<div class="shell">
    <div class="work">
        <header>
            <a class="back" href="{{route('home')}}">← {{__('auth.back')}}</a>
            <a class="mobile-logo" href="{{route('home')}}"><img src="/images/brand/PalAI_Logo.svg" alt="PalAI"></a>
            <form method="post" class="language" action="{{route('language')}}">
                @csrf
                @if(isset($token))
                    @php
                        $key = Illuminate\Support\Str::random(32);
                        $links = session('reset.links',[]);
                        $links[$key] = encrypt(['token'=>$token,'expires'=>time()+3600]);
                        session(['reset.links'=>array_slice($links,-3,null,true)]);
                    @endphp
                    <input type="hidden" name="reset_context" value="{{$key}}">
                @else
                    <input type="hidden" name="auth_page" value="{{request()->routeIs('register','password.request','verification.notice','account.access')?request()->route()->getName():'login'}}">
                @endif
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20"/></svg>
                <select name="locale" aria-label="{{__('home.controls.4')}}">
                    @foreach(['en'=>'English','fil'=>'Filipino','ceb'=>'Bisaya'] as $code=>$label)
                        <option value="{{$code}}" @selected(app()->getLocale()===$code)>{{$label}}</option>
                    @endforeach
                </select>
                <noscript><button>{{__('common.save')}}</button></noscript>
            </form>
        </header>
        <main id="main">
            <h1>@yield('title')</h1>
            <p class="intro">@yield('intro')</p>
            @if(session('status'))<p class="notice" role="status">{{session('status')}}</p>@endif
            @if($errors->any())
                <div class="error notice" role="alert" tabindex="-1">
                    {{__('auth.check')}}
                    @foreach($errors->keys() as $name)
                        <a href="#{{$name}}">{{$errors->first($name)}}</a>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </main>
        <footer>© {{date('Y')}} PalAI</footer>
    </div>
    <x-auth.brand-panel :animate="request()->routeIs('login','register') && !$errors->any()"/>
</div>
</body></html>
