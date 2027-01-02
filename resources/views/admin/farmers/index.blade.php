@extends('layouts.admin')
@section('content')
<x-admin.page-header :title="__('common.farmers')" :purpose="__('admin.find')" icon="people"/>
@if($errors->has('version') && is_string(old('name')))
    <x-admin.notice tone="warning"><p>{{ __('admin.typed') }} · {{ old('name') }}</p></x-admin.notice>
@endif
@php
    $states = [''=>__('admin.all_statuses'),'unassigned'=>__('admin.unassigned')];
    foreach(\App\Domain\Membership\Enums\MembershipStatus::cases() as $state) {
        $states[$state->value] = __('common.status.'.$state->value);
    }
    $filtered = array_filter($filters,'filled');
    $columns = [
        'name'=>['label'=>__('common.name'),'icon'=>'farmers'], 'phone'=>['label'=>__('common.phone'),'icon'=>'phone'],
        'association'=>['label'=>__('admin.association'),'icon'=>'associations'], 'status'=>['label'=>__('admin.status'),'icon'=>'check'],
        'farms'=>['label'=>__('common.farms'),'icon'=>'leaf','numeric'=>true], 'view'=>__('admin.action'),
    ];
    $range = $items->hasPages() ? ' · '.$items->firstItem().'–'.$items->lastItem() : '';
    $map = $points && \App\Services\AssociationMap::token();
    $back = \App\Services\ListReturn::carry($filters,$items->currentPage());
@endphp
@php
    $cards = [
        '' => ['label'=>__('admin.all_farmers'),'icon'=>'people','tone'=>'blue'],
        'active' => ['label'=>$states['active'],'icon'=>'check','tone'=>'green'],
        'pending' => ['label'=>$states['pending'],'icon'=>'clock','tone'=>'gold'],
        'suspended' => ['label'=>$states['suspended'],'icon'=>'pause','tone'=>'red'],
    ];
    foreach($cards as $state=>$card) {
        $cards[$state] += ['count'=>$totals[$state],'href'=>route('admin.farmers.index',array_filter(['status'=>$state])),'current'=>$state===($filters['status']??'')];
    }
    $tones = ['green','blue','teal','gold','rose','violet'];
@endphp
<x-admin.stat-links :label="__('admin.by_membership')" :items="$cards"/>
<x-admin.filters floating :values="$filters" :chips="[
    'q'=>filled($filters['q']??null) ? __('common.search').': '.$filters['q'] : null,
    'association'=>$groups[$filters['association']??''] ?? null,
    'status'=>filled($filters['status']??null) ? $states[$filters['status']] : null,
]">
    <div class="filter-grid">
        <x-admin.field class="wide" name="q" type="search" maxlength="100" :label="__('admin.search_person')" :placeholder="__('admin.search_person')" :value="$filters['q']??''"/>
        <x-admin.field name="association" type="select" :label="__('admin.association')" :options="[''=>__('admin.all_associations')]+$groups" :value="$filters['association']??''"/>
        <x-admin.field name="status" type="select" :label="__('admin.status')" :options="$states" :value="$filters['status']??''"/>
    </div>
    @if($map)
        <x-slot:side><span class="js-only"><x-admin.button type="button" icon="map" data-map-toggle aria-controls="farmer-map" aria-expanded="true">{{ __('admin.map.title') }}</x-admin.button></span></x-slot:side>
    @endif
</x-admin.filters>
@if($map)
    <section id="farmer-map" class="map-panel js-only" aria-label="{{ __('admin.map.farmers') }}">
        <p class="map-caption"><x-admin.icon name="people" size="18"/>{{ __('admin.map.farmers') }}</p>
        <div class="map-box" data-map-overview="farmers" data-selected="{{ $filters['association'] ?? '' }}"></div>
        <x-admin.map-styles/>
    </section>
    <x-admin.map-data :points="$points"/>
@endif
@if($items->isEmpty())
    <x-admin.empty :icon="$filtered?'search':'farmers'" :message="__($filtered?'admin.none':'admin.no_people')">
        @if($filtered)<x-admin.button :href="route('admin.farmers.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
<div class="people-table">
<x-admin.table stacked icon="farmers" :caption="trans_choice('admin.farmer_count',$items->total(),['total'=>number_format($items->total())]).$range" :columns="$columns">
    @foreach($items as $person)
        @php($membership = $person->memberships->first())
        @php($url = route('admin.farmers.show',['farmer'=>$person]+$back))
        <tr role="row">
            <x-admin.cell header :column="$columns['name']"><span class="person"><span class="avatar tone-{{ $tones[$person->id % 6] }}" aria-hidden="true">{{ \App\Services\Display::initials($person->name) }}</span><span><a href="{{ $url }}">{{ $person->name }}</a><small class="icon-text"><x-admin.icon name="mail" size="14"/><span>{{ $person->email }}</span></small></span></span></x-admin.cell>
            <x-admin.cell :column="$columns['phone']">@if($person->phone)<span class="nowrap">{{ \App\Services\Display::phone($person->phone) }}</span>@else<span class="muted">—</span>@endif</x-admin.cell>
            <x-admin.cell :column="$columns['association']">@if($membership){{ $membership->association->name }}<small class="icon-text"><x-admin.icon name="pin" size="14"/>{{ $membership->association->municipality }}</small>@else<span class="muted">—</span>@endif</x-admin.cell>
            <x-admin.cell :column="$columns['status']">@if($membership)<x-admin.badge group="common.status" :status="$membership->status->value"/>@else<span class="muted">{{ __('admin.unassigned') }}</span>@endif</x-admin.cell>
            <x-admin.cell :column="$columns['farms']"><span class="icon-text"><x-admin.icon name="leaf" size="16"/>{{ $person->farm_count }}</span></x-admin.cell>
            <x-admin.cell action :column="$columns['view']"><x-admin.button size="sm" variant="solid" icon="eye" :href="$url" :aria-label="__('admin.view').' '.$person->name">{{ __('admin.view') }}</x-admin.button></x-admin.cell>
        </tr>
    @endforeach
</x-admin.table>
</div>
@endif
{{ $items->links('components.admin.pagination') }}
@endsection
