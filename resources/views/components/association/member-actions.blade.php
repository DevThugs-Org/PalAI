@props(['member'])
<div class="ap-actions">
@foreach(['active','rejected','suspended'] as $next)
@if($member->status->canTransitionTo(\App\Domain\Membership\Enums\MembershipStatus::from($next)))
<form method="post" action="{{ route('association.members.update',$member) }}" data-confirm="{{ __('portal.confirm_member',['name'=>$member->user->name,'action'=>__('common.'.$next)]) }}">@csrf
<button class="{{ $next==='active' ? '' : 'ap-danger' }}" name="status" value="{{ $next }}">{{ $next==='active' && $member->status->value==='suspended' ? __('portal.reactivate') : __('common.'.$next) }}</button>
</form>
@endif
@endforeach
</div>
