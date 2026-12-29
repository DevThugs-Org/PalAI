@extends('layouts.landing')

@section('navigation')
    <x-landing.nav :dashboard="auth()->check() ? route(auth()->user()->role->name.'.dashboard') : null" />
@endsection

@section('content')
    <x-landing.hero />
    <x-landing.products />
    <x-landing.showcase />
    <x-landing.how />
    <x-landing.associations />
    <x-landing.cta />
@endsection

@section('footer')
    <x-landing.footer />
@endsection
