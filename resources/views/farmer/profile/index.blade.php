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
@if($member && $member->status->value==='active' && $member->position->value==='member')
<section><h3>{{ __('portal.sharing') }}</h3><p>{{ __('portal.consent_scope') }}</p><p>{{ __('portal.'.($member->records_shared_at ? 'shared' : 'private')) }}</p>
<form method="post" action="{{ route('farmer.profile.sharing',$member) }}" data-confirm="{{ __('portal.confirm_sharing') }}">@csrf<input type="hidden" name="share" value="{{ $member->records_shared_at ? '0' : '1' }}"><button>{{ __('portal.'.($member->records_shared_at ? 'withdraw' : 'grant')) }}</button></form></section>
@endif
</article>
@endforeach
@endsection
