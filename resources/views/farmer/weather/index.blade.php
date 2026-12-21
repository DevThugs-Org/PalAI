@extends('layouts.farmer')
@section('content')
<h1>{{ __('health.weather') }}</h1>
@if($farm)
<form><select name="farm" aria-label="{{ __('health.farm') }}">
@foreach($farms as $option)
<option value="{{ $option->id }}" @selected($farm->is($option))>{{ $option->name }}</option>
@endforeach
</select><button>{{ __('health.view') }}</button></form>
<x-weather-card :snapshot="$data" />
@else
<p>{{ __('health.empty') }}</p>
@endif
@endsection
