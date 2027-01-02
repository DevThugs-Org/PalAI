@extends('layouts.auth')
@section('title',__('auth.create'))
@section('intro',__('auth.farmer'))
@section('content')
<form method="post" action="{{route('register.store')}}">@csrf
    <x-auth.field name="name" autocomplete="name"/>
    <x-auth.field name="email" type="email" autocomplete="email"/>
    <x-auth.field name="phone" type="tel" autocomplete="tel"/>
    @include('auth.passwords')
    <x-auth.submit>{{__('auth.signup')}}</x-auth.submit>
</form>
<p class="secondary">{{__('auth.existing')}} <a href="{{route('login')}}">{{__('auth.login')}}</a></p>
@endsection
