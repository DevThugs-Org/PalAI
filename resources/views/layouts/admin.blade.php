@extends('layouts.base')
@section('navigation')
<nav aria-label="PalAI">
<a href="{{route('admin.dashboard')}}">{{__('common.dashboard')}}</a>
@foreach(['farmers', 'associations', 'materials', 'assistance', 'applications', 'income-loss', 'reports', 'audit'] as $page)
<a @if(request()->routeIs('admin.'.$page.'.*')) aria-current="page" @endif href="{{route('admin.'.$page.'.index')}}">{{__('common.'.$page)}}</a>
@endforeach
</nav>
@endsection
