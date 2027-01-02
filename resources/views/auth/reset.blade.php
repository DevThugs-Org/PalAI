@extends('layouts.auth')
@section('title',__('auth.reset'))
@section('intro',__('auth.requirements'))
@section('content')
<form method="post" action="{{route('password.update')}}">@csrf
    <input type="hidden" name="token" value="{{$token}}">
    <x-auth.field name="email" type="email" autocomplete="email" :value="$email ?? request()->query('email','')"/>
    @include('auth.passwords')
    <x-auth.submit>{{__('auth.reset')}}</x-auth.submit>
</form>
<p class="secondary"><a href="{{route('login')}}">{{__('auth.login')}}</a></p>
@endsection
