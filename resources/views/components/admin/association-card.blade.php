@props(['item','url','payment'=>null])
@php($map = \App\Services\AssociationMap::token() && $item->located())
<article class="association">
    <x-admin.map-picture :item="$item"/>
    <div class="association-body">
        <h2><a href="{{ $url }}">{{ $item->name }}</a></h2>
        <ul class="details">
            <li><x-admin.icon name="pin" size="18"/><span>{{ \App\Services\AssociationMap::place($item) }}</span></li>
            @if($item->contact)<li><x-admin.icon name="farmers" size="18"/><span><span class="sr-only">{{ __('common.contact') }}: </span>{{ $item->contact }}</span></li>@endif
            <li><x-admin.icon name="people" size="18"/><span>{{ trans_choice('admin.member_count',$item->members_count,['total'=>number_format($item->members_count)]) }}</span></li>
            @if($item->payment_id)<li><x-admin.icon name="subscriptions" size="18"/><a href="{{ route('admin.subscriptions.index',['association'=>$item->id]) }}">{{ __('admin.view_payment') }}<small>{{ $payment }}</small></a></li>@endif
        </ul>
        <div class="actions">
            <x-admin.button size="sm" variant="solid" :href="$url" :aria-label="__('admin.view').' '.$item->name">{{ __('admin.view') }}</x-admin.button>
            @if($map)<span class="js-only"><x-admin.button size="sm" type="button" icon="map" :data-map-open="$item->id" :aria-label="__('admin.map.open').' '.$item->name">{{ __('admin.map.open') }}</x-admin.button></span>@endif
        </div>
    </div>
</article>
