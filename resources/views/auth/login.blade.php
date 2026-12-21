@extends('layouts.base')
@section('content')
<h1>{{__('auth.login')}}</h1><form method="post" action="{{route('login.store')}}">@csrf

<label>{{__('auth.email')}}<input name="email" type="email" required></label>
<label>{{__('auth.password')}}<input name="password" type="password" required></label>
<button>{{__('auth.login')}}</button></form>
<a href="{{route('password.request')}}">{{__('auth.forgot')}}</a>
@endsection
