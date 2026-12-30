@props(['farm', 'visible', 'shares', 'area'=>null])
@php($current = $shares ? $farm->plots->flatMap->seasons->where('status', \App\Domain\Farming\Enums\SeasonStatus::Active) : collect())
<article class="ap-farm">
{{-- The preview is drawn from the page's map data, which never holds a withheld farm. --}}
<div class="ap-farm-shape" @if($visible) data-ap-shot="{{ $farm->id }}" @endif>@if($visible)<x-association.farm-plan :farm="$farm" :show-plots="false" :width="360" :height="190"><span><x-association.icon name="farms"/>{{ __('portal.no_boundary_short') }}</span></x-association.farm-plan>@else<span><x-association.icon name="lock"/>{{ __('portal.location_private') }}</span>@endif</div>
<div class="ap-farm-body">
<div class="ap-farm-title"><h3><a href="{{ route('association.farms.show', $farm) }}">{{ $farm->name }}</a></h3><x-association.status :value="$farm->status->value" kind="farm"/></div>
<p class="ap-muted">{{ $farm->user->name }}</p>
<dl><div><dt>{{ __('portal.declared_short') }}</dt><dd>{{ number_format($farm->area_ha, 2) }} ha</dd></div><div><dt>{{ __('portal.computed_short') }}</dt><dd>{{ $area !== null ? number_format($area, 2).' ha' : '—' }}</dd></div><div><dt>{{ __('portal.map_plots') }}</dt><dd>{{ $farm->plots->count() }}</dd></div></dl>
<p class="ap-farm-season"><x-association.icon :name="$shares ? 'harvest' : 'lock'"/>{{ ! $shares ? __('portal.season_private') : ($current->isEmpty() ? __('portal.no_active_season') : $current->map(fn ($season) => $season->variety.', '.\App\Services\AssociationPortalService::cropping($season))->unique()->implode('; ')) }}</p>
<div class="ap-farm-links"><a class="ap-link" href="{{ route('association.farms.show', $farm) }}">{{ __($farm->status->value === 'submitted' ? 'portal.review_farm' : 'portal.details') }}<x-association.icon name="arrow"/></a>
@if($visible)<button type="button" class="ap-link ap-locate" data-ap-locate="{{ $farm->id }}" hidden>{{ __('portal.show_on_map') }}</button>@endif</div>
</div>
</article>
