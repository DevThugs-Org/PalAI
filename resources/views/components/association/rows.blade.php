@props(['items', 'tone'=>null])
@php($max = collect($items)->max('value') ?: 1)
<ul class="ap-rows{{ $tone ? ' ap-rows-'.$tone : '' }}">@foreach($items as $item)<li><span>{{ $item['label'] }}</span><b>{{ $item['display'] }}</b><div><i style="width:{{ round($item['value'] / $max * 100, 1) }}%"></i></div></li>@endforeach</ul>
