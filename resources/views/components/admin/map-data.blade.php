@props(['points'=>[]])
@php
    $token = \App\Services\AssociationMap::token();
    $text = \Illuminate\Support\Arr::only(__('admin.map'), ['loading', 'failed', 'here', 'member_one', 'member_many']);
    $json = json_encode(compact('token', 'points', 'text'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
@endphp
@if($token)
<script type="application/json" id="map-data">{!! $json !!}</script>
<template id="map-pin-icon"><x-admin.icon name="pin"/></template>
@endif
