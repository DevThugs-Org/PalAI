@extends('layouts.base')
@section('body-class', 'association-portal')
@push('styles')
@vite(['resources/css/association.css', 'resources/js/association.js'])
@endpush
@php($groups = [
    'nav_overview' => ['dashboard' => 'association.dashboard'],
    'nav_management' => ['members' => 'association.members.index', 'announcements' => 'association.announcements.index'],
    'nav_farms' => ['farms' => 'association.farms.index', 'records' => 'association.records.index'],
    'nav_reports' => ['reports' => 'association.reports.index'],
    'nav_services' => ['assistance' => 'association.assistance.index'],
    'nav_settings' => ['subscription' => 'association.subscription.index'],
])
@section('header-context')
<div class="ap-context"><span>{{ $portalAssociation->name }}</span>@foreach($groups as $links)@foreach($links as $page => $route)@if(request()->routeIs($page === 'dashboard' ? $route : 'association.'.$page.'.*'))<b aria-hidden="true">/</b><strong>{{ __('common.'.$page) }}</strong>@endif @endforeach @endforeach</div>
@if(\App\Services\AssociationPortalService::isPrototype($portalAssociation))<span class="ap-proto" title="{{ __('portal.synthetic') }}"><i aria-hidden="true"></i>{{ __('portal.prototype') }}<span class="ap-sr">. {{ __('portal.synthetic') }}</span></span>@endif
@endsection
@section('navigation')
<aside class="ap-sidebar" data-ap-sidebar>
    <div class="ap-side-top">
        <a class="ap-brand" href="{{ route('association.dashboard') }}"><span class="ap-mark" aria-hidden="true">P</span><span>PalAI<small>{{ __('portal.workspace') }}</small></span></a>
        <button type="button" class="ap-menu" data-ap-menu aria-controls="ap-nav" aria-expanded="true" hidden><x-association.icon name="menu"/>{{ __('portal.menu') }}</button>
    </div>
    <div class="ap-association"><strong>{{ $portalAssociation->name }}</strong><span>{{ $portalAssociation->municipality }}, {{ $portalAssociation->province }}</span></div>
    <nav id="ap-nav" aria-label="{{ __('portal.workspace') }}">
        @foreach($groups as $heading => $links)
        <div class="ap-nav-group"><span class="ap-nav-title">{{ __('portal.'.$heading) }}</span>
        @foreach($links as $page => $route)
        <a href="{{ route($route) }}" @if(request()->routeIs($page === 'dashboard' ? $route : 'association.'.$page.'.*')) aria-current="page" @endif><x-association.icon :name="$page"/><span>{{ __('common.'.$page) }}</span>@if($portalQueue[$page] ?? 0)<b class="ap-count" title="{{ __('portal.'.($page === 'members' ? 'pending_members' : 'review_farms')) }}">{{ $portalQueue[$page] }}</b>@endif</a>
        @endforeach
        </div>
        @endforeach
    </nav>
</aside>
@endsection
