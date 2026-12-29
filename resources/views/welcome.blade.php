@extends('layouts.landing')

@section('navigation')
    <x-landing.nav :dashboard="auth()->check() ? route(auth()->user()->role->name.'.dashboard') : null" />
@endsection

@section('content')
    <div class="relative">
        <x-landing.hero />
        <x-landing.about />
    </div>
    <x-landing.features />
    <x-landing.season />
    <x-landing.guidance />
    <x-landing.guides />
    <x-landing.field-view />
    <x-landing.benefits />
    <x-landing.cta />
@endsection

@section('footer')
    <x-landing.footer />
@endsection
