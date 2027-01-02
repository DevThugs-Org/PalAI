@extends('layouts.admin')
@section('title', __('common.notifications'))
@section('content')
<x-admin.page-header :title="__('common.notifications')" :purpose="__('admin.notification_purpose')"/>
@if($items->isEmpty())
    <x-admin.empty icon="bell" :title="__('admin.caught_up')" :message="__('admin.no_notifications')"/>
@else
    <ul class="section">
        @foreach($items as $item)
            <li @class(['card','unread'=>!$item->read_at])>
                <div class="row">
                    <span @class(['badge','warning'=>!$item->read_at,'neutral'=>$item->read_at])>{{ __($item->read_at?'admin.already_read':'admin.unread') }}</span>
                    <time class="muted" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('d M Y, H:i') }}</time>
                </div>
                <p>{{ $item->data['message'] ?? '—' }}</p>
                @unless($item->read_at)
                    <form method="post" action="{{ route('notifications.read',$item->id) }}">@csrf
                        <div><x-admin.button size="sm">{{ __('admin.mark_read') }}</x-admin.button></div></form>
                @endunless
            </li>
        @endforeach
    </ul>
    {{ $items->links('components.admin.pagination') }}
@endif
@endsection
