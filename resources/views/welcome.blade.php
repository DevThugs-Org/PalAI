@extends('layouts.home')
@section('content')
@php
    $nav = array_combine(['home','about','features','how-it-works','digital-twin','faqs'], __('home.nav'));
    $screens = ['farmer','farms','disease','harvests','members','assistance','reports'];
    $icons = [
        'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15',
        'M3 20Q2 4 21 3Q20 22 3 20L15 9',
        'M8 4H4v17h16V4h-4M8 2h8v5H8zM8 14l3 3 5-6',
        'M6 19a5 5 0 010-10 7 7 0 0114 2 4 4 0 010 8z',
        'M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',
        'M3 3v18h18M7 16v-4m5 4V6m5 10V9',
        'M9 11a4 4 0 110-8 4 4 0 010 8M2 21a7 7 0 0114 0M16 4q7 4 0 7M17 14q5 1 5 7',
        'M2 12h4v9H2zM6 13l5-3 6 4-2 2-4-2m6 0 4-2 1 2-8 6-8-2',
        'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
        'M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 5h6',
        'M3 6h12M9 3v3M5 9l7 7M13 6Q11 15 3 18M13 21l4-10 5 10m-7-4h5',
    ];
    $logo = asset('images/brand/PalAI_Logo.svg');
@endphp
<header>
<div class="wrap bar">
    <a href="#home"><img class="brand" src="{{$logo}}" alt="PalAI"></a>
    <nav id="links">
        @foreach($nav as $id=>$label)<a href="#{{$id}}">{{$label}}</a>@endforeach
    </nav>
    <x-home.language/>
    <div class="actions"><x-home.actions login header/></div>
    <button class="menu" hidden aria-expanded="false" aria-controls="links">{{__('home.controls.5')}} ☰</button>
</div>
</header>
<main id="main" class="wrap">
<section class="hero split">
    <div>
        <div class="eyebrow"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22v-8Q12 4 22 3q0 10-10 11M12 18Q2 17 2 7q10 1 10 11"/></svg>{{__('home.tag')}}</div>
        <h1>{{__('home.title')}} <span>{{__('home.end')}} PalAI.</span></h1>
        <p>{{__('home.intro')}}</p>
        <div class="actions"><x-home.actions/><a href="#features" class="btn outline-btn">{{__('home.explore')}} ↓</a></div>
    </div>
    <div class="carousel" role="region" aria-label="{{__('home.preview')}}">
        <div class="portrait" aria-live="polite">
            @foreach([1=>'farmer', 2=>'screening', 3=>'harvest'] as $i=>$photo)
                <div data-slide @if($i!==1) hidden @endif>
                    <x-home.picture :name="$photo" :priority="$i===1"/>
                    <a class="scene-link" href="#preview-{{$screens[$i]}}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{$icons[[1=>0,2=>1,3=>5][$i]]}}"/></svg>
                        <span><small>{{__('home.preview')}} · 0{{$i}} / 03</small>
                            <strong>{{__('home.screens.'.$i)}}</strong>
                        </span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                    </a>
                </div>
            @endforeach
        </div>
        <x-home.controls :items="array_slice(__('home.screens'),1,3)"/>
    </div>
</section>
<section id="about" class="split">
    <div><div class="eyebrow">{{__('home.nav.1')}} PalAI</div><h2>{{__('home.about')}}</h2><p>{{__('home.story')}}</p><a href="#how-it-works">{{__('home.nav.3')}} →</a></div>
    <x-home.picture name="leaf"/>
</section>
<section id="features">
    <div class="eyebrow">{{__('home.nav.2')}}</div><h2>{{__('home.tools')}}</h2>
    <div class="split">
        <div class="feature-list">
        @foreach(__('home.names') as $i=>$name)
            @php($target = ['farms','disease','disease','farmer','farms','reports','members','assistance','farmer','harvests','farmer'][$i])
            <details name="features" data-screen="{{$target}}" @if(!$i) open @endif>
                <summary>
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="{{ $icons[$i] }}"/>
                    </svg>
                    {{$name}}
                </summary><p>{{__('home.benefits.'.$i)}}</p>
                @if(in_array($i,[4,5]))<a href="#digital-twin">Digital Twin →</a>
                @elseif($i===10)<a href="#footer">{{__('home.controls.4')}} →</a>
                @else<a href="#preview-{{$target}}">{{__('home.preview')}} →</a>@endif
            </details>
        @endforeach
        </div>
        <div class="frame"><img loading="lazy" src="/images/home/screen-farms.webp" alt="{{__('home.preview')}}"><a href="#preview-farms">{{__('home.screens.1')}} ↗</a></div>
    </div>
</section>
<x-home.twin/>
<section id="how-it-works" class="split">
    <div><div class="eyebrow">PalAI</div><h2>{{__('home.nav.3')}}</h2><ol>
    @foreach(__('home.steps') as $i=>$step)
        <li><a href="#preview-{{['farmer','farms','farms','disease','disease','harvests'][$i]}}">{{$step}}</a></li>
    @endforeach
    </ol></div>
    <img src="/images/auth/carousel/community.webp" alt="" loading="lazy" class="community">
</section>
<section id="roles">
<h2>{{__('home.work')}}</h2>
<div class="choices" hidden>
@foreach(__('home.roles') as $i=>$label)<button aria-controls="role-{{$i}}">{{$label}}</button>@endforeach
</div>
@foreach(__('home.roles') as $i=>$label)
<div class="role split" id="role-{{$i}}">
    <div><h3>{{$label}}</h3><p>{{__('home.tasks.'.$i)}}</p>
    @if($i && !auth()->check())<a class="btn" href="{{route('login')}}">{{__('auth.login')}}</a>@else<x-home.actions/>@endif</div>
    <img loading="lazy" src="/images/home/screen-{{['farmer','members','assistance'][$i]}}.webp" alt="{{$label}}">
</div>
@endforeach
</section>
<section id="previews" class="carousel">
<h2>{{__('home.preview')}}</h2>
<x-home.controls :items="__('home.screens')" play/>
<div class="track" aria-live="polite">
@foreach($screens as $i=>$screen)
<figure data-slide id="preview-{{$screen}}" tabindex="-1">
    <figcaption>0{{$i+1}} / 07 · {{__('home.screens.'.$i)}}</figcaption>
    <a href="/images/home/screen-{{$screen}}.webp"><img loading="lazy" width="1320" height="825" src="/images/home/screen-{{$screen}}.webp" alt="{{__('home.screens.'.$i)}}"></a>
</figure>
@endforeach
</div>
</section>
<section id="impact">
<h2>{{__('home.record')}}</h2><div class="ledger">@foreach(__('home.ledger') as $i=>$item)<div><small>0{{$i+1}}</small>{{$item}}</div>@endforeach</div>
</section>
<section id="access" class="split"><h2>{{__('home.access')}}</h2><div><p>{{__('home.terms')}}</p><x-home.actions login/></div></section>
<section id="faqs" class="split">
<h2>{{__('home.nav.5')}}</h2>
<div>@foreach(__('home.questions') as $i=>$q)<details><summary>{{$q}}</summary><p>{{__('home.answers.'.$i)}}</p></details>@endforeach</div>
</section>
<section id="start"><x-home.picture name="field"/><div><h2>{{__('home.closing')}}</h2><p>{{__('home.tag')}}</p><x-home.actions login/></div></section>
</main>
<footer id="footer"><div class="wrap">
<a href="#home"><img class="brand" src="{{$logo}}" alt="PalAI"></a>
<p>{{__('home.intro')}}</p>
<div class="actions">@foreach($nav as $id=>$label)<a href="#{{$id}}">{{$label}}</a>@endforeach</div>
<div class="bar"><small>© {{date('Y')}} PalAI</small><x-home.language/><a href="#home">{{__('home.controls.6')}} ↑</a></div>
</div></footer>
@endsection
