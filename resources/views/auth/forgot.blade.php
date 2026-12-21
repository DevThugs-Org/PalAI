@extends('layouts.base')
@section('content')
<h1>{{__('auth.forgot')}}</h1><form method="post" action="{{route('password.email')}}">@csrf

<label>{{__('auth.email')}}<input name="email" type="email" required></label>
<button>{{__('auth.forgot')}}</button></form>

@endsection
