@extends('layouts.association')
@section('content')
@php($total = array_sum($statuses))
<div class="ap-heading"><div><h1>{{ __('portal.farm_monitoring') }}</h1><p>{{ __('portal.farm_intro') }}</p></div>
@if($statuses['submitted'])<a class="ap-button" href="{{ route('association.farms.index', ['status'=>'submitted']) }}"><x-association.icon name="verified"/>{{ __('portal.review_queue') }} ({{ $statuses['submitted'] }})</a>@endif</div>
<div class="ap-field">
<section class="ap-panel ap-field-map"><div class="ap-section-title"><h2>{{ __('portal.farm_map') }}</h2></div><x-association.geo-map :features="$mapFeatures" size="lg" :simulated="\App\Services\AssociationPortalService::isPrototype($portalAssociation)"><x-association.farm-map :farms="$mapFarms" :height="380"/></x-association.geo-map></section>
<section class="ap-panel ap-field-side">
<h2>{{ __('portal.verification_progress') }}</h2>
<p class="ap-figure"><strong>{{ $total ? round($statuses['verified'] / $total * 100) : 0 }}%</strong> {{ __('portal.verified_of', ['count' => $statuses['verified'], 'total' => $total]) }}</p>
<x-association.farm-status-bar :statuses="$statuses"/>
<dl class="ap-measures">
<div><dt>{{ __('portal.declared_area') }}</dt><dd>{{ number_format($declaredArea, 2) }} ha</dd><small>{{ __('portal.farm_count', ['count' => $total]) }}</small></div>
<div><dt>{{ __('portal.computed_area') }}</dt><dd>{{ $mappedFarms ? number_format($computedArea, 2).' ha' : '—' }}</dd><small>{{ __('portal.mapped_count', ['count' => $mappedFarms]) }}</small></div>
</dl>
<p class="ap-caption">{{ __('portal.area_note') }}</p>
@if($queue->isNotEmpty())<h3 class="ap-sub-title">{{ __('portal.review_farms') }}</h3>
@foreach($queue as $waiting)<div class="ap-list-row"><span><a href="{{ route('association.farms.show', $waiting) }}">{{ $waiting->name }}</a><small>{{ $waiting->user->name }}</small></span><small>{{ number_format($waiting->area_ha, 2) }} ha</small></div>@endforeach
@endif
</section>
</div>
<form method="get" class="ap-filters ap-panel">
<label>{{ __('common.search') }}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('portal.farm_search') }}"></label>
<label>{{ __('portal.status') }}<select name="status"><option value="">{{ __('portal.all_statuses') }}</option>@foreach(['draft','submitted','verified','returned'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ __('farming.'.$status) }} ({{ $statuses[$status] }})</option>@endforeach</select></label>
@if(request('member'))<input type="hidden" name="member" value="{{ request('member') }}">@endif<button>{{ __('portal.apply') }}</button>@if(request()->hasAny(['q','status','member']))<a class="ap-button ap-button-secondary" href="{{ route('association.farms.index') }}">{{ __('portal.reset') }}</a>@endif
<span class="ap-results">{{ $farms->total() }} {{ __('portal.results') }}</span>
<span class="ap-seg" role="group" aria-label="{{ __('portal.view') }}">@foreach(['grid', 'list'] as $mode)<a href="{{ route('association.farms.index', ['view' => $mode] + request()->only('q', 'status', 'member')) }}" @if($list === ($mode === 'list')) aria-current="true" @endif>{{ __('portal.view_'.$mode) }}</a>@endforeach</span>
@if($list)<input type="hidden" name="view" value="list">@endif
</form>
@if($list && $farms->isNotEmpty())
<section class="ap-panel ap-flush"><div class="ap-table-wrap"><table class="ap-cards">
<thead><tr><th>{{ __('portal.farm') }}</th><th>{{ __('portal.status') }}</th><th class="ap-num">{{ __('portal.declared_short') }}</th><th class="ap-num">{{ __('portal.computed_short') }}</th><th class="ap-num">{{ __('portal.map_plots') }}</th><th>{{ __('portal.map_season') }}</th><th>{{ __('portal.actions') }}</th></tr></thead>
<tbody>@foreach($farms as $farm)
@php($current = in_array($farm->user_id, $sharing) ? $farm->plots->flatMap->seasons->where('status', \App\Domain\Farming\Enums\SeasonStatus::Active)->pluck('variety')->unique() : null)
<tr><td><span><a href="{{ route('association.farms.show', $farm) }}">{{ $farm->name }}</a><small>{{ $farm->user->name }}</small></span></td>
<td data-label="{{ __('portal.status') }}"><x-association.status :value="$farm->status->value" kind="farm"/></td>
<td class="ap-num" data-label="{{ __('portal.declared_short') }}">{{ number_format($farm->area_ha, 2) }} ha</td>
<td class="ap-num" data-label="{{ __('portal.computed_short') }}">{{ isset($cardAreas[$farm->id]) ? number_format($cardAreas[$farm->id], 2).' ha' : '—' }}</td>
<td class="ap-num" data-label="{{ __('portal.map_plots') }}">{{ $farm->plots->count() }}</td>
<td data-label="{{ __('portal.map_season') }}">{{ $current === null ? __('portal.season_private') : ($current->implode(', ') ?: __('portal.no_active_season')) }}</td>
<td><a class="ap-button ap-button-secondary" href="{{ route('association.farms.show', $farm) }}">{{ __($farm->status->value === 'submitted' ? 'portal.review_farm' : 'portal.details') }}</a></td></tr>
@endforeach</tbody></table></div></section>
@else
<div class="ap-farm-list">
@forelse($farms as $farm)<x-association.farm-card :farm="$farm" :visible="in_array($farm->id, $located)" :shares="in_array($farm->user_id, $sharing)" :area="$cardAreas[$farm->id] ?? null"/>
@empty<div class="ap-panel"><x-association.empty icon="farms">{{ __('portal.no_farms') }}</x-association.empty></div>@endforelse
</div>
@endif
<div class="ap-pagination">{{ $farms->links() }}</div>
@endsection
