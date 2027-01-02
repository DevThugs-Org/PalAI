@extends('layouts.auth')
@section('title',__('auth.forgot'))
@section('intro',__('auth.recover'))
@section('content')
<form method="post" action="{{route('password.email')}}">@csrf
    <x-auth.field name="email" type="email" autocomplete="email"/>
    <x-auth.submit>{{__('auth.send')}}</x-auth.submit>
</form>
<p class="secondary"><a href="{{route('login')}}">{{__('auth.login')}}</a></p>
@endsection
