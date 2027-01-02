@props(['animate'])
<aside aria-label="PalAI">
    <a class="logo" href="{{route('home')}}"><img src="/images/brand/PalAI_Logo.svg" alt="PalAI"></a>
    @foreach(['home/farmer-1250.webp','home/leaf-1250.webp','home/field-1250.webp','auth/carousel/community.webp'] as $i=>$image)
        <div class="scene" data-src="/images/{{$image}}" aria-hidden="{{$i?'true':'false'}}">
            @if(!$i)<picture><source media="(min-width:1024px)" srcset="/images/home/farmer-1250.avif"><source media="(min-width:1024px)" srcset="/images/{{$image}}"><img class="photo" alt="" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="></picture>@endif
            <div class="caption"><h2>{{__('auth.scenes.'.$i)}}</h2><p>{{__('auth.captions.'.$i)}}</p></div>
        </div>
    @endforeach
    @if($animate)
        <div class="toolbar" hidden>
            <button id="play" data-play="{{__('home.controls.2')}}" data-pause="{{__('home.controls.3')}}"></button>
            <button data-move="-1" aria-label="{{__('home.controls.0')}}">←</button>
            @foreach(__('auth.scenes') as $i=>$title)<button data-index="{{$i}}" aria-label="{{$title}}"></button>@endforeach
            <button data-move="1" aria-label="{{__('home.controls.1')}}">→</button>
        </div>
    @endif
</aside>
