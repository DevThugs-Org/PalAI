@extends('layouts.base')
@section('navigation')
<nav aria-label="PalAI">
<a href="{{route('association.dashboard')}}">{{__('common.dashboard')}}</a>
@foreach(['members', 'farms', 'records', 'subscription', 'announcements', 'reports'] as $page)
<a @if(request()->routeIs('association.'.$page.'.*')) aria-current="page" @endif href="{{route('association.'.$page.'.index')}}">{{__('common.'.$page)}}</a>
@endforeach
</nav>
@endsection
