@extends('layouts.admin')
@section('content')
<h1>{{__('common.associations')}}</h1>
<form method="post" action="{{route('admin.associations.store')}}">@csrf

<label>{{__('common.name')}}<input name="name" type="text" required></label>
<label>{{__('common.municipality')}}<input name="municipality" type="text" required></label>
<label>{{__('common.province')}}<input name="province" type="text" required></label>
<label>{{__('common.contact')}}<input name="contact" type="text" ></label>
<button>{{__('common.save')}}</button></form>
@foreach($items as $item)
<article><h2>{{$item->name}} · {{$item->municipality}} · {{$item->members_count}}</h2>
<details><summary>{{__('common.officer')}}</summary>
<form method="post" action="{{route('admin.associations.officer',$item)}}">@csrf

<label>{{__('common.name')}}<input name="name" type="text" required></label>
<label>{{__('auth.email')}}<input name="email" type="email" required></label>
<label>{{__('auth.password')}}<input name="password" type="password" minlength="10" required></label>
<label>{{__('auth.password_confirmation')}}<input name="password_confirmation" type="password" minlength="10" required></label>
<button>{{__('common.officer')}}</button></form>
</details></article>
@endforeach
{{$items->links()}}
<h2>{{__('common.subscription')}}</h2>
@foreach($payments as $period)
<article>{{$period->association->name}}
<x-period :period="$period"/>
@if($period->status->value==='pending')
<form class="inline" method="post" action="{{route('admin.associations.confirm',$period)}}">@csrf

<button>{{__('billing.confirm')}}</button></form>
@endif
<form class="inline" method="post" action="{{route('admin.associations.cancel',$period)}}">@csrf

<button>{{__('billing.cancel')}}</button></form>
</article>
@endforeach
{{$payments->links()}}
@endsection
