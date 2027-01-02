@extends('layouts.admin')
@section('content')
@php
    $filtered = array_filter($filters,'filled');
    $action = $filters['action'] ?? '';
    $options = [''=>__('admin.all')]+$actions+($action!=='' && !isset($actions[$action]) ? [$action=>$action] : []);
    $columns = [__('audit.when'),__('audit.who'),__('audit.action'),__('audit.record'),__('audit.details')];
@endphp
<x-admin.page-header :title="__('common.audit')" :purpose="__('audit.purpose')"/>
<x-admin.filters :values="$filters" :chips="[
    'action'=>$action!=='' ? $options[$action] : null,
    'dates'=>filled($filters['from']??null) || filled($filters['to']??null) ? ($filters['from'] ?? '…').' – '.($filters['to'] ?? '…') : null,
]">
    <div class="filter-grid">
        <x-admin.field class="wide" name="action" type="select" :label="__('audit.action')" :options="$options" :value="$action"/>
        <div class="dates">
            @foreach(['from','to'] as $field)
                <x-admin.field :name="$field" type="date" :label="__('admin.'.$field)" :value="$filters[$field]??''"/>
            @endforeach
        </div>
    </div>
</x-admin.filters>
@if(!$rows)
    <x-admin.empty :icon="$filtered?'search':'audit'" :message="__($filtered?'admin.none':'audit.empty')">
        @if($filtered)<x-admin.button :href="route('admin.audit.index')">{{ __('admin.clear') }}</x-admin.button>@endif
    </x-admin.empty>
@else
<x-admin.table :caption="__('admin.results').' · '.$items->total()" :columns="$columns">
    @foreach($rows as $row)
        <tr>
            <x-admin.cell class="nowrap" :column="$columns[0]"><time datetime="{{ $row['at']->toIso8601String() }}">{{ $row['at']->format('d M Y') }}<small>{{ $row['at']->format('H:i') }}</small></time></x-admin.cell>
            <x-admin.cell :column="$columns[1]">{{ $row['actor'] }}</x-admin.cell>
            <x-admin.cell :column="$columns[2]">{{ $row['action'] }}</x-admin.cell>
            <x-admin.cell :column="$columns[3]">@if($row['url'])<a href="{{ $row['url'] }}">{{ $row['record'] }}</a>@else{{ $row['record'] }}@endif</x-admin.cell>
            <x-admin.cell class="wide-cell" :column="$columns[4]">@forelse($row['details'] as $detail)<div>{{ $detail }}</div>@empty—@endforelse</x-admin.cell>
        </tr>
    @endforeach
</x-admin.table>
@endif
{{ $items->links('components.admin.pagination') }}
@endsection
