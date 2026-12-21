@props(['snapshot'])
@if($snapshot)
<p>{{ $snapshot->temperatureC }} °C</p>
<p>{{ __('health.updated') }} {{ $snapshot->observedAt->format('Y-m-d H:i P') }}</p>
@else
<p>{{ __('health.unavailable') }}</p>
@endif
