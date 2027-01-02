@extends('layouts.admin')
@php
    $exists = $association->exists;
    $title = __($exists?'admin.edit_group':'admin.new');
    $links = [__('common.associations')=>route('admin.associations.index')];
    if ($exists) $links[$association->name] = route('admin.associations.show',$association);
@endphp
@section('title', $title)
@section('content')
<x-admin.page-header :title="$title" :purpose="__('admin.group_purpose')" :links="$links"/>
<form method="post" data-track class="card form narrow" action="{{ $exists ? route('admin.associations.update',$association) : route('admin.associations.store') }}">
    @csrf
    @if($exists)
        @method('PUT')
        <x-admin.version :item="$association" :fields="\App\Services\EditVersion::ASSOCIATION" :editing="true"/>
    @endif
    <fieldset>
        <legend>{{ __('admin.association') }}</legend>
        <x-admin.field name="name" maxlength="150" :label="__('common.name')" :value="$association->name" required/>
        <x-admin.field name="contact" maxlength="255" :label="__('common.contact')" :value="$association->contact"/>
    </fieldset>
    <fieldset>
        <legend>{{ __('admin.location') }}</legend>
        <div class="pair">
            <x-admin.field name="municipality" maxlength="150" :label="__('common.municipality')" :value="$association->municipality" :hint="$exists ? __('admin.move') : ''" required/>
            <x-admin.field name="province" maxlength="150" :label="__('common.province')" :value="$association->province" required/>
        </div>
        <x-admin.field name="address" maxlength="255" :label="__('common.address')" :value="$association->address" :hint="__('admin.map.address_hint')"/>
        <div class="pair">
            <x-admin.field name="latitude" type="number" step="any" min="-90" max="90" :label="__('common.latitude')" :value="$association->latitude"/>
            <x-admin.field name="longitude" type="number" step="any" min="-180" max="180" :label="__('common.longitude')" :value="$association->longitude"/>
        </div>
        @if(\App\Services\AssociationMap::token())
            <div class="js-only">
                <p class="hint">{{ __('admin.map.pick') }}</p>
                <div class="map-panel"><div class="map-box" data-map-picker></div><x-admin.map-styles/></div>
            </div>
            <x-admin.map-data/>
        @endif
    </fieldset>
    <div class="actions">
        <x-admin.button variant="primary">{{ __('common.save') }}</x-admin.button>
        <x-admin.button :href="$exists ? route('admin.associations.show',$association) : route('admin.associations.index')">{{ __('admin.back') }}</x-admin.button>
    </div>
</form>
@endsection
