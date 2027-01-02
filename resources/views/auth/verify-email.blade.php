@extends('layouts.auth')
@section('title',__('auth.verify'))
@section('intro',__('auth.verifyText'))
@section('content')
<p class="notice">{{Illuminate\Support\Str::mask(auth()->user()->email,'*',1,max(1,mb_strpos(auth()->user()->email,'@')-1))}}</p>
<form method="post" action="{{route('verification.send')}}">@csrf
    <x-auth.submit data-until="{{session('cooldown',0)}}">{{__('auth.resend')}}</x-auth.submit>
</form>
<form class="secondary" method="post" action="{{route('logout')}}">@csrf
<button name="signin" value="1">{{__('auth.login')}}</button> · <button>{{__('auth.logout')}}</button>
</form>
@endsection
