@props(['entries'])
@php($icons = ['MembershipStatusChanged' => 'members', 'FarmReviewed' => 'farms', 'SubscriptionRequested' => 'subscription', 'SubscriptionStatusChanged' => 'subscription', 'AnnouncementSent' => 'announcements', 'RecordSharingGranted' => 'sharing', 'RecordSharingWithdrawn' => 'lock'])
<ul class="ap-timeline">@forelse($entries as $entry)
<li><span class="ap-chip"><x-association.icon :name="$icons[$entry->action] ?? 'activity'"/></span><span><b>{{ __('portal.events.'.$entry->action) }}</b><small>{{ $entry->subjectLabel ?? __('portal.reference').' #'.$entry->subject_id }}@if($entry->stateLabel) &middot; {{ $entry->stateLabel }}@endif</small></span><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->translatedFormat('M d, H:i') }}</time></li>
@empty<li><x-association.empty icon="activity">{{ __('portal.no_activity') }}</x-association.empty></li>@endforelse</ul>
