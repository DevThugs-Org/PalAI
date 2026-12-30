@extends('layouts.association')
@section('content')
@php($alerts = array_filter([
    $counts['pending_members'] ? ['members', __('portal.pending_members'), __('portal.members_action'), $counts['pending_members'], route('association.members.index', ['status' => 'pending'])] : null,
    $counts['review_farms'] ? ['farms', __('portal.review_farms'), __('portal.farms_action'), $counts['review_farms'], route('association.farms.index', ['status' => 'submitted'])] : null,
    $farmsByStatus['returned'] ? ['alert', __('portal.returned_farms'), __('portal.returned_action'), $farmsByStatus['returned'], route('association.farms.index', ['status' => 'returned'])] : null,
    $subscription['state'] !== 'active' || $subscription['days'] <= 14 ? ['subscription', __('common.subscription'), __('portal.sub_'.$subscription['state'], ['days' => $subscription['days']]), null, route('association.subscription.index')] : null,
]))
<div class="ap-heading">
<div><h1>{{ __('portal.overview') }}</h1>
<p>{{ $group->municipality }}, {{ $group->province }} &middot; {{ today()->translatedFormat('F j, Y') }}</p></div>
<div class="ap-actions"><a class="ap-button ap-button-secondary" href="{{ route('association.members.index', ['status'=>'pending']) }}"><x-association.icon name="members"/>{{ __('portal.review_members') }}</a><a class="ap-button" href="{{ route('association.farms.index', ['status'=>'submitted']) }}"><x-association.icon name="farms"/>{{ __('portal.review_queue') }}</a></div>
</div>
<div class="ap-kpis">
<x-association.kpi icon="members" :label="__('portal.active_members')" :value="number_format($counts['active_members'])" :hint="__('portal.sharing_count', ['count' => $sharingMembers])" :href="route('association.members.index', ['status'=>'active'])"/>
<x-association.kpi icon="pending" tone="amber" :label="__('portal.pending_members')" :value="number_format($counts['pending_members'])" :href="route('association.members.index', ['status'=>'pending'])"/>
<x-association.kpi icon="farms" :label="__('portal.registered_farms')" :value="number_format($counts['registered_farms'])" :href="route('association.farms.index')"/>
<x-association.kpi icon="alert" tone="amber" :label="__('portal.review_farms')" :value="number_format($counts['review_farms'])" :href="route('association.farms.index', ['status'=>'submitted'])"/>
<x-association.kpi icon="verified" :label="__('portal.verified_farms')" :value="number_format($counts['verified_farms'])" :hint="__('portal.of_total', ['total' => $counts['registered_farms']])" :href="route('association.farms.index', ['status'=>'verified'])"/>
<x-association.kpi icon="area" tone="clay" :label="__('portal.declared_area')" :value="number_format($counts['declared_area'], 2)" unit="ha"/>
</div>
<div class="ap-two">
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.farm_map') }}</h2><a class="ap-link" href="{{ route('association.farms.index') }}">{{ __('portal.farm_monitoring') }}<x-association.icon name="arrow"/></a></div>
<x-association.geo-map :features="$mapFeatures" :simulated="\App\Services\AssociationPortalService::isPrototype($portalAssociation)"><x-association.farm-map :farms="$mapFarms" :height="330"/></x-association.geo-map>
</section>
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.attention') }}</h2></div>
@forelse($alerts as [$icon, $title, $text, $count, $url])
<a class="ap-task" href="{{ $url }}"><span class="ap-chip"><x-association.icon :name="$icon"/></span><span><b>{{ $title }}</b><small>{{ $text }}</small></span>@if($count)<strong>{{ $count }}</strong>@else<x-association.icon name="arrow"/>@endif</a>
@empty<x-association.empty icon="verified">{{ __('portal.all_clear') }}</x-association.empty>@endforelse
<h3 class="ap-sub-title">{{ __('portal.verification_coverage') }}</h3>
<x-association.farm-status-bar :statuses="$farmsByStatus"/>
<h3 class="ap-sub-title">{{ __('portal.subscription_status') }}</h3>
<x-association.subscription-card :subscription="$subscription"/>
</section>
</div>
<div class="ap-two">
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.recorded_production') }}</h2><a class="ap-link" href="{{ route('association.reports.index') }}">{{ __('common.reports') }}<x-association.icon name="arrow"/></a></div>
@if($production === null)
<x-association.empty icon="lock" :href="route('association.subscription.index')" :action="__('portal.manage_subscription')">{{ __('portal.premium_required') }}</x-association.empty>
@elseif(! $harvestKg)
<x-association.empty icon="harvest">{{ __($sharingMembers ? 'portal.no_harvests' : 'portal.no_shared_records') }}</x-association.empty>
@else
<p class="ap-figure"><strong>{{ number_format($harvestKg) }} kg</strong> {{ __('portal.all_time_harvest', ['count' => $sharingMembers]) }}</p>
<x-association.columns :months="$production" :series="['kg' => __('portal.harvest_kg')]" :caption="__('portal.monthly_harvest')"/>
@endif
</section>
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.finance_title') }}</h2><span class="ap-tag">{{ __('portal.recorded') }}</span></div>
@if($finance === null)
<x-association.empty icon="lock">{{ __('portal.finance_locked') }}</x-association.empty>
@elseif(! $finance['revenue'] && ! $finance['cost'])
<x-association.empty icon="money">{{ __('portal.no_finance') }}</x-association.empty>
@else
<dl class="ap-balance">@foreach(['revenue', 'cost', 'net'] as $key)<div class="ap-balance-{{ $key }}"><dt>{{ __('portal.'.$key) }}</dt><dd>{{ ($finance[$key] < 0 ? '−' : '').'₱'.number_format(abs($finance[$key])) }}</dd></div>@endforeach</dl>
<h3 class="ap-sub-title">{{ __('portal.by_category') }}</h3>
<x-association.rows tone="cost" :items="$expenses->take(4)->map(fn ($row) => ['label' => __('farming.'.$row->label), 'value' => (int) $row->total, 'display' => '₱'.number_format($row->total / 100)])"/>
<p class="ap-caption">{{ __('portal.finance_note') }}</p>
@endif
</section>
</div>
<div class="ap-three">
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.season_distribution') }}</h2><a class="ap-link" href="{{ route('association.records.index') }}">{{ __('common.records') }}<x-association.icon name="arrow"/></a></div>
@if($seasonsByStatus)
<x-association.rows :items="collect(['active','planned','harvested','cancelled','abandoned'])->filter(fn ($s) => isset($seasonsByStatus[$s]))->map(fn ($s) => ['label' => __('farming.'.$s), 'value' => $seasonsByStatus[$s], 'display' => $seasonsByStatus[$s]])"/>
<h3 class="ap-sub-title">{{ __('portal.growing_now') }}</h3>
@if($growing->isNotEmpty())<x-association.rows :items="$growing->map(fn ($row) => ['label' => $row->label, 'value' => (float) $row->total, 'display' => number_format($row->total, 2).' ha'])"/>
@else<p class="ap-muted">{{ __('portal.nothing_growing') }}</p>@endif
@else<x-association.empty icon="harvest">{{ __('portal.no_shared_seasons') }}</x-association.empty>@endif
</section>
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.upcoming_harvests') }}</h2><span class="ap-tag ap-tag-est">{{ __('portal.estimated') }}</span></div>
@forelse($upcoming as $season)
@php($expected = \App\Services\AssociationPortalService::estimatedHarvest($season))
<div class="ap-list-row ap-due"><time datetime="{{ $expected->toDateString() }}"><b>{{ $expected->format('d') }}</b>{{ $expected->translatedFormat('M') }}</time><span><a href="{{ route('association.farms.show', $season->farmPlot->farm) }}">{{ $season->farmPlot->farm->name }}</a><small>{{ $season->variety }} &middot; {{ $season->farmPlot->name }}, {{ number_format($season->farmPlot->area_ha, 2) }} ha</small></span><small>{{ __('portal.day_count', ['count' => (int) $season->planted_on->diffInDays(today())]) }}</small></div>
@empty<x-association.empty icon="calendar">{{ __('portal.no_shared_seasons') }}</x-association.empty>@endforelse
@if($upcoming->isNotEmpty())<p class="ap-caption">{{ __('portal.estimate_note') }}</p>@endif
</section>
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.recent_activity') }}</h2></div>
<x-association.activity :entries="$activity->take(6)"/>
</section>
</div>
@endsection
