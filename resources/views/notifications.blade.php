@extends('layouts.base')
@section('content')
<h1>{{__('common.notifications')}}</h1>
@foreach($items as $item)
<article>{{$item->data['message']}}
@if(!$item->read_at)
<form class="inline" method="post" action="{{route('notifications.read',$item->id)}}">@csrf

<button>{{__('common.read')}}</button></form>
@endif
</article>
@endforeach
{{$items->links()}}
@endsection
