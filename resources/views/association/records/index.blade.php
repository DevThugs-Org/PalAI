@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.records') }}</h1><p>{{ __('portal.records_intro') }}</p></div></div>
<details class="ap-notice"><summary>{{ __('portal.sharing') }}</summary><p>{{ __('portal.consent_scope') }}</p><p>{{ __('portal.season_note') }}</p></details>
<form method="get" class="ap-filters ap-panel">
<label>{{ __('portal.farm') }}<select name="farm"><option value="">{{ __('portal.all_farms') }}</option>@foreach($farmOptions as $id => $name)<option value="{{ $id }}" @selected(request('farm') == $id)>{{ $name }}</option>@endforeach</select></label>
<label>{{ __('portal.crop_season') }}<select name="season"><option value="">{{ __('portal.all_seasons') }}</option>@foreach($seasonOptions as $key => $label)<option value="{{ $key }}" @selected(request('season') === $key)>{{ $label }}</option>@endforeach</select></label>
<label>{{ __('portal.status') }}<select name="season_status"><option value="">{{ __('portal.all_statuses') }}</option>@foreach(['active', 'planned', 'harvested', 'abandoned', 'cancelled'] as $status)<option value="{{ $status }}" @selected(request('season_status') === $status)>{{ __('farming.'.$status) }}</option>@endforeach</select></label>
@if(request('member'))<input type="hidden" name="member" value="{{ request('member') }}">@endif<button>{{ __('portal.apply') }}</button>@if(request()->hasAny(['farm', 'season', 'season_status', 'member']))<a class="ap-button ap-button-secondary" href="{{ route('association.records.index') }}">{{ __('portal.reset') }}</a>@endif
<span class="ap-results">{{ $farms->total() }} {{ __('portal.farms_word') }}</span>
</form>
<div class="ap-stack">
@forelse($farms as $farm)<section class="ap-panel">
<div class="ap-section-title"><div class="ap-person"><x-association.avatar :name="$farm->user->name"/><span><b>{{ $farm->name }}</b><small>{{ $farm->user->name }}</small></span></div><a class="ap-link" href="{{ route('association.farms.show',$farm) }}">{{ __('portal.details') }}<x-association.icon name="arrow"/></a></div>
@forelse($farm->plots->flatMap(fn ($plot) => $plot->seasons->sortByDesc('planted_on')->map(fn ($season) => [$plot, $season])) as [$plot, $season])<details class="ap-season" @if($loop->first && $loop->parent->first) open @endif>
<summary><span>{{ $plot->name }} &middot; {{ $season->variety }}<small>{{ \App\Services\AssociationPortalService::cropping($season) }} &middot; {{ $season->planted_on->format('M d, Y') }}</small></span><span class="ap-badge ap-badge-{{ $season->status->value }}">{{ __('farming.'.$season->status->value) }}</span></summary>
<x-association.ledger :season="$season"/></details>@empty<p class="ap-muted">{{ __('portal.no_seasons') }}</p>@endforelse
</section>@empty<section class="ap-panel">@if($farmOptions->isNotEmpty())<x-association.empty icon="records">{{ __('portal.no_matching_records') }}</x-association.empty>@else<x-association.empty icon="lock" :href="route('association.members.index', ['status'=>'active'])" :action="__('common.members')">{{ __('portal.no_shared_records') }}</x-association.empty>@endif</section>@endforelse</div>
<div class="ap-pagination">{{ $farms->links() }}</div>
@endsection
