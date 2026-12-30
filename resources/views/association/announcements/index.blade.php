@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.announcements') }}</h1><p>{{ __('portal.announcements_intro') }}</p></div></div>
<div class="ap-kpis ap-kpis-3">
<x-association.kpi icon="members" :label="__('portal.eligible')" :value="$recipients" :hint="__('portal.eligible_hint')"/>
<x-association.kpi icon="lock" tone="clay" :label="__('portal.not_included')" :value="$members - $recipients" :hint="__('portal.not_included_hint')"/>
<x-association.kpi icon="announcements" :label="__('portal.sent_announcements')" :value="$history->count() === 10 ? '10+' : $history->count()"/>
</div>
<div class="ap-two">
<section class="ap-panel">
@if($group->subscribed())
<h2>{{ __('portal.new_announcement') }}</h2>
<form data-confirm="{{ __('portal.confirm_announcement') }}" method="post" action="{{route('association.announcements.store')}}">@csrf
<label>{{__('common.message')}}<textarea id="ap-message" name="message" rows="6" maxlength="2000" required>{{ old('message', $draft) }}</textarea></label>
<div class="ap-form-foot"><button><x-association.icon name="announcements"/>{{ __('portal.send_to', ['count' => $recipients]) }}</button><small data-ap-counter="ap-message"></small></div>
</form>
@else
<x-association.empty icon="lock" :href="route('association.subscription.index')" :action="__('portal.manage_subscription')">{{ __('billing.required') }} {{ __('portal.recipient_count', ['count' => $recipients]) }}</x-association.empty>
@endif
<p class="ap-caption">{{ __('portal.announcement_entitlement') }}</p>
</section>
<section class="ap-panel">
<h2>{{ __('portal.sent_announcements') }}</h2>
@forelse($history as $entry)
@php($message = $sent[$entry->context['announcement_id'] ?? ''] ?? null)
<div class="ap-message"><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M d, Y H:i') }}</time>
<p>{{ $message['message'] ?? __('portal.message_unavailable') }}</p>@if($message)<small>{{ __('portal.delivered_count', ['count' => $message['recipients']]) }} &middot; {{ __('portal.read_count', ['count' => $message['read']]) }}</small>@endif</div>
@empty<x-association.empty icon="announcements">{{ __('portal.no_announcements') }}</x-association.empty>@endforelse
</section>
</div>
@endsection
