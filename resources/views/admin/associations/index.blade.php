@extends('layouts.admin')
@section('content')
<x-admin.page-header :title="__('common.associations')" :purpose="__('admin.groups')">
    <x-slot:action><x-admin.button variant="primary" icon="plus" :href="route('admin.associations.create')">{{ __('admin.new') }}</x-admin.button></x-slot:action>
</x-admin.page-header>
@php
    $filtered = array_filter($filters,'filled');
    $map = $points && \App\Services\AssociationMap::token();
@endphp
<x-admin.filters floating :values="$filters" :chips="[
    'q'=>filled($filters['q']??null) ? __('common.search').': '.$filters['q'] : null,
    'province'=>$filters['province']??null,
]">
    <div class="filter-grid">
        <x-admin.field class="wide" name="q" type="search" maxlength="100" :label="__('admin.search_group')" :placeholder="__('admin.search_group')" :value="$filters['q']??''"/>
        <x-admin.field name="province" type="select" :label="__('common.province')" :options="[''=>__('admin.all_provinces')]+$provinces" :value="$filters['province']??''"/>
    </div>
    <x-slot:side>
        <strong class="total">{{ trans_choice('admin.group_count',$items->total(),['total'=>number_format($items->total())]) }}</strong>
        @if($map)
            <span class="segmented js-only" role="group" aria-label="{{ __('admin.map.layout') }}">
                <button type="button" data-layout="cards" aria-pressed="true"><x-admin.icon name="cards" size="16"/>{{ __('admin.map.cards') }}</button>
                <button type="button" data-layout="map" aria-pressed="false"><x-admin.icon name="map" size="16"/>{{ __('admin.map.title') }}</button>
            </span>
        @endif
    </x-slot:side>
</x-admin.filters>
@if($items->isEmpty())
    <x-admin.empty :icon="$filtered?'search':'associations'" :message="__($filtered?'admin.none':'admin.no_groups')">
        @if($filtered)<x-admin.button :href="route('admin.associations.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
<div data-layout-cards class="section">
    <div class="associations">
        @foreach($items as $item)
            <x-admin.association-card :item="$item" :url="route('admin.associations.show',['association'=>$item]+$back)" :payment="$references[$item->payment_id ?? 0] ?? ''"/>
        @endforeach
    </div>
    {{ $items->links('components.admin.pagination') }}
</div>
@if($map)
    <section class="map-panel tall" data-layout-map aria-label="{{ __('admin.map.all') }}" hidden>
        <p class="map-caption"><x-admin.icon name="associations" size="18"/>{{ __('admin.map.all') }}</p>
        <div class="map-box" data-map-overview="associations"></div>
        <x-admin.map-styles/>
    </section>
    <x-admin.map-data :points="$points"/>
    <x-admin.map-dialog/>
@endif
@endif
@endsection
