@extends('layouts.farmer')
@section('content')
<h1>{{__('common.profile')}}</h1>
@php($person=auth()->user())
<form method="post" action="{{route('farmer.profile.update')}}">@csrf
<label>{{__('common.name')}}<input name="name" value="{{$person->name}}" required></label>
<label>{{__('common.phone')}}<input name="phone" value="{{$person->phone}}"></label>
<button>{{__('common.save')}}</button></form>
<h2>{{__('common.associations')}}</h2>
@foreach($groups as $group)
@php($member=$memberships->firstWhere('association_id',$group->id))
<article>{{$group->name}} · {{$group->municipality}} · {{$member ? __('common.status.'.$member->status->value) : ''}}
@if(!$member || $member->status->value==='rejected')
<form class="inline" method="post" action="{{route('farmer.profile.join',$group)}}">@csrf

<button>{{__('common.join')}}</button></form>
@elseif(in_array($member->status->value,['active','suspended']))
<form class="inline" method="post" action="{{route('farmer.profile.leave',$member)}}">@csrf

<button>{{__('common.leave')}}</button></form>
@endif
</article>
@endforeach
@endsection
