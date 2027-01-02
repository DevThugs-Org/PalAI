<form action="{{route('language')}}" method="post" class="language">@csrf
<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20"/></svg>
<select name="locale" aria-label="{{__('home.controls.4')}}">
@foreach(['en'=>'EN','fil'=>'Filipino','ceb'=>'Bisaya'] as $code=>$label)
<option value="{{$code}}" @selected(app()->getLocale()===$code)>{{$label}}</option>
@endforeach
</select><noscript><button>{{__('common.save')}}</button></noscript></form>
