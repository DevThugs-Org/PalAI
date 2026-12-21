@extends('layouts.base')
@section('content')
<h1>{{__('auth.reset')}}</h1><form method="post" action="{{route('password.update')}}">@csrf
<input type="hidden" name="token" value="{{$token}}">
<label>{{__('auth.email')}}<input name="email" type="email" required></label>
<label>{{__('auth.password')}}<input name="password" type="password" minlength="10" required></label>
<label>{{__('auth.password_confirmation')}}<input name="password_confirmation" type="password" minlength="10" required></label>
<button>{{__('auth.reset')}}</button></form>

@endsection
