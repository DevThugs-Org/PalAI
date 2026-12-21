@extends('layouts.farmer')
@section('content')
<h1>{{ __('farming.harvests') }}</h1>
@forelse($seasons as $season)
<article><h2>{{ $season->farmPlot->farm->name }} / {{ $season->farmPlot->name }} · {{ $season->variety }} · {{ $season->planted_on->toDateString() }}</h2>
@include('farmer.harvests.list')
<details><summary>{{ __('farming.new_record') }}</summary>
<form method="post" action="{{ route('farmer.harvests.store',$season) }}">@csrf
<label>{{ __('farming.harvest_date') }}<input name="harvested_on" type="date" required></label>
<label>{{ __('farming.quantity') }}<input name="quantity_kg" type="number" min="0.0001" step="0.0001" required></label>
<label>{{ __('farming.price') }}<input name="price_per_kg" type="number" min="0.01" step="0.01" required></label>
<button>{{ __('farming.save') }}</button></form></details></article>
@empty
<a href="{{ route('farmer.farms.index') }}">{{ __('farming.first') }}</a>
@endforelse
{{ $seasons->links() }}
@endsection
