@extends('layouts.admin')
@section('content')
<x-admin.page-header :title="__('admin.materials')" :purpose="__('admin.library')" icon="materials">
    <x-slot:action><x-admin.button variant="primary" icon="plus" :href="route('admin.materials.create')">{{ __('admin.new_material') }}</x-admin.button></x-slot:action>
</x-admin.page-header>
@php
    $filtered = array_filter($filters,'filled');
    $status = $filters['status'] ?? '';
    $others = array_diff_key($filtered,['status'=>1]);
    $range = $materials->hasPages() ? ' · '.$materials->firstItem().'–'.$materials->lastItem() : '';
    $back = \App\Services\ListReturn::carry($filters,$materials->currentPage());
    $cards = [];
    foreach([''=>['materials','violet'],'draft'=>['edit','gold'],'published'=>['check','green'],'archived'=>['layers','slate']] as $value=>[$icon,$tone]) {
        $cards[] = ['label'=>__($value===''?'admin.all':'assistance.'.$value),'icon'=>$icon,'tone'=>$tone,'count'=>$totals[$value] ?? 0,
            'href'=>route('admin.materials.index',$others+array_filter(['status'=>$value])),'current'=>$value===$status];
    }
@endphp
<x-admin.stat-links :label="__('admin.status')" :items="$cards"/>
<x-admin.filters floating :values="$filters" :keep="['status'=>$status]" :chips="[
    'q'=>filled($filters['q']??null) ? __('common.search').': '.$filters['q'] : null,
    'category'=>$filters['category']??null,
    'locale'=>$languages[$filters['locale']??''] ?? null,
]">
    <div class="filter-grid">
        <x-admin.field class="wide" name="q" type="search" maxlength="100" :label="__('admin.material_search')" :placeholder="__('admin.material_search')" :value="$filters['q']??''"/>
        <x-admin.field name="category" type="select" :label="__('assistance.category')" :options="[''=>__('admin.all_categories')]+$categories" :value="$filters['category']??''"/>
        <x-admin.field name="locale" type="select" :label="__('assistance.locale')" :options="[''=>__('admin.all_languages')]+$languages" :value="$filters['locale']??''"/>
    </div>
</x-admin.filters>
@if($materials->isEmpty())
    <x-admin.empty :icon="$filtered?'search':'materials'" :message="__($filtered?'admin.none':'admin.no_material')">
        @if($filtered)<x-admin.button :href="route('admin.materials.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
    <p class="total"><strong>{{ trans_choice('admin.material_count',$materials->total(),['total'=>number_format($materials->total())]).$range }}</strong></p>
    <div class="associations">
        @foreach($materials as $material)
            <x-admin.material-card :material="$material" :language="$languages[$material->locale] ?? $material->locale" :url="route('admin.materials.edit',['material'=>$material]+$back)"/>
        @endforeach
    </div>
@endif
{{ $materials->links('components.admin.pagination') }}
@endsection
