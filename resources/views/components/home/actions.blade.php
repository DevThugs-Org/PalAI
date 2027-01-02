@props(['login'=>false,'header'=>false])
@auth
@php($target = \App\Services\AccessDestination::route(auth()->user()))
<a class="btn" href="{{route($target)}}">{{__($target==='verification.notice'?'auth.verify':($target==='account.access'?'auth.hold':'common.dashboard'))}}</a>
@if($login && !empty($header))<form method="post" action="{{route('logout')}}">@csrf<button>{{__('auth.logout')}}</button></form>@endif
@else
@if($login)<a class="login" href="{{route('login')}}">{{__('auth.login')}}</a>@endif
<a class="btn" href="{{route('register')}}">{{__('home.start')}} <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></a>
@endauth
