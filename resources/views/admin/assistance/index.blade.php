@extends('layouts.admin')
@section('content')
<x-admin.page-header :title="__('assistance.programs')" :purpose="__('admin.program_purpose')" icon="assistance">
    <x-slot:action><x-admin.button variant="primary" icon="plus" :href="route('admin.assistance.create')">{{ __('admin.new_program') }}</x-admin.button></x-slot:action>
</x-admin.page-header>
@php
    $filtered = array_filter($filters,'filled');
    $state = $filters['state'] ?? '';
    $search = array_filter(['q'=>$filters['q']??null],'filled');
    $range = $programs->hasPages() ? ' · '.$programs->firstItem().'–'.$programs->lastItem() : '';
    $back = \App\Services\ListReturn::carry($filters,$programs->currentPage());
    $cards = [];
    foreach([''=>['cards','violet'],'open'=>['check','green'],'upcoming'=>['calendar','blue'],'closed'=>['lock','slate']] as $value=>[$icon,$tone]) {
        $cards[] = ['label'=>__($value===''?'admin.all':'admin.program.'.$value),'icon'=>$icon,'tone'=>$tone,'count'=>$totals[$value],
            'href'=>route('admin.assistance.index',$search+array_filter(['state'=>$value])),'current'=>$value===$state];
    }
@endphp
<x-admin.assistance-tabs current="assistance"/>
<x-admin.stat-links :label="__('admin.status')" :items="$cards"/>
<x-admin.filters floating :values="$filters" :keep="['state'=>$state]" :chips="['q'=>$search ? __('common.search').': '.$search['q'] : null]">
    <div class="filter-grid">
        <x-admin.field name="q" type="search" maxlength="100" :label="__('admin.search_program')" :placeholder="__('admin.search_program')" :value="$filters['q']??''"/>
    </div>
</x-admin.filters>
@if($programs->isEmpty())
    <x-admin.empty :icon="$filtered?'search':'assistance'" :message="__($filtered?'admin.none':'admin.no_programs')">
        @if($filtered)<x-admin.button :href="route('admin.assistance.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
    <p class="total"><strong>{{ trans_choice('admin.program_count',$programs->total(),['total'=>number_format($programs->total())]).$range }}</strong></p>
    <div class="associations programs">
        @foreach($programs as $program)
            <x-admin.program-card :program="$program" :today="$today" :url="route('admin.assistance.edit',['program'=>$program]+$back)"/>
        @endforeach
    </div>
@endif
{{ $programs->links('components.admin.pagination') }}
@endsection
