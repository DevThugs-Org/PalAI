@props(['caption','columns','stacked'=>false,'icon'=>null])
<div @class(['scroll','stacked'=>$stacked]) tabindex="0" role="region" aria-label="{{ $caption }}">
<table @if($stacked) role="table" @endif><caption>@if($icon)<span class="card-title"><span class="tile" aria-hidden="true"><x-admin.icon :name="$icon"/></span>{{ $caption }}</span>@else{{ $caption }}@endif</caption>
<thead @if($stacked) role="rowgroup" @endif><tr @if($stacked) role="row" @endif>@foreach($columns as $column)
@php($column = is_array($column) ? $column : ['label'=>$column])
<th scope="col" @if($stacked) role="columnheader" @endif @class(['number'=>$column['numeric'] ?? false])>@isset($column['icon'])<span class="th-icon"><x-admin.icon :name="$column['icon']" size="16"/>{{ $column['label'] }}</span>@else{{ $column['label'] }}@endisset</th>
@endforeach</tr></thead>
<tbody @if($stacked) role="rowgroup" @endif>{{ $slot }}</tbody></table>
</div>
