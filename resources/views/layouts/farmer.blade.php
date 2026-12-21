@extends('layouts.base')
@section('navigation')
<nav aria-label="PalAI">
<a href="{{route('farmer.dashboard')}}">{{__('common.dashboard')}}</a>
@foreach(['profile', 'farms', 'activities', 'expenses', 'harvests', 'disease', 'weather', 'forecasts', 'materials', 'assistance', 'reports'] as $page)
<a @if(request()->routeIs('farmer.'.$page.'.*')) aria-current="page" @endif href="{{route('farmer.'.$page.'.index')}}">{{__('common.'.$page)}}</a>
@endforeach
</nav>
@endsection
