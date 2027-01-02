@props(['column','header'=>false,'action'=>false])
@aware(['stacked'=>false])
@php
    $column = is_array($column) ? $column : ['label'=>$column];
    $attributes = $attributes->class(['number'=>$column['numeric'] ?? false,'cell-action'=>$action])->merge(['data-label'=>$column['label']]);
    if ($stacked) $attributes = $attributes->merge(['role'=>$header?'rowheader':'cell']);
@endphp
@if($header)<th scope="row" {{ $attributes }}><div>{{ $slot }}</div></th>@else<td {{ $attributes }}><div>{{ $slot }}</div></td>@endif
