@extends('layouts.auth')
@section('title',__('auth.welcome'))
@section('intro',__('auth.intro'))
@section('content')
<form method="post" action="{{route('login.store')}}">@csrf
    <x-auth.field name="email" type="email" autocomplete="username"/>
    <x-auth.field name="password" type="password" autocomplete="current-password"/>
    <div class="options">
        <label><input type="checkbox" name="remember" value="1"> {{__('auth.remember')}}<small>{{__('auth.private')}}</small></label>
        <a href="{{route('password.request')}}">{{__('auth.forgot')}}</a>
    </div>
    <x-auth.submit>{{__('auth.login')}}</x-auth.submit>
</form>
<p class="secondary">{{__('auth.new')}} <a href="{{route('register')}}">{{__('auth.signup')}}</a></p>
@endsection
