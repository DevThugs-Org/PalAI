@extends('layouts.association')
@section('content')
<h1>{{__('common.members')}}</h1>
@foreach($items as $member)
<article><h2>{{$member->user->name}}</h2>
<p>{{$member->association->name}} · {{__('common.status.'.$member->status->value)}}</p>
@foreach(['active','suspended','rejected'] as $next)
@if($member->status->canTransitionTo(\App\Domain\Membership\Enums\MembershipStatus::from($next)))
<form class="inline" method="post" action="{{route('association.members.update',$member)}}">@csrf
<button name="status" value="{{$next}}">{{__('common.'.$next)}}</button></form>
@endif
@endforeach
</article>
@endforeach
{{$items->links()}}
@endsection
