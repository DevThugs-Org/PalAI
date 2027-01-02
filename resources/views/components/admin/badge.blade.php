@props(['status','group'=>'assistance'])
@php
$tone = match($status) {
'active','approved','verified','published','open'=>'success',
'pending','submitted','returned'=>'warning',
'rejected','suspended'=>'danger-tone',
'under_review','upcoming','harvested'=>'info',
default=>'neutral'};
$key = $group.'.'.$status;
@endphp
<span class="badge {{ $tone }}">{{ Lang::has($key) ? __($key) : '—' }}</span>
