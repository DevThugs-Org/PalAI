@props(['farms', 'height'=>340])
@php($map = app(\App\Services\AssociationMapService::class)->project($farms->values()->map(fn ($farm) => ['boundary' => $farm->boundary, 'latitude' => $farm->latitude, 'longitude' => $farm->longitude, 'farm' => $farm]), 640, $height))
@if($map)
<div class="ap-map">
<svg viewBox="0 0 {{ $map['width'] }} {{ $map['height'] }}" role="group" aria-label="{{ __('portal.map_label') }}">
<x-association.map-ground :map="$map"/>
@foreach($map['items'] as $item)
<a href="{{ route('association.farms.show', $item['farm']) }}" aria-label="{{ $loop->iteration }}. {{ $item['farm']->name }}, {{ __('farming.'.$item['farm']->status->value) }}">
<title>{{ $item['farm']->name }} · {{ $item['farm']->user->name }} · {{ __('farming.'.$item['farm']->status->value) }}</title>
@if($item['polygon'])<polygon class="ap-shape ap-shape-{{ $item['farm']->status->value }}" points="{{ $item['svg'] }}"/>@else<circle class="ap-shape ap-shape-point ap-shape-{{ $item['farm']->status->value }}" cx="{{ $item['x'] }}" cy="{{ $item['y'] }}" r="15"/>@endif
<circle class="ap-pin" cx="{{ $item['x'] }}" cy="{{ $item['y'] }}" r="9"/><text class="ap-pin-text" x="{{ $item['x'] }}" y="{{ $item['y'] }}" dy="3.6">{{ $loop->iteration }}</text>
</a>
@endforeach
</svg>
<ol class="ap-map-key">@foreach(array_slice($map['items'], 0, 12) as $item)<li><a href="{{ route('association.farms.show', $item['farm']) }}"><b>{{ $loop->iteration }}</b><span>{{ $item['farm']->name }}@unless($item['polygon'])<small>{{ __('portal.point_only') }}</small>@endunless</span><i class="ap-fill-{{ $item['farm']->status->value }}" title="{{ __('farming.'.$item['farm']->status->value) }}"></i></a></li>@endforeach</ol>
</div>
<p class="ap-caption">{{ __('portal.map_note') }}</p>
@else
<x-association.empty icon="farms">{{ __('portal.map_empty') }}</x-association.empty>
@endif
