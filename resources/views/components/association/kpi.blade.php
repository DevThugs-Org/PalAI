@props(['icon', 'label', 'value', 'unit'=>null, 'hint'=>null, 'href'=>null, 'tone'=>'green'])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['ap-kpi', 'ap-tone-'.$tone]) }}>
<span class="ap-chip"><x-association.icon :name="$icon"/></span>
<span class="ap-kpi-body"><span class="ap-kpi-label">{{ $label }}</span>
<strong>{{ $value }}@if($unit)<em>{{ $unit }}</em>@endif</strong>
@if($hint)<small>{{ $hint }}</small>@endif</span>
</{{ $tag }}>
