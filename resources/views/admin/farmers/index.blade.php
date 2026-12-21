@extends('layouts.admin')
@section('content')
<h1>{{__('common.farmers')}}</h1>
@foreach($items as $person)
<article>{{$person->email}}
<form method="post" action="{{route('admin.farmers.update',$person)}}">@csrf
<label>{{__('common.name')}}<input name="name" value="{{$person->name}}" required></label>
<label>{{__('common.phone')}}<input name="phone" value="{{$person->phone}}"></label>
<button>{{__('common.save')}}</button></form>
@foreach($person->memberships as $member)
<p>{{$member->association->name}} · {{__('common.status.'.$member->status->value)}}</p>
@foreach(['active','suspended','rejected'] as $next)
@if($member->status->canTransitionTo(\App\Domain\Membership\Enums\MembershipStatus::from($next)))
<form class="inline" method="post" action="{{route('admin.members.update',$member)}}">@csrf
<button name="status" value="{{$next}}">{{__('common.'.$next)}}</button></form>
@endif
@endforeach
@endforeach
</article>
@endforeach
{{$items->links()}}
@endsection
