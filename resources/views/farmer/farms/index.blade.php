@extends('layouts.farmer')
@section('content')
<h1>{{ __('farming.farms') }}</h1>
<details><summary>{{ __('farming.add_farm') }}</summary>@include('farmer.farms.form',['item'=>null])</details>
@foreach($farms as $farm)
<article>
<h2>{{ $farm->name }} · {{ $farm->area_ha }} ha</h2>
<p>{{ __('farming.'.$farm->status->value) }} {{ $farm->review_note }}</p>
@if($farm->boundary)<x-map :boundary="$farm->boundary"/>@endif
@if($farm->status->value!='submitted')
<details><summary>{{ __('farming.edit_farm') }}</summary>@include('farmer.farms.form',['item'=>$farm])</details>
@endif
@if($farm->status->canTransitionTo(\App\Domain\Farming\Enums\FarmStatus::Submitted))
<form method="post" action="{{ route('farmer.farms.submit',$farm) }}">@csrf<button>{{ __('farming.submit') }}</button></form>
@endif
@if($farm->status->value!='submitted')
<details><summary>{{ __('farming.add_plot') }}</summary>
<form method="post" action="{{ route('farmer.plots.store',$farm) }}">@csrf
<label>{{ __('farming.name') }}<input required name="name"></label>
<label>{{ __('farming.area') }}<input required type="number" min=".0001" step=".0001" name="area_ha"></label>
<input type="hidden" name="latitude" value="{{ $farm->latitude }}"><input type="hidden" name="longitude" value="{{ $farm->longitude }}">
<x-map :editable="true"/>
<button>{{ __('farming.add_plot') }}</button></form></details>
@endif
@foreach($farm->plots as $plot)
<h3>{{ $plot->name }} · {{ $plot->area_ha }} ha</h3>
@if($plot->boundary)<x-map :boundary="$plot->boundary"/>@endif
<details><summary>{{ __('farming.plan') }}</summary>
<form method="post" action="{{ route('farmer.seasons.store',$plot) }}">@csrf
<label>{{ __('farming.variety') }}<input required name="variety"></label>
<label>{{ __('farming.plant_date') }}<input type="date" name="planted_on" required></label>
<button>{{ __('farming.plan') }}</button></form></details>
@foreach($plot->seasons as $season)
<p>{{ $season->variety }} · {{ $season->planted_on->toDateString() }} · {{ __('farming.'.$season->status->value) }}</p>
@if(in_array($season->status->value,['planned','active']))
<form method="post" action="{{ route('farmer.seasons.transition',$season) }}">@csrf @method('PATCH')
<label>{{ __('farming.end_date') }}<input name="ended_on" type="date" value="{{ today()->toDateString() }}"></label>
@foreach(\App\Domain\Farming\Enums\SeasonStatus::cases() as $next)
@if($season->status->canTransitionTo($next))
<button name="status" value="{{ $next->value }}">{{ __('farming.'.$next->value) }}</button>
@endif
@endforeach
</form>
@endif
@endforeach
@endforeach
</article>
@endforeach
{{ $farms->links() }}
@endsection
