@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.reports') }}</h1><p>{{ __('portal.locked_intro') }}</p></div></div>
<div class="ap-two">
<section class="ap-panel ap-locked">
<span class="ap-chip"><x-association.icon name="lock"/></span>
<h2>{{ __('portal.locked_title') }}</h2>
<p>{{ __('portal.sub_'.$subscription['state'], ['days' => $subscription['days']]) }}</p>
<ul class="ap-checks">@foreach(['unlock_production', 'unlock_finance', 'unlock_export'] as $item)<li><x-association.icon name="reports"/>{{ __('portal.'.$item) }}</li>@endforeach</ul>
<a class="ap-button" href="{{ route('association.subscription.index') }}">{{ __('portal.manage_subscription') }}<x-association.icon name="arrow"/></a>
<p class="ap-caption">{{ __('portal.locked_consent') }}</p>
</section>
<section class="ap-panel"><h2>{{ __('portal.subscription_status') }}</h2><x-association.subscription-card :subscription="$subscription" :link="false"/></section>
</div>
<section class="ap-panel">
<h2>{{ __('portal.available_now') }}</h2>
<div class="ap-kpis ap-kpis-4 ap-inset">
<x-association.kpi icon="members" :label="__('portal.active_members')" :value="number_format($counts['active_members'])" :href="route('association.members.index')"/>
<x-association.kpi icon="farms" :label="__('portal.registered_farms')" :value="number_format($counts['registered_farms'])" :href="route('association.farms.index')"/>
<x-association.kpi icon="verified" :label="__('portal.verified_farms')" :value="number_format($counts['verified_farms'])" :href="route('association.farms.index', ['status'=>'verified'])"/>
<x-association.kpi icon="area" tone="clay" :label="__('portal.declared_area')" :value="number_format($counts['declared_area'], 2)" unit="ha"/>
</div>
<p class="ap-caption">{{ __('portal.export_entitlement') }}</p>
</section>
@endsection
