@extends('layouts.association')
@section('content')
<a class="ap-back" href="{{ route('association.members.index') }}">&larr; {{ __('common.members') }}</a>
<div class="ap-heading">
<div class="ap-person ap-person-lg"><x-association.avatar :name="$member->user->name"/><div><h1>{{ $member->user->name }}</h1><div class="ap-actions"><x-association.status :value="$member->status->value"/><x-association.sharing :member="$member"/></div></div></div>
<x-association.member-actions :member="$member"/>
</div>
@if($member->status->value === 'active')
@php($seasons = $shares ? $farms->flatMap->plots->flatMap->seasons : null)
<div class="ap-kpis ap-kpis-4">
<x-association.kpi icon="farms" :label="__('portal.registered_farms')" :value="$farms->count()"/>
<x-association.kpi icon="verified" :label="__('portal.verified_farms')" :value="$farms->where('status', \App\Domain\Farming\Enums\FarmStatus::Verified)->count()"/>
<x-association.kpi icon="area" tone="clay" :label="__('portal.declared_area')" :value="number_format($farms->sum('area_ha'), 2)" unit="ha"/>
<x-association.kpi :icon="$shares ? 'harvest' : 'lock'" :label="__('portal.season_distribution')" :value="$shares ? $seasons->count() : '—'" :hint="$shares ? $seasons->where('status', \App\Domain\Farming\Enums\SeasonStatus::Active)->count().' '.mb_strtolower(__('farming.active')) : __('portal.private')"/>
</div>
@endif
<div class="ap-two">
<section class="ap-panel">
<h2>{{ __('portal.member_details') }}</h2>
<dl class="ap-details">
@foreach([__('portal.reference') => '#'.$member->id, __('portal.email') => $member->user->email, __('common.phone') => $member->user->phone ?? '—', __('portal.requested') => $member->created_at->format('M d, Y H:i'), __('portal.joined') => $member->joined_at?->format('M d, Y H:i') ?? '—', __('portal.updated') => $member->updated_at->format('M d, Y H:i')] as $term => $value)
<div><dt>{{ $term }}</dt><dd>{{ $value }}</dd></div>
@endforeach
</dl>
</section>
<section class="ap-panel">
<h2>{{ __('portal.sharing') }}</h2>
<p class="ap-muted">{{ __('portal.consent_officer_note') }}</p>
@if($member->status->value==='active' && $member->records_shared_at)<p>{{ __('portal.shared') }}: {{ $member->records_shared_at->format('M d, Y H:i') }}</p><a class="ap-button" href="{{ route('association.records.index',['member'=>$member->user_id]) }}"><x-association.icon name="records"/>{{ __('common.records') }}</a>@else<p class="ap-withheld"><x-association.icon name="lock"/>{{ __('portal.records_withheld') }}</p>@endif
</section>
</div>
@if($mapFeatures)<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.farm_map') }}</h2></div>
<x-association.geo-map :features="$mapFeatures" size="sm" :simulated="\App\Services\AssociationPortalService::isPrototype($portalAssociation)"><x-association.farm-map :farms="$mapFarms" :height="260"/></x-association.geo-map>
</section>@endif
<h2 class="ap-list-title">{{ __('common.farms') }} ({{ $farms->count() }})</h2>
@if($farms->isNotEmpty())<div class="ap-farm-list">@foreach($farms as $farm)<x-association.farm-card :farm="$farm" :visible="in_array($farm->id, $located)" :shares="$shares" :area="$areas[$farm->id] ?? null"/>@endforeach</div>
@else<section class="ap-panel"><x-association.empty icon="farms">{{ __($member->status->value === 'active' ? 'portal.member_no_farms' : 'portal.member_farms_hidden') }}</x-association.empty></section>@endif
@endsection
