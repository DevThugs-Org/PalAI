@extends('layouts.association')
@section('content')
<h1>{{__('common.announcements')}}</h1>
@if($group->subscribed())
<form method="post" action="{{route('association.announcements.store')}}">@csrf

<label>{{__('common.message')}}<input name="message" type="text" required></label>
<button>{{__('common.send')}}</button></form>
@else
<a href="{{route('association.subscription.index')}}">{{__('billing.required')}}</a>
@endif
@endsection
