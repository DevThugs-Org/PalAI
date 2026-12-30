@extends('layouts.association')
@section('content')
<a class="ap-back" href="{{ route('association.farms.index') }}">&larr; {{ __('portal.farm_monitoring') }}</a>
<div class="ap-heading"><div><h1>{{ $farm->name }}</h1><p>{{ $farm->user->name }}@if($showLocation) &middot; {{ $farm->latitude }}, {{ $farm->longitude }}@endif</p></div><x-association.status :value="$farm->status->value" kind="farm"/></div>
<div class="ap-two">
<section class="ap-panel">
<h2>{{ __('portal.farm_boundary') }}</h2>
@if(! $showLocation)<x-association.empty icon="lock">{{ __('portal.draft_withheld') }}</x-association.empty>
@else
<x-association.geo-map :features="$mapFeatures" :linked="false" :simulated="\App\Services\AssociationPortalService::isPrototype($portalAssociation)"><x-association.farm-plan :farm="$farm"><x-association.empty icon="farms">{{ __('portal.no_boundary') }}</x-association.empty></x-association.farm-plan></x-association.geo-map>
<p class="ap-caption">{{ __('portal.geometry_note') }}</p>
@endif
</section>
<div class="ap-stack">
<section class="ap-panel">
<h2>{{ __('portal.measurements') }}</h2>
<dl class="ap-measures">
<div><dt>{{ __('portal.declared_area') }}</dt><dd>{{ number_format($farm->area_ha,4) }} ha</dd></div>
<div><dt>{{ __('portal.computed_area') }}</dt><dd>{{ $computedArea!==null ? number_format($computedArea,4).' ha' : __($showLocation ? 'portal.not_recorded' : 'portal.location_private') }}</dd></div>
</dl>
@if($computedArea)<p class="ap-caption">{{ __('portal.area_difference', ['value' => sprintf('%+.1f%%', ($farm->area_ha - $computedArea) / $computedArea * 100)]) }}</p>@endif
</section>
<section class="ap-panel">
<h2>{{ __('farming.review') }}</h2>@if($farm->review_note)<p class="ap-notice">{{ $farm->review_note }}</p>@endif
@if($farm->status->value==='submitted')<form method="post" action="{{ route('association.farms.review',$farm) }}" data-confirm="{{ __('portal.confirm_review') }}">@csrf<input type="hidden" name="snapshot" value="{{ $snapshot }}">
<label>{{ __('farming.reason') }}<textarea name="review_note" rows="3" maxlength="1000">{{ old('review_note') }}</textarea></label>
<div class="ap-actions"><button name="status" value="verified"><x-association.icon name="verified"/>{{ __('farming.verify') }}</button><button class="ap-danger" name="status" value="returned">{{ __('farming.return') }}</button></div>
<p class="ap-caption">{{ __('portal.return_note') }}</p>
</form>@else<p class="ap-muted">{{ __('portal.only_submitted') }}</p>@endif
</section>
</div>
</div>
<section class="ap-panel">
<h2>{{ __('portal.plots_seasons') }}</h2>@if($showSeasons)<p class="ap-caption ap-lead">{{ __('portal.season_note') }}</p>@endif
@unless($showSeasons)<p class="ap-withheld"><x-association.icon name="lock"/>{{ __('portal.seasons_withheld') }}</p>@endunless
<div class="ap-plots">@forelse($farm->plots as $plot)<div class="ap-plot-card">
<h3>{{ $plot->name }}</h3>
<p class="ap-muted">{{ number_format($plot->area_ha,4) }} ha {{ mb_strtolower(__('portal.declared_short')) }}@if($showLocation) &middot; {{ ($plotAreas[$plot->id] ?? null) !== null ? number_format($plotAreas[$plot->id],4).' ha '.mb_strtolower(__('portal.computed_short')) : __('portal.no_boundary_short') }}@endif</p>
@if($showSeasons)@forelse($plot->seasons->sortByDesc('planted_on') as $season)<div class="ap-list-row"><span>{{ $season->variety }}<small>{{ \App\Services\AssociationPortalService::cropping($season) }} &middot; {{ $season->planted_on->format('M d, Y') }}@if($season->ended_on) – {{ $season->ended_on->format('M d, Y') }}@endif</small>@if($season->status->value === 'active')<small>{{ __('portal.estimated_harvest') }}: {{ \App\Services\AssociationPortalService::estimatedHarvest($season)->translatedFormat('M d, Y') }}</small>@endif</span><span class="ap-badge ap-badge-{{ $season->status->value }}">{{ __('farming.'.$season->status->value) }}</span></div>@empty<p class="ap-muted">{{ __('portal.no_seasons') }}</p>@endforelse @endif
</div>@empty<x-association.empty icon="farms">{{ __('portal.no_plots') }}</x-association.empty>@endforelse</div>
</section>
@endsection
