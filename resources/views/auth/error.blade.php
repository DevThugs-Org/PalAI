@extends('layouts.auth')
@section('title','PalAI')
@section('intro',$message)
@section('content')
<a class="submit" href="{{route($destination)}}">{{ $destination==='password.request'?__('auth.forgot'):($destination==='verification.notice'?__('auth.verify'):__('auth.login')) }}</a>
@auth
<form class="secondary" method="post" action="{{route('logout')}}">@csrf<button>{{__('auth.logout')}}</button></form>
@endauth
@endsection
