@props(['item','wide'=>false])
@php
    $still = \App\Services\AssociationMap::still($item);
    $note = \App\Services\AssociationMap::note($item);
@endphp
<div {{ $attributes->class('map-picture') }}>
    <span class="map-pin"><x-admin.icon name="pin"/></span>
    @if($still)<picture>@if($wide)<source media="(min-width: 1280px)" srcset="{{ \App\Services\AssociationMap::still($item,true) }}">@endif<img src="{{ $still }}" width="480" height="240" alt="" loading="lazy" decoding="async" referrerpolicy="strict-origin-when-cross-origin"></picture>@endif
    @if($note)<span class="map-note">{{ $note }}</span>@endif
</div>
