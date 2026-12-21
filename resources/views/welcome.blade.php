@extends('layouts.base')
@section('content')
<section class="banner"><small>PALAI</small><h1>{{__('common.welcome')}}</h1></section>
<nav>
@guest
<a href="{{route('login')}}">{{__('auth.login')}}</a>
<a href="{{route('register')}}">{{__('auth.register')}}</a>
@else
<a href="{{route(auth()->user()->role->name.'.dashboard')}}">{{__('common.dashboard')}}</a>
@endguest
</nav>
@endsection
