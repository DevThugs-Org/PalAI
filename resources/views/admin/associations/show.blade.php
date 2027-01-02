@extends('layouts.admin')
@section('title', $association->name)
@section('content')
@php
    $display = \App\Services\Display::class;
    $tones = ['green','blue','teal','gold','rose','violet'];
    $pending = $groups['pending']->total();
    $order = ['farming','pending','active','others','officers'];
    $columns = ['name'=>['label'=>__('common.name'),'icon'=>'farmers'],'phone'=>['label'=>__('common.phone'),'icon'=>'phone'],
        'status'=>['label'=>__('admin.status'),'icon'=>'check'],'farms'=>['label'=>__('common.farms'),'icon'=>'leaf','numeric'=>true],'view'=>__('admin.action')];
@endphp
<x-admin.page-header :title="$association->name" icon="associations"
    :links="[__('common.associations')=>\App\Services\ListReturn::url('admin.associations.index')]">
    <x-slot:badge>@if($subscribed)<span class="badge success">{{ __('common.subscription') }} · {{ __('common.status.active') }}</span>@else<span class="badge neutral">{{ __('admin.inactive') }}</span>@endif</x-slot:badge>
    <x-slot:action><x-admin.button icon="edit" :href="route('admin.associations.edit',$association)">{{ __('admin.edit') }}</x-admin.button></x-slot:action>
</x-admin.page-header>
<section class="association-map">
    <x-admin.map-picture wide :item="$association"/>
    {{-- Folds away so the whole map can be seen. --}}
    <details class="place-card" open>
        <summary><h2>{{ __('admin.location') }}</h2></summary>
        <div class="section">
            <ul class="details">
                <li><span class="tile tone-teal" aria-hidden="true"><x-admin.icon name="pin"/></span><span>{{ \App\Services\AssociationMap::place($association) }}</span></li>
                <li><span class="tile tone-blue" aria-hidden="true"><x-admin.icon name="farmers"/></span><span><small>{{ __('common.contact') }}</small>{{ $association->contact ?: '—' }}</span></li>
            </ul>
            @if($association->located())
                <div class="actions">
                    @if(\App\Services\AssociationMap::token())<span class="js-only"><x-admin.button size="sm" type="button" variant="primary" icon="map" :data-map-open="$association->id">{{ __('admin.map.open') }}</x-admin.button></span>@endif
                    <x-admin.button size="sm" icon="route" :href="\App\Services\AssociationMap::directions($association)" target="_blank" rel="noopener noreferrer">{{ __('admin.map.directions') }}</x-admin.button>
                </div>
            @endif
        </div>
    </details>
</section>
@if($association->located())
    <x-admin.map-data :points="[\App\Services\AssociationMap::point($association,route('admin.associations.show',$association))]"/>
    <x-admin.map-dialog/>
@endif
<div class="metrics four">
    <x-admin.metric icon="people" tone="green" href="#active" :label="__('admin.active')" :value="number_format($groups['active']->total())"/>
    <x-admin.metric icon="clock" tone="gold" href="#pending" :label="__('admin.pending')" :value="number_format($pending)"/>
    <x-admin.metric icon="farmers" tone="blue" href="#officers" :label="__('admin.officers')" :value="number_format($groups['officers']->total())"/>
    <x-admin.metric icon="layers" tone="teal" :label="__('admin.member_area')" :value="$display::ha($current['area'])"/>
</div>
@foreach($order as $key)
    @if($key==='farming')
        <section class="section" id="farming" tabindex="-1">
            <div><h2>{{ __('admin.farming') }}</h2><p class="muted">{{ __('admin.farming_note') }}</p></div>
            <x-admin.bar-chart variant="columns" unit="kg" icon="reports" highlight :stats="$display::harvestStats($harvest)" :title="__('admin.harvest')" :values="collect($harvest)->mapWithKeys(fn($kg,$month)=>[$display::month($month)=>$kg])" :empty="__('admin.no_harvest')"/>
            <div class="split even level">
                <x-admin.donut-chart icon="check" :title="__('admin.by_status')" :items="$display::farmStatuses($current['statuses'])" :unit="__('common.farms')" :empty="__('admin.no_farms')"/>
                <x-admin.bar-chart icon="leaf" tone="lime" :title="__('admin.varieties')" :values="$varieties" :empty="__('admin.no_seasons')"/>
            </div>
        </section>
        @continue
    @endif
    @continue($key==='others' && !$groups[$key]->total())
    @php($members = $groups[$key])
    <section class="section" id="{{ $key }}" tabindex="-1">
        @if($members->isEmpty())
            <x-admin.card :icon="$key==='pending'?'clock':'people'" :title="__('admin.'.$key).' (0)'"><p class="muted">{{ __('admin.no_'.$key) }}</p></x-admin.card>
        @elseif(in_array($key,['pending','officers']))
            <h2 class="card-title">{{ __('admin.'.$key) }} <span class="heading-count">{{ $members->total() }}</span></h2>
            <div class="people">
                @foreach($members as $member)
                    <x-admin.member-card :member="$member" :tone="$tones[$member->user_id % 6]" :href="$key==='pending' ? route('admin.farmers.show',$member->user_id) : null"/>
                @endforeach
            </div>
        @else
            <div class="people-table">
            <x-admin.table stacked icon="people" :caption="__('admin.'.$key).' ('.$members->total().')'.($members->hasPages() ? ' · '.$members->firstItem().'–'.$members->lastItem() : '')" :columns="$columns">
                @foreach($members as $member)
                    @php($user = $member->user)
                    @php($url = route('admin.farmers.show',$member->user_id))
                    <tr role="row">
                        <x-admin.cell header :column="$columns['name']"><span class="person"><span class="avatar tone-{{ $tones[$user->id % 6] }}" aria-hidden="true">{{ $display::initials($user->name) }}</span><span><a href="{{ $url }}">{{ $user->name }}</a><small class="icon-text"><x-admin.icon name="mail" size="14"/><span>{{ $user->email }}</span></small></span></span></x-admin.cell>
                        <x-admin.cell :column="$columns['phone']">@if($user->phone)<span class="nowrap">{{ $display::phone($user->phone) }}</span>@else<span class="muted">—</span>@endif</x-admin.cell>
                        <x-admin.cell :column="$columns['status']"><x-admin.badge group="common.status" :status="$member->status->value"/></x-admin.cell>
                        <x-admin.cell :column="$columns['farms']"><span class="icon-text"><x-admin.icon name="leaf" size="16"/>{{ $user->farm_count }}</span></x-admin.cell>
                        <x-admin.cell action :column="$columns['view']"><x-admin.button size="sm" variant="solid" icon="eye" :href="$url" :aria-label="__('admin.view').' '.$user->name">{{ __('admin.view') }}</x-admin.button></x-admin.cell>
                    </tr>
                @endforeach
            </x-admin.table>
            </div>
        @endif
        {{ $members->links('components.admin.pagination') }}
    </section>
@endforeach
<x-admin.card class="narrow" icon="plus" :title="__('admin.add_officer')" :description="__('admin.add_officer_note')">
    <details @if($errors->hasAny(['name','email','password'])) open @endif>
        <summary>{{ __('common.officer') }}</summary>
        <form method="post" data-track action="{{ route('admin.associations.officer',$association) }}">
            @csrf
            <x-admin.field name="name" maxlength="150" :label="__('common.name')" required/>
            <x-admin.field name="email" type="email" maxlength="255" :label="__('auth.email')" required/>
            <x-admin.field name="password" type="password" autocomplete="new-password" minlength="10" maxlength="72" :label="__('auth.password')" :hint="__('admin.password')" required/>
            <x-admin.field name="password_confirmation" type="password" autocomplete="new-password" :label="__('auth.password_confirmation')" required/>
            <div><x-admin.button variant="primary">{{ __('common.officer') }}</x-admin.button></div>
        </form>
    </details>
</x-admin.card>
@endsection
