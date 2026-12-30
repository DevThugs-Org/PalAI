@props(['member'])
@php($shared = $member->records_shared_at && $member->status->value === 'active')
<span class="ap-badge {{ $shared ? 'ap-badge-shared' : 'ap-badge-private' }}"><x-association.icon :name="$shared ? 'sharing' : 'lock'"/>{{ __('portal.'.($shared ? 'shared' : 'private')) }}</span>
