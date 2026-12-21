@extends('layouts.base')
@section('content')
<h1>{{__('auth.register')}}</h1><form method="post" action="{{route('register.store')}}">@csrf

<label>{{__('common.name')}}<input name="name" type="text" required></label>
<label>{{__('auth.email')}}<input name="email" type="email" required></label>
<label>{{__('common.phone')}}<input name="phone" type="text" ></label>
<label>{{__('auth.password')}}<input name="password" type="password" minlength="10" required></label>
<label>{{__('auth.password_confirmation')}}<input name="password_confirmation" type="password" minlength="10" required></label>
<button>{{__('auth.register')}}</button></form>

@endsection
