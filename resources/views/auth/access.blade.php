@extends('layouts.auth')
@section('title',__('auth.hold'))
@section('intro',__('auth.contact'))
@section('content')
<form method="post" action="{{route('logout')}}">@csrf<x-auth.submit>{{__('auth.logout')}}</x-auth.submit></form>
@endsection
