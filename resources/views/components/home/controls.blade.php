@props(['items','play'=>false])
<div class="controls" hidden>
<button data-dir="-1" aria-label="{{__('home.controls.0')}}">←</button>
@foreach($items as $i=>$item)<button data-index="{{$i}}" aria-label="{{$item}}"></button>@endforeach
<button data-dir="1" aria-label="{{__('home.controls.1')}}">→</button>
@if($play)<button data-play="{{__('home.controls.2')}}" data-pause="{{__('home.controls.3')}}">{{__('home.controls.2')}}</button>@endif
</div>
