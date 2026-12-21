@extends('layouts.farmer')
@section('content')
<h1>{{ __('health.forecasts') }}</h1>
@if($farm)
<form><select name="farm" aria-label="{{ __('health.farm') }}">
@foreach($farms as $option)
<option value="{{ $option->id }}" @selected($farm->is($option))>{{ $option->name }}</option>
@endforeach
</select><button>{{ __('health.view') }}</button></form>
<p>{{ __('health.basis') }}</p>
@foreach($data as $unit=>$value)
<p>{{ __('health.'.$unit) }} ({{ $value['count'] }}) —
{{ $value['mean']===null ? __('health.insufficient') : number_format($value['mean']/($unit==='kg'?1:100),2) }}</p>
@endforeach
@else
<p>{{ __('health.empty') }}</p>
@endif
@endsection
